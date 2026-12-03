<?php
/**
 * Authentication and Admin Security Management
 */

declare(strict_types=1);

namespace App;

use PDO;

class Auth
{
    private PDO $db;
    private RateLimiter $rateLimiter;

    // Dummy hash for constant-time comparison against nonexistent users
    private const DUMMY_HASH = '$2y$10$y5KzBwX69x5b8aO9e7fQ8uV0g2q6j4z1n3m5k7i9h0l2j4k6l8m0';

    public function __construct(?RateLimiter $rateLimiter = null)
    {
        $this->db = Database::getConnection();
        $this->rateLimiter = $rateLimiter ?? new RateLimiter();
    }

    /**
     * Authenticate admin with rate-limiting, timing attack protection & session regeneration
     *
     * @return array{success: bool, error?: string, remaining_attempts?: int}
     */
    public function login(string $identifier, string $password, string $ip, bool $remember = false): array
    {
        $identifier = trim($identifier);

        // 1. Verify IP Lockout Status First
        $lockout = $this->rateLimiter->checkLockout($ip);
        if ($lockout['is_locked']) {
            return [
                'success'            => false,
                'error'              => "Too many failed attempts. Access from this IP is temporarily restricted for {$lockout['minutes_left']} minute(s).",
                'remaining_attempts' => 0,
            ];
        }

        // 2. Fetch admin user by username or email
        $stmt = $this->db->prepare(
            'SELECT id, username, email, password_hash, role, is_active FROM admins 
             WHERE username = :id_user OR email = :id_email LIMIT 1'
        );
        $stmt->execute([
            ':id_user'  => $identifier,
            ':id_email' => $identifier,
        ]);
        $admin = $stmt->fetch();

        // 3. Timing-attack mitigation: always compute password_verify
        $hashToCheck = $admin ? $admin['password_hash'] : self::DUMMY_HASH;
        $passwordMatches = password_verify($password, $hashToCheck);

        if (!$admin || !$passwordMatches) {
            $record = $this->rateLimiter->recordFailedAttempt($ip, $identifier);

            if ($record['is_locked']) {
                $errorMsg = "Security threshold reached: 5 consecutive failed attempts. Your IP has been temporarily locked for {$record['minutes_left']} minutes.";
            } else {
                $rem = $record['remaining_attempts'];
                $unit = $rem === 1 ? 'attempt' : 'attempts';
                $errorMsg = "Invalid username or password. {$rem} {$unit} remaining before your IP is locked.";
            }

            return [
                'success'            => false,
                'error'              => $errorMsg,
                'remaining_attempts' => $record['remaining_attempts'],
            ];
        }

        // 4. Verify account active state
        if ((int)$admin['is_active'] !== 1) {
            return [
                'success'            => false,
                'error'              => 'This administrator account is currently deactivated.',
                'remaining_attempts' => $this->rateLimiter->getRemainingAttempts($ip),
            ];
        }

        // 5. Successful Authentication
        // Secure session handling
        secure_session_start();
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id']        = (int)$admin['id'];
        $_SESSION['admin_username']  = $admin['username'];
        $_SESSION['admin_email']     = $admin['email'];
        $_SESSION['admin_role']      = $admin['role'];
        $_SESSION['login_ip']        = $ip;
        $_SESSION['user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $_SESSION['LAST_ACTIVITY']   = time();

        // Check if password hash algorithm needs updating
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $updateHash = $this->db->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
            $updateHash->execute([':hash' => $newHash, ':id' => $admin['id']]);
        }

        // Update last login info
        $updateMeta = $this->db->prepare(
            'UPDATE admins SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id'
        );
        $updateMeta->execute([':ip' => $ip, ':id' => $admin['id']]);

        // Clear rate limiter tracking for this IP
        $this->rateLimiter->recordSuccessfulLogin($ip, $admin['username'], (int)$admin['id']);

        $rememberMe = new RememberMe($this->db);
        if ($remember) {
            $rememberMe->issue(RememberMe::SCOPE_ADMIN, (int)$admin['id'], RememberMe::COOKIE_ADMIN);
            $rememberMe->setLoginIdentifier(RememberMe::COOKIE_ADMIN_IDENTIFIER, $identifier, true);
        } else {
            $rememberMe->revokeCookie(RememberMe::SCOPE_ADMIN, RememberMe::COOKIE_ADMIN);
            $rememberMe->setLoginIdentifier(RememberMe::COOKIE_ADMIN_IDENTIFIER, '', false);
        }

        return ['success' => true];
    }

    /**
     * Check if administrator is currently authenticated
     */
    public function check(): bool
    {
        secure_session_start();

        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            $rememberMe = new RememberMe($this->db);
            $accountId = $rememberMe->validate(RememberMe::SCOPE_ADMIN, RememberMe::COOKIE_ADMIN);
            if ($accountId !== null) {
                $this->establishSessionFromRemember($accountId);
            }
        }

        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            return false;
        }

        // Validate user agent fingerprint to guard against session hijacking
        $currentUaHash = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        if (isset($_SESSION['user_agent_hash']) && !hash_equals($_SESSION['user_agent_hash'], $currentUaHash)) {
            $this->logout();
            return false;
        }

        return true;
    }

    private function establishSessionFromRemember(int $adminId): void
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, email, role, is_active FROM admins WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $adminId]);
        $admin = $stmt->fetch();
        if (!$admin || (int)$admin['is_active'] !== 1) {
            (new RememberMe($this->db))->revokeCookie(RememberMe::SCOPE_ADMIN, RememberMe::COOKIE_ADMIN);
            return;
        }

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id']        = (int)$admin['id'];
        $_SESSION['admin_username']  = $admin['username'];
        $_SESSION['admin_email']     = $admin['email'];
        $_SESSION['admin_role']      = $admin['role'];
        $_SESSION['login_ip']        = get_client_ip();
        $_SESSION['user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $_SESSION['LAST_ACTIVITY']   = time();
    }

    /**
     * Get current authenticated admin data
     */
    public function user(): ?array
    {
        if (!$this->check()) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id, username, email, role, last_login_at, last_login_ip FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $_SESSION['admin_id']]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Update admin password with verification of old password & strength checks
     *
     * @return array{success: bool, error?: string, message?: string}
     */
    public function updatePassword(
        int $adminId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword,
        string $ip
    ): array {
        // Validate matching
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'The new password and confirmation password do not match.'];
        }

        // Validate password complexity
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'error' => 'The new password must be at least 8 characters long.'];
        }
        if (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return ['success' => false, 'error' => 'The new password must contain at least one uppercase letter, one lowercase letter, and one number.'];
        }

        // Fetch current password hash
        $stmt = $this->db->prepare('SELECT username, password_hash FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $adminId]);
        $admin = $stmt->fetch();

        if (!$admin) {
            return ['success' => false, 'error' => 'Administrator account not found.'];
        }

        // Verify current password
        if (!password_verify($currentPassword, $admin['password_hash'])) {
            return ['success' => false, 'error' => 'The current password you entered is incorrect.'];
        }

        // Prevent reusing same password
        if (password_verify($newPassword, $admin['password_hash'])) {
            return ['success' => false, 'error' => 'The new password cannot be the same as your current password.'];
        }

        // Hash new password securely
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $update = $this->db->prepare('UPDATE admins SET password_hash = :hash, updated_at = NOW() WHERE id = :id');
        $update->execute([':hash' => $newHash, ':id' => $adminId]);

        // Regenerate session id for enhanced security
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        return ['success' => true, 'message' => 'Your password has been securely updated.'];
    }

    /**
     * Terminate session and log out
     */
    public function logout(): void
    {
        secure_session_start();

        (new RememberMe($this->db))->revokeCookie(RememberMe::SCOPE_ADMIN, RememberMe::COOKIE_ADMIN);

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
