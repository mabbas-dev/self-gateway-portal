<?php
/**
 * IP Rate Limiter & Lockout Enforcer for User Portal
 * Enforces 5 failed attempts limit and 15-minute lockout
 */

declare(strict_types=1);

namespace UserApp;

use PDO;

class UserRateLimiter
{
    private PDO $db;
    private int $maxAttempts;
    private int $lockoutSeconds;
    private int $windowSeconds;

    public function __construct(
        int $maxAttempts = USER_MAX_ATTEMPTS,
        int $lockoutSeconds = USER_LOCKOUT_DURATION,
        int $windowSeconds = USER_ATTEMPT_WINDOW
    ) {
        $this->db = Database::getConnection();
        $this->maxAttempts = $maxAttempts;
        $this->lockoutSeconds = $lockoutSeconds;
        $this->windowSeconds = $windowSeconds;
    }

    /**
     * Check if an IP address is currently locked out
     *
     * @return array{is_locked: bool, seconds_left: int, minutes_left: int, locked_until: int}
     */
    public function checkLockout(string $ip): array
    {
        $now = time();

        $stmt = $this->db->prepare(
            'SELECT locked_until FROM ip_lockouts WHERE ip_address = :ip AND locked_until > :now LIMIT 1'
        );
        $stmt->execute([
            ':ip'  => $ip,
            ':now' => $now,
        ]);
        $row = $stmt->fetch();

        if ($row) {
            $lockedUntil = (int)$row['locked_until'];
            $secondsLeft = max(0, $lockedUntil - $now);
            $minutesLeft = (int)ceil($secondsLeft / 60);

            return [
                'is_locked'    => true,
                'seconds_left' => $secondsLeft,
                'minutes_left' => $minutesLeft,
                'locked_until' => $lockedUntil,
            ];
        }

        // Clean expired lockout
        $del = $this->db->prepare('DELETE FROM ip_lockouts WHERE ip_address = :ip AND locked_until <= :now');
        $del->execute([':ip' => $ip, ':now' => $now]);

        return [
            'is_locked'    => false,
            'seconds_left' => 0,
            'minutes_left' => 0,
            'locked_until' => 0,
        ];
    }

    /**
     * Get remaining allowed attempts before lockout
     */
    public function getRemainingAttempts(string $ip): int
    {
        $lockoutStatus = $this->checkLockout($ip);
        if ($lockoutStatus['is_locked']) {
            return 0;
        }

        $since = time() - $this->windowSeconds;
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) as failed_count FROM login_attempts 
             WHERE ip_address = :ip AND is_successful = 0 AND attempt_time >= :since'
        );
        $stmt->execute([
            ':ip'    => $ip,
            ':since' => $since,
        ]);
        $row = $stmt->fetch();
        $failedCount = (int)($row['failed_count'] ?? 0);

        return max(0, $this->maxAttempts - $failedCount);
    }

    /**
     * Record a failed login attempt and apply lockout if threshold reached
     *
     * @return array{is_locked: bool, remaining_attempts: int, minutes_left: int}
     */
    public function recordFailedAttempt(string $ip, ?string $identifier = null): array
    {
        $now = time();
        $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);

        // 1. Record attempt
        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts (ip_address, username, is_successful, user_agent, attempt_time) 
             VALUES (:ip, :username, 0, :ua, :attempt_time)'
        );
        $stmt->execute([
            ':ip'           => $ip,
            ':username'     => $identifier,
            ':ua'           => $userAgent,
            ':attempt_time' => $now,
        ]);

        // 2. Count failures in window
        $since = $now - $this->windowSeconds;
        $countStmt = $this->db->prepare(
            'SELECT COUNT(*) as failed_count FROM login_attempts 
             WHERE ip_address = :ip AND is_successful = 0 AND attempt_time >= :since'
        );
        $countStmt->execute([
            ':ip'    => $ip,
            ':since' => $since,
        ]);
        $failedCount = (int)($countStmt->fetch()['failed_count'] ?? 0);

        // 3. Lock if 5 failed attempts
        if ($failedCount >= $this->maxAttempts) {
            $lockedUntil = $now + $this->lockoutSeconds;

            $lockStmt = $this->db->prepare(
                'INSERT INTO ip_lockouts (ip_address, failed_attempts, locked_until) 
                 VALUES (:ip, :attempts, :locked_until)
                 ON DUPLICATE KEY UPDATE failed_attempts = :attempts2, locked_until = :locked_until2'
            );
            $lockStmt->execute([
                ':ip'             => $ip,
                ':attempts'       => $failedCount,
                ':locked_until'   => $lockedUntil,
                ':attempts2'      => $failedCount,
                ':locked_until2'  => $lockedUntil,
            ]);

            return [
                'is_locked'          => true,
                'remaining_attempts' => 0,
                'minutes_left'       => (int)ceil($this->lockoutSeconds / 60),
            ];
        }

        $remaining = max(0, $this->maxAttempts - $failedCount);

        return [
            'is_locked'          => false,
            'remaining_attempts' => $remaining,
            'minutes_left'       => 0,
        ];
    }

    /**
     * Record a successful login and clear failed attempts for this IP
     */
    public function recordSuccessfulLogin(string $ip, string $identifier): void
    {
        $now = time();
        $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);

        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts (ip_address, username, is_successful, user_agent, attempt_time) 
             VALUES (:ip, :username, 1, :ua, :attempt_time)'
        );
        $stmt->execute([
            ':ip'           => $ip,
            ':username'     => $identifier,
            ':ua'           => $userAgent,
            ':attempt_time' => $now,
        ]);

        $delLock = $this->db->prepare('DELETE FROM ip_lockouts WHERE ip_address = :ip');
        $delLock->execute([':ip' => $ip]);

        $cleanStmt = $this->db->prepare('DELETE FROM login_attempts WHERE ip_address = :ip AND is_successful = 0');
        $cleanStmt->execute([':ip' => $ip]);
    }
}
