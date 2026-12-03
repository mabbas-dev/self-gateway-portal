<?php
declare(strict_types=1);

$pageTitle = 'Order callback test';
require __DIR__ . '/../layout/header.php';

$dl = static function (string $label, mixed $val): void {
    $empty = $val === null || $val === '';
    echo '<div><dt class="text-slate-500 uppercase text-[10px] tracking-wider">' . e($label) . '</dt>';
    echo '<dd class="mt-1 text-xs font-medium text-slate-900 break-all">' . ($empty ? '<span class="text-slate-400 font-normal">—</span>' : e((string) $val)) . '</dd></div>';
};

$statusBadge = static function (string $label, ?string $value, bool $verified = false): void {
    $v = trim((string) ($value ?? ''));
    if ($v === '') {
        $v = 'Not yet';
    }
    $tone = match (strtolower($v)) {
        'success', 'yes' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'failed', 'fail', 'no' => 'bg-rose-50 text-rose-800 border-rose-200',
        'not yet' => 'bg-slate-50 text-slate-600 border-slate-200',
        default => 'bg-amber-50 text-amber-900 border-amber-200',
    };
    $suffix = $verified ? ' · verified' : '';
    echo '<span class="inline-flex flex-col px-2.5 py-1.5 rounded-lg border text-[10px] ' . $tone . '">';
    echo '<span class="uppercase tracking-wider opacity-80">' . e($label) . '</span>';
    echo '<span class="font-semibold mt-0.5">' . e($v) . e($suffix) . '</span></span>';
};

$canSendCallback = !empty($order)
    && in_array((string) ($order['status_normalized'] ?? ''), ['success', 'failed'], true);
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center gap-3 sticky top-0 z-30">
            <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>
            <h1 class="text-sm font-semibold text-slate-900">Order callback test</h1>
        </header>

        <main class="app-main app-main--form space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm max-w-3xl">
                <h2 class="text-sm font-semibold text-slate-900">Find order</h2>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Enter <strong>internal order ID</strong>, <strong>client order ID</strong>, <strong>merchant reference</strong>, or <strong>basket ID</strong>.
                    Then send a live merchant webhook (same JSON as after payment) without making another payment.
                </p>
                <form method="GET" action="/admin/orders/callback-test" class="mt-4 flex flex-col sm:flex-row gap-2">
                    <input type="text" name="lookup" value="<?= e($lookup ?? '') ?>" required
                           class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono"
                           placeholder="e.g. Y6MCLXTH or GT… or 24" autocomplete="off" />
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Fetch order</button>
                </form>
            </div>

            <?php if (!empty($lookupNotFound)): ?>
                <div class="max-w-3xl p-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-900 text-xs">
                    No order found for <span class="font-mono font-semibold"><?= e($lookup) ?></span>.
                </div>
            <?php endif; ?>

            <?php if (!empty($order)): ?>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm max-w-3xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/60">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Order #<?= (int) $order['id'] ?></p>
                            <p class="mt-1 font-mono text-sm font-semibold text-slate-900"><?= e((string) ($order['client_order_id'] ?? '—')) ?></p>
                            <p class="text-[10px] text-slate-500 mt-1">Basket: <span class="font-mono"><?= e((string) ($order['basket_id'] ?? '—')) ?></span></p>
                        </div>
                        <a href="/admin/orders/view?id=<?= (int) $order['id'] ?>" class="text-xs text-slate-600 underline">Full order view</a>
                    </div>
                </div>

                <div class="p-5 space-y-5">
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800 mb-2">Payment status (database)</h3>
                        <div class="flex flex-wrap gap-2">
                            <?php
                            $norm = (string) ($order['status_normalized'] ?? 'pending_gateway');
                            $statusBadge('DB status', $norm);
                            $returnAt = $order['payfast_return_received_at'] ?? null;
                            $ipnAt = $order['payfast_ipn_received_at'] ?? null;
                            $returnVerified = (int) ($order['payfast_return_verified'] ?? 0) === 1;
                            $ipnVerified = (int) ($order['payfast_ipn_verified'] ?? 0) === 1;
                            if ($ipnAt) {
                                $statusBadge('PayFast IPN', (string) ($order['payfast_ipn_status'] ?? 'received'), $ipnVerified);
                            } elseif ($returnAt) {
                                $statusBadge('PayFast return', (string) ($order['payfast_return_status'] ?? 'received'), $returnVerified);
                            } else {
                                $statusBadge('PayFast', 'Not yet');
                            }
                            if ($ipnAt && $returnAt) {
                                $statusBadge('Return (also)', (string) ($order['payfast_return_status'] ?? '—'), $returnVerified);
                            }
                            $statusBadge('Merchant callback', (string) ($order['merchant_callback_status'] ?? 'none'));
                            ?>
                        </div>
                        <p class="text-[10px] text-slate-500 mt-2">
                            Webhook body uses <strong>DB status</strong> (success / failed). IPN wins in DB when both channels verified.
                        </p>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php
                        $dl('Amount', ($order['transaction_currency'] ?? 'PKR') . ' ' . ($order['amount'] ?? '—'));
                        $dl('Merchant reference', $order['merchant_reference_id'] ?? null);
                        $dl('Transaction ID', $order['transaction_id'] ?? null);
                        $dl('Callback URL', $merchant['callback_url'] ?? null);
                        $dl('Merchant email', $merchant['email'] ?? $order['merchant_email'] ?? null);
                        $dl('Callback attempts', (string) ((int) ($order['merchant_callback_attempts'] ?? 0)));
                        $dl('Last callback error', $order['merchant_callback_last_error'] ?? null);
                        ?>
                    </dl>

                    <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                        <?php if ($canSendCallback): ?>
                        <form method="post" action="/admin/orders/callback-test" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="lookup" value="<?= e($lookup ?? '') ?>">
                            <input type="hidden" name="action" value="send_callback">
                            <button type="submit" class="text-xs px-4 py-2 rounded-lg bg-slate-900 text-white hover:bg-slate-800 font-medium">
                                Send merchant callback now
                            </button>
                        </form>
                        <?php if (($order['status_normalized'] ?? '') === 'success'): ?>
                        <form method="post" action="/admin/orders/callback-test" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="lookup" value="<?= e($lookup ?? '') ?>">
                            <input type="hidden" name="action" value="send_emails">
                            <button type="submit" class="text-xs px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 hover:bg-slate-50 font-medium">
                                Resend payment emails
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php else: ?>
                        <p class="text-xs text-amber-800">Callback and customer emails require final status <strong>success</strong> or <strong>failed</strong> in the database.</p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($lastDispatch) && is_array($lastDispatch)): ?>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs font-mono">
                        <p class="text-[10px] uppercase text-slate-500 mb-1">Last action result</p>
                        <?php if (!empty($lastDispatch['success'])): ?>
                            <p class="text-emerald-800">Callback sent<?= !empty($lastDispatch['skipped']) ? ' (skipped — no URL)' : '' ?>.</p>
                        <?php else: ?>
                            <p class="text-rose-800"><?= e((string) ($lastDispatch['error'] ?? 'Failed')) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($callbackLogs !== []): ?>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800 mb-2">Webhook delivery log</h3>
                        <ul class="space-y-2 text-xs">
                            <?php foreach (array_reverse($callbackLogs) as $log): ?>
                            <li class="border border-slate-200 rounded-lg px-3 py-2 bg-white">
                                <span class="font-mono text-[10px] text-slate-500">#<?= (int) ($log['attempt_no'] ?? 0) ?></span>
                                <span class="ml-2 font-semibold"><?= e((string) ($log['triggered_by'] ?? '')) ?></span>
                                <span class="ml-2">HTTP <?= e((string) ($log['http_status'] ?? '—')) ?></span>
                                <?php if (!empty($log['error_message'])): ?>
                                    <span class="text-rose-700 ml-2"><?= e((string) $log['error_message']) ?></span>
                                <?php endif; ?>
                                <span class="block text-[10px] text-slate-400 mt-1"><?= e((string) ($log['created_at'] ?? '')) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php else: ?>
                    <p class="text-xs text-slate-500 italic">No callback attempts logged yet.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>