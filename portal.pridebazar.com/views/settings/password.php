<?php
/**
 * Admin Settings & Update Password View
 * Minimalist White Scandinavian Design (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);
$pageTitle = 'Settings - Update Password';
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

                <a href="/admin/dashboard" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Dashboard</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight">Settings</h1>
                <span class="text-slate-300">/</span>
                <span class="text-xs text-slate-600 font-normal">Update Password</span>
            </div>

            <div class="flex items-center gap-4">
                <a href="/admin/dashboard" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors">
                    <span class="hidden sm:inline">Back to Dashboard</span>
                    <span class="sm:hidden">Dashboard</span>
                </a>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="app-main app-main--narrow space-y-6">

            <!-- Success Notification -->
            <?php if (!empty($success)): ?>
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span><?= e($success) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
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

            <!-- Settings Card -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <!-- Card Header -->
                <div class="p-6 border-b border-slate-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900 tracking-tight">Security & Password</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Update the administrative password for account: <strong class="text-slate-800 font-medium"><?= e($user['username'] ?? 'admin') ?></strong>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-xs font-mono border border-slate-200">
                            Role: <?= e(ucfirst($user['role'] ?? 'superadmin')) ?>
                        </span>
                    </div>
                </div>

                <!-- Form Body -->
                <form action="/admin/settings" method="POST" class="p-6 space-y-6" autocomplete="off">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <!-- Current Password -->
                    <div>
                        <label for="current_password" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                            Current Password
                        </label>
                        <div class="relative rounded-md shadow-sm w-full">
                            <input id="current_password" 
                                   name="current_password" 
                                   type="password" 
                                   required 
                                   placeholder="Enter your current password"
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            <button type="button" 
                                    onclick="togglePasswordVisibility('current_password', 'currentToggleIcon')" 
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none">
                                <svg id="currentToggleIcon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-6"></div>

                    <!-- New Password -->
                    <div class="space-y-4 w-full">
                        <div>
                            <label for="new_password" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                New Password
                            </label>
                            <div class="relative rounded-md shadow-sm">
                                <input id="new_password" 
                                       name="new_password" 
                                       type="password" 
                                       required 
                                       oninput="validatePasswordStrength(this.value)"
                                       placeholder="Enter at least 8 characters"
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                                <button type="button" 
                                        onclick="togglePasswordVisibility('new_password', 'newToggleIcon')" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none">
                                    <svg id="newToggleIcon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label for="confirm_password" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                                Confirm New Password
                            </label>
                            <div class="relative rounded-md shadow-sm">
                                <input id="confirm_password" 
                                       name="confirm_password" 
                                       type="password" 
                                       required 
                                       placeholder="Re-type new password"
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                                <button type="button" 
                                        onclick="togglePasswordVisibility('confirm_password', 'confirmToggleIcon')" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none">
                                    <svg id="confirmToggleIcon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Password Criteria Checklist -->
                        <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-xs space-y-2">
                            <span class="font-medium text-slate-700 uppercase tracking-wider text-[11px] block">Password Requirements:</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-600">
                                <div id="req-len" class="flex items-center gap-1.5 transition-colors">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>8+ characters</span>
                                </div>
                                <div id="req-upper" class="flex items-center gap-1.5 transition-colors">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>1 uppercase letter</span>
                                </div>
                                <div id="req-lower" class="flex items-center gap-1.5 transition-colors">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>1 lowercase letter</span>
                                </div>
                                <div id="req-num" class="flex items-center gap-1.5 transition-colors">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>1 number</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action Bar -->
                    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span class="text-xs text-slate-500">
                            Updating password will require re-authentication on other devices.
                        </span>
                        <div class="flex items-center justify-end gap-3 w-full sm:w-auto">
                            <a href="/admin/dashboard" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors">
                                Cancel
                            </a>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm whitespace-nowrap">
                                Save New Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Account Details Card -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-4">Account Information</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-600">Username</dt>
                        <dd class="mt-1 font-mono font-medium text-slate-900"><?= e($user['username'] ?? 'admin') ?></dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Email Address</dt>
                        <dd class="mt-1 font-mono font-medium text-slate-900"><?= e($user['email'] ?? 'admin@gateway.local') ?></dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Last Sign-In IP</dt>
                        <dd class="mt-1 font-mono font-medium text-slate-900"><?= e($user['last_login_ip'] ?? 'None recorded') ?></dd>
                    </div>
                </dl>
            </div>

        </main>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.775M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />';
        } else {
            input.type = 'password';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />';
        }
    }

    function validatePasswordStrength(val) {
        const setReq = (id, valid) => {
            const el = document.getElementById(id);
            if (!el) return;
            const dot = el.querySelector('span:first-child');
            if (valid) {
                el.className = 'flex items-center gap-1.5 text-emerald-600 font-medium transition-colors';
                dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500';
            } else {
                el.className = 'flex items-center gap-1.5 text-slate-500 transition-colors';
                dot.className = 'w-1.5 h-1.5 rounded-full bg-slate-300';
            }
        };

        setReq('req-len', val.length >= 8);
        setReq('req-upper', /[A-Z]/.test(val));
        setReq('req-lower', /[a-z]/.test(val));
        setReq('req-num', /[0-9]/.test(val));
    }
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
