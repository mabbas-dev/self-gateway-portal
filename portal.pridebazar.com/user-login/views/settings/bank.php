<?php
declare(strict_types=1);
$pageTitle = 'Settlement Bank';
require __DIR__ . '/../layout/header.php';

$bankName = trim((string)($user['bank_name'] ?? ''));
$accountTitle = trim((string)($user['account_title'] ?? ''));
$accountNumber = trim((string)($user['account_number'] ?? ''));
$hasAny = $bankName !== '' || $accountTitle !== '' || $accountNumber !== '';
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900">Settlement Bank</h1>
                <span class="text-xs text-slate-500 hidden sm:inline">Payout account on file</span>
            </div>
        </header>
        <main class="app-main app-main--narrow space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 leading-relaxed">
                These details are used when we transfer your settlement payouts. If you need to change them, kindly contact your provider.
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">Bank details</h2>
                    <p class="mt-1 text-xs text-slate-500">Read-only — updates are made by your provider after verification.</p>
                </div>
                <?php if (!$hasAny): ?>
                <div class="p-4 sm:p-6">
                    <p class="text-sm text-slate-600">No settlement bank details are on file yet.</p>
                    <p class="mt-2 text-xs text-slate-500">Contact your provider to add or verify your payout account.</p>
                </div>
                <?php else: ?>
                <dl class="divide-y divide-slate-100">
                    <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-8">
                        <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider sm:w-36 shrink-0">Bank</dt>
                        <dd class="text-sm text-slate-900 font-medium"><?= $bankName !== '' ? e($bankName) : '<span class="text-slate-400 font-normal italic">Not set</span>' ?></dd>
                    </div>
                    <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-8">
                        <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider sm:w-36 shrink-0">Account title</dt>
                        <dd class="text-sm text-slate-900"><?= $accountTitle !== '' ? e($accountTitle) : '<span class="text-slate-400 italic">Not set</span>' ?></dd>
                    </div>
                    <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-8">
                        <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider sm:w-36 shrink-0">Account / IBAN</dt>
                        <dd class="text-sm text-slate-900 font-mono tracking-tight break-all"><?= $accountNumber !== '' ? e($accountNumber) : '<span class="text-slate-400 font-sans italic">Not set</span>' ?></dd>
                    </div>
                </dl>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>