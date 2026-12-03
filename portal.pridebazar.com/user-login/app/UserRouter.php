<?php
/**
 * Standalone Clean URL Router for User / Merchant Portal
 * Supports running in subfolders (e.g. /user-login) and as root on another domain
 */

declare(strict_types=1);

namespace UserApp;

class UserRouter
{
    private const API_SECRETS_UNLOCK_TTL = 900;
    private UserAuth $auth;
    private UserRateLimiter $rateLimiter;
    private MerchantOrderService $merchantOrders;
    private MerchantRefundService $merchantRefunds;

    public function __construct()
    {
        $this->rateLimiter = new UserRateLimiter();
        $this->auth = new UserAuth($this->rateLimiter);
        $this->merchantOrders = new MerchantOrderService();
        $this->merchantRefunds = new MerchantRefundService();
    }

    public function dispatch(): void
    {
        send_user_security_headers();
        secure_user_session_start();

        // Strip subfolder prefix if present so router is domain-agnostic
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

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $ip = get_client_ip();

        // 1. Root redirect
        if ($uri === '/' || $uri === '/index.php') {
            if ($this->auth->check()) {
                $this->redirect(portal_url('/dashboard'));
            } else {
                $this->redirect(portal_url('/login'));
            }
            return;
        }

        // 2. Login route
        if ($uri === '/login') {
            if ($this->auth->check()) {
                $this->redirect(portal_url('/dashboard'));
                return;
            }

            if ($method === 'POST') {
                $this->handleLoginPost($ip);
            } else {
                $this->renderLoginView($ip);
            }
            return;
        }

        // 3. Logout route
        if ($uri === '/logout') {
            $this->auth->logout();
            $this->redirect(portal_url('/login'));
            return;
        }

        // 3.5. Real-time account status check (polled by active merchant pages)
        if ($uri === '/status-check') {
            header('Content-Type: application/json');
            $isAuthed = $this->auth->check();
            $isSuspended = !empty($_SESSION['account_suspended_popup']);
            echo json_encode([
                'authenticated' => $isAuthed,
                'suspended'     => $isSuspended,
                'message'       => $isSuspended ? 'Your account has been suspended. Please contact your provider to unblock it.' : ($isAuthed ? 'Active' : 'Unauthenticated'),
                'redirect'      => portal_url('/login'),
            ]);
            exit;
        }

        // 4. Protected routes
        if (!$this->auth->check()) {
            if (empty($_SESSION['account_suspended_popup'])) {
                $_SESSION['flash_error'] = 'Please log in to access your merchant portal.';
            }
            $this->redirect(portal_url('/login'));
            return;
        }

        $user = $this->auth->user();
        if (is_array($user)) {
            MerchantPortalAccess::syncSession(MerchantPortalAccess::flagsFromUserRow($user));
        }

        if ($uri === '/dashboard') {
            $this->renderDashboardView($user);
            return;
        }

        if ($uri === '/orders') {
            $this->renderOrdersIndexView($user);
            return;
        }

        if ($uri === '/orders/view') {
            $this->redirect(portal_url('/orders'));
            return;
        }

        if ($uri === '/orders/detail') {
            $this->renderOrderDetailModal($user);
            return;
        }

        if ($uri === '/orders/resend-callback' && $method === 'POST') {
            $this->handleResendCallbackPost($user);
            return;
        }

        if ($uri === '/settlements') {
            $this->renderSettlementsView($user);
            return;
        }

        if ($uri === '/refunds') {
            if ($this->denyUnlessPortalFeature($user, MerchantPortalAccess::FEATURE_REFUNDS)) {
                return;
            }
            $this->renderRefundsHistoryView($user);
            return;
        }

        if ($uri === '/refunds/request') {
            if ($this->denyUnlessPortalFeature($user, MerchantPortalAccess::FEATURE_REFUNDS)) {
                return;
            }
            if ($method === 'POST') {
                $this->handleRefundRequestPost($user);
            } else {
                $this->renderRefundRequestView($user);
            }
            return;
        }

        if ($uri === '/developer') {
            if ($this->denyUnlessPortalFeature($user, MerchantPortalAccess::FEATURE_DEVELOPER)) {
                return;
            }
            $this->renderDeveloperAreaView($user);
            return;
        }

        if ($uri === '/settings/bank') {
            $this->renderBankDetailsView($user);
            return;
        }

        if ($uri === '/settings/api') {
            if ($this->denyUnlessPortalFeature($user, MerchantPortalAccess::FEATURE_API)) {
                return;
            }
            if ($method === 'POST') {
                $action = (string)($_POST['action'] ?? '');
                if ($action === 'unlock_api_secrets') {
                    $this->handleUnlockApiSecretsPost($user);
                } elseif (in_array($action, ['regenerate_public_key', 'regenerate_private_key', 'regenerate_all_keys'], true)) {
                    $this->handleKeyRegenerationPost($user, $action);
                } else {
                    $_SESSION['flash_error'] = 'Invalid action.';
                    $this->redirect(portal_url('/settings/api'));
                }
            } else {
                $this->renderApiSettingsView($user);
            }
            return;
        }

        if ($uri === '/settings') {
            if ($method === 'POST') {
                $action = (string)($_POST['action'] ?? 'update_password');
                if (in_array($action, ['regenerate_public_key', 'regenerate_private_key', 'regenerate_all_keys'], true)) {
                    $this->redirect(portal_url('/settings/api'));
                    return;
                }
                $this->handlePasswordUpdatePost($user);
            } else {
                $this->renderSettingsView($user);
            }
            return;
        }

        // 5. Fallback 404
        http_response_code(404);
        require __DIR__ . '/../views/layout/404.php';
    }

    private function handleLoginPost(string $ip): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_user_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect(portal_url('/login'));
            return;
        }

        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $_SESSION['flash_error'] = 'Please enter both your email address and password.';
            $this->redirect(portal_url('/login'));
            return;
        }

        $remember = !empty($_POST['remember_me']);
        $result = $this->auth->login($email, $password, $ip, $remember);

        if ($result['success']) {
            $_SESSION['flash_success'] = 'Welcome back! You have successfully signed in.';
            $this->redirect(portal_url('/dashboard'));
        } else {
            if (!empty($result['is_suspended'])) {
                $_SESSION['account_suspended_popup'] = true;
            }
            $_SESSION['flash_error'] = $result['error'] ?? 'Authentication failed.';
            $_SESSION['last_email']  = $email;
            $this->redirect(portal_url('/login'));
        }
    }

    private function handlePasswordUpdatePost(array $user): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_user_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect(portal_url('/settings'));
            return;
        }

        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $_SESSION['flash_error'] = 'All fields are required to update your password.';
            $this->redirect(portal_url('/settings'));
            return;
        }

        $result = $this->auth->updatePassword(
            (int)$user['id'],
            $currentPassword,
            $newPassword,
            $confirmPassword
        );

        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'];
        } else {
            $_SESSION['flash_error'] = $result['error'];
        }

        $this->redirect(portal_url('/settings'));
    }

    private function isApiSecretsUnlocked(): bool
    {
        return (int)($_SESSION['api_secrets_unlocked_until'] ?? 0) > time();
    }

    private function handleUnlockApiSecretsPost(array $user): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_user_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect(portal_url('/settings/api'));
            return;
        }

        $password = (string)($_POST['account_password'] ?? '');
        if ($password === '') {
            $_SESSION['flash_error'] = 'Enter your account password to view or rotate secret keys.';
            $this->redirect(portal_url('/settings/api'));
            return;
        }

        if (!$this->auth->verifyAccountPassword((int)$user['id'], $password)) {
            $_SESSION['flash_error'] = 'Incorrect password.';
            $this->redirect(portal_url('/settings/api'));
            return;
        }

        $_SESSION['api_secrets_unlocked_until'] = time() + self::API_SECRETS_UNLOCK_TTL;
        $_SESSION['flash_success'] = 'Secret key unlocked for 15 minutes.';
        $this->redirect(portal_url('/settings/api'));
    }

    private function handleKeyRegenerationPost(array $user, string $action): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_user_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect(portal_url('/settings/api'));
            return;
        }

        if (!$this->isApiSecretsUnlocked()) {
            $password = (string)($_POST['account_password'] ?? '');
            if ($password === '' || !$this->auth->verifyAccountPassword((int)$user['id'], $password)) {
                $_SESSION['flash_error'] = 'Confirm your account password to rotate API keys.';
                $this->redirect(portal_url('/settings/api'));
                return;
            }
            $_SESSION['api_secrets_unlocked_until'] = time() + self::API_SECRETS_UNLOCK_TTL;
        }

        $userId = (int)$user['id'];
        if ($action === 'regenerate_public_key') {
            $result = $this->auth->regeneratePublicKey($userId);
        } elseif ($action === 'regenerate_private_key') {
            $result = $this->auth->regeneratePrivateKey($userId);
        } else {
            $result = $this->auth->regenerateAllKeys($userId);
        }

        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'];
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Failed to regenerate key.';
        }

        $this->redirect(portal_url('/settings/api'));
    }

    private function renderDeveloperAreaView(array $user): void
    {
        require __DIR__ . '/../views/developer/index.php';
    }

    private function renderApiSettingsView(array $user): void
    {
        $user = $this->auth->user() ?? $user;
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
        $apiSecretsUnlocked = $this->isApiSecretsUnlocked();

        require __DIR__ . '/../views/settings/api.php';
    }

    private function renderBankDetailsView(array $user): void
    {
        $user = $this->auth->user() ?? $user;

        require __DIR__ . '/../views/settings/bank.php';
    }

    private function renderLoginView(string $ip): void
    {
        $lockoutStatus = $this->rateLimiter->checkLockout($ip);
        $remainingAttempts = $this->rateLimiter->getRemainingAttempts($ip);
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        $savedEmail = $_SESSION['last_email'] ?? '';
        if ($savedEmail === '') {
            $savedEmail = \App\RememberMe::readLoginIdentifier(\App\RememberMe::COOKIE_MERCHANT_IDENTIFIER);
        }
        $accountSuspended = !empty($_SESSION['account_suspended_popup']);

        unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['last_email'], $_SESSION['account_suspended_popup']);

        require __DIR__ . '/../views/auth/login.php';
    }

    private function renderDashboardView(array $user): void
    {
        $merchantUserId = (int)$user['id'];
        $metrics = $this->merchantOrders->getDashboardMetrics($merchantUserId);
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/dashboard/index.php';
    }

    private function renderOrdersIndexView(array $user): void
    {
        $merchantUserId = (int)$user['id'];
        $paging = $this->resolveListPaging($user);
        $filters = [
            'search'            => sanitize_query_string($_GET['search'] ?? ''),
            'status_normalized' => sanitize_enum($_GET['status'] ?? '', ['created', 'pending_gateway', 'success', 'failed', 'cancelled']),
            'date_from'         => sanitize_date_input($_GET['date_from'] ?? ''),
            'date_to'           => sanitize_date_input($_GET['date_to'] ?? ''),
        ];
        $result = $this->merchantOrders->listOrders($merchantUserId, $filters, $paging['page'], $paging['per_page']);
        $orders = $result['items'];
        $pagination = $result;
        $listBaseUrl = portal_url('/orders');
        $listQuery = array_filter([
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? '',
            'per_page' => $paging['per_page'],
        ], static fn ($v): bool => $v !== '' && $v !== null);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $showCheckoutVisitor = MerchantPortalAccess::can(
            MerchantPortalAccess::flagsFromUserRow($user),
            MerchantPortalAccess::FEATURE_CHECKOUT_VISITOR
        );

        require __DIR__ . '/../views/orders/index.php';
    }

    private function renderOrderDetailModal(array $user): void
    {
        $merchantUserId = (int)$user['id'];
        $orderId = (int)($_GET['id'] ?? 0);
        $order = $orderId > 0 ? $this->merchantOrders->getOrderDetailForMerchant($orderId, $merchantUserId) : null;
        if ($order === null) {
            http_response_code(404);
            header('Content-Type: text/html; charset=utf-8');
            echo '<p class="text-xs text-rose-600 px-1 py-2">Order not found or access denied.</p>';
            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        require __DIR__ . '/../views/orders/detail-modal-body.php';
    }

    private function renderSettlementsView(array $user): void
    {
        $merchantUserId = (int)$user['id'];
        $paging = $this->resolveListPaging($user);
        $search = sanitize_query_string($_GET['search'] ?? '');
        $result = $this->merchantOrders->listSettlementBatches($merchantUserId, $search, $paging['page'], $paging['per_page']);
        $batches = $result['items'];
        $pagination = $result;
        $listBaseUrl = portal_url('/settlements');
        $listQuery = array_filter([
            'search' => $search,
            'per_page' => $paging['per_page'],
        ], static fn ($v): bool => $v !== '' && $v !== null);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/settlements/index.php';
    }

    private function renderRefundsHistoryView(array $user): void
    {
        $merchantUserId = (int)$user['id'];
        $paging = $this->resolveListPaging($user);
        $filters = [
            'search'        => sanitize_query_string($_GET['search'] ?? ''),
            'refund_status' => sanitize_enum($_GET['status'] ?? '', ['pending', 'approved', 'rejected']),
        ];
        $result = $this->merchantOrders->listRefunds($merchantUserId, $filters, $paging['page'], $paging['per_page']);
        $orders = $result['items'];
        $pagination = $result;
        $listBaseUrl = portal_url('/refunds');
        $listQuery = array_filter([
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? '',
            'per_page' => $paging['per_page'],
        ], static fn ($v): bool => $v !== '' && $v !== null);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/refunds/index.php';
    }

    private function renderRefundRequestView(array $user): void
    {
        $merchantUserId = (int)$user['id'];
        $search = sanitize_query_string($_GET['search'] ?? '');
        $refundable = $this->merchantOrders->listRefundableOrders($merchantUserId, $search);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/refunds/request.php';
    }

    private function handleRefundRequestPost(array $user): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_user_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect(portal_url('/refunds/request'));
            return;
        }

        $merchantUserId = (int)$user['id'];
        $orderId = (int)($_POST['order_id'] ?? 0);
        $reason = sanitize_query_string($_POST['reason'] ?? '', 500);

        if ($orderId <= 0 || $reason === '') {
            $_SESSION['flash_error'] = 'Select an order and provide a reason.';
            $this->redirect(portal_url('/refunds/request'));
            return;
        }

        $result = $this->merchantRefunds->submitRequest($orderId, $merchantUserId, $reason);
        if (!empty($result['success'])) {
            $_SESSION['flash_success'] = 'Refund request submitted. Our team will review it shortly.';
            $this->redirect(portal_url('/refunds'));
            return;
        }

        $_SESSION['flash_error'] = $result['error'] ?? 'Could not submit refund request.';
        $this->redirect(portal_url('/refunds/request'));
    }

    private function handleResendCallbackPost(array $user): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_user_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect(portal_url('/orders'));
            return;
        }

        $merchantUserId = (int)$user['id'];
        $orderId = (int)($_POST['order_id'] ?? 0);
        $order = $this->merchantOrders->getOrderForMerchant($orderId, $merchantUserId);
        if ($order === null) {
            $_SESSION['flash_error'] = 'Order not found.';
            $this->redirect(portal_url('/orders'));
            return;
        }

        $dispatcher = new \App\MerchantCallbackDispatcher();
        $dispatcher->beginManualResendWindow($orderId);
        $result = $dispatcher->dispatchForOrder($orderId, 'manual');
        if (!empty($result['success'])) {
            $_SESSION['flash_success'] = !empty($result['skipped'])
                ? 'Callback was skipped — configure your callback URL in admin.'
                : 'Callback dispatched successfully.';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Callback failed.';
        }
        $this->redirect(portal_url('/orders'));
    }

    private function denyUnlessPortalFeature(array $user, string $feature): bool
    {
        if (MerchantPortalAccess::can(MerchantPortalAccess::flagsFromUserRow($user), $feature)) {
            return false;
        }
        $_SESSION['flash_error'] = 'This area is locked for your account. Contact your provider.';
        $this->redirect(portal_url('/dashboard'));

        return true;
    }

    private function renderSettingsView(array $user): void
    {
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/settings/password.php';
    }

    /**
     * @return array{page: int, per_page: int}
     */
    private function resolveListPaging(array $user): array
    {
        $stored = max(5, min(100, (int)($user['portal_list_per_page'] ?? 25)));
        $page = max(1, min(500, (int)($_GET['page'] ?? 1)));
        $perPage = $stored;

        if (isset($_GET['per_page']) && $_GET['per_page'] !== '') {
            $requested = (int)$_GET['per_page'];
            if ($requested >= 5 && $requested <= 100) {
                $perPage = $requested;
                if ($perPage !== $stored) {
                    $this->auth->setPortalListPerPage((int)$user['id'], $perPage);
                }
            }
        }

        return ['page' => $page, 'per_page' => $perPage];
    }

    private function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}
