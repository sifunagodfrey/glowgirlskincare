<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * VendorRevenue Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_vendor_revenue
 *   id, vendor_id (→ isk_vendors.id), amount, source_type
 *   (order|refund|commission|adjustment), reference_id, notes, created_at, order_id
 *
 */
class VendorRevenue
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // PAGINATED HISTORY
    // ==========================================================

    public function getHistory(int $vendorId, array $filters = []): array
    {
        $where   = 'WHERE r.vendor_id = :vendor_id';
        $params  = [':vendor_id' => $vendorId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 15)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['source_type'])) {
            $where .= ' AND r.source_type = :source_type';
            $params[':source_type'] = $filters['source_type'];
        }

        if (!empty($filters['month']) && !empty($filters['year'])) {
            $where .= ' AND MONTH(r.created_at) = :month AND YEAR(r.created_at) = :year';
            $params[':month'] = (int) $filters['month'];
            $params[':year']  = (int) $filters['year'];
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_vendor_revenue r {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT r.id, r.amount, r.source_type, r.notes, r.created_at,
                   r.order_id, o.order_code
            FROM isk_vendor_revenue r
            LEFT JOIN isk_orders o ON o.id = r.order_id
            {$where}
            ORDER BY r.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => array_map(function (array $row): array {
                return [
                    'id'          => (int) $row['id'],
                    'amount'      => (float) $row['amount'],
                    'source_type' => $row['source_type'],
                    'notes'       => $row['notes'],
                    'order_id'    => $row['order_id'] ? (int) $row['order_id'] : null,
                    'order_code'  => $row['order_code'],
                    'created_at'  => $row['created_at'],
                ];
            }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []),
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // SUMMARY TOTALS — computed LIVE from paid orders, mirroring the
    // website's Seller\RevenueController exactly (isk_vendor_revenue is
    // never actually populated by anything in this codebase — credit()
    // below has zero callers — so reading from it always returned 0).
    // ==========================================================

    /**
     * @param int $vendorUserId  isk_users.id — isk_order_items.vendor_id
     *                           is keyed on the user id, not isk_vendors.id
     */
    public function getSummary(int $vendorUserId): array
    {
        $earnings = $this->computeNetEarnings($vendorUserId);

        return [
            'today' => $earnings['today'],
            'week'  => $earnings['week'],
            'month' => $earnings['month'],
            'total' => $earnings['lifetime'],
        ];
    }

    // ==========================================================
    // LIVE NET EARNINGS — gross minus VAT minus category commission,
    // bucketed by today/week/month/lifetime. Mirrors the exact formula
    // in Seller\RevenueController / Seller\StoreWithdrawalController.
    // ==========================================================

    public function computeNetEarnings(int $vendorUserId): array
    {
        $vatRate = (float) ($this->pdo->query(
            "SELECT rate FROM isk_vat WHERE is_active = 1 ORDER BY id DESC LIMIT 1"
        )->fetchColumn() ?: 0);

        $stmt = $this->pdo->prepare("
            SELECT oi.price, oi.quantity, pc.commission_rate, p.is_vat_exempt, o.created_at
            FROM isk_orders o
            JOIN isk_order_items oi ON oi.order_id = o.id
            JOIN isk_products p ON p.id = oi.product_id
            JOIN isk_product_categories pc ON pc.id = p.category_id
            WHERE oi.vendor_id = ? AND o.payment_status = 'paid'
        ");
        $stmt->execute([$vendorUserId]);

        $todayStart = date('Y-m-d 00:00:00');
        $weekStart  = date('Y-m-d 00:00:00', strtotime('monday this week'));
        $monthStart = date('Y-m-01 00:00:00');

        $lifetime = 0.0;
        $today    = 0.0;
        $week     = 0.0;
        $month    = 0.0;

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $gross      = (float) $row['price'] * (int) $row['quantity'];
            $vat        = ((int) $row['is_vat_exempt'] === 1) ? 0.0 : ($gross * $vatRate / 100);
            $commission = $gross * ((float) $row['commission_rate'] / 100);
            $net        = $gross - $vat - $commission;

            $lifetime += $net;
            $createdAt = (string) $row['created_at'];
            if ($createdAt >= $todayStart) $today += $net;
            if ($createdAt >= $weekStart)  $week  += $net;
            if ($createdAt >= $monthStart) $month += $net;
        }

        return [
            'lifetime' => round($lifetime, 2),
            'today'    => round($today, 2),
            'week'     => round($week, 2),
            'month'    => round($month, 2),
        ];
    }

    // ==========================================================
    // RECORD CREDIT
    // ==========================================================

    public function credit(int $vendorId, float $amount, string $sourceType, int $orderId, string $notes): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_vendor_revenue (vendor_id, amount, source_type, order_id, notes)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$vendorId, $amount, $sourceType, $orderId, $notes]);
        return (int) $this->pdo->lastInsertId();
    }
}
