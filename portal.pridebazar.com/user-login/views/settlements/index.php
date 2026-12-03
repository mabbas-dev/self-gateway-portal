<?php
declare(strict_types=1);
$pageTitle = 'Settlements';
$batches = $batches ?? [];
$searchQuery = sanitize_query_string($_GET['search'] ?? '');
require __DIR__ . '/../layout/header.php';
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 flex items-center gap-3">
            <button type="button" onclick="toggleSidebar()" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg></button>
            <h1 class="text-sm font-semibold text-slate-900">Settlements</h1>
        </header>
        <main class="app-main space-y-4 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>
            <p class="text-xs text-slate-500">Completed payouts only — bank transfer references are not shown here.</p>
            <p class="text-[11px] text-slate-500 leading-relaxed max-w-2xl">
                You may receive less than the net paid amount shown; other charges such as MDR, sales tax, and similar fees may apply.
            </p>

            <form method="GET" action="<?= portal_url('/settlements') ?>" class="flex flex-wrap gap-2 items-center">
                <?php if (!empty($pagination['per_page'])): ?>
                    <input type="hidden" name="per_page" value="<?= (int)$pagination['per_page'] ?>" />
                <?php endif; ?>
                <input type="search" name="search" value="<?= e($searchQuery) ?>" placeholder="Search by basket in a batch…" class="flex-1 min-w-[200px] border border-slate-300 rounded-lg px-3 py-2 text-xs" />
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs rounded-lg">Search</button>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600"><tr>
                        <th class="text-left px-4 py-3">Batch ID</th>
                        <th class="text-left px-4 py-3">Orders processed</th>
                        <th class="text-left px-4 py-3">Net paid</th>
                        <th class="text-left px-4 py-3">Date &amp; time</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    <?php foreach ($batches as $batch): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono text-slate-900"><?= e($batch['batch_id'] ?? '') ?></td>
                            <td class="px-4 py-3 tabular-nums"><?= (int)($batch['order_count'] ?? 0) ?></td>
                            <td class="px-4 py-3 tabular-nums">PKR <?= number_format((float)($batch['net_paid'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap"><?= e($batch['settled_display'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($batches === []): ?>
                        <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">No settlements yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                <?php require __DIR__ . '/../layout/merchant-pagination.php'; ?>
            </div>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>