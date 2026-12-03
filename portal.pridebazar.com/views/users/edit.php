<?php
/**
 * Edit User / Merchant Form
 * Pristine White Minimalist Theme (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);
$pageTitle = 'Edit User - ' . ($targetUser['name'] ?? '');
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
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight">Edit User</h1>
                <span class="text-slate-300">/</span>
                <span class="text-xs text-slate-600 font-normal"><?= e($targetUser['name'] ?? '') ?></span>
            </div>

            <div class="flex items-center gap-3">
                <a href="/admin/users" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors">
                    <span>Back to Users</span>
                </a>
            </div>
        </header>

        <!-- Main Form Content -->
        <main class="app-main app-main--form space-y-6">

            <?php if (!empty($success)): ?>
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
                    <span><?= e($success) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950" aria-label="Dismiss">×</button>
                </div>
            <?php endif; ?>

            <!-- Error Notification -->
            <?php if (!empty($error)): ?>
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span><?= e($error) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            <?php endif; ?>

            <form action="/admin/users/edit" method="POST" autocomplete="off" class="space-y-6">
                <!-- CSRF Token and ID -->
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= (int)$targetUser['id'] ?>">

                <!-- Section 1: Basic Information -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-sm font-semibold text-slate-900 tracking-tight">1. Basic Information</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Contact details and merchant identity</p>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5">
                        <!-- NAME -->
                        <div>
                            <label for="name" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                Full Name <span class="text-rose-500">*</span>
                            </label>
                            <input id="name" 
                                   name="name" 
                                   type="text" 
                                   required 
                                   value="<?= e($targetUser['name'] ?? '') ?>" 
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                        </div>

                        <!-- EMAIL -->
                        <div>
                            <label for="email" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                Email Address <span class="text-rose-500">*</span>
                            </label>
                            <input id="email" 
                                   name="email" 
                                   type="email" 
                                   required 
                                   value="<?= e($targetUser['email'] ?? '') ?>" 
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                        </div>

                        <!-- WHATSAPP -->
                        <div>
                            <label for="whatsapp" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                WhatsApp Number
                            </label>
                            <input id="whatsapp" 
                                   name="whatsapp" 
                                   type="text" 
                                   value="<?= e($targetUser['whatsapp'] ?? '') ?>" 
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                        </div>

                        <!-- BRAND NAME -->
                        <div class="md:col-span-3">
                            <label for="brand_name" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                User brand name
                            </label>
                            <input id="brand_name"
                                   name="brand_name"
                                   type="text"
                                   maxlength="150"
                                   value="<?= e($targetUser['brand_name'] ?? '') ?>"
                                   placeholder="Shown on checkout &amp; payment return (e.g. Pride Bazar)"
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            <p class="mt-1.5 text-[11px] text-slate-500">Customer-facing brand on PayFast and <code class="font-mono">/payment/return</code>. Leave blank to use full name.</p>
                        </div>
                    </div>
                </div>

                <!-- Section 2: API Keys & Credentials (Stripe-Style) -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900 tracking-tight">2. API Credentials & Password</h2>
                                <p class="text-[11px] text-slate-500 mt-0.5">Manage live keys or update merchant password</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 space-y-4">
                        <!-- PUBLIC KEY -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="public_key" class="block text-xs font-medium text-slate-700 uppercase tracking-wider">
                                    Public Key (pk_live_...) <span class="text-rose-500">*</span>
                                </label>
                                <button type="button" 
                                        onclick="regeneratePublicKey()" 
                                        class="text-xs text-slate-600 hover:text-slate-900 font-medium inline-flex items-center gap-1 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                    <span>Regenerate Key</span>
                                </button>
                            </div>
                            <div class="relative rounded-md shadow-sm">
                                <input id="public_key" 
                                       name="public_key" 
                                       type="text" 
                                       required 
                                       value="<?= e($targetUser['public_key'] ?? '') ?>" 
                                       class="block w-full font-mono rounded-lg border border-slate-300 bg-white px-3 py-2 pr-16 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                                <button type="button" 
                                        onclick="copyFieldValue('public_key', this)" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700 text-xs font-mono">
                                    Copy
                                </button>
                            </div>
                        </div>

                        <!-- PRIVATE KEY -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="private_key" class="block text-xs font-medium text-slate-700 uppercase tracking-wider">
                                    Private Key (sk_live_...) <span class="text-rose-500">*</span>
                                </label>
                                <button type="button" 
                                        onclick="regeneratePrivateKey()" 
                                        class="text-xs text-slate-600 hover:text-slate-900 font-medium inline-flex items-center gap-1 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                    <span>Regenerate Key</span>
                                </button>
                            </div>
                            <div class="relative rounded-md shadow-sm">
                                <input id="private_key" 
                                       name="private_key" 
                                       type="text" 
                                       required 
                                       value="<?= e($targetUser['private_key'] ?? '') ?>" 
                                       class="block w-full font-mono rounded-lg border border-slate-300 bg-white px-3 py-2 pr-16 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                                <button type="button" 
                                        onclick="copyFieldValue('private_key', this)" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700 text-xs font-mono">
                                    Copy
                                </button>
                            </div>
                        </div>

                        <!-- PASSWORD (Optional on edit) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-medium text-slate-700 uppercase tracking-wider">
                                    New Password <span class="text-slate-400 font-normal lowercase">(leave blank to keep current)</span>
                                </label>
                                <button type="button" 
                                        onclick="regeneratePassword()" 
                                        class="text-xs text-slate-600 hover:text-slate-900 font-medium inline-flex items-center gap-1 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                    <span>Generate Password</span>
                                </button>
                            </div>
                            <div class="relative rounded-md shadow-sm">
                                <input id="password" 
                                       name="password" 
                                       type="text" 
                                       placeholder="••••••••••••"
                                       class="block w-full font-mono rounded-lg border border-slate-300 bg-white px-3 py-2 pr-16 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                                <button type="button" 
                                        onclick="copyFieldValue('password', this)" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700 text-xs font-mono">
                                    Copy
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Integration URLs & Account Status -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-sm font-semibold text-slate-900 tracking-tight">3. Integration URLs & Account Status</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Webhooks, redirect endpoints, and account authorization</p>
                    </div>

                    <div class="p-5 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                            <!-- WEBSITE URL HOME PAGE -->
                            <div>
                                <label for="website_url" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                    Website URL Home Page
                                </label>
                                <input id="website_url" 
                                       name="website_url" 
                                       type="url" 
                                       value="<?= e($targetUser['website_url'] ?? '') ?>" 
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            </div>

                            <!-- CALLBACK URL -->
                            <div>
                                <label for="callback_url" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                    Callback URL
                                </label>
                                <input id="callback_url" 
                                       name="callback_url" 
                                       type="url" 
                                       value="<?= e($targetUser['callback_url'] ?? '') ?>" 
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            </div>

                            <!-- SUCCESSFUL URL -->
                            <div>
                                <label for="success_url" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                    Successful URL
                                </label>
                                <input id="success_url" 
                                       name="success_url" 
                                       type="url" 
                                       value="<?= e($targetUser['success_url'] ?? '') ?>" 
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            </div>

                            <!-- FAIL URL -->
                            <div>
                                <label for="fail_url" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                    Fail URL
                                </label>
                                <input id="fail_url" 
                                       name="fail_url" 
                                       type="url" 
                                       value="<?= e($targetUser['fail_url'] ?? '') ?>" 
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            </div>
                        </div>

                        <!-- ACCOUNT STATUS (APPROVED / SUSPENDED) -->
                        <div class="pt-2">
                            <label class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-2">
                                Account Status
                            </label>
                            <div class="flex items-center gap-6 text-xs">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="radio" 
                                           name="status" 
                                           value="approved" 
                                           <?= ($targetUser['status'] === 'approved') ? 'checked' : '' ?> 
                                           class="text-slate-900 focus:ring-slate-900">
                                    <span class="inline-flex items-center gap-1 font-medium text-slate-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        APPROVED
                                    </span>
                                </label>
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="radio" 
                                           name="status" 
                                           value="suspended" 
                                           <?= ($targetUser['status'] === 'suspended') ? 'checked' : '' ?> 
                                           class="text-slate-900 focus:ring-slate-900">
                                    <span class="inline-flex items-center gap-1 font-medium text-slate-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        SUSPENDED
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <?php $row = $targetUser; require __DIR__ . '/partials/portal-access-fields.php'; ?>

                <!-- Section 4: Funds Withdrawal (Bank Details) -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-sm font-semibold text-slate-900 tracking-tight">4. Funds Withdrawal Details</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Bank information for settlement and fund payout</p>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5">
                        <!-- BANK NAME -->
                        <div>
                            <label for="bank_name" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                Bank Name
                            </label>
                            <input id="bank_name" 
                                   name="bank_name" 
                                   type="text" 
                                   value="<?= e($targetUser['bank_name'] ?? '') ?>" 
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                        </div>

                        <!-- TITLE (Account Title) -->
                        <div>
                            <label for="account_title" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                Account Title
                            </label>
                            <input id="account_title" 
                                   name="account_title" 
                                   type="text" 
                                   value="<?= e($targetUser['account_title'] ?? '') ?>" 
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                        </div>

                        <!-- ACCOUNT NO OR IBAN -->
                        <div>
                            <label for="account_number" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                Account No or IBAN
                            </label>
                            <input id="account_number" 
                                   name="account_number" 
                                   type="text" 
                                   value="<?= e($targetUser['account_number'] ?? '') ?>" 
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                        </div>
                    </div>
                </div>

                <!-- Form Submit Action Bar -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="/admin/users" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm">
                        Save Changes
                    </button>
                </div>
            </form>

        </main>
    </div>
</div>

<script>
    function generateHex(len) {
        const arr = new Uint8Array(len);
        window.crypto.getRandomValues(arr);
        return Array.from(arr, byte => byte.toString(16).padStart(2, '0')).join('');
    }

    function regeneratePublicKey() {
        document.getElementById('public_key').value = 'pk_live_' + generateHex(16);
    }

    function regeneratePrivateKey() {
        document.getElementById('private_key').value = 'sk_live_' + generateHex(24);
    }

    function regeneratePassword() {
        const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        const lowercase = 'abcdefghijklmnopqrstuvwxyz';
        const numbers   = '0123456789';
        const symbols   = '!@#$%^&*()-_=+';
        const all = uppercase + lowercase + numbers + symbols;

        let pass = '';
        pass += uppercase[Math.floor(Math.random() * uppercase.length)];
        pass += lowercase[Math.floor(Math.random() * lowercase.length)];
        pass += numbers[Math.floor(Math.random() * numbers.length)];
        pass += symbols[Math.floor(Math.random() * symbols.length)];

        for (let i = 4; i < 16; i++) {
            pass += all[Math.floor(Math.random() * all.length)];
        }
        document.getElementById('password').value = pass.split('').sort(() => 0.5 - Math.random()).join('');
    }

    function copyFieldValue(fieldId, btn) {
        const input = document.getElementById(fieldId);
        if (!input || !input.value) return;

        navigator.clipboard.writeText(input.value).then(() => {
            const original = btn.innerText;
            btn.innerText = 'Copied!';
            btn.className = 'absolute inset-y-0 right-0 flex items-center pr-3 text-emerald-600 font-semibold text-xs font-mono';
            setTimeout(() => {
                btn.innerText = original;
                btn.className = 'absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700 text-xs font-mono';
            }, 1500);
        });
    }
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
