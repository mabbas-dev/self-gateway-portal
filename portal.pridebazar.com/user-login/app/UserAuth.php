<?php
/**
 * User / Merchant Authentication & Credential Service
 */

declare(strict_types=1);

namespace UserApp;

use App\RememberMe;
use PDO;

class UserAuth
{
    private PDO $db;
    private UserRateLimiter $rateLimiter;

    private const DUMMY_HASH = '$2y$10$y5KzBwX69x5b8aO9e7fQ8uV0g2q6j4z1n3m5k7i9h0l2j4k6l8m0';

    public function __construct(?UserRateLimiter $rateLimiter = null)
    {
        $this->db = Database::getConnection();
        $this->rateLimiter = $rateLimiter ?? new UserRateLimiter();
    }

    /**
     * Authenticate user / merchant against users table
     *
     * @return array{success: bool, error?: string, remaining_attempts?: int}
     */
    public function login(string $email, string $password, string $ip, bool $remember = false): array
    {
        $email = trim($email);

        // 1. Check IP lockout first
        $lockout = $this->rateLimiter->checkLockout($ip);
        if ($lockout['is_locked']) {
            return [
                'success'            => false,
                'error'              => "Too many failed attempts. Access from this IP is restricted for {$lockout['minutes_left']} minute(s).",
                'remaining_attempts' => 0,
            ];
        }

        // 2. Fetch user from users table
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password_hash, status, public_key, private_key,
                    portal_access_api, portal_access_developer, portal_access_refunds, portal_access_checkout_visitor
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // 3. Constant-time password verification
        $hashToCheck = $user ? $user['password_hash'] : self::DUMMY_HASH;
        $matches = password_verify($password, $hashToCheck);

        if (!$user || !$matches) {
            $record = $this->rateLimiter->recordFailedAttempt($ip, $email);

            if ($record['is_locked']) {
                $errorMsg = "Security threshold reached: 5 consecutive failed attempts. Your IP has been locked for {$record['minutes_left']} minutes.";
            } else {
                $rem = $record['remaining_attempts'];
                $unit = $rem === 1 ? 'attempt' : 'attempts';
                $errorMsg = "Invalid email or password. {$rem} {$unit} remaining before your IP is locked.";
            }

            return [
                'success'            => false,
                'error'              => $errorMsg,
                'remaining_attempts' => $record['remaining_attempts'],
            ];
        }

        // 4. Verify account authorization status
        if (strtolower((string)$user['status']) !== 'approved') {
            return [
                'success'            => false,
                'is_suspended'       => true,
                'error'              => 'Your account has been suspended. Please contact your provider to unblock it.',
                'remaining_attempts' => $this->rateLimiter->getRemainingAttempts($ip),
            ];
        }

        // 5. Successful login: regenerate session
        secure_user_session_start();
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['user_logged_in']  = true;
        $_SESSION['user_id']         = (int)$user['id'];
        $_SESSION['user_name']       = $user['name'];
        $_SESSION['user_email']      = $user['email'];
        $_SESSION['user_status']     = $user['status'];
        $_SESSION['user_public_key'] = $user['public_key'];
        $_SESSION['user_ip']         = $ip;
        $_SESSION['user_ua_hash']    = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $_SESSION['USER_LAST_ACTIVITY'] = time();
        MerchantPortalAccess::syncSession(MerchantPortalAccess::flagsFromUserRow($user));

        $this->rateLimiter->recordSuccessfulLogin($ip, $email);

        $rememberMe = new RememberMe($this->db);
        if ($remember) {
            $rememberMe->issue(RememberMe::SCOPE_MERCHANT, (int)$user['id'], RememberMe::COOKIE_MERCHANT);
            $rememberMe->setLoginIdentifier(RememberMe::COOKIE_MERCHANT_IDENTIFIER, $email, true);
        } else {
            $rememberMe->revokeCookie(RememberMe::SCOPE_MERCHANT, RememberMe::COOKIE_MERCHANT);
            $rememberMe->setLoginIdentifier(RememberMe::COOKIE_MERCHANT_IDENTIFIER, '', false);
        }

        return ['success' => true];
    }

    /**
     * Revoke user session when suspended by admin
     */
    public function revokeSessionDueToSuspension(): void
    {
        secure_user_session_start();
        unset(
            $_SESSION['user_logged_in'],
            $_SESSION['user_id'],
            $_SESSION['user_name'],
            $_SESSION['user_email'],
            $_SESSION['user_status'],
            $_SESSION['user_public_key'],
            $_SESSION['user_ip'],
            $_SESSION['user_ua_hash'],
            $_SESSION['USER_LAST_ACTIVITY']
        );
        $_SESSION['account_suspended_popup'] = true;
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /**
     * Check if user is currently authenticated with live database approval check
     */
    public function check(): bool
    {
        secure_user_session_start();

        if (empty($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
            $rememberMe = new RememberMe($this->db);
            $accountId = $rememberMe->validate(RememberMe::SCOPE_MERCHANT, RememberMe::COOKIE_MERCHANT);
            if ($accountId !== null) {
                $this->establishSessionFromRemember($accountId, get_client_ip());
            }
        }

        if (empty($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
            return false;
        }

        $currentUaHash = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        if (isset($_SESSION['user_ua_hash']) && !hash_equals($_SESSION['user_ua_hash'], $currentUaHash)) {
            $this->logout();
            return false;
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->logout();
            return false;
        }

        // Live check against database to ensure account is still approved
        $stmt = $this->db->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        if (!$row || strtolower((string)$row['status']) !== 'approved') {
            $this->revokeSessionDueToSuspension();
            return false;
        }

        $_SESSION['user_status'] = $row['status'];

        return true;
    }

    private function establishSessionFromRemember(int $userId, string $ip): void
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, status, public_key, private_key,
                    portal_access_api, portal_access_developer, portal_access_refunds, portal_access_checkout_visitor
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user || strtolower((string)$user['status']) !== 'approved') {
            (new RememberMe($this->db))->revokeCookie(RememberMe::SCOPE_MERCHANT, RememberMe::COOKIE_MERCHANT);
            return;
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['user_logged_in']  = true;
        $_SESSION['user_id']         = (int)$user['id'];
        $_SESSION['user_name']       = $user['name'];
        $_SESSION['user_email']      = $user['email'];
        $_SESSION['user_status']     = $user['status'];
        $_SESSION['user_public_key'] = $user['public_key'];
        $_SESSION['user_ip']         = $ip;
        $_SESSION['user_ua_hash']    = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $_SESSION['USER_LAST_ACTIVITY'] = time();
        MerchantPortalAccess::syncSession(MerchantPortalAccess::flagsFromUserRow($user));
    }

    /**
     * Fetch authenticated user details
     */
    public function user(): ?array
    {
        if (!$this->check()) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id, name, email, whatsapp, status, portal_list_per_page, public_key, private_key,
                    website_url, callback_url, success_url, fail_url, bank_name, account_title, account_number,
                    portal_access_api, portal_access_developer, portal_access_refunds, portal_access_checkout_visitor,
                    created_at, updated_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();

        if ($user) {
            $user['portal_list_per_page'] = max(5, min(100, (int)($user['portal_list_per_page'] ?? 25)));
        }

        return $user ?: null;
    }

    public function setPortalListPerPage(int $userId, int $perPage): void
    {
        $perPage = max(5, min(100, $perPage));
        $stmt = $this->db->prepare(
            'UPDATE users SET portal_list_per_page = :per_page, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute([':per_page' => $perPage, ':id' => $userId]);
    }

    /**
     * Update user password
     *
     * @return array{success: bool, error?: string, message?: string}
     */
    public function updatePassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'The new password and confirmation password do not match.'];
        }

        if (strlen($newPassword) < 8) {
            return ['success' => false, 'error' => 'The new password must be at least 8 characters long.'];
        }
        if (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return ['success' => false, 'error' => 'The new password must contain at least one uppercase letter, one lowercase letter, and one number.'];
        }

        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'error' => 'Account not found.'];
        }

        if (!password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'error' => 'The current password you entered is incorrect.'];
        }

        if (password_verify($newPassword, $user['password_hash'])) {
            return ['success' => false, 'error' => 'The new password cannot be identical to your current password.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $update = $this->db->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id');
        $update->execute([':hash' => $newHash, ':id' => $userId]);

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        return ['success' => true, 'message' => 'Your password has been securely updated.'];
    }

    public function verifyAccountPassword(int $userId, string $password): bool
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        if (!$row || empty($row['password_hash'])) {
            return false;
        }

        return password_verify($password, (string)$row['password_hash']);
    }

    public static function generatePublicKey(): string
    {
        return 'pk_live_' . bin2hex(random_bytes(16));
    }

    public static function generatePrivateKey(): string
    {
        return 'sk_live_' . bin2hex(random_bytes(24));
    }

    /**
     * Regenerate public key for a user
     *
     * @return array{success: bool, error?: string, public_key?: string, message?: string}
     */
    public function regeneratePublicKey(int $userId): array
    {
        $attempts = 0;
        do {
            $newPk = self::generatePublicKey();
            $check = $this->db->prepare('SELECT id FROM users WHERE public_key = :pk LIMIT 1');
            $check->execute([':pk' => $newPk]);
            $exists = $check->fetch();
            $attempts++;
        } while ($exists && $attempts < 10);

        if ($exists) {
            return ['success' => false, 'error' => 'Unable to generate a unique public key. Please try again.'];
        }

        $stmt = $this->db->prepare('UPDATE users SET public_key = :pk, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':pk' => $newPk, ':id' => $userId]);

        $_SESSION['user_public_key'] = $newPk;

        return ['success' => true, 'public_key' => $newPk, 'message' => 'Public key has been successfully regenerated.'];
    }

    /**
     * Regenerate private / secret key for a user
     *
     * @return array{success: bool, error?: string, private_key?: string, message?: string}
     */
    public function regeneratePrivateKey(int $userId): array
    {
        $attempts = 0;
        do {
            $newSk = self::generatePrivateKey();
            $check = $this->db->prepare('SELECT id FROM users WHERE private_key = :sk LIMIT 1');
            $check->execute([':sk' => $newSk]);
            $exists = $check->fetch();
            $attempts++;
        } while ($exists && $attempts < 10);

        if ($exists) {
            return ['success' => false, 'error' => 'Unable to generate a unique private key. Please try again.'];
        }

        $stmt = $this->db->prepare('UPDATE users SET private_key = :sk, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':sk' => $newSk, ':id' => $userId]);

        return ['success' => true, 'private_key' => $newSk, 'message' => 'Private key has been successfully regenerated.'];
    }

    /**
     * Regenerate both keys simultaneously
     *
     * @return array{success: bool, error?: string, message?: string, public_key?: string, private_key?: string}
     */
    public function regenerateAllKeys(int $userId): array
    {
        $pkRes = $this->regeneratePublicKey($userId);
        if (!$pkRes['success']) {
            return $pkRes;
        }

        $skRes = $this->regeneratePrivateKey($userId);
        if (!$skRes['success']) {
            return $skRes;
        }

        return [
            'success'     => true,
            'public_key'  => $pkRes['public_key'],
            'private_key' => $skRes['private_key'],
            'message'     => 'All API keys (Public & Private) have been successfully regenerated.',
        ];
    }

    /**
     * Terminate user session
     */
    public function logout(): void
    {
        secure_user_session_start();

        (new RememberMe($this->db))->revokeCookie(RememberMe::SCOPE_MERCHANT, RememberMe::COOKIE_MERCHANT);

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
