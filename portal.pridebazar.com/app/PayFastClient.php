<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

class PayFastClient
{
    /**
     * @param array{merchant_id: int, secured_key: string, base_url: string, currency: string} $cfg
     */
    public function getAccessToken(array $cfg, float $amount, string $basketId): string
    {
        $url = rtrim($cfg['base_url'], '/') . '/Ecommerce/api/Transaction/GetAccessToken';
        $postFields = http_build_query([
            'MERCHANT_ID'   => $cfg['merchant_id'],
            'SECURED_KEY'   => $cfg['secured_key'],
            'TXNAMT'        => $amount,
            'BASKET_ID'     => $basketId,
            'CURRENCY_CODE' => $cfg['currency'] ?? 'PKR',
        ]);

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Could not initialize cURL.');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_USERAGENT      => 'GatewaySystem/1.0 PayFast Integration',
            CURLOPT_TIMEOUT        => 45,
        ]);
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('PayFast token request failed: ' . $err);
        }

        $payload = json_decode($response, false);
        if (!is_object($payload)) {
            throw new RuntimeException('PayFast returned invalid JSON.');
        }

        $token = $payload->ACCESS_TOKEN ?? '';
        if (!is_string($token) || $token === '') {
            throw new RuntimeException('PayFast did not return an access token.');
        }

        return $token;
    }

    public function postTransactionUrl(array $cfg): string
    {
        return rtrim($cfg['base_url'], '/') . '/Ecommerce/api/Transaction/PostTransaction';
    }

    /**
     * validation_hash = SHA256(basket_id|secured_key|merchant_id|err_code)
     */
    public static function computeValidationHash(
        string $basketId,
        string $securedKey,
        int $merchantId,
        string $errCode
    ): string {
        $raw = $basketId . '|' . $securedKey . '|' . $merchantId . '|' . $errCode;

        return hash('sha256', $raw);
    }

    public static function verifyValidationHash(
        array $payload,
        string $securedKey,
        int $merchantId
    ): bool {
        $received = strtolower(trim((string)($payload['validation_hash'] ?? '')));
        if ($received === '') {
            return false;
        }
        $basketId = trim((string)($payload['basket_id'] ?? $payload['merchant_reference_id'] ?? ''));
        $errCode = trim((string)($payload['err_code'] ?? ''));
        if ($basketId === '') {
            return false;
        }
        $expected = strtolower(self::computeValidationHash($basketId, $securedKey, $merchantId, $errCode));

        return hash_equals($expected, $received);
    }
}