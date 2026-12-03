<?php
declare(strict_types=1);

use App\PortalAccessFields;

/** @var array<string, mixed> $row */
?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
        <h2 class="text-sm font-semibold text-slate-900 tracking-tight">Merchant portal access</h2>
        <p class="text-[11px] text-slate-500 mt-0.5">Control which pages this merchant can open. Locked items show a lock icon and cannot be opened.</p>
    </div>
    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <?php
        $items = [
            ['portal_access_api', 'API Keys', 'View and rotate public/private keys (`/settings/api`).'],
            ['portal_access_developer', 'Developer Area', 'Integration docs and API reference (`/developer`).'],
            ['portal_access_refunds', 'Refunds', 'Request refund and refund history.'],
            ['portal_access_checkout_visitor', 'Checkout visit data', 'IP, country flag, and browser details on orders (checkout capture).'],
        ];
        foreach ($items as [$name, $title, $help]):
            $checked = PortalAccessFields::isChecked($row, $name);
        ?>
        <label class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 hover:border-slate-300 cursor-pointer bg-white">
            <span class="mt-0.5 flex shrink-0">
                <input type="hidden" name="<?= e($name) ?>" value="0">
                <input type="checkbox" name="<?= e($name) ?>" value="1" <?= $checked ? 'checked' : '' ?>
                       class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
            </span>
            <span class="min-w-0">
                <span class="block text-xs font-semibold text-slate-900"><?= e($title) ?></span>
                <span class="block text-[11px] text-slate-500 mt-0.5 leading-relaxed"><?= e($help) ?></span>
            </span>
        </label>
        <?php endforeach; ?>
    </div>
</div>