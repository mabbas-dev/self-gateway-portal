<?php
/**
 * Admin refund approval queue
 */
declare(strict_types=1);

$pageTitle = 'Refund requests';
require __DIR__ . '/../layout/header.php';

$statusFilter = $filters['refund_status'] ?? 'pending';
$statusTabs = [
    'pending'  => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'all'      => 'All',
];
$currentTab = $statusFilter === '' ? 'all' : $statusFilter;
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
                <h1 class="text-sm font-semibold text-slate-900 truncate">Refund requests</h1>
            </div>
            <?php if (!empty($pendingCount)): ?>
                <span class="text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200"><?= (int)$pendingCount ?> pending</span>
            <?php endif; ?>
        </header>

        <main class="app-main app-main--list space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <form method="GET" action="/admin/refunds" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                    <div class="flex-1">
                        <label class="text-[10px] uppercase tracking-wider text-slate-500">Search</label>
                        <input type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Basket, merchant…" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-slate-400 focus:ring-1 focus:ring-slate-200" />
                    </div>
                    <div>
                        <label class="text-[10px] uppercase tracking-wider text-slate-500">Status</label>
                        <select name="status" class="mt-1 w-full sm:w-40 rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <?php foreach ($statusTabs as $val => $label): ?>
                                <option value="<?= e($val) ?>" <?= $currentTab === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Filter</button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Basket</th>
                                <th class="px-4 py-3 font-semibold">Merchant</th>
                                <th class="px-4 py-3 font-semibold">Amount</th>
                                <th class="px-4 py-3 font-semibold">Requested</th>
                                <th class="px-4 py-3 font-semibold">Reason</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if ($orders === []): ?>
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-slate-500">No refund requests match this filter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $row): ?>
                                    <?php
                                    $rs = (string)($row['refund_status'] ?? 'none');
                                    $badge = match ($rs) {
                                        'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'rejected' => 'bg-rose-50 text-rose-800 border-rose-200',
                                        default => 'bg-slate-50 text-slate-600 border-slate-200',
                                    };
                                    $amt = (float)($row['merchant_amount'] ?? $row['amount'] ?? 0);
                                    ?>
                                    <tr class="hover:bg-slate-50/80">
                                        <td class="px-4 py-3 font-mono text-slate-900">
                                            <a href="/admin/orders/view?id=<?= (int)$row['id'] ?>" class="hover:underline"><?= e($row['basket_id'] ?? '') ?></a>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700"><?= e($row['merchant_name'] ?? '') ?></td>
                                        <td class="px-4 py-3 tabular-nums">PKR <?= number_format($amt, 2) ?></td>
                                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap"><?= e($row['refund_requested_at'] ?? '—') ?></td>
                                        <td class="px-4 py-3 text-slate-600 max-w-xs truncate" title="<?= e($row['refund_reason'] ?? '') ?>"><?= e($row['refund_reason'] ?? '') ?></td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex px-2 py-0.5 rounded border text-[10px] font-medium uppercase tracking-wide <?= $badge ?>"><?= e($rs) ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <?php if ($rs === 'pending'): ?>
                                                <form method="POST" action="/admin/refunds/approve" class="inline" data-confirm="Approve this refund? The order will be excluded from settlement." data-confirm-ok="Approve">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                                                    <input type="hidden" name="order_id" value="<?= (int)$row['id'] ?>" />
                                                    <button type="submit" class="px-2.5 py-1 rounded-md bg-emerald-600 text-white text-[10px] font-medium hover:bg-emerald-700">Approve</button>
                                                </form>
                                                <form method="POST" action="/admin/refunds/reject" class="inline ml-1" data-confirm="Reject this refund request?" data-confirm-ok="Reject" data-confirm-variant="default">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                                                    <input type="hidden" name="order_id" value="<?= (int)$row['id'] ?>" />
                                                    <button type="submit" class="px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 text-[10px] font-medium hover:bg-slate-50">Reject</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-slate-400 text-[10px]"><?= e($row['refund_resolved_at'] ?? '') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (($pagination['pages'] ?? 1) > 1): ?>
                    <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                        <span>Page <?= (int)($pagination['page'] ?? 1) ?> of <?= (int)($pagination['pages'] ?? 1) ?></span>
                        <div class="flex gap-2">
                            <?php
                            $q = $_GET;
                            $pg = (int)($pagination['page'] ?? 1);
                            if ($pg > 1):
                                $q['page'] = $pg - 1;
                            ?>
                                <a href="/admin/refunds?<?= http_build_query($q) ?>" class="px-2 py-1 border rounded">Prev</a>
                            <?php endif; ?>
                            <?php if ($pg < (int)($pagination['pages'] ?? 1)):
                                $q['page'] = $pg + 1;
                            ?>
                                <a href="/admin/refunds?<?= http_build_query($q) ?>" class="px-2 py-1 border rounded">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>