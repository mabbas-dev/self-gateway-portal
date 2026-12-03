<?php
/**
 * User / Merchant Portal 404 View
 */
declare(strict_types=1);
$pageTitle = 'Page Not Found';
require __DIR__ . '/header.php';
?>

<div class="min-h-screen flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8 bg-[#fafafa]">
    <div class="w-full max-w-md text-center bg-white p-8 rounded-xl border border-slate-200 shadow-sm">
        <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 mx-auto flex items-center justify-center font-mono text-sm font-semibold">
            404
        </div>
        <h1 class="mt-4 text-base font-semibold text-slate-900 tracking-tight">Endpoint Not Found</h1>
        <p class="mt-2 text-xs text-slate-500 leading-relaxed">
            The requested merchant resource or endpoint does not exist.
        </p>
        <div class="mt-6">
            <a href="<?= portal_url('/login') ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 transition-colors">
                <span>Return to Portal</span>
            </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
