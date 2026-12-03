<?php
/**
 * Security Configuration and Core Security Helper
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap-env.php';

date_default_timezone_set('Asia/Karachi');

// Security constants
if (!defined('MAX_LOGIN_ATTEMPTS')) {
    define('MAX_LOGIN_ATTEMPTS', 5);
}
if (!defined('LOCKOUT_DURATION_SECONDS')) {
    define('LOCKOUT_DURATION_SECONDS', 900); // 15 minutes lockout after 5 failed attempts
}
if (!defined('ATTEMPT_WINDOW_SECONDS')) {
    define('ATTEMPT_WINDOW_SECONDS', 900); // 15 minute sliding window
}
if (!defined('SESSION_IDLE_TIMEOUT')) {
    define('SESSION_IDLE_TIMEOUT', 1800); // 30 minutes idle timeout
}

/**
 * Configure and safely start session with hardened cookie settings
 */
function secure_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    // Hardened session cookie parameters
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

    // Check for session idle timeout
    if (isset($_SESSION['LAST_ACTIVITY'])) {
        if ((time() - $_SESSION['LAST_ACTIVITY']) > SESSION_IDLE_TIMEOUT) {
            session_unset();
            session_destroy();
            session_start();
            $_SESSION['flash_error'] = 'Your session has expired due to inactivity. Please log in again.';
            return;
        }
    }
    $_SESSION['LAST_ACTIVITY'] = time();
}

/**
 * Send critical HTTP Security Headers
 */
function request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}

function send_security_headers(): void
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
 * Customer checkout / PayFast return — no strict CSP (inline styles + PayFast redirects).
 */
function send_payment_customer_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Minimal HTML shell for payment route errors (expired / not found).
 */
function render_payment_message(int $httpCode, string $title, string $message, ?string $shopUrl = null): void
{
    http_response_code($httpCode);
    header('Content-Type: text/html; charset=utf-8');
    if (!headers_sent()) {
        send_payment_customer_headers();
    }

    $variant = 'info';
    if ($httpCode === 404) {
        $variant = 'neutral';
    } elseif ($httpCode === 410) {
        $variant = 'warning';
    } elseif ($httpCode >= 500) {
        $variant = 'error';
    }

    $shopUrl = $shopUrl !== null && $shopUrl !== '' ? $shopUrl : null;

    require __DIR__ . '/../views/payment/message.php';
    exit;
}

/**
 * Generate or get CSRF token
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token using constant-time comparison
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize string for HTML output
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Normalize search/filter text from GET/POST (tabs, control chars, length cap).
 */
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

/** Larger cap for pasted basket ID lists. */
function sanitize_basket_list_input(?string $value, int $maxLength = 65535): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $value = (string)$value;
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

/** Escape user input used inside SQL LIKE patterns. */
function escape_like_pattern(string $value): string
{
    return addcslashes($value, '%_\\');
}

/**
 * @param array<int, string> $allowed
 */
function sanitize_enum(?string $value, array $allowed): string
{
    $value = trim((string)($value ?? ''));

    return in_array($value, $allowed, true) ? $value : '';
}

/** Date filter YYYY-MM-DD or empty if invalid. */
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

/**
 * Get client IP address safely
 */
function get_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    // In case of localhost IPv6 format
    if ($ip === '::1') {
        $ip = '127.0.0.1';
    }

    // Validate IP
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }

    return '127.0.0.1';
}
