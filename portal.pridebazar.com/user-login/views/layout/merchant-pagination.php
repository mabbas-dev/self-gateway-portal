<?php
/**
 * Merchant list pagination + per-page (saved on user account via GET per_page).
 *
 * Requires: $pagination, $listBaseUrl, $listQuery (array, no page key)
 */
declare(strict_types=1);

$pagination = $pagination ?? ['page' => 1, 'pages' => 1, 'total' => 0, 'per_page' => 25];
$page = (int)($pagination['page'] ?? 1);
$pages = max(1, (int)($pagination['pages'] ?? 1));
$total = (int)($pagination['total'] ?? 0);
$perPage = (int)($pagination['per_page'] ?? 25);
$listQuery = $listQuery ?? [];
$listBaseUrl = $listBaseUrl ?? portal_url('/orders');

$from = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
$to = $total > 0 ? min($total, $page * $perPage) : 0;

$buildUrl = static function (int $targetPage) use ($listBaseUrl, $listQuery, $perPage): string {
    $q = array_merge($listQuery, ['page' => $targetPage, 'per_page' => $perPage]);

    return $listBaseUrl . '?' . http_build_query($q);
};
?>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 px-4 py-3 border-t border-slate-100 bg-slate-50/50 text-xs text-slate-600">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <span>
            <?php if ($total > 0): ?>
                Showing <strong class="text-slate-800"><?= $from ?>–<?= $to ?></strong> of <strong class="text-slate-800"><?= $total ?></strong>
            <?php else: ?>
                No rows
            <?php endif; ?>
        </span>
        <form method="GET" action="<?= e($listBaseUrl) ?>" class="flex items-center gap-2">
            <?php foreach ($listQuery as $key => $val): ?>
                <?php if ($key === 'per_page' || $val === '' || $val === null) {
                    continue;
                } ?>
                    <input type="hidden" name="<?= e((string)$key) ?>" value="<?= e((string)$val) ?>" />
            <?php endforeach; ?>
            <input type="hidden" name="page" value="1" />
            <label class="text-[10px] uppercase tracking-wider text-slate-500 whitespace-nowrap">Per page</label>
            <input type="number" name="per_page" min="5" max="100" step="1" value="<?= $perPage ?>" class="w-16 border border-slate-300 rounded-md px-2 py-1 text-xs tabular-nums" aria-label="Rows per page" />
            <button type="submit" class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-medium">Apply</button>
        </form>
    </div>
    <?php if ($pages > 1): ?>
        <div class="flex items-center gap-2">
            <?php if ($page > 1): ?>
                <a href="<?= e($buildUrl($page - 1)) ?>" class="px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 font-medium">Previous</a>
            <?php endif; ?>
            <span class="tabular-nums px-2">Page <?= $page ?> / <?= $pages ?></span>
            <?php if ($page < $pages): ?>
                <a href="<?= e($buildUrl($page + 1)) ?>" class="px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 font-medium">Next</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>