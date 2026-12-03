<?php
/**
 * User / Merchant Portal Responsive Minimalist Sidebar
 * 100% Responsive with Mobile Drawer & Desktop Collapse Toggle
 * Zero Emojis, Zero Neon
 */
declare(strict_types=1);

$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir = str_replace('\\', '/', $scriptDir);
$base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if ($base !== '' && str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base));
}
$uri = rtrim($uri, '/');
if ($uri === '') {
    $uri = '/';
}

$isDashboard = ($uri === '/dashboard' || $uri === '/');
$isOrders = str_starts_with($uri, '/orders');
$isSettlements = ($uri === '/settlements');
$isRefunds = str_starts_with($uri, '/refunds');
$isRefundRequest = ($uri === '/refunds/request');
$isSettings = ($uri === '/settings');
$isApi = ($uri === '/settings/api');
$isDeveloper = ($uri === '/developer');
$isSettlementBank = ($uri === '/settings/bank');

require_once __DIR__ . '/portal-nav.php';

$canRefunds = merchant_portal_can(\UserApp\MerchantPortalAccess::FEATURE_REFUNDS);
$canApi = merchant_portal_can(\UserApp\MerchantPortalAccess::FEATURE_API);
$canDeveloper = merchant_portal_can(\UserApp\MerchantPortalAccess::FEATURE_DEVELOPER);
?>

<!-- Mobile Overlay Backdrop -->
<div id="sidebarBackdrop" 
     onclick="closeSidebar()" 
     class="fixed inset-0 bg-slate-900/20 backdrop-blur-sm z-40 hidden opacity-0 transition-opacity duration-300 ease-in-out lg:hidden"
     aria-hidden="true">
</div>

<!-- Responsive Sidebar Drawer -->
<aside id="mainSidebar" 
       class="fixed inset-y-0 left-0 z-50 w-64 border-r border-slate-200 bg-white flex flex-col justify-between shrink-0 h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 lg:sticky lg:top-0"
       aria-label="Merchant Navigation">
    <div>
        <!-- Brand / Header with Mobile Close Button -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-slate-100">
            <a href="<?= portal_url('/dashboard') ?>" class="flex items-center gap-2.5 text-slate-900 group">
                <div class="w-7 h-7 rounded-md bg-slate-900 text-white flex items-center justify-center font-semibold text-xs tracking-wider">
                    M
                </div>
                <div class="flex flex-col">
                    <span class="text-sm font-semibold tracking-tight text-slate-900">Merchant</span>
                    <span class="text-[10px] uppercase font-mono tracking-wider text-slate-500">Dashboard</span>
                </div>
            </a>

            <div class="flex items-center gap-1.5">
                <?php
                $sideStatus = strtolower((string)($_SESSION['user_status'] ?? 'approved'));
                $isSideApproved = ($sideStatus === 'approved');
                ?>
                <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium <?= $isSideApproved ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                    <?= e(ucfirst($isSideApproved ? 'Active' : $sideStatus)) ?>
                </span>

                <!-- Mobile Close Button (X) -->
                <button type="button" 
                        onclick="closeSidebar()" 
                        class="lg:hidden p-1.5 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 focus:outline-none transition-colors"
                        aria-label="Close sidebar">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Navigation Sections -->
        <div class="px-3 py-5 space-y-6">
            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Merchant Menu
                </div>
                <nav class="space-y-1">
                    <!-- Dashboard -->
                    <a href="<?= portal_url('/dashboard') ?>" 
                       onclick="if (window.innerWidth < 1024) closeSidebar();"
                       class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isDashboard ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                        <svg class="w-4 h-4 <?= $isDashboard ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="<?= portal_url('/orders') ?>"
                       onclick="if (window.innerWidth < 1024) closeSidebar();"
                       class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isOrders ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15a2.25 2.25 0 0 1 2.15 1.586m-5.8 0V5.25A2.25 2.25 0 0 1 9.75 7.5H7.5a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 7.5 21.75h9a2.25 2.25 0 0 0 2.25-2.25V9a2.25 2.25 0 0 0-2.25-2.25h-.438m-7.257 0H9" /></svg>
                        <span>Orders</span>
                    </a>

                    <a href="<?= portal_url('/settlements') ?>"
                       onclick="if (window.innerWidth < 1024) closeSidebar();"
                       class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isSettlements ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                        <span>Settlements</span>
                    </a>

                    <div class="space-y-1">
                        <?php
                        $refundsIcon = '<svg class="w-4 h-4' . ($isRefunds ? ' text-slate-950' : ' text-slate-600') . '" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" /></svg>';
                        merchant_portal_nav_link(
                            portal_url('/refunds'),
                            'Refunds',
                            $isRefunds,
                            $canRefunds,
                            $refundsIcon
                        );
                        if ($canRefunds): ?>
                        <div class="pl-7 pr-2 py-1 space-y-1">
                            <?php
                            merchant_portal_sub_link(portal_url('/refunds/request'), 'Request refund', $isRefundRequest, true);
                            merchant_portal_sub_link(portal_url('/refunds'), 'History', $uri === '/refunds', true);
                            ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <a href="<?= portal_url('/settings/bank') ?>"
                       onclick="if (window.innerWidth < 1024) closeSidebar();"
                       class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isSettlementBank ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                        <svg class="w-4 h-4 <?= $isSettlementBank ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                        </svg>
                        <span>Settlement Bank</span>
                    </a>

                    <?php
                    $apiIcon = '<svg class="w-4 h-4' . ($isApi ? ' text-slate-950' : ' text-slate-600') . '" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" /></svg>';
                    merchant_portal_nav_link(portal_url('/settings/api'), 'API Keys', $isApi, $canApi, $apiIcon);
                    $devIcon = '<svg class="w-4 h-4' . ($isDeveloper ? ' text-slate-950' : ' text-slate-600') . '" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" /></svg>';
                    merchant_portal_nav_link(portal_url('/developer'), 'Developer Area', $isDeveloper, $canDeveloper, $devIcon);
                    ?>

                    <a href="<?= portal_url('/settings') ?>"
                       onclick="if (window.innerWidth < 1024) closeSidebar();"
                       class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isSettings ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                        <svg class="w-4 h-4 <?= $isSettings ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span>Settings</span>
                    </a>
                </nav>
            </div>
        </div>
    </div>

    <!-- User Profile & Sign Out Footer -->
    <div class="p-3 border-t border-slate-100 bg-white">
        <div class="p-2 rounded-lg flex items-center justify-between bg-slate-50 border border-slate-100">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center font-medium text-xs shrink-0">
                    <?= strtoupper(substr($user['name'] ?? 'M', 0, 1)) ?>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-900 truncate"><?= e($user['name'] ?? 'Merchant') ?></p>
                    <p class="text-[10px] text-slate-500 truncate"><?= e($user['email'] ?? 'merchant@example.com') ?></p>
                </div>
            </div>
            <a href="<?= portal_url('/logout') ?>" 
               title="Sign Out" 
               class="p-1.5 text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 rounded-md transition-colors"
               data-confirm="You will need to sign in again to access your merchant portal."
               data-confirm-title="Sign out?"
               data-confirm-ok="Sign out"
               data-confirm-variant="default">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                </svg>
            </a>
        </div>
    </div>
</aside>

<!-- Sidebar Responsive Controller Script -->
<script>
    function openSidebar() {
        const sidebar = document.getElementById('mainSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;

        if (window.innerWidth < 1024) {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            backdrop.classList.remove('hidden');
            setTimeout(() => {
                backdrop.classList.remove('opacity-0');
                backdrop.classList.add('opacity-100');
            }, 10);
            document.body.classList.add('overflow-hidden');
        } else {
            sidebar.classList.remove('lg:hidden');
        }
    }

    function closeSidebar() {
        const sidebar = document.getElementById('mainSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;

        if (window.innerWidth < 1024) {
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0');
            setTimeout(() => {
                backdrop.classList.add('hidden');
            }, 300);
            document.body.classList.remove('overflow-hidden');
        } else {
            sidebar.classList.toggle('lg:hidden');
        }
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('mainSidebar');
        if (!sidebar) return;

        if (window.innerWidth < 1024) {
            if (sidebar.classList.contains('translate-x-0')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        } else {
            sidebar.classList.toggle('lg:hidden');
        }
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function() {
        const sidebar = document.getElementById('mainSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;

        if (window.innerWidth >= 1024) {
            backdrop.classList.add('hidden');
            backdrop.classList.add('opacity-0');
            document.body.classList.remove('overflow-hidden');
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.remove('-translate-x-full');
        } else {
            if (!sidebar.classList.contains('translate-x-0')) {
                sidebar.classList.add('-translate-x-full');
            }
        }
    });
</script>
