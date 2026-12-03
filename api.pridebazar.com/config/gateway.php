<?php
/**
 * Gateway / PayFast integration configuration (site URL, encryption key for secured key storage).
 */
declare(strict_types=1);

/**
 * 32-byte encryption key material (derived for AES-256-GCM).
 */
function gateway_encryption_key_bytes(): string
{
    static $derived = null;
    if ($derived !== null) {
        return $derived;
    }

    $env = getenv('GATEWAY_ENCRYPTION_KEY');
    if (is_string($env) && $env !== '') {
        $derived = hash('sha256', $env, true);

        return $derived;
    }

    $path = __DIR__ . '/gateway.key';
    if (!is_readable($path)) {
        if (!is_writable(__DIR__)) {
            throw new RuntimeException('GATEWAY_ENCRYPTION_KEY env or writable config/gateway.key required.');
        }
        file_put_contents($path, bin2hex(random_bytes(32)), LOCK_EX);
    }
    $hex = trim((string)file_get_contents($path));
    $derived = hash('sha256', $hex, true);

    return $derived;
}

function gateway_app_url(): string
{
    $configured = getenv('APP_URL');
    if (is_string($configured) && $configured !== '') {
        return rtrim($configured, '/');
    }

    if (PHP_SAPI === 'cli') {
        return 'http://127.0.0.1';
    }

    $scheme = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    ) ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';

    return $scheme . '://' . $host;
}

function gateway_payfast_ipn_url(): string
{
    return gateway_app_url() . '/payfast/ipn';
}

function gateway_payment_return_url(): string
{
    return gateway_app_url() . '/payment/return';
}

function gateway_checkout_url(string $sessionToken): string
{
    return gateway_app_url() . '/checkout/' . rawurlencode($sessionToken);
}