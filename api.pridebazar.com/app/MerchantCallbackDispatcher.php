<?php

declare(strict_types=1);

namespace App;

use PDO;

class MerchantCallbackDispatcher
{
    private PDO $db;
    private OrderManager $orders;

    private const RETRY_WINDOW_SECONDS = 1800;

    /** @var array<int, int> Delays between attempts (seconds), all within 30 min window */
    private const RETRY_SECONDS = [60, 90, 120, 180, 300, 300, 420, 600];

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orders = new OrderManager();
    }

    /**
     * Start a new 30-minute auto-retry window (admin manual resend).
     */
    public function beginManualResendWindow(int $orderId): void
    {
        $this->db->prepare(
            'UPDATE orders SET merchant_callback_window_started_at = NOW(),
                merchant_callback_next_retry_at = NULL,
                updated_at = NOW()
             WHERE id = :id'
        )->execute([':id' => $orderId]);
    }

    /**
     * @return array{success: bool, error?: string, skipped?: bool}
     */
    public function dispatchForOrder(int $orderId, string $triggeredBy = 'auto'): array
    {
        $order = $this->orders->getById($orderId);
        if (!$order) {
            return ['success' => false, 'error' => 'Order not found.'];
        }

        $merchantUserId = (int)($order['merchant_user_id'] ?? 0);
        if ($merchantUserId <= 0) {
            return ['success' => false, 'error' => 'Order has no merchant.'];
        }

        $user = $this->getMerchant($merchantUserId);
        if (!$user) {
            return ['success' => false, 'error' => 'Merchant not found.'];
        }

        $callbackUrl = trim((string)($user['callback_url'] ?? ''));
        if ($callbackUrl === '') {
            $this->markSkipped($orderId, 'Merchant callback_url is not configured.');
            return ['success' => true, 'skipped' => true];
        }

        if (!in_array((string) ($order['status_normalized'] ?? ''), ['success', 'failed'], true)) {
            $this->db->prepare(
                'UPDATE orders SET merchant_callback_last_error = :err,
                    merchant_callback_next_retry_at = DATE_ADD(NOW(), INTERVAL 30 SECOND),
                    updated_at = NOW()
                 WHERE id = :id'
            )->execute([
                ':err' => 'Order is not in a final payment state.',
                ':id'  => $orderId,
            ]);

            return ['success' => false, 'error' => 'Order is not in a final payment state.'];
        }

        $attemptsSoFar = (int)($order['merchant_callback_attempts'] ?? 0);
        if ($triggeredBy !== 'manual' && $this->isRetryWindowExpired($orderId)) {
            if ($attemptsSoFar === 0) {
                $this->refreshRetryWindow($orderId);
                $order = $this->orders->getById($orderId) ?? $order;
            } else {
                $this->closeRetryWindow($orderId, 'Retry window ended (30 minutes after payment). Use Send callback to try again.');
                return ['success' => false, 'error' => 'Retry window ended.'];
            }
        }

        $payload = $this->buildPayload($order);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return ['success' => false, 'error' => 'Could not encode callback payload.'];
        }

        $signature = hash_hmac('sha256', $body, (string)$user['private_key']);
        $attemptNo = (int)($order['merchant_callback_attempts'] ?? 0) + 1;
        $started = microtime(true);

        $ch = curl_init($callbackUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Gateway-Signature: ' . $signature,
                'X-Gateway-Event: payment.notification',
                'User-Agent: GatewayCallback/1.0',
            ],
        ]);
        $response = curl_exec($ch);
        $httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        $durationMs = (int)round((microtime(true) - $started) * 1000);
        $snippet = is_string($response) ? substr($response, 0, 8000) : '';
        $logErr = $curlErr !== '' ? $curlErr : ($httpStatus >= 200 && $httpStatus < 300 ? '' : 'HTTP ' . $httpStatus);

        $this->logAttempt($orderId, $attemptNo, $httpStatus, $snippet, $logErr, $durationMs, $triggeredBy);

        if ($response !== false && $httpStatus >= 200 && $httpStatus < 300) {
            $this->markSuccess($orderId, $attemptNo);
            return ['success' => true];
        }

        $error = $curlErr !== '' ? $curlErr : ('HTTP ' . $httpStatus);
        $this->markFailed($orderId, $attemptNo, $error);

        return ['success' => false, 'error' => $error];
    }

    public function processDueRetries(int $limit = 50): int
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM orders
             WHERE merchant_callback_status IN ('pending','failed')
               AND status_normalized IN ('success','failed')
               AND merchant_callback_next_retry_at IS NOT NULL
               AND merchant_callback_next_retry_at <= NOW()
               AND (
                    merchant_callback_window_started_at IS NULL
                    OR merchant_callback_window_started_at >= DATE_SUB(NOW(), INTERVAL " . self::RETRY_WINDOW_SECONDS . ' SECOND)
               )
             ORDER BY merchant_callback_next_retry_at ASC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $processed = 0;
        foreach ($ids as $orderId) {
            $this->dispatchForOrder((int)$orderId, 'cron');
            $processed++;
        }

        return $processed;
    }

    public function queueAfterPayment(int $orderId): void
    {
        $order = $this->orders->getById($orderId);
        if (!$order || (string) ($order['merchant_callback_status'] ?? '') === 'success') {
            return;
        }

        $order = $this->orders->getById($orderId) ?? $order;
        $paymentStatus = (string) ($order['status_normalized'] ?? '');
        $attempts = (int)($order['merchant_callback_attempts'] ?? 0);
        $paymentFinal = in_array($paymentStatus, ['success', 'failed'], true);
        $windowSql = ($paymentFinal && $attempts === 0)
            ? 'NOW()'
            : 'COALESCE(merchant_callback_window_started_at, NOW())';

        $this->db->prepare(
            "UPDATE orders SET merchant_callback_status = 'pending',
                merchant_callback_window_started_at = {$windowSql},
                merchant_callback_next_retry_at = NOW(),
                merchant_callback_last_error = IF(:final = 1 AND :att = 0, NULL, merchant_callback_last_error),
                updated_at = NOW()
             WHERE id = :id"
        )->execute([
            ':id'    => $orderId,
            ':final' => $paymentFinal ? 1 : 0,
            ':att'   => $attempts,
        ]);

        $order = $this->orders->getById($orderId) ?? $order;
        $paymentStatus = (string) ($order['status_normalized'] ?? '');
        if (!in_array($paymentStatus, ['success', 'failed'], true)) {
            $this->db->prepare(
                "UPDATE orders SET merchant_callback_next_retry_at = DATE_ADD(NOW(), INTERVAL 15 SECOND),
                    merchant_callback_last_error = 'Waiting for final payment status',
                    updated_at = NOW()
                 WHERE id = :id"
            )->execute([':id' => $orderId]);

            return;
        }

        $this->dispatchForOrder($orderId, 'auto');
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    public function buildPayload(array $order): array
    {
        $status = (string)($order['status_normalized'] ?? 'pending_gateway');

        return [
            'event'            => 'payment.notification',
            'client_order_id'  => $order['client_order_id'] ?? null,
            'basket_id'        => $order['basket_id'] ?? null,
            'amount'           => $order['amount'] ?? null,
            'merchant_amount'  => $order['merchant_amount'] ?? null,
            'currency'         => $order['transaction_currency'] ?? 'PKR',
            'status'           => $status,
            'transaction_id'   => $order['transaction_id'] ?? null,
            'transaction_status' => $order['transaction_status'] ?? null,
            'err_code'         => $order['err_code'] ?? null,
            'err_msg'          => $order['err_msg'] ?? null,
            'payment_datetime' => $order['payment_datetime'] ?? null,
        ];
    }

    /**
     * Full merchant success URL with signed query (same as browser return after payment).
     *
     * @param array<string, mixed> $order
     * @param array<string, mixed> $merchant
     */
    public function buildMerchantSuccessRedirectUrl(array $order, array $merchant): ?string
    {
        $target = trim((string)($merchant['success_url'] ?? ''));
        if ($target === '' || !filter_var($target, FILTER_VALIDATE_URL)) {
            return null;
        }

        $params = $this->buildRedirectQueryParams($order, $merchant);

        return $target . (str_contains($target, '?') ? '&' : '?') . http_build_query($params);
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, string>
     */
    public function buildRedirectQueryParams(array $order, array $merchant): array
    {
        $params = [
            'client_order_id' => (string)($order['client_order_id'] ?? ''),
            'basket_id'       => (string)($order['basket_id'] ?? ''),
            'amount'          => (string)($order['amount'] ?? ''),
            'status'          => (string)($order['status_normalized'] ?? ''),
            'transaction_id'  => (string)($order['transaction_id'] ?? ''),
            'err_code'        => (string)($order['err_code'] ?? ''),
            'err_msg'         => (string)($order['err_msg'] ?? ''),
        ];
        ksort($params);
        $canonical = http_build_query($params);
        $params['signature'] = hash_hmac('sha256', $canonical, (string)($merchant['private_key'] ?? ''));

        return $params;
    }

    private function markSuccess(int $orderId, int $attemptNo): void
    {
        $this->db->prepare(
            "UPDATE orders SET merchant_callback_status = 'success',
                merchant_callback_attempts = :att,
                merchant_callback_last_at = NOW(),
                merchant_callback_last_error = NULL,
                merchant_callback_next_retry_at = NULL,
                updated_at = NOW()
             WHERE id = :id"
        )->execute([':att' => $attemptNo, ':id' => $orderId]);
    }

    private function markFailed(int $orderId, int $attemptNo, string $error): void
    {
        $order = $this->orders->getById($orderId) ?? [];
        $startedTs = $this->windowStartTimestamp($order);
        $windowEnd = $startedTs + self::RETRY_WINDOW_SECONDS;

        $retryIndex = min(max(0, $attemptNo - 1), count(self::RETRY_SECONDS) - 1);
        $delay = self::RETRY_SECONDS[$retryIndex];
        $candidateNext = time() + $delay;
        $next = ($candidateNext <= $windowEnd) ? date('Y-m-d H:i:s', $candidateNext) : null;

        if ($next === null && time() > $windowEnd) {
            $error = 'Retry window ended (30 minutes). ' . $error;
        }

        $this->db->prepare(
            "UPDATE orders SET merchant_callback_status = 'failed',
                merchant_callback_attempts = :att,
                merchant_callback_last_at = NOW(),
                merchant_callback_last_error = :err,
                merchant_callback_next_retry_at = :next,
                updated_at = NOW()
             WHERE id = :id"
        )->execute([
            ':att'  => $attemptNo,
            ':err'  => substr($error, 0, 500),
            ':next' => $next,
            ':id'   => $orderId,
        ]);
    }

    private function closeRetryWindow(int $orderId, string $message): void
    {
        $this->db->prepare(
            "UPDATE orders SET merchant_callback_status = 'failed',
                merchant_callback_last_error = :err,
                merchant_callback_next_retry_at = NULL,
                updated_at = NOW()
             WHERE id = :id"
        )->execute([
            ':err' => substr($message, 0, 500),
            ':id'  => $orderId,
        ]);
    }

    private function markSkipped(int $orderId, string $reason): void
    {
        $this->db->prepare(
            "UPDATE orders SET merchant_callback_status = 'skipped',
                merchant_callback_last_error = :r,
                merchant_callback_last_at = NOW(),
                merchant_callback_next_retry_at = NULL,
                updated_at = NOW()
             WHERE id = :id"
        )->execute([':r' => substr($reason, 0, 500), ':id' => $orderId]);
    }

    private function isRetryWindowExpired(int $orderId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT merchant_callback_window_started_at IS NOT NULL
                AND merchant_callback_window_started_at < DATE_SUB(NOW(), INTERVAL ' . self::RETRY_WINDOW_SECONDS . ' SECOND)
             FROM orders WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetchColumn();

        return $row === 1 || $row === '1' || $row === true;
    }

    private function refreshRetryWindow(int $orderId): void
    {
        $this->db->prepare(
            'UPDATE orders SET merchant_callback_window_started_at = NOW(),
                merchant_callback_next_retry_at = NOW(),
                merchant_callback_status = IF(merchant_callback_status = \'success\', merchant_callback_status, \'pending\'),
                updated_at = NOW()
             WHERE id = :id'
        )->execute([':id' => $orderId]);
    }

    /**
     * @param array<string, mixed> $order
     */
    private function windowStartTimestamp(array $order): int
    {
        $orderId = (int)($order['id'] ?? 0);
        if ($orderId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare(
            'SELECT UNIX_TIMESTAMP(merchant_callback_window_started_at) FROM orders WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $ts = $stmt->fetchColumn();

        return is_numeric($ts) ? (int)$ts : 0;
    }

    private function logAttempt(
        int $orderId,
        int $attemptNo,
        int $httpStatus,
        string $snippet,
        string $logErr,
        int $durationMs,
        string $triggeredBy
    ): void {
        $this->db->prepare(
            'INSERT INTO merchant_callback_logs
                (order_id, attempt_no, http_status, response_snippet, error_message, duration_ms, triggered_by)
             VALUES (:oid, :att, :st, :snip, :err, :dur, :trg)'
        )->execute([
            ':oid'  => $orderId,
            ':att'  => $attemptNo,
            ':st'   => $httpStatus > 0 ? $httpStatus : null,
            ':snip' => $snippet !== '' ? $snippet : null,
            ':err'  => $logErr !== '' ? substr($logErr, 0, 500) : null,
            ':dur'  => $durationMs,
            ':trg'  => in_array($triggeredBy, ['auto', 'manual', 'cron'], true) ? $triggeredBy : 'auto',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getMerchant(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, callback_url, success_url, fail_url, private_key FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}