<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Sends customer email when PayFast IPN marks payment as success (if SMTP enabled).
 */
final class PaymentSuccessEmailService
{
    private PDO $db;
    private OrderManager $orders;
    private GatewaySettingsManager $settings;
    private MerchantCallbackDispatcher $callbacks;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orders = new OrderManager();
        $this->settings = new GatewaySettingsManager();
        $this->callbacks = new MerchantCallbackDispatcher();
    }

    /**
     * Called after successful IPN. Safe to call multiple times (idempotent).
     */
    public function sendIfEligible(int $orderId, string $trigger = 'ipn'): void
    {
        if (!$this->settings->isSmtpEnabled()) {
            return;
        }

        $order = $this->orders->getById($orderId);
        if (!$order) {
            return;
        }

        if ((string)($order['status_normalized'] ?? '') !== 'success') {
            return;
        }

        $status = (string)($order['payment_success_email_status'] ?? 'none');
        if ($status === 'sent' || $status === 'skipped') {
            return;
        }

        $recipient = self::resolveCustomerEmail($order);
        if ($recipient === null) {
            $this->markStatus($orderId, 'skipped', 'No customer email on order (payee_email / email_address).');

            return;
        }

        try {
            $smtp = $this->settings->getSmtpRuntimeConfig();
        } catch (\Throwable $e) {
            $this->markStatus($orderId, 'failed', $e->getMessage());

            return;
        }

        $merchantUserId = (int)($order['merchant_user_id'] ?? 0);
        $merchant = $merchantUserId > 0 ? $this->fetchMerchant($merchantUserId) : null;

        $brand = trim((string)($order['merchant_brand_name'] ?? ''));
        if ($brand === '' && $merchant) {
            $brand = trim((string)($merchant['brand_name'] ?? ''));
            if ($brand === '') {
                $brand = trim((string)($merchant['name'] ?? ''));
            }
        }
        if ($brand === '') {
            $brand = 'Store';
        }

        $redirectUrl = null;
        if ($merchant) {
            $redirectUrl = $this->callbacks->buildMerchantSuccessRedirectUrl($order, $merchant);
        }

        $orderLabel = trim((string)($order['client_order_id'] ?? ''));
        if ($orderLabel === '') {
            $orderLabel = trim((string)($order['basket_id'] ?? ''));
        }
        if ($orderLabel === '') {
            $orderLabel = '#' . $orderId;
        }

        $amount = trim((string)($order['amount'] ?? ''));
        if ($amount === '') {
            $amount = trim((string)($order['transaction_amount'] ?? ''));
        }
        if ($amount === '') {
            $amount = '—';
        }

        $currency = trim((string)($order['transaction_currency'] ?? 'PKR'));

        $ctx = self::buildContextFromOrder($order, $brand, $orderLabel, $amount, $currency, $redirectUrl);

        $customerName = trim((string)($ctx['customer_name'] ?? ''));

        $subject = 'Payment successful — ' . $brand;
        $html = PaymentSuccessEmailTemplate::renderHtml($ctx);
        $text = PaymentSuccessEmailTemplate::renderText($ctx);

        try {
            $client = new SmtpClient(
                $smtp['host'],
                $smtp['port'],
                $smtp['encryption'],
                $smtp['username'],
                $smtp['password'],
            );
            $client->send([
                'to'         => $recipient,
                'to_name'    => $customerName,
                'subject'    => $subject,
                'html'       => $html,
                'text'       => $text,
                'from_email' => $smtp['from_email'],
                'from_name'  => $smtp['from_name'] !== '' ? $smtp['from_name'] : $brand,
                'reply_to'   => $smtp['reply_to'] !== '' ? $smtp['reply_to'] : null,
            ]);
            $this->markStatus($orderId, 'sent', null);
        } catch (\Throwable $e) {
            error_log('Payment success email failed order ' . $orderId . ' (' . $trigger . '): ' . $e->getMessage());
            $this->markStatus($orderId, 'failed', $e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchMerchant(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, brand_name, website_url, success_url, private_key FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

  private function markStatus(int $orderId, string $status, ?string $error): void
    {
        $stmt = $this->db->prepare(
            'UPDATE orders SET
                payment_success_email_status = :st,
                payment_success_email_sent_at = CASE WHEN :st2 = \'sent\' THEN NOW() ELSE payment_success_email_sent_at END,
                payment_success_email_error = :err,
                updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':st'  => $status,
            ':st2' => $status,
            ':err' => $error !== null ? substr($error, 0, 500) : null,
            ':id'  => $orderId,
        ]);
    }

    /**
     * @param array<string, mixed> $order
     */
    public static function resolveCustomerEmail(array $order): ?string
    {
        foreach (['payee_email', 'email_address'] as $key) {
            $email = trim((string)($order[$key] ?? ''));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }

        return null;
    }

    /**
     * @return array{
     *   brand_name: string,
     *   amount: string,
     *   currency: string,
     *   order_id: string,
     *   payment_date: string,
     *   customer_name: string,
     *   customer_email: string,
     *   redirect_url: string|null
     * }
     */
    public static function buildContextFromOrder(
        array $order,
        string $brand,
        string $orderId,
        string $amount,
        string $currency,
        ?string $redirectUrl,
    ): array {
        $customerName = trim((string)($order['payee_name'] ?? ''));
        if ($customerName === '') {
            $customerName = trim((string)($order['customer_name'] ?? ''));
        }

        $customerEmail = trim((string)($order['payee_email'] ?? ''));
        if ($customerEmail === '') {
            $customerEmail = trim((string)($order['email_address'] ?? ''));
        }

        $paymentDate = trim((string)($order['payment_datetime'] ?? ''));
        if ($paymentDate === '') {
            $paymentDate = date('Y-m-d H:i:s');
        }

        return [
            'brand_name'      => $brand,
            'amount'          => $amount,
            'currency'        => $currency,
            'order_id'        => $orderId,
            'payment_date'    => $paymentDate,
            'customer_name'   => $customerName !== '' ? $customerName : '—',
            'customer_email'  => $customerEmail !== '' ? $customerEmail : '—',
            'redirect_url'    => $redirectUrl,
        ];
    }

    /**
     * Same layout as a live payment-success email (sample data for admin SMTP test).
     *
     * @return array{
     *   brand_name: string,
     *   amount: string,
     *   currency: string,
     *   order_id: string,
     *   payment_date: string,
     *   customer_name: string,
     *   customer_email: string,
     *   redirect_url: string|null
     * }
     */
    public static function buildSamplePreviewContext(string $brandName): array
    {
        $brand = trim($brandName) !== '' ? trim($brandName) : 'Your Store';
        $order = [
            'client_order_id'    => 'ORDER-PREVIEW-1001',
            'basket_id'          => 'basket_preview_demo',
            'transaction_id'     => 'TXN-PREVIEW',
            'payment_datetime'   => date('Y-m-d H:i:s'),
            'payee_name'         => 'Sample Customer',
            'payee_email'        => 'customer@example.com',
            'amount'             => '1500.00',
            'transaction_currency' => 'PKR',
        ];

        $params = [
            'client_order_id' => (string)$order['client_order_id'],
            'basket_id'       => (string)$order['basket_id'],
            'amount'          => (string)$order['amount'],
            'status'          => 'success',
            'transaction_id'  => (string)$order['transaction_id'],
            'err_code'        => '',
            'err_msg'         => '',
            'signature'       => 'preview_signature',
        ];
        ksort($params);
        $redirectUrl = 'https://your-website.com/order-success?' . http_build_query($params);

        return self::buildContextFromOrder(
            $order,
            $brand,
            (string)$order['client_order_id'],
            (string)$order['amount'],
            (string)$order['transaction_currency'],
            $redirectUrl,
        );
    }
}