<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * VendorOrder Model
 * --------------------------------------------------------------------------
 *
 * A vendor sees only orders that contain their own products.
 *
 * IMPORTANT:
 *   isk_order_items.vendor_id = isk_users.id  (the vendor's JWT user ID)
 *   isk_products.vendor_id    = isk_users.id
 *
 *   All queries here use the vendorUserId (isk_users.id) directly
 *   against isk_order_items.vendor_id.
 *
 * Related Tables:
 *   isk_orders, isk_order_items, isk_products, isk_users
 *
 */
class VendorOrder
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // STATS (for dashboard)
    // ==========================================================

    public function getStats(int $vendorUserId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(DISTINCT o.id)                                        AS total_orders,
                SUM(o.status = 'pending')                                   AS pending_orders,
                SUM(o.status = 'processing')                                AS processing_orders,
                SUM(o.status IN ('delivered','completed'))                  AS completed_orders,
                SUM(o.status = 'cancelled')                                 AS cancelled_orders,
                COALESCE(SUM(oi.vendor_income), 0)                         AS total_vendor_income,
                COALESCE(SUM(CASE WHEN MONTH(o.created_at)=MONTH(NOW())
                                   AND YEAR(o.created_at)=YEAR(NOW())
                              THEN oi.vendor_income ELSE 0 END), 0)        AS income_this_month,
                COALESCE(SUM(CASE WHEN o.payment_status='paid'
                              THEN oi.vendor_income ELSE 0 END), 0)        AS confirmed_income
            FROM isk_orders o
            JOIN isk_order_items oi ON oi.order_id = o.id AND oi.vendor_id = ?
        ");
        $stmt->execute([$vendorUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_orders'        => (int)   ($row['total_orders']        ?? 0),
            'pending_orders'      => (int)   ($row['pending_orders']      ?? 0),
            'processing_orders'   => (int)   ($row['processing_orders']   ?? 0),
            'completed_orders'    => (int)   ($row['completed_orders']    ?? 0),
            'cancelled_orders'    => (int)   ($row['cancelled_orders']    ?? 0),
            'total_vendor_income' => (float) ($row['total_vendor_income'] ?? 0),
            'income_this_month'   => (float) ($row['income_this_month']   ?? 0),
            'confirmed_income'    => (float) ($row['confirmed_income']    ?? 0),
        ];
    }

    // ==========================================================
    // PAGINATED ORDER LIST
    // ==========================================================

    public function getList(int $vendorUserId, array $filters = []): array
    {
        $where   = 'WHERE oi.vendor_id = :vendor_user_id';
        $params  = [':vendor_user_id' => $vendorUserId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 10)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['status'])) {
            $where .= ' AND o.status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['payment_status'])) {
            $where .= ' AND o.payment_status = :payment_status';
            $params[':payment_status'] = $filters['payment_status'];
        }

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT o.id)
            FROM isk_orders o
            JOIN isk_order_items oi ON oi.order_id = o.id
            {$where}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                o.id, o.order_code, o.status, o.payment_status,
                o.shipping_status, o.total, o.shipping_cost,
                o.currency, o.created_at,
                u.first_name AS customer_first_name,
                u.last_name  AS customer_last_name,
                u.phone      AS customer_phone,
                COUNT(DISTINCT oi.id)          AS item_count,
                COALESCE(SUM(oi.vendor_income), 0) AS vendor_income
            FROM isk_orders o
            JOIN isk_order_items oi ON oi.order_id = o.id AND oi.vendor_id = :vendor_user_id2
            JOIN isk_users u ON u.id = o.user_id
            {$where}
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':vendor_user_id2', $vendorUserId, PDO::PARAM_INT);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => array_map(function (array $row): array {
                return [
                    'id'              => (int) $row['id'],
                    'order_code'      => $row['order_code'],
                    'status'          => $row['status'],
                    'payment_status'  => $row['payment_status'],
                    'shipping_status' => $row['shipping_status'],
                    'total'           => (float) $row['total'],
                    'vendor_income'   => (float) $row['vendor_income'],
                    'item_count'      => (int) $row['item_count'],
                    'currency'        => $row['currency'],
                    'created_at'      => $row['created_at'],
                    'customer' => [
                        'name'  => trim($row['customer_first_name'] . ' ' . $row['customer_last_name']),
                        'phone' => $row['customer_phone'],
                    ],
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
    // SINGLE ORDER DETAIL (vendor-scoped — only their items shown)
    // ==========================================================

    public function findByIdAndVendor(int $orderId, int $vendorUserId): ?array
    {
        $checkStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_order_items WHERE order_id = ? AND vendor_id = ?"
        );
        $checkStmt->execute([$orderId, $vendorUserId]);
        if ((int) $checkStmt->fetchColumn() === 0) return null;

        $orderStmt = $this->pdo->prepare("
            SELECT o.*,
                   u.first_name AS customer_first_name,
                   u.last_name  AS customer_last_name,
                   u.email      AS customer_email,
                   u.phone      AS customer_phone
            FROM isk_orders o
            JOIN isk_users u ON u.id = o.user_id
            WHERE o.id = ? LIMIT 1
        ");
        $orderStmt->execute([$orderId]);
        $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) return null;

        // isk_order_items.vendor_income is always inserted as 0 by
        // OrderItem::insertMany() and never updated afterwards — it cannot
        // be used as the earnings figure. Instead, compute the same
        // gross/commission/VAT/net breakdown live from the product's
        // category commission_rate + the active VAT rate, exactly like the
        // website's Seller\OrderController::show() does.
        $itemStmt = $this->pdo->prepare("
            SELECT oi.id, oi.product_id, oi.product_name, oi.quantity,
                   oi.price, oi.total,
                   p.thumbnail AS product_thumbnail, p.slug AS product_slug,
                   p.is_vat_exempt,
                   COALESCE(pc.commission_rate, 0) AS commission_rate
            FROM isk_order_items oi
            LEFT JOIN isk_products p ON p.id = oi.product_id
            LEFT JOIN isk_product_categories pc ON pc.id = p.category_id
            WHERE oi.order_id = ? AND oi.vendor_id = ?
            ORDER BY oi.id ASC
        ");
        $itemStmt->execute([$orderId, $vendorUserId]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $vatRate = (float) ($this->pdo->query(
            "SELECT rate FROM isk_vat WHERE is_active = 1 ORDER BY id DESC LIMIT 1"
        )->fetchColumn() ?: 0);

        $vendorTotal = 0.0;
        $itemsOut = array_map(function (array $item) use ($vatRate, &$vendorTotal): array {
            $subtotal         = (float) $item['price'] * (int) $item['quantity'];
            $commissionRate   = (float) $item['commission_rate'];
            $commissionAmount = $subtotal * ($commissionRate / 100);
            $vatAmount        = ((int) $item['is_vat_exempt'] === 1) ? 0.0 : ($subtotal * $vatRate / 100);
            $netAmount        = $subtotal - $commissionAmount - $vatAmount;
            $vendorTotal     += $netAmount;

            return [
                'id'                => (int) $item['id'],
                'product_id'        => (int) $item['product_id'],
                'product_name'      => $item['product_name'],
                'product_slug'      => $item['product_slug'],
                'product_thumbnail' => !empty($item['product_thumbnail'])
                                        ? '/uploads/' . ltrim($item['product_thumbnail'], '/')
                                        : null,
                'quantity'          => (int) $item['quantity'],
                'price'             => (float) $item['price'],
                'total'             => (float) $item['total'],
                'commission_rate'   => round($commissionRate, 2),
                'commission_amount' => round($commissionAmount, 2),
                'vat_amount'        => round($vatAmount, 2),
                'vendor_income'     => round($netAmount, 2),
            ];
        }, $items);

        return [
            'id'              => (int) $order['id'],
            'order_code'      => $order['order_code'],
            'status'          => $order['status'],
            'payment_status'  => $order['payment_status'],
            'shipping_status' => $order['shipping_status'],
            'total'           => (float) $order['total'],
            'shipping_cost'   => (float) $order['shipping_cost'],
            'currency'        => $order['currency'],
            'notes'           => $order['notes'],
            'created_at'      => $order['created_at'],
            'vendor_total'    => round($vendorTotal, 2),
            'customer' => [
                'name'  => trim($order['customer_first_name'] . ' ' . $order['customer_last_name']),
                'email' => $order['customer_email'],
                'phone' => $order['customer_phone'],
            ],
            'items' => $itemsOut,
        ];
    }

    // ==========================================================
    // RECENT ORDERS (for dashboard)
    // ==========================================================

    public function getRecent(int $vendorUserId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare("
            SELECT o.id, o.order_code, o.status, o.payment_status, o.created_at,
                   u.first_name AS customer_first_name, u.last_name AS customer_last_name,
                   COALESCE(SUM(oi.vendor_income), 0) AS vendor_income
            FROM isk_orders o
            JOIN isk_order_items oi ON oi.order_id = o.id AND oi.vendor_id = ?
            JOIN isk_users u ON u.id = o.user_id
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$vendorUserId, $limit]);

        return array_map(function (array $row): array {
            return [
                'id'             => (int) $row['id'],
                'order_code'     => $row['order_code'],
                'status'         => $row['status'],
                'payment_status' => $row['payment_status'],
                'vendor_income'  => (float) $row['vendor_income'],
                'created_at'     => $row['created_at'],
                'customer_name'  => trim($row['customer_first_name'] . ' ' . $row['customer_last_name']),
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }
}
