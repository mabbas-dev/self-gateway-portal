<?php
/**
 * Load optional production.env.php into the process environment (CLI + FPM).
 */
declare(strict_types=1);

(function (): void {
    $envFile = __DIR__ . '/production.env.php';
    if (!is_readable($envFile)) {
        return;
    }

    $vars = require $envFile;
    if (!is_array($vars)) {
        return;
    }

    foreach ($vars as $key => $value) {
        if (!is_string($key) || $key === '') {
            continue;
        }
        if (getenv($key) !== false) {
            continue;
        }
        if (!is_scalar($value)) {
            continue;
        }
        $stringValue = (string) $value;
        putenv($key . '=' . $stringValue);
        $_ENV[$key] = $stringValue;
    }
})();

/**
 * Deployment surface: api (payments only), portal (merchant + admin), or combined (local dev).
 */
function site_mode(): string
{
    $mode = getenv('SITE_MODE');
    if (!is_string($mode) || $mode === '') {
        return 'combined';
    }

    $normalized = strtolower($mode);

    return in_array($normalized, ['api', 'portal'], true) ? $normalized : 'combined';
}