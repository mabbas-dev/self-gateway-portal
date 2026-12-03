<?php
declare(strict_types=1);

use UserApp\MerchantOrderService;

require_once __DIR__ . '/../layout/merchant-badge.php';
require_once __DIR__ . '/../layout/portal-nav.php';
require_once __DIR__ . '/../../../views/partials/return-visitor.php';

$payBadge = MerchantOrderService::paymentStatusBadge((string)($order['status_normalized'] ?? ''));
$pipeBadge = MerchantOrderService::pipelineBadge((string)($order['pipeline'] ?? ''));
$chanBadge = MerchantOrderService::channelBadge($order);

$dl = static function (string $label, mixed $val): void {
    $empty = $val === null || $val === '';
    echo '<div class="min-w-0">';
    echo '<dt class="text-[10px] uppercase tracking-wider text-slate-500">' . e($label) . '</dt>';
    echo '<dd class="mt-0.5 text-xs font-medium text-slate-900 break-all">';
    echo $empty ? '<span class="text-slate-400 font-normal">—</span>' : e((string)$val);
    echo '</dd></div>';
};

$fmtMoney = static function (?float $amount, string $currency = 'PKR'): ?string {
    if ($amount === null) {
        return null;
    }
    return $currency . ' ' . number_format($amount, 2);
};
?>
<div class="space-y-5 text-left">
    <div class="flex flex-wrap items-center gap-2 pb-3 border-b border-slate-100">
        <?php merchant_render_badge($payBadge); ?>
        <?php merchant_render_badge($pipeBadge); ?>
        <?php merchant_render_badge($chanBadge); ?>
        <?php if ((int)($order['link_given'] ?? 0) === 1): ?>
            <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-medium text-slate-600">Link given</span>
        <?php endif; ?>
        <?php if (!empty($order['transaction_status'])): ?>
            <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-mono text-slate-600">Txn: <?= e((string)$order['transaction_status']) ?></span>
        <?php endif; ?>
    </div>

    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Customer</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php
            $dl('Customer name', $order['customer_name'] ?? $order['customer_first_name'] ?? null);
            $dl('Email', $order['email_address'] ?? $order['payee_email'] ?? null);
            $dl('Mobile', $order['mobile_no'] ?? $order['payee_phone'] ?? null);
            $dl('Payee name', $order['payee_name'] ?? null);
            ?>
        </dl>
    </section>

    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Amounts &amp; fees</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php
            $currency = (string)($order['transaction_currency'] ?? 'PKR');
            $dl('Order amount', $fmtMoney(isset($order['amount']) ? (float)$order['amount'] : null, $currency));
            $dl('Merchant amount', $fmtMoney(isset($order['merchant_amount']) ? (float)$order['merchant_amount'] : null, $currency));
            $dl('Transaction amount', $fmtMoney(isset($order['transaction_amount']) ? (float)$order['transaction_amount'] : null, $currency));
            $dl('Transaction fee', $fmtMoney(isset($order['all_transaction_fee']) ? (float)$order['all_transaction_fee'] : null, $currency));
            $dl('Currency', $currency);
            $dl('Discounted', $order['discounted_amount'] ?? null);
            $dl('Payment type', $order['payment_type_name'] ?? null);
            $feePct = $order['payment_type_fee_percent'] ?? null;
            $dl('Fee %', $feePct !== null && $feePct !== '' ? $feePct . '%' : null);
            $dl('Fee applied', (int)($order['payment_fee_applied'] ?? 0) ? 'Yes' : 'No');
            ?>
        </dl>
    </section>

    <?php $settle = (string)($order['settlement_status'] ?? 'none'); ?>
    <?php if ($settle !== 'none'): ?>
    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Settlement</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php
            $dl('Status', ucfirst($settle));
            $dl('Settlement date', !empty($order['settlement_date']) ? MerchantOrderService::formatDisplayDate((string)$order['settlement_date']) : null);
            $dl('Amount settled', $fmtMoney(isset($order['amount_settled']) ? (float)$order['amount_settled'] : null, $currency));
            $dl('Payout transaction ID', $order['settlement_transaction_id'] ?? null);
            ?>
        </dl>
    </section>
    <?php endif; ?>

    <?php
    $refund = (string)($order['refund_status'] ?? 'none');
    if ($refund !== 'none'):
        $rb = MerchantOrderService::refundStatusBadge($refund);
    ?>
    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Refund</h3>
        <div class="space-y-2">
            <div><?php merchant_render_badge($rb); ?></div>
            <?php if (!empty($order['refund_reason'])): ?>
                <p class="text-xs text-slate-600 leading-relaxed"><?= e((string)$order['refund_reason']) ?></p>
            <?php endif; ?>
            <?php if (!empty($order['refund_requested_display'])): ?>
                <p class="text-[11px] text-slate-500">Requested: <?= e((string)$order['refund_requested_display']) ?></p>
            <?php endif; ?>
            <?php if (!empty($order['refund_resolved_display'])): ?>
                <p class="text-[11px] text-slate-500">Resolved: <?= e((string)$order['refund_resolved_display']) ?></p>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php
    $payFinal = in_array((string)($order['status_normalized'] ?? ''), ['success', 'failed'], true);
    $mcb = (string)($order['merchant_callback_status'] ?? 'pending');
    ?>
    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Callbacks</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-3">
            <?php
            $ipnAt = $order['payfast_ipn_received_at'] ?? null;
            $dl('Payment notification', $ipnAt ? 'Received' : ($payFinal ? 'Not received' : 'Pending payment'));
            $dl('Hash verified', $ipnAt ? ((int)($order['payfast_ipn_verified'] ?? 0) ? 'Yes' : 'No') : '—');
            $dl('Your webhook', $payFinal ? ucfirst($mcb) : 'After payment');
            $dl('Last attempt', $order['merchant_callback_last_at'] ?? null);
            $dl('Last error', $order['merchant_callback_last_error'] ?? null);
            ?>
        </dl>
        <?php if ($payFinal && $mcb !== 'success'): ?>
            <form method="post" action="<?= portal_url('/orders/resend-callback') ?>" class="pt-1">
                <input type="hidden" name="csrf_token" value="<?= user_csrf_token() ?>">
                <input type="hidden" name="order_id" value="<?= (int)($order['id'] ?? 0) ?>">
                <button type="submit" class="text-[11px] px-2.5 py-1.5 rounded-md border border-slate-200 bg-white font-semibold text-slate-700 hover:bg-slate-50">Resend callback</button>
            </form>
        <?php endif; ?>
    </section>

    <?php if (merchant_portal_can(\UserApp\MerchantPortalAccess::FEATURE_CHECKOUT_VISITOR)): ?>
    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Customer visit (checkout)</h3>
        <?php render_return_visitor_detail($order); ?>
        <?php if (order_has_return_visitor($order)): ?>
            <div class="mt-3">
                <button type="button"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                        data-visitor="<?= e(return_visitor_payload_json($order)) ?>"
                        onclick="openReturnVisitorModal(this)">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                    Open in panel
                </button>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Payment / gateway</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php
            $dl('Client order ID', $order['client_order_id'] ?? null);
            $dl('Transaction ID', $order['transaction_id'] ?? null);
            $dl('Customer account', $order['customer_account'] ?? null);
            $dl('Payment date', $order['payment_date_display'] ?? MerchantOrderService::formatDisplayDate((string)($order['payment_datetime'] ?? $order['created_at'] ?? '')));
            $dl('Bill number', $order['bill_number'] ?? null);
            $dl('Error code', $order['err_code'] ?? null);
            $dl('Error message', $order['err_msg'] ?? null);
            ?>
        </dl>
    </section>

    <?php if (!empty($order['masked_pan']) || !empty($order['authorization_code'])): ?>
    <section>
        <h3 class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3">Card</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php
            $dl('Masked PAN', $order['masked_pan'] ?? null);
            $dl('Authorization code', $order['authorization_code'] ?? null);
            $dl('International', $order['is_international'] ?? null);
            ?>
        </dl>
    </section>
    <?php endif; ?>
</div>