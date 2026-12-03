<?php
/**
 * Portal host front controller — merchant UI at / and admin at /admin/*.
 * On Hostinger (portal.pridebazar.com), deploy this file as public_html/index.php.
 */
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$appErrorLog = getenv('APP_ERROR_LOG');
if (!is_string($appErrorLog) || $appErrorLog === '') {
    $appErrorLog = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public_html-private' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'php-errors-portal.log';
}
$errorLogDir = dirname($appErrorLog);
if (!is_dir($errorLogDir)) {
    @mkdir($errorLogDir, 0755, true);
}
if (is_dir($errorLogDir) && is_writable($errorLogDir)) {
    ini_set('error_log', $appErrorLog);
}

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$uri = rtrim($uri, '/');
if ($uri === '') {
    $uri = '/';
}

$isAdminRoute = $uri === '/admin' || str_starts_with($uri, '/admin/');

if ($isAdminRoute) {
    require_once __DIR__ . '/config/security.php';

    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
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

    $router = new App\Router();
    $router->dispatch();
    exit;
}

require_once __DIR__ . '/user-login/config/security.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'UserApp\\';
    $baseDir = __DIR__ . '/user-login/app/';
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

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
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

$router = new UserApp\UserRouter();
$router->dispatch();