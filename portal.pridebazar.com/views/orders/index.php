<?php
declare(strict_types=1);
$pageTitle = 'Order History';

if (!function_exists('order_status_badge')) {
    function order_status_badge(string $status): string
    {
        return match ($status) {
            'success' => '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Success</span>',
            'failed' => '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200"><span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>Failed</span>',
            'pending_gateway' => '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Pending</span>',
            'cancelled' => '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200">Cancelled</span>',
            default => '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-slate-50 text-slate-600 border border-slate-200">Created</span>',
        };
    }
}

$filtersQuery = http_build_query(array_filter([
    'search' => $filters['search'] ?? '',
    'status' => $filters['status_normalized'] ?? '',
    'payment_name' => $filters['payment_name'] ?? '',
    'merchant_user_id' => ($filters['merchant_user_id'] ?? 0) > 0 ? $filters['merchant_user_id'] : '',
    'link_given' => $filters['link_given'] ?? '',
    'refund_requested' => $filters['refund_requested'] ?? '',
    'date_from' => $filters['date_from'] ?? '',
    'date_to' => $filters['date_to'] ?? '',
], static fn ($v) => $v !== '' && $v !== null));

require __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../partials/return-visitor.php';
?>

<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition-colors" title="Toggle Navigation" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <a href="/admin/dashboard" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Dashboard</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight">Order History</h1>
                <span class="text-slate-300 hidden md:inline">/</span>
                <span class="text-xs text-slate-600 font-normal hidden md:inline">Gateway transactions</span>
            </div>
        </header>

        <main class="app-main app-main--list space-y-6">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                <?php
                $statCards = [
                    ['label' => 'Total orders', 'value' => number_format($stats['total']), 'sub' => 'Filtered set'],
                    ['label' => 'Successful', 'value' => number_format($stats['success']), 'sub' => 'Paid'],
                    ['label' => 'Failed', 'value' => number_format($stats['failed']), 'sub' => 'Declined / timeout'],
                    ['label' => 'Pending', 'value' => number_format($stats['pending'] + $stats['created']), 'sub' => 'In progress'],
                    ['label' => 'Volume (PKR)', 'value' => number_format($stats['volume_merchant'] > 0 ? $stats['volume_merchant'] : $stats['volume_amount'], 2), 'sub' => 'Merchant amount'],
                    ['label' => 'Refunds flagged', 'value' => number_format($stats['refund_requested']), 'sub' => 'Requested'],
                ];
                foreach ($statCards as $card): ?>
                    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500"><?= e($card['label']) ?></p>
                        <p class="mt-1 text-lg font-semibold text-slate-900 tabular-nums"><?= e($card['value']) ?></p>
                        <p class="mt-0.5 text-[10px] text-slate-400"><?= e($card['sub']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-4">
                <form action="/admin/orders" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="relative lg:col-span-2">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                            </div>
                            <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Basket ID, transaction, payee, merchant…" class="block w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </div>
                        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <option value="">All statuses</option>
                            <?php foreach (['success', 'failed', 'pending_gateway', 'created', 'cancelled'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= ($filters['status_normalized'] === $st) ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="payment_name" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <option value="">All payment types</option>
                            <?php foreach ($paymentNames as $pn): ?>
                                <option value="<?= e($pn['name']) ?>" <?= ($filters['payment_name'] === $pn['name']) ? 'selected' : '' ?>><?= e($pn['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                        <select name="merchant_user_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            <option value="">All merchants</option>
                            <?php foreach ($merchantOptions as $mo): ?>
                                <option value="<?= (int)$mo['id'] ?>" <?= ((int)$filters['merchant_user_id'] === (int)$mo['id']) ? 'selected' : '' ?>><?= e($mo['name'] ?? 'Merchant') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="link_given" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                            <option value="">Link: any</option>
                            <option value="1" <?= $filters['link_given'] === '1' ? 'selected' : '' ?>>Link given</option>
                            <option value="0" <?= $filters['link_given'] === '0' ? 'selected' : '' ?>>Not sent yet</option>
                        </select>
                        <select name="refund_requested" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                            <option value="">Refund: any</option>
                            <option value="1" <?= $filters['refund_requested'] === '1' ? 'selected' : '' ?>>Requested</option>
                            <option value="0" <?= $filters['refund_requested'] === '0' ? 'selected' : '' ?>>No request</option>
                        </select>
                        <input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Apply filters</button>
                        <a href="/admin/orders" class="px-3 py-2 rounded-lg text-slate-500 hover:text-slate-800 text-xs">Reset</a>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <th class="py-3 px-4 sm:px-6">Order</th>
                                <th class="py-3 px-4">Merchant</th>
                                <th class="py-3 px-4">Payee / Customer</th>
                                <th class="py-3 px-4">Amount</th>
                                <th class="py-3 px-4">Payment</th>
                                <th class="py-3 px-4">Admin fee</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Checkout visit</th>
                                <th class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="9" class="py-12 text-center text-slate-500 text-xs">No orders match your filters.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $o): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-3.5 px-4 sm:px-6">
                                            <a href="/admin/orders/view?id=<?= (int)$o['id'] ?>" class="font-mono text-[11px] font-semibold text-slate-900 hover:underline"><?= e($o['basket_id'] ?? '—') ?></a>
                                            <p class="text-[10px] text-slate-400 mt-0.5"><?= !empty($o['payment_datetime']) ? e($o['payment_datetime']) : e($o['created_at']) ?></p>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="font-medium text-slate-800"><?= e($o['merchant_name'] ?? '—') ?></span>
                                            <?php if (empty($o['merchant_user_id'])): ?>
                                                <span class="block text-[10px] text-amber-600">Merchant deleted</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-700">
                                            <?= e($o['customer_name'] ?: $o['payee_name'] ?: '—') ?>
                                        </td>
                                        <td class="py-3.5 px-4 font-mono text-slate-900 whitespace-nowrap">
                                            <?= e(number_format((float)($o['merchant_amount'] ?? $o['amount'] ?? 0), 2)) ?> <?= e($o['transaction_currency'] ?? 'PKR') ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-600"><?= e($o['payment_name'] ?? '—') ?></td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <?php if ((int)($o['payment_fee_applied'] ?? 0)): ?>
                                                <span class="text-[10px] text-slate-700"><?= e($o['payment_type_name'] ?? '—') ?></span>
                                                <span class="block font-mono text-[10px] text-slate-500"><?= e(number_format((float)($o['all_transaction_fee'] ?? 0), 2)) ?> PKR</span>
                                            <?php elseif (($o['status_normalized'] ?? '') === 'success'): ?>
                                                <a href="/admin/orders/payment-fees" class="text-[10px] text-amber-700 hover:underline">Pending</a>
                                            <?php else: ?>
                                                <span class="text-slate-400">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-4"><?= order_status_badge($o['status_normalized'] ?? 'created') ?></td>
                                        <td class="py-3.5 px-4"><?php render_return_visitor_chip($o); ?></td>
                                        <td class="py-3.5 px-4 sm:px-6 text-right">
                                            <a href="/admin/orders/view?id=<?= (int)$o['id'] ?>" class="p-1.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-100 inline-flex" title="View">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (($pagination['pages'] ?? 1) > 1): ?>
                    <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                        <span>Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?> (<?= (int)$pagination['total'] ?> orders)</span>
                        <div class="flex gap-2">
                            <?php if ($pagination['page'] > 1): ?>
                                <a href="/admin/orders?<?= e($filtersQuery) ?>&amp;page=<?= $pagination['page'] - 1 ?>" class="px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50">Previous</a>
                            <?php endif; ?>
                            <?php if ($pagination['page'] < $pagination['pages']): ?>
                                <a href="/admin/orders?<?= e($filtersQuery) ?>&amp;page=<?= $pagination['page'] + 1 ?>" class="px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../partials/return-visitor-modal.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>