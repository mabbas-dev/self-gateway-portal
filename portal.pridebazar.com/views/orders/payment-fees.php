<?php
/**
 * Payment Fee Selector — assign payment types & fees to successful orders
 */
declare(strict_types=1);

use App\OrderManager;

$pageTitle = 'Payment Fee Selector';

require __DIR__ . '/../layout/header.php';
?>

<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <a href="/admin/orders" class="text-xs text-slate-600 hover:text-slate-900">Order History</a>
                <span class="text-slate-300">/</span>
                <h1 class="text-sm font-semibold text-slate-900">Payment Fee Selector</h1>
            </div>
            <a href="/admin/settings/payment-types" class="text-xs px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700">Manage payment types</a>
        </header>

        <main class="app-main app-main--list space-y-6">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Successful orders awaiting fee assignment</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Pick a payment type (name + fee % from settings). The fee is saved on the order as a snapshot.
                    After apply, the order leaves this list. Deleting a payment type does not change past orders.
                </p>
                <p class="mt-2 text-xs font-mono text-slate-600">Pending: <strong><?= (int)$pendingCount ?></strong></p>
            </div>

            <?php if (empty($paymentTypes)): ?>
                <div class="p-6 rounded-xl border border-amber-200 bg-amber-50 text-amber-900 text-xs">
                    No payment types configured.
                    <a href="/admin/settings/payment-types/create" class="underline font-medium">Add a payment type</a> first.
                </div>
            <?php else: ?>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <form action="/admin/orders/payment-fees" method="GET" class="flex gap-2">
                    <input type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search basket, merchant, customer…" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium">Search</button>
                </form>
            </div>

            <form action="/admin/orders/payment-fees" method="POST" id="multiFeeForm" class="hidden" aria-hidden="true">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="multi">
            </form>

            <form action="/admin/orders/payment-fees" method="POST" id="bulkFeeForm" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm mb-4 flex flex-col sm:flex-row sm:items-center gap-3 justify-between" onsubmit="return prepareBulkSubmit();">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="bulk">
                <div id="bulkOrderIdsContainer" class="hidden"></div>
                <p class="text-xs text-slate-600">Bulk: select rows, choose one payment type, apply to all checked.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <select name="bulk_payment_type_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs min-w-[10rem]">
                        <option value="">Payment type…</option>
                        <?php foreach ($paymentTypes as $pt): ?>
                            <option value="<?= (int)$pt['id'] ?>"><?= e($pt['name']) ?> (<?= e(number_format((float)$pt['fee_percent'], 2)) ?>%)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-slate-800 text-white text-xs font-medium">Apply to checked</button>
                    <button type="submit" form="multiFeeForm" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">Apply each row selection</button>
                </div>
            </form>

                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                    <th class="py-3 px-3 w-10"><input type="checkbox" id="checkAllFees" class="rounded border-slate-300" aria-label="Select all"></th>
                                    <th class="py-3 px-3">Order</th>
                                    <th class="py-3 px-3">Gateway channel</th>
                                    <th class="py-3 px-3">Amount</th>
                                    <th class="py-3 px-3">Payment type &amp; fee</th>
                                    <th class="py-3 px-3 text-right">Single apply</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (empty($orders)): ?>
                                    <tr><td colspan="6" class="py-12 text-center text-slate-500">All successful orders have fees assigned.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $o):
                                        $suggested = OrderManager::suggestPaymentTypeId($o, $paymentTypes);
                                        $base = (float)($o['merchant_amount'] ?? $o['amount'] ?? 0);
                                        ?>
                                        <tr class="hover:bg-slate-50/50">
                                            <td class="py-3 px-3">
                                                <input type="checkbox" value="<?= (int)$o['id'] ?>" class="fee-row-check rounded border-slate-300" data-order-id="<?= (int)$o['id'] ?>">
                                            </td>
                                            <td class="py-3 px-3">
                                                <a href="/admin/orders/view?id=<?= (int)$o['id'] ?>" class="font-mono font-semibold text-slate-900 hover:underline"><?= e($o['basket_id'] ?? '—') ?></a>
                                                <p class="text-[10px] text-slate-500"><?= e($o['merchant_name'] ?? '') ?></p>
                                                <p class="text-[10px] text-slate-400"><?= e($o['customer_name'] ?? $o['payee_name'] ?? '') ?></p>
                                            </td>
                                            <td class="py-3 px-3 text-slate-700"><?= e($o['payment_name'] ?? '—') ?></td>
                                            <td class="py-3 px-3 font-mono whitespace-nowrap"><?= e(number_format($base, 2)) ?> <?= e($o['transaction_currency'] ?? 'PKR') ?></td>
                                            <td class="py-3 px-3">
                                                <select form="multiFeeForm" name="assignments[<?= (int)$o['id'] ?>]" class="w-full min-w-[12rem] rounded-lg border border-slate-300 px-2 py-1.5 text-xs fee-type-select" data-amount="<?= e((string)$base) ?>">
                                                    <option value="">Select type…</option>
                                                    <?php foreach ($paymentTypes as $pt):
                                                        $pct = (float)$pt['fee_percent'];
                                                        $previewFee = $base > 0 ? round($base * ($pct / 100), 2) : 0;
                                                        $sel = ($suggested !== null && (int)$pt['id'] === $suggested) ? 'selected' : '';
                                                        ?>
                                                        <option value="<?= (int)$pt['id'] ?>" data-fee="<?= e((string)$previewFee) ?>" data-pct="<?= e((string)$pct) ?>" <?= $sel ?>><?= e($pt['name']) ?> — <?= e(number_format($pct, 2)) ?>% (≈ <?= e(number_format($previewFee, 2)) ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td class="py-3 px-3 text-right">
                                                <form method="POST" action="/admin/orders/payment-fees" class="inline-flex items-center gap-1 single-fee-form">
                                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="action" value="single">
                                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                                    <input type="hidden" name="payment_type_id" value="" class="single-type-hidden">
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-md bg-slate-900 text-white text-[11px] font-medium hover:bg-slate-800 single-apply-btn">Apply</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php endif; ?>
        </main>
    </div>
</div>

<script>
    document.getElementById('checkAllFees')?.addEventListener('change', function () {
        document.querySelectorAll('.fee-row-check').forEach(function (cb) {
            cb.checked = this.checked;
        }, this);
    });

    function prepareBulkSubmit() {
        const container = document.getElementById('bulkOrderIdsContainer');
        if (!container) return false;
        container.innerHTML = '';
        const checked = document.querySelectorAll('.fee-row-check:checked');
        const type = document.querySelector('#bulkFeeForm select[name="bulk_payment_type_id"]');
        if (checked.length === 0) {
            if (window.GatewayDialog) {
                GatewayDialog.alert({ title: 'No orders selected', message: 'Select at least one order.', confirmText: 'OK' });
            }
            return false;
        }
        if (!type || !type.value) {
            if (window.GatewayDialog) {
                GatewayDialog.alert({ title: 'Payment type required', message: 'Select a payment type for bulk apply.', confirmText: 'OK' });
            }
            return false;
        }
        checked.forEach(function (cb) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'order_ids[]';
            input.value = cb.getAttribute('data-order-id') || cb.value;
            container.appendChild(input);
        });
        return true;
    }

    document.querySelectorAll('.single-fee-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const row = form.closest('tr');
            const select = row?.querySelector('.fee-type-select');
            const hidden = form.querySelector('.single-type-hidden');
            if (!select || !select.value) {
                e.preventDefault();
                if (window.GatewayDialog) {
                    GatewayDialog.alert({ title: 'Payment type required', message: 'Choose a payment type for this order first.', confirmText: 'OK' });
                }
                return;
            }
            if (hidden) {
                hidden.value = select.value;
            }
        });
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>