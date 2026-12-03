<?php
/**
 * User / Merchant Portal Entry Point
 * Completely standalone, domain-agnostic front controller
 */

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$appErrorLog = getenv('APP_ERROR_LOG');
if (!is_string($appErrorLog) || $appErrorLog === '') {
    $appErrorLog = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public_html-private' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'php-errors-user.log';
}
$errorLogDir = dirname($appErrorLog);
if (!is_dir($errorLogDir)) {
    @mkdir($errorLogDir, 0755, true);
}
if (is_dir($errorLogDir) && is_writable($errorLogDir)) {
    ini_set('error_log', $appErrorLog);
}

require_once __DIR__ . '/config/security.php';

// PSR-4 Autoloader for UserApp namespace
spl_autoload_register(function (string $class): void {
    $prefix = 'UserApp\\';
    $baseDir = __DIR__ . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Shared admin App\ classes (RefundManager, OrderManager, …)
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Run Router
$router = new UserApp\UserRouter();
$router->dispatch();
