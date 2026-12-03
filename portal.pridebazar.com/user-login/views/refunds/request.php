<?php
declare(strict_types=1);

$pageTitle = 'Request refund';
$searchQuery = sanitize_query_string($_GET['search'] ?? '');
$refundableById = [];
foreach ($refundable as $row) {
    $refundableById[(int)($row['id'] ?? 0)] = $row;
}
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/../layout/merchant-badge.php';
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <div>
                    <h1 class="text-sm font-semibold text-slate-900">Request refund</h1>
                    <p class="text-[10px] text-slate-500">Within 48 hours · not yet paid out</p>
                </div>
            </div>
            <a href="<?= portal_url('/refunds') ?>" class="text-xs text-slate-600 hover:text-slate-900">View history</a>
        </header>

        <main class="app-main space-y-6 pb-16 max-w-2xl mx-auto w-full px-1">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
                <label class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Search transaction</label>
                <form method="GET" action="<?= portal_url('/refunds/request') ?>" class="mt-2 flex gap-2">
                    <div class="relative flex-1">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                        <input type="search" name="search" value="<?= e($searchQuery) ?>" placeholder="Basket ID…" class="w-full pl-9 pr-3 py-2.5 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-slate-200 focus:border-slate-400" />
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 shrink-0">Search</button>
                </form>
            </div>

            <?php if ($refundable !== []): ?>
                <form method="POST" action="<?= portal_url('/refunds/request') ?>" id="refundForm" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <input type="hidden" name="csrf_token" value="<?= e(user_csrf_token()) ?>" />
                    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50/80">
                        <p class="text-xs font-medium text-slate-800">Submit a refund request</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Choose one payment, then tell us why you need a refund.</p>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        <div>
                            <label for="order_id" class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">1 · Select payment</label>
                            <select name="order_id" id="order_id" required class="mt-2 w-full border border-slate-300 rounded-xl px-3 py-3 text-xs bg-white shadow-sm focus:ring-2 focus:ring-slate-200">
                                <option value="">Choose from eligible transactions…</option>
                                <?php foreach ($refundable as $row): ?>
                                    <option value="<?= (int)$row['id'] ?>">
                                        <?= e($row['basket_id'] ?? '') ?> · PKR <?= number_format((float)($row['display_amount'] ?? 0), 2) ?> · <?= e((string)($row['hours_left'] ?? 0)) ?>h left
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="selectionPreview" class="hidden rounded-xl border border-dashed border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 mb-2">Selected</p>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span id="previewBasket" class="font-mono font-semibold text-slate-900"></span>
                                <span id="previewAmount" class="tabular-nums text-slate-700"></span>
                                <?php merchant_render_badge(['label' => 'Eligible', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200']); ?>
                                <span id="previewHours" class="ml-auto text-amber-700 font-medium"></span>
                            </div>
                        </div>

                        <div id="reasonBlock" class="hidden">
                            <label for="reason" class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">2 · Reason</label>
                            <textarea name="reason" id="reason" rows="4" maxlength="500" class="mt-2 w-full border border-slate-300 rounded-xl px-3 py-3 text-xs leading-relaxed resize-y min-h-[100px] focus:ring-2 focus:ring-slate-200" placeholder="Example: Customer cancelled order before delivery. Duplicate charge."></textarea>
                            <p class="mt-1.5 text-[10px] text-slate-400">Minimum 10 characters · max 500</p>
                        </div>
                    </div>

                    <div class="px-5 sm:px-6 py-4 bg-slate-50 border-t border-slate-100">
                        <button type="submit" id="submitRefund" disabled class="w-full sm:w-auto px-6 py-2.5 rounded-xl text-xs font-semibold text-white bg-slate-300 cursor-not-allowed transition-colors" data-confirm="Submit refund request?" data-confirm-ok="Submit">
                            Submit refund request
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                    <p class="text-sm font-medium text-slate-800">No eligible transactions</p>
                    <p class="mt-1 text-xs text-slate-500"><?= $searchQuery !== '' ? 'Try a different basket ID or clear search.' : 'Successful payments within 48 hours that are not settled will appear here.' ?></p>
                    <?php if ($searchQuery !== ''): ?>
                        <a href="<?= portal_url('/refunds/request') ?>" class="inline-block mt-4 text-xs text-slate-700 underline">Clear search</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
(function () {
    const refundable = <?= json_encode($refundableById, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const select = document.getElementById('order_id');
    const reasonBlock = document.getElementById('reasonBlock');
    const preview = document.getElementById('selectionPreview');
    const reason = document.getElementById('reason');
    const submit = document.getElementById('submitRefund');
    if (!select) return;

    function sync() {
        const id = select.value;
        const row = id ? refundable[id] : null;
        const on = !!row;

        preview && preview.classList.toggle('hidden', !on);
        reasonBlock && reasonBlock.classList.toggle('hidden', !on);
        if (reason) reason.required = on;

        if (row && preview) {
            const b = document.getElementById('previewBasket');
            const a = document.getElementById('previewAmount');
            const h = document.getElementById('previewHours');
            if (b) b.textContent = row.basket_id || '';
            if (a) a.textContent = 'PKR ' + Number(row.display_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (h) h.textContent = (row.hours_left || 0) + 'h remaining';
        }

        if (!on) {
            if (reason) reason.value = '';
            setSubmit(false);
            return;
        }
        setSubmit(reason && reason.value.trim().length >= 10);
    }

    function setSubmit(ok) {
        if (!submit) return;
        submit.disabled = !ok;
        submit.classList.toggle('bg-slate-900', ok);
        submit.classList.toggle('hover:bg-slate-800', ok);
        submit.classList.toggle('bg-slate-300', !ok);
        submit.classList.toggle('cursor-not-allowed', !ok);
    }

    select.addEventListener('change', sync);
    reason && reason.addEventListener('input', sync);
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>