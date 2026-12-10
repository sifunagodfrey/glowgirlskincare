<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * OrderReturn Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_order_returns
 *   id, order_id, user_id, product_id, reason,
 *   status (requested|approved|rejected|refunded) DEFAULT 'requested',
 *   created_at (no updated_at column)
 *
 * Mirrors the web client portal's Client\ReturnController::store() — one
 * row is created per item in the order, all sharing the same reason text.
 *
 */
class OrderReturn
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CHECK FOR EXISTING RETURN REQUEST
    // ==========================================================

    public function existsForOrder(int $orderId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM isk_order_returns WHERE order_id = ? LIMIT 1"
        );
        $stmt->execute([$orderId]);
        return (bool) $stmt->fetchColumn();
    }

    // ==========================================================
    // CREATE A RETURN ROW PER ITEM
    // ==========================================================

    /**
     * $items — the order's line items (from OrderItem::getByOrder()),
     * each needing at least a 'product_id' key.
     */
    public function createForOrder(int $orderId, int $userId, string $reason, array $items): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_order_returns
                (order_id, user_id, product_id, reason, status, created_at)
            VALUES (?, ?, ?, ?, 'requested', NOW())
        ");

        foreach ($items as $item) {
            $stmt->execute([$orderId, $userId, $item['product_id'], $reason]);
        }
    }

    // ==========================================================
    // GET RETURN FOR A SINGLE ORDER
    //
    // A return's rows (one per item) all share one status/reason since
    // they're inserted together in createForOrder() — the most recent row
    // is representative of the whole return.
    // ==========================================================

    public function getForOrder(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT status, reason, created_at
            FROM isk_order_returns
            WHERE order_id = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    // ==========================================================
    // BULK GET RETURN STATUSES FOR A LIST OF ORDERS
    // Returns order_id => status, one query, for list-view rendering.
    // ==========================================================

    public function getStatusesForOrders(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

        if (empty($orderIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

        $stmt = $this->pdo->prepare("
            SELECT order_id, status
            FROM isk_order_returns
            WHERE id IN (
                SELECT MAX(id) FROM isk_order_returns
                WHERE order_id IN ($placeholders)
                GROUP BY order_id
            )
        ");
        $stmt->execute($orderIds);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $map[(int) $row['order_id']] = $row['status'];
        }

        return $map;
    }
}
