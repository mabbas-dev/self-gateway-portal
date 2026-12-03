<?php
declare(strict_types=1);

use UserApp\MerchantOrderService;

$pageTitle = 'Orders';
require __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/portal-nav.php';
require_once __DIR__ . '/../../../views/partials/return-visitor.php';
require __DIR__ . '/../layout/merchant-badge.php';
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 flex items-center gap-3 sticky top-0 z-30">
            <button type="button" onclick="toggleSidebar()" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg></button>
            <h1 class="text-sm font-semibold text-slate-900">Orders</h1>
        </header>
        <main class="app-main space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>
            <form method="GET" action="<?= portal_url('/orders') ?>" class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap gap-3 items-end shadow-sm">
                <?php if (!empty($pagination['per_page'])): ?>
                    <input type="hidden" name="per_page" value="<?= (int)$pagination['per_page'] ?>" />
                <?php endif; ?>
                <div class="flex-1 min-w-[200px]">
                    <label class="text-[10px] uppercase text-slate-500 font-semibold tracking-wider">Search</label>
                    <input name="search" value="<?= e($_GET['search'] ?? '') ?>" class="mt-1 w-full border border-slate-300 rounded-lg px-3 py-2 text-xs" placeholder="Client order ID" />
                </div>
                <div>
                    <label class="text-[10px] uppercase text-slate-500 font-semibold tracking-wider">Payment</label>
                    <select name="status" class="mt-1 border border-slate-300 rounded-lg px-3 py-2 text-xs">
                        <option value="">All</option>
                        <?php foreach (['success','failed','pending_gateway','created','cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($_GET['status'] ?? '') === $st ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs rounded-lg hover:bg-slate-800">Filter</button>
            </form>
            <div class="bg-white border border-slate-200 rounded-xl overflow-x-auto shadow-sm">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-600"><tr>
                        <th class="text-left px-4 py-3 font-semibold">Client order ID</th>
                        <th class="text-left px-4 py-3 font-semibold">Date</th>
                        <th class="text-left px-4 py-3 font-semibold">Channel</th>
                        <th class="text-left px-4 py-3 font-semibold">Amount</th>
                        <th class="text-left px-4 py-3 font-semibold">Payment</th>
                        <th class="text-left px-4 py-3 font-semibold">Pipeline</th>
                        <?php if (!empty($showCheckoutVisitor)): ?>
                        <th class="text-left px-4 py-3 font-semibold">Checkout visit</th>
                        <?php endif; ?>
                        <th class="text-left px-4 py-3 font-semibold w-[1%] whitespace-nowrap">Details</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    <?php foreach ($orders as $row): ?>
                        <?php
                        $payBadge = MerchantOrderService::paymentStatusBadge((string)($row['status_normalized'] ?? ''));
                        $pipeBadge = MerchantOrderService::pipelineBadge((string)($row['pipeline'] ?? ''));
                        $chanBadge = MerchantOrderService::channelBadge($row);
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono">
                                <button type="button"
                                        class="text-left font-mono text-slate-900 hover:underline"
                                        data-order-id="<?= (int)$row['id'] ?>"
                                        data-client-order-id="<?= e($row['client_order_id'] ?? '') ?>"
                                        onclick="openOrderDetailModal(this)"><?= e($row['client_order_id'] ?? '—') ?></button>
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap"><?= e($row['payment_date_display'] ?? MerchantOrderService::formatDisplayDate($row['payment_datetime'] ?? $row['created_at'] ?? '')) ?></td>
                            <td class="px-4 py-3"><?php merchant_render_badge($chanBadge); ?></td>
                            <td class="px-4 py-3 tabular-nums font-medium text-slate-900">PKR <?= number_format((float)($row['display_amount'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3"><?php merchant_render_badge($payBadge); ?></td>
                            <td class="px-4 py-3"><?php merchant_render_badge($pipeBadge); ?></td>
                            <?php if (!empty($showCheckoutVisitor)): ?>
                            <td class="px-4 py-3"><?php render_return_visitor_chip($row); ?></td>
                            <?php endif; ?>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <button type="button"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-colors"
                                        data-order-id="<?= (int)$row['id'] ?>"
                                        data-client-order-id="<?= e($row['client_order_id'] ?? '') ?>"
                                        onclick="openOrderDetailModal(this)">
                                    View more
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php
                    $orderColspan = !empty($showCheckoutVisitor) ? 8 : 7;
                    if ($orders === []): ?><tr><td colspan="<?= $orderColspan ?>" class="px-4 py-10 text-center text-slate-500">No orders found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php require __DIR__ . '/../layout/merchant-pagination.php'; ?>
            </div>
        </main>
    </div>
</div>

<div id="orderDetailModal"
     class="fixed inset-0 z-[60] hidden items-center justify-center p-4 sm:p-6 bg-slate-900/40 backdrop-blur-sm"
     role="dialog"
     aria-modal="true"
     aria-labelledby="orderDetailModalTitle"
     onclick="if (event.target === this) closeOrderDetailModal()">
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-2xl max-h-[min(90vh,720px)] flex flex-col overflow-hidden transform transition-all"
         onclick="event.stopPropagation()">
        <div class="px-5 py-4 border-b border-slate-100 flex items-start justify-between gap-3 shrink-0 bg-white">
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Order details</p>
                <h2 id="orderDetailModalTitle" class="mt-1 text-sm font-semibold text-slate-900 font-mono truncate">—</h2>
            </div>
            <button type="button"
                    onclick="closeOrderDetailModal()"
                    class="p-2 -mr-1 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100"
                    aria-label="Close">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div id="orderDetailModalBody" class="px-5 py-4 overflow-y-auto flex-1 text-xs">
            <p class="text-slate-500">Loading…</p>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('orderDetailModal');
    const body = document.getElementById('orderDetailModalBody');
    const titleEl = document.getElementById('orderDetailModalTitle');
    const detailBase = <?= json_encode(portal_url('/orders/detail'), JSON_UNESCAPED_SLASHES) ?>;

    window.openOrderDetailModal = function (btn) {
        if (!modal || !body) return;
        const id = btn.getAttribute('data-order-id');
        const clientOrderId = btn.getAttribute('data-client-order-id') || 'Order';
        if (titleEl) titleEl.textContent = clientOrderId;
        body.innerHTML = '<p class="text-slate-500 py-2">Loading…</p>';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        fetch(detailBase + '?id=' + encodeURIComponent(id), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) {
                if (!res.ok) throw new Error('not_found');
                return res.text();
            })
            .then(function (html) { body.innerHTML = html; })
            .catch(function () {
                body.innerHTML = '<p class="text-rose-600 py-2">Could not load order details. Please try again.</p>';
            });
    };

    window.closeOrderDetailModal = function () {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeOrderDetailModal();
        }
    });
})();
</script>

<?php require __DIR__ . '/../../../views/partials/return-visitor-modal.php'; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>