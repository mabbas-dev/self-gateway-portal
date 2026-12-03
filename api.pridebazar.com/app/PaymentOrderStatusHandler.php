<?php

declare(strict_types=1);

namespace App;

class PaymentOrderStatusHandler
{
    private OrderManager $orders;

    public function __construct()
    {
        $this->orders = new OrderManager();
    }

    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->jsonError(405, 'Method not allowed.');
            return;
        }

        $maxBody = 4096;
        $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($contentLength > $maxBody) {
            $this->jsonError(413, 'Request body too large.');
            return;
        }

        $raw = file_get_contents('php://input', false, null, 0, $maxBody + 1);
        if (!is_string($raw) || $raw === '') {
            $this->jsonError(400, 'Request body is required.');
            return;
        }
        if (strlen($raw) > $maxBody) {
            $this->jsonError(413, 'Request body too large.');
            return;
        }

        $auth = new PaymentApiAuth();
        $authResult = $auth->authenticate($raw, get_client_ip());
        if (!$authResult['success']) {
            $this->jsonError($authResult['code'], $authResult['error']);
            return;
        }

        $body = json_decode($raw, true);
        if (!is_array($body)) {
            $this->jsonError(400, 'Invalid JSON body.');
            return;
        }

        $lookup = $this->parseLookup($body);
        if ($lookup === null) {
            return;
        }

        $merchantId = (int)($authResult['merchant']['id'] ?? 0);
        $order = match ($lookup['type']) {
            'client_order_id' => $this->orders->findByMerchantClientOrderId($merchantId, $lookup['value']),
            'basket_id'       => $this->orders->findByMerchantBasketId($merchantId, $lookup['value']),
            default           => null,
        };

        if (!$order) {
            $this->jsonError(404, 'Order not found.');
            return;
        }

        http_response_code(200);
        echo json_encode($this->formatResponse($order), JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param array<string, mixed> $body
     * @return array{type: string, value: string}|null
     */
    private function parseLookup(array $body): ?array
    {
        $clientOrderId = trim((string)($body['client_order_id'] ?? ''));
        $basketId = trim((string)($body['basket_id'] ?? ''));

        if ($clientOrderId === '' && $basketId === '') {
            $this->jsonError(422, 'Provide client_order_id or basket_id.');
            return null;
        }
        if ($clientOrderId !== '' && $basketId !== '') {
            $this->jsonError(422, 'Provide only one of client_order_id or basket_id.');
            return null;
        }

        if ($clientOrderId !== '') {
            if (!preg_match('/^[A-Za-z0-9]{6,10}$/', $clientOrderId)) {
                $this->jsonError(422, 'client_order_id must be 6–10 alphanumeric characters.');
                return null;
            }

            return ['type' => 'client_order_id', 'value' => $clientOrderId];
        }

        if (strlen($basketId) < 8 || strlen($basketId) > 48 || !preg_match('/^[A-Za-z0-9_-]+$/', $basketId)) {
            $this->jsonError(422, 'Invalid basket_id.');
            return null;
        }

        return ['type' => 'basket_id', 'value' => $basketId];
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    private function formatResponse(array $order): array
    {
        $base = (new MerchantCallbackDispatcher())->buildPayload($order);
        $base['event'] = 'order.status';
        $base['merchant_callback_status'] = (string)($order['merchant_callback_status'] ?? 'pending');
        $base['created_at'] = $order['created_at'] ?? null;
        $base['updated_at'] = $order['updated_at'] ?? null;

        return $base;
    }

    private function jsonError(int $code, string $message): void
    {
        http_response_code($code);
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    }
}