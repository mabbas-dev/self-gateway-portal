<?php
declare(strict_types=1);

/**
 * VS Code–style JSON panel (Prism).
 *
 * @var string $panelId
 * @var string $title
 * @var string|null $subtitle
 * @var string|null $jsonRaw
 */

if (empty($jsonRaw)) {
    return;
}

$decoded = json_decode((string)$jsonRaw, true);
if (is_array($decoded)) {
    $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} else {
    $pretty = (string)$jsonRaw;
}

$panelId = $panelId ?? 'json-panel';
$subtitle = $subtitle ?? null;
?>
<div class="rounded-xl border border-slate-200 bg-[#1e1e1e] shadow-sm overflow-hidden" data-json-panel="<?= e($panelId) ?>">
    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-[#252526] border-b border-[#3c3c3c]">
        <div>
            <p class="text-[11px] font-semibold text-[#cccccc]"><?= e($title) ?></p>
            <?php if ($subtitle !== null && $subtitle !== ''): ?>
                <p class="text-[10px] text-[#858585]"><?= e($subtitle) ?></p>
            <?php endif; ?>
        </div>
        <button type="button"
                class="json-copy text-[10px] font-medium text-[#858585] hover:text-white px-2 py-1 rounded"
                data-copy-from="<?= e($panelId) ?>">Copy</button>
    </div>
    <pre class="m-0 p-4 overflow-x-auto text-[11px] leading-relaxed max-h-[28rem] overflow-y-auto"><code id="<?= e($panelId) ?>" class="language-json"><?= e($pretty) ?></code></pre>
</div>