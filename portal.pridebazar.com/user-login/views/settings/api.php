<?php
declare(strict_types=1);
$pageTitle = 'API Keys';
require __DIR__ . '/../layout/header.php';
?>
<div class="min-h-screen flex bg-white">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100" aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900">API Keys</h1>
                <span class="text-xs text-slate-500 hidden sm:inline">Keys &amp; checkout URLs</span>
            </div>
        </header>
        <main class="app-main app-main--narrow space-y-6 pb-12">
            <?php require __DIR__ . '/../layout/flash-messages.php'; ?>

            <?php
            $apiSecretsUnlocked = $apiSecretsUnlocked ?? false;
            if (!$apiSecretsUnlocked): ?>
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 sm:p-5">
                <p class="text-xs text-amber-900 font-medium">To view or rotate your private key, confirm your account password.</p>
                <form action="<?= portal_url('/settings/api') ?>" method="POST" class="mt-3 flex flex-col sm:flex-row gap-2 sm:items-end">
                    <input type="hidden" name="csrf_token" value="<?= user_csrf_token() ?>">
                    <input type="hidden" name="action" value="unlock_api_secrets">
                    <div class="flex-1">
                    <label class="block text-[10px] uppercase text-amber-800 font-semibold tracking-wider">Account password</label>
                    <input type="password" name="account_password" required autocomplete="current-password" class="mt-1 w-full border border-amber-300 rounded-lg px-3 py-2 text-xs bg-white">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-amber-900 text-white text-xs font-semibold rounded-lg hover:bg-amber-950 shrink-0">Unlock secret key</button>
                </form>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">API keys</h2>
                        <p class="mt-1 text-xs text-slate-500">Public and private keys for your payment integration.</p>
                    </div>
                    <form action="<?= portal_url('/settings/api') ?>" method="POST"
                          data-confirm="Rotating both API keys will immediately revoke all current keys and disconnect active integrations."
                          data-confirm-title="Rotate all API keys?"
                          data-confirm-ok="Rotate keys"
                          data-confirm-variant="warning">
                        <input type="hidden" name="csrf_token" value="<?= user_csrf_token() ?>">
                        <input type="hidden" name="action" value="regenerate_all_keys">
                        <button type="submit" <?= $apiSecretsUnlocked ? '' : 'disabled' ?> class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-medium disabled:opacity-50 disabled:cursor-not-allowed">Rotate all keys</button>
                    </form>
                </div>
                <div class="p-4 sm:p-6 space-y-5">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-medium text-slate-700 uppercase tracking-wider">Public key</label>
                            <form action="<?= portal_url('/settings/api') ?>" method="POST" class="inline"
                                  data-confirm="Your current public key will stop working. Client-side integrations must be updated."
                                  data-confirm-title="Regenerate public key?"
                                  data-confirm-ok="Regenerate"
                                  data-confirm-variant="warning">
                                <input type="hidden" name="csrf_token" value="<?= user_csrf_token() ?>">
                                <input type="hidden" name="action" value="regenerate_public_key">
                                <button type="submit" class="text-xs text-slate-600 hover:text-slate-900 font-medium">Regenerate</button>
                            </form>
                        </div>
                        <div class="relative">
                            <input type="text" readonly id="display_public_key" value="<?= e($user['public_key'] ?? '') ?>" class="block w-full font-mono rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2.5 pr-20 text-xs select-all">
                            <button type="button" onclick="copyValue('display_public_key', this)" class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-medium text-slate-500 hover:text-slate-900">Copy</button>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-medium text-slate-700 uppercase tracking-wider">Private key (secret)</label>
                            <form action="<?= portal_url('/settings/api') ?>" method="POST" class="inline"
                                  data-confirm="Backend integrations using the current secret key will fail until you update them."
                                  data-confirm-title="Regenerate private key?"
                                  data-confirm-ok="Regenerate"
                                  data-confirm-variant="danger">
                                <input type="hidden" name="csrf_token" value="<?= user_csrf_token() ?>">
                                <input type="hidden" name="action" value="regenerate_private_key">
                                <button type="submit" <?= $apiSecretsUnlocked ? '' : 'disabled' ?> class="text-xs text-slate-600 hover:text-slate-900 font-medium disabled:opacity-50">Regenerate</button>
                            </form>
                        </div>
                        <div class="relative">
                            <input type="password" readonly id="display_private_key" value="<?= $apiSecretsUnlocked ? e($user['private_key'] ?? '') : '' ?>" placeholder="<?= $apiSecretsUnlocked ? '' : 'Unlock with your account password above' ?>" class="block w-full font-mono rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2.5 pr-28 text-xs select-all">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 gap-2 text-xs">
                                <button type="button" <?= $apiSecretsUnlocked ? '' : 'disabled' ?> onclick="toggleKeyVisibility('display_private_key', this)" class="text-slate-500 hover:text-slate-900 disabled:opacity-50">Show</button>
                                <button type="button" <?= $apiSecretsUnlocked ? '' : 'disabled' ?> onclick="copyValue('display_private_key', this)" class="text-slate-500 hover:text-slate-900 disabled:opacity-50">Copy</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">Checkout URLs</h2>
                    <p class="mt-1 text-xs text-slate-500">Home, success, and fail redirect URLs (read-only).</p>
                </div>
                <div class="px-4 sm:px-6 pt-4">
                    <p class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2.5">
                        If you need to change these URLs, kindly contact your provider.
                    </p>
                </div>
                <div class="p-4 sm:p-6 space-y-5">
                    <?php
                    $urlFields = [
                        'display_home_url'    => ['label' => 'Home page URL', 'value' => trim((string)($user['website_url'] ?? ''))],
                        'display_success_url' => ['label' => 'Success URL', 'value' => trim((string)($user['success_url'] ?? ''))],
                        'display_fail_url'    => ['label' => 'Fail URL', 'value' => trim((string)($user['fail_url'] ?? ''))],
                    ];
                    foreach ($urlFields as $inputId => $field):
                        $hasUrl = $field['value'] !== '';
                        $display = $hasUrl ? $field['value'] : 'Not configured';
                    ?>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 uppercase tracking-wider mb-1.5"><?= e($field['label']) ?></label>
                        <div class="relative">
                            <input type="text" readonly id="<?= e($inputId) ?>" value="<?= e($display) ?>" class="block w-full rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2.5 pr-20 text-xs <?= $hasUrl ? 'text-slate-900' : 'text-slate-400 italic' ?>" tabindex="-1" />
                            <?php if ($hasUrl): ?>
                            <button type="button" onclick="copyValue('<?= e($inputId) ?>', this)" class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-500 hover:text-slate-900">Copy</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Integration docs</h2>
                        <p class="mt-1 text-xs text-slate-500">Full Pride Bazar API reference, VS Code–style samples, confirmation flow diagram, webhooks, and testing.</p>
                    </div>
                    <a href="<?= portal_url('/developer') ?>" class="inline-flex items-center justify-center px-4 py-2 bg-slate-900 text-white text-xs font-semibold rounded-lg hover:bg-slate-800">Open Developer Area</a>
                </div>
            </div>
        </main>
    </div>
</div>
<script>
function copyValue(elementId, btn) {
    const input = document.getElementById(elementId);
    if (!input || input.value === 'Not configured') return;
    const text = input.value;
    const originalText = btn.textContent;
    const done = () => { btn.textContent = 'Copied!'; setTimeout(() => { btn.textContent = originalText; }, 2000); };
    if (navigator.clipboard?.writeText) navigator.clipboard.writeText(text).then(done).catch(done);
    else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
}
function toggleKeyVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? 'Show' : 'Hide';
}
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>