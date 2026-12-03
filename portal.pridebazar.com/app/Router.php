<?php
/**
 * Clean URL Router and Dispatcher
 * Parses clean URLs without .php extensions
 */

declare(strict_types=1);

namespace App;

class Router
{
    private Auth $auth;
    private RateLimiter $rateLimiter;

    public function __construct()
    {
        $this->rateLimiter = new RateLimiter();
        $this->auth = new Auth($this->rateLimiter);
    }

    /**
     * Dispatch the current request
     */
    public function dispatch(): void
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $uri = rtrim($uri, '/');
        if ($uri === '') {
            $uri = '/';
        }

        if ($this->isPaymentCustomerRoute($uri)) {
            send_payment_customer_headers();
        } else {
            send_security_headers();
        }

        secure_session_start();

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $ip = get_client_ip();

        if ($uri === '/api/v1/payments') {
            (new PaymentApiHandler())->handleCreatePayment();
            return;
        }

        if ($uri === '/api/v1/payments/status') {
            (new PaymentOrderStatusHandler())->handle();
            return;
        }

        if (preg_match('#^/checkout/([a-f0-9]{64})$#', $uri, $checkoutMatch)) {
            $this->handleCheckoutPage($checkoutMatch[1]);
            return;
        }

        if ($uri === '/payfast/ipn') {
            if ($this->rateLimiter->isPublicEndpointFlooded('ipn', $ip)) {
                http_response_code(429);
                header('Content-Type: text/plain; charset=utf-8');
                echo 'Too many requests';
                return;
            }
            (new PayFastCallbackHandler())->handleIpn();
            return;
        }

        if ($uri === '/payment/return') {
            if ($this->rateLimiter->isPublicEndpointFlooded('payment_return', $ip)) {
                http_response_code(429);
                header('Content-Type: text/plain; charset=utf-8');
                echo 'Too many requests';
                return;
            }
            $this->handlePaymentReturnPage();
            return;
        }

        if ($uri === '/payment/return/poll') {
            $this->handlePaymentReturnPoll();
            return;
        }

        if (site_mode() === 'api' && ($uri === '/' || $uri === '/admin' || str_starts_with($uri, '/admin/'))) {
            http_response_code(404);
            $this->render404View();

            return;
        }

        if (site_mode() === 'portal') {
            $isAdmin = $uri === '/admin' || str_starts_with($uri, '/admin/');
            if (!$isAdmin) {
                http_response_code(404);
                $this->render404View();

                return;
            }
        }

        // 1. Root / admin redirects
        if ($uri === '/' || $uri === '/admin') {
            if ($this->auth->check()) {
                $this->redirect('/admin/dashboard');
            } else {
                $this->redirect('/admin/login');
            }
            return;
        }

        // 2. Login Page
        if ($uri === '/admin/login') {
            if ($this->auth->check()) {
                $this->redirect('/admin/dashboard');
                return;
            }

            if ($method === 'POST') {
                $this->handleLoginPost($ip);
            } else {
                $this->renderLoginView($ip);
            }
            return;
        }

        // 3. Logout
        if ($uri === '/admin/logout') {
            $this->auth->logout();
            $this->redirect('/admin/login');
            return;
        }

        // 4. Protected Routes
        if (str_starts_with($uri, '/admin/')) {
            if (!$this->auth->check()) {
                $_SESSION['flash_error'] = 'Please authenticate to access the admin area.';
                $this->redirect('/admin/login');
                return;
            }

            $user = $this->auth->user();

            if ($uri === '/admin/dashboard') {
                $this->renderDashboardView($user);
                return;
            }

            // User Management Routes
            if ($uri === '/admin/users') {
                $this->renderUsersIndexView($user);
                return;
            }

            if ($uri === '/admin/users/create') {
                if ($method === 'POST') {
                    $this->handleUserCreatePost();
                } else {
                    $this->renderUserCreateView($user);
                }
                return;
            }

            if ($uri === '/admin/users/edit') {
                if ($method === 'POST') {
                    $this->handleUserEditPost();
                } else {
                    $this->renderUserEditView($user);
                }
                return;
            }

            if ($uri === '/admin/users/view') {
                $this->renderUserDetailView($user);
                return;
            }

            if ($uri === '/admin/users/delete' && $method === 'POST') {
                $this->handleUserDeletePost();
                return;
            }

            if ($uri === '/admin/orders') {
                $this->renderOrdersIndexView($user);
                return;
            }

            if ($uri === '/admin/orders/view') {
                $this->renderOrderDetailView($user);
                return;
            }

            if ($uri === '/admin/orders/payment-fees') {
                if ($method === 'POST') {
                    $this->handlePaymentFeeApplyPost();
                } else {
                    $this->renderPaymentFeeSelectorView($user);
                }
                return;
            }

            if ($uri === '/admin/orders/manual-update') {
                if ($method === 'POST') {
                    $this->handleManualOrderUpdatePost();
                } else {
                    $this->renderManualOrderUpdateView($user);
                }
                return;
            }

            if ($uri === '/admin/orders/callback-test') {
                if ($method === 'POST') {
                    $this->handleCallbackTestPost();
                } else {
                    $this->renderCallbackTestView($user);
                }
                return;
            }

            if ($uri === '/admin/settlements/pending') {
                if ($method === 'POST') {
                    $this->handleSettlementRecordPost();
                } else {
                    $this->renderSettlementsPendingView($user);
                }
                return;
            }

            if ($uri === '/admin/settlements/statements') {
                $this->renderSettlementsStatementsView($user);
                return;
            }

            if ($uri === '/admin/refunds') {
                $this->renderRefundsIndexView($user);
                return;
            }

            if ($uri === '/admin/refunds/approve' && $method === 'POST') {
                $this->handleRefundApprovePost();
                return;
            }

            if ($uri === '/admin/refunds/reject' && $method === 'POST') {
                $this->handleRefundRejectPost();
                return;
            }

            if ($uri === '/admin/settings/payment-types') {
                $this->renderPaymentTypesIndexView($user);
                return;
            }

            if ($uri === '/admin/settings/payment-types/create') {
                if ($method === 'POST') {
                    $this->handlePaymentTypeCreatePost();
                } else {
                    $this->renderPaymentTypeCreateView($user);
                }
                return;
            }

            if ($uri === '/admin/settings/payment-types/edit') {
                if ($method === 'POST') {
                    $this->handlePaymentTypeEditPost();
                } else {
                    $this->renderPaymentTypeEditView($user);
                }
                return;
            }

            if ($uri === '/admin/settings/payment-types/delete' && $method === 'POST') {
                $this->handlePaymentTypeDeletePost();
                return;
            }

            if ($uri === '/admin/settings') {
                if ($method === 'POST') {
                    $this->handlePasswordUpdatePost($user, $ip);
                } else {
                    $this->renderSettingsView($user);
                }
                return;
            }

            if ($uri === '/admin/settings/gateway') {
                if ($method === 'POST') {
                    $this->handleGatewaySettingsPost();
                } else {
                    $this->renderGatewaySettingsView($user);
                }
                return;
            }

            if ($uri === '/admin/settings/email') {
                if ($method === 'POST') {
                    $this->handleEmailSettingsPost();
                } else {
                    $this->renderEmailSettingsView($user);
                }
                return;
            }

            if ($uri === '/admin/settings/email/test' && $method === 'POST') {
                $this->handleEmailSettingsTestPost();
                return;
            }

            if ($uri === '/admin/orders/resend-callback' && $method === 'POST') {
                $this->handleAdminResendCallbackPost();
                return;
            }
            if ($uri === '/admin/orders/resend-payment-emails' && $method === 'POST') {
                $this->handleAdminResendPaymentEmailsPost();
                return;
            }
        }

        // 5. 404 Fallback
        http_response_code(404);
        $this->render404View();
    }

    /**
     * Handle Login submission
     */
    private function handleLoginPost(string $ip): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect('/admin/login');
            return;
        }

        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $_SESSION['flash_error'] = 'Please enter both username and password.';
            $this->redirect('/admin/login');
            return;
        }

        $remember = !empty($_POST['remember_me']);
        $result = $this->auth->login($username, $password, $ip, $remember);

        if ($result['success']) {
            $_SESSION['flash_success'] = 'Welcome back! You have successfully signed in.';
            $this->redirect('/admin/dashboard');
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Authentication failed.';
            $_SESSION['last_username'] = $username;
            $this->redirect('/admin/login');
        }
    }

    /**
     * Handle Password Update submission
     */
    private function handlePasswordUpdatePost(array $user, string $ip): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect('/admin/settings');
            return;
        }

        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $_SESSION['flash_error'] = 'All fields are required to update your password.';
            $this->redirect('/admin/settings');
            return;
        }

        $result = $this->auth->updatePassword(
            (int)$user['id'],
            $currentPassword,
            $newPassword,
            $confirmPassword,
            $ip
        );

        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'];
        } else {
            $_SESSION['flash_error'] = $result['error'];
        }

        $this->redirect('/admin/settings');
    }

    private function renderLoginView(string $ip): void
    {
        $lockoutStatus = $this->rateLimiter->checkLockout($ip);
        $remainingAttempts = $this->rateLimiter->getRemainingAttempts($ip);
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        $savedUsername = $_SESSION['last_username'] ?? '';
        if ($savedUsername === '') {
            $savedUsername = RememberMe::readLoginIdentifier(RememberMe::COOKIE_ADMIN_IDENTIFIER);
        }

        unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['last_username']);

        require __DIR__ . '/../views/auth/login.php';
    }

    private function renderDashboardView(array $user): void
    {
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $metrics = (new AdminDashboardService())->getMetrics(30);

        require __DIR__ . '/../views/dashboard/index.php';
    }

    private function renderSettingsView(array $user): void
    {
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/settings/password.php';
    }

    private function renderUsersIndexView(array $user): void
    {
        $userManager = new UserManager();
        $search = sanitize_query_string($_GET['search'] ?? '');
        $status = sanitize_enum($_GET['status'] ?? '', ['approved', 'suspended']);

        $users = $userManager->getAll($search, $status);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/users/index.php';
    }

    private function renderUserCreateView(array $user): void
    {
        $defaultPublicKey = UserManager::generatePublicKey();
        $defaultPrivateKey = UserManager::generatePrivateKey();
        $defaultPassword = UserManager::generateSecurePassword();

        $error = $_SESSION['flash_error'] ?? null;
        $old = $_SESSION['old_post'] ?? [];
        unset($_SESSION['flash_error'], $_SESSION['old_post']);

        require __DIR__ . '/../views/users/create.php';
    }

    private function handleUserCreatePost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect('/admin/users/create');
            return;
        }

        $userManager = new UserManager();
        $result = $userManager->create($_POST);

        if ($result['success']) {
            $_SESSION['flash_success'] = 'New user has been created successfully.';
            $this->redirect('/admin/users');
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Failed to create user.';
            $_SESSION['old_post'] = $_POST;
            $this->redirect('/admin/users/create');
        }
    }

    private function renderUserEditView(array $user): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $userManager = new UserManager();
        $targetUser = $userManager->getById($id);

        if (!$targetUser) {
            $_SESSION['flash_error'] = 'User not found.';
            $this->redirect('/admin/users');
            return;
        }

        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        if (!empty($_SESSION['old_post']) && is_array($_SESSION['old_post']) && (int)($_SESSION['old_post']['id'] ?? 0) === $id) {
            $old = $_SESSION['old_post'];
            unset($_SESSION['old_post']);
            foreach (PortalAccessFields::fromPost($old) as $key => $value) {
                $targetUser[$key] = $value;
            }
        }

        require __DIR__ . '/../views/users/edit.php';
    }

    private function handleUserEditPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect('/admin/users/edit?id=' . (int)($_POST['id'] ?? 0));
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $userManager = new UserManager();
        $result = $userManager->update($id, $_POST);

        if ($result['success']) {
            $_SESSION['flash_success'] = 'User profile updated successfully.';
            $this->redirect('/admin/users/edit?id=' . $id);
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Failed to update user.';
            $_SESSION['old_post'] = $_POST;
            $this->redirect('/admin/users/edit?id=' . $id);
        }
    }

    private function renderUserDetailView(array $user): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $userManager = new UserManager();
        $targetUser = $userManager->getById($id);

        if (!$targetUser) {
            $_SESSION['flash_error'] = 'User not found.';
            $this->redirect('/admin/users');
            return;
        }

        require __DIR__ . '/../views/users/view.php';
    }

    private function handleUserDeletePost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/users');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $userManager = new UserManager();
        $userManager->delete($id);

        $_SESSION['flash_success'] = 'User deleted successfully.';
        $this->redirect('/admin/users');
    }

    private function renderPaymentTypesIndexView(array $user): void
    {
        $manager = new PaymentTypeManager();
        $search = sanitize_query_string($_GET['search'] ?? '', 100);
        $paymentTypes = $manager->getAll($search);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/settings/payment-types/index.php';
    }

    private function renderPaymentTypeCreateView(array $user): void
    {
        $error = $_SESSION['flash_error'] ?? null;
        $old = $_SESSION['old_post'] ?? [];
        unset($_SESSION['flash_error'], $_SESSION['old_post']);

        require __DIR__ . '/../views/settings/payment-types/create.php';
    }

    private function handlePaymentTypeCreatePost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect('/admin/settings/payment-types/create');
            return;
        }

        $manager = new PaymentTypeManager();
        $result = $manager->create($_POST);

        if ($result['success']) {
            $_SESSION['flash_success'] = 'Payment type created successfully.';
            $this->redirect('/admin/settings/payment-types');
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Failed to create payment type.';
            $_SESSION['old_post'] = $_POST;
            $this->redirect('/admin/settings/payment-types/create');
        }
    }

    private function renderPaymentTypeEditView(array $user): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $manager = new PaymentTypeManager();
        $paymentType = $manager->getById($id);

        if (!$paymentType) {
            $_SESSION['flash_error'] = 'Payment type not found.';
            $this->redirect('/admin/settings/payment-types');
            return;
        }

        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);

        require __DIR__ . '/../views/settings/payment-types/edit.php';
    }

    private function handlePaymentTypeEditPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token. Please try again.';
            $this->redirect('/admin/settings/payment-types');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $manager = new PaymentTypeManager();
        $result = $manager->update($id, $_POST);

        if ($result['success']) {
            $_SESSION['flash_success'] = 'Payment type updated successfully.';
            $this->redirect('/admin/settings/payment-types');
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Failed to update payment type.';
            $this->redirect('/admin/settings/payment-types/edit?id=' . $id);
        }
    }

    private function handlePaymentTypeDeletePost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/settings/payment-types');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $manager = new PaymentTypeManager();
        if ($manager->delete($id)) {
            $_SESSION['flash_success'] = 'Payment type deleted successfully.';
        } else {
            $_SESSION['flash_error'] = 'Payment type not found or could not be deleted.';
        }

        $this->redirect('/admin/settings/payment-types');
    }

    private function renderOrdersIndexView(array $user): void
    {
        $manager = new OrderManager();
        $filters = [
            'search'            => sanitize_query_string($_GET['search'] ?? ''),
            'status_normalized' => sanitize_enum($_GET['status'] ?? '', ['created', 'pending_gateway', 'success', 'failed', 'cancelled']),
            'payment_name'      => sanitize_query_string($_GET['payment_name'] ?? '', 100),
            'merchant_user_id'  => max(0, (int)($_GET['merchant_user_id'] ?? 0)),
            'link_given'        => sanitize_enum($_GET['link_given'] ?? '', ['0', '1']),
            'refund_requested'  => sanitize_enum($_GET['refund_requested'] ?? '', ['0', '1']),
            'date_from'         => sanitize_date_input($_GET['date_from'] ?? ''),
            'date_to'           => sanitize_date_input($_GET['date_to'] ?? ''),
        ];

        $page = max(1, min(500, (int)($_GET['page'] ?? 1)));
        $result = $manager->getAll($filters, $page, 25);
        $stats = $manager->getStats($filters);
        $paymentNames = $manager->getDistinctPaymentNames();
        $merchantOptions = $manager->getMerchantFilterOptions();

        $orders = $result['items'];
        $pagination = $result;

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/orders/index.php';
    }

    private function renderOrderDetailView(array $user): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $manager = new OrderManager();
        $order = $manager->getById($id);

        if (!$order) {
            $_SESSION['flash_error'] = 'Order not found.';
            $this->redirect('/admin/orders');
            return;
        }

        $callbackLogs = $manager->getMerchantCallbackLogs($id);

        require __DIR__ . '/../views/orders/view.php';
    }

    private function renderGatewaySettingsView(array $user): void
    {
        $gatewaySettings = (new GatewaySettingsManager())->get();
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/settings/gateway.php';
    }

    private function handleGatewaySettingsPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/settings/gateway');
            return;
        }

        $manager = new GatewaySettingsManager();
        $result = $manager->save($_POST);
        if ($result['success']) {
            $_SESSION['flash_success'] = 'PayFast gateway settings saved.';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Could not save settings.';
        }
        $this->redirect('/admin/settings/gateway');
    }

    private function renderEmailSettingsView(array $user): void
    {
        $gatewaySettings = (new GatewaySettingsManager())->get();
        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/settings/email.php';
    }

    private function handleEmailSettingsPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/settings/email');
            return;
        }

        $manager = new GatewaySettingsManager();
        $result = $manager->saveSmtp($_POST);
        if ($result['success']) {
            $_SESSION['flash_success'] = 'SMTP settings saved.';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Could not save SMTP settings.';
        }
        $this->redirect('/admin/settings/email');
    }

    private function handleEmailSettingsTestPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/settings/email');
            return;
        }

        $manager = new GatewaySettingsManager();
        $result = $manager->sendSmtpTest(
            trim((string)($_POST['test_email'] ?? '')),
            (string)($_POST['test_template'] ?? 'customer')
        );
        if ($result['success']) {
            $_SESSION['flash_success'] = $result['message'] ?? 'Test emails sent. Check the inbox (and spam folder).';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Test email failed.';
        }
        $this->redirect('/admin/settings/email');
    }

    private function isPaymentCustomerRoute(string $uri): bool
    {
        if ($uri === '/payment/return' || $uri === '/payment/return/poll' || $uri === '/payfast/ipn') {
            return true;
        }

        return (bool)preg_match('#^/checkout/[a-f0-9]{64}$#', $uri);
    }

    private function handleCheckoutPage(string $token): void
    {
        header('Content-Type: text/html; charset=utf-8');

        $service = new CheckoutService();
        $session = $service->getCheckoutSessionByToken($token);
        if (!$session) {
            render_payment_message(404, 'Checkout not found', 'This payment link is invalid. Create a new payment from your merchant site or test page.');
            return;
        }
        $shopUrl = $service->merchantShopUrlFromSession($session);
        if (!empty($session['used_at'])) {
            render_payment_message(410, 'Link already used', 'This checkout was already opened once. Start a new payment to get a fresh link.', $shopUrl);
            return;
        }
        if (empty($session['checkout_not_expired'])) {
            render_payment_message(
                410,
                'Link expired',
                'Checkout links last 30 minutes. Go back and create a new payment.',
                $shopUrl
            );
            return;
        }

        try {
            $formParams = $service->buildPayfastFormParams($session);
            $cfg = (new GatewaySettingsManager())->getPayfastRuntimeConfig();
            $postUrl = (new PayFastClient())->postTransactionUrl($cfg);
        } catch (\Throwable $e) {
            render_payment_message(503, 'Gateway not ready', 'Payments are not configured yet. Contact support.', $shopUrl);
            return;
        }

        $service->markCheckoutUsed($token, (int)$session['order_id']);

        require __DIR__ . '/../views/payment/checkout.php';
    }

    private function handlePaymentReturnPage(): void
    {
        header('Content-Type: text/html; charset=utf-8');
        $handler = new PayFastCallbackHandler();
        $result = $handler->handleBrowserReturn();
        $order = $result['order'];
        if ($order === []) {
            render_payment_message(404, 'Payment not found', 'We could not match this return URL to an order.');
            return;
        }
        $redirectUrl = $result['redirect_url'];
        $homeUrl = $result['home_url'];
        $display = $result['display'] ?? 'pending';
        $awaitingIpn = !empty($result['awaiting_ipn']);
        $pollBasketId = $result['basket_id'] ?? null;

        require __DIR__ . '/../views/payment/success.php';
    }

    private function handlePaymentReturnPoll(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $basketId = trim((string)($_GET['basket_id'] ?? ''));
        $result = (new PayFastCallbackHandler())->pollBrowserReturnStatus($basketId);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    private function handleAdminResendCallbackPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid security token.';
            $this->redirect('/admin/orders');
            return;
        }
        $orderId = (int)($_POST['order_id'] ?? 0);
        $dispatcher = new MerchantCallbackDispatcher();
        $dispatcher->beginManualResendWindow($orderId);
        $result = $dispatcher->dispatchForOrder($orderId, 'manual');
        $redirect = '/admin/orders/view?id=' . $orderId;
        if ($result['success']) {
            $_SESSION['flash_success'] = !empty($result['skipped'])
                ? 'Merchant callback skipped (no URL configured).'
                : 'Merchant callback sent.';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Callback failed.';
        }
        $this->redirect($redirect);
    }

    private function handleAdminResendPaymentEmailsPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid security token.';
            $this->redirect('/admin/orders');
            return;
        }
        $orderId = (int) ($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $_SESSION['flash_error'] = 'Invalid order.';
            $this->redirect('/admin/orders');
            return;
        }
        $order = (new OrderManager())->getById($orderId);
        if (!$order) {
            $_SESSION['flash_error'] = 'Order not found.';
            $this->redirect('/admin/orders');
            return;
        }
        if ((string) ($order['status_normalized'] ?? '') !== 'success') {
            $_SESSION['flash_error'] = 'Payment emails can only be resent for successful payments.';
            $this->redirect('/admin/orders/view?id=' . $orderId);
            return;
        }
        (new PaymentSuccessEmailService())->sendIfEligible($orderId, 'manual');
        $_SESSION['flash_success'] = 'Payment email job run (sends only missing customer or merchant messages).';
        $this->redirect('/admin/orders/view?id=' . $orderId);
    }

    private function renderPaymentFeeSelectorView(array $user): void
    {
        $orderManager = new OrderManager();
        $paymentTypeManager = new PaymentTypeManager();
        $paymentTypes = $paymentTypeManager->getAll();

        $filters = ['search' => sanitize_query_string($_GET['search'] ?? '')];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = $orderManager->getPendingPaymentFeeOrders($filters, $page, 25);

        $orders = $result['items'];
        $pagination = $result;
        $pendingCount = $result['total'];

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/orders/payment-fees.php';
    }

    private function handlePaymentFeeApplyPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/orders/payment-fees');
            return;
        }

        $orderManager = new OrderManager();
        $action = (string)($_POST['action'] ?? 'single');

        if ($action === 'bulk') {
            $bulkTypeId = (int)($_POST['bulk_payment_type_id'] ?? 0);
            $orderIds = $_POST['order_ids'] ?? [];
            if (!is_array($orderIds) || $bulkTypeId <= 0) {
                $_SESSION['flash_error'] = 'Select orders and a payment type for bulk apply.';
                $this->redirect('/admin/orders/payment-fees');
                return;
            }
            $map = [];
            foreach ($orderIds as $oid) {
                $map[(int)$oid] = $bulkTypeId;
            }
            $result = $orderManager->applyPaymentFeeBulk($map);
            if ($result['success'] > 0) {
                $_SESSION['flash_success'] = $result['success'] . ' order(s) updated with payment fee.';
            }
            if ($result['failed'] > 0) {
                $_SESSION['flash_error'] = ($result['failed']) . ' order(s) could not be updated.';
            }
        } elseif ($action === 'multi') {
            $assignments = $_POST['assignments'] ?? [];
            if (!is_array($assignments)) {
                $_SESSION['flash_error'] = 'No assignments received.';
                $this->redirect('/admin/orders/payment-fees');
                return;
            }
            $map = [];
            foreach ($assignments as $orderId => $typeId) {
                $oid = (int)$orderId;
                $tid = (int)$typeId;
                if ($oid > 0 && $tid > 0) {
                    $map[$oid] = $tid;
                }
            }
            if ($map === []) {
                $_SESSION['flash_error'] = 'Choose a payment type for each order you want to update.';
                $this->redirect('/admin/orders/payment-fees');
                return;
            }
            $result = $orderManager->applyPaymentFeeBulk($map);
            $_SESSION['flash_success'] = $result['success'] . ' order(s) updated with payment fee.';
            if ($result['failed'] > 0) {
                $_SESSION['flash_error'] = $result['failed'] . ' order(s) failed.';
            }
        } else {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $paymentTypeId = (int)($_POST['payment_type_id'] ?? 0);
            $applyResult = $orderManager->applyPaymentFee($orderId, $paymentTypeId);
            if ($applyResult['success']) {
                $_SESSION['flash_success'] = 'Fee applied: ' . number_format((float)($applyResult['fee'] ?? 0), 2) . ' PKR.';
            } else {
                $_SESSION['flash_error'] = $applyResult['error'] ?? 'Failed to apply fee.';
            }
        }

        $this->redirect('/admin/orders/payment-fees');
    }

    private function renderManualOrderUpdateView(array $user): void
    {
        $orderManager = new OrderManager();
        $paymentTypeManager = new PaymentTypeManager();
        $paymentTypes = $paymentTypeManager->getAll();

        $lookup = sanitize_query_string($_GET['lookup'] ?? '', 120);
        $order = $lookup !== '' ? $orderManager->findOrderByLookup($lookup) : null;
        $lookupNotFound = $lookup !== '' && $order === null;

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/orders/manual-update.php';
    }

    private function renderCallbackTestView(array $user): void
    {
        $orderManager = new OrderManager();
        $lookup = sanitize_query_string($_GET['lookup'] ?? '', 120);
        $order = null;
        $merchant = null;
        $callbackLogs = [];
        $lookupNotFound = false;

        if ($lookup !== '') {
            $order = $orderManager->findOrderByLookup($lookup);
            $lookupNotFound = $order === null;
            if ($order !== null) {
                $callbackLogs = $orderManager->getMerchantCallbackLogs((int) $order['id']);
                $merchantUserId = (int) ($order['merchant_user_id'] ?? 0);
                if ($merchantUserId > 0) {
                    $merchant = (new UserManager())->getById($merchantUserId);
                }
            }
        }

        $lastDispatch = $_SESSION['callback_test_last'] ?? null;
        unset($_SESSION['callback_test_last']);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/orders/callback-test.php';
    }

    private function handleCallbackTestPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        $lookup = sanitize_query_string($_POST['lookup'] ?? '', 120);
        $redirect = '/admin/orders/callback-test' . ($lookup !== '' ? '?lookup=' . urlencode($lookup) : '');

        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect($redirect);
            return;
        }

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $action = sanitize_enum((string) ($_POST['action'] ?? ''), ['send_callback', 'send_emails']);

        if ($orderId <= 0 || $action === '') {
            $_SESSION['flash_error'] = 'Invalid request.';
            $this->redirect($redirect);
            return;
        }

        $order = (new OrderManager())->getById($orderId);
        if (!$order) {
            $_SESSION['flash_error'] = 'Order not found.';
            $this->redirect($redirect);
            return;
        }

        if ($action === 'send_emails') {
            if ((string) ($order['status_normalized'] ?? '') !== 'success') {
                $_SESSION['flash_error'] = 'Payment emails can only be resent for successful payments.';
                $this->redirect($redirect);
                return;
            }
            (new PaymentSuccessEmailService())->sendIfEligible($orderId, 'manual');
            $_SESSION['flash_success'] = 'Payment email job run (sends only missing customer or merchant messages).';
            $this->redirect($redirect);
            return;
        }

        $status = (string) ($order['status_normalized'] ?? '');
        if (!in_array($status, ['success', 'failed'], true)) {
            $_SESSION['flash_error'] = 'Merchant callback requires final status success or failed in the database.';
            $this->redirect($redirect);
            return;
        }

        $dispatcher = new MerchantCallbackDispatcher();
        $dispatcher->beginManualResendWindow($orderId);
        $result = $dispatcher->dispatchForOrder($orderId, 'manual');
        $_SESSION['callback_test_last'] = $result;

        if ($result['success']) {
            $_SESSION['flash_success'] = !empty($result['skipped'])
                ? 'Merchant callback skipped (no URL configured).'
                : 'Merchant callback sent.';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Callback failed.';
        }

        $this->redirect($redirect);
    }

    private function handleManualOrderUpdatePost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/orders/manual-update');
            return;
        }

        $orderManager = new OrderManager();
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = sanitize_enum(
            (string)($_POST['new_status'] ?? ''),
            ['success', 'failed', 'pending_gateway', 'cancelled', 'created']
        );
        $paymentTypeId = (int)($_POST['payment_type_id'] ?? 0);
        $lookup = sanitize_query_string($_POST['lookup'] ?? '', 120);

        if ($orderId <= 0) {
            $_SESSION['flash_error'] = 'Invalid order.';
            $this->redirect('/admin/orders/manual-update' . ($lookup !== '' ? '?lookup=' . urlencode($lookup) : ''));
            return;
        }

        $order = $orderManager->getById($orderId);
        if (!$order) {
            $_SESSION['flash_error'] = 'Order not found.';
            $this->redirect('/admin/orders/manual-update');
            return;
        }

        $current = (string)($order['status_normalized'] ?? '');
        $messages = [];
        $feeApplied = (int)($order['payment_fee_applied'] ?? 0) === 1;

        if ($newStatus === 'success' && $current !== 'success' && !$feeApplied && $paymentTypeId <= 0) {
            $_SESSION['flash_error'] = 'Select a payment type when marking the order as success.';
            $this->redirect('/admin/orders/manual-update?lookup=' . urlencode($lookup !== '' ? $lookup : (string)$orderId));
            return;
        }

        if ($newStatus !== '' && $newStatus !== $current) {
            $statusResult = $orderManager->manualUpdateStatus($orderId, $newStatus);
            if (!$statusResult['success']) {
                $_SESSION['flash_error'] = $statusResult['error'] ?? 'Could not update status.';
                $this->redirect('/admin/orders/manual-update?lookup=' . urlencode($lookup !== '' ? $lookup : (string)$orderId));
                return;
            }
            $messages[] = 'Status updated to ' . str_replace('_', ' ', $newStatus) . '.';
            $order = $orderManager->getById($orderId) ?? $order;
            $feeApplied = (int)($order['payment_fee_applied'] ?? 0) === 1;
        }

        $effectiveStatus = (string)($order['status_normalized'] ?? '');

        if ($paymentTypeId > 0 && !$feeApplied) {
            if ($effectiveStatus !== 'success') {
                $_SESSION['flash_error'] = 'Payment fee can only be applied when the order status is success.';
                if ($messages !== []) {
                    $_SESSION['flash_success'] = implode(' ', $messages);
                }
                $this->redirect('/admin/orders/manual-update?lookup=' . urlencode($lookup !== '' ? $lookup : (string)$orderId));
                return;
            }
            $feeResult = $orderManager->applyPaymentFee($orderId, $paymentTypeId);
            if ($feeResult['success']) {
                $messages[] = 'Payment fee applied (' . number_format((float)($feeResult['fee'] ?? 0), 2) . ' PKR). Order is ready for settlement queue.';
            } else {
                $_SESSION['flash_error'] = $feeResult['error'] ?? 'Could not apply payment fee.';
                if ($messages !== []) {
                    $_SESSION['flash_success'] = implode(' ', $messages);
                }
                $this->redirect('/admin/orders/manual-update?lookup=' . urlencode($lookup !== '' ? $lookup : (string)$orderId));
                return;
            }
        }

        if ($messages === []) {
            $_SESSION['flash_error'] = 'Nothing to update. Change status or apply a payment fee.';
        } else {
            $_SESSION['flash_success'] = implode(' ', $messages);
        }

        $this->redirect('/admin/orders/manual-update?lookup=' . urlencode($lookup !== '' ? $lookup : (string)$orderId));
    }

    private function renderSettlementsPendingView(array $user): void
    {
        $settlementManager = new SettlementManager();
        $orderManager = new OrderManager();

        $merchantFilter = (int)($_GET['merchant_user_id'] ?? 0);
        $merchantFilter = $merchantFilter > 0 ? $merchantFilter : null;

        $basketListRaw = sanitize_basket_list_input($_GET['basket_list'] ?? '');
        if ($basketListRaw === '') {
            $legacySearch = sanitize_basket_list_input($_GET['search'] ?? '', 2000);
            if ($legacySearch !== '') {
                $basketListRaw = $legacySearch;
            }
        }

        $hub = $settlementManager->getSettlementHubData($merchantFilter, $basketListRaw);
        $merchantOptions = $orderManager->getMerchantFilterOptions();
        $summary = $settlementManager->getSummary($merchantFilter !== null ? ['merchant_user_id' => $merchantFilter] : []);

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/orders/settlements-pending.php';
    }

    private function renderSettlementsStatementsView(array $user): void
    {
        $settlementManager = new SettlementManager();
        $orderManager = new OrderManager();

        $merchantUserId = (int)($_GET['merchant_user_id'] ?? 0);
        $filters = [
            'search' => sanitize_query_string($_GET['search'] ?? ''),
            'merchant_user_id' => $merchantUserId > 0 ? $merchantUserId : '',
        ];
        $page = max(1, min(500, (int)($_GET['page'] ?? 1)));
        $result = $settlementManager->getStatements($filters, $page, 25);

        $orders = $result['items'];
        $pagination = $result;
        $merchantOptions = $orderManager->getMerchantFilterOptions();

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/orders/settlements-statements.php';
    }

    private function handleSettlementRecordPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/settlements/pending');
            return;
        }

        $settlementManager = new SettlementManager();
        $postedMerchantId = (int)($_POST['merchant_user_id'] ?? 0);

        $payload = [
            'settlement_date' => (string)($_POST['settlement_date'] ?? ''),
            'paid_by_account_title' => (string)($_POST['paid_by_account_title'] ?? ''),
            'paid_by_account_number' => (string)($_POST['paid_by_account_number'] ?? ''),
            'settlement_transaction_id' => (string)($_POST['settlement_transaction_id'] ?? ''),
        ];

        $orderIds = $_POST['order_ids'] ?? [];
        if (!is_array($orderIds) || $orderIds === []) {
            $_SESSION['flash_error'] = 'Select at least one basket for this merchant payout.';
            $this->redirect($postedMerchantId > 0 ? '/admin/settlements/pending?merchant_user_id=' . $postedMerchantId : '/admin/settlements/pending');
            return;
        }

        $result = $settlementManager->recordBulk(array_map('intval', $orderIds), $payload);
        if (!empty($result['error'])) {
            $_SESSION['flash_error'] = $result['error'];
        }
        if (($result['success'] ?? 0) > 0) {
            $_SESSION['flash_success'] = $result['success'] . ' basket(s) settled — each saved with its own net amount.';
        }
        if (($result['failed'] ?? 0) > 0 && empty($result['error'])) {
            $_SESSION['flash_error'] = ($result['failed']) . ' basket(s) could not be settled (may already be settled). Refresh the page.';
        }

        $qs = [];
        if ($postedMerchantId > 0) {
            $qs['merchant_user_id'] = $postedMerchantId;
        }
        $list = trim((string)($_POST['basket_list_context'] ?? ''));
        if ($list !== '') {
            $qs['basket_list'] = $list;
        }

        $this->redirect('/admin/settlements/pending' . ($qs === [] ? '' : '?' . http_build_query($qs)));
    }

    private function renderRefundsIndexView(array $user): void
    {
        $manager = new RefundManager();
        $status = sanitize_enum($_GET['status'] ?? '', ['pending', 'approved', 'rejected', 'all']);
        $filters = [
            'search' => sanitize_query_string($_GET['search'] ?? ''),
            'refund_status' => $status === 'all' ? '' : ($status !== '' ? $status : 'pending'),
        ];

        $page = max(1, min(500, (int)($_GET['page'] ?? 1)));
        $result = $manager->getAdminQueue(['search' => $filters['search'], 'refund_status' => $filters['refund_status']], $page, 25);
        $orders = $result['items'];
        $pagination = $result;
        $pendingCount = $manager->countPending();

        $success = $_SESSION['flash_success'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require __DIR__ . '/../views/refunds/index.php';
    }

    private function handleRefundApprovePost(): void
    {
        $this->handleRefundResolvePost('approve');
    }

    private function handleRefundRejectPost(): void
    {
        $this->handleRefundResolvePost('reject');
    }

    private function handleRefundResolvePost(string $action): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            $_SESSION['flash_error'] = 'Invalid or expired security token.';
            $this->redirect('/admin/refunds');
            return;
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $_SESSION['flash_error'] = 'Invalid order.';
            $this->redirect('/admin/refunds');
            return;
        }

        $manager = new RefundManager();
        $result = $action === 'approve' ? $manager->approve($orderId) : $manager->reject($orderId);
        if (!empty($result['success'])) {
            $_SESSION['flash_success'] = $action === 'approve'
                ? 'Refund approved. Order removed from settlement queue.'
                : 'Refund request rejected.';
        } else {
            $_SESSION['flash_error'] = $result['error'] ?? 'Action failed.';
        }

        $this->redirect('/admin/refunds');
    }

    private function render404View(): void
    {
        require __DIR__ . '/../views/layout/404.php';
    }

    private function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}
