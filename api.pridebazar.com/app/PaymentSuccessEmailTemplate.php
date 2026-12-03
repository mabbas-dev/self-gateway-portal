<?php

declare(strict_types=1);

namespace App;

/**
 * Compact merchant-branded payment success email (aligned with checkout success page).
 */
final class PaymentSuccessEmailTemplate
{
    public const DISPUTE_WHATSAPP_DISPLAY = '+923555802311';

    public const DISPUTE_WHATSAPP_WA_LINK = 'https://wa.me/923555802311';

    /**
     * @param array{
     *   brand_name: string,
     *   amount: string,
     *   currency: string,
     *   order_id: string,
     *   payment_date: string,
     *   customer_name: string,
     *   customer_email: string,
     *   customer_whatsapp: string,
     *   redirect_url: string|null,
     *   audience: string
     * } $ctx
     */
    public static function renderHtml(array $ctx): string
    {
        $brand = self::e($ctx['brand_name']);
        $amount = self::e($ctx['amount']);
        $currency = self::e($ctx['currency']);
        $orderId = self::e($ctx['order_id']);
        $paymentDate = self::e($ctx['payment_date']);
        $customerName = self::e($ctx['customer_name']);
        $customerEmail = self::e($ctx['customer_email']);
        $customerWhatsapp = self::e($ctx['customer_whatsapp'] ?? '');
        $redirectUrl = $ctx['redirect_url'] ?? null;
        $audience = (string) ($ctx['audience'] ?? 'payee');
        $isPayee = $audience !== 'merchant';

        $row = static function (string $label, string $value): string {
            if (trim($value) === '' || $value === '—') {
                return '';
            }

            return '<tr>'
                . '<td style="padding:5px 0;color:#64748b;font-size:12px;width:38%;">' . self::e($label) . '</td>'
                . '<td style="padding:5px 0;color:#0f172a;font-size:12px;font-weight:500;text-align:right;">' . self::e($value) . '</td>'
                . '</tr>';
        };

        $metaRows = $row('Payment date', $paymentDate)
            . $row('Customer name', $customerName)
            . $row('Email', $customerEmail)
            . $row('WhatsApp', $customerWhatsapp);

        $cta = '';
        if ($redirectUrl !== null && $redirectUrl !== '') {
            $cta = '<tr><td colspan="2" style="padding:14px 0 4px;text-align:center;">'
                . '<a href="' . self::e($redirectUrl) . '" style="display:inline-block;background:#0f172a;color:#ffffff;text-decoration:none;font-size:13px;font-weight:600;padding:10px 22px;border-radius:8px;">'
                . 'View order on website</a></td></tr>';
        }

        $disputeBlock = '';
        if ($isPayee) {
            $wa = self::e(self::DISPUTE_WHATSAPP_WA_LINK);
            $waLabel = self::e(self::DISPUTE_WHATSAPP_DISPLAY);
            $disputeBlock = '<tr><td colspan="2" style="padding:16px 0 4px;text-align:center;">'
                . '<a href="' . $wa . '" style="display:inline-block;background:#059669;color:#ffffff;text-decoration:none;font-size:12px;font-weight:600;padding:12px 16px;border-radius:8px;line-height:1.45;max-width:280px;">'
                . 'If any dispute or refund issue contact us<br><span style="font-size:13px;">' . $waLabel . '</span></a>'
                . '</td></tr>';
        }

        $intro = $isPayee
            ? 'Payment successful'
            : 'New payment received';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Payment successful</title>
</head>
<body style="margin:0;padding:0;background:#fafafa;font-family:Inter,-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#fafafa;padding:20px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" style="max-width:340px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
<tr><td style="padding:18px 20px 10px;text-align:center;">
<div style="width:36px;height:36px;margin:0 auto 10px;border-radius:50%;background:#ecfdf5;border:1px solid #a7f3d0;line-height:36px;font-size:16px;color:#047857;">✓</div>
<h1 style="margin:0 0 4px;font-size:17px;font-weight:700;letter-spacing:-0.02em;">{$brand}</h1>
<p style="margin:0;font-size:12px;color:#64748b;">{$intro}</p>
</td></tr>
<tr><td style="padding:4px 20px 16px;">
<table role="presentation" width="100%" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;">
<tr><td style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:0.06em;">Amount</td></tr>
<tr><td style="font-size:20px;font-weight:700;padding:2px 0 10px;">{$currency} {$amount}</td></tr>
<tr><td style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:0.06em;">Order ID</td></tr>
<tr><td style="font-size:13px;font-weight:600;padding:2px 0 0;">{$orderId}</td></tr>
</table>
</td></tr>
<tr><td style="padding:0 20px 6px;">
<table role="presentation" width="100%">
{$metaRows}
{$cta}
{$disputeBlock}
</table>
</td></tr>
<tr><td style="padding:10px 20px 16px;font-size:10px;color:#94a3b8;text-align:center;line-height:1.45;">
Payment completed at {$brand}.
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
HTML;
    }

    /**
     * @param array<string, mixed> $ctx
     */
    public static function renderText(array $ctx): string
    {
        $audience = (string) ($ctx['audience'] ?? 'payee');
        $isPayee = $audience !== 'merchant';

        $lines = [
            ($ctx['brand_name'] ?? '') . ' — ' . ($isPayee ? 'Payment successful' : 'New payment received'),
            '',
            'Amount: ' . ($ctx['currency'] ?? 'PKR') . ' ' . ($ctx['amount'] ?? ''),
            'Order ID: ' . ($ctx['order_id'] ?? ''),
        ];

        foreach (
            [
                'Payment date'  => $ctx['payment_date'] ?? '',
                'Customer name' => $ctx['customer_name'] ?? '',
                'Email'         => $ctx['customer_email'] ?? '',
                'WhatsApp'      => $ctx['customer_whatsapp'] ?? '',
            ] as $label => $value
        ) {
            $v = trim((string) $value);
            if ($v !== '' && $v !== '—') {
                $lines[] = $label . ': ' . $v;
            }
        }

        if (!empty($ctx['redirect_url'])) {
            $lines[] = '';
            $lines[] = 'Open: ' . $ctx['redirect_url'];
        }

        if ($isPayee) {
            $lines[] = '';
            $lines[] = 'Dispute / refund: contact us on WhatsApp ' . self::DISPUTE_WHATSAPP_DISPLAY;
            $lines[] = self::DISPUTE_WHATSAPP_WA_LINK;
        }

        return implode("\n", $lines);
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}