<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * ContractOrder Model
 * --------------------------------------------------------------------------
 *
 * Tables:
 *   isk_contract_orders      → order header
 *     id, contract_id, created_by_staff (NULL for customer orders),
 *     order_reference, total_amount, status, payment_status,
 *     shipping_status, order_date
 *
 *   isk_contract_order_items → line items
 *     id, contract_order_id, product_id, quantity, unit_price
 *
 * Status values:
 *   status:         pending | processing | completed | cancelled
 *   payment_status: unpaid  | partially_paid | paid | refunded
 *   shipping_status:not_shipped | shipped | delivered | returned
 *
 * Order reference format matches existing: C{timestamp}{random}
 * e.g., C1754377034414
 *
 */
class ContractOrder
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CREATE ORDER (atomic transaction)
    // POST /contract/{id}/checkout  [auth]
    // ==========================================================

    /**
     * Create a contract order with its line items in a single transaction.
     *
     * @param int   $contractId
     * @param array $resolvedItems  From ContractProduct::validateAndResolveItems()
     * @param float $totalAmount
     * @return array  ['order_id', 'order_reference', 'total_amount']
     */
    public function create(int $contractId, array $resolvedItems, float $totalAmount): array
    {
        $this->pdo->beginTransaction();

        try {

            // -------------------
            // Generate order reference (matching existing format)
            // -------------------

            $orderRef = 'C' . (string)(time() * 1000) . random_int(10, 99);

            // -------------------
            // Insert order header
            // -------------------

            $stmt = $this->pdo->prepare("
                INSERT INTO isk_contract_orders
                    (contract_id, order_reference, total_amount, status,
                     payment_status, shipping_status, order_date)
                VALUES
                    (:contract_id, :order_reference, :total_amount, 'pending',
                     'unpaid', 'not_shipped', NOW())
            ");

            $stmt->execute([
                ':contract_id'    => $contractId,
                ':order_reference'=> $orderRef,
                ':total_amount'   => $totalAmount,
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            // -------------------
            // Insert line items
            // -------------------

            $itemStmt = $this->pdo->prepare("
                INSERT INTO isk_contract_order_items
                    (contract_order_id, product_id, quantity, unit_price)
                VALUES
                    (:order_id, :product_id, :quantity, :unit_price)
            ");

            foreach ($resolvedItems as $item) {
                $itemStmt->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $item['product_id'],
                    ':quantity'   => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                ]);
            }

            $this->pdo->commit();

            return [
                'order_id'        => $orderId,
                'order_reference' => $orderRef,
                'total_amount'    => $totalAmount,
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // LIST ORDERS FOR CUSTOMER
    // GET /contract/orders  [auth]
    // ==========================================================

    /**
     * Returns paginated orders for all the customer's contracts.
     */
    public function getByUser(int $userId, array $filters = []): array
    {
        // Owner OR an active grant in isk_contract_user_access — see
        // ContractCustomer::getByUser()'s comment for why.
        $where   = "WHERE (c.user_id = :user_id OR EXISTS (
            SELECT 1 FROM isk_contract_user_access ua
            WHERE ua.contract_id = c.id AND ua.staff_user_id = :access_user_id AND ua.status = 'active'
        ))";
        $params  = [':user_id' => $userId, ':access_user_id' => $userId];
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
            FROM isk_contract_orders o
            JOIN isk_contract_customers c ON c.id = o.contract_id
            {$where}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                o.id, o.order_reference, o.total_amount,
                o.status, o.payment_status, o.shipping_status, o.order_date,
                c.id               AS contract_id,
                c.contract_reference,
                c.contract_title,
                COUNT(oi.id)       AS total_items
            FROM isk_contract_orders o
            JOIN isk_contract_customers c  ON c.id = o.contract_id
            LEFT JOIN isk_contract_order_items oi ON oi.contract_order_id = o.id
            {$where}
            GROUP BY o.id
            ORDER BY o.order_date DESC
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
                    'id'                 => (int) $row['id'],
                    'order_reference'    => $row['order_reference'],
                    'total_amount'       => (float) $row['total_amount'],
                    'status'             => $row['status'],
                    'payment_status'     => $row['payment_status'],
                    'shipping_status'    => $row['shipping_status'],
                    'order_date'         => $row['order_date'],
                    'total_items'        => (int) $row['total_items'],
                    'contract_id'        => (int) $row['contract_id'],
                    'contract_reference' => $row['contract_reference'],
                    'contract_title'     => $row['contract_title'],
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
    // SINGLE ORDER WITH ITEMS
    // GET /contract/orders/{id}  [auth]
    // ==========================================================

    /**
     * Returns order detail with full line items.
     * User scoped — joins through isk_contract_customers to verify ownership.
     */
    public function findByIdAndUser(int $orderId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                o.*,
                c.contract_reference,
                c.contract_title,
                c.user_id
            FROM isk_contract_orders o
            JOIN isk_contract_customers c ON c.id = o.contract_id
            WHERE o.id = ? AND (c.user_id = ? OR EXISTS (
                SELECT 1 FROM isk_contract_user_access ua
                WHERE ua.contract_id = c.id AND ua.staff_user_id = ? AND ua.status = 'active'
            ))
            LIMIT 1
        ");

        $stmt->execute([$orderId, $userId, $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        // -------------------
        // Get line items with product info
        // -------------------

        $itemStmt = $this->pdo->prepare("
            SELECT
                oi.id, oi.quantity, oi.unit_price,
                (oi.quantity * oi.unit_price) AS line_total,
                p.id        AS product_id,
                p.name      AS product_name,
                p.slug      AS product_slug,
                p.thumbnail AS product_thumbnail
            FROM isk_contract_order_items oi
            JOIN isk_products p ON p.id = oi.product_id
            WHERE oi.contract_order_id = ?
            ORDER BY oi.id ASC
        ");

        $itemStmt->execute([$orderId]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'id'                 => (int) $order['id'],
            'order_reference'    => $order['order_reference'],
            'total_amount'       => (float) $order['total_amount'],
            'status'             => $order['status'],
            'payment_status'     => $order['payment_status'],
            'shipping_status'    => $order['shipping_status'] ?: 'not_shipped',
            'order_date'         => $order['order_date'],
            'contract_id'        => (int) $order['contract_id'],
            'contract_reference' => $order['contract_reference'],
            'contract_title'     => $order['contract_title'],
            'items'              => array_map(function (array $item): array {
                return [
                    'id'                => (int) $item['id'],
                    'product_id'        => (int) $item['product_id'],
                    'product_name'      => $item['product_name'],
                    'product_slug'      => $item['product_slug'],
                    'product_thumbnail' => !empty($item['product_thumbnail'])
                                            ? '/uploads/' . ltrim($item['product_thumbnail'], '/')
                                            : null,
                    'quantity'          => (int) $item['quantity'],
                    'unit_price'        => (float) $item['unit_price'],
                    'line_total'        => (float) $item['line_total'],
                ];
            }, $items),
        ];
    }

    // ==========================================================
    // UPDATE PAYMENT STATUS
    // ==========================================================

    public function updatePaymentStatus(int $orderId, string $status): void
    {
        $this->pdo->prepare("
            UPDATE isk_contract_orders
            SET payment_status = ?
            WHERE id = ?
        ")->execute([$status, $orderId]);
    }

    // ==========================================================
    // GET ORDER FOR PAYMENT (user scoped)
    // ==========================================================

    public function findForPayment(int $orderId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT o.id, o.order_reference, o.total_amount,
                   o.payment_status, o.contract_id
            FROM isk_contract_orders o
            JOIN isk_contract_customers c ON c.id = o.contract_id
            WHERE o.id = ? AND (c.user_id = ? OR EXISTS (
                SELECT 1 FROM isk_contract_user_access ua
                WHERE ua.contract_id = c.id AND ua.staff_user_id = ? AND ua.status = 'active'
            ))
            LIMIT 1
        ");
        $stmt->execute([$orderId, $userId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
