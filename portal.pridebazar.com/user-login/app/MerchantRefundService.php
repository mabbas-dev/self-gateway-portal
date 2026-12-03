<?php

declare(strict_types=1);

namespace UserApp;

use App\RefundManager;

class MerchantRefundService
{
    private RefundManager $refunds;
    private MerchantOrderService $orders;

    public function __construct()
    {
        $this->refunds = new RefundManager();
        $this->orders = new MerchantOrderService();
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function submitRequest(int $orderId, int $merchantUserId, string $reason): array
    {
        $order = $this->orders->getOrderForMerchant($orderId, $merchantUserId);
        if ($order === null) {
            return ['success' => false, 'error' => 'Order not found.'];
        }

        return $this->refunds->requestRefund($orderId, $merchantUserId, $reason);
    }
}