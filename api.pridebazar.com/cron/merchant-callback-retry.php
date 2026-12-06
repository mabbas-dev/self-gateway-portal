<?php
/**
 * Retry failed merchant callbacks.
 * Windows Task Scheduler: php D:\public_html\cron\merchant-callback-retry.php
 * Linux cron (every 5 min): php /path/to/public_html/cron/merchant-callback-retry.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

date_default_timezone_set('Asia/Karachi');

require_once dirname(__DIR__) . '/config/security.php';
require_once dirname(__DIR__) . '/app/Database.php';
require_once dirname(__DIR__) . '/app/GatewaySettingsManager.php';
require_once dirname(__DIR__) . '/app/OrderManager.php';
require_once dirname(__DIR__) . '/app/MerchantCallbackDispatcher.php';
require_once dirname(__DIR__) . '/app/SmtpClient.php';
require_once dirname(__DIR__) . '/app/PaymentSuccessEmailTemplate.php';
require_once dirname(__DIR__) . '/app/PaymentSuccessEmailService.php';

use App\MerchantCallbackDispatcher;
use App\OrderManager;

$expired = (new OrderManager())->expireStalePendingOrders(50);
$dispatcher = new MerchantCallbackDispatcher();
$count = $dispatcher->processDueRetries(50);

echo '[' . date('Y-m-d H:i:s') . "] Expired {$expired} stale pending payment(s); processed {$count} callback retry job(s).\n";