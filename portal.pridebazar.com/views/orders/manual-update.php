<?php
declare(strict_types=1);

$pageTitle = 'Manual order update';
require __DIR__ . '/../layout/header.php';

$statusLabels = [
    'created' => 'Created',
    'pending_gateway' => 'Pending',
    'success' => 'Success',
    'failed' => 'Failed',
    'cancelled' => 'Cancelled',
];

$editableStatuses = ['failed', 'pending_gateway', 'created'];
$canChangeStatus = false;
$needsFee = false;
$suggestedTypeId = null;

if (!empty($order)) {
    $canChangeStatus = in_array((string)($order['status_normalized'] ?? ''), $editableStatuses, true);
    $needsFee = ($order['status_normalized'] ?? '') === 'success'
        && (int)($order['payment_fee_applied'] ?? 0) === 0;
    if ($needsFee && !empty($paymentTypes)) {
        $suggestedTypeId = \App\OrderManager::suggestPaymentTypeId($order, $paymentTypes);
    }
}
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <a href="/admin/orders" class="text-xs text-slate-600 hover:text-slate-900">Orders</a>
                <span class="text-slate-300">/</span>
                <h1 class="text-sm font-semibold text-slate-900">Manual update</h1>
            </div>
        </header>

        <main class="app-main app-main--form space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm max-w-2xl">
                <h2 class="text-sm font-semibold text-slate-900">Find order</h2>
                <p class="text-xs text-slate-500 mt-1">Enter order ID, basket ID, merchant reference, or client order ID.</p>
                <form method="GET" action="/admin/orders/manual-update" class="mt-4 flex flex-col sm:flex-row gap-2">
                    <input type="text" name="lookup" value="<?= e($lookup ?? '') ?>" required
                           class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono"
                           placeholder="e.g. 10 or BASKET-ABC123" autocomplete="off" />
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Load order</button>
                </form>
            </div>

            <?php if (!empty($lookupNotFound)): ?>
                <div class="max-w-2xl p-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-900 text-xs">
                    No order found for <span class="font-mono font-semibold"><?= e($lookup) ?></span>.
                </div>
            <?php endif; ?>

            <?php if (!empty($order)): ?>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm max-w-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/60">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Order #<?= (int)$order['id'] ?></p>
                    <p class="mt-1 font-mono text-sm font-semibold text-slate-900"><?= e($order['basket_id'] ?? '—') ?></p>
                    <div class="mt-2 flex flex-wrap gap-2 text-[10px]">
                        <span class="px-2 py-0.5 rounded border border-slate-200 bg-white text-slate-700">
                            Status: <strong><?= e($statusLabels[$order['status_normalized'] ?? ''] ?? ucfirst((string)($order['status_normalized'] ?? ''))) ?></strong>
                        </span>
                        <span class="px-2 py-0.5 rounded border border-slate-200 bg-white text-slate-700">
                            Fee: <?= (int)($order['payment_fee_applied'] ?? 0) ? 'Applied' : 'Not applied' ?>
                        </span>
                        <span class="px-2 py-0.5 rounded border border-slate-200 bg-white text-slate-700">
                            Settlement: <?= e(ucfirst((string)($order['settlement_status'] ?? 'none'))) ?>
                        </span>
                    </div>
                </div>

                <dl class="px-5 py-4 grid grid-cols-2 gap-3 text-xs border-b border-slate-100">
                    <div><dt class="text-slate-500">Merchant</dt><dd class="font-medium text-slate-900"><?= e($order['merchant_name'] ?? '—') ?></dd></div>
                    <div><dt class="text-slate-500">Amount</dt><dd class="font-medium tabular-nums"><?= number_format((float)($order['merchant_amount'] ?? $order['amount'] ?? 0), 2) ?> PKR</dd></div>
                    <div><dt class="text-slate-500">Customer</dt><dd><?= e($order['customer_name'] ?? $order['payee_name'] ?? '—') ?></dd></div>
                    <div><dt class="text-slate-500">Payment name</dt><dd><?= e($order['payment_name'] ?? '—') ?></dd></div>
                </dl>

                <form method="POST" action="/admin/orders/manual-update" class="p-5 space-y-5">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                    <input type="hidden" name="lookup" value="<?= e($lookup ?? (string)$order['id']) ?>">

                    <?php if ($canChangeStatus): ?>
                    <div>
                        <label class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">New status</label>
                        <p class="text-[11px] text-slate-500 mt-0.5 mb-2">For failed, pending, or created orders only.</p>
                        <select name="new_status" id="newStatus" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <option value="">— Keep current —</option>
                            <?php foreach (['success', 'failed', 'pending_gateway', 'cancelled'] as $st): ?>
                                <option value="<?= $st ?>"><?= e($statusLabels[$st] ?? $st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="new_status" value="">
                    <p class="text-xs text-slate-600 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                        This order’s status is <strong><?= e($statusLabels[$order['status_normalized'] ?? ''] ?? '') ?></strong> and cannot be manually changed here.
                        <?php if ($needsFee): ?> You can still assign a payment fee below.<?php endif; ?>
                    </p>
                    <?php endif; ?>

                    <?php if ($needsFee): ?>
                    <div id="feeBlock">
                        <label class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Payment type &amp; fee</label>
                        <p class="text-[11px] text-slate-500 mt-0.5 mb-2">Same as Payment fee selector — required when marking success.</p>
                        <?php if (empty($paymentTypes)): ?>
                            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                <a href="/admin/settings/payment-types/create" class="underline font-medium">Add a payment type</a> first.
                            </p>
                        <?php else: ?>
                            <select name="payment_type_id" id="paymentTypeId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" required>
                                <option value="">Select payment type…</option>
                                <?php foreach ($paymentTypes as $pt): ?>
                                    <option value="<?= (int)$pt['id'] ?>" <?= $suggestedTypeId === (int)$pt['id'] ? 'selected' : '' ?>>
                                        <?= e($pt['name']) ?> (<?= number_format((float)$pt['fee_percent'], 2) ?>%)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div id="feeBlockOptional" class="hidden">
                        <label class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Payment type &amp; fee</label>
                        <p class="text-[11px] text-slate-500 mt-0.5 mb-2">Apply fee after setting status to Success.</p>
                        <?php if (!empty($paymentTypes)): ?>
                            <select name="payment_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                <option value="">— Skip for now —</option>
                                <?php foreach ($paymentTypes as $pt): ?>
                                    <option value="<?= (int)$pt['id'] ?>"><?= e($pt['name']) ?> (<?= number_format((float)$pt['fee_percent'], 2) ?>%)</option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="submit" class="px-4 py-2.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                            Save changes
                        </button>
                        <a href="/admin/orders/view?id=<?= (int)$order['id'] ?>" class="px-4 py-2.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50">Full order view</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php if (!empty($order) && $canChangeStatus && !$needsFee): ?>
<script>
(function () {
    const statusEl = document.getElementById('newStatus');
    const feeBlock = document.getElementById('feeBlockOptional');
    if (!statusEl || !feeBlock) return;
    function toggle() {
        feeBlock.classList.toggle('hidden', statusEl.value !== 'success');
    }
    statusEl.addEventListener('change', toggle);
    toggle();
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>