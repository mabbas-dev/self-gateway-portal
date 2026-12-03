<?php
/**
 * Admin Dashboard — platform overview (aligned with merchant dashboard layout).
 */
declare(strict_types=1);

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

$pageTitle = 'Dashboard';
$metrics = $metrics ?? [];
$successCount = (int)($metrics['success'] ?? 0);
$failedCount = (int)($metrics['failed'] ?? 0);
$decidedCount = $successCount + $failedCount;
$totalDecided = max(1, $decidedCount);
$successPct = $successCount / $totalDecided;
$successRate = (float)($metrics['success_rate'] ?? 0);
$failRate = (float)($metrics['fail_rate'] ?? 0.0);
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
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight">Dashboard</h1>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <span class="text-xs text-slate-600 font-normal hidden sm:inline">All merchants</span>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="hidden md:flex items-center gap-2 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200 text-slate-600 text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span class="font-mono text-[11px]"><?= e(get_client_ip()) ?></span>
                </div>
                <span class="text-[11px] text-slate-600 hidden lg:inline"><?= e($user['username'] ?? 'Admin') ?></span>
                <a href="/admin/settings" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors">Settings</a>
            </div>
        </header>
        <main class="app-main app-main--list space-y-6 pb-12">
            <?php if (!empty($success) || !empty($error)): ?>
                <?php if (!empty($success)): ?>
                    <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs"><?= e($success) ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-xs"><?= e($error) ?></div>
                <?php endif; ?>
            <?php endif; ?>

            <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/80 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Platform overview · last <?= $periodDays ?> days</h2>
                    <span class="text-[10px] text-slate-500"><?= (int)($metrics['orders_lifetime'] ?? 0) ?> orders lifetime · <?= (int)($metrics['success_lifetime'] ?? 0) ?> successful</span>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-12 lg:divide-x divide-slate-100">
                    <div class="lg:col-span-4 p-5 sm:p-6 flex flex-col">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-4">Payment outcomes (all merchants)</p>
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
                                    <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span><span class="text-xs font-medium text-slate-700">Success</span></div>
                                    <span class="text-xs font-semibold text-slate-900 tabular-nums"><?= $successCount ?> · <?= e((string)$successRate) ?>%</span>
                                </div>
                                <div class="rounded-lg border border-slate-200 bg-[#fcfcfc] px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span><span class="text-xs font-medium text-slate-700">Failed</span></div>
                                    <span class="text-xs font-semibold text-slate-900 tabular-nums"><?= $failedCount ?> · <?= e((string)$failRate) ?>%</span>
                                </div>
                                <div class="rounded-lg border border-slate-200 bg-[#fcfcfc] px-3.5 py-2.5 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span><span class="text-xs font-medium text-slate-700">Pending gateway</span></div>
                                    <span class="text-xs font-semibold text-slate-900 tabular-nums"><?= (int)($metrics['pending'] ?? 0) ?></span>
                                </div>
                                <?php if ($decidedCount === 0): ?>
                                <p class="text-[11px] text-slate-500 text-center pt-1">No completed payments in this period yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-8 p-5 sm:p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                            <div class="rounded-lg border border-slate-200 bg-white p-4 min-h-[5.5rem] flex flex-col justify-between shadow-[0_1px_0_rgba(15,23,42,0.04)]">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500"><?= $periodDays ?>-day gross sales</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900 tabular-nums"><span class="text-xs font-medium text-slate-500 mr-1">PKR</span><?= number_format((float)($metrics['sales_30d'] ?? 0), 2) ?></p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white p-4 min-h-[5.5rem] flex flex-col justify-between">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Fees collected</p>
                                <p class="mt-2 text-lg font-semibold text-slate-900 tabular-nums"><span class="text-xs text-slate-500 mr-1">PKR</span><?= number_format((float)($metrics['fees_30d'] ?? 0), 2) ?></p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white p-4 min-h-[5.5rem] flex flex-col justify-between">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Merchants active</p>
                                <p class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums"><?= (int)($metrics['merchants_approved'] ?? 0) ?>
                                    <span class="text-xs font-normal text-slate-500">/ <?= (int)($metrics['merchants_suspended'] ?? 0) ?> suspended</span>
                                </p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white p-4 min-h-[5.5rem] flex flex-col justify-between">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Awaiting settlement</p>
                                <p class="mt-2 text-xl font-semibold text-slate-900 tabular-nums"><?= (int)($metrics['pending_settlement'] ?? 0) ?> orders</p>
                                <p class="text-[11px] text-slate-500 tabular-nums">Net PKR <?= number_format((float)($metrics['pending_settlement_net'] ?? 0), 2) ?></p>
                            </div>
                            <div class="rounded-lg border border-amber-200/80 bg-amber-50/40 p-4 min-h-[5.5rem] flex flex-col justify-between">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-amber-800/80">Refund pending</p>
                                <p class="mt-2 text-2xl font-semibold text-amber-800 tabular-nums"><?= (int)($metrics['pending_refund'] ?? 0) ?></p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 min-h-[5.5rem] flex flex-col justify-center gap-1.5 text-xs">
                                <a href="/admin/settlements/pending" class="font-semibold text-slate-900 hover:text-slate-700">Pending settlements →</a>
                                <a href="/admin/refunds" class="text-slate-600 hover:text-slate-900">Review refunds</a>
                                <a href="/admin/orders" class="text-slate-600 hover:text-slate-900">All orders</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 lg:col-span-1">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">System status</h2>
                    <ul class="space-y-2.5 text-xs">
                        <li class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-100">
                            <span class="text-slate-600">PayFast gateway</span>
                            <span class="font-semibold <?= !empty($metrics['gateway_configured']) ? 'text-emerald-700' : 'text-rose-700' ?>"><?= !empty($metrics['gateway_configured']) ? 'Configured' : 'Not set' ?></span>
                        </li>
                        <li class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-100">
                            <span class="text-slate-600">SMTP customer emails</span>
                            <span class="font-semibold <?= !empty($metrics['smtp_enabled']) ? 'text-emerald-700' : 'text-slate-500' ?>"><?= !empty($metrics['smtp_enabled']) ? 'Enabled' : 'Off' ?></span>
                        </li>
                        <li class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-100">
                            <span class="text-slate-600">Merchant callbacks stuck</span>
                            <span class="font-semibold tabular-nums <?= (int)($metrics['callback_issues'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-700' ?>"><?= (int)($metrics['callback_issues'] ?? 0) ?></span>
                        </li>
                        <li class="flex items-center justify-between gap-2 py-1.5">
                            <span class="text-slate-600">Success emails failed</span>
                            <span class="font-semibold tabular-nums <?= (int)($metrics['email_send_failed'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-700' ?>"><?= (int)($metrics['email_send_failed'] ?? 0) ?></span>
                        </li>
                    </ul>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                        <a href="/admin/settings/gateway" class="text-[11px] font-medium px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700">Gateway</a>
                        <a href="/admin/settings/email" class="text-[11px] font-medium px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700">SMTP</a>
                        <a href="/admin/users" class="text-[11px] font-medium px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700">Merchants</a>
                    </div>
                    <p class="mt-3 text-[11px] text-slate-500">Settled to merchants (all time): <strong class="text-slate-800">PKR <?= number_format((float)($metrics['settled_total'] ?? 0), 2) ?></strong></p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden lg:col-span-2">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">Top merchants · <?= $periodDays ?> days</h2>
                        <a href="/admin/users" class="text-xs text-slate-600 hover:text-slate-900">All merchants</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-600"><tr>
                                <th class="px-4 py-2.5">Merchant</th>
                                <th class="px-4 py-2.5">Successful orders</th>
                                <th class="px-4 py-2.5 text-right">Volume (PKR)</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-100">
                            <?php foreach (($metrics['top_merchants'] ?? []) as $m): ?>
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-slate-900">
                                        <a href="/admin/users/edit?id=<?= (int)$m['merchant_user_id'] ?>" class="hover:underline"><?= e($m['label']) ?></a>
                                    </td>
                                    <td class="px-4 py-2.5 tabular-nums text-slate-700"><?= (int)$m['orders'] ?></td>
                                    <td class="px-4 py-2.5 tabular-nums text-right font-semibold"><?= number_format((float)$m['volume'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (($metrics['top_merchants'] ?? []) === []): ?>
                                <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No successful payments in this period.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Recent orders (platform)</h2>
                    <a href="/admin/orders" class="text-xs text-slate-600 hover:text-slate-900">See all</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-600"><tr>
                            <th class="px-4 py-2.5">Merchant</th>
                            <th class="px-4 py-2.5">Client order ID</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">Amount</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5"></th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        <?php foreach (($metrics['recent'] ?? []) as $row): ?>
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-2.5 text-slate-800"><?= e($row['merchant_label'] ?? '—') ?></td>
                                <td class="px-4 py-2.5 font-mono text-slate-900"><?= e($row['client_order_id'] ?? '—') ?></td>
                                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap"><?= e($row['payment_date_display'] ?? '—') ?></td>
                                <td class="px-4 py-2.5 tabular-nums">PKR <?= number_format((float)($row['display_amount'] ?? 0), 2) ?></td>
                                <td class="px-4 py-2.5"><?= order_status_badge($row['status_normalized'] ?? 'created') ?></td>
                                <td class="px-4 py-2.5 text-right"><a href="/admin/orders/view?id=<?= (int)($row['id'] ?? 0) ?>" class="text-slate-600 hover:text-slate-900 font-medium">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (($metrics['recent'] ?? []) === []): ?>
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No orders yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>