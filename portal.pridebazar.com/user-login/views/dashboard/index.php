<?php
declare(strict_types=1);

use UserApp\MerchantOrderService;

$pageTitle = 'Dashboard';
require __DIR__ . '/../layout/merchant-badge.php';
$metrics = $metrics ?? [];
$successCount = (int)($metrics['success'] ?? 0);
$failedCount = (int)($metrics['failed'] ?? 0);
$decidedCount = $successCount + $failedCount;
$totalDecided = max(1, $decidedCount);
$successPct = $successCount / $totalDecided;
$successRate = (float)($metrics['success_rate'] ?? 0);
$failRate = $decidedCount > 0 ? round(($failedCount / $decidedCount) * 100, 1) : 0.0;
$periodDays = (int)($metrics['period_days'] ?? 30);
$circ = 2 * M_PI * 42;
$successLen = $circ * $successPct;
$failLen = $circ - $successLen;
require __DIR__ . '/../layout/header.php';
?>
<style>
    @keyframes donut-draw { from { stroke-dashoffset: <?= (int)$circ ?>; } to { stroke-dashoffset: 0; } }
    .donut-success { stroke-dasharray: <?= $successLen ?> <?= $circ ?>; animation: donut-draw 1.2s ease-out forwards; }
    .donut-fail { stroke-dasharray: <?= $failLen ?> <?= $circ ?>; stroke-dashoffset: -<?= $successLen ?>; animation: donut-draw 1.4s ease-out forwards; }
</style>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center gap-3 sticky top-0 z-30">
            <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Toggle Navigation">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>
            <h1 class="text-sm font-semibold text-slate-900">Dashboard</h1>
        </header>
        <main class="app-main app-main--list space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/80">
                    <h2 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Overview · last <?= $periodDays ?> days</h2>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-12 lg:divide-x divide-slate-100">
                    <div class="lg:col-span-4 p-5 sm:p-6 flex flex-col">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-4">Payment outcomes</p>
                        <div class="flex flex-col sm:flex-row lg:flex-col items-center gap-5 flex-1">
                            <div class="relative w-[140px] h-[140px] shrink-0">
                                <svg width="140" height="140" viewBox="0 0 100 100" class="absolute inset-0 -rotate-90" aria-hidden="true">
                                    <circle cx="50" cy="50" r="42" fill="none" stroke="#f1f5f9" stroke-width="11" />
                                    <?php if ($decidedCount > 0): ?>
                                    <circle cx="50" cy="50" r="42" fill="none" stroke="#10b981" stroke-width="11" stroke-linecap="round" class="donut-success" />
                                    <circle cx="50" cy="50" r="42" fill="none" stroke="#f43f5e" stroke-width="11" stroke-linecap="round" class="donut-fail" />
                                    <?php endif; ?>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
                                    <span class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700">Success</span>
                                    <span class="text-2xl font-bold text-slate-900 tabular-nums leading-tight"><?= e((string)$successRate) ?>%</span>
                                </div>
                            </div>
                            <div class="w-full space-y-2.5">
                                <div class="rounded-lg border border-slate-200 bg-[#fcfcfc] px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                                        <span class="text-xs font-medium text-slate-700">Success</span>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-900 tabular-nums shrink-0"><?= $successCount ?> · <?= e((string)$successRate) ?>%</span>
                                </div>
                                <div class="rounded-lg border border-slate-200 bg-[#fcfcfc] px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0" aria-hidden="true"></span>
                                        <span class="text-xs font-medium text-slate-700">Failed</span>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-900 tabular-nums shrink-0"><?= $failedCount ?> · <?= e((string)$failRate) ?>%</span>
                                </div>
                                <?php if ($decidedCount === 0): ?>
                                <p class="text-[11px] text-slate-500 text-center pt-1">No completed payments in this period yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-8 p-5 sm:p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 h-full">
                            <div class="rounded-lg border border-slate-200 bg-white p-4 min-h-[5.5rem] flex flex-col justify-between shadow-[0_1px_0_rgba(15,23,42,0.04)]">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">30-day sales</p>
                                <p class="mt-2 text-lg sm:text-xl font-semibold text-slate-900 tabular-nums leading-snug">
                                    <span class="text-xs font-medium text-slate-500 mr-1">PKR</span><?= number_format((float)($metrics['sales_30d'] ?? 0), 2) ?>
                                </p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white p-4 min-h-[5.5rem] flex flex-col justify-between shadow-[0_1px_0_rgba(15,23,42,0.04)]">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Awaiting payout</p>
                                <p class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums"><?= (int)($metrics['pending_settlement'] ?? 0) ?></p>
                            </div>
                            <div class="rounded-lg border border-amber-200/80 bg-amber-50/40 p-4 min-h-[5.5rem] flex flex-col justify-between shadow-[0_1px_0_rgba(15,23,42,0.04)]">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-amber-800/80">Refund pending</p>
                                <p class="mt-2 text-2xl font-semibold text-amber-800 tabular-nums"><?= (int)($metrics['pending_refund'] ?? 0) ?></p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 min-h-[5.5rem] flex flex-col justify-center gap-2 shadow-[0_1px_0_rgba(15,23,42,0.04)]">
                                <a href="<?= portal_url('/refunds/request') ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-900 hover:text-slate-700 transition-colors">
                                    Request a refund
                                    <span aria-hidden="true">→</span>
                                </a>
                                <a href="<?= portal_url('/orders') ?>" class="text-xs text-slate-600 hover:text-slate-900 transition-colors">View all orders</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Recent orders</h2>
                    <a href="<?= portal_url('/orders') ?>" class="text-xs text-slate-600 hover:text-slate-900">See all</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-600"><tr>
                            <th class="px-4 py-2.5">Client order ID</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">Amount</th>
                            <th class="px-4 py-2.5">Status</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        <?php foreach (($metrics['recent'] ?? []) as $row): ?>
                            <?php $pipeBadge = MerchantOrderService::pipelineBadge((string)($row['pipeline'] ?? '')); ?>
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-slate-900"><?= e($row['client_order_id'] ?? '—') ?></td>
                                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap"><?= e($row['payment_date_display'] ?? MerchantOrderService::formatDisplayDate($row['payment_datetime'] ?? $row['created_at'] ?? '')) ?></td>
                                <td class="px-4 py-2.5 tabular-nums">PKR <?= number_format((float)($row['display_amount'] ?? 0), 2) ?></td>
                                <td class="px-4 py-2.5"><?php merchant_render_badge($pipeBadge); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (($metrics['recent'] ?? []) === []): ?>
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No orders yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>