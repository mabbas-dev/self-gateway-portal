<?php
declare(strict_types=1);
?>
<?php if (!empty($success)): ?>
    <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
        <span><?= e($success) ?></span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950" aria-label="Dismiss">×</button>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-center justify-between">
        <span><?= e($error) ?></span>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950" aria-label="Dismiss">×</button>
    </div>
<?php endif; ?>