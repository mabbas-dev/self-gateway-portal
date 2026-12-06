<?php
/**
 * Gateway orders — queries, stats, and callback mapping
 */

declare(strict_types=1);

namespace App;

use PDO;

class OrderManager
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * @return array{
     *   total: int, success: int, failed: int, pending: int, created: int,
     *   volume_amount: float, volume_merchant: float, total_fees: float,
     *   refund_requested: int, link_given: int, link_not_given: int
     * }
     */
    public function getStats(array $filters = []): array
    {
        [$where, $params] = $this->buildWhere($filters);

        $sql = "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status_normalized = 'success' THEN 1 ELSE 0 END) AS success,
            SUM(CASE WHEN status_normalized = 'failed' THEN 1 ELSE 0 END) AS failed,
            SUM(CASE WHEN status_normalized IN ('pending_gateway') THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status_normalized = 'created' THEN 1 ELSE 0 END) AS created,
            COALESCE(SUM(amount), 0) AS volume_amount,
            COALESCE(SUM(merchant_amount), 0) AS volume_merchant,
            COALESCE(SUM(all_transaction_fee), 0) AS total_fees,
            SUM(CASE WHEN refund_requested = 1 THEN 1 ELSE 0 END) AS refund_requested,
            SUM(CASE WHEN link_given = 1 THEN 1 ELSE 0 END) AS link_given,
            SUM(CASE WHEN link_given = 0 THEN 1 ELSE 0 END) AS link_not_given
            FROM orders WHERE {$where}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return [
            'total'            => (int)($row['total'] ?? 0),
            'success'          => (int)($row['success'] ?? 0),
            'failed'           => (int)($row['failed'] ?? 0),
            'pending'          => (int)($row['pending'] ?? 0),
            'created'          => (int)($row['created'] ?? 0),
            'volume_amount'    => (float)($row['volume_amount'] ?? 0),
            'volume_merchant'  => (float)($row['volume_merchant'] ?? 0),
            'total_fees'       => (float)($row['total_fees'] ?? 0),
            'refund_requested' => (int)($row['refund_requested'] ?? 0),
            'link_given'       => (int)($row['link_given'] ?? 0),
            'link_not_given'   => (int)($row['link_not_given'] ?? 0),
        ];
    }

    public function countAll(array $filters = []): int
    {
        [$where, $params] = $this->buildWhere($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE {$where}");
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, pages: int}
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $total = $this->countAll($filters);
        $pages = $total > 0 ? (int)ceil($total / $perPage) : 1;
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        [$where, $params] = $this->buildWhere($filters);
        $sql = "SELECT * FROM orders WHERE {$where} ORDER BY id DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'    => $stmt->fetchAll(),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $pages,
        ];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Resolve order by numeric id, basket id, merchant reference, or client order id.
     *
     * @return array<string, mixed>|null
     */
    public function findByMerchantClientOrderId(int $merchantUserId, string $clientOrderId): ?array
    {
        $clientOrderId = trim($clientOrderId);
        if ($merchantUserId <= 0 || $clientOrderId === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM orders WHERE merchant_user_id = :uid AND client_order_id = :cid LIMIT 1'
        );
        $stmt->execute([':uid' => $merchantUserId, ':cid' => $clientOrderId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByMerchantBasketId(int $merchantUserId, string $basketId): ?array
    {
        $basketId = trim($basketId);
        if ($merchantUserId <= 0 || $basketId === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM orders WHERE merchant_user_id = :uid AND basket_id = :bid LIMIT 1'
        );
        $stmt->execute([':uid' => $merchantUserId, ':bid' => $basketId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findOrderByLookup(string $lookup): ?array
    {
        $lookup = trim($lookup);
        if ($lookup === '') {
            return null;
        }

        if (ctype_digit($lookup)) {
            return $this->getById((int)$lookup);
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM orders
             WHERE basket_id = :basket
                OR merchant_reference_id = :merchant_ref
                OR client_order_id = :client_order
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([
            ':basket'       => $lookup,
            ':merchant_ref' => $lookup,
            ':client_order' => $lookup,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function expireStalePendingOrders(int $limit = 50): int
    {
        $limit = max(1, min(500, $limit));
        $this->reconcileStaleVerifiedOrders($limit);

        $stmt = $this->db->prepare(
            "SELECT id FROM orders
             WHERE status_normalized = 'pending_gateway'
               AND link_given = 1
               AND created_at <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
               AND COALESCE(payfast_ipn_verified, 0) = 0
               AND COALESCE(payfast_return_verified, 0) = 0
             ORDER BY created_at ASC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $orderIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $expired = 0;
        $callbacks = new MerchantCallbackDispatcher();

        foreach ($orderIds as $orderId) {
            $update = $this->db->prepare(
                "UPDATE orders SET status_normalized = 'failed',
                    err_msg = COALESCE(NULLIF(err_msg, ''), 'Payment timed out after 30 minutes without a verified PayFast result.'),
                    updated_at = NOW()
                 WHERE id = :id
                   AND status_normalized = 'pending_gateway'
                   AND link_given = 1
                   AND created_at <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                   AND COALESCE(payfast_ipn_verified, 0) = 0
                   AND COALESCE(payfast_return_verified, 0) = 0"
            );
            $update->execute([':id' => (int)$orderId]);
            if ($update->rowCount() !== 1) {
                continue;
            }

            $expired++;
            try {
                $callbacks->queueAfterPayment((int)$orderId);
            } catch (\Throwable $e) {
                error_log('queueAfterPayment after pending-order expiry failed for order ' . (int)$orderId . ': ' . $e->getMessage());
            }
        }

        return $expired;
    }

    /**
     * Recover old verified callbacks with the current status rules before expiring unpaid orders.
     */
    private function reconcileStaleVerifiedOrders(int $limit): void
    {
        $stmt = $this->db->prepare(
            "SELECT id, link_given, payfast_ipn_verified, payfast_ipn_raw_json,
                    payfast_return_verified, payfast_return_raw_json
             FROM orders
             WHERE status_normalized = 'pending_gateway'
               AND created_at <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
               AND (payfast_ipn_verified = 1 OR payfast_return_verified = 1)
             ORDER BY created_at ASC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll();

        foreach ($orders as $order) {
            $sources = [
                [
                    'channel' => 'ipn',
                    'verified' => (int)$order['payfast_ipn_verified'] === 1,
                    'raw' => $order['payfast_ipn_raw_json'],
                ],
                [
                    'channel' => 'return',
                    'verified' => (int)$order['payfast_return_verified'] === 1,
                    'raw' => $order['payfast_return_raw_json'],
                ],
            ];

            foreach ($sources as $source) {
                if (!$source['verified'] || !is_string($source['raw']) || $source['raw'] === '') {
                    continue;
                }

                $payload = json_decode($source['raw'], true);
                if (!is_array($payload)) {
                    continue;
                }

                $status = self::normalizeStatusFromCallback($payload, (int)$order['link_given']);
                if (!in_array($status, ['success', 'failed'], true)) {
                    continue;
                }

                if ($source['channel'] === 'ipn') {
                    $update = $this->db->prepare(
                        "UPDATE orders SET status_normalized = :status,
                            payfast_ipn_status = :channel_status,
                            payfast_status_updated_via = 'ipn',
                            raw_callback_json = :raw,
                            updated_at = NOW()
                         WHERE id = :id AND status_normalized = 'pending_gateway'
                           AND created_at <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                           AND payfast_ipn_verified = 1"
                    );
                } else {
                    $update = $this->db->prepare(
                        "UPDATE orders SET status_normalized = :status,
                            payfast_return_status = :channel_status,
                            payfast_status_updated_via = 'return',
                            raw_callback_json = :raw,
                            updated_at = NOW()
                         WHERE id = :id AND status_normalized = 'pending_gateway'
                           AND created_at <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                           AND payfast_return_verified = 1"
                    );
                }
                $update->execute([
                    ':status' => $status,
                    ':channel_status' => $status,
                    ':raw' => $source['raw'],
                    ':id' => (int)$order['id'],
                ]);
                if ($update->rowCount() !== 1) {
                    break;
                }

                try {
                    (new MerchantCallbackDispatcher())->queueAfterPayment((int)$order['id']);
                } catch (\Throwable $e) {
                    error_log('queueAfterPayment after verified-order recovery failed for order ' . (int)$order['id'] . ': ' . $e->getMessage());
                }
                if ($status === 'success') {
                    (new PaymentSuccessEmailService())->sendIfEligible((int)$order['id'], $source['channel']);
                }
                break;
            }
        }
    }

    /**
     * Admin manual status correction for stuck gateway orders.
     *
     * @return array{success: bool, error?: string}
     */
    public function manualUpdateStatus(int $orderId, string $newStatus): array
    {
        $allowedNew = ['success', 'failed', 'pending_gateway', 'cancelled', 'created'];
        if (!in_array($newStatus, $allowedNew, true)) {
            return ['success' => false, 'error' => 'Invalid status.'];
        }

        $order = $this->getById($orderId);
        if (!$order) {
            return ['success' => false, 'error' => 'Order not found.'];
        }

        $current = (string)($order['status_normalized'] ?? '');
        if ($current === $newStatus) {
            return ['success' => true];
        }

        $editableCurrent = ['failed', 'pending_gateway', 'created'];
        if (!in_array($current, $editableCurrent, true)) {
            return [
                'success' => false,
                'error' => 'Only failed, pending, or created orders can be manually reclassified (current: ' . $current . ').',
            ];
        }

        if (($order['settlement_status'] ?? 'none') === 'settled') {
            return ['success' => false, 'error' => 'Order is already settled; status cannot be changed.'];
        }

        if (in_array($order['refund_status'] ?? 'none', ['pending', 'approved'], true)) {
            return ['success' => false, 'error' => 'Order has an active or approved refund; status cannot be changed.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE orders SET status_normalized = :status, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute([':status' => $newStatus, ':id' => $orderId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'error' => 'No update was applied.'];
        }

        if (in_array($newStatus, ['success', 'failed'], true)) {
            try {
                (new MerchantCallbackDispatcher())->queueAfterPayment($orderId);
            } catch (\Throwable $e) {
                error_log('queueAfterPayment after manual status failed for order ' . $orderId . ': ' . $e->getMessage());
            }
        }

        return ['success' => true];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public function getDistinctPaymentNames(): array
    {
        $stmt = $this->db->query(
            "SELECT DISTINCT payment_name AS name FROM orders
             WHERE payment_name IS NOT NULL AND payment_name != '' ORDER BY payment_name"
        );
        $rows = $stmt->fetchAll();

        return array_map(static fn ($r) => ['name' => $r['name']], $rows);
    }

    /**
     * @return array<int, array{id: int, name: string, email: string}>
     */
    public function getMerchantFilterOptions(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT merchant_user_id AS id, merchant_name AS name, merchant_email AS email
             FROM orders WHERE merchant_user_id IS NOT NULL ORDER BY merchant_name'
        );

        return $stmt->fetchAll();
    }

    /**
     * Map PayFast-style payload to normalized status (phase 2 callback).
     */
    /**
     * PayFast often sends transaction fields inside meta_data JSON on browser return.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function enrichPayfastPayload(array $payload): array
    {
        $meta = $payload['meta_data'] ?? null;
        if (!is_string($meta) || trim($meta) === '') {
            return $payload;
        }
        $decoded = json_decode($meta, true);
        if (!is_array($decoded)) {
            return $payload;
        }
        $copyKeys = [
            'payment_datetime', 'transaction_status', 'payer_bank', 'customer_name',
            'customer_account', 'websocket_token_key', 'message_id', 'email_address',
            'mobile_no', 'masked_pan', 'authorization_code',
        ];
        foreach ($copyKeys as $key) {
            if ((!isset($payload[$key]) || $payload[$key] === '' || $payload[$key] === null) && isset($decoded[$key])) {
                $payload[$key] = $decoded[$key];
            }
        }

        return $payload;
    }

    public static function normalizeStatusFromCallback(array $payload, int $linkGiven = 1): string
    {
        $payload = self::enrichPayfastPayload($payload);
        $errCode = trim((string)($payload['err_code'] ?? ''));
        $txnStatus = strtoupper(trim((string)($payload['transaction_status'] ?? '')));
        $errMsg = strtoupper(trim((string)($payload['err_msg'] ?? '')));

        $txnOk = in_array($txnStatus, ['SUCCESS', 'S', 'COMPLETED'], true);
        $errMsgOk = $errMsg !== '' && (
            str_contains($errMsg, 'SUCCESS')
            || in_array($errMsg, ['OK', 'PROCESSED OK'], true)
        );

        if ($errCode === '000' && ($txnOk || ($txnStatus === '' && $errMsgOk))) {
            return 'success';
        }
        if ($txnStatus === 'FAILED' || str_contains($txnStatus, 'FAIL')) {
            return 'failed';
        }
        if ($errCode !== '' && $errCode !== '000') {
            return 'failed';
        }
        if ($linkGiven === 1) {
            return 'pending_gateway';
        }

        return 'created';
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function applyCallback(int $orderId, array $payload, ?bool $hashVerified = null, bool $isIpn = true): array
    {
        $existing = $this->getById($orderId);
        if (!$existing) {
            return ['success' => false, 'error' => 'Order not found.'];
        }

        $payload = self::enrichPayfastPayload($payload);
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $mapped = [];
        $via = (string)($existing['payfast_status_updated_via'] ?? 'none');

        if ($isIpn) {
            $mapped['payfast_ipn_received_at'] = date('Y-m-d H:i:s');
            $mapped['payfast_ipn_raw_json'] = $payloadJson;
            if ($hashVerified !== null) {
                $mapped['payfast_ipn_verified'] = $hashVerified ? 1 : 0;
            }
        } else {
            $mapped['payfast_return_received_at'] = date('Y-m-d H:i:s');
            $mapped['payfast_return_raw_json'] = $payloadJson;
            $mapped['payfast_return_verified'] = ($hashVerified === true) ? 1 : 0;
        }

        $newStatus = (string)($existing['status_normalized'] ?? 'pending_gateway');

        if ($hashVerified === true) {
            $mapped = array_merge($mapped, self::mapPayfastPayloadToOrderColumns($payload));
            $linkGiven = (int)($existing['link_given'] ?? 0);
            $mapped['status_normalized'] = self::normalizeStatusFromCallback($payload, $linkGiven);
            $mapped['raw_callback_json'] = $payloadJson;
            $newStatus = (string)$mapped['status_normalized'];

            if ($isIpn) {
                $mapped['payfast_ipn_status'] = $newStatus;
                $mapped['payfast_status_updated_via'] = match ($via) {
                    'return' => 'both',
                    'both'   => 'both',
                    default  => 'ipn',
                };
            } else {
                $mapped['payfast_return_status'] = $newStatus;
                $mapped['payfast_status_updated_via'] = match ($via) {
                    'ipn'  => 'both',
                    'both' => 'both',
                    default => 'return',
                };
            }

            // IPN verified success overrides an earlier verified return fail (reconciliation).
            if (
                !$isIpn
                && !empty($existing['payfast_ipn_received_at'])
                && (int)($existing['payfast_ipn_verified'] ?? 0) === 1
                && ($existing['status_normalized'] ?? '') === 'success'
                && $newStatus === 'failed'
            ) {
                $mapped['status_normalized'] = 'success';
                $newStatus = 'success';
            }
        }

        $sets = [];
        $params = [':id' => $orderId];
        foreach ($mapped as $col => $val) {
            $sets[] = '`' . $col . '` = :' . $col;
            $params[':' . $col] = $val;
        }
        $sets[] = 'updated_at = NOW()';

        $sql = 'UPDATE orders SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        if ($hashVerified === true && in_array($newStatus, ['success', 'failed'], true)) {
            try {
                (new MerchantCallbackDispatcher())->queueAfterPayment($orderId);
            } catch (\Throwable $e) {
                error_log('queueAfterPayment after PayFast applyCallback failed for order ' . $orderId . ': ' . $e->getMessage());
            }
        }

        return ['success' => true, 'status' => $newStatus];
    }

    /**
     * @param array<string, mixed> $p
     * @return array<string, mixed>
     */
    public static function mapPayfastPayloadToOrderColumns(array $p): array
    {
        $naToNull = static function (mixed $v): ?string {
            if ($v === null) {
                return null;
            }
            $v = trim((string)$v);
            if ($v === '' || strtoupper($v) === 'N/A') {
                return null;
            }

            return $v;
        };

        $paymentNameRaw = $p['PaymentName'] ?? $p['PaymentType'] ?? '';
        $paymentName = $naToNull($paymentNameRaw !== '' ? (string)$paymentNameRaw : null);
        $issuer = $naToNull($p['issuer_name'] ?? null);
        $payerPaidThrough = $paymentName ?? $issuer;
        $amount = $p['amount'] ?? $p['transaction_amount'] ?? $p['merchant_amount'] ?? null;

        $paymentDt = $naToNull($p['payment_datetime'] ?? null);
        if ($paymentDt !== null) {
            $ts = strtotime($paymentDt);
            $paymentDt = $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
        }

        return [
            'basket_id'             => $naToNull($p['basket_id'] ?? null),
            'merchant_reference_id' => $naToNull($p['merchant_reference_id'] ?? $p['basket_id'] ?? null),
            'err_code'              => $naToNull($p['err_code'] ?? null),
            'err_msg'               => $naToNull($p['err_msg'] ?? null),
            'rdv_message_key'       => $naToNull($p['rdv_message_key'] ?? $p['Rdv_Message_Key'] ?? null),
            'transaction_id'        => $naToNull($p['transaction_id'] ?? null),
            'response_key'          => $naToNull($p['responseKey'] ?? null),
            'response_key_alt'      => $naToNull($p['Response_Key'] ?? null),
            'validation_hash'       => $naToNull($p['validation_hash'] ?? null),
            'merchant_amount'       => $naToNull($p['merchant_amount'] ?? null),
            'issuer_name'           => $issuer,
            'discounted_amount'     => $naToNull($p['discounted_amount'] ?? null),
            'transaction_currency'  => $naToNull($p['transaction_currency'] ?? null) ?? 'PKR',
            'payment_name'          => $paymentName,
            'payer_paid_through'    => $payerPaidThrough,
            'bill_number'           => $naToNull($p['bill_number'] ?? $p['BillNumber'] ?? null),
            'customer_id'           => $naToNull($p['customer_id'] ?? $p['CustomerId'] ?? null),
            'x_request_id'          => $naToNull($p['x_request_id'] ?? null),
            'payment_datetime'      => $paymentDt,
            'payer_bank'            => $naToNull($p['payer_bank'] ?? null),
            'customer_account'      => $naToNull($p['customer_account'] ?? null),
            'websocket_token_key'   => $naToNull($p['websocket_token_key'] ?? null),
            'transaction_status'    => $naToNull($p['transaction_status'] ?? null),
            'order_date'            => $naToNull($p['order_date'] ?? null),
            'transaction_amount'    => $naToNull($p['transaction_amount'] ?? null),
            'customer_name'         => $naToNull($p['customer_name'] ?? null),
            'email_address'         => $naToNull($p['email_address'] ?? null),
            'mobile_no'             => $naToNull($p['mobile_no'] ?? null),
            'masked_pan'            => $naToNull($p['masked_pan'] ?? null),
            'authorization_code'    => $naToNull($p['authorization_code'] ?? null),
            'is_international'      => $naToNull($p['is_international'] ?? null),
            'validation_data'       => $naToNull($p['validation_data'] ?? null),
            'qr_title'              => $naToNull($p['qr_title'] ?? null),
            'qr_type'               => $naToNull($p['qr_type'] ?? null),
            'qrcode_key'            => $naToNull($p['qrcode_key'] ?? null),
            'message_id'            => $naToNull($p['message_id'] ?? null),
            'additional_value'      => $naToNull($p['additional_value'] ?? null),
            'recurring_txn'         => $naToNull($p['recurring_txn'] ?? $p['Recurring_txn'] ?? null),
            'amount'                => $amount !== null ? $amount : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMerchantCallbackLogs(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM merchant_callback_logs WHERE order_id = :oid ORDER BY attempt_no ASC, id ASC LIMIT 100'
        );
        $stmt->execute([':oid' => $orderId]);

        return $stmt->fetchAll();
    }

    /**
     * Successful orders still awaiting admin payment-type / fee assignment.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, pages: int}
     */
    public function getPendingPaymentFeeOrders(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $filters['status_normalized'] = 'success';
        $filters['payment_fee_applied'] = '0';

        return $this->getAll($filters, $page, $perPage);
    }

    /**
     * @return array{success: bool, error?: string, fee?: float}
     */
    public function applyPaymentFee(int $orderId, int $paymentTypeId): array
    {
        $order = $this->getById($orderId);
        if (!$order) {
            return ['success' => false, 'error' => 'Order not found.'];
        }
        if (($order['status_normalized'] ?? '') !== 'success') {
            return ['success' => false, 'error' => 'Fees can only be applied to successful orders.'];
        }
        if ((int)($order['payment_fee_applied'] ?? 0) === 1) {
            return ['success' => false, 'error' => 'Fee already applied for this order.'];
        }

        $paymentTypeManager = new PaymentTypeManager();
        $paymentType = $paymentTypeManager->getById($paymentTypeId);
        if (!$paymentType) {
            return ['success' => false, 'error' => 'Payment type not found.'];
        }

        $baseAmount = (float)($order['merchant_amount'] ?? $order['amount'] ?? $order['transaction_amount'] ?? 0);
        if ($baseAmount <= 0) {
            return ['success' => false, 'error' => 'Order has no valid amount to calculate fee.'];
        }

        $feePercent = (float)$paymentType['fee_percent'];
        $fee = round($baseAmount * ($feePercent / 100), 2);

        $stmt = $this->db->prepare(
            'UPDATE orders SET
                payment_type_id = :payment_type_id,
                payment_type_name = :payment_type_name,
                payment_type_fee_percent = :payment_type_fee_percent,
                all_transaction_fee = :all_transaction_fee,
                payment_fee_applied = 1,
                updated_at = NOW()
             WHERE id = :id AND payment_fee_applied = 0 AND status_normalized = \'success\''
        );
        $stmt->execute([
            ':payment_type_id'          => $paymentTypeId,
            ':payment_type_name'        => $paymentType['name'],
            ':payment_type_fee_percent' => $feePercent,
            ':all_transaction_fee'      => $fee,
            ':id'                       => $orderId,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'error' => 'Could not apply fee. Order may have been updated already.'];
        }

        $this->db->prepare(
            "UPDATE orders SET settlement_status = 'pending' WHERE id = :id"
        )->execute([':id' => $orderId]);

        return ['success' => true, 'fee' => $fee];
    }

    /**
     * @param array<int, int> $orderPaymentMap order_id => payment_type_id
     * @return array{success: int, failed: int, errors: array<int, string>}
     */
    public function applyPaymentFeeBulk(array $orderPaymentMap): array
    {
        $success = 0;
        $failed = 0;
        $errors = [];

        foreach ($orderPaymentMap as $orderId => $paymentTypeId) {
            $orderId = (int)$orderId;
            $paymentTypeId = (int)$paymentTypeId;
            if ($orderId <= 0 || $paymentTypeId <= 0) {
                continue;
            }
            $result = $this->applyPaymentFee($orderId, $paymentTypeId);
            if ($result['success']) {
                $success++;
            } else {
                $failed++;
                $errors[$orderId] = $result['error'] ?? 'Failed';
            }
        }

        return ['success' => $success, 'failed' => $failed, 'errors' => $errors];
    }

    /**
     * Guess payment type id from gateway payment_name vs configured types.
     *
     * @param array<int, array<string, mixed>> $paymentTypes
     */
    public static function suggestPaymentTypeId(array $order, array $paymentTypes): ?int
    {
        $channel = strtolower(trim((string)($order['payment_name'] ?? '')));
        if ($channel === '') {
            return null;
        }

        foreach ($paymentTypes as $pt) {
            $name = strtolower(trim((string)($pt['name'] ?? '')));
            if ($name === '') {
                continue;
            }
            if ($name === $channel || str_contains($channel, $name) || str_contains($name, $channel)) {
                return (int)$pt['id'];
            }
        }

        if (str_contains($channel, 'card')) {
            foreach ($paymentTypes as $pt) {
                if (stripos((string)$pt['name'], 'card') !== false) {
                    return (int)$pt['id'];
                }
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildWhere(array $filters): array
    {
        $clauses = ['1=1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            if (function_exists('sanitize_query_string')) {
                $search = sanitize_query_string($search);
            }
            if ($search !== '') {
                $needle = '%' . (function_exists('escape_like_pattern') ? escape_like_pattern($search) : $search) . '%';
                $columns = [
                    'client_order_id', 'basket_id', 'merchant_reference_id', 'transaction_id', 'payee_name', 'payee_email',
                    'payee_phone', 'customer_name', 'email_address', 'mobile_no', 'merchant_name',
                ];
                $likes = [];
                foreach ($columns as $i => $col) {
                    $ph = ':search_' . $i;
                    $likes[] = "{$col} LIKE {$ph}";
                    $params[$ph] = $needle;
                }
                $clauses[] = '(' . implode(' OR ', $likes) . ')';
            }
        }

        $status = trim((string)($filters['status_normalized'] ?? ''));
        if ($status !== '' && in_array($status, ['created', 'pending_gateway', 'success', 'failed', 'cancelled'], true)) {
            $clauses[] = 'status_normalized = :status_normalized';
            $params[':status_normalized'] = $status;
        }

        $paymentName = trim((string)($filters['payment_name'] ?? ''));
        if ($paymentName !== '') {
            $clauses[] = 'payment_name = :payment_name';
            $params[':payment_name'] = $paymentName;
        }

        $merchantUserId = (int)($filters['merchant_user_id'] ?? 0);
        if (!empty($filters['merchant_user_null'])) {
            $clauses[] = 'merchant_user_id IS NULL';
        } elseif ($merchantUserId > 0) {
            $clauses[] = 'merchant_user_id = :merchant_user_id';
            $params[':merchant_user_id'] = $merchantUserId;
        }

        if (isset($filters['link_given']) && $filters['link_given'] !== '') {
            $clauses[] = 'link_given = :link_given';
            $params[':link_given'] = (int)$filters['link_given'] ? 1 : 0;
        }

        if (isset($filters['refund_requested']) && $filters['refund_requested'] !== '') {
            $clauses[] = 'refund_requested = :refund_requested';
            $params[':refund_requested'] = (int)$filters['refund_requested'] ? 1 : 0;
        }

        $dateFrom = trim((string)($filters['date_from'] ?? ''));
        if (function_exists('sanitize_date_input')) {
            $dateFrom = sanitize_date_input($dateFrom);
        }
        if ($dateFrom !== '') {
            $clauses[] = 'DATE(COALESCE(payment_datetime, created_at)) >= :date_from';
            $params[':date_from'] = $dateFrom;
        }

        $dateTo = trim((string)($filters['date_to'] ?? ''));
        if (function_exists('sanitize_date_input')) {
            $dateTo = sanitize_date_input($dateTo);
        }
        if ($dateTo !== '') {
            $clauses[] = 'DATE(COALESCE(payment_datetime, created_at)) <= :date_to';
            $params[':date_to'] = $dateTo;
        }

        if (isset($filters['payment_fee_applied']) && $filters['payment_fee_applied'] !== '') {
            $clauses[] = 'payment_fee_applied = :payment_fee_applied';
            $params[':payment_fee_applied'] = (int)$filters['payment_fee_applied'] ? 1 : 0;
        }

        $settlementStatus = trim((string)($filters['settlement_status'] ?? ''));
        if ($settlementStatus !== '' && in_array($settlementStatus, ['none', 'pending', 'settled'], true)) {
            $clauses[] = 'settlement_status = :settlement_status';
            $params[':settlement_status'] = $settlementStatus;
        }

        $refundStatus = trim((string)($filters['refund_status'] ?? ''));
        if ($refundStatus !== '' && in_array($refundStatus, ['none', 'pending', 'approved', 'rejected'], true)) {
            $clauses[] = 'refund_status = :refund_status';
            $params[':refund_status'] = $refundStatus;
        }

        if (!empty($filters['refund_status_in']) && is_array($filters['refund_status_in'])) {
            $allowed = [];
            foreach ($filters['refund_status_in'] as $st) {
                $st = (string)$st;
                if (in_array($st, ['none', 'pending', 'approved', 'rejected'], true)) {
                    $allowed[] = $st;
                }
            }
            if ($allowed !== []) {
                $inParts = [];
                foreach (array_values($allowed) as $i => $st) {
                    $key = ':refund_in_' . $i;
                    $inParts[] = $key;
                    $params[$key] = $st;
                }
                $clauses[] = 'refund_status IN (' . implode(',', $inParts) . ')';
            }
        }

        if (!empty($filters['merchant_user_id_exact'])) {
            $clauses[] = 'merchant_user_id = :merchant_user_id_exact';
            $params[':merchant_user_id_exact'] = (int)$filters['merchant_user_id_exact'];
        }

        return [implode(' AND ', $clauses), $params];
    }

    /**
     * @param array{ip: string, country_code: string|null, meta: array<string, mixed>, phase?: string} $data
     */
    public function recordReturnVisitor(int $orderId, array $data): void
    {
        if ($orderId <= 0) {
            return;
        }

        $phase = ($data['phase'] ?? 'checkout') === 'return' ? 'return' : 'checkout';
        $existing = $this->getById($orderId);

        $visits = [];
        if ($existing && !empty($existing['return_visitor_meta'])) {
            $decoded = json_decode((string)$existing['return_visitor_meta'], true);
            if (is_array($decoded)) {
                if (isset($decoded['visits']) && is_array($decoded['visits'])) {
                    $visits = $decoded['visits'];
                } elseif (!empty($decoded['ip'])) {
                    $legacyPhase = ($decoded['phase'] ?? '') === 'checkout' ? 'checkout' : 'return';
                    $visits[$legacyPhase] = $decoded;
                }
            }
        }

        $visits[$phase] = $data['meta'];
        $mergedMeta = ['visits' => $visits];

        $ip = (string)($data['ip'] ?? '');
        $countryCode = $data['country_code'] ?? null;

        if ($phase === 'return' && !empty($visits['checkout']) && $existing) {
            $ip = (string)($existing['return_visitor_ip'] ?? $ip);
            $countryCode = $existing['return_visitor_country_code'] ?? $countryCode;
        }

        $metaJson = json_encode($mergedMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($metaJson === false) {
            $metaJson = '{}';
        }

        $stmt = $this->db->prepare(
            'UPDATE orders SET
                return_visitor_ip = :ip,
                return_visitor_country_code = :country_code,
                return_visitor_captured_at = NOW(),
                return_visitor_meta = :meta,
                updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':ip'           => $ip !== '' ? $ip : null,
            ':country_code' => $countryCode,
            ':meta'         => $metaJson,
            ':id'           => $orderId,
        ]);
    }
}