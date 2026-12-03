<?php
/**
 * Merchant settlement queue & statements (payout to merchants after successful orders)
 */

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class SettlementManager
{
    private PDO $db;
    private OrderManager $orders;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orders = new OrderManager();
    }

    public static function grossAmount(array $order): float
    {
        return (float)($order['merchant_amount'] ?? $order['amount'] ?? $order['transaction_amount'] ?? 0);
    }

    public static function feeAmount(array $order): float
    {
        return (float)($order['all_transaction_fee'] ?? 0);
    }

    public static function netPayable(array $order): float
    {
        $net = self::grossAmount($order) - self::feeAmount($order);

        return round(max(0, $net), 2);
    }

    /** Resolve merchant user id when order FK is null (use snapshot email/name). */
    private function merchantUserIdForOrder(array $order): int
    {
        $mid = (int)($order['merchant_user_id'] ?? 0);
        if ($mid > 0) {
            return $mid;
        }

        static $emailMap = null;
        if ($emailMap === null) {
            $emailMap = [];
            $rows = $this->db->query('SELECT id, LOWER(email) AS email FROM users')->fetchAll();
            foreach ($rows as $u) {
                if (!empty($u['email'])) {
                    $emailMap[(string)$u['email']] = (int)$u['id'];
                }
            }
        }

        $email = strtolower(trim((string)($order['merchant_email'] ?? '')));
        if ($email !== '' && isset($emailMap[$email])) {
            return $emailMap[$email];
        }

        return -1;
    }

    public function findByBasketId(string $basketId): ?array
    {
        $basketId = trim($basketId);
        if ($basketId === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT * FROM orders WHERE basket_id = :b OR merchant_reference_id = :b LIMIT 1'
        );
        $stmt->execute([':b' => $basketId]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array<int, string>
     */
    public static function parseBasketList(string $raw): array
    {
        $raw = str_replace(["\r\n", "\r", "\n", "\t", ';'], ',', $raw);
        $parts = preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($parts)) {
            return [];
        }
        $out = [];
        foreach ($parts as $p) {
            $p = trim((string)$p);
            if ($p !== '' && strlen($p) <= 64) {
                $out[] = $p;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param array<int, string> $basketIds
     * @return array<int, array<string, mixed>>
     */
    public function findOrdersByBasketIds(array $basketIds): array
    {
        $basketIds = array_values(array_unique(array_filter(array_map('trim', $basketIds))));
        if ($basketIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($basketIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT * FROM orders WHERE basket_id IN ({$placeholders}) OR merchant_reference_id IN ({$placeholders})"
        );
        $stmt->execute(array_merge($basketIds, $basketIds));
        $rows = $stmt->fetchAll();

        $byToken = [];
        foreach ($rows as $row) {
            $bid = (string)($row['basket_id'] ?? '');
            $ref = (string)($row['merchant_reference_id'] ?? '');
            foreach ($basketIds as $token) {
                if ($token === $bid || $token === $ref) {
                    $byToken[$token] = $row;
                }
            }
        }

        return $byToken;
    }

    /**
     * VIP hub: all pending grouped by merchant, or paste-list mode.
     *
     * @return array{
     *   mode: string,
     *   basket_tokens: array<int, string>,
     *   not_found: array<int, string>,
     *   issues: array{settled: array, not_pending: array, no_fee: array, not_success: array},
     *   groups: array<int, array<string, mixed>>,
     *   queue_total_net: float
     * }
     */
    public function getSettlementHubData(?int $merchantFilter, string $basketListRaw): array
    {
        $tokens = self::parseBasketList($basketListRaw);
        if ($tokens !== []) {
            return $this->buildHubFromBasketList($tokens, $merchantFilter);
        }

        return $this->buildHubFromAllPending($merchantFilter);
    }

    /**
     * @param array<int, string> $tokens
     * @return array<string, mixed>
     */
    private function buildHubFromBasketList(array $tokens, ?int $merchantFilter): array
    {
        $byToken = $this->findOrdersByBasketIds($tokens);
        $notFound = [];
        foreach ($tokens as $t) {
            if (!isset($byToken[$t])) {
                $notFound[] = $t;
            }
        }

        $issues = ['settled' => [], 'not_pending' => [], 'no_fee' => [], 'not_success' => []];
        $pendingByMerchant = [];

        foreach ($tokens as $token) {
            if (!isset($byToken[$token])) {
                continue;
            }
            $o = $byToken[$token];
            $mid = $this->merchantUserIdForOrder($o);
            if ($merchantFilter !== null && $merchantFilter > 0 && $mid !== $merchantFilter) {
                continue;
            }

            $row = [
                'token' => $token,
                'basket_id' => $o['basket_id'] ?? $token,
                'order' => $o,
                'selectable' => false,
                'reason' => '',
            ];

            if (($o['status_normalized'] ?? '') !== 'success') {
                $issues['not_success'][] = $token;
                $row['reason'] = 'Not successful';
            } elseif ((int)($o['payment_fee_applied'] ?? 0) !== 1) {
                $issues['no_fee'][] = $token;
                $row['reason'] = 'Fee not applied';
            } elseif (($o['settlement_status'] ?? '') === 'settled') {
                $issues['settled'][] = $token;
                $row['reason'] = 'Already settled';
            } elseif (($o['settlement_status'] ?? '') !== 'pending') {
                $issues['not_pending'][] = $token;
                $row['reason'] = 'Not in pending queue';
            } else {
                $row['selectable'] = true;
                if ($mid <= 0) {
                    $mid = -1;
                }
                $pendingByMerchant[$mid][] = $row;
            }
        }

        $groups = $this->finalizeMerchantGroups($pendingByMerchant);

        return [
            'mode'            => 'paste',
            'basket_tokens'   => $tokens,
            'not_found'       => $notFound,
            'issues'          => $issues,
            'groups'          => $groups,
            'queue_total_net' => $this->sumGroupsNet($groups),
        ];
    }

    /** @return array<string, mixed> */
    private function buildHubFromAllPending(?int $merchantFilter): array
    {
        $filters = [
            'status_normalized'   => 'success',
            'payment_fee_applied' => '1',
            'settlement_status'   => 'pending',
            'refund_status_in'    => ['none', 'rejected'],
        ];
        if ($merchantFilter !== null && $merchantFilter > 0) {
            $filters['merchant_user_id'] = $merchantFilter;
        }

        $result = $this->orders->getAll($filters, 1, 2500);
        $pendingByMerchant = [];

        foreach ($result['items'] as $o) {
            $mid = $this->merchantUserIdForOrder($o);
            if ($mid <= 0) {
                $mid = -1;
            }
            $pendingByMerchant[$mid][] = [
                'token'      => (string)($o['basket_id'] ?? $o['merchant_reference_id'] ?? ''),
                'basket_id'  => $o['basket_id'] ?? '—',
                'order'      => $o,
                'selectable' => true,
                'reason'     => '',
            ];
        }

        $groups = $this->finalizeMerchantGroups($pendingByMerchant);

        return [
            'mode'            => 'queue',
            'basket_tokens'   => [],
            'not_found'       => [],
            'issues'          => ['settled' => [], 'not_pending' => [], 'no_fee' => [], 'not_success' => []],
            'groups'          => $groups,
            'queue_total_net' => $this->sumGroupsNet($groups),
        ];
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $pendingByMerchant
     * @return array<int, array<string, mixed>>
     */
    private function finalizeMerchantGroups(array $pendingByMerchant): array
    {
        $pendingByMerchant = $this->mergeMerchantGroupKeys($pendingByMerchant);
        $userManager = new UserManager();
        $groups = [];
        ksort($pendingByMerchant);

        foreach ($pendingByMerchant as $mid => $rows) {
            $merchantUser = ($mid > 0) ? $userManager->getById($mid) : null;
            $gross = 0.0;
            $fee = 0.0;
            $net = 0.0;
            foreach ($rows as $r) {
                $o = $r['order'];
                $gross += self::grossAmount($o);
                $fee += self::feeAmount($o);
                $net += self::netPayable($o);
            }

            $groups[] = [
                'merchant_user_id' => $mid > 0 ? $mid : null,
                'merchant_name'    => (string)($merchantUser['name'] ?? $rows[0]['order']['merchant_name'] ?? 'Unknown merchant'),
                'merchant_email'   => $merchantUser['email'] ?? $rows[0]['order']['merchant_email'] ?? null,
                'bank_name'        => $merchantUser['bank_name'] ?? null,
                'account_title'    => $merchantUser['account_title'] ?? null,
                'account_number'   => $merchantUser['account_number'] ?? null,
                'rows'             => $rows,
                'count'            => count($rows),
                'gross'            => round($gross, 2),
                'fee'              => round($fee, 2),
                'net'              => round($net, 2),
            ];
        }

        return $groups;
    }

    /**
     * Merge orphan buckets (mid -1) into a real user when email/name matches an existing group.
     *
     * @param array<int, array<int, array<string, mixed>>> $pendingByMerchant
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function mergeMerchantGroupKeys(array $pendingByMerchant): array
    {
        if (!isset($pendingByMerchant[-1]) || $pendingByMerchant[-1] === []) {
            return $pendingByMerchant;
        }

        $emailToMid = [];
        foreach ($pendingByMerchant as $mid => $rows) {
            if ($mid <= 0) {
                continue;
            }
            $sample = $rows[0]['order'] ?? [];
            $email = strtolower(trim((string)($sample['merchant_email'] ?? '')));
            if ($email !== '') {
                $emailToMid[$email] = $mid;
            }
        }

        $orphan = $pendingByMerchant[-1];
        unset($pendingByMerchant[-1]);
        $stillOrphan = [];

        foreach ($orphan as $row) {
            $email = strtolower(trim((string)($row['order']['merchant_email'] ?? '')));
            $target = ($email !== '' && isset($emailToMid[$email])) ? $emailToMid[$email] : -1;
            if ($target > 0) {
                $pendingByMerchant[$target][] = $row;
            } else {
                $stillOrphan[] = $row;
            }
        }

        if ($stillOrphan !== []) {
            $pendingByMerchant[-1] = $stillOrphan;
        }

        return $pendingByMerchant;
    }

    /**
     * @param array<int, array<string, mixed>> $groups
     */
    private function sumGroupsNet(array $groups): float
    {
        $t = 0.0;
        foreach ($groups as $g) {
            $t += (float)($g['net'] ?? 0);
        }

        return round($t, 2);
    }

    /**
     * @return array{items: array, total: int, page: int, per_page: int, pages: int}
     */
    public function getPending(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $filters['status_normalized'] = 'success';
        $filters['payment_fee_applied'] = '1';
        $filters['settlement_status'] = 'pending';
        $filters['refund_status_in'] = ['none', 'rejected'];

        return $this->orders->getAll($filters, $page, $perPage);
    }

    /**
     * @return array{items: array, total: int, page: int, per_page: int, pages: int}
     */
    public function getStatements(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $filters['settlement_status'] = 'settled';

        return $this->orders->getAll($filters, $page, $perPage);
    }

    /**
     * Merchants with at least one pending settlement (for merchant picker).
     *
     * @return array<int, array{merchant_user_id: int|null, merchant_name: string, merchant_email: string|null, pending_count: int, pending_gross: float, pending_fee: float, pending_net: float}>
     */
    public function getPendingMerchantSummaries(): array
    {
        $stmt = $this->db->query(
            "SELECT merchant_user_id, MAX(merchant_name) AS merchant_name, MAX(merchant_email) AS merchant_email,
                COUNT(*) AS pending_count,
                COALESCE(SUM(COALESCE(merchant_amount, amount, transaction_amount, 0)), 0) AS pending_gross,
                COALESCE(SUM(COALESCE(all_transaction_fee, 0)), 0) AS pending_fee
             FROM orders
             WHERE settlement_status = 'pending' AND payment_fee_applied = 1 AND status_normalized = 'success'
               AND refund_status IN ('none', 'rejected')
             GROUP BY merchant_user_id
             ORDER BY merchant_name ASC"
        );
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $gross = (float)$row['pending_gross'];
            $fee = (float)$row['pending_fee'];
            $out[] = [
                'merchant_user_id' => $row['merchant_user_id'] !== null ? (int)$row['merchant_user_id'] : null,
                'merchant_name'    => (string)($row['merchant_name'] ?: 'Unknown merchant'),
                'merchant_email'   => $row['merchant_email'] !== null ? (string)$row['merchant_email'] : null,
                'pending_count'    => (int)$row['pending_count'],
                'pending_gross'    => round($gross, 2),
                'pending_fee'      => round($fee, 2),
                'pending_net'      => round(max(0, $gross - $fee), 2),
            ];
        }

        return $out;
    }

    /**
     * All pending orders for one merchant (no pagination split — typical batch size).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPendingOrdersForMerchant(?int $merchantUserId, string $search = ''): array
    {
        $filters = [
            'status_normalized'    => 'success',
            'payment_fee_applied'  => '1',
            'settlement_status'    => 'pending',
            'refund_status_in'     => ['none', 'rejected'],
            'search'               => $search,
        ];
        if ($merchantUserId === null || $merchantUserId <= 0) {
            return [];
        }
        $filters['merchant_user_id'] = $merchantUserId;

        $result = $this->orders->getAll($filters, 1, 500);

        return $result['items'];
    }

    /**
     * @param array<int> $orderIds
     * @return array{valid: bool, error?: string, merchant_user_id?: int|null, baskets?: array<int, string>}
     */
    public function validateBulkSettlement(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static fn (int $id): bool => $id > 0)));
        if ($orderIds === []) {
            return ['valid' => false, 'error' => 'Select at least one basket to settle.'];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, merchant_user_id, merchant_name, basket_id, settlement_status,
                    payment_fee_applied, status_normalized, refund_status
             FROM orders WHERE id IN ({$placeholders})"
        );
        $stmt->execute($orderIds);
        $rows = $stmt->fetchAll();

        if (count($rows) !== count($orderIds)) {
            return ['valid' => false, 'error' => 'One or more selected orders no longer exist. Refresh and try again.'];
        }

        $merchantKeys = [];
        $blocked = [];
        foreach ($rows as $row) {
            if (($row['status_normalized'] ?? '') !== 'success') {
                $blocked[] = ($row['basket_id'] ?? '#' . $row['id']) . ' (not successful)';
                continue;
            }
            if ((int)($row['payment_fee_applied'] ?? 0) !== 1) {
                $blocked[] = ($row['basket_id'] ?? '#' . $row['id']) . ' (fee not applied)';
                continue;
            }
            if (($row['settlement_status'] ?? '') === 'settled') {
                $blocked[] = ($row['basket_id'] ?? '#' . $row['id']) . ' (already settled)';
                continue;
            }
            if (($row['settlement_status'] ?? '') !== 'pending') {
                $blocked[] = ($row['basket_id'] ?? '#' . $row['id']) . ' (not in pending queue)';
                continue;
            }
            if (!in_array($row['refund_status'] ?? 'none', ['none', 'rejected'], true)) {
                $blocked[] = ($row['basket_id'] ?? '#' . $row['id']) . ' (refund pending or approved)';
                continue;
            }
            $mid = $row['merchant_user_id'];
            $merchantKeys[] = $mid === null || $mid === '' ? 'null' : (string)(int)$mid;
        }

        if ($blocked !== []) {
            return [
                'valid'   => false,
                'error'   => 'Cannot settle: ' . implode('; ', array_slice($blocked, 0, 5))
                    . (count($blocked) > 5 ? '…' : ''),
                'baskets' => $blocked,
            ];
        }

        if (count(array_unique($merchantKeys)) > 1) {
            return [
                'valid' => false,
                'error' => 'One payout can only cover a single merchant. Open one merchant, select their baskets, then record payout.',
            ];
        }

        $merchantUserId = $rows[0]['merchant_user_id'];

        return [
            'valid'             => true,
            'merchant_user_id'  => $merchantUserId !== null && $merchantUserId !== '' ? (int)$merchantUserId : null,
        ];
    }

    /**
     * @return array{pending_count: int, pending_net: float, settled_count: int, settled_total: float}
     */
    public function getSummary(array $filters = []): array
    {
        $merchantUserId = (int)($filters['merchant_user_id'] ?? 0);
        $params = [];
        $merchantClause = '';
        if ($merchantUserId > 0) {
            $merchantClause = ' AND merchant_user_id = :mid';
            $params[':mid'] = $merchantUserId;
        }

        $sql = "SELECT
            SUM(CASE WHEN settlement_status = 'pending' AND payment_fee_applied = 1 AND status_normalized = 'success' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN settlement_status = 'settled' THEN 1 ELSE 0 END) AS settled_count,
            COALESCE(SUM(CASE WHEN settlement_status = 'settled' THEN amount_settled ELSE 0 END), 0) AS settled_total
            FROM orders WHERE 1=1 {$merchantClause}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        $pendingNet = 0.0;
        $pStmt = $this->db->prepare(
            "SELECT id FROM orders WHERE settlement_status = 'pending' AND payment_fee_applied = 1
             AND status_normalized = 'success' {$merchantClause}"
        );
        $pStmt->execute($params);
        while ($idRow = $pStmt->fetch()) {
            $o = $this->orders->getById((int)$idRow['id']);
            if ($o) {
                $pendingNet += self::netPayable($o);
            }
        }

        return [
            'pending_count'  => (int)($row['pending_count'] ?? 0),
            'pending_net'    => round($pendingNet, 2),
            'settled_count'  => (int)($row['settled_count'] ?? 0),
            'settled_total'  => (float)($row['settled_total'] ?? 0),
        ];
    }

    /**
     * @param array{
     *   settlement_date: string,
     *   paid_by_account_title: string,
     *   paid_by_account_number: string,
     *   settlement_transaction_id: string,
     *   amount_settled?: float|null
     * } $data
     * @return array{success: bool, error?: string}
     */
    public function recordSettlement(int $orderId, array $data): array
    {
        $order = $this->orders->getById($orderId);
        if (!$order) {
            return ['success' => false, 'error' => 'Order not found.'];
        }
        if (($order['status_normalized'] ?? '') !== 'success') {
            return ['success' => false, 'error' => 'Only successful orders can be settled.'];
        }
        if ((int)($order['payment_fee_applied'] ?? 0) !== 1) {
            return ['success' => false, 'error' => 'Apply payment fee before settlement.'];
        }
        if (($order['settlement_status'] ?? 'none') === 'settled') {
            $bid = $order['basket_id'] ?? ('#' . $orderId);

            return ['success' => false, 'error' => 'Basket ' . $bid . ' is already settled — payout cannot be recorded again.'];
        }

        $title = trim((string)($data['paid_by_account_title'] ?? ''));
        $acctNo = trim((string)($data['paid_by_account_number'] ?? ''));
        $txnId = trim((string)($data['settlement_transaction_id'] ?? ''));
        $settleDate = trim((string)($data['settlement_date'] ?? ''));

        if ($title === '' || $acctNo === '' || $txnId === '' || $settleDate === '') {
            return ['success' => false, 'error' => 'Settlement date, account title, account number, and transaction ID are required.'];
        }

        $ts = strtotime($settleDate);
        if ($ts === false) {
            return ['success' => false, 'error' => 'Invalid settlement date.'];
        }

        $amountSettled = isset($data['amount_settled']) && $data['amount_settled'] !== ''
            ? round((float)$data['amount_settled'], 2)
            : self::netPayable($order);

        try {
            $stmt = $this->db->prepare(
                'UPDATE orders SET
                    settlement_status = \'settled\',
                    settlement_date = :settlement_date,
                    amount_settled = :amount_settled,
                    paid_by_account_title = :paid_by_account_title,
                    paid_by_account_number = :paid_by_account_number,
                    settlement_transaction_id = :settlement_transaction_id,
                    updated_at = NOW()
                 WHERE id = :id AND settlement_status = \'pending\''
            );
            $stmt->execute([
                ':settlement_date'            => date('Y-m-d H:i:s', $ts),
                ':amount_settled'             => $amountSettled,
                ':paid_by_account_title'      => $title,
                ':paid_by_account_number'     => $acctNo,
                ':settlement_transaction_id'  => $txnId,
                ':id'                         => $orderId,
            ]);

            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'error' => 'Basket could not be settled — it may already be paid. Refresh the page.'];
            }

            return ['success' => true];
        } catch (PDOException $e) {
            error_log('Settlement error: ' . $e->getMessage());

            return ['success' => false, 'error' => 'Database error while recording settlement.'];
        }
    }

    /**
     * @param array<int> $orderIds
     * @return array{success: int, failed: int}
     */
    /**
     * @param array<int> $orderIds
     * @return array{success: int, failed: int, error?: string, merchant_user_id?: int|null}
     */
    public function recordBulk(array $orderIds, array $data): array
    {
        $validation = $this->validateBulkSettlement($orderIds);
        if (!$validation['valid']) {
            return [
                'success' => 0,
                'failed'  => count($orderIds),
                'error'   => $validation['error'] ?? 'Settlement validation failed.',
            ];
        }

        $ok = 0;
        $fail = 0;
        foreach ($orderIds as $oid) {
            $result = $this->recordSettlement((int)$oid, $data);
            if ($result['success']) {
                $ok++;
            } else {
                $fail++;
            }
        }

        return [
            'success'           => $ok,
            'failed'            => $fail,
            'merchant_user_id'  => $validation['merchant_user_id'] ?? null,
        ];
    }

    /** Mark order as pending settlement when fee is applied */
    public function markPendingSettlement(int $orderId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE orders SET settlement_status = 'pending' WHERE id = :id AND payment_fee_applied = 1 AND settlement_status = 'none'"
        );
        $stmt->execute([':id' => $orderId]);
    }
}