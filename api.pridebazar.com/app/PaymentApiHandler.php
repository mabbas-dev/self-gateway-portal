<?php

declare(strict_types=1);

namespace App;

class PaymentApiHandler
{
    public function handleCreatePayment(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->jsonError(405, 'Method not allowed.');
            return;
        }

        $maxBody = 65536;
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

        try {
            $service = new CheckoutService();
            $result = $service->createPayment($authResult['merchant'], $body);
        } catch (\Throwable $e) {
            error_log('Payment API error: ' . $e->getMessage());
            $this->jsonError(500, 'Server error while creating payment.');
            return;
        }

        if (!$result['success']) {
            $this->jsonError($result['http'] ?? 400, $result['error'] ?? 'Request failed.');
            return;
        }

        http_response_code($result['http'] ?? 201);
        echo json_encode($result['data'], JSON_UNESCAPED_UNICODE);
    }

    private function jsonError(int $code, string $message): void
    {
        http_response_code($code);
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    }
}