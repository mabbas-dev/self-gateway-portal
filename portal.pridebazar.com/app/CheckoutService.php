<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

class CheckoutService
{
    private PDO $db;
    private GatewaySettingsManager $settings;
    private PayFastClient $payfast;
    private OrderManager $orders;

    private const SESSION_TTL_MINUTES = 30;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->settings = new GatewaySettingsManager();
        $this->payfast = new PayFastClient();
        $this->orders = new OrderManager();
    }

    /**
     * @param array<string, mixed> $merchant
     * @param array<string, mixed> $payload decoded JSON body
     * @return array{success: bool, http?: int, data?: array<string, mixed>, error?: string}
     */
    public function createPayment(array $merchant, array $payload): array
    {
        $validation = $this->validatePaymentPayload($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'http' => 422, 'error' => $validation['error']];
        }

        $fields = $validation['fields'];
        $merchantId = (int)$merchant['id'];

        $existing = $this->orders->findByMerchantClientOrderId($merchantId, $fields['client_order_id']);
        if ($existing) {
            $status = (string)($existing['status_normalized'] ?? 'created');
            if (in_array($status, ['created', 'pending_gateway'], true)) {
                $session = $this->findActiveSessionForOrder((int)$existing['id']);
                if ($session) {
                    require_once dirname(__DIR__) . '/config/gateway.php';

                    return [
                        'success' => true,
                        'http'    => 200,
                        'data'    => [
                            'checkout_url'    => gateway_checkout_url($session['token']),
                            'basket_id'       => $existing['basket_id'],
                            'client_order_id' => $existing['client_order_id'],
                            'amount'          => (float)$existing['amount'],
                            'currency'        => $existing['transaction_currency'] ?? 'PKR',
                            'expires_at'      => $session['expires_at'],
                            'reused'          => true,
                        ],
                    ];
                }
            }

            return [
                'success' => false,
                'http'    => 409,
                'error'   => 'client_order_id already exists with status: ' . $status,
            ];
        }

        if (!$this->settings->isConfigured()) {
            return ['success' => false, 'http' => 503, 'error' => 'Payment gateway is not configured.'];
        }

        $cfg = $this->settings->getPayfastRuntimeConfig();
        $basketId = $this->generateBasketId();

        try {
            $token = $this->payfast->getAccessToken($cfg, $fields['amount'], $basketId);
        } catch (RuntimeException $e) {
            return ['success' => false, 'http' => 502, 'error' => $e->getMessage()];
        }

        $orderId = $this->insertOrder($merchant, $fields, $basketId);
        $session = $this->createCheckoutSession($orderId, $token);

        $this->db->prepare(
            'UPDATE orders SET checkout_session_token = :tok, updated_at = NOW() WHERE id = :id'
        )->execute([':tok' => $session['token'], ':id' => $orderId]);

        require_once dirname(__DIR__) . '/config/gateway.php';

        return [
            'success' => true,
            'http'    => 201,
            'data'    => [
                'checkout_url'    => gateway_checkout_url($session['token']),
                'basket_id'       => $basketId,
                'client_order_id' => $fields['client_order_id'],
                'amount'          => $fields['amount'],
                'currency'        => $cfg['currency'],
                'expires_at'      => $session['expires_at'],
            ],
        ];
    }

    /**
     * @return array{valid: bool, error?: string, fields?: array{name: string, email: string, phone: string, amount: float, client_order_id: string}}
     */
    public function validatePaymentPayload(array $payload): array
    {
        $name = trim((string)($payload['name'] ?? ''));
        $email = trim((string)($payload['email'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($payload['phone'] ?? '')) ?? '';
        $clientOrderId = trim((string)($payload['client_order_id'] ?? $payload['unique_client_order'] ?? ''));
        $amountRaw = $payload['amount'] ?? null;

        if ($name === '' || !preg_match('/^[A-Za-z\s]{2,100}$/', $name)) {
            return ['valid' => false, 'error' => 'name must be 2–100 letters/spaces.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'error' => 'Invalid email address.'];
        }
        if ($phone === '' || strlen($phone) < 7 || strlen($phone) > 15) {
            return ['valid' => false, 'error' => 'phone must be 7–15 digits (no +).'];
        }
        if (!preg_match('/^[A-Za-z0-9]{6,10}$/', $clientOrderId)) {
            return ['valid' => false, 'error' => 'client_order_id must be 6–10 alphanumeric characters.'];
        }
        if (!is_numeric($amountRaw)) {
            return ['valid' => false, 'error' => 'amount must be a positive number.'];
        }
        $amount = round((float)$amountRaw, 2);
        if ($amount < 1) {
            return ['valid' => false, 'error' => 'amount must be at least 1.'];
        }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', (string)$amountRaw)) {
            return ['valid' => false, 'error' => 'amount may have at most 2 decimal places.'];
        }

        return [
            'valid'  => true,
            'fields' => [
                'name'            => $name,
                'email'           => $email,
                'phone'           => $phone,
                'amount'          => $amount,
                'client_order_id' => $clientOrderId,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCheckoutSessionByToken(string $token): ?array
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT cs.*, o.*, u.website_url AS merchant_website_url, u.brand_name AS user_brand_name,
                    (cs.expires_at > NOW()) AS checkout_not_expired
             FROM checkout_sessions cs
             INNER JOIN orders o ON o.id = cs.order_id
             LEFT JOIN users u ON u.id = o.merchant_user_id
             WHERE cs.token = :t LIMIT 1'
        );
        $stmt->execute([':t' => $token]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Merchant "Home page URL" from user profile (safe http/https only).
     *
     * @param array<string, mixed> $sessionRow
     */
    public function merchantShopUrlFromSession(array $sessionRow): ?string
    {
        $url = trim((string)($sessionRow['merchant_website_url'] ?? ''));
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $scheme = strtolower((string)(parse_url($url, PHP_URL_SCHEME) ?? ''));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayfastFormParams(array $sessionRow): array
    {
        $cfg = $this->settings->getPayfastRuntimeConfig();
        require_once dirname(__DIR__) . '/config/gateway.php';

        $amount = (float)($sessionRow['amount'] ?? 0);
        $basketId = (string)($sessionRow['basket_id'] ?? '');
        $token = (string)($sessionRow['payfast_access_token'] ?? '');

        return [
            'CURRENCY_CODE'          => $cfg['currency'],
            'MERCHANT_ID'            => $cfg['merchant_id'],
            'MERCHANT_NAME'          => $this->checkoutMerchantDisplayName($sessionRow, $cfg),
            'TOKEN'                  => $token,
            'SUCCESS_URL'            => gateway_payment_return_url(),
            'FAILURE_URL'            => gateway_payment_return_url(),
            'CHECKOUT_URL'           => gateway_payfast_ipn_url(),
            'CUSTOMER_EMAIL_ADDRESS' => (string)($sessionRow['payee_email'] ?? ''),
            'CUSTOMER_MOBILE_NO'     => (string)($sessionRow['payee_phone'] ?? ''),
            'CUSTOMER_NAME'          => (string)($sessionRow['payee_name'] ?? ''),
            'TXNAMT'                 => $amount,
            'BASKET_ID'              => $basketId,
            'ORDER_DATE'             => date('Y-m-d'),
            'SIGNATURE'              => bin2hex(random_bytes(8)),
            'VERSION'                => 'MERCHANT-CART-0.1',
            'TXNDESC'                => 'Order ' . ($sessionRow['client_order_id'] ?? $basketId),
            'PROCCODE'               => '00',
            'TRAN_TYPE'              => 'ECOMM_PURCHASE',
            'RECURRING_TXN'          => 'no',
        ];
    }

    public function markCheckoutUsed(string $sessionToken, int $orderId): void
    {
        $this->db->prepare(
            'UPDATE checkout_sessions SET used_at = NOW() WHERE token = :t AND used_at IS NULL'
        )->execute([':t' => $sessionToken]);
        $this->db->prepare(
            'UPDATE orders SET link_given = 1, status_normalized = \'pending_gateway\', updated_at = NOW()
             WHERE id = :id AND status_normalized = \'created\''
        )->execute([':id' => $orderId]);
    }

    /**
     * @param array<string, mixed> $merchant
     * @param array<string, mixed> $fields
     */
    private function insertOrder(array $merchant, array $fields, string $basketId): int
    {
        $brandName = trim((string)($merchant['brand_name'] ?? ''));

        $stmt = $this->db->prepare(
            'INSERT INTO orders (
                merchant_user_id, merchant_name, merchant_brand_name, merchant_email, merchant_public_key,
                client_order_id, basket_id, merchant_reference_id,
                payee_name, payee_email, payee_phone,
                amount, transaction_currency, status_normalized, merchant_callback_status
             ) VALUES (
                :uid, :mname, :mbrand, :memail, :mpk,
                :client_oid, :basket, :merchant_ref,
                :pname, :pemail, :pphone,
                :amount, :cur, \'created\', \'pending\'
             )'
        );
        $stmt->execute([
            ':uid'        => (int)$merchant['id'],
            ':mname'      => $merchant['name'],
            ':mbrand'     => $brandName !== '' ? $brandName : null,
            ':memail'     => $merchant['email'],
            ':mpk'        => $merchant['public_key'],
            ':client_oid'    => $fields['client_order_id'],
            ':basket'        => $basketId,
            ':merchant_ref'  => $basketId,
            ':pname'         => $fields['name'],
            ':pemail'     => $fields['email'],
            ':pphone'     => $fields['phone'],
            ':amount'     => $fields['amount'],
            ':cur'        => 'PKR',
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * @return array{token: string, expires_at: string}
     */
    private function createCheckoutSession(int $orderId, string $payfastToken): array
    {
        $token = bin2hex(random_bytes(32));
        $expStmt = $this->db->query(
            'SELECT DATE_FORMAT(DATE_ADD(NOW(), INTERVAL ' . (int)self::SESSION_TTL_MINUTES . ' MINUTE), \'%Y-%m-%d %H:%i:%s\')'
        );
        $expires = (string)$expStmt->fetchColumn();
        $this->db->prepare(
            'INSERT INTO checkout_sessions (token, order_id, payfast_access_token, expires_at)
             VALUES (:tok, :oid, :pt, :exp)'
        )->execute([
            ':tok' => $token,
            ':oid' => $orderId,
            ':pt'  => $payfastToken,
            ':exp' => $expires,
        ]);

        return ['token' => $token, 'expires_at' => $expires];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findActiveSessionForOrder(int $orderId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM checkout_sessions
             WHERE order_id = :oid AND used_at IS NULL AND expires_at > NOW()
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':oid' => $orderId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function generateBasketId(): string
    {
        return 'GT' . date('ymdHis') . random_int(1000, 9999);
    }

    /**
     * @param array<string, mixed> $sessionRow
     * @param array{merchant_name?: string} $cfg
     */
    private function checkoutMerchantDisplayName(array $sessionRow, array $cfg): string
    {
        $fromOrder = trim((string)($sessionRow['merchant_brand_name'] ?? ''));
        if ($fromOrder !== '') {
            return $fromOrder;
        }
        $fromUser = trim((string)($sessionRow['user_brand_name'] ?? ''));
        if ($fromUser !== '') {
            return $fromUser;
        }
        $gateway = trim((string)($cfg['merchant_name'] ?? ''));
        if ($gateway !== '') {
            return $gateway;
        }

        return 'Gateway';
    }
}