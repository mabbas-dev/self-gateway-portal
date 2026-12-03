<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Persistent login tokens (selector + hashed validator) for admin & merchant portals.
 */
class RememberMe
{
    public const SCOPE_ADMIN = 'admin';
    public const SCOPE_MERCHANT = 'merchant';

    public const COOKIE_ADMIN = 'gt_admin_remember';
    public const COOKIE_MERCHANT = 'gt_merchant_remember';
    public const COOKIE_ADMIN_IDENTIFIER = 'gt_admin_login_id';
    public const COOKIE_MERCHANT_IDENTIFIER = 'gt_merchant_login_id';

    private const DURATION_SECONDS = 2592000; // 30 days

    public function __construct(private ?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function issue(string $scope, int $accountId, string $cookieName, string $path = '/'): void
    {
        if ($accountId <= 0 || !in_array($scope, [self::SCOPE_ADMIN, self::SCOPE_MERCHANT], true)) {
            return;
        }

        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $hash = hash('sha256', $validator);
        $expires = date('Y-m-d H:i:s', time() + self::DURATION_SECONDS);
        $uaHash = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');

        $this->db->prepare(
            'INSERT INTO remember_tokens (scope, account_id, selector, token_hash, user_agent_hash, expires_at)
             VALUES (:scope, :account_id, :selector, :token_hash, :ua, :expires)'
        )->execute([
            ':scope'       => $scope,
            ':account_id'  => $accountId,
            ':selector'    => $selector,
            ':token_hash'  => $hash,
            ':ua'          => $uaHash,
            ':expires'     => $expires,
        ]);

        $this->pruneForAccount($scope, $accountId);

        $value = $selector . ':' . $validator;
        $this->setCookie($cookieName, $value, time() + self::DURATION_SECONDS, $path);
    }

    /**
     * @return positive-int|null account id
     */
    public function validate(string $scope, string $cookieName): ?int
    {
        $raw = $_COOKIE[$cookieName] ?? '';
        if ($raw === '' || !str_contains($raw, ':')) {
            return null;
        }

        [$selector, $validator] = explode(':', $raw, 2);
        if ($selector === '' || $validator === '' || strlen($selector) > 64) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id, account_id, token_hash, user_agent_hash, expires_at
             FROM remember_tokens
             WHERE scope = :scope AND selector = :selector
             LIMIT 1'
        );
        $stmt->execute([':scope' => $scope, ':selector' => $selector]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->clearCookie($cookieName, '/');
            return null;
        }

        if (strtotime((string)$row['expires_at']) < time()) {
            $this->deleteToken((int)$row['id']);
            $this->clearCookie($cookieName, '/');
            return null;
        }

        $hash = hash('sha256', $validator);
        if (!hash_equals((string)$row['token_hash'], $hash)) {
            $this->deleteToken((int)$row['id']);
            $this->clearCookie($cookieName, '/');
            return null;
        }

        $currentUa = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        if (!empty($row['user_agent_hash']) && !hash_equals((string)$row['user_agent_hash'], $currentUa)) {
            return null;
        }

        return (int)$row['account_id'];
    }

    public function revokeCookie(string $scope, string $cookieName, string $path = '/'): void
    {
        $raw = $_COOKIE[$cookieName] ?? '';
        if ($raw !== '' && str_contains($raw, ':')) {
            $selector = explode(':', $raw, 2)[0];
            $this->db->prepare(
                'DELETE FROM remember_tokens WHERE scope = :scope AND selector = :selector'
            )->execute([':scope' => $scope, ':selector' => $selector]);
        }
        $this->clearCookie($cookieName, $path);
    }

    public function setLoginIdentifier(string $cookieName, string $identifier, bool $remember, string $path = '/'): void
    {
        if (!$remember || trim($identifier) === '') {
            $this->clearCookie($cookieName, $path);
            return;
        }
        $this->setCookie($cookieName, $identifier, time() + self::DURATION_SECONDS, $path);
    }

    public static function readLoginIdentifier(string $cookieName): string
    {
        $v = $_COOKIE[$cookieName] ?? '';
        if ($v === '' || strlen($v) > 200) {
            return '';
        }
        return $v;
    }

    private function pruneForAccount(string $scope, int $accountId): void
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM remember_tokens
             WHERE scope = :scope AND account_id = :aid
             ORDER BY id DESC'
        );
        $stmt->execute([':scope' => $scope, ':aid' => $accountId]);
        $ids = array_column($stmt->fetchAll(), 'id');
        if (count($ids) <= 5) {
            return;
        }
        $drop = array_slice($ids, 5);
        foreach ($drop as $id) {
            $this->deleteToken((int)$id);
        }
    }

    private function deleteToken(int $id): void
    {
        $this->db->prepare('DELETE FROM remember_tokens WHERE id = :id')->execute([':id' => $id]);
    }

    private function setCookie(string $name, string $value, int $expires, string $path): void
    {
        if (headers_sent()) {
            return;
        }
        $secure = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        );
        setcookie($name, $value, [
            'expires'  => $expires,
            'path'     => $path,
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearCookie(string $name, string $path): void
    {
        if (headers_sent()) {
            return;
        }
        $secure = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        );
        setcookie($name, '', [
            'expires'  => time() - 3600,
            'path'     => $path,
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}