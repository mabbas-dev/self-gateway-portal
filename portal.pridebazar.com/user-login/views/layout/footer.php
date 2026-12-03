<?php
/**
 * User / Merchant Portal Layout Footer
 * Minimalist White Scandinavian Design (Zero Emojis, Zero Neon)
 */
declare(strict_types=1);

$isLoggedIn = !empty($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
?>

<?php if ($isLoggedIn): ?>
<!-- Live Account Suspended Modal (Triggers in real-time if admin suspends merchant) -->
<div id="liveSuspendedModal" 
     class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-opacity duration-300 opacity-0" 
     role="dialog" 
     aria-modal="true" 
     aria-labelledby="live-modal-title">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-sm w-full p-6 text-center space-y-4 transform transition-all duration-300 scale-95">
        <!-- Clean Vector Alert Shield (Zero Emojis, Zero Neon) -->
        <div class="w-12 h-12 rounded-full bg-rose-50 border border-rose-200 text-rose-600 mx-auto flex items-center justify-center">
            <svg class="w-6 h-6 stroke-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
            </svg>
        </div>

        <div>
            <h3 id="live-modal-title" class="text-base font-semibold text-slate-900 tracking-tight">Account Suspended</h3>
            <p id="liveModalDescription" class="mt-2 text-xs text-slate-600 leading-relaxed">
                Your account is suspended. Please contact your provider to unblock it.
            </p>
        </div>

        <div class="pt-2">
            <a href="<?= portal_url('/login') ?>" 
               class="inline-block w-full py-2.5 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm text-center">
                Return to Sign In
            </a>
        </div>
    </div>
</div>

<script>
    (function() {
        let isModalActive = false;

        function checkAccountStatus() {
            if (isModalActive) return;

            fetch('<?= portal_url('/status-check') ?>', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.suspended) {
                    isModalActive = true;
                    showLiveSuspendedModal(data.message);
                } else if (!data.authenticated) {
                    window.location.href = '<?= portal_url('/login') ?>';
                }
            })
            .catch(function() {
                // Ignore transient network errors
            });
        }

        function showLiveSuspendedModal(msg) {
            const modal = document.getElementById('liveSuspendedModal');
            if (!modal) return;

            if (msg) {
                const desc = document.getElementById('liveModalDescription');
                if (desc) desc.textContent = msg;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            setTimeout(function() {
                modal.classList.remove('opacity-0');
                const card = modal.querySelector('div');
                if (card) {
                    card.classList.remove('scale-95');
                    card.classList.add('scale-100');
                }
            }, 10);
        }

        // Live check every 3 seconds for instant detection
        setInterval(checkAccountStatus, 3000);
    })();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../../../views/layout/gateway-dialog.php'; ?>

</body>
</html>
