<?php
/**
 * Standalone Security Configuration & Helpers for User Portal
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/bootstrap-env.php';

if (!defined('USER_MAX_ATTEMPTS')) {
    define('USER_MAX_ATTEMPTS', 5);
}
if (!defined('USER_LOCKOUT_DURATION')) {
    define('USER_LOCKOUT_DURATION', 900); // 15 minutes
}
if (!defined('USER_ATTEMPT_WINDOW')) {
    define('USER_ATTEMPT_WINDOW', 900); // 15 minutes
}
if (!defined('USER_SESSION_TIMEOUT')) {
    define('USER_SESSION_TIMEOUT', 1800); // 30 minutes
}

/**
 * Configure and start merchant user session with dedicated cookie name
 */
function secure_user_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    // Dedicated cookie name so it does not collide with admin sessions on same domain/host
    session_name('user_portal_sid');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_start();

    // Inactivity timeout
    if (isset($_SESSION['USER_LAST_ACTIVITY'])) {
        if ((time() - $_SESSION['USER_LAST_ACTIVITY']) > USER_SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            session_start();
            $_SESSION['flash_error'] = 'Your session has expired due to inactivity. Please log in again.';
            return;
        }
    }
    $_SESSION['USER_LAST_ACTIVITY'] = time();
}

/**
 * Send HTTP Security Headers
 */
function request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}

function send_user_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    if (request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header(
        "Content-Security-Policy: default-src 'self' https: data:; "
        . "script-src 'self' https: 'unsafe-inline' 'unsafe-eval'; "
        . "style-src 'self' https: 'unsafe-inline'; "
        . "font-src 'self' https: data:; "
        . "img-src 'self' https: data: blob:; "
        . "connect-src 'self' https:;"
    );
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * CSRF token generation and validation
 */
function user_csrf_token(): string
{
    if (empty($_SESSION['user_csrf_token'])) {
        $_SESSION['user_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['user_csrf_token'];
}

function verify_user_csrf_token(?string $token): bool
{
    if (empty($token) || empty($_SESSION['user_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['user_csrf_token'], $token);
}

/**
 * Sanitize output
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Get client IP address safely
 */
function get_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if ($ip === '::1') {
        $ip = '127.0.0.1';
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

/**
 * Generate portal URL that automatically detects base path
 * (Supports running in subfolder like /user-login/ OR as root on a custom domain)
 */
/** Normalize search/filter text (aligned with admin portal). */
function sanitize_query_string(?string $value, int $maxLength = 200): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $value = (string)$value;
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function sanitize_enum(?string $value, array $allowed): string
{
    $value = trim((string)($value ?? ''));

    return in_array($value, $allowed, true) ? $value : '';
}

function sanitize_date_input(?string $value): string
{
    $value = trim((string)($value ?? ''));
    if ($value === '') {
        return '';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return '';
    }
    $parts = explode('-', $value);
    if (count($parts) !== 3 || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) {
        return '';
    }

    return $value;
}

function portal_url(string $path = '/'): string
{
    static $base = null;
    if ($base === null) {
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = str_replace('\\', '/', $scriptDir);
        $base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
    }

    $cleanPath = '/' . ltrim($path, '/');
    return ($cleanPath === '/' && $base !== '') ? $base : $base . $cleanPath;
}
