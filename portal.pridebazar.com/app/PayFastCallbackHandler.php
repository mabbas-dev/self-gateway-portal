<?php

declare(strict_types=1);

namespace App;

class PayFastCallbackHandler
{
    private OrderManager $orders;
    private GatewaySettingsManager $settings;
    private MerchantCallbackDispatcher $callbacks;

    public function __construct()
    {
        $this->orders = new OrderManager();
        $this->settings = new GatewaySettingsManager();
        $this->callbacks = new MerchantCallbackDispatcher();
    }

    public function handleIpn(): void
    {
        $payload = $this->collectRequestPayload();
        if ($payload === []) {
            http_response_code(400);
            echo 'empty';
            return;
        }

        $order = $this->resolveOrder($payload);
        if (!$order) {
            http_response_code(404);
            echo 'order not found';
            return;
        }

        $verified = $this->verifyPayloadHash($payload);
        if (!$verified) {
            error_log('PayFast IPN rejected: validation_hash mismatch for order ' . ($order['id'] ?? '?'));
            $this->orders->applyCallback((int)$order['id'], $payload, false, true);
            http_response_code(200);
            echo 'OK';

            return;
        }

        $result = $this->orders->applyCallback((int)$order['id'], $payload, true, true);
        if (!$result['success']) {
            http_response_code(500);
            echo 'error';
            return;
        }

        $this->finalizeVerifiedPayment((int)$order['id'], (string)($result['status'] ?? ''), 'ipn');

        http_response_code(200);
        echo 'OK';
    }

    /**
     * Browser return — fast path when validation_hash verifies.
     *
     * @return array{
     *   order: array<string, mixed>,
     *   merchant: array<string, mixed>|null,
     *   redirect_url: string|null,
     *   home_url: string|null,
     *   display: string,
     *   awaiting_ipn: bool,
     *   basket_id: string|null
     * }
     */
    public function handleBrowserReturn(): array
    {
        $payload = $this->collectRequestPayload();
        $payload = OrderManager::enrichPayfastPayload($payload);
        $order = $this->resolveOrder($payload);
        if (!$order) {
            return $this->emptyReturnResult();
        }

        $orderId = (int)$order['id'];
        $hashOk = $this->verifyPayloadHash($payload);
        $trustReturnFailure = !$hashOk && self::isTrustworthyReturnFailure($payload);

        if ($hashOk || $trustReturnFailure) {
            $result = $this->orders->applyCallback($orderId, $payload, true, false);
            if ($result['success']) {
                $this->finalizeVerifiedPayment($orderId, (string)($result['status'] ?? ''), 'return');
            }
        } else {
            $this->orders->applyCallback($orderId, $payload, false, false);
        }

        $order = $this->orders->getById($orderId) ?? $order;
        $returnOutcome = self::inferReturnPageOutcome($payload);
        $dbStatus = (string)($order['status_normalized'] ?? 'pending_gateway');

        $display = match ($dbStatus) {
            'success' => 'success',
            'failed', 'cancelled' => 'failed',
            default => $hashOk ? $returnOutcome : $returnOutcome,
        };

        $awaitingIpn = !$hashOk && $display === 'success' && $dbStatus !== 'success';

        $merchant = $this->loadMerchantRow((int)($order['merchant_user_id'] ?? 0));
        $homeUrl = $this->merchantHomeUrl($merchant);
        $redirectUrl = null;
        $showFailed = $display === 'failed'
            || in_array($dbStatus, ['failed', 'cancelled'], true)
            || $returnOutcome === 'failed';
        if ($merchant) {
            if ($dbStatus === 'success' || ($display === 'success' && $returnOutcome === 'success')) {
                $redirectUrl = $this->buildMerchantRedirectUrl($order, $merchant, true);
            } elseif ($showFailed) {
                $redirectUrl = $this->buildMerchantRedirectUrl($order, $merchant, false);
            }
        }

        if (!$hashOk) {
            $order = $this->mergeReturnPayloadForDisplay($order, $payload);
        }
        $order = $this->attachMerchantBrandToOrder($order, (int)($order['merchant_user_id'] ?? 0));

        return [
            'order'         => $order,
            'merchant'      => $merchant,
            'redirect_url'  => $redirectUrl,
            'home_url'      => $homeUrl,
            'display'       => $display,
            'awaiting_ipn'  => $awaitingIpn,
            'basket_id'     => trim((string)($order['basket_id'] ?? $payload['basket_id'] ?? '')) ?: null,
        ];
    }

    /**
     * @return array{status: string, redirect_url: string|null, awaiting: bool}
     */
    public function pollBrowserReturnStatus(string $basketId): array
    {
        $basketId = trim($basketId);
        if ($basketId === '') {
            return ['status' => 'not_found', 'redirect_url' => null, 'awaiting' => false];
        }

        $order = $this->orders->findOrderByLookup($basketId);
        if (!$order) {
            return ['status' => 'not_found', 'redirect_url' => null, 'awaiting' => false];
        }

        $order = $this->orders->getById((int)$order['id']) ?? $order;
        $dbStatus = (string)($order['status_normalized'] ?? 'pending_gateway');
        $merchant = $this->loadMerchantRow((int)($order['merchant_user_id'] ?? 0));

        if ($dbStatus === 'success' && $merchant) {
            return [
                'status'       => 'success',
                'redirect_url' => $this->buildMerchantRedirectUrl($order, $merchant, true),
                'awaiting'     => false,
            ];
        }
        if (in_array($dbStatus, ['failed', 'cancelled'], true) && $merchant) {
            return [
                'status'       => 'failed',
                'redirect_url' => $this->buildMerchantRedirectUrl($order, $merchant, false),
                'awaiting'     => false,
            ];
        }

        return ['status' => 'pending', 'redirect_url' => null, 'awaiting' => true];
    }

    private function finalizeVerifiedPayment(int $orderId, string $status, string $channel): void
    {
        if (!in_array($status, ['success', 'failed'], true)) {
            return;
        }

        $fresh = $this->orders->getById($orderId);
        if (!$fresh) {
            return;
        }

        if (!in_array((string)($fresh['merchant_callback_status'] ?? ''), ['success', 'skipped'], true)) {
            $this->callbacks->queueAfterPayment($orderId);
        }

        if ($status === 'success') {
            (new PaymentSuccessEmailService())->sendIfEligible($orderId, $channel);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function verifyPayloadHash(array $payload): bool
    {
        try {
            $cfg = $this->settings->getPayfastRuntimeConfig();

            return PayFastClient::verifyValidationHash($payload, $cfg['secured_key'], $cfg['merchant_id']);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{
     *   order: array<string, mixed>,
     *   merchant: null,
     *   redirect_url: null,
     *   home_url: null,
     *   display: string,
     *   awaiting_ipn: bool,
     *   basket_id: null
     * }
     */
    private function emptyReturnResult(): array
    {
        return [
            'order' => [],
            'merchant' => null,
            'redirect_url' => null,
            'home_url' => null,
            'display' => 'pending',
            'awaiting_ipn' => false,
            'basket_id' => null,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function inferReturnPageOutcome(array $payload): string
    {
        $payload = OrderManager::enrichPayfastPayload($payload);
        $normalized = OrderManager::normalizeStatusFromCallback($payload, 1);
        if ($normalized === 'success') {
            return 'success';
        }
        if ($normalized === 'failed') {
            return 'failed';
        }

        return 'pending';
    }

    /**
     * PayFast cancel/fail returns sometimes omit validation_hash; still persist failed + merchant redirect.
     *
     * @param array<string, mixed> $payload
     */
    public static function isTrustworthyReturnFailure(array $payload): bool
    {
        $basket = trim((string) ($payload['basket_id'] ?? $payload['merchant_reference_id'] ?? ''));
        if ($basket === '') {
            return false;
        }
        $errCode = trim((string) ($payload['err_code'] ?? ''));
        if ($errCode !== '' && $errCode !== '000') {
            return true;
        }
        $txn = strtoupper(trim((string) ($payload['transaction_status'] ?? '')));
        if ($txn === 'FAILED' || str_contains($txn, 'FAIL')) {
            return true;
        }
        $msg = strtoupper(trim((string) ($payload['err_msg'] ?? '')));
        if (str_contains($msg, 'CANCEL') || str_contains($msg, 'FAIL')) {
            return true;
        }

        return false;
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function mergeReturnPayloadForDisplay(array $order, array $payload): array
    {
        $mapped = OrderManager::mapPayfastPayloadToOrderColumns($payload);
        foreach (['amount', 'transaction_currency', 'transaction_id', 'payment_datetime', 'customer_name', 'err_msg'] as $key) {
            if (isset($mapped[$key]) && $mapped[$key] !== null && $mapped[$key] !== '') {
                $order[$key] = $mapped[$key];
            }
        }

        return $order;
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $merchant
     */
    private function buildMerchantRedirectUrl(array $order, array $merchant, bool $success): ?string
    {
        $target = $success
            ? trim((string)($merchant['success_url'] ?? ''))
            : trim((string)($merchant['fail_url'] ?? $merchant['success_url'] ?? ''));
        if ($target === '' || !filter_var($target, FILTER_VALIDATE_URL)) {
            return null;
        }

        $params = $this->callbacks->buildRedirectQueryParams($order, $merchant);

        return $target . (str_contains($target, '?') ? '&' : '?') . http_build_query($params);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadMerchantRow(int $merchantUserId): ?array
    {
        if ($merchantUserId <= 0) {
            return null;
        }
        $stmt = Database::getConnection()->prepare(
            'SELECT id, success_url, fail_url, private_key, website_url FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $merchantUserId]);

        return $stmt->fetch() ?: null;
    }

    /**
     * @param array<string, mixed>|null $merchant
     */
    private function merchantHomeUrl(?array $merchant): ?string
    {
        if (!$merchant) {
            return null;
        }
        $home = trim((string)($merchant['website_url'] ?? ''));
        if ($home !== '' && filter_var($home, FILTER_VALIDATE_URL)) {
            return $home;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function collectRequestPayload(): array
    {
        $payload = array_merge($_GET ?? [], $_POST ?? []);
        if ($payload !== []) {
            return $payload;
        }
        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            parse_str($raw, $parsed);
            if (is_array($parsed) && $parsed !== []) {
                return $parsed;
            }
            $json = json_decode($raw, true);
            if (is_array($json)) {
                return $json;
            }
        }

        return [];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    private function resolveOrder(array $payload): ?array
    {
        $candidates = [
            $payload['basket_id'] ?? null,
            $payload['BASKET_ID'] ?? null,
            $payload['merchant_reference_id'] ?? null,
            $payload['client_order_id'] ?? null,
            $payload['bill_number'] ?? null,
            $payload['BillNumber'] ?? null,
        ];
        foreach ($candidates as $key) {
            $lookup = trim((string) $key);
            if ($lookup === '') {
                continue;
            }
            $order = $this->orders->findOrderByLookup($lookup);
            if ($order !== null) {
                return $order;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    private function attachMerchantBrandToOrder(array $order, int $merchantUserId): array
    {
        if (trim((string)($order['merchant_brand_name'] ?? '')) !== '') {
            return $order;
        }
        if ($merchantUserId <= 0) {
            return $order;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT brand_name, name FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $merchantUserId]);
        $row = $stmt->fetch();
        if (!$row) {
            return $order;
        }

        $brand = trim((string)($row['brand_name'] ?? ''));
        $order['merchant_brand_name'] = $brand !== '' ? $brand : trim((string)($row['name'] ?? ''));

        return $order;
    }
}