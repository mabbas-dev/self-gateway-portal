<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Platform-wide admin dashboard metrics (mirrors merchant dashboard, all merchants).
 */
final class AdminDashboardService
{
    private PDO $db;
    private OrderManager $orders;
    private SettlementManager $settlements;
    private RefundManager $refunds;
    private GatewaySettingsManager $gateway;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orders = new OrderManager();
        $this->settlements = new SettlementManager();
        $this->refunds = new RefundManager();
        $this->gateway = new GatewaySettingsManager();
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetrics(int $periodDays = 30): array
    {
        $periodDays = max(1, min(365, $periodDays));
        $from = date('Y-m-d', strtotime('-' . $periodDays . ' days'));
        $periodFilters = ['date_from' => $from];

        $periodStats = $this->orders->getStats($periodFilters);
        $success = (int)($periodStats['success'] ?? 0);
        $failed = (int)($periodStats['failed'] ?? 0);
        $pending = (int)($periodStats['pending'] ?? 0);
        $created = (int)($periodStats['created'] ?? 0);
        $decided = $success + $failed;
        $successRate = $decided > 0 ? round(($success / $decided) * 100, 1) : 0.0;
        $failRate = $decided > 0 ? round(($failed / $decided) * 100, 1) : 0.0;

        $successStats = $this->orders->getStats(array_merge($periodFilters, [
            'status_normalized' => 'success',
        ]));
        $sales30d = (float)($successStats['volume_amount'] ?? 0);
        $fees30d = (float)($periodStats['total_fees'] ?? 0);

        $settlement = $this->settlements->getSummary([]);
        $pendingRefund = $this->refunds->countPending();

        $merchantApproved = (int)$this->db->query(
            "SELECT COUNT(*) FROM users WHERE status = 'approved'"
        )->fetchColumn();
        $merchantSuspended = (int)$this->db->query(
            "SELECT COUNT(*) FROM users WHERE status = 'suspended'"
        )->fetchColumn();

        $callbackIssues = (int)$this->db->query(
            "SELECT COUNT(*) FROM orders
             WHERE status_normalized IN ('success','failed')
               AND merchant_callback_status IN ('pending','failed')"
        )->fetchColumn();

        $emailFailed = (int)$this->db->query(
            "SELECT COUNT(*) FROM orders WHERE payment_success_email_status = 'failed'"
        )->fetchColumn();

        $lifetime = $this->orders->getStats([]);

        $recentResult = $this->orders->getAll([], 1, 10);
        $recent = array_map([self::class, 'formatRecentRow'], $recentResult['items']);

        $topMerchants = $this->topMerchantsByVolume($from, 5);

        $settings = $this->gateway->get();

        return [
            'period_days'         => $periodDays,
            'success'             => $success,
            'failed'              => $failed,
            'pending'             => $pending,
            'created'             => $created,
            'success_rate'        => $successRate,
            'fail_rate'           => $failRate,
            'sales_30d'           => round($sales30d, 2),
            'fees_30d'            => round($fees30d, 2),
            'pending_settlement'  => (int)($settlement['pending_count'] ?? 0),
            'pending_settlement_net' => (float)($settlement['pending_net'] ?? 0),
            'settled_total'       => (float)($settlement['settled_total'] ?? 0),
            'pending_refund'      => $pendingRefund,
            'merchants_approved'  => $merchantApproved,
            'merchants_suspended' => $merchantSuspended,
            'callback_issues'     => $callbackIssues,
            'email_send_failed'   => $emailFailed,
            'orders_lifetime'     => (int)($lifetime['total'] ?? 0),
            'success_lifetime'    => (int)($lifetime['success'] ?? 0),
            'gateway_configured'  => $this->gateway->isConfigured(),
            'smtp_enabled'        => $this->gateway->isSmtpEnabled(),
            'recent'              => $recent,
            'top_merchants'       => $topMerchants,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function formatRecentRow(array $row): array
    {
        $merchant = trim((string)($row['merchant_brand_name'] ?? ''));
        if ($merchant === '') {
            $merchant = trim((string)($row['merchant_name'] ?? ''));
        }
        if ($merchant === '') {
            $merchant = '—';
        }

        $amount = (float)($row['amount'] ?? $row['transaction_amount'] ?? 0);
        $dt = $row['payment_datetime'] ?? $row['created_at'] ?? null;
        $displayDate = '—';
        if ($dt !== null && $dt !== '') {
            $ts = strtotime((string)$dt);
            $displayDate = $ts !== false ? date('M j, Y g:i A', $ts) : (string)$dt;
        }

        return [
            'id'              => (int)($row['id'] ?? 0),
            'merchant_label'  => $merchant,
            'client_order_id' => (string)($row['client_order_id'] ?? $row['basket_id'] ?? '—'),
            'payment_date_display' => $displayDate,
            'display_amount'  => $amount,
            'status_normalized' => (string)($row['status_normalized'] ?? 'created'),
        ];
    }

    /**
     * @return list<array{merchant_user_id: int, label: string, orders: int, volume: float}>
     */
    private function topMerchantsByVolume(string $dateFrom, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = $this->db->prepare(
            "SELECT
                merchant_user_id,
                MAX(NULLIF(merchant_brand_name, '')) AS brand_name,
                MAX(NULLIF(merchant_name, '')) AS merchant_name,
                COUNT(*) AS order_count,
                COALESCE(SUM(amount), 0) AS volume
             FROM orders
             WHERE status_normalized = 'success'
               AND merchant_user_id IS NOT NULL
               AND DATE(COALESCE(payment_datetime, created_at)) >= :from
             GROUP BY merchant_user_id
             ORDER BY volume DESC
             LIMIT {$limit}"
        );
        $stmt->execute([':from' => $dateFrom]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $label = trim((string)($row['brand_name'] ?? ''));
            if ($label === '') {
                $label = trim((string)($row['merchant_name'] ?? ''));
            }
            if ($label === '') {
                $label = 'Merchant #' . (int)($row['merchant_user_id'] ?? 0);
            }
            $out[] = [
                'merchant_user_id' => (int)($row['merchant_user_id'] ?? 0),
                'label'            => $label,
                'orders'           => (int)($row['order_count'] ?? 0),
                'volume'           => round((float)($row['volume'] ?? 0), 2),
            ];
        }

        return $out;
    }
}