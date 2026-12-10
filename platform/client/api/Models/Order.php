<?php
declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;
use RuntimeException;
use Isokoni\Api\Models\OrderItem;
use Isokoni\Api\Models\LoyaltyPoints; // ← added

/**
 * --------------------------------------------------------------------------
 * Order Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Create order (with optional loyalty-points redemption in same transaction)
 * - Store gateway references
 * - Mark as paid (idempotent)
 * - List orders (paginated)
 * - Get order details
 * - Retry payment
 *
 * Delegates:
 * - Item insertion
 * - Stock deduction
 *
 * Tables:
 * - isk_orders
 * - isk_order_items
 *
 */

class Order
{
    private PDO $pdo;
    private OrderItem $orderItems;
    private OrderReturn $orderReturn;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo         = $pdo;
        $this->orderItems  = new OrderItem($pdo);
        $this->orderReturn = new OrderReturn($pdo);
    }

    // ==========================================================
    // GET PDO CONNECTION
    // ==========================================================

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    // ==========================================================
    // CREATE ORDER
    // ==========================================================
    //
    // $loyaltyRedemption — optional, passed from OrdersController:
    //   [
    //     'user_id'         => int,
    //     'points_applied'  => int,   // actual points to deduct
    //     'discount_amount' => float, // KES discount already applied to total
    //   ]
    //
    // The loyalty deduction runs INSIDE the same DB transaction so
    // the order row and points deduction are atomic.
    //
    // ==========================================================

    public function create(
        int $userId,
        array $checkoutData,
        ?string $phone = null,
        array $loyaltyRedemption = []  // ← new optional param
    ): array {

        $this->pdo->beginTransaction();

        try {

            $orderCode = 'ISK' . time() . random_int(100, 999);

            $stmt = $this->pdo->prepare("
                INSERT INTO isk_orders (
                    user_id,
                    order_code,
                    status,
                    payment_status,
                    total,
                    tax,
                    shipping_cost,
                    shipping_county_id,
                    shipping_location_id,
                    currency,
                    phone
                ) VALUES (
                    :user_id,
                    :order_code,
                    'pending',
                    'pending',
                    :total,
                    :tax,
                    :shipping,
                    :county_id,
                    :location_id,
                    :currency,
                    :phone
                )
            ");

            $stmt->execute([
             'user_id'     => $userId,
             'order_code'  => $orderCode,
             'total'       => $checkoutData['total'] ?? 0,
             'tax'         => $checkoutData['tax'] ?? 0,
             'shipping'    => $checkoutData['shipping'] ?? 0,
             'county_id'   => $checkoutData['shipping_county_id'] ?? null,
             'location_id' => $checkoutData['shipping_location_id'] ?? null,
             'currency'    => $checkoutData['currency'] ?? 'KES',
             'phone'       => $phone
            ]);

            $orderId = (int)$this->pdo->lastInsertId();

            // Insert items via OrderItem model
            $this->orderItems->insertMany(
                $orderId,
                $checkoutData['items']
            );

            // ─────────────────────────────────────────────────
            // LOYALTY REDEMPTION (atomic, inside this tx)
            // redeemForOrder() does NOT start its own transaction;
            // it assumes it's running inside the caller's.
            // ─────────────────────────────────────────────────
            if (
                !empty($loyaltyRedemption) &&
                ($loyaltyRedemption['points_applied'] ?? 0) > 0
            ) {
                $loyalty = new LoyaltyPoints($this->pdo);

                $loyalty->redeemForOrder(
                    (int)   $loyaltyRedemption['user_id'],
                    $orderId,
                    (int)   $loyaltyRedemption['points_applied'],
                    (float) $loyaltyRedemption['discount_amount']
                );
            }
            // ─────────────────────────────────────────────────

            $this->pdo->commit();

            return [
                'order_id'   => $orderId,
                'order_code' => $orderCode
            ];

        } catch (Exception $e) {

            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // RECORD GIFT WRAPPING (one row per wrapped item)
    // Mirrors the website's CheckoutController::processPayment()
    // (app/Http/Controllers/Frontend/CheckoutController.php:711-724).
    //
    // $items — the same per-item array Checkout::preview() reads, each
    // optionally carrying 'gift_wrap' (bool) and 'gift_fee' (float, already
    // computed by Checkout::preview()).
    // ==========================================================

    public function recordGiftWrapping(int $orderId, array $items): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_order_gift_wrapping
                (order_id, product_id, wrap_selected, wrap_price)
            VALUES (?, ?, 1, ?)
        ");

        foreach ($items as $item) {
            if (empty($item['gift_wrap'])) {
                continue;
            }

            $stmt->execute([
                $orderId,
                (int) ($item['product_id'] ?? 0),
                (float) ($item['gift_fee'] ?? 0),
            ]);
        }
    }

    // ==========================================================
    // RECORD EXPEDITE (single combined row per order)
    // Mirrors the website's CheckoutController::processPayment()
    // (app/Http/Controllers/Frontend/CheckoutController.php:726-758) —
    // one row per order, selected_items lists every expedited
    // product/variant/quantity, selected_time is the first selected time
    // window (matches the website's own — fragile but intentional —
    // behavior of picking $selectedTimes[0] after sorting).
    // ==========================================================

    public function recordExpedite(int $orderId, array $items, float $expediteTotal): void
    {
        $selectedTimes = [];
        $selectedItems = [];

        foreach ($items as $item) {
            if (empty($item['expedite_time'])) {
                continue;
            }

            $selectedTimes[] = (string) $item['expedite_time'];
            $selectedItems[] = [
                'product_id' => (int) ($item['product_id'] ?? 0),
                'variant_id' => $item['variant_id'] ?? null,
                'quantity'   => (int) ($item['quantity'] ?? 1),
            ];
        }

        if (empty($selectedTimes)) {
            return;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_order_expedite
                (order_id, selected_time, extra_fee, selected_items, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");

        $stmt->execute([
            $orderId,
            $selectedTimes[0],
            $expediteTotal,
            json_encode($selectedItems),
        ]);
    }

    // ==========================================================
    // STORE GATEWAY REFERENCE
    // ==========================================================

    public function storeGatewayReference(
        int $orderId,
        string $reference,
        string $gatewaySlug
    ): void {

        switch ($gatewaySlug) {

            case 'mpesa':

                $stmt = $this->pdo->prepare("
                    UPDATE isk_orders
                    SET mpesa_checkout_request_id = :reference
                    WHERE id = :order_id
                ");

                $stmt->execute([
                    'reference' => $reference,
                    'order_id'  => $orderId
                ]);

                break;

            default:
                throw new RuntimeException(
                    "Unsupported gateway: {$gatewaySlug}"
                );
        }
    }

    // ==========================================================
    // MARK AS PAID (IDEMPOTENT)
    // ==========================================================

    public function markAsPaid(int $orderId): void
    {
        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare("
                SELECT payment_status, stock_deducted
                FROM isk_orders
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new Exception('Order not found.');
            }

            // Already paid? Idempotent
            if (strtolower($order['payment_status']) === 'paid') {
                $this->pdo->rollBack();
                return;
            }

            $update = $this->pdo->prepare("
                UPDATE isk_orders
                SET payment_status = 'paid',
                    status = 'processing',
                    updated_at = NOW()
                WHERE id = ?
            ");

            $update->execute([$orderId]);

            $this->deductStock($orderId);

            $this->pdo->commit();

        } catch (Exception $e) {

            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // MARK AS CANCELLED (webhook-driven — e.g. user dismissed the
    // M-Pesa STK prompt before entering a PIN). Idempotent.
    //
    // payment_status has no 'cancelled' value in its enum
    // (pending|paid|processing|failed|refunded), so this is recorded
    // as 'failed' — same terminal, unpaid outcome as markAsFailed(),
    // kept as a separate method only so callers/notifications can use
    // a distinct, more accurate status label ('cancelled' vs 'failed').
    // ==========================================================

    public function markAsCancelled(int $orderId): void
    {
        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare("
                SELECT payment_status
                FROM isk_orders
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new Exception('Order not found.');
            }

            if (in_array(strtolower($order['payment_status']), ['paid', 'failed'], true)) {
                $this->pdo->rollBack();
                return;
            }

            $update = $this->pdo->prepare("
                UPDATE isk_orders
                SET payment_status = 'failed',
                    updated_at = NOW()
                WHERE id = ?
            ");

            $update->execute([$orderId]);

            $this->pdo->commit();

        } catch (Exception $e) {

            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // MARK AS FAILED (webhook-driven — payment attempted but
    // declined/insufficient funds/timeout). Idempotent.
    // ==========================================================

    public function markAsFailed(int $orderId): void
    {
        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare("
                SELECT payment_status
                FROM isk_orders
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new Exception('Order not found.');
            }

            if (in_array(strtolower($order['payment_status']), ['paid', 'failed'], true)) {
                $this->pdo->rollBack();
                return;
            }

            $update = $this->pdo->prepare("
                UPDATE isk_orders
                SET payment_status = 'failed',
                    updated_at = NOW()
                WHERE id = ?
            ");

            $update->execute([$orderId]);

            $this->pdo->commit();

        } catch (Exception $e) {

            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // LIST ORDERS (PAGINATED)
    // ==========================================================

    public function list(
        int $userId,
        int $page = 1,
        int $perPage = 10,
        ?string $status = null
    ): array {

        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $where  = "WHERE user_id = :user_id";
        $params = ['user_id' => $userId];

        if ($status) {
            $where .= " AND status = :status";
            $params['status'] = $status;
        }

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_orders
            {$where}
        ");

        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_orders
            {$where}
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Bulk-attach return status per order (one extra query total, not
        // per-row) — lets the app show a "Returned" filter/badge without a
        // separate round trip per order.
        $returnStatuses = $this->orderReturn->getStatusesForOrders(
            array_column($orders, 'id')
        );
        foreach ($orders as &$row) {
            $row['return_status'] = $returnStatuses[(int) $row['id']] ?? null;
        }
        unset($row);

        return [
            'data' => $orders,
            'pagination' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
            ],
        ];
    }

    // ==========================================================
    // GET ORDER DETAILS
    // ==========================================================

    public function findWithItems(int $userId, int $orderId): ?array
    {

        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_orders
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        $items = $this->orderItems->getByOrder($orderId);

        // -------------------
        // Gift wrapping + expedite — mirrors the website's
        // Client\OrderController::show() (app/Http/Controllers/Client/
        // OrderController.php:53-58), read-only reference, not modified.
        // -------------------

        $giftWrapStmt = $this->pdo->prepare("
            SELECT ogw.*, p.name AS product_name
            FROM isk_order_gift_wrapping ogw
            LEFT JOIN isk_products p ON p.id = ogw.product_id
            WHERE ogw.order_id = ?
        ");
        $giftWrapStmt->execute([$orderId]);
        $giftWrapping = $giftWrapStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $expediteStmt = $this->pdo->prepare("
            SELECT * FROM isk_order_expedite WHERE order_id = ? LIMIT 1
        ");
        $expediteStmt->execute([$orderId]);
        $expedite = $expediteStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        // Return/refund status — independent of the order's own lifecycle
        // status (confirmed: admin approve/reject/refund only ever touches
        // isk_order_returns, never isk_orders).
        $return = $this->orderReturn->getForOrder($orderId);

        return [
            'order'         => $order,
            'items'         => $items,
            'gift_wrapping' => $giftWrapping,
            'expedite'      => $expedite,
            'return'        => $return,
        ];
    }

    // ==========================================================
    // FIND ORDER FOR STATUS (User Scoped)
    // ==========================================================

    public function findForStatus(int $userId, int $orderId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                id,
                order_code,
                status,
                payment_status,
                total,
                currency,
                mpesa_checkout_request_id,
                created_at
            FROM isk_orders
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$orderId, $userId]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    // ==========================================================
    // CANCEL ORDER (customer-initiated)
    // POST /v3/orders/{id}/cancel  [auth]
    // ==========================================================

    /**
     * Mirrors the web client portal's Client\OrderController::cancel():
     *   - Only orders still 'pending' or 'processing' can be cancelled.
     *   - Stock is restored only if payment_status is 'refunded', 'pending',
     *     or 'failed' — NOT if already 'paid' (a paid+cancelled order needs
     *     a manual refund review before anything is restocked).
     *
     * Returns the updated order on success, or null with $reason set.
     */
    public function cancel(int $userId, int $orderId, string &$reason): ?array
    {
        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare("
                SELECT id, status, payment_status, stock_deducted
                FROM isk_orders
                WHERE id = ? AND user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$orderId, $userId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $this->pdo->rollBack();
                $reason = 'Order not found.';
                return null;
            }

            if (!in_array($order['status'], ['pending', 'processing'], true)) {
                $this->pdo->rollBack();
                $reason = 'This order can no longer be cancelled.';
                return null;
            }

            $update = $this->pdo->prepare("
                UPDATE isk_orders
                SET status = 'cancelled', updated_at = NOW()
                WHERE id = ?
            ");
            $update->execute([$orderId]);

            $restorable = in_array($order['payment_status'], ['refunded', 'pending', 'failed'], true);

            if ($restorable && (int) $order['stock_deducted'] === 1) {
                $items = $this->orderItems->getByOrder($orderId);
                $this->orderItems->restoreStock($items);

                $this->pdo->prepare("
                    UPDATE isk_orders SET stock_deducted = 0 WHERE id = ?
                ")->execute([$orderId]);
            }

            $this->pdo->commit();

            return $this->findForStatus($userId, $orderId);

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // RETRY PAYMENT
    // ==========================================================

    public function retryPayment(int $userId, int $orderId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, payment_status, total, currency, phone
            FROM isk_orders
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Order not found.');
        }

        if (strtolower($order['payment_status']) === 'paid') {
            return [
                'order_id' => (int)$order['id'],
                'status'   => 'paid',
                'message'  => 'Order already paid.'
            ];
        }

        return [
            'order_id'       => (int)$order['id'],
            'payment_status' => $order['payment_status'],
            'amount'         => (float)$order['total'],
            'currency'       => $order['currency'],
            'phone'          => $order['phone']
        ];
    }

    // ==========================================================
    // INTERNAL STOCK DEDUCTION
    // ==========================================================

    private function deductStock(int $orderId): void
    {
        $check = $this->pdo->prepare("
            SELECT stock_deducted
            FROM isk_orders
            WHERE id = ?
        ");

        $check->execute([$orderId]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        if (!$row || (int)$row['stock_deducted'] === 1) {
            return;
        }

        $items = $this->orderItems->getByOrder($orderId);

        $this->orderItems->deductStock($items);

        $mark = $this->pdo->prepare("
            UPDATE isk_orders
            SET stock_deducted = 1
            WHERE id = ?
        ");

        $mark->execute([$orderId]);
    }
}
