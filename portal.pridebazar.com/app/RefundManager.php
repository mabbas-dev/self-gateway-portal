<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class RefundManager
{
    public const WINDOW_HOURS = 48;

    private PDO $db;
    private OrderManager $orders;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orders = new OrderManager();
    }

    public static function paymentAnchorTime(array $order): ?int
    {
        $dt = $order['payment_datetime'] ?? null;
        if ($dt !== null && $dt !== '') {
            $ts = strtotime((string)$dt);

            return $ts !== false ? $ts : null;
        }
        $created = $order['created_at'] ?? null;
        if ($created !== null && $created !== '') {
            $ts = strtotime((string)$created);

            return $ts !== false ? $ts : null;
        }

        return null;
    }

    public function isEligibleForRefundRequest(array $order): bool
    {
        if (($order['status_normalized'] ?? '') !== 'success') {
            return false;
        }
        if (($order['settlement_status'] ?? 'none') === 'settled') {
            return false;
        }
        if (!in_array($order['refund_status'] ?? 'none', ['none', 'rejected'], true)) {
            return false;
        }
        $anchor = self::paymentAnchorTime($order);
        if ($anchor === null) {
            return false;
        }

        return (time() - $anchor) <= self::WINDOW_HOURS * 3600;
    }

  /**
     * @return array{success: bool, error?: string}
     */
    public function requestRefund(int $orderId, int $merchantUserId, string $reason): array
    {
        $order = $this->orders->getById($orderId);
        if (!$order) {
            return ['success' => false, 'error' => 'Order not found.'];
        }
        if ((int)($order['merchant_user_id'] ?? 0) !== $merchantUserId) {
            return ['success' => false, 'error' => 'Access denied.'];
        }
        if (!$this->isEligibleForRefundRequest($order)) {
            return ['success' => false, 'error' => 'This order is not eligible for refund (window, settlement, or status).'];
        }

        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'error' => 'Refund reason is required.'];
        }
        if (function_exists('sanitize_query_string')) {
            $reason = sanitize_query_string($reason, 500);
        }
        if (strlen($reason) < 10) {
            return ['success' => false, 'error' => 'Please provide a clearer reason (at least 10 characters).'];
        }

        try {
            $stmt = $this->db->prepare(
                "UPDATE orders SET
                    refund_status = 'pending',
                    refund_reason = :reason,
                    refund_requested = 1,
                    refund_requested_at = NOW(),
                    refund_resolved_at = NULL,
                    updated_at = NOW()
                 WHERE id = :id AND merchant_user_id = :mid
                   AND refund_status IN ('none', 'rejected')
                   AND settlement_status != 'settled'
                   AND status_normalized = 'success'"
            );
            $stmt->execute([
                ':reason' => $reason,
                ':id'     => $orderId,
                ':mid'    => $merchantUserId,
            ]);

            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'error' => 'Refund could not be submitted. Refresh and try again.'];
            }

            return ['success' => true];
        } catch (PDOException $e) {
            error_log('Refund request: ' . $e->getMessage());

            return ['success' => false, 'error' => 'Database error.'];
        }
    }

    /**
     * @return array{items: array, total: int, page: int, per_page: int, pages: int}
     */
    public function getAdminQueue(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $status = trim((string)($filters['refund_status'] ?? 'pending'));
        if (!in_array($status, ['none', 'pending', 'approved', 'rejected', ''], true)) {
            $status = 'pending';
        }
        $f = ['search' => $filters['search'] ?? ''];
        if ($status !== '') {
            $f['refund_status'] = $status;
        } else {
            $f['refund_status_in'] = ['pending', 'approved', 'rejected'];
        }

        return $this->orders->getAll($f, $page, $perPage);
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function approve(int $orderId): array
    {
        return $this->resolve($orderId, 'approved');
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function reject(int $orderId): array
    {
        return $this->resolve($orderId, 'rejected');
    }

    /**
     * @return array{success: bool, error?: string}
     */
    private function resolve(int $orderId, string $newStatus): array
    {
        if (!in_array($newStatus, ['approved', 'rejected'], true)) {
            return ['success' => false, 'error' => 'Invalid action.'];
        }

        try {
            $refundRequestedSql = $newStatus === 'approved'
                ? ', refund_requested = 1'
                : '';
            $stmt = $this->db->prepare(
                "UPDATE orders SET
                    refund_status = :status,
                    refund_resolved_at = NOW(),
                    updated_at = NOW()
                    {$refundRequestedSql}
                 WHERE id = :id AND refund_status = 'pending'"
            );
            $stmt->execute([':status' => $newStatus, ':id' => $orderId]);

            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'error' => 'Order is not pending refund or already processed.'];
            }

            return ['success' => true];
        } catch (PDOException $e) {
            error_log('Refund resolve: ' . $e->getMessage());

            return ['success' => false, 'error' => 'Database error.'];
        }
    }

    public function countPending(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM orders WHERE refund_status = 'pending'");

        return (int)$stmt->fetchColumn();
    }
}