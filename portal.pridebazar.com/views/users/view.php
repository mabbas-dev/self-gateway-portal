<?php
/**
 * View User / Merchant Profile & Credentials
 * Pristine White Minimalist Theme (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);

use App\PortalAccessFields;

$pageTitle = 'User Details - ' . ($targetUser['name'] ?? '');
require __DIR__ . '/../layout/header.php';
?>

<div class="min-h-screen flex bg-white">
    <!-- Left Navigation Sidebar -->
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <!-- Top App Bar -->
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Responsive Sidebar Toggle Button -->
                <button type="button" 
                        onclick="toggleSidebar()" 
                        class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition-colors"
                        title="Toggle Navigation"
                        aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <a href="/admin/users" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Users</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight">User Details</h1>
                <span class="text-slate-300">/</span>
                <span class="text-xs text-slate-600 font-normal"><?= e($targetUser['name'] ?? '') ?></span>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="/admin/users/edit?id=<?= (int)$targetUser['id'] ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </svg>
                    <span>Edit Profile</span>
                </a>
                <a href="/admin/users" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors">
                    <span>Back</span>
                </a>
            </div>
        </header>

        <!-- Main Details Content -->
        <main class="app-main app-main--form space-y-6">

            <!-- Profile Summary Card -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-slate-900 text-white flex items-center justify-center font-semibold text-base shrink-0">
                            <?= strtoupper(substr($targetUser['name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 class="text-lg font-semibold text-slate-900 tracking-tight"><?= e($targetUser['name']) ?></h2>
                                <?php if ($targetUser['status'] === 'approved'): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        APPROVED
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        SUSPENDED
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if (trim((string)($targetUser['brand_name'] ?? '')) !== ''): ?>
                                <p class="text-xs font-medium text-slate-700 mt-1">Brand: <?= e($targetUser['brand_name']) ?></p>
                            <?php endif; ?>
                            <p class="text-xs text-slate-500 mt-0.5"><?= e($targetUser['email']) ?> • Registered: <?= e(date('M d, Y', strtotime($targetUser['created_at'] ?? 'now'))) ?></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <form action="/admin/users/delete" method="POST"
                              data-confirm="Permanently delete this user account? This cannot be undone."
                              data-confirm-title="Delete user"
                              data-confirm-ok="Delete"
                              data-confirm-variant="danger">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$targetUser['id'] ?>">
                            <button type="submit" class="px-3 py-1.5 rounded-md border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium transition-colors">
                                Delete Account
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Credentials & API Keys Card -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">API Credentials</h3>
                
                <div class="space-y-3">
                    <!-- Public Key -->
                    <div>
                        <span class="block text-[11px] font-medium text-slate-500 uppercase tracking-wider mb-1">Public Key</span>
                        <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <code class="font-mono text-xs text-slate-900 break-all select-all"><?= e($targetUser['public_key']) ?></code>
                            <button type="button" 
                                    onclick="copyText('<?= e($targetUser['public_key']) ?>', this)" 
                                    class="text-xs text-slate-500 hover:text-slate-900 font-mono px-2 py-1 rounded hover:bg-slate-200/60 transition-colors shrink-0 ml-3">
                                Copy
                            </button>
                        </div>
                    </div>

                    <!-- Private Key -->
                    <div>
                        <span class="block text-[11px] font-medium text-slate-500 uppercase tracking-wider mb-1">Private Key (Secret)</span>
                        <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <code class="font-mono text-xs text-slate-900 break-all select-all"><?= e($targetUser['private_key']) ?></code>
                            <button type="button" 
                                    onclick="copyText('<?= e($targetUser['private_key']) ?>', this)" 
                                    class="text-xs text-slate-500 hover:text-slate-900 font-mono px-2 py-1 rounded hover:bg-slate-200/60 transition-colors shrink-0 ml-3">
                                Copy
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Merchant portal access</h3>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <?php
                    $access = [
                        ['API Keys', 'portal_access_api'],
                        ['Developer Area', 'portal_access_developer'],
                        ['Refunds', 'portal_access_refunds'],
                        ['Checkout visit data', 'portal_access_checkout_visitor'],
                    ];
                    foreach ($access as [$label, $key]): ?>
                    <?php $on = PortalAccessFields::isChecked($targetUser, $key); ?>
                    <li class="flex items-center justify-between px-3 py-2 rounded-lg border border-slate-100 bg-slate-50/50">
                        <span class="font-medium text-slate-800"><?= e($label) ?></span>
                        <span class="text-[10px] font-semibold uppercase <?= $on ? 'text-emerald-700' : 'text-slate-400' ?>"><?= $on ? 'Allowed' : 'Locked' ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Integration Endpoints -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Website & Integration Endpoints</h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 text-xs">
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Website URL Home Page</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            <?= !empty($targetUser['website_url']) ? '<a href="' . e($targetUser['website_url']) . '" target="_blank" class="hover:underline text-slate-900 break-all">' . e($targetUser['website_url']) . '</a>' : '<span class="text-slate-400">Not configured</span>' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Callback URL</dt>
                        <dd class="mt-1 font-mono text-slate-900 break-all">
                            <?= !empty($targetUser['callback_url']) ? e($targetUser['callback_url']) : '<span class="text-slate-400 font-sans">Not configured</span>' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Successful URL</dt>
                        <dd class="mt-1 font-mono text-slate-900 break-all">
                            <?= !empty($targetUser['success_url']) ? e($targetUser['success_url']) : '<span class="text-slate-400 font-sans">Not configured</span>' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Fail URL</dt>
                        <dd class="mt-1 font-mono text-slate-900 break-all">
                            <?= !empty($targetUser['fail_url']) ? e($targetUser['fail_url']) : '<span class="text-slate-400 font-sans">Not configured</span>' ?>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Funds Withdrawal Bank Details -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Funds Withdrawal Details</h3>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-5 text-xs">
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Bank Name</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            <?= !empty($targetUser['bank_name']) ? e($targetUser['bank_name']) : '<span class="text-slate-400">Not provided</span>' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Account Title</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            <?= !empty($targetUser['account_title']) ? e($targetUser['account_title']) : '<span class="text-slate-400">Not provided</span>' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 uppercase text-[10px] tracking-wider">Account No or IBAN</dt>
                        <dd class="mt-1 font-mono font-medium text-slate-900">
                            <?= !empty($targetUser['account_number']) ? e($targetUser['account_number']) : '<span class="text-slate-400 font-sans">Not provided</span>' ?>
                        </dd>
                    </div>
                </dl>
            </div>

        </main>
    </div>
</div>

<script>
    function copyText(text, btn) {
        navigator.clipboard.writeText(text).then(() => {
            const original = btn.innerText;
            btn.innerText = 'Copied!';
            btn.className = 'text-xs text-emerald-600 font-semibold font-mono px-2 py-1 rounded transition-colors shrink-0 ml-3';
            setTimeout(() => {
                btn.innerText = original;
                btn.className = 'text-xs text-slate-500 hover:text-slate-900 font-mono px-2 py-1 rounded hover:bg-slate-200/60 transition-colors shrink-0 ml-3';
            }, 1500);
        });
    }
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
