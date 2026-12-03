<?php
/**
 * Pending settlements — paste basket lists, group by merchant, one payout per user
 */
declare(strict_types=1);

use App\SettlementManager;

$pageTitle = 'Pending Settlements';
$groups = $hub['groups'] ?? [];
$mode = $hub['mode'] ?? 'queue';
$basketListRaw = trim((string)($_GET['basket_list'] ?? $_GET['search'] ?? ''));
$merchantFilter = (int)($_GET['merchant_user_id'] ?? 0);

require __DIR__ . '/../layout/header.php';
?>

<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <a href="/admin/orders" class="text-xs text-slate-600 hover:text-slate-900 shrink-0">Orders</a>
                <span class="text-slate-300">/</span>
                <h1 class="text-sm font-semibold text-slate-900 truncate">Pending Settlements</h1>
            </div>
            <a href="/admin/settlements/statements" class="text-xs px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700 shrink-0">Statements</a>
        </header>

        <main class="app-main app-main--list space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Basket list &amp; filters</h2>
                <p class="text-xs text-slate-500 mt-1 max-w-3xl">
                    Paste basket IDs (comma, space, or line breaks). Orders are grouped by merchant.
                    One bank transfer per merchant — each section has its own payout form.
                </p>
                <form method="GET" action="/admin/settlements/pending" class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                    <div class="lg:col-span-7">
                        <label class="text-[10px] uppercase tracking-wider text-slate-500">Basket IDs</label>
                        <textarea name="basket_list" rows="4" placeholder="ORDVIPZMUQ6U&#10;ORDVIPB4O9RV" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono bg-white focus:border-slate-400 focus:ring-1 focus:ring-slate-200"><?= e($basketListRaw) ?></textarea>
                    </div>
                    <div class="lg:col-span-3">
                        <label class="text-[10px] uppercase tracking-wider text-slate-500">Merchant</label>
                        <select name="merchant_user_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <option value="">All merchants</option>
                            <?php foreach ($merchantOptions as $m): ?>
                                <option value="<?= (int)$m['id'] ?>" <?= $merchantFilter === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="lg:col-span-2 flex flex-col gap-2">
                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                            <?= $basketListRaw !== '' ? 'Analyze list' : 'Load queue' ?>
                        </button>
                        <?php if ($basketListRaw !== '' || $merchantFilter > 0): ?>
                            <a href="/admin/settlements/pending" class="text-center text-[11px] text-slate-600 hover:text-slate-900">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Merchants</p>
                    <p class="text-xl font-semibold text-slate-900 mt-1 tabular-nums"><?= count($groups) ?></p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Queue total</p>
                    <p class="text-xl font-semibold text-slate-900 mt-1 tabular-nums"><?= (int)($summary['pending_count'] ?? 0) ?></p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Net (this view)</p>
                    <p class="text-lg font-semibold font-mono text-slate-900 mt-1"><?= e(number_format((float)($hub['queue_total_net'] ?? 0), 2)) ?> <span class="text-xs font-sans text-slate-500">PKR</span></p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">View</p>
                    <p class="text-sm font-medium text-slate-800 mt-1"><?= $mode === 'paste' ? 'From list' : 'Full queue' ?></p>
                </div>
            </div>

            <?php if ($mode === 'paste'): ?>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700 space-y-2">
                    <p class="font-semibold text-slate-900">List check</p>
                    <p class="text-slate-600"><?= count($hub['basket_tokens'] ?? []) ?> ID(s) parsed
                        <?php if (!empty($hub['not_found'])): ?> · <?= count($hub['not_found']) ?> not found<?php endif; ?>
                        <?php if (!empty($hub['issues']['settled'])): ?> · <?= count($hub['issues']['settled']) ?> already settled<?php endif; ?>
                    </p>
                    <?php if (!empty($hub['not_found'])): ?>
                        <p class="font-mono text-[11px] text-slate-600 break-all">Missing: <?= e(implode(', ', array_slice($hub['not_found'], 0, 30))) ?><?= count($hub['not_found']) > 30 ? '…' : '' ?></p>
                    <?php endif; ?>
                    <?php if (!empty($hub['issues']['settled'])): ?>
                        <p class="font-mono text-[11px] text-slate-600">Settled (cannot pay again): <?= e(implode(', ', $hub['issues']['settled'])) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($groups)): ?>
                <div class="bg-white rounded-xl border border-slate-200 p-12 text-center shadow-sm">
                    <p class="text-sm font-medium text-slate-900">Nothing to settle</p>
                    <p class="text-xs text-slate-500 mt-2">Load the queue or paste basket IDs. Fees must be applied first.</p>
                </div>
            <?php else: ?>
                <?php foreach ($groups as $gi => $group):
                    $mid = (int)($group['merchant_user_id'] ?? 0);
                    $formId = 'payout-' . ($mid > 0 ? $mid : 'x' . $gi);
                    ?>
                    <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200/80 bg-slate-100/70 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-semibold text-slate-900"><?= e($group['merchant_name']) ?></h2>
                                    <span class="text-[10px] font-medium uppercase tracking-wider px-2 py-0.5 rounded border border-slate-200 bg-white text-slate-600"><?= (int)$group['count'] ?> baskets</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5 truncate"><?= e($group['merchant_email'] ?? '') ?></p>
                                <?php
                                $bankBits = array_filter([
                                    $group['bank_name'] ?? '',
                                    $group['account_title'] ?? '',
                                    $group['account_number'] ?? '',
                                ]);
                                if ($bankBits !== []): ?>
                                    <p class="text-[11px] text-slate-700 mt-2 px-2.5 py-1.5 rounded-md bg-white/90 border border-slate-200/80 inline-block max-w-full">
                                        <?php if (!empty($group['bank_name'])): ?><span class="uppercase text-[10px] text-slate-500">Bank</span> <?= e($group['bank_name']) ?><?php endif; ?>
                                        <?php if (!empty($group['account_title'])): ?> · <span class="uppercase text-[10px] text-slate-500">Title</span> <?= e($group['account_title']) ?><?php endif; ?>
                                        <?php if (!empty($group['account_number'])): ?> · <span class="uppercase text-[10px] text-slate-500">Account / IBAN</span> <span class="font-mono"><?= e($group['account_number']) ?></span><?php endif; ?>
                                    </p>
                                <?php elseif ($mid > 0): ?>
                                    <p class="text-[11px] text-slate-500 mt-2"><a href="/admin/users/edit?id=<?= $mid ?>" class="underline hover:text-slate-800">Add bank details in user profile</a></p>
                                <?php endif; ?>
                            </div>
                            <dl class="flex flex-wrap gap-6 text-xs font-mono text-slate-800">
                                <div><dt class="text-[10px] uppercase text-slate-500 font-sans">Gross</dt><dd class="font-semibold mt-0.5"><?= e(number_format((float)$group['gross'], 2)) ?></dd></div>
                                <div><dt class="text-[10px] uppercase text-slate-500 font-sans">Fees</dt><dd class="mt-0.5">−<?= e(number_format((float)$group['fee'], 2)) ?></dd></div>
                                <div><dt class="text-[10px] uppercase text-slate-500 font-sans">Net payout</dt><dd class="font-semibold mt-0.5"><?= e(number_format((float)$group['net'], 2)) ?> PKR</dd></div>
                            </dl>
                        </div>

                        <div class="overflow-x-auto max-h-72 overflow-y-auto bg-slate-50/40">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 bg-slate-100/90 border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-600">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10"><input type="checkbox" class="merchant-check-all rounded border-slate-300" data-target="<?= e($formId) ?>" checked aria-label="Select all"></th>
                                        <th class="py-2.5 px-3">Basket ID</th>
                                        <th class="py-2.5 px-3 text-right">Gross</th>
                                        <th class="py-2.5 px-3 text-right">Fee</th>
                                        <th class="py-2.5 px-3 text-right">Net</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 merchant-basket-body" data-form="<?= e($formId) ?>">
                                    <?php foreach ($group['rows'] as $row):
                                        $o = $row['order'];
                                        $oid = (int)$o['id'];
                                        $gross = SettlementManager::grossAmount($o);
                                        $fee = SettlementManager::feeAmount($o);
                                        $net = SettlementManager::netPayable($o);
                                        ?>
                                        <tr class="settle-row hover:bg-slate-50/60" data-order-id="<?= $oid ?>" data-net="<?= e((string)$net) ?>" data-basket="<?= e($row['basket_id']) ?>">
                                            <td class="py-2.5 px-3">
                                                <input type="checkbox" class="basket-check rounded border-slate-300" checked>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <a href="/admin/orders/view?id=<?= $oid ?>" class="font-mono font-medium text-slate-900 hover:underline"><?= e($row['basket_id']) ?></a>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap"><?= e(number_format($gross, 2)) ?></td>
                                            <td class="py-2.5 px-3 text-right font-mono text-slate-500 whitespace-nowrap"><?= e(number_format($fee, 2)) ?></td>
                                            <td class="py-2.5 px-3 text-right font-mono font-semibold whitespace-nowrap"><?= e(number_format($net, 2)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <form id="<?= e($formId) ?>" method="POST" action="/admin/settlements/pending" class="p-5 border-t border-slate-200 bg-slate-100/50 space-y-3 payout-merchant-form"
                              data-confirm-title="Confirm settlement"
                              data-confirm="Record payout for this merchant and selected baskets?"
                              data-confirm-variant="warning">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="merchant_user_id" value="<?= $mid ?>">
                            <input type="hidden" name="basket_list_context" value="<?= e($basketListRaw) ?>">
                            <div class="payout-order-ids hidden"></div>
                            <div class="rounded-lg bg-white/80 border border-slate-200/80 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[10px] uppercase tracking-wider font-semibold text-slate-600">Record payout</p>
                                <p class="text-xs text-slate-700 payout-batch-label">—</p>
                                <p class="text-xs font-mono font-semibold text-slate-900 payout-batch-net w-full sm:w-auto sm:text-right"></p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-1">
                                <div>
                                    <label class="text-[10px] uppercase tracking-wider text-slate-600 font-medium">Settlement date <span class="text-red-600" title="Required">*</span></label>
                                    <input type="datetime-local" name="settlement_date" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs payout-field" aria-required="true">
                                </div>
                                <div>
                                    <label class="text-[10px] uppercase tracking-wider text-slate-600 font-medium">Account title <span class="text-red-600" title="Required">*</span></label>
                                    <input type="text" name="paid_by_account_title" required placeholder="Company account name" maxlength="150" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs payout-field" aria-required="true">
                                </div>
                                <div>
                                    <label class="text-[10px] uppercase tracking-wider text-slate-600 font-medium">Account number <span class="text-red-600" title="Required">*</span></label>
                                    <input type="text" name="paid_by_account_number" required maxlength="100" placeholder="IBAN / account no." class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs font-mono payout-field" aria-required="true">
                                </div>
                                <div>
                                    <label class="text-[10px] uppercase tracking-wider text-slate-600 font-medium">Transaction ID <span class="text-red-600" title="Required">*</span></label>
                                    <input type="text" name="settlement_transaction_id" required maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs font-mono payout-field" aria-required="true">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="payout-submit w-full px-4 py-2.5 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed" disabled>Confirm settlement</button>
                                </div>
                            </div>
                            <p class="text-[10px] text-slate-500"><span class="text-red-600">*</span> Required before payout can be saved.</p>
                        </form>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
(function () {
    function selectedRows(formId) {
        const body = document.querySelector('.merchant-basket-body[data-form="' + formId + '"]');
        if (!body) return [];
        return Array.from(body.querySelectorAll('.settle-row')).filter(function (tr) {
            const cb = tr.querySelector('.basket-check');
            return cb && cb.checked;
        });
    }

    function refreshForm(form) {
        const formId = form.id;
        const rows = selectedRows(formId);
        const container = form.querySelector('.payout-order-ids');
        const label = form.querySelector('.payout-batch-label');
        const netEl = form.querySelector('.payout-batch-net');
        const btn = form.querySelector('.payout-submit');
        if (!container || !btn || !label || !netEl) return;

        container.innerHTML = '';
        let net = 0;
        const baskets = [];
        rows.forEach(function (tr) {
            net += parseFloat(tr.getAttribute('data-net') || '0');
            baskets.push(tr.getAttribute('data-basket'));
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'order_ids[]';
            input.value = tr.getAttribute('data-order-id');
            container.appendChild(input);
        });

        if (rows.length === 0) {
            label.textContent = 'Select at least one basket';
            netEl.textContent = '';
            btn.disabled = true;
            btn.textContent = 'Confirm settlement';
            return;
        }

        label.textContent = rows.length + ' basket(s): ' + baskets.slice(0, 4).join(', ') + (baskets.length > 4 ? '…' : '');
        netEl.textContent = net.toFixed(2) + ' PKR net';
        btn.disabled = false;
        btn.textContent = 'Confirm · ' + net.toFixed(2) + ' PKR';

        form.setAttribute('data-confirm',
            'Payout for ' + rows.length + ' basket(s), net ' + net.toFixed(2) + ' PKR.\n\n' + baskets.join(', ') + '\n\nAlready-settled baskets are rejected.');
    }

    document.querySelectorAll('.payout-merchant-form').forEach(function (form) {
        refreshForm(form);
        const btn = form.querySelector('.payout-submit');
        if (btn) {
            btn.addEventListener('click', function (e) {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    form.reportValidity();
                }
            });
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('basket-check')) {
            const body = e.target.closest('.merchant-basket-body');
            if (!body) return;
            const form = document.getElementById(body.getAttribute('data-form'));
            if (form) refreshForm(form);
        }
        if (e.target.classList.contains('merchant-check-all')) {
            const formId = e.target.getAttribute('data-target');
            const body = document.querySelector('.merchant-basket-body[data-form="' + formId + '"]');
            if (body) {
                body.querySelectorAll('.basket-check').forEach(function (cb) {
                    cb.checked = e.target.checked;
                });
                const form = document.getElementById(formId);
                if (form) refreshForm(form);
            }
        }
    });
})();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>