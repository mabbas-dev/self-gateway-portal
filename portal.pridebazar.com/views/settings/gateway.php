<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/gateway.php';

/** @var array<string, mixed>|null $gatewaySettings */
$pageTitle = 'Gateway — PayFast';
require __DIR__ . '/../layout/header.php';

$ipnUrl = gateway_payfast_ipn_url();
$returnUrl = gateway_payment_return_url();
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center gap-3 sticky top-0 z-30">
            <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>
            <h1 class="text-sm sm:text-base font-semibold text-slate-900">PayFast gateway</h1>
        </header>
        <main class="app-main app-main--form space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">Register these URLs at PayFast</h2>
                    <p class="mt-1 text-xs text-slate-500">CHECKOUT_URL (IPN), SUCCESS_URL, and FAILURE_URL.</p>
                </div>
                <div class="p-4 sm:p-6 space-y-4 text-xs">
                    <div>
                        <label class="block text-[10px] uppercase text-slate-500 font-semibold mb-1">CHECKOUT_URL (IPN)</label>
                        <input type="text" readonly class="w-full font-mono border border-slate-200 rounded-lg px-3 py-2 bg-slate-50" value="<?= e($ipnUrl) ?>" onclick="this.select()">
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase text-slate-500 font-semibold mb-1">SUCCESS_URL / FAILURE_URL</label>
                        <input type="text" readonly class="w-full font-mono border border-slate-200 rounded-lg px-3 py-2 bg-slate-50" value="<?= e($returnUrl) ?>" onclick="this.select()">
                    </div>
                </div>
            </div>

            <form method="post" action="/admin/settings/gateway" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <div class="p-4 sm:p-6 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">PayFast credentials</h2>
                    <p class="mt-1 text-xs text-slate-500">Live production base URL: <code class="font-mono text-[11px]">https://ipg1.apps.net.pk</code>. Secured key encrypted at rest.</p>
                </div>
                <div class="p-4 sm:p-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Merchant ID</label>
                        <input name="payfast_merchant_id" type="number" min="1" required
                               value="<?= e((string)($gatewaySettings['payfast_merchant_id'] ?? '')) ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                               placeholder="PayFast merchant ID">
                        <p class="mt-1 text-[11px] text-slate-500">PayFast ne jo ID email ki — integration ke liye (login password nahi).</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Brand name on PayFast page <span class="text-slate-400 font-normal">(optional)</span></label>
                        <input name="merchant_name" type="text"
                               value="<?= e((string)($gatewaySettings['merchant_name'] ?? 'Pride Bazar')) ?>"
                               placeholder="Pride Bazar"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-[11px] text-slate-500">Sirf customer ko checkout screen par dikhne wala naam (<code class="font-mono">MERCHANT_NAME</code>). Credential nahi — aap ki business name, maslan <strong>Pride Bazar</strong>.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Secured key</label>
                        <input name="payfast_secured_key" type="password" autocomplete="new-password"
                               placeholder="<?= \App\GatewaySettingsManager::maskSecuredKey() ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        <p class="mt-1 text-[11px] text-slate-500">Leave blank to keep the stored key.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">API base URL</label>
                        <input name="payfast_base_url" type="url" required
                               value="<?= e((string)($gatewaySettings['payfast_base_url'] ?? 'https://ipg1.apps.net.pk')) ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Currency</label>
                        <input name="payfast_currency" type="text" maxlength="10"
                               value="<?= e((string)($gatewaySettings['payfast_currency'] ?? 'PKR')) ?>"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="px-4 sm:px-6 py-4 border-t border-slate-100 bg-slate-50 flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-xs font-semibold rounded-lg hover:bg-slate-800">Save settings</button>
                </div>
            </form>
        </main>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>