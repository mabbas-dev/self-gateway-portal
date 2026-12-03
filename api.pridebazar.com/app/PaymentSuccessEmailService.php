<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Sends payee + merchant email when payment is success (if SMTP enabled).
 */
final class PaymentSuccessEmailService
{
    private const PAYEE_STATUS_COLUMN = 'payment_success_email_status';
    private const MERCHANT_STATUS_COLUMN = 'payment_success_email_merchant_status';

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
     * Called after successful IPN. Safe to call multiple times (idempotent per recipient).
     */
    public function sendIfEligible(int $orderId, string $trigger = 'ipn'): void
    {
        if (!$this->settings->isSmtpEnabled()) {
            return;
        }

        $manual = $trigger === 'manual';

        $order = $this->orders->getById($orderId);
        if (!$order) {
            return;
        }

        if ((string) ($order['status_normalized'] ?? '') !== 'success') {
            return;
        }

        $payeeEmail = self::resolveCustomerEmail($order);
        $merchantUserId = (int) ($order['merchant_user_id'] ?? 0);
        $merchant = $merchantUserId > 0 ? $this->fetchMerchant($merchantUserId) : null;
        $merchantEmail = $merchant ? self::resolveMerchantEmail($merchant) : null;

        if ($manual && $merchantEmail !== null && self::normalizeEmailStatus($order['payment_success_email_merchant_status'] ?? 'none') === 'sent') {
            $this->markMerchantStatus($orderId, 'none', null);
            $order = $this->orders->getById($orderId) ?? $order;
        }

        $payeeStatus = self::normalizeEmailStatus($order['payment_success_email_status'] ?? 'none');
        $merchantStatus = self::normalizeEmailStatus($order['payment_success_email_merchant_status'] ?? 'none');

        $payeeNeeds = $payeeEmail !== null && !in_array($payeeStatus, ['sent', 'skipped'], true);
        $merchantNeeds = $merchantEmail !== null && !in_array($merchantStatus, ['sent', 'skipped'], true);

        if (!$payeeNeeds && !$merchantNeeds) {
            return;
        }

        if ($payeeEmail === null && $merchantEmail === null) {
            $this->markPayeeStatus($orderId, 'skipped', 'No payee or merchant email on order.');
            $this->markMerchantStatus($orderId, 'skipped', null);

            return;
        }

        if (!$this->acquireEmailSendLock($orderId)) {
            return;
        }

        try {
            $order = $this->orders->getById($orderId);
            if (!$order) {
                return;
            }

            $payeeStatus = self::normalizeEmailStatus($order['payment_success_email_status'] ?? 'none');
            $merchantStatus = self::normalizeEmailStatus($order['payment_success_email_merchant_status'] ?? 'none');
            $payeeNeeds = $payeeEmail !== null && !in_array($payeeStatus, ['sent', 'skipped'], true);
            $merchantNeeds = $merchantEmail !== null && !in_array($merchantStatus, ['sent', 'skipped'], true);

            if (!$payeeNeeds && !$merchantNeeds) {
                return;
            }

            try {
                $smtp = $this->settings->getSmtpRuntimeConfig();
            } catch (\Throwable $e) {
                if ($payeeNeeds) {
                    $this->markPayeeStatus($orderId, 'failed', $e->getMessage());
                }
                if ($merchantNeeds) {
                    $this->markMerchantStatus($orderId, 'failed', $e->getMessage());
                }

                return;
            }

        $brand = trim((string) ($order['merchant_brand_name'] ?? ''));
        if ($brand === '' && $merchant) {
            $brand = trim((string) ($merchant['brand_name'] ?? ''));
            if ($brand === '') {
                $brand = trim((string) ($merchant['name'] ?? ''));
            }
        }
        if ($brand === '') {
            $brand = 'Store';
        }

        $redirectUrl = null;
        if ($merchant) {
            $redirectUrl = $this->callbacks->buildMerchantSuccessRedirectUrl($order, $merchant);
        }

        $orderLabel = trim((string) ($order['client_order_id'] ?? ''));
        if ($orderLabel === '') {
            $orderLabel = trim((string) ($order['basket_id'] ?? ''));
        }
        if ($orderLabel === '') {
            $orderLabel = '#' . $orderId;
        }

        $amount = trim((string) ($order['amount'] ?? ''));
        if ($amount === '') {
            $amount = trim((string) ($order['transaction_amount'] ?? ''));
        }
        if ($amount === '') {
            $amount = '—';
        }

        $currency = trim((string) ($order['transaction_currency'] ?? 'PKR'));

        $baseCtx = self::buildContextFromOrder($order, $brand, $orderLabel, $amount, $currency, $redirectUrl);
        $customerName = trim((string) ($baseCtx['customer_name'] ?? ''));

        $client = new SmtpClient(
            $smtp['host'],
            $smtp['port'],
            $smtp['encryption'],
            $smtp['username'],
            $smtp['password'],
        );

        $fromEmail = $smtp['from_email'];
        $fromName = $smtp['from_name'] !== '' ? $smtp['from_name'] : $brand;
        $replyTo = $smtp['reply_to'] !== '' ? $smtp['reply_to'] : null;

        if ($payeeNeeds) {
            $this->sendPayeeSuccessEmail(
                $orderId,
                $trigger,
                $client,
                $payeeEmail,
                $customerName,
                $brand,
                $fromEmail,
                $fromName,
                $replyTo,
                $baseCtx,
            );
        }

        if ($merchantNeeds) {
            $this->sendMerchantSuccessEmail(
                $orderId,
                $trigger,
                $client,
                $merchantEmail,
                $merchant,
                $brand,
                $orderLabel,
                $fromEmail,
                $fromName,
                $replyTo,
                $baseCtx,
            );
        }
        } finally {
            $this->releaseEmailSendLock($orderId);
        }
    }

    private static function normalizeEmailStatus(mixed $raw): string
    {
        $s = trim((string) $raw);
        if ($s === '') {
            return 'none';
        }

        return $s;
    }

    private function sendPayeeSuccessEmail(
        int $orderId,
        string $trigger,
        SmtpClient $client,
        string $payeeEmail,
        string $customerName,
        string $brand,
        string $fromEmail,
        string $fromName,
        ?string $replyTo,
        array $baseCtx,
    ): void {
        if (!$this->acquireRecipientLock($orderId, 'payee')) {
            return;
        }

        try {
            if ($this->recipientAlreadySent($orderId, self::PAYEE_STATUS_COLUMN)) {
                return;
            }

            $payeeCtx = $baseCtx;
            $payeeCtx['audience'] = 'payee';

            $client->send([
                'to'         => $payeeEmail,
                'to_name'    => $customerName,
                'subject'    => 'Payment successful — ' . $brand,
                'html'       => PaymentSuccessEmailTemplate::renderHtml($payeeCtx),
                'text'       => PaymentSuccessEmailTemplate::renderText($payeeCtx),
                'from_email' => $fromEmail,
                'from_name'  => $fromName,
                'reply_to'   => $replyTo,
            ]);
            $this->markPayeeStatus($orderId, 'sent', null);
        } catch (\Throwable $e) {
            error_log('Payment success email (payee) failed order ' . $orderId . ' (' . $trigger . '): ' . $e->getMessage());
            $this->markPayeeStatus($orderId, 'failed', $e->getMessage());
        } finally {
            $this->releaseRecipientLock($orderId, 'payee');
        }
    }

    /**
     * @param array<string, mixed>|null $merchant
     * @param array<string, mixed> $baseCtx
     */
    private function sendMerchantSuccessEmail(
        int $orderId,
        string $trigger,
        SmtpClient $client,
        string $merchantEmail,
        ?array $merchant,
        string $brand,
        string $orderLabel,
        string $fromEmail,
        string $fromName,
        ?string $replyTo,
        array $baseCtx,
    ): void {
        if (!$this->acquireRecipientLock($orderId, 'merchant')) {
            return;
        }

        try {
            if ($this->recipientAlreadySent($orderId, self::MERCHANT_STATUS_COLUMN)) {
                return;
            }

            $merchantCtx = $baseCtx;
            $merchantCtx['audience'] = 'merchant';
            $merchantName = trim((string) ($merchant['name'] ?? $brand));

            usleep(400000);

            $client->send([
                'to'         => $merchantEmail,
                'to_name'    => $merchantName !== '' ? $merchantName : $brand,
                'subject'    => 'Payment received — ' . $brand . ' — ' . $orderLabel,
                'html'       => PaymentSuccessEmailTemplate::renderHtml($merchantCtx),
                'text'       => PaymentSuccessEmailTemplate::renderText($merchantCtx),
                'from_email' => $fromEmail,
                'from_name'  => $fromName,
                'reply_to'   => $replyTo,
            ]);
            $this->markMerchantStatus($orderId, 'sent', null);
        } catch (\Throwable $e) {
            error_log('Payment success email (merchant) failed order ' . $orderId . ' (' . $trigger . '): ' . $e->getMessage());
            $this->markMerchantStatus($orderId, 'failed', $e->getMessage());
        } finally {
            $this->releaseRecipientLock($orderId, 'merchant');
        }
    }

    private function recipientAlreadySent(int $orderId, string $column): bool
    {
        $stmt = $this->db->prepare(
            'SELECT `' . $column . '` AS st FROM orders WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $st = self::normalizeEmailStatus($stmt->fetchColumn());

        return in_array($st, ['sent', 'skipped'], true);
    }

    private function acquireEmailSendLock(int $orderId): bool
    {
        $name = 'gw_order_email_' . $orderId;
        $stmt = $this->db->prepare('SELECT GET_LOCK(:name, 12)');
        $stmt->execute([':name' => $name]);

        return (int) $stmt->fetchColumn() === 1;
    }

    private function acquireRecipientLock(int $orderId, string $recipient): bool
    {
        $name = 'gw_order_email_' . $recipient . '_' . $orderId;
        $stmt = $this->db->prepare('SELECT GET_LOCK(:name, 12)');
        $stmt->execute([':name' => $name]);

        return (int) $stmt->fetchColumn() === 1;
    }

    private function releaseRecipientLock(int $orderId, string $recipient): void
    {
        $name = 'gw_order_email_' . $recipient . '_' . $orderId;
        $stmt = $this->db->prepare('SELECT RELEASE_LOCK(:name)');
        $stmt->execute([':name' => $name]);
    }

    private function releaseEmailSendLock(int $orderId): void
    {
        $name = 'gw_order_email_' . $orderId;
        $stmt = $this->db->prepare('SELECT RELEASE_LOCK(:name)');
        $stmt->execute([':name' => $name]);
    }

    /** Clears invalid ENUM/legacy `sending` values that block resend. */
    private function repairStuckEmailStatusColumns(int $orderId): void
    {
        $this->db->prepare(
            "UPDATE orders SET
                payment_success_email_status = IF(payment_success_email_status IN ('', 'sending'), 'none', payment_success_email_status),
                payment_success_email_merchant_status = IF(
                    payment_success_email_merchant_status = 'sending', 'none', payment_success_email_merchant_status),
                updated_at = NOW()
             WHERE id = :id"
        )->execute([':id' => $orderId]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchMerchant(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, brand_name, website_url, success_url, private_key, email FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function markPayeeStatus(int $orderId, string $status, ?string $error): void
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

    private function markMerchantStatus(int $orderId, string $status, ?string $error): void
    {
        $stmt = $this->db->prepare(
            'UPDATE orders SET
                payment_success_email_merchant_status = :st,
                payment_success_email_error = COALESCE(:err, payment_success_email_error),
                updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':st'  => $status,
            ':err' => $error !== null ? substr('Merchant: ' . $error, 0, 500) : null,
            ':id'  => $orderId,
        ]);
    }

    /**
     * @param array<string, mixed> $order
     */
    public static function resolveCustomerEmail(array $order): ?string
    {
        foreach (['payee_email', 'email_address'] as $key) {
            $email = trim((string) ($order[$key] ?? ''));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $merchant
     */
    public static function resolveMerchantEmail(array $merchant): ?string
    {
        $email = trim((string) ($merchant['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    public static function buildContextFromOrder(
        array $order,
        string $brand,
        string $orderId,
        string $amount,
        string $currency,
        ?string $redirectUrl,
    ): array {
        $customerName = trim((string) ($order['payee_name'] ?? ''));
        if ($customerName === '') {
            $customerName = trim((string) ($order['customer_name'] ?? ''));
        }

        $customerEmail = trim((string) ($order['payee_email'] ?? ''));
        if ($customerEmail === '') {
            $customerEmail = trim((string) ($order['email_address'] ?? ''));
        }

        $whatsapp = trim((string) ($order['payee_phone'] ?? ''));
        if ($whatsapp === '') {
            $whatsapp = trim((string) ($order['mobile_no'] ?? ''));
        }

        $paymentDate = trim((string) ($order['payment_datetime'] ?? ''));
        if ($paymentDate === '') {
            $paymentDate = date('Y-m-d H:i:s');
        }

        return [
            'brand_name'         => $brand,
            'amount'             => $amount,
            'currency'           => $currency,
            'order_id'           => $orderId,
            'payment_date'       => $paymentDate,
            'customer_name'      => $customerName !== '' ? $customerName : '—',
            'customer_email'     => $customerEmail !== '' ? $customerEmail : '—',
            'customer_whatsapp'  => $whatsapp !== '' ? $whatsapp : '—',
            'redirect_url'       => $redirectUrl,
            'audience'           => 'payee',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildSamplePreviewContext(string $brandName): array
    {
        $brand = trim($brandName) !== '' ? trim($brandName) : 'Your Store';
        $order = [
            'client_order_id'      => 'ORDER-PREVIEW-1001',
            'basket_id'            => 'basket_preview_demo',
            'transaction_id'       => 'TXN-PREVIEW',
            'payment_datetime'     => date('Y-m-d H:i:s'),
            'payee_name'           => 'Sample Customer',
            'payee_email'          => 'customer@example.com',
            'payee_phone'          => '03001234567',
            'amount'               => '1500.00',
            'transaction_currency' => 'PKR',
        ];

        $params = [
            'client_order_id' => (string) $order['client_order_id'],
            'basket_id'       => (string) $order['basket_id'],
            'amount'          => (string) $order['amount'],
            'status'          => 'success',
            'transaction_id'  => (string) $order['transaction_id'],
            'err_code'        => '',
            'err_msg'         => '',
            'signature'       => 'preview_signature',
        ];
        ksort($params);
        $redirectUrl = 'https://your-website.com/order-success?' . http_build_query($params);

        return self::buildContextFromOrder(
            $order,
            $brand,
            (string) $order['client_order_id'],
            (string) $order['amount'],
            (string) $order['transaction_currency'],
            $redirectUrl,
        );
    }
}