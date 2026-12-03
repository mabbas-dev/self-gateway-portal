<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

class GatewaySettingsManager
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

  /**
   * @return array<string, mixed>|null
   */
  public function get(): ?array
    {
        $stmt = $this->db->query('SELECT * FROM gateway_settings WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function isConfigured(): bool
    {
        $row = $this->get();
        if (!$row) {
            return false;
        }

        return !empty($row['payfast_merchant_id']) && !empty($row['payfast_secured_key_enc']);
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function save(array $input): array
    {
        $merchantId = (int)($input['payfast_merchant_id'] ?? 0);
        $baseUrl = trim((string)($input['payfast_base_url'] ?? 'https://ipg1.apps.net.pk'));
        $currency = strtoupper(trim((string)($input['payfast_currency'] ?? 'PKR')));
        $merchantName = trim((string)($input['merchant_name'] ?? ''));
        $newSecuredKey = trim((string)($input['payfast_secured_key'] ?? ''));

        if ($merchantId <= 0) {
            return ['success' => false, 'error' => 'PayFast Merchant ID is required.'];
        }
        if ($baseUrl === '' || !filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'error' => 'Valid PayFast base URL is required.'];
        }
        if ($currency === '') {
            $currency = 'PKR';
        }

        $existing = $this->get();
        $securedEnc = $existing['payfast_secured_key_enc'] ?? null;

        if ($newSecuredKey !== '') {
            $securedEnc = self::encryptSecret($newSecuredKey);
        } elseif (!$securedEnc) {
            return ['success' => false, 'error' => 'PayFast Secured Key is required.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE gateway_settings SET
                payfast_merchant_id = :mid,
                payfast_secured_key_enc = :sec,
                payfast_base_url = :base,
                payfast_currency = :cur,
                merchant_name = :mname,
                updated_at = NOW()
             WHERE id = 1'
        );
        $stmt->execute([
            ':mid'   => $merchantId,
            ':sec'   => $securedEnc,
            ':base'  => rtrim($baseUrl, '/'),
            ':cur'   => $currency,
            ':mname' => $merchantName !== '' ? $merchantName : null,
        ]);

        return ['success' => true];
    }

    public function isSmtpEnabled(): bool
    {
        $row = $this->get();

        return $row && (int)($row['smtp_enabled'] ?? 0) === 1;
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function saveSmtp(array $input): array
    {
        $enabled = !empty($input['smtp_enabled']) ? 1 : 0;
        $host = trim((string)($input['smtp_host'] ?? ''));
        $port = (int)($input['smtp_port'] ?? 587);
        if ($port <= 0 || $port > 65535) {
            $port = 587;
        }
        $encryption = strtolower(trim((string)($input['smtp_encryption'] ?? 'tls')));
        if (!in_array($encryption, ['none', 'tls', 'ssl'], true)) {
            $encryption = 'tls';
        }
        $username = trim((string)($input['smtp_username'] ?? ''));
        $fromEmail = trim((string)($input['smtp_from_email'] ?? ''));
        $fromName = trim((string)($input['smtp_from_name'] ?? ''));
        $replyTo = trim((string)($input['smtp_reply_to'] ?? ''));
        $newPassword = trim((string)($input['smtp_password'] ?? ''));

        if ($enabled === 1) {
            if ($host === '') {
                return ['success' => false, 'error' => 'SMTP host is required when email is enabled.'];
            }
            if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'error' => 'A valid From email address is required.'];
            }
            if ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'error' => 'Reply-To must be a valid email address.'];
            }
        }

        $existing = $this->get();
        $passEnc = $existing['smtp_password_enc'] ?? null;
        if ($newPassword !== '') {
            $passEnc = self::encryptSecret($newPassword);
        } elseif ($enabled === 1 && empty($passEnc) && $username !== '') {
            return ['success' => false, 'error' => 'SMTP password is required.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE gateway_settings SET
                smtp_enabled = :en,
                smtp_host = :host,
                smtp_port = :port,
                smtp_encryption = :enc,
                smtp_username = :user,
                smtp_password_enc = :pass,
                smtp_from_email = :from_email,
                smtp_from_name = :from_name,
                smtp_reply_to = :reply,
                updated_at = NOW()
             WHERE id = 1'
        );
        $stmt->execute([
            ':en'         => $enabled,
            ':host'       => $host !== '' ? $host : null,
            ':port'       => $port,
            ':enc'        => $encryption,
            ':user'       => $username !== '' ? $username : null,
            ':pass'       => $passEnc,
            ':from_email' => $fromEmail !== '' ? $fromEmail : null,
            ':from_name'  => $fromName !== '' ? $fromName : null,
            ':reply'      => $replyTo !== '' ? $replyTo : null,
        ]);

        return ['success' => true];
    }

    /**
     * @return array{
     *   host: string,
     *   port: int,
     *   encryption: string,
     *   username: string,
     *   password: string,
     *   from_email: string,
     *   from_name: string,
     *   reply_to: string
     * }
     */
    public function getSmtpRuntimeConfig(bool $requireEnabled = true): array
    {
        $row = $this->get();
        if (!$row || ($requireEnabled && empty($row['smtp_enabled']))) {
            throw new RuntimeException($requireEnabled ? 'SMTP is not enabled.' : 'SMTP is not configured.');
        }

        $host = trim((string)($row['smtp_host'] ?? ''));
        if ($host === '') {
            throw new RuntimeException('SMTP host is not configured.');
        }

        $fromEmail = trim((string)($row['smtp_from_email'] ?? ''));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP From email is not configured.');
        }

        $password = '';
        if (!empty($row['smtp_password_enc'])) {
            $password = self::decryptSecret((string)$row['smtp_password_enc']);
        }

        return [
            'host'        => $host,
            'port'        => (int)($row['smtp_port'] ?? 587),
            'encryption'  => (string)($row['smtp_encryption'] ?? 'tls'),
            'username'    => trim((string)($row['smtp_username'] ?? '')),
            'password'    => $password,
            'from_email'  => $fromEmail,
            'from_name'   => trim((string)($row['smtp_from_name'] ?? '')),
            'reply_to'    => trim((string)($row['smtp_reply_to'] ?? '')),
        ];
    }

    /**
     * @param 'customer'|'merchant'|'both' $template
     * @return array{success: bool, error?: string, message?: string}
     */
    public function sendSmtpTest(string $toEmail, string $template = 'customer'): array
    {
        $toEmail = trim($toEmail);
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Enter a valid test email address.'];
        }

        $template = strtolower(trim($template));
        if (!in_array($template, ['customer', 'merchant', 'both'], true)) {
            $template = 'customer';
        }

        $row = $this->get();
        if (!$row || trim((string)($row['smtp_host'] ?? '')) === '') {
            return ['success' => false, 'error' => 'Save SMTP host and From email before sending a test.'];
        }

        $brand = trim((string)($row['smtp_from_name'] ?? ''));
        if ($brand === '') {
            $brand = trim((string)($row['merchant_name'] ?? ''));
        }
        if ($brand === '') {
            $brand = 'Your Store';
        }

        try {
            $smtp = $this->getSmtpRuntimeConfig(false);
            $baseCtx = PaymentSuccessEmailService::buildSamplePreviewContext($brand);

            $client = new SmtpClient(
                $smtp['host'],
                $smtp['port'],
                $smtp['encryption'],
                $smtp['username'],
                $smtp['password'],
            );

            $fromName = $smtp['from_name'] !== '' ? $smtp['from_name'] : $brand;
            $replyTo = $smtp['reply_to'] !== '' ? $smtp['reply_to'] : null;
            $errors = [];
            $sent = 0;

            $sendOne = static function (
                string $audience,
                string $toName,
                string $subject
            ) use ($client, $baseCtx, $toEmail, $smtp, $fromName, $replyTo, &$sent, &$errors): void {
                $ctx = $baseCtx;
                $ctx['audience'] = $audience === 'merchant' ? 'merchant' : 'payee';
                $label = $audience === 'merchant' ? 'Merchant' : 'Customer';
                try {
                    $client->send([
                        'to'         => $toEmail,
                        'to_name'    => $toName,
                        'subject'    => $subject,
                        'html'       => PaymentSuccessEmailTemplate::renderHtml($ctx),
                        'text'       => PaymentSuccessEmailTemplate::renderText($ctx),
                        'from_email' => $smtp['from_email'],
                        'from_name'  => $fromName,
                        'reply_to'   => $replyTo,
                    ]);
                    ++$sent;
                } catch (\Throwable $e) {
                    $errors[] = $label . ': ' . $e->getMessage();
                }
            };

            if ($template === 'customer' || $template === 'both') {
                $sendOne(
                    'payee',
                    'Sample Customer',
                    '[Test — Customer] Payment successful — ' . $brand
                );
            }
            if ($template === 'merchant' || $template === 'both') {
                $sendOne(
                    'merchant',
                    $brand,
                    '[Test — Merchant] Payment received — ' . $brand
                );
            }

            if ($sent === 0) {
                return ['success' => false, 'error' => implode('; ', $errors)];
            }

            if ($errors !== []) {
                return [
                    'success' => true,
                    'message' => 'Sent ' . $sent . ' test message(s). ' . implode('; ', $errors),
                ];
            }
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }

        $msg = match ($template) {
            'merchant' => 'Merchant test email sent.',
            'both'     => 'Two test emails sent (customer + merchant).',
            default    => 'Customer test email sent.',
        };

        return ['success' => true, 'message' => $msg];
    }

    public static function maskSmtpPassword(): string
    {
        return '•••••••••••••••• (stored securely)';
    }

    public function getSecuredKeyPlain(): ?string
    {
        $row = $this->get();
        if (!$row || empty($row['payfast_secured_key_enc'])) {
            return null;
        }

        return self::decryptSecret((string)$row['payfast_secured_key_enc']);
    }

    /**
     * @return array{merchant_id: int, secured_key: string, base_url: string, currency: string, merchant_name: string}
     */
    public function getPayfastRuntimeConfig(): array
    {
        $row = $this->get();
        if (!$row) {
            throw new RuntimeException('Gateway settings are not configured.');
        }
        $merchantId = (int)($row['payfast_merchant_id'] ?? 0);
        $secured = $this->getSecuredKeyPlain();
        if ($merchantId <= 0 || $secured === null || $secured === '') {
            throw new RuntimeException('PayFast credentials are incomplete. Configure them in admin settings.');
        }

        return [
            'merchant_id'   => $merchantId,
            'secured_key'   => $secured,
            'base_url'      => rtrim((string)($row['payfast_base_url'] ?? 'https://ipg1.apps.net.pk'), '/'),
            'currency'      => (string)($row['payfast_currency'] ?? 'PKR'),
            'merchant_name' => trim((string)($row['merchant_name'] ?? 'Gateway Merchant')),
        ];
    }

    public static function maskSecuredKey(): string
    {
        return '•••••••••••••••• (stored securely)';
    }

    public static function encryptSecret(string $plain): string
    {
        require_once dirname(__DIR__) . '/config/gateway.php';
        $key = gateway_encryption_key_bytes();
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Could not encrypt secured key.');
        }

        return base64_encode($iv . $tag . $cipher);
    }

    public static function decryptSecret(string $encoded): string
    {
        require_once dirname(__DIR__) . '/config/gateway.php';
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 28) {
            throw new RuntimeException('Invalid encrypted secured key payload.');
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $key = gateway_encryption_key_bytes();
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new RuntimeException('Could not decrypt secured key.');
        }

        return $plain;
    }
}