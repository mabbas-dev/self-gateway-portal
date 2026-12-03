<?php
/**
 * Edit Payment Type
 * Minimalist White Design (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);
$pageTitle = 'Edit Payment Type';
require __DIR__ . '/../../layout/header.php';

$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors';
$labelClass = 'block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5';
?>

<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../../layout/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button type="button"
                        onclick="toggleSidebar()"
                        class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition-colors"
                        title="Toggle Navigation"
                        aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <a href="/admin/settings/payment-types" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Payment Types</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight truncate">Edit Payment Type</h1>
                <span class="text-slate-300 hidden md:inline">/</span>
                <span class="text-xs text-slate-600 font-normal hidden md:inline truncate max-w-[8rem]"><?= e($paymentType['name']) ?></span>
            </div>
            <a href="/admin/settings/payment-types" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors shrink-0">
                <span>Back to List</span>
            </a>
        </header>

        <main class="app-main app-main--form space-y-6">
            <?php require __DIR__ . '/../../layout/flash-messages.php'; ?>

            <form action="/admin/settings/payment-types/edit" method="POST" autocomplete="off" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= (int)$paymentType['id'] ?>">

                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 tracking-tight">1. Payment Type Details</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">Update display name and fee percentage</p>
                        </div>
                        <span class="self-start sm:self-auto px-2.5 py-1 rounded-md bg-white border border-slate-200 text-[10px] font-mono text-slate-600">ID #<?= (int)$paymentType['id'] ?></span>
                    </div>

                    <div class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="name" class="<?= $labelClass ?>">
                                    Name <span class="text-rose-500">*</span>
                                </label>
                                <input id="name" name="name" type="text" required maxlength="100" value="<?= e($paymentType['name']) ?>" class="<?= $inputClass ?>">
                            </div>
                            <div>
                                <label for="fee_percent" class="<?= $labelClass ?>">
                                    Fee % <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input id="fee_percent" name="fee_percent" type="number" required min="0" max="100" step="0.01" value="<?= e(number_format((float)$paymentType['fee_percent'], 2, '.', '')) ?>" class="<?= $inputClass ?> pr-10">
                                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-500 text-xs font-medium">%</span>
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-500">Value between 0 and 100.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="/admin/settings/payment-types" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors">Cancel</a>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm">Update Payment Type</button>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../../layout/footer.php'; ?>