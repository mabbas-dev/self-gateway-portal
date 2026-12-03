<?php
/**
 * Render a small status pill in merchant portal tables.
 *
 * @param array{label: string, class: string} $badge
 */
declare(strict_types=1);

function merchant_render_badge(array $badge): void
{
    $label = (string)($badge['label'] ?? '');
    $class = (string)($badge['class'] ?? 'bg-slate-50 text-slate-600 border-slate-200');
    echo '<span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-semibold tracking-wide whitespace-nowrap '
        . $class . '">' . e($label) . '</span>';
}