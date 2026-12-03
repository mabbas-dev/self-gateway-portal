<?php
/**
 * Payment Types — List View
 * Minimalist White Design (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);
$pageTitle = 'Payment Types';
require __DIR__ . '/../../layout/header.php';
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
                <a href="/admin/dashboard" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Dashboard</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <a href="/admin/settings" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Settings</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight truncate">Payment Types</h1>
                <span class="text-slate-300 hidden md:inline">/</span>
                <span class="text-xs text-slate-600 font-normal hidden md:inline">Fee Configuration</span>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="/admin/settings/payment-types/create" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add Payment Type</span>
                </a>
            </div>
        </header>

        <main class="app-main app-main--list space-y-6">
            <?php require __DIR__ . '/../../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <form action="/admin/settings/payment-types" method="GET" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="relative w-full sm:w-80">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </div>
                        <input type="text"
                               name="search"
                               value="<?= e($search ?? '') ?>"
                               placeholder="Search by name..."
                               class="block w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                    </div>
                    <div class="flex gap-2 w-full sm:w-auto items-center">
                        <button type="submit" class="flex-1 sm:flex-none px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 transition-colors">Search</button>
                        <?php if (!empty($search)): ?>
                            <a href="/admin/settings/payment-types" class="px-3 py-2 rounded-lg text-slate-500 hover:text-slate-800 text-xs transition-colors">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 tracking-tight">All Payment Types</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Methods available for gateway transactions and their processing fees</p>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-md bg-white border border-slate-200 text-[10px] font-mono text-slate-600">
                        <?= count($paymentTypes) ?> total
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <th scope="col" class="py-3 px-4 sm:px-6">Name</th>
                                <th scope="col" class="py-3 px-4">Fee %</th>
                                <th scope="col" class="py-3 px-4 hidden sm:table-cell">Last Updated</th>
                                <th scope="col" class="py-3 px-4 sm:px-6 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($paymentTypes)): ?>
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-500">
                                        <div class="max-w-xs mx-auto space-y-3">
                                            <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                                </svg>
                                            </div>
                                            <p class="font-medium text-slate-800 text-xs">No payment types yet</p>
                                            <p class="text-[11px] text-slate-500">Define payment methods and their processing fees.</p>
                                            <a href="/admin/settings/payment-types/create" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 transition-colors">Add First Payment Type</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($paymentTypes as $pt): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-3.5 px-4 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center font-medium text-xs shrink-0">
                                                    <?= strtoupper(substr($pt['name'] ?? 'P', 0, 1)) ?>
                                                </div>
                                                <span class="font-semibold text-slate-900"><?= e($pt['name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-800 font-mono text-[11px]">
                                                <?= e(number_format((float)$pt['fee_percent'], 2)) ?>%
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-500 hidden sm:table-cell whitespace-nowrap">
                                            <?= e(date('M j, Y g:i A', strtotime($pt['updated_at'] ?? $pt['created_at']))) ?>
                                        </td>
                                        <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a href="/admin/settings/payment-types/edit?id=<?= (int)$pt['id'] ?>"
                                                   title="Edit"
                                                   class="p-1.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </a>
                                                <form action="/admin/settings/payment-types/delete" method="POST" class="inline"
                                                      data-confirm="<?= e('Remove payment type "' . $pt['name'] . '" from the gateway?') ?>"
                                                      data-confirm-title="Delete payment type"
                                                      data-confirm-ok="Delete"
                                                      data-confirm-variant="danger">
                                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="id" value="<?= (int)$pt['id'] ?>">
                                                    <button type="submit" title="Delete" class="p-1.5 rounded text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition-colors">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../../layout/footer.php'; ?>