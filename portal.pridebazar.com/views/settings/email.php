<?php
declare(strict_types=1);

/** @var array<string, mixed>|null $gatewaySettings */
$pageTitle = 'SMTP — Customer emails';
require __DIR__ . '/../layout/header.php';

$enabled = (int)($gatewaySettings['smtp_enabled'] ?? 0) === 1;
$enc = (string)($gatewaySettings['smtp_encryption'] ?? 'tls');
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center gap-3 sticky top-0 z-30">
            <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>
            <h1 class="text-sm sm:text-base font-semibold text-slate-900">SMTP &amp; payment emails</h1>
        </header>
        <main class="app-main app-main--form space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">When emails are sent</h2>
                    <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                        Only when PayFast sends a <strong>successful</strong> payment callback (IPN). Failed payments are not emailed.
                        The <strong>customer (payee)</strong> gets the receipt with dispute WhatsApp button; the <strong>merchant</strong> gets the same order details without that button.
                    </p>
                </div>
            </div>

            <form method="post" action="/admin/settings/email" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden space-y-0">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <div class="p-4 sm:p-6 border-b border-slate-100 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">SMTP configuration</h2>
                        <p class="mt-1 text-xs text-slate-500">Save details first, then enable sending. Password is encrypted at rest (same as PayFast secured key).</p>
                    </div>
                    <label class="inline-flex items-center gap-2 shrink-0 cursor-pointer">
                        <input type="hidden" name="smtp_enabled" value="0">
                        <input type="checkbox" name="smtp_enabled" value="1" <?= $enabled ? 'checked' : '' ?> class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <span class="text-xs font-semibold text-slate-800">Enable sending</span>
                    </label>
                </div>
                <div class="p-4 sm:p-6 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">SMTP host</label>
                        <input name="smtp_host" type="text" autocomplete="off"
                               value="<?= e((string)($gatewaySettings['smtp_host'] ?? '')) ?>"
                               placeholder="smtp.hostinger.com"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Port</label>
                        <input name="smtp_port" type="number" min="1" max="65535"
                               value="<?= e((string)($gatewaySettings['smtp_port'] ?? '587')) ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Encryption</label>
                        <select name="smtp_encryption" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS, usually port 587)</option>
                            <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (usually port 465)</option>
                            <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>None</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Username</label>
                        <input name="smtp_username" type="text" autocomplete="off"
                               value="<?= e((string)($gatewaySettings['smtp_username'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
                        <input name="smtp_password" type="password" autocomplete="new-password"
                               placeholder="<?= \App\GatewaySettingsManager::maskSmtpPassword() ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        <p class="mt-1 text-[11px] text-slate-500">Leave blank to keep the stored password.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">From email</label>
                        <input name="smtp_from_email" type="email"
                               value="<?= e((string)($gatewaySettings['smtp_from_email'] ?? '')) ?>"
                               placeholder="noreply@yourdomain.com"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">From name <span class="text-slate-400 font-normal">(optional)</span></label>
                        <input name="smtp_from_name" type="text"
                               value="<?= e((string)($gatewaySettings['smtp_from_name'] ?? '')) ?>"
                               placeholder="Pride Bazar"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Reply-To <span class="text-slate-400 font-normal">(optional)</span></label>
                        <input name="smtp_reply_to" type="email"
                               value="<?= e((string)($gatewaySettings['smtp_reply_to'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="px-4 sm:px-6 py-4 border-t border-slate-100 bg-slate-50 flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs font-semibold rounded-lg hover:bg-slate-800">Save SMTP settings</button>
                </div>
            </form>

            <form method="post" action="/admin/settings/email/test" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <div class="p-4 sm:p-6 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">Send test email</h2>
                    <p class="mt-1 text-xs text-slate-500">Pick which live template to preview, then send to your inbox. Save SMTP first if you changed host or password.</p>
                </div>
                <div class="p-4 sm:p-6 flex flex-col sm:flex-row gap-3 sm:items-end">
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Template</label>
                        <select name="test_template" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="customer">Customer (payee) — with dispute WhatsApp button</option>
                            <option value="merchant">Merchant — order notification, no dispute button</option>
                            <option value="both">Both templates</option>
                        </select>
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Test recipient</label>
                        <input name="test_email" type="email" required placeholder="you@example.com"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 border border-slate-300 bg-white text-slate-800 text-xs font-semibold rounded-lg hover:bg-slate-50 shrink-0">Send test</button>
                </div>
            </form>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>