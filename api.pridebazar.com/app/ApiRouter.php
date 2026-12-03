<?php
/**
 * API host only — payments, PayFast IPN/return, checkout (no admin/portal).
 */
declare(strict_types=1);

namespace App;

class ApiRouter
{
    private RateLimiter $rateLimiter;

    public function __construct()
    {
        $this->rateLimiter = new RateLimiter();
    }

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

        $ip = get_client_ip();
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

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

        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Not found'], JSON_UNESCAPED_UNICODE);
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
            render_payment_message(404, 'Checkout not found', 'This payment link is invalid. Create a new payment from your merchant site.');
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

        try {
            ReturnVisitorCapture::recordForOrder((int)$session['order_id'], 'checkout');
        } catch (\Throwable) {
            // Never block checkout redirect.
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
}