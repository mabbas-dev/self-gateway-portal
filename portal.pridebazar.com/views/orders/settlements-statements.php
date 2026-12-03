<?php
/**
 * Settlement statements — historical merchant payouts
 */
declare(strict_types=1);

$pageTitle = 'Settlement Statements';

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
                <a href="/admin/settlements/pending" class="text-xs text-slate-600 hover:text-slate-900">Pending settlements</a>
                <span class="text-slate-300">/</span>
                <h1 class="text-sm font-semibold text-slate-900">Statements</h1>
            </div>
        </header>

        <main class="app-main app-main--list space-y-6">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Payout history</h2>
                <p class="text-xs text-slate-500 mt-1">Each row is an order marked settled after manual merchant payout. Amount settled is net (after gateway fee).</p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <form method="GET" action="/admin/settlements/statements" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="text-[10px] uppercase tracking-wider text-slate-500">Merchant</label>
                        <select name="merchant_user_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <option value="">All merchants</option>
                            <?php foreach ($merchantOptions as $m): ?>
                                <option value="<?= (int)$m['id'] ?>" <?= ((int)($filters['merchant_user_id'] ?? 0) === (int)$m['id']) ? 'selected' : '' ?>><?= e($m['name'] ?? 'Merchant #' . $m['id']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-[10px] uppercase tracking-wider text-slate-500">Search</label>
                        <input type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Basket, transaction ID, account…" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="sm:col-span-3 lg:col-span-1 px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium w-full sm:w-auto">Filter</button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <th class="py-3 px-3">Order</th>
                                <th class="py-3 px-3">Settlement date</th>
                                <th class="py-3 px-3">Amount settled</th>
                                <th class="py-3 px-3">Paid by which account</th>
                                <th class="py-3 px-3">Account number</th>
                                <th class="py-3 px-3">Transaction ID</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="6" class="py-12 text-center text-slate-500">No settlement statements yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $o): ?>
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-3 px-3">
                                            <a href="/admin/orders/view?id=<?= (int)$o['id'] ?>" class="font-mono font-semibold text-slate-900 hover:underline"><?= e($o['basket_id'] ?? '—') ?></a>
                                            <p class="text-[10px] text-slate-500"><?= e($o['merchant_name'] ?? '') ?></p>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap"><?= e($o['settlement_date'] ?? '—') ?></td>
                                        <td class="py-3 px-3 font-mono font-semibold"><?= e(number_format((float)($o['amount_settled'] ?? 0), 2)) ?> <?= e($o['transaction_currency'] ?? 'PKR') ?></td>
                                        <td class="py-3 px-3"><?= e($o['paid_by_account_title'] ?? '—') ?></td>
                                        <td class="py-3 px-3 font-mono"><?= e($o['paid_by_account_number'] ?? '—') ?></td>
                                        <td class="py-3 px-3 font-mono break-all"><?= e($o['settlement_transaction_id'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (($pagination['pages'] ?? 1) > 1): ?>
                    <div class="px-4 py-3 border-t border-slate-100 flex justify-between text-xs text-slate-600">
                        <span>Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
                        <div class="flex gap-2">
                            <?php
                            $q = $_GET;
                            if ($pagination['page'] > 1):
                                $q['page'] = $pagination['page'] - 1;
                                ?>
                                <a href="?<?= e(http_build_query($q)) ?>" class="underline">Previous</a>
                            <?php endif;
                            if ($pagination['page'] < $pagination['pages']):
                                $q['page'] = $pagination['page'] + 1;
                                ?>
                                <a href="?<?= e(http_build_query($q)) ?>" class="underline">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>