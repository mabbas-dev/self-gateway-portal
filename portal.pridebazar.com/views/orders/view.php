<?php
declare(strict_types=1);
$pageTitle = 'Order ' . ($order['basket_id'] ?? (string)$order['id']);
require __DIR__ . '/../layout/header.php';

require_once __DIR__ . '/../partials/return-visitor.php';

$dl = static function (string $label, mixed $val): void {
    $empty = $val === null || $val === '';
    echo '<div><dt class="text-slate-500 uppercase text-[10px] tracking-wider">' . e($label) . '</dt>';
    echo '<dd class="mt-1 text-xs font-medium text-slate-900 break-all">' . ($empty ? '<span class="text-slate-400 font-normal">—</span>' : e((string)$val)) . '</dd></div>';
};
?>

<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <a href="/admin/orders" class="text-xs text-slate-600 hover:text-slate-900">Order History</a>
                <span class="text-slate-300">/</span>
                <h1 class="text-sm font-semibold text-slate-900 truncate font-mono"><?= e($order['basket_id'] ?? '#' . $order['id']) ?></h1>
            </div>
            <a href="/admin/orders" class="text-xs px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700">Back to list</a>
        </header>

        <main class="app-main app-main--form space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Normalized status</p>
                    <p class="text-sm font-semibold text-slate-900 mt-1"><?= e(ucfirst(str_replace('_', ' ', $order['status_normalized'] ?? 'created'))) ?></p>
                </div>
                <div class="flex flex-wrap gap-2 text-[10px]">
                    <span class="px-2 py-1 rounded border border-slate-200 bg-slate-50">Link given: <?= (int)($order['link_given'] ?? 0) ? 'Yes' : 'No' ?></span>
                    <?php $rs = (string)($order['refund_status'] ?? 'none'); ?>
                    <span class="px-2 py-1 rounded border border-slate-200 bg-slate-50">Refund: <?= e($rs) ?><?= $rs === 'pending' ? ' · ' : '' ?><?php if ($rs === 'pending'): ?><a href="/admin/refunds" class="underline">review</a><?php endif; ?></span>
                    <span class="px-2 py-1 rounded border border-slate-200 font-mono">Txn: <?= e($order['transaction_status'] ?? '—') ?></span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Merchant (snapshot)</h3>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php $dl('Merchant name', $order['merchant_name']); $dl('Merchant email', $order['merchant_email']); $dl('Public key', $order['merchant_public_key']); ?>
                    <?php $dl('Merchant user ID', $order['merchant_user_id'] !== null ? (string)$order['merchant_user_id'] . (empty($order['merchant_user_id']) ? ' (deleted)' : '') : 'N/A'); ?>
                    <?php $dl('Client order ID', $order['client_order_id']); ?>
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Payee (API) &amp; customer (callback)</h3>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php
                    $dl('Payee name', $order['payee_name']);
                    $dl('Payee email', $order['payee_email']);
                    $dl('Payee phone', $order['payee_phone']);
                    $dl('Customer name', $order['customer_name']);
                    $dl('Email address', $order['email_address']);
                    $dl('Mobile no', $order['mobile_no']);
                    ?>
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Amounts &amp; admin fees</h3>
                <dl class="grid grid-cols-1 md:grid-cols-4 gap-5">
                    <?php
                    $dl('Amount', $order['amount']);
                    $dl('Merchant amount', $order['merchant_amount']);
                    $dl('Transaction amount', $order['transaction_amount']);
                    $dl('All transaction fee', $order['all_transaction_fee']);
                    $dl('Currency', $order['transaction_currency']);
                    $dl('Discounted', $order['discounted_amount']);
                    $dl('Payment type (snapshot)', $order['payment_type_name']);
                    $dl('Fee % (snapshot)', $order['payment_type_fee_percent'] !== null ? $order['payment_type_fee_percent'] . '%' : null);
                    $dl('Fee applied', (int)($order['payment_fee_applied'] ?? 0) ? 'Yes' : 'No');
                    ?>
                </dl>
                <?php if (($order['status_normalized'] ?? '') === 'success' && !(int)($order['payment_fee_applied'] ?? 0)): ?>
                    <p class="mt-4 text-xs text-amber-700">
                        <a href="/admin/orders/payment-fees" class="underline font-medium">Assign payment type &amp; fee</a> in the Payment Fee Selector.
                    </p>
                <?php elseif (($order['settlement_status'] ?? '') === 'pending'): ?>
                    <p class="mt-4 text-xs text-emerald-800">
                        <a href="/admin/settlements/pending?basket=<?= urlencode((string)($order['basket_id'] ?? '')) ?>" class="underline font-medium">Record merchant settlement</a> in Pending Settlements.
                    </p>
                <?php elseif (($order['settlement_status'] ?? '') === 'settled'): ?>
                    <p class="mt-4 text-xs text-slate-600">
                        Settled on <?= e($order['settlement_date'] ?? '—') ?> —
                        <a href="/admin/settlements/statements?search=<?= urlencode((string)($order['basket_id'] ?? '')) ?>" class="underline font-medium">View statement</a>
                    </p>
                <?php endif; ?>
            </div>

            <?php if (($order['settlement_status'] ?? 'none') === 'settled'): ?>
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Settlement statement</h3>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php
                    $dl('Settlement date', $order['settlement_date']);
                    $dl('Amount settled', $order['amount_settled'] !== null ? number_format((float)$order['amount_settled'], 2) . ' ' . ($order['transaction_currency'] ?? 'PKR') : null);
                    $dl('Paid by which account', $order['paid_by_account_title']);
                    $dl('Account number', $order['paid_by_account_number']);
                    $dl('Payout transaction ID', $order['settlement_transaction_id']);
                    ?>
                </dl>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Customer visit (checkout)</h3>
                <?php render_return_visitor_detail($order); ?>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">PayFast / gateway</h3>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php
                    $dl('Basket ID', $order['basket_id']);
                    $dl('Merchant reference', $order['merchant_reference_id']);
                    $dl('Transaction ID', $order['transaction_id']);
                    $dl('Payment name', $order['payment_name']);
                    $dl('Payer paid through', $order['payer_paid_through']);
                    $dl('Issuer', $order['issuer_name']);
                    $dl('Payer bank', $order['payer_bank']);
                    $dl('Customer account', $order['customer_account']);
                    $dl('Payment datetime', $order['payment_datetime']);
                    $dl('Order date', $order['order_date']);
                    $dl('Err code', $order['err_code']);
                    $dl('Err message', $order['err_msg']);
                    $dl('Bill number', $order['bill_number']);
                    $dl('X request ID', $order['x_request_id']);
                    $dl('Validation hash', $order['validation_hash']);
                    $dl('Response key', $order['response_key']);
                    $dl('Response key (alt)', $order['response_key_alt']);
                    $dl('Websocket token', $order['websocket_token_key']);
                    $dl('Message ID', $order['message_id']);
                    ?>
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Card / QR extras</h3>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php
                    $dl('Masked PAN', $order['masked_pan']);
                    $dl('Authorization code', $order['authorization_code']);
                    $dl('International', $order['is_international']);
                    $dl('QR title', $order['qr_title']);
                    $dl('QR type', $order['qr_type']);
                    $dl('QR code key', $order['qrcode_key']);
                    $dl('Validation data', $order['validation_data']);
                    $dl('Recurring', $order['recurring_txn']);
                    $dl('Additional value', $order['additional_value']);
                    ?>
                </dl>
            </div>

            <?php
            $cbStatus = (string)($order['merchant_callback_status'] ?? 'pending');
            $ipnAt = $order['payfast_ipn_received_at'] ?? null;
            $ipnVerified = (int)($order['payfast_ipn_verified'] ?? 0) === 1;
            $returnAt = $order['payfast_return_received_at'] ?? null;
            $returnVerified = (int)($order['payfast_return_verified'] ?? 0) === 1;
            $statusVia = (string)($order['payfast_status_updated_via'] ?? 'none');
            $returnSnap = (string)($order['payfast_return_status'] ?? '');
            $ipnSnap = (string)($order['payfast_ipn_status'] ?? '');
            $reconciled = $returnSnap !== '' && $ipnSnap !== '' && $returnSnap !== $ipnSnap;
            $callbackLogs = $callbackLogs ?? [];
            $cbWindowStart = $order['merchant_callback_window_started_at'] ?? null;
            $cbWindowEnd = null;
            if ($cbWindowStart) {
                $ts = strtotime((string)$cbWindowStart);
                if ($ts !== false) {
                    $cbWindowEnd = date('Y-m-d H:i:s', $ts + 1800);
                }
            }
            $showSendCallback = in_array((string)($order['status_normalized'] ?? ''), ['success', 'failed'], true)
                && $cbStatus !== 'success';
            ?>
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">PayFast &amp; merchant callbacks</h3>
                <?php if ($reconciled): ?>
                <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                    Return reported <strong><?= e($returnSnap) ?></strong> and IPN reported <strong><?= e($ipnSnap) ?></strong>.
                    Final order status uses <strong>verified IPN</strong> when it arrives after a browser return.
                </p>
                <?php endif; ?>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php
                    $dl('Status updated via', $statusVia === 'none' ? '—' : ucfirst($statusVia));
                    $dl('Browser return received', $returnAt ? (string)$returnAt : 'Not yet');
                    $dl('Return hash verified', $returnAt ? ($returnVerified ? 'Yes' : 'No') : '—');
                    $dl('Return status snapshot', $returnSnap !== '' ? $returnSnap : '—');
                    $dl('PayFast IPN received', $ipnAt ? (string)$ipnAt : 'Not yet');
                    $dl('IPN hash verified', $ipnAt ? ($ipnVerified ? 'Yes' : 'No') : '—');
                    $dl('IPN status snapshot', $ipnSnap !== '' ? $ipnSnap : '—');
                    $dl('Merchant callback status', $cbStatus);
                    $dl('Callback attempts', (string)($order['merchant_callback_attempts'] ?? '0'));
                    $dl('Auto-retry window', $cbWindowStart ? ((string)$cbWindowStart . ' → ' . (string)$cbWindowEnd) : '—');
                    $dl('Next cron retry', $order['merchant_callback_next_retry_at'] ?? null);
                    $dl('Last callback at', $order['merchant_callback_last_at'] ?? null);
                    $dl('Last callback error', $order['merchant_callback_last_error'] ?? null);
                    $dl('Customer success email', (string)($order['payment_success_email_status'] ?? 'none'));
                    $dl('Merchant success email', (string)($order['payment_success_email_merchant_status'] ?? 'none'));
                    $dl('Email sent at', $order['payment_success_email_sent_at'] ?? null);
                    $dl('Email error', $order['payment_success_email_error'] ?? null);
                    ?>
                </dl>
                <?php if (($order['status_normalized'] ?? '') === 'success'): ?>
                <form method="post" action="/admin/orders/resend-payment-emails" class="pt-2 flex flex-wrap items-center gap-3">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <button type="submit" class="text-xs px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 hover:bg-slate-50 font-medium">Resend payment emails</button>
                    <span class="text-[10px] text-slate-500">Only missing customer or merchant copies are sent.</span>
                </form>
                <?php endif; ?>
                <?php if ($showSendCallback): ?>
                <form method="post" action="/admin/orders/resend-callback" class="pt-2 flex flex-wrap items-center gap-3">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <button type="submit" class="text-xs px-4 py-2 rounded-lg bg-slate-900 text-white hover:bg-slate-800 font-medium">Send merchant callback</button>
                    <span class="text-[10px] text-slate-500">Instant POST + starts a new 30-minute auto-retry window if it fails again.</span>
                </form>
                <?php endif; ?>

                <div class="pt-2 border-t border-slate-100">
                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-600">Webhook delivery log</h4>
                    <p class="text-[10px] text-slate-500 mt-1">Each row is one HTTP POST to the merchant <code class="bg-slate-100 px-0.5 rounded">callback_url</code>. Source: payment (auto), cron (retry), or admin (manual).</p>
                    <?php if ($callbackLogs === []): ?>
                        <p class="mt-3 text-xs text-slate-500 italic">No delivery attempts logged yet.</p>
                    <?php else: ?>
                        <div class="mt-3 space-y-3">
                        <?php foreach ($callbackLogs as $log):
                            $http = (int)($log['http_status'] ?? 0);
                            $ok = $http >= 200 && $http < 300;
                            $trg = (string)($log['triggered_by'] ?? 'auto');
                            $trgLabel = match ($trg) {
                                'cron' => 'Cron job retry',
                                'manual' => 'Admin manual',
                                default => 'After payment',
                            };
                            $border = $ok ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/50';
                            ?>
                            <div class="rounded-lg border <?= $border ?> px-3 py-3 text-[11px]">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-800">Attempt #<?= (int)$log['attempt_no'] ?></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-medium <?= $ok ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-50 text-rose-700' ?>">
                                        HTTP <?= $http > 0 ? (string)$http : '—' ?>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-slate-600 text-[10px]"><?= e($trgLabel) ?></span>
                                    <?php if (!empty($log['duration_ms'])): ?>
                                        <span class="text-slate-500"><?= (int)$log['duration_ms'] ?> ms</span>
                                    <?php endif; ?>
                                    <span class="text-slate-500 ml-auto"><?= e((string)$log['created_at']) ?></span>
                                </div>
                                <?php if (!empty($log['error_message'])): ?>
                                    <p class="mt-2 text-rose-700 font-medium"><?= e((string)$log['error_message']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($log['response_snippet'])): ?>
                                    <pre class="mt-2 p-2 rounded bg-[#1e1e1e] text-[#d4d4d4] text-[10px] overflow-x-auto max-h-40 whitespace-pre-wrap break-all font-mono"><?= e((string)$log['response_snippet']) ?></pre>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php
            $returnJson = $order['payfast_return_raw_json'] ?? null;
            $ipnJson = $order['payfast_ipn_raw_json'] ?? null;
            $legacyJson = $order['raw_callback_json'] ?? null;
            $hasPayloadPanels = $returnJson || $ipnJson || $legacyJson;
            ?>
            <?php if ($hasPayloadPanels): ?>
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">PayFast raw payloads</h3>
                        <p class="text-[10px] text-slate-500 mt-1">Return and IPN are stored separately. Status changes only apply when <code class="bg-slate-100 px-1 rounded">validation_hash</code> verifies.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1 p-1 bg-slate-100 rounded-lg w-fit" role="tablist" id="payfast-payload-tabs">
                    <?php if ($returnJson): ?>
                    <button type="button" class="payload-tab text-[10px] font-semibold px-3 py-1.5 rounded-md bg-white text-slate-900 shadow-sm" data-pane="return">Browser return</button>
                    <?php endif; ?>
                    <?php if ($ipnJson): ?>
                    <button type="button" class="payload-tab text-[10px] font-semibold px-3 py-1.5 rounded-md text-slate-600 hover:text-slate-900" data-pane="ipn">PayFast IPN</button>
                    <?php endif; ?>
                    <?php if ($legacyJson): ?>
                    <button type="button" class="payload-tab text-[10px] font-semibold px-3 py-1.5 rounded-md text-slate-600 hover:text-slate-900" data-pane="legacy">Last verified apply</button>
                    <?php endif; ?>
                </div>
                <div class="space-y-3">
                    <?php if ($returnJson): ?>
                    <div class="payload-pane" data-pane-id="return">
                        <?php
                        $panelId = 'payfast-json-return';
                        $title = 'Browser return (GET /payment/return)';
                        $subtitle = $returnAt ? 'Received ' . (string)$returnAt . ($returnVerified ? ' · hash verified' : ' · hash not verified — audit only') : null;
                        $jsonRaw = is_string($returnJson) ? $returnJson : json_encode($returnJson);
                        require __DIR__ . '/../partials/json-payload-panel.php';
                        ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($ipnJson): ?>
                    <div class="payload-pane hidden" data-pane-id="ipn">
                        <?php
                        $panelId = 'payfast-json-ipn';
                        $title = 'PayFast IPN (POST /payfast/ipn)';
                        $subtitle = $ipnAt ? 'Received ' . (string)$ipnAt . ($ipnVerified ? ' · hash verified' : ' · hash not verified — audit only') : null;
                        $jsonRaw = is_string($ipnJson) ? $ipnJson : json_encode($ipnJson);
                        require __DIR__ . '/../partials/json-payload-panel.php';
                        ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($legacyJson): ?>
                    <div class="payload-pane hidden" data-pane-id="legacy">
                        <?php
                        $panelId = 'payfast-json-legacy';
                        $title = 'Last verified callback (order columns)';
                        $subtitle = 'Same payload that last updated payment fields when hash was valid';
                        $jsonRaw = is_string($legacyJson) ? $legacyJson : json_encode($legacyJson);
                        require __DIR__ . '/../partials/json-payload-panel.php';
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <link href="https://cdn.jsdelivr.net/npm/prism-themes@1.9.0/themes/prism-vsc-dark-plus.min.css" rel="stylesheet">
            <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-json.min.js"></script>
            <script>
            (function () {
                var tabs = document.querySelectorAll('#payfast-payload-tabs .payload-tab');
                var panes = document.querySelectorAll('.payload-pane');
                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        var id = tab.getAttribute('data-pane');
                        tabs.forEach(function (t) {
                            t.classList.remove('bg-white', 'text-slate-900', 'shadow-sm');
                            t.classList.add('text-slate-600');
                        });
                        tab.classList.add('bg-white', 'text-slate-900', 'shadow-sm');
                        tab.classList.remove('text-slate-600');
                        panes.forEach(function (p) {
                            p.classList.toggle('hidden', p.getAttribute('data-pane-id') !== id);
                        });
                        if (window.Prism) Prism.highlightAll();
                    });
                });
                document.querySelectorAll('.json-copy').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var cid = btn.getAttribute('data-copy-from');
                        var el = cid && document.getElementById(cid);
                        if (!el) return;
                        var text = el.textContent || '';
                        navigator.clipboard.writeText(text).then(function () {
                            var o = btn.textContent;
                            btn.textContent = 'Copied';
                            setTimeout(function () { btn.textContent = o; }, 1500);
                        });
                    });
                });
                if (window.Prism) Prism.highlightAll();
            })();
            </script>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>