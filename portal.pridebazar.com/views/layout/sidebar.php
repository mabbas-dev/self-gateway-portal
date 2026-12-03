<?php
/**
 * Minimalist White Responsive Sidebar Navigation
 * 100% Responsive: Off-canvas mobile drawer with backdrop + Desktop toggle support
 * Zero Emojis, Zero Neon
 */
declare(strict_types=1);

$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$isDashboard = ($currentUri === '/admin/dashboard');
$isOrders = str_starts_with($currentUri, '/admin/orders') || str_starts_with($currentUri, '/admin/settlements') || str_starts_with($currentUri, '/admin/refunds');
$isRefunds = str_starts_with($currentUri, '/admin/refunds');
$isOrderList = ($currentUri === '/admin/orders');
$isPaymentFeeSelector = ($currentUri === '/admin/orders/payment-fees');
$isManualOrderUpdate = ($currentUri === '/admin/orders/manual-update');
$isCallbackTest = ($currentUri === '/admin/orders/callback-test');
$isSettlements = str_starts_with($currentUri, '/admin/settlements');
$isSettlementsPending = ($currentUri === '/admin/settlements/pending');
$isSettlementsStatements = ($currentUri === '/admin/settlements/statements');
$isUsers = str_starts_with($currentUri, '/admin/users');
$isUserList = ($currentUri === '/admin/users');
$isUserCreate = ($currentUri === '/admin/users/create');
$isSettingsPassword = ($currentUri === '/admin/settings');
$isGatewaySettings = ($currentUri === '/admin/settings/gateway');
$isEmailSettings = ($currentUri === '/admin/settings/email');
$isPaymentTypes = str_starts_with($currentUri, '/admin/settings/payment-types');
$isPaymentTypeList = ($currentUri === '/admin/settings/payment-types');
$isPaymentTypeCreate = ($currentUri === '/admin/settings/payment-types/create');
$isSettings = $isSettingsPassword || $isPaymentTypes || $isGatewaySettings || $isEmailSettings;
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
       aria-label="Main Navigation">
    <div>
        <!-- Brand / Header with Mobile Close Button -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-slate-100">
            <a href="/admin/dashboard" class="flex items-center gap-2.5 text-slate-900 group">
                <div class="w-7 h-7 rounded-md bg-slate-900 text-white flex items-center justify-center font-semibold text-xs tracking-wider">
                    G
                </div>
                <div class="flex flex-col">
                    <span class="text-sm font-semibold tracking-tight text-slate-900">Gateway</span>
                    <span class="text-[10px] uppercase font-mono tracking-wider text-slate-600">Console v1.0</span>
                </div>
            </a>

            <div class="flex items-center gap-1.5">
                <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                    Secure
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
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                    Main Menu
                </div>
                <nav class="space-y-1">
                    <!-- Dashboard -->
                    <a href="/admin/dashboard" 
                       onclick="if (window.innerWidth < 1024) closeSidebar();"
                       class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isDashboard ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                        <svg class="w-4 h-4 <?= $isDashboard ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <div class="space-y-1">
                        <a href="/admin/orders"
                           onclick="if (window.innerWidth < 1024) closeSidebar();"
                           class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isOrders ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                            <svg class="w-4 h-4 <?= $isOrders ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15a2.25 2.25 0 0 1 2.15 1.586m-5.8 0V5.25A2.25 2.25 0 0 1 9.75 7.5H7.5a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 7.5 21.75h9a2.25 2.25 0 0 0 2.25-2.25V9a2.25 2.25 0 0 0-2.25-2.25h-.438m-7.257 0H9" />
                            </svg>
                            <span>Orders</span>
                        </a>
                        <div class="pl-7 pr-2 py-1 space-y-1">
                            <a href="/admin/orders"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isOrderList ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>All orders</span>
                            </a>
                            <a href="/admin/orders/payment-fees"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isPaymentFeeSelector ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>Payment fee selector</span>
                            </a>
                            <a href="/admin/orders/manual-update"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isManualOrderUpdate ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>Manual update</span>
                            </a>
                            <a href="/admin/orders/callback-test"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isCallbackTest ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>Callback test</span>
                            </a>
                            <a href="/admin/settlements/pending"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isSettlementsPending ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>Pending settlements</span>
                            </a>
                            <a href="/admin/settlements/statements"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isSettlementsStatements ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>Settlement statements</span>
                            </a>
                            <a href="/admin/refunds"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isRefunds ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <span>Refund requests</span>
                            </a>
                        </div>
                    </div>

                    <!-- Users Management (Full CRUD) -->
                    <div class="space-y-1">
                        <a href="/admin/users" 
                           onclick="if (window.innerWidth < 1024) closeSidebar();"
                           class="flex items-center justify-between px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isUsers ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 <?= $isUsers ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                </svg>
                                <span>Users</span>
                            </div>
                        </a>

                        <!-- Direct Sub-items: All Users & Add User -->
                        <div class="pl-7 pr-2 py-1 space-y-1">
                            <a href="/admin/users" 
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isUserList ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.007 5.25H3.75v.008h.007V12Zm0 5.25H3.75v.008h.007v-.008Z" />
                                </svg>
                                <span>All Users</span>
                            </a>
                            <a href="/admin/users/create" 
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isUserCreate ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.765Z" />
                                </svg>
                                <span>Add User</span>
                            </a>
                        </div>
                    </div>

                    <!-- Settings & Password Update -->
                    <div class="space-y-1">
                        <a href="/admin/settings" 
                           onclick="if (window.innerWidth < 1024) closeSidebar();"
                           class="flex items-center justify-between px-3 py-2 rounded-md text-sm font-medium transition-colors <?= $isSettings ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 <?= $isSettings ? 'text-slate-950' : 'text-slate-600' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <span>Settings</span>
                            </div>
                        </a>

                        <!-- Settings Sub-items -->
                        <div class="pl-7 pr-2 py-1 space-y-1">
                            <a href="/admin/settings" 
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isSettingsPassword ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                                <span>Update Password</span>
                            </a>
                            <a href="/admin/settings/gateway"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isGatewaySettings ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                </svg>
                                <span>PayFast gateway</span>
                            </a>
                            <a href="/admin/settings/email"
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isEmailSettings ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                                <span>SMTP / payment emails</span>
                            </a>
                            <a href="/admin/settings/payment-types" 
                               onclick="if (window.innerWidth < 1024) closeSidebar();"
                               class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium transition-colors <?= $isPaymentTypes ? 'text-slate-950 bg-slate-50 font-semibold' : 'text-slate-600 hover:text-slate-950 hover:bg-slate-50' ?>">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                </svg>
                                <span>Payment Types</span>
                            </a>
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </div>

    <!-- User Profile & Sign Out Footer -->
    <div class="p-3 border-t border-slate-100 bg-white">
        <div class="p-2 rounded-lg flex items-center justify-between bg-slate-50 border border-slate-100">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center font-medium text-xs shrink-0">
                    <?= strtoupper(substr($user['username'] ?? 'A', 0, 1)) ?>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-900 truncate"><?= e($user['username'] ?? 'Admin') ?></p>
                    <p class="text-[10px] text-slate-600 truncate"><?= e($user['email'] ?? 'admin@gateway.local') ?></p>
                </div>
            </div>
            <a href="/admin/logout" 
               title="Sign Out" 
               class="p-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 rounded-md transition-colors"
               data-confirm="You will need to sign in again to access the admin console."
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
            // Mobile / Tablet Drawer Open
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            backdrop.classList.remove('hidden');
            setTimeout(() => {
                backdrop.classList.remove('opacity-0');
                backdrop.classList.add('opacity-100');
            }, 10);
            document.body.classList.add('overflow-hidden');
        } else {
            // Desktop Collapse Toggle (Uncollapse)
            sidebar.classList.remove('lg:hidden');
        }
    }

    function closeSidebar() {
        const sidebar = document.getElementById('mainSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;

        if (window.innerWidth < 1024) {
            // Mobile / Tablet Drawer Close
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0');
            setTimeout(() => {
                backdrop.classList.add('hidden');
            }, 300);
            document.body.classList.remove('overflow-hidden');
        } else {
            // Desktop Collapse Toggle (Collapse)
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

    // Keyboard support: Escape closes sidebar
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    // Clean up classes on window resize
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
