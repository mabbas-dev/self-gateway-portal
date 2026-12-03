<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$appErrorLog = getenv('APP_ERROR_LOG');
if (!is_string($appErrorLog) || $appErrorLog === '') {
    $appErrorLog = '/home/u132832831/gateway-private/logs/php-api.log';
}
$errorLogDir = dirname($appErrorLog);
if (!is_dir($errorLogDir)) {
    @mkdir($errorLogDir, 0755, true);
}
if (is_dir($errorLogDir) && is_writable($errorLogDir)) {
    ini_set('error_log', $appErrorLog);
}

require_once __DIR__ . '/config/security.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $file = $baseDir . str_replace('\\', '/', substr($class, $len)) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

(new App\ApiRouter())->dispatch();
