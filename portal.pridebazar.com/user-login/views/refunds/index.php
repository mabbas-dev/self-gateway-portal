<?php
declare(strict_types=1);

use UserApp\MerchantOrderService;

$pageTitle = 'Refunds';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/../layout/merchant-badge.php';
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg></button>
                <h1 class="text-sm font-semibold text-slate-900">Refund history</h1>
            </div>
            <a href="<?= portal_url('/refunds/request') ?>" class="text-xs px-3 py-1.5 rounded-lg bg-slate-900 text-white hover:bg-slate-800">Request refund</a>
        </header>
        <main class="app-main space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>
            <div class="bg-white border border-slate-200 rounded-xl overflow-x-auto shadow-sm">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600"><tr>
                        <th class="text-left px-4 py-3 font-semibold">Basket</th>
                        <th class="text-left px-4 py-3 font-semibold">Amount</th>
                        <th class="text-left px-4 py-3 font-semibold">Requested</th>
                        <th class="text-left px-4 py-3 font-semibold">Status</th>
                        <th class="text-left px-4 py-3 font-semibold">Resolved</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    <?php foreach ($orders as $row): ?>
                        <?php
                        $rb = MerchantOrderService::refundStatusBadge((string)($row['refund_status'] ?? ''));
                        $rowClass = ($row['refund_status'] ?? '') === 'approved' ? 'bg-emerald-50/40' : '';
                        ?>
                        <tr class="<?= $rowClass ?> hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-mono text-slate-900"><?= e($row['basket_id'] ?? '') ?></td>
                            <td class="px-4 py-3 tabular-nums">PKR <?= number_format((float)($row['display_amount'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap"><?= e($row['refund_requested_display'] ?? MerchantOrderService::formatDisplayDate($row['refund_requested_at'] ?? '')) ?></td>
                            <td class="px-4 py-3"><?php merchant_render_badge($rb); ?></td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap"><?= e($row['refund_resolved_display'] ?? ($row['refund_resolved_at'] ? MerchantOrderService::formatDisplayDate($row['refund_resolved_at']) : '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($orders === []): ?><tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No refund requests yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php require __DIR__ . '/../layout/merchant-pagination.php'; ?>
            </div>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>