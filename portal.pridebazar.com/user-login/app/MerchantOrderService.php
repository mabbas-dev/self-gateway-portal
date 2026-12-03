<?php

declare(strict_types=1);

namespace UserApp;

use App\Database;
use App\OrderManager;
use App\RefundManager;
use PDO;

class MerchantOrderService
{
    private OrderManager $orders;
    private RefundManager $refunds;
    private PDO $db;

    public function __construct()
    {
        $this->orders = new OrderManager();
        $this->refunds = new RefundManager();
        $this->db = Database::getConnection();
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function scopeFilters(int $merchantUserId, array $extra = []): array
    {
        return array_merge(['merchant_user_id_exact' => $merchantUserId], $extra);
    }

    public function ownsOrder(array $order, int $merchantUserId): bool
    {
        return (int)($order['merchant_user_id'] ?? 0) === $merchantUserId;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrderForMerchant(int $orderId, int $merchantUserId): ?array
    {
        $order = $this->orders->getById($orderId);
        if (!$order || !$this->ownsOrder($order, $merchantUserId)) {
            return null;
        }

        return $this->sanitizeOrderRow($order);
    }

    /**
     * Full important fields for order detail modal (merchant-owned orders only).
     *
     * @return array<string, mixed>|null
     */
    public function getOrderDetailForMerchant(int $orderId, int $merchantUserId): ?array
    {
        $order = $this->orders->getById($orderId);
        if (!$order || !$this->ownsOrder($order, $merchantUserId)) {
            return null;
        }

        $detail = $this->sanitizeOrderRow($order);
        unset($detail['basket_id'], $detail['merchant_reference_id']);
        $extraKeys = [
            'client_order_id', 'link_given', 'transaction_status',
            'payfast_ipn_received_at', 'payfast_ipn_verified',
            'merchant_callback_status', 'merchant_callback_attempts',
            'merchant_callback_last_at', 'merchant_callback_last_error', 'merchant_callback_next_retry_at',
            'payee_name', 'payee_email', 'payee_phone', 'customer_name', 'email_address', 'mobile_no',
            'transaction_currency', 'discounted_amount', 'payment_type_fee_percent',
            'settlement_transaction_id',
            'transaction_id', 'payer_paid_through', 'issuer_name', 'payer_bank', 'customer_account',
            'err_code', 'err_msg', 'bill_number', 'order_date', 'masked_pan', 'authorization_code',
            'is_international',
        ];
        foreach ($extraKeys as $key) {
            if (array_key_exists($key, $order)) {
                $detail[$key] = $order[$key];
            }
        }
        if (array_key_exists('id', $order)) {
            $detail['id'] = $order['id'];
        }
        if (empty($detail['customer_first_name']) && !empty($order['customer_name'])) {
            $detail['customer_first_name'] = (string)$order['customer_name'];
        }

        return $detail;
    }

    /**
     * @return array{items: array, total: int, page: int, per_page: int, pages: int}
     */
    public function listOrders(int $merchantUserId, array $filters, int $page = 1, int $perPage = 25): array
    {
        $f = $this->scopeFilters($merchantUserId, [
            'search'            => $filters['search'] ?? '',
            'status_normalized' => $filters['status_normalized'] ?? '',
            'date_from'         => $filters['date_from'] ?? '',
            'date_to'           => $filters['date_to'] ?? '',
        ]);
        $result = $this->orders->getAll($f, $page, $perPage);
        $result['items'] = array_map(fn (array $row): array => $this->sanitizeOrderRow($row), $result['items']);

        return $result;
    }

    /**
     * @return array{items: array, total: int, page: int, per_page: int, pages: int}
     */
    public function listSettlements(int $merchantUserId, array $filters, int $page = 1, int $perPage = 25): array
    {
        $f = $this->scopeFilters($merchantUserId, [
            'search'            => $filters['search'] ?? '',
            'settlement_status' => 'settled',
            'date_from'         => $filters['date_from'] ?? '',
            'date_to'           => $filters['date_to'] ?? '',
        ]);
        $result = $this->orders->getAll($f, $page, $perPage);
        $result['items'] = array_map(fn (array $row): array => $this->sanitizeOrderRow($row), $result['items']);

        return $result;
    }

    /**
     * @return array{items: array, total: int, page: int, per_page: int, pages: int}
     */
    public function listRefunds(int $merchantUserId, array $filters, int $page = 1, int $perPage = 25): array
    {
        $status = trim((string)($filters['refund_status'] ?? ''));
        $f = $this->scopeFilters($merchantUserId, ['search' => $filters['search'] ?? '']);
        if ($status !== '' && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $f['refund_status'] = $status;
        } else {
            $f['refund_status_in'] = ['pending', 'approved', 'rejected'];
        }
        $result = $this->orders->getAll($f, $page, $perPage);
        $result['items'] = array_map(fn (array $row): array => $this->sanitizeOrderRow($row), $result['items']);

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRefundableOrders(int $merchantUserId, string $search = ''): array
    {
        $f = $this->scopeFilters($merchantUserId, [
            'status_normalized' => 'success',
            'search'            => $search,
        ]);
        $result = $this->orders->getAll($f, 1, 200);
        $out = [];
        foreach ($result['items'] as $row) {
            if (!$this->refunds->isEligibleForRefundRequest($row)) {
                continue;
            }
            $sanitized = $this->sanitizeOrderRow($row);
            $sanitized['hours_left'] = $this->hoursLeftInRefundWindow($row);
            $out[] = $sanitized;
        }

        return $out;
    }

    /**
     * @return array{
     *   success: int, failed: int, success_rate: float, sales_30d: float,
     *   pending_settlement: int, pending_refund: int, recent: array<int, array<string, mixed>>
     * }
     */
    public function getDashboardMetrics(int $merchantUserId, int $salesDays = 30): array
    {
        $from = date('Y-m-d', strtotime('-' . max(1, $salesDays) . ' days'));
        $periodScope = $this->scopeFilters($merchantUserId, ['date_from' => $from]);
        $periodStats = $this->orders->getStats($periodScope);
        $success = (int)($periodStats['success'] ?? 0);
        $failed = (int)($periodStats['failed'] ?? 0);
        $decided = $success + $failed;
        $rate = $decided > 0 ? round(($success / $decided) * 100, 1) : 0.0;

        $successPeriodStats = $this->orders->getStats($this->scopeFilters($merchantUserId, [
            'date_from' => $from,
            'status_normalized' => 'success',
        ]));
        $sales = (float)($successPeriodStats['volume_merchant'] ?? $successPeriodStats['volume_amount'] ?? 0);

        $pendingSettlement = $this->countPendingSettlement($merchantUserId);
        $pendingRefund = $this->countPendingRefund($merchantUserId);

        $recentResult = $this->orders->getAll($this->scopeFilters($merchantUserId), 1, 8);
        $recent = array_map(fn (array $row): array => $this->sanitizeOrderRow($row), $recentResult['items']);

        return [
            'success'            => $success,
            'failed'             => $failed,
            'success_rate'       => $rate,
            'sales_30d'          => round($sales, 2),
            'period_days'        => $salesDays,
            'pending_settlement' => $pendingSettlement,
            'pending_refund'     => $pendingRefund,
            'recent'             => $recent,
        ];
    }

    /**
     * Payout batches for merchant UI (grouped by admin payout transaction).
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, pages: int}
     */
    public function listSettlementBatches(int $merchantUserId, string $search = '', int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));

        $params = [':mid' => $merchantUserId];
        $searchClause = '';
        if ($search !== '') {
            $searchClause = ' AND basket_id LIKE :search';
            $params[':search'] = '%' . addcslashes($search, '%_\\') . '%';
        }

        $groupBy = "COALESCE(NULLIF(settlement_transaction_id, ''), CONCAT('legacy-', DATE_FORMAT(settlement_date, '%Y%m%d%H%i%s'))), settlement_date";

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM (
                SELECT 1 FROM orders
                WHERE merchant_user_id = :mid
                  AND settlement_status = 'settled'
                  AND settlement_date IS NOT NULL
                  {$searchClause}
                GROUP BY {$groupBy}
            ) batch_count"
        );
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $pages = $total > 0 ? (int)ceil($total / $perPage) : 1;
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            "SELECT
                COALESCE(NULLIF(settlement_transaction_id, ''), CONCAT('legacy-', DATE_FORMAT(settlement_date, '%Y%m%d%H%i'))) AS payout_key,
                MIN(settlement_date) AS settlement_date,
                COUNT(*) AS order_count,
                COALESCE(SUM(amount_settled), 0) AS net_paid
             FROM orders
             WHERE merchant_user_id = :mid
               AND settlement_status = 'settled'
               AND settlement_date IS NOT NULL
               {$searchClause}
             GROUP BY {$groupBy}
             ORDER BY settlement_date DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $payoutKey = (string)($row['payout_key'] ?? '');
            $settledAt = (string)($row['settlement_date'] ?? '');
            $batchId = 'PAY-' . strtoupper(substr(hash('sha256', $payoutKey . '|' . $merchantUserId . '|' . $settledAt), 0, 8));
            $out[] = [
                'batch_id'        => $batchId,
                'order_count'     => (int)($row['order_count'] ?? 0),
                'net_paid'        => round((float)($row['net_paid'] ?? 0), 2),
                'settled_at'      => $settledAt,
                'settled_display' => self::formatDisplayDate($settledAt),
            ];
        }

        return [
            'items'    => $out,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $pages,
        ];
    }

    public static function formatDisplayDate(?string $datetime): string
    {
        $datetime = trim((string)($datetime ?? ''));
        if ($datetime === '') {
            return '—';
        }
        $ts = strtotime($datetime);

        return $ts !== false ? date('M j, Y g:i A', $ts) : $datetime;
    }

    public static function channelLabel(array $order): string
    {
        if ((int)($order['payment_fee_applied'] ?? 0) === 1) {
            $name = trim((string)($order['payment_type_name'] ?? ''));
            if ($name !== '') {
                return $name;
            }
        }
        if (($order['status_normalized'] ?? '') === 'success') {
            return 'Pending';
        }

        return '—';
    }

    /**
     * @return array{label: string, class: string}
     */
    public static function refundStatusBadge(string $status): array
    {
        $status = strtolower(trim($status));

        return match ($status) {
            'approved' => ['label' => 'Approved', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'pending'  => ['label' => 'Pending', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'rejected' => ['label' => 'Rejected', 'class' => 'bg-rose-50 text-rose-800 border-rose-200'],
            default    => ['label' => ucfirst($status ?: 'None'), 'class' => 'bg-slate-50 text-slate-600 border-slate-200'],
        };
    }

    /**
     * @return array{label: string, class: string}
     */
    public static function paymentStatusBadge(string $status): array
    {
        $status = strtolower(trim(str_replace(' ', '_', $status)));

        return match ($status) {
            'success'          => ['label' => 'Success', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'failed'           => ['label' => 'Failed', 'class' => 'bg-rose-50 text-rose-800 border-rose-200'],
            'pending_gateway'  => ['label' => 'Pending', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'created'          => ['label' => 'Created', 'class' => 'bg-slate-50 text-slate-700 border-slate-200'],
            'cancelled'        => ['label' => 'Cancelled', 'class' => 'bg-slate-50 text-slate-600 border-slate-200'],
            default            => ['label' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'bg-slate-50 text-slate-600 border-slate-200'],
        };
    }

    /**
     * @return array{label: string, class: string}
     */
    public static function pipelineBadge(string $pipeline): array
    {
        return match ($pipeline) {
            'Refund approved'      => ['label' => $pipeline, 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'Refund pending'       => ['label' => $pipeline, 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'Paid out'             => ['label' => $pipeline, 'class' => 'bg-sky-50 text-sky-800 border-sky-200'],
            'Awaiting payout'      => ['label' => $pipeline, 'class' => 'bg-indigo-50 text-indigo-800 border-indigo-200'],
            'Fee processed'        => ['label' => $pipeline, 'class' => 'bg-violet-50 text-violet-800 border-violet-200'],
            'Payment successful'   => ['label' => $pipeline, 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            default                => [
                'label' => $pipeline,
                'class' => str_contains(strtolower($pipeline), 'fail')
                    ? 'bg-rose-50 text-rose-800 border-rose-200'
                    : 'bg-slate-50 text-slate-700 border-slate-200',
            ],
        };
    }

    /**
     * @return array{label: string, class: string}
     */
    public static function channelBadge(array $order): array
    {
        $label = self::channelLabel($order);
        if ($label === 'Pending') {
            return ['label' => 'Pending', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'];
        }
        if ($label === '—') {
            return ['label' => '—', 'class' => 'bg-slate-50 text-slate-500 border-slate-200'];
        }

        return ['label' => $label, 'class' => 'bg-slate-50 text-slate-800 border-slate-200'];
    }

    public static function pipelineLabel(array $order): string
    {
        $refund = (string)($order['refund_status'] ?? 'none');
        if (in_array($refund, ['pending', 'approved'], true)) {
            return $refund === 'approved' ? 'Refund approved' : 'Refund pending';
        }
        if (($order['settlement_status'] ?? '') === 'settled') {
            return 'Paid out';
        }
        if ((int)($order['payment_fee_applied'] ?? 0) === 1 && ($order['settlement_status'] ?? '') === 'pending') {
            return 'Awaiting payout';
        }
        if ((int)($order['payment_fee_applied'] ?? 0) === 1) {
            return 'Fee processed';
        }
        if (($order['status_normalized'] ?? '') === 'success') {
            return 'Payment successful';
        }

        return ucfirst(str_replace('_', ' ', (string)($order['status_normalized'] ?? 'unknown')));
    }

    private function countPendingSettlement(int $merchantUserId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE merchant_user_id = :mid
               AND settlement_status = 'pending'
               AND payment_fee_applied = 1
               AND status_normalized = 'success'
               AND refund_status IN ('none', 'rejected')"
        );
        $stmt->execute([':mid' => $merchantUserId]);

        return (int)$stmt->fetchColumn();
    }

    private function countPendingRefund(int $merchantUserId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders WHERE merchant_user_id = :mid AND refund_status = 'pending'"
        );
        $stmt->execute([':mid' => $merchantUserId]);

        return (int)$stmt->fetchColumn();
    }

    private function hoursLeftInRefundWindow(array $order): float
    {
        $anchor = RefundManager::paymentAnchorTime($order);
        if ($anchor === null) {
            return 0.0;
        }
        $ends = $anchor + RefundManager::WINDOW_HOURS * 3600;
        $left = $ends - time();

        return $left > 0 ? round($left / 3600, 1) : 0.0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function sanitizeOrderRow(array $row): array
    {
        $keys = [
            'id', 'client_order_id', 'basket_id', 'payment_datetime', 'created_at', 'amount', 'merchant_amount',
            'transaction_amount', 'payment_name', 'status_normalized', 'settlement_status',
            'refund_status', 'refund_reason', 'refund_requested_at', 'refund_resolved_at',
            'payment_fee_applied', 'payment_type_name', 'all_transaction_fee', 'amount_settled', 'settlement_date',
            'customer_first_name',
            'return_visitor_ip', 'return_visitor_country_code', 'return_visitor_captured_at', 'return_visitor_meta',
        ];
        $out = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                $out[$key] = $row[$key];
            }
        }
        $out['pipeline'] = self::pipelineLabel($row);
        $out['channel_label'] = self::channelLabel($row);
        $dt = (string)($out['payment_datetime'] ?? $out['created_at'] ?? '');
        $out['payment_date_display'] = self::formatDisplayDate($dt);
        $out['refund_requested_display'] = self::formatDisplayDate((string)($out['refund_requested_at'] ?? ''));
        $out['refund_resolved_display'] = self::formatDisplayDate((string)($out['refund_resolved_at'] ?? ''));
        $amt = (float)($out['merchant_amount'] ?? $out['amount'] ?? $out['transaction_amount'] ?? 0);
        $out['display_amount'] = round($amt, 2);

        return $out;
    }
}