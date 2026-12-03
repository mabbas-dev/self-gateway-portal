<?php
/**
 * User / Merchant Management Service
 * Handles full CRUD, Stripe-like key generation, and secure credential hashing
 */

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class UserManager
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Generate Stripe-style public key (pk_live_...)
     */
    public static function generatePublicKey(): string
    {
        return 'pk_live_' . bin2hex(random_bytes(16));
    }

    /**
     * Generate Stripe-style secret key (sk_live_...)
     */
    public static function generatePrivateKey(): string
    {
        return 'sk_live_' . bin2hex(random_bytes(24));
    }

    /**
     * Generate a cryptographically secure random password
     */
    public static function generateSecurePassword(int $length = 16): string
    {
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers   = '0123456789';
        $symbols   = '!@#$%^&*()-_=+';

        $allChars = $uppercase . $lowercase . $numbers . $symbols;
        $password = '';

        // Ensure at least one character from each set
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];

        // Fill remaining length
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }

        // Shuffle securely
        return str_shuffle($password);
    }

    /**
     * Get all users with optional search query and status filter
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $search = '', string $status = ''): array
    {
        $query = 'SELECT * FROM users WHERE 1=1';
        $params = [];

        if ($search !== '') {
            if (function_exists('sanitize_query_string')) {
                $search = sanitize_query_string($search);
            }
        }
        if ($search !== '') {
            $escaped = function_exists('escape_like_pattern') ? escape_like_pattern($search) : $search;
            $query .= ' AND (name LIKE :search_name OR email LIKE :search_email OR whatsapp LIKE :search_wa OR public_key LIKE :search_pk)';
            $searchWild = '%' . $escaped . '%';
            $params[':search_name'] = $searchWild;
            $params[':search_email'] = $searchWild;
            $params[':search_wa'] = $searchWild;
            $params[':search_pk'] = $searchWild;
        }

        if ($status !== '' && in_array($status, ['approved', 'suspended'], true)) {
            $query .= ' AND status = :status';
            $params[':status'] = $status;
        }

        $query .= ' ORDER BY id DESC';

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Get user by ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Create a new user with secure password hash and unique API keys
     *
     * @return array{success: bool, id?: int, error?: string}
     */
    public function create(array $data): array
    {
        $name        = trim((string)($data['name'] ?? ''));
        $brandName   = trim((string)($data['brand_name'] ?? ''));
        $email       = trim((string)($data['email'] ?? ''));
        $whatsapp    = trim((string)($data['whatsapp'] ?? ''));
        $password    = (string)($data['password'] ?? '');
        $publicKey   = trim((string)($data['public_key'] ?? ''));
        $privateKey  = trim((string)($data['private_key'] ?? ''));
        $websiteUrl  = trim((string)($data['website_url'] ?? ''));
        $callbackUrl = trim((string)($data['callback_url'] ?? ''));
        $successUrl  = trim((string)($data['success_url'] ?? ''));
        $failUrl     = trim((string)($data['fail_url'] ?? ''));
        $status      = in_array($data['status'] ?? '', ['approved', 'suspended'], true) ? $data['status'] : 'approved';
        $bankName    = trim((string)($data['bank_name'] ?? ''));
        $accountTitle= trim((string)($data['account_title'] ?? ''));
        $accountNo   = trim((string)($data['account_number'] ?? ''));
        $portalAccess = PortalAccessFields::fromPost($data);

        if (strlen($brandName) > 150) {
            return ['success' => false, 'error' => 'Brand name must be 150 characters or fewer.'];
        }

        // Basic validations
        if ($name === '') {
            return ['success' => false, 'error' => 'User name is required.'];
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'A valid email address is required.'];
        }
        if ($password === '') {
            return ['success' => false, 'error' => 'A password is required.'];
        }
        if (strlen($password) < 8) {
            return ['success' => false, 'error' => 'Password must be at least 8 characters long.'];
        }

        // Auto-generate keys if empty
        if ($publicKey === '') {
            $publicKey = self::generatePublicKey();
        }
        if ($privateKey === '') {
            $privateKey = self::generatePrivateKey();
        }

        // Check unique constraints
        $check = $this->db->prepare(
            'SELECT email, public_key, private_key FROM users 
             WHERE email = :e OR public_key = :pk OR private_key = :sk LIMIT 1'
        );
        $check->execute([
            ':e'  => $email,
            ':pk' => $publicKey,
            ':sk' => $privateKey,
        ]);
        $existing = $check->fetch();

        if ($existing) {
            if ($existing['email'] === $email) {
                return ['success' => false, 'error' => 'A user with this email address already exists.'];
            }
            if ($existing['public_key'] === $publicKey) {
                return ['success' => false, 'error' => 'Public key conflict. Please generate a new public key.'];
            }
            if ($existing['private_key'] === $privateKey) {
                return ['success' => false, 'error' => 'Private key conflict. Please generate a new private key.'];
            }
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (
                    name, brand_name, email, whatsapp, password_hash, public_key, private_key,
                    website_url, callback_url, success_url, fail_url, status,
                    bank_name, account_title, account_number,
                    portal_access_api, portal_access_developer, portal_access_refunds, portal_access_checkout_visitor
                ) VALUES (
                    :name, :brand_name, :email, :whatsapp, :password_hash, :public_key, :private_key,
                    :website_url, :callback_url, :success_url, :fail_url, :status,
                    :bank_name, :account_title, :account_number,
                    :portal_access_api, :portal_access_developer, :portal_access_refunds, :portal_access_checkout_visitor
                )'
            );

            $stmt->execute([
                ':name'           => $name,
                ':brand_name'     => $brandName !== '' ? $brandName : null,
                ':email'          => $email,
                ':whatsapp'       => $whatsapp ?: null,
                ':password_hash'  => $passwordHash,
                ':public_key'     => $publicKey,
                ':private_key'    => $privateKey,
                ':website_url'    => $websiteUrl ?: null,
                ':callback_url'   => $callbackUrl ?: null,
                ':success_url'    => $successUrl ?: null,
                ':fail_url'       => $failUrl ?: null,
                ':status'         => $status,
                ':bank_name'      => $bankName ?: null,
                ':account_title'  => $accountTitle ?: null,
                ':account_number' => $accountNo ?: null,
                ':portal_access_api' => $portalAccess['portal_access_api'],
                ':portal_access_developer' => $portalAccess['portal_access_developer'],
                ':portal_access_refunds' => $portalAccess['portal_access_refunds'],
                ':portal_access_checkout_visitor' => $portalAccess['portal_access_checkout_visitor'],
            ]);

            $newId = (int)$this->db->lastInsertId();

            return ['success' => true, 'id' => $newId];
        } catch (PDOException $e) {
            error_log('Error creating user: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Database error while saving user. Please try again.'];
        }
    }

    /**
     * Update an existing user
     *
     * @return array{success: bool, error?: string}
     */
    public function update(int $id, array $data): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'User not found.'];
        }

        $name        = trim((string)($data['name'] ?? ''));
        $brandName   = trim((string)($data['brand_name'] ?? ''));
        $email       = trim((string)($data['email'] ?? ''));
        $whatsapp    = trim((string)($data['whatsapp'] ?? ''));
        $password    = (string)($data['password'] ?? '');
        $publicKey   = trim((string)($data['public_key'] ?? ''));
        $privateKey  = trim((string)($data['private_key'] ?? ''));
        $websiteUrl  = trim((string)($data['website_url'] ?? ''));
        $callbackUrl = trim((string)($data['callback_url'] ?? ''));
        $successUrl  = trim((string)($data['success_url'] ?? ''));
        $failUrl     = trim((string)($data['fail_url'] ?? ''));
        $status      = in_array($data['status'] ?? '', ['approved', 'suspended'], true) ? $data['status'] : $existing['status'];
        $bankName    = trim((string)($data['bank_name'] ?? ''));
        $accountTitle= trim((string)($data['account_title'] ?? ''));
        $accountNo   = trim((string)($data['account_number'] ?? ''));
        $portalAccess = PortalAccessFields::fromPost($data);

        if (strlen($brandName) > 150) {
            return ['success' => false, 'error' => 'Brand name must be 150 characters or fewer.'];
        }

        if ($name === '') {
            return ['success' => false, 'error' => 'User name is required.'];
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'A valid email address is required.'];
        }
        if ($publicKey === '' || $privateKey === '') {
            return ['success' => false, 'error' => 'Public key and Private key cannot be blank.'];
        }

        // Check unique constraints excluding this ID
        $check = $this->db->prepare(
            'SELECT id, email, public_key, private_key FROM users 
             WHERE (email = :e OR public_key = :pk OR private_key = :sk) AND id != :id LIMIT 1'
        );
        $check->execute([
            ':e'  => $email,
            ':pk' => $publicKey,
            ':sk' => $privateKey,
            ':id' => $id,
        ]);
        $conflict = $check->fetch();

        if ($conflict) {
            if ($conflict['email'] === $email) {
                return ['success' => false, 'error' => 'Another user with this email address already exists.'];
            }
            if ($conflict['public_key'] === $publicKey) {
                return ['success' => false, 'error' => 'Public key is already assigned to another user.'];
            }
            if ($conflict['private_key'] === $privateKey) {
                return ['success' => false, 'error' => 'Private key is already assigned to another user.'];
            }
        }

        $passwordHash = $existing['password_hash'];
        if ($password !== '') {
            if (strlen($password) < 8) {
                return ['success' => false, 'error' => 'New password must be at least 8 characters long.'];
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE users SET 
                    name = :name,
                    brand_name = :brand_name,
                    email = :email,
                    whatsapp = :whatsapp,
                    password_hash = :password_hash,
                    public_key = :public_key,
                    private_key = :private_key,
                    website_url = :website_url,
                    callback_url = :callback_url,
                    success_url = :success_url,
                    fail_url = :fail_url,
                    status = :status,
                    bank_name = :bank_name,
                    account_title = :account_title,
                    account_number = :account_number,
                    portal_access_api = :portal_access_api,
                    portal_access_developer = :portal_access_developer,
                    portal_access_refunds = :portal_access_refunds,
                    portal_access_checkout_visitor = :portal_access_checkout_visitor,
                    updated_at = NOW()
                WHERE id = :id'
            );

            $stmt->execute([
                ':name'           => $name,
                ':brand_name'     => $brandName !== '' ? $brandName : null,
                ':email'          => $email,
                ':whatsapp'       => $whatsapp ?: null,
                ':password_hash'  => $passwordHash,
                ':public_key'     => $publicKey,
                ':private_key'    => $privateKey,
                ':website_url'    => $websiteUrl ?: null,
                ':callback_url'   => $callbackUrl ?: null,
                ':success_url'    => $successUrl ?: null,
                ':fail_url'       => $failUrl ?: null,
                ':status'         => $status,
                ':bank_name'      => $bankName ?: null,
                ':account_title'  => $accountTitle ?: null,
                ':account_number' => $accountNo ?: null,
                ':portal_access_api' => $portalAccess['portal_access_api'],
                ':portal_access_developer' => $portalAccess['portal_access_developer'],
                ':portal_access_refunds' => $portalAccess['portal_access_refunds'],
                ':portal_access_checkout_visitor' => $portalAccess['portal_access_checkout_visitor'],
                ':id'             => $id,
            ]);

            return ['success' => true];
        } catch (PDOException $e) {
            error_log('Error updating user: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Database error while updating user. Please try again.'];
        }
    }

    /**
     * Delete a user by ID
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id LIMIT 1');
        return $stmt->execute([':id' => $id]);
    }
}
