<?php
declare(strict_types=1);

use UserApp\MerchantPortalAccess;

if (!function_exists('merchant_portal_flags')) {
    function merchant_portal_flags(): array
    {
        return MerchantPortalAccess::currentFlags();
    }
}

if (!function_exists('merchant_portal_can')) {
    function merchant_portal_can(string $feature): bool
    {
        return MerchantPortalAccess::can(merchant_portal_flags(), $feature);
    }
}

if (!function_exists('merchant_portal_nav_link')) {
    function merchant_portal_nav_link(
        string $href,
        string $label,
        bool $active,
        bool $allowed,
        string $iconSvg
    ): void {
        if ($allowed) {
            ?>
            <a href="<?= e($href) ?>"
               onclick="if (window.innerWidth < 1024) closeSidebar();"
               class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $active ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                <?= $iconSvg ?>
                <span><?= e($label) ?></span>
            </a>
            <?php

            return;
        }
        ?>
        <div class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium text-slate-400 cursor-not-allowed select-none"
             title="Locked — contact your provider for access">
            <span class="relative flex items-center justify-center w-4 h-4 shrink-0 opacity-60">
                <?= $iconSvg ?>
            </span>
            <span class="flex-1"><?= e($label) ?></span>
            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.875a4.875 4.875 0 1 0-9.75 0V10.5m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
            </svg>
        </div>
        <?php
    }
}

if (!function_exists('merchant_portal_sub_link')) {
    function merchant_portal_sub_link(string $href, string $label, bool $active, bool $allowed): void
    {
        if ($allowed) {
            echo '<a href="' . e($href) . '" class="block px-2.5 py-1.5 rounded-md text-xs ' . ($active ? 'bg-slate-50 font-semibold text-slate-950' : 'text-slate-600 hover:bg-slate-50') . '">' . e($label) . '</a>';

            return;
        }
        echo '<span class="block px-2.5 py-1.5 rounded-md text-xs text-slate-400 cursor-not-allowed" title="Locked">'
            . e($label) . ' <span class="text-[10px]">(locked)</span></span>';
    }
}