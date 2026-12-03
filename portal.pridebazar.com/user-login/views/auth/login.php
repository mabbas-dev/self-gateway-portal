<?php
/**
 * User / Merchant Login View
 * Pristine White Minimalist Theme (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);
$pageTitle = 'Sign In';
require __DIR__ . '/../layout/header.php';
?>

<div class="min-h-screen flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8 bg-[#fafafa]">
    <!-- Top Minimalist Mark -->
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-slate-900 text-white font-semibold text-sm tracking-widest shadow-sm mb-4">
            M
        </div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
            Sign in to Merchant Portal
        </h1>
        <p class="mt-2 text-sm text-slate-600">
            Access your API credentials and account settings
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <!-- Main Minimalist Card -->
        <div class="bg-white py-8 px-6 shadow-sm border border-slate-200 rounded-xl sm:px-10">

            <!-- Security Rate-Limiting Status (Only shown if attempts consumed or locked out) -->
            <?php if ($lockoutStatus['is_locked'] || $remainingAttempts < 5): ?>
                <div class="mb-6 pb-5 border-b border-slate-100">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-2 w-2">
                                <span class="relative inline-flex rounded-full h-2 w-2 <?= $lockoutStatus['is_locked'] ? 'bg-rose-500' : 'bg-amber-500' ?>"></span>
                            </span>
                            <span class="text-xs font-medium text-slate-600">Security Notice</span>
                        </div>
                        <span class="text-[11px] font-mono font-medium <?= $lockoutStatus['is_locked'] ? 'text-rose-600 bg-rose-50 border-rose-200' : 'text-amber-700 bg-amber-50 border-amber-200' ?> px-2 py-0.5 rounded border">
                            <?= $lockoutStatus['is_locked'] ? 'LOCKED OUT' : ($remainingAttempts . ' of 5 Attempts Remaining') ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Account Suspended Modal Popup -->
            <?php if (!empty($accountSuspended)): ?>
                <div id="accountSuspendedModal" 
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-opacity"
                     role="dialog" 
                     aria-modal="true" 
                     aria-labelledby="modal-title">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-sm w-full p-6 text-center space-y-4">
                        <!-- Clean Vector Shield/Alert Icon (Zero Emojis, Zero Neon) -->
                        <div class="w-12 h-12 rounded-full bg-rose-50 border border-rose-200 text-rose-600 mx-auto flex items-center justify-center">
                            <svg class="w-6 h-6 stroke-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
                            </svg>
                        </div>

                        <div>
                            <h3 id="modal-title" class="text-base font-semibold text-slate-900 tracking-tight">Account Suspended</h3>
                            <p class="mt-2 text-xs text-slate-600 leading-relaxed">
                                Your account is suspended. Please contact your provider to unblock it.
                            </p>
                        </div>

                        <div class="pt-2">
                            <button type="button" 
                                    onclick="document.getElementById('accountSuspendedModal').remove()" 
                                    class="w-full py-2.5 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm focus:outline-none">
                                Acknowledge
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Inline Suspension Alert Banner -->
                <div class="mb-6 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
                        </svg>
                        <div class="text-xs leading-relaxed">
                            <p class="font-semibold text-rose-800">Account Access Suspended</p>
                            <p class="mt-1 text-rose-700">
                                Your account is suspended. Please contact your provider to unblock it.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Lockout Alert -->
            <?php if ($lockoutStatus['is_locked']): ?>
                <div class="mb-6 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
                        </svg>
                        <div class="text-xs leading-relaxed">
                            <p class="font-semibold text-rose-800">IP Address Temporarily Restricted</p>
                            <p class="mt-1 text-rose-700">
                                5 failed login attempts were recorded from this IP. To prevent unauthorized access, sign-in is locked for approximately <span id="countdown" class="font-mono font-semibold"><?= (int)$lockoutStatus['minutes_left'] ?></span> more minute(s).
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Notification -->
            <?php if (!empty($error) && !$lockoutStatus['is_locked']): ?>
                <div class="mb-6 p-3.5 rounded-lg bg-slate-50 border border-slate-300 text-slate-800 text-xs flex items-start gap-3">
                    <svg class="w-4 h-4 text-slate-700 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <div class="leading-relaxed">
                        <?= e($error) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Success Notification -->
            <?php if (!empty($success)): ?>
                <div class="mb-6 p-3.5 rounded-lg bg-slate-50 border border-emerald-300 text-emerald-900 text-xs flex items-start gap-3">
                    <svg class="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    <div class="leading-relaxed">
                        <?= e($success) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form action="<?= portal_url('/login') ?>" method="POST" class="space-y-5" autocomplete="off">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= user_csrf_token() ?>">

                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5">
                        Email Address
                    </label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                        </div>
                        <input id="email" 
                               name="email" 
                               type="email" 
                               required 
                               value="<?= e($savedEmail) ?>" 
                               <?= $lockoutStatus['is_locked'] ? 'disabled' : '' ?>
                               placeholder="merchant@example.com"
                               class="block w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400 transition-colors">
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-medium text-slate-700 uppercase tracking-wider">
                            Password
                        </label>
                    </div>
                    <div class="relative rounded-md shadow-sm">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                        <input id="password" 
                               name="password" 
                               type="password" 
                               required 
                               <?= $lockoutStatus['is_locked'] ? 'disabled' : '' ?>
                               placeholder="••••••••••••"
                               class="block w-full rounded-lg border border-slate-300 bg-white pl-9 pr-10 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400 transition-colors">
                        <button type="button" 
                                id="togglePasswordBtn"
                                onclick="togglePasswordVisibility('password', 'passwordToggleIcon')" 
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <svg id="passwordToggleIcon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="remember_me" value="1" id="remember_me"
                           <?= $lockoutStatus['is_locked'] ? 'disabled' : '' ?>
                           class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                    <label for="remember_me" class="text-xs text-slate-600 select-none">Remember me for 30 days</label>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" 
                            <?= $lockoutStatus['is_locked'] ? 'disabled' : '' ?>
                            class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 disabled:bg-slate-300 disabled:cursor-not-allowed transition-all">
                        <span>Sign In</span>
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </div>
            </form>
        </div>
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
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
