<?php

declare(strict_types=1);

namespace App;

use PDO;

class PaymentApiAuth
{
    private PDO $db;
    private const TIMESTAMP_TOLERANCE = 300;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * @return array{success: true, merchant: array<string, mixed>}|array{success: false, error: string, code: int}
     */
    public function authenticate(string $rawBody, string $ip): array
    {
        $publicKey = trim((string)($_SERVER['HTTP_X_PUBLIC_KEY'] ?? ''));
        $timestamp = trim((string)($_SERVER['HTTP_X_TIMESTAMP'] ?? ''));
        $signature = trim((string)($_SERVER['HTTP_X_SIGNATURE'] ?? ''));

        if ($publicKey === '' || $timestamp === '' || $signature === '') {
            return ['success' => false, 'error' => 'Missing authentication headers.', 'code' => 401];
        }

        if (!ctype_digit($timestamp)) {
            return ['success' => false, 'error' => 'Invalid timestamp.', 'code' => 401];
        }

        $ts = (int)$timestamp;
        if (abs(time() - $ts) > self::TIMESTAMP_TOLERANCE) {
            return ['success' => false, 'error' => 'Timestamp outside allowed window.', 'code' => 401];
        }

        $stmt = $this->db->prepare(
            'SELECT id, name, email, status, public_key, private_key, callback_url, success_url, fail_url
             FROM users WHERE public_key = :pk LIMIT 1'
        );
        $stmt->execute([':pk' => $publicKey]);
        $merchant = $stmt->fetch();
        if (!$merchant) {
            return ['success' => false, 'error' => 'Unknown public key.', 'code' => 401];
        }

        $status = strtolower((string)($merchant['status'] ?? ''));
        if ($status === 'suspended') {
            return ['success' => false, 'error' => 'Merchant account is suspended.', 'code' => 403];
        }
        if ($status !== 'approved') {
            return ['success' => false, 'error' => 'Merchant account is not approved.', 'code' => 403];
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, (string)$merchant['private_key']);
        if (!hash_equals($expected, $signature)) {
            return ['success' => false, 'error' => 'Invalid signature.', 'code' => 401];
        }

        if ($this->isThrottled($ip, $publicKey)) {
            return ['success' => false, 'error' => 'Rate limit exceeded. Try again later.', 'code' => 429];
        }

        return ['success' => true, 'merchant' => $merchant];
    }

    private function isThrottled(string $ip, string $publicKey): bool
    {
        $limiter = new RateLimiter();
        if ($limiter->checkLockout($ip)['is_locked']) {
            return true;
        }

        $window = (int)floor(time() / 60);
        $since = $window * 60;
        foreach (['api:' . $ip . ':' . $window, 'api:pk:' . $publicKey . ':' . $window] as $bucket) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM login_attempts
                 WHERE username = :user AND attempt_time >= :since'
            );
            $stmt->execute([':user' => $bucket, ':since' => $since]);
            if ((int)$stmt->fetchColumn() >= 120) {
                return true;
            }
        }

        $ins = $this->db->prepare(
            'INSERT INTO login_attempts (ip_address, username, is_successful, attempt_time)
             VALUES (:ip, :user, 1, :t)'
        );
        $ins->execute([':ip' => $ip, ':user' => 'api:pk:' . $publicKey . ':' . $window, ':t' => time()]);

        return false;
    }
}