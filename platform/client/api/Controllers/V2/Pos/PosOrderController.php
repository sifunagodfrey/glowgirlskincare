<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Services\PosMpesaPaymentService;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;

/*
 * PosOrderController
 *
 * Creates POS sales in isk_pos_orders (dedicated POS table, separate from
 * isk_orders which belongs to the Isokoni marketplace).
 *
 * Routes (Bearer token required, active subscription required):
 *   POST /pos/orders             store()   create a POS sale
 *   GET  /pos/orders             index()   list orders for vendor
 *   POST /pos/orders/{id}/refund refund()  process a refund
 *
 * Resolves feedback entries: 8 (customer/loyalty), 10 (discount), 11 (refund)
 */
class PosOrderController
{
    private PDO             $pdo;
    private Vendor          $vendor;
    private PosSubscription $subscription;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->vendor       = new Vendor($pdo);
        $this->subscription = new PosSubscription($pdo);
    }

    /* ==========================================================
       CREATE POS SALE
       POST /pos/orders  [auth]
       ========================================================== */

    public function store(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'session_id'     => 'required|integer',
                'payment_method' => 'required|in:cash,mpesa,wallet,card,split,voucher',
                'items'          => 'required',
            ]);
            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }
            if (empty($body['items']) || !is_array($body['items'])) {
                return Response::badRequest('At least one item is required.');
            }

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $sub = $this->subscription->getCurrent($vendor['id']);
            if (!$sub || !$sub['pos_enabled']) {
                return Response::forbidden('No active POS subscription.');
            }

            $sessionId = (int) $body['session_id'];
            $sessionStmt = $this->pdo->prepare(
                "SELECT id FROM isk_pos_sessions WHERE id = ? AND vendor_id = ? AND status = 'open' LIMIT 1"
            );
            $sessionStmt->execute([$sessionId, $vendor['id']]);
            if (!$sessionStmt->fetch()) {
                return Response::badRequest('No open session found with that ID for this vendor.');
            }

            /* --- Validate items --- */
            $items      = [];
            $subtotal   = 0.0;
            $totalItems = 0;

            foreach ($body['items'] as $item) {
                if (empty($item['product_id']) || empty($item['quantity'])) {
                    return Response::badRequest('Each item requires product_id and quantity.');
                }
                $productId = (int) $item['product_id'];
                $quantity  = (float) $item['quantity'];
                if ($quantity <= 0) {
                    return Response::badRequest("Invalid quantity for product ID {$productId}.");
                }

                $prodStmt = $this->pdo->prepare(
                    "SELECT id, name, price, stock_quantity, sku FROM isk_products
                     WHERE id = ? AND vendor_id = ? AND is_active = 1 LIMIT 1"
                );
                $prodStmt->execute([$productId, $vendor['id']]);
                $product = $prodStmt->fetch(PDO::FETCH_ASSOC);
                if (!$product) {
                    return Response::badRequest("Product ID {$productId} not found or does not belong to your store.");
                }

                $unitPrice    = isset($item['unit_price']) ? (float) $item['unit_price'] : (float) $product['price'];
                $itemDiscount = (float) ($item['discount'] ?? 0);
                $taxRate      = (float) ($item['tax_rate'] ?? 0);
                $taxAmount    = round((($unitPrice * $quantity) - $itemDiscount) * ($taxRate / 100), 2);
                $lineTotal    = round(($unitPrice * $quantity) - $itemDiscount, 2);

                $items[]      = [
                    'product_id'   => $productId,
                    'product_name' => $product['name'],
                    'sku'          => $product['sku'],
                    'unit_price'   => $unitPrice,
                    'quantity'     => $quantity,
                    'discount'     => $itemDiscount,
                    'tax_rate'     => $taxRate,
                    'tax_amount'   => $taxAmount,
                    'line_total'   => $lineTotal,
                ];
                $subtotal   += $lineTotal;
                $totalItems += $quantity;
            }

            $orderDiscount = (float) ($body['discount'] ?? 0);
            $taxTotal      = array_sum(array_column($items, 'tax_amount'));

            /* --- Loyalty redemption --- */
            $rawCustomerId       = isset($body['customer_id']) ? (int) $body['customer_id'] : null;
            $loyaltyPointsRedeem = isset($body['loyalty_points_redeem']) ? (int) $body['loyalty_points_redeem'] : 0;
            $loyaltyDiscount     = 0.0;
            $loyaltyRule         = null;

            /*
             * Validate customer_id belongs to this vendor before using it.
             * The Flutter app can send a local SQLite ID that has no matching row
             * on the server, which causes a FK constraint failure. We verify the
             * ID exists in isk_pos_customers for this vendor; if not we fall back
             * to a phone lookup, then NULL. The FK is ON DELETE SET NULL so NULL
             * is always safe.
             */
            $customerId    = null;
            $customerPhone = $body['customer_phone'] ?? null;

            if ($rawCustomerId) {
                $cvStmt = $this->pdo->prepare(
                    "SELECT id FROM isk_pos_customers WHERE id = ? AND vendor_id = ? LIMIT 1"
                );
                $cvStmt->execute([$rawCustomerId, $vendor['id']]);
                $customerId = $cvStmt->fetchColumn() ?: null;
            }

            if (!$customerId && !empty($customerPhone)) {
                $cpStmt = $this->pdo->prepare(
                    "SELECT id FROM isk_pos_customers WHERE vendor_id = ? AND phone = ? LIMIT 1"
                );
                $cpStmt->execute([$vendor['id'], $customerPhone]);
                $customerId = $cpStmt->fetchColumn() ?: null;
            }

            if ($customerId && $loyaltyPointsRedeem > 0) {
                $ruleStmt = $this->pdo->prepare(
                    "SELECT * FROM isk_pos_loyalty_rules WHERE vendor_id = ? AND is_active = 1 LIMIT 1"
                );
                $ruleStmt->execute([$vendor['id']]);
                $loyaltyRule = $ruleStmt->fetch(PDO::FETCH_ASSOC);

                if ($loyaltyRule) {
                    $custStmt = $this->pdo->prepare(
                        "SELECT loyalty_points FROM isk_pos_customers WHERE id = ? AND vendor_id = ? LIMIT 1"
                    );
                    $custStmt->execute([$customerId, $vendor['id']]);
                    $cust = $custStmt->fetch(PDO::FETCH_ASSOC);
                    if ($cust && (int) $cust['loyalty_points'] >= $loyaltyPointsRedeem) {
                        $loyaltyDiscount = round($loyaltyPointsRedeem * (float) $loyaltyRule['kes_per_point'], 2);
                    } else {
                        $loyaltyPointsRedeem = 0;
                    }
                }
            }

            $total = max(0, $subtotal - $orderDiscount - $loyaltyDiscount);

            $mpesaReference = isset($body['mpesa_reference']) ? trim((string) $body['mpesa_reference']) : null;
            $paymentStatus  = 'paid';

            if ($body['payment_method'] === 'mpesa') {
                $paymentStatus = $this->mpesaPaymentStatus((int) $vendor['id'], $mpesaReference);
            }

            $this->pdo->beginTransaction();
            try {
                $localId   = $body['local_id'] ?? null;
                $orderCode = 'POS-' . strtoupper($vendor['store_id']) . '-' . date('YmdHis') . rand(10, 99);

                /* --- Insert isk_pos_orders --- */
                $this->pdo->prepare("
                    INSERT INTO isk_pos_orders
                        (vendor_id, store_id, order_code, session_id, subscription_id, device_id, cashier_name,
                         cashier_user_id, customer_id, customer_phone, payment_method, payment_status,
                         mpesa_reference, subtotal, discount, discount_type, tax_amount,
                         loyalty_discount, total, amount_tendered, change_given,
                         loyalty_points_earned, loyalty_points_redeemed, notes, local_id, synced_at)
                    VALUES
                        (:vendor_id, :store_id, :order_code, :session_id, :subscription_id, :device_id, :cashier_name,
                         :cashier_uid, :customer_id, :customer_phone, :payment_method, :payment_status,
                         :mpesa_ref, :subtotal, :discount, :discount_type, :tax_amount,
                         :loyalty_disc, :total, :tendered, :change_given,
                         0, :loyalty_redeemed, :notes, :local_id, NOW())
                ")->execute([
                    ':vendor_id'       => $vendor['id'],
                    ':store_id'        => $vendor['store_id'],
                    ':order_code'      => $orderCode,
                    ':session_id'      => $sessionId,
                    ':subscription_id' => $sub['id'] ?? null,
                    ':device_id'       => $body['device_id'] ?? null,
                    ':cashier_name'    => $body['cashier_name'] ?? null,
                    ':cashier_uid'     => $body['cashier_user_id'] ?? null,
                    ':customer_id'     => $customerId,
                    ':customer_phone'  => $customerPhone,
                    ':payment_method'  => $body['payment_method'],
                    ':payment_status'  => $paymentStatus,
                    ':mpesa_ref'       => $mpesaReference !== '' ? $mpesaReference : null,
                    ':subtotal'        => $subtotal,
                    ':discount'        => $orderDiscount,
                    ':discount_type'   => $body['discount_type'] ?? 'fixed',
                    ':tax_amount'      => $taxTotal,
                    ':loyalty_disc'    => $loyaltyDiscount,
                    ':total'           => $total,
                    ':tendered'        => $body['amount_tendered'] ?? null,
                    ':change_given'    => $body['change_given'] ?? null,
                    ':loyalty_redeemed'=> $loyaltyPointsRedeem,
                    ':notes'           => $body['notes'] ?? null,
                    ':local_id'        => $localId,
                ]);
                $orderId = (int) $this->pdo->lastInsertId();

                if ($body['payment_method'] === 'mpesa' && $mpesaReference !== null && $mpesaReference !== '') {
                    $linked = (new PosMpesaPaymentService($this->pdo))
                        ->linkOrder((int) $vendor['id'], $mpesaReference, $orderId, $orderCode);

                    if (!$linked && $paymentStatus === 'paid') {
                        $this->pdo->prepare("UPDATE isk_pos_orders SET payment_status = 'pending' WHERE id = ?")
                            ->execute([$orderId]);
                    }
                }

                /* --- Insert line items + deduct stock --- */
                $itemStmt = $this->pdo->prepare("
                    INSERT INTO isk_pos_order_items
                        (order_id, product_id, product_name, sku, unit_price,
                         quantity, discount, tax_rate, tax_amount, line_total)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($items as $item) {
                    $itemStmt->execute([
                        $orderId, $item['product_id'], $item['product_name'], $item['sku'],
                        $item['unit_price'], $item['quantity'], $item['discount'],
                        $item['tax_rate'], $item['tax_amount'], $item['line_total'],
                    ]);
                    $this->pdo->prepare(
                        "UPDATE isk_products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?"
                    )->execute([$item['quantity'], $item['product_id']]);

                    /* Stock adjustment audit trail */
                    $this->pdo->prepare("
                        INSERT INTO isk_pos_stock_adjustments
                            (vendor_id, product_id, order_id, type, quantity, reason, reference)
                        VALUES (?, ?, ?, 'sale', ?, 'POS sale', ?)
                    ")->execute([$vendor['id'], $item['product_id'], $orderId, -$item['quantity'], $orderCode]);
                }

                /* --- Loyalty: calculate points earned --- */
                $pointsEarned = 0;
                if ($customerId) {
                    if (!$loyaltyRule) {
                        $ruleStmt2 = $this->pdo->prepare(
                            "SELECT * FROM isk_pos_loyalty_rules WHERE vendor_id = ? AND is_active = 1 LIMIT 1"
                        );
                        $ruleStmt2->execute([$vendor['id']]);
                        $loyaltyRule = $ruleStmt2->fetch(PDO::FETCH_ASSOC);
                    }
                    if ($loyaltyRule && $total >= (float) $loyaltyRule['min_purchase_amount']) {
                        $pointsEarned = (int) floor(($total / (float) $loyaltyRule['unit_amount']) * (int) $loyaltyRule['points_per_unit']);
                        if ($loyaltyRule['points_per_sale_cap']) {
                            $pointsEarned = min($pointsEarned, (int) $loyaltyRule['points_per_sale_cap']);
                        }
                    }

                    /*
                     * Spend, visits and last-seen are recorded for every sale
                     * with a customer attached, whether or not points moved.
                     *
                     * These were previously inside the points condition below,
                     * so a vendor with no loyalty rule, or a sale under the
                     * rule's minimum, left the customer showing no spend, no
                     * visits and no last visit however much they had bought.
                     * Purchase history is not a loyalty feature.
                     */
                    $delta = $pointsEarned - $loyaltyPointsRedeem;
                    $this->pdo->prepare("
                        UPDATE isk_pos_customers
                        SET loyalty_points = GREATEST(0, loyalty_points + ?),
                            total_spent    = total_spent + ?,
                            total_visits   = total_visits + 1,
                            last_visit_at  = NOW()
                        WHERE id = ? AND vendor_id = ?
                    ")->execute([$delta, $total, $customerId, $vendor['id']]);

                    if ($pointsEarned > 0 || $loyaltyPointsRedeem > 0) {
                        /* Fetch new balance */
                        $balStmt = $this->pdo->prepare(
                            "SELECT loyalty_points FROM isk_pos_customers WHERE id = ? LIMIT 1"
                        );
                        $balStmt->execute([$customerId]);
                        $newBalance = (int) ($balStmt->fetchColumn() ?: 0);

                        if ($pointsEarned > 0) {
                            $this->pdo->prepare("
                                INSERT INTO isk_pos_loyalty_transactions
                                    (vendor_id, customer_id, order_id, type, points, balance_after, kes_value)
                                VALUES (?, ?, ?, 'earn', ?, ?, ?)
                            ")->execute([$vendor['id'], $customerId, $orderId, $pointsEarned, $newBalance + $loyaltyPointsRedeem, $total]);
                        }
                        if ($loyaltyPointsRedeem > 0) {
                            $this->pdo->prepare("
                                INSERT INTO isk_pos_loyalty_transactions
                                    (vendor_id, customer_id, order_id, type, points, balance_after, kes_value)
                                VALUES (?, ?, ?, 'redeem', ?, ?, ?)
                            ")->execute([$vendor['id'], $customerId, $orderId, -$loyaltyPointsRedeem, $newBalance, $loyaltyDiscount]);
                        }

                        /* Update order with earned points */
                        $this->pdo->prepare(
                            "UPDATE isk_pos_orders SET loyalty_points_earned = ? WHERE id = ?"
                        )->execute([$pointsEarned, $orderId]);
                    }
                }

                /* --- Update session totals --- */
                $col = match ($body['payment_method']) {
                    'mpesa'  => 'total_mpesa_sales',
                    'card'   => 'total_card_sales',
                    default  => 'total_cash_sales',
                };
                $this->pdo->prepare("
                    UPDATE isk_pos_sessions
                    SET {$col}              = {$col} + ?,
                        total_orders        = total_orders + 1,
                        total_items_sold    = total_items_sold + ?,
                        total_discount_given= total_discount_given + ?,
                        updated_at          = NOW()
                    WHERE id = ?
                ")->execute([$total, $totalItems, $orderDiscount + $loyaltyDiscount, $sessionId]);

                /* --- System log --- */
                $this->pdo->prepare("
                    INSERT INTO isk_pos_system_logs (vendor_id, device_id, event_type, description, meta)
                    VALUES (?, ?, 'sale', ?, ?)
                ")->execute([
                    $vendor['id'],
                    $body['device_id'] ?? null,
                    "POS sale {$orderCode} — KES " . number_format($total, 2),
                    json_encode(['order_id' => $orderId, 'total' => $total, 'items' => count($items)]),
                ]);

                $this->pdo->commit();
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }

            return Response::success('POS sale recorded.', [
                'order_id'       => $orderId,
                'order_code'     => $orderCode,
                'total'          => $total,
                'discount'       => $orderDiscount,
                'payment_method' => $body['payment_method'],
                'payment_status' => $paymentStatus,
                'items'          => $items,
                'created_at'     => date('Y-m-d H:i:s'),
            ], statusCode: 201);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /* ==========================================================
       LIST POS ORDERS
       GET /pos/orders  [auth]
       ========================================================== */

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $page    = max(1, (int) ($query['page'] ?? 1));
            $perPage = min(50, (int) ($query['per_page'] ?? 20));
            $offset  = ($page - 1) * $perPage;

            $where  = 'WHERE o.vendor_id = ?';
            $params = [$vendor['id']];

            if (!empty($query['session_id'])) {
                $where    .= ' AND o.session_id = ?';
                $params[]  = (int) $query['session_id'];
            }
            if (isset($query['is_voided'])) {
                $where    .= ' AND o.is_voided = ?';
                $params[]  = (int) $query['is_voided'];
            }

            // Incremental pull, so a till or an admin device fetches only what
            // has changed since it last asked. Resolved against updated_at
            // where the table has one, so that a void reaches the client and
            // not just newly created orders.
            $stampCol = $this->changeColumn('isk_pos_orders');
            $since    = trim($query['since'] ?? '');
            if ($since !== '') {
                $where   .= " AND o.{$stampCol} > ?";
                $params[] = $since;
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_pos_orders o {$where}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT o.id, o.order_code, o.session_id, o.cashier_name,
                       o.customer_id, o.customer_phone, o.payment_method,
                       o.payment_status, o.total, o.discount, o.loyalty_discount,
                       o.loyalty_points_earned, o.is_voided, o.receipt_number,
                       o.notes, o.created_at, o.{$stampCol} AS changed_at
                FROM isk_pos_orders o
                {$where}
                ORDER BY o.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $params[] = $perPage;
            $params[] = $offset;
            $stmt->execute($params);

            return Response::success('POS orders fetched.', [
                'orders'     => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
                // The server's own clock, for the client to send back as
                // `since` next time. Using the till's clock instead would drop
                // records whenever the two disagree.
                'server_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch orders.');
        }
    }

    /* ==========================================================
       PROCESS REFUND
       POST /pos/orders/{id}/refund  [auth]
       Resolves: Entry 11
       ========================================================== */

    public function refund(array $request): string
    {
        try {
            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);
            $body    = $request['body'] ?? [];

            if (empty($body['reason']) || empty($body['items']) || !is_array($body['items'])) {
                return Response::badRequest('reason and items array are required.');
            }

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            /* Verify order belongs to this vendor */
            $orderStmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_orders WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $orderStmt->execute([$orderId, $vendor['id']]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) return Response::notFound('Order not found.');
            if ($order['is_voided']) return Response::badRequest('Cannot refund a voided order.');
            if ($order['payment_status'] === 'refunded') {
                return Response::badRequest('This order has already been fully refunded.');
            }

            $refundTotal  = 0.0;
            $refundItems  = [];

            foreach ($body['items'] as $item) {
                $orderItemId = (int) ($item['order_item_id'] ?? 0);
                $qty         = (float) ($item['quantity'] ?? 0);
                if ($orderItemId <= 0 || $qty <= 0) {
                    return Response::badRequest('Each refund item needs order_item_id and quantity.');
                }
                $oiStmt = $this->pdo->prepare(
                    "SELECT * FROM isk_pos_order_items WHERE id = ? AND order_id = ? LIMIT 1"
                );
                $oiStmt->execute([$orderItemId, $orderId]);
                $oi = $oiStmt->fetch(PDO::FETCH_ASSOC);
                if (!$oi) return Response::badRequest("Order item {$orderItemId} not found on this order.");
                if ($qty > (float) $oi['quantity']) {
                    return Response::badRequest("Cannot refund more than ordered quantity for item {$orderItemId}.");
                }

                $refundAmount  = round(($oi['unit_price'] * $qty), 2);
                $refundTotal  += $refundAmount;
                $refundItems[] = [
                    'order_item_id' => $orderItemId,
                    'product_name'  => $oi['product_name'],
                    'quantity'      => $qty,
                    'unit_price'    => $oi['unit_price'],
                    'refund_amount' => $refundAmount,
                    'product_id'    => $oi['product_id'],
                    'restock'       => (bool) ($item['restock'] ?? true),
                ];
            }

            $isFullRefund = (count($refundItems) === 1 && $refundTotal >= (float) $order['total']);
            $refundCode   = 'REF-' . strtoupper($vendor['store_id']) . '-' . date('YmdHis');

            $this->pdo->beginTransaction();
            try {
                $this->pdo->prepare("
                    INSERT INTO isk_pos_refunds
                        (vendor_id, order_id, refund_code, refund_method, total_refunded,
                         reason, notes, processed_by, approved_by, is_full_refund)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $vendor['id'], $orderId, $refundCode,
                    $body['refund_method'] ?? 'cash',
                    $refundTotal,
                    trim($body['reason']),
                    $body['notes'] ?? null,
                    $body['processed_by'] ?? null,
                    $body['approved_by'] ?? null,
                    $isFullRefund ? 1 : 0,
                ]);
                $refundId = (int) $this->pdo->lastInsertId();

                $riStmt = $this->pdo->prepare("
                    INSERT INTO isk_pos_refund_items
                        (refund_id, order_item_id, product_name, quantity, unit_price, refund_amount, restock)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($refundItems as $ri) {
                    $riStmt->execute([
                        $refundId, $ri['order_item_id'], $ri['product_name'],
                        $ri['quantity'], $ri['unit_price'], $ri['refund_amount'],
                        $ri['restock'] ? 1 : 0,
                    ]);
                    if ($ri['restock'] && $ri['product_id']) {
                        $this->pdo->prepare(
                            "UPDATE isk_products SET stock_quantity = stock_quantity + ? WHERE id = ?"
                        )->execute([$ri['quantity'], $ri['product_id']]);
                        $this->pdo->prepare("
                            INSERT INTO isk_pos_stock_adjustments
                                (vendor_id, product_id, order_id, type, quantity, reason, reference)
                            VALUES (?, ?, ?, 'refund', ?, 'Refund', ?)
                        ")->execute([$vendor['id'], $ri['product_id'], $orderId, $ri['quantity'], $refundCode]);
                    }
                }

                /* Update order status */
                $newStatus = $isFullRefund ? 'refunded' : 'partial_refund';
                $this->pdo->prepare(
                    "UPDATE isk_pos_orders SET payment_status = ? WHERE id = ?"
                )->execute([$newStatus, $orderId]);

                /* Update session refund total */
                if ($order['session_id']) {
                    $this->pdo->prepare(
                        "UPDATE isk_pos_sessions SET total_refunds = total_refunds + ? WHERE id = ?"
                    )->execute([$refundTotal, $order['session_id']]);
                }

                $this->pdo->prepare("
                    INSERT INTO isk_pos_system_logs (vendor_id, event_type, description, meta)
                    VALUES (?, 'refund', ?, ?)
                ")->execute([
                    $vendor['id'],
                    "Refund {$refundCode} — KES " . number_format($refundTotal, 2),
                    json_encode(['refund_id' => $refundId, 'order_id' => $orderId]),
                ]);

                $this->pdo->commit();
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }

            return Response::success('Refund processed.', [
                'refund_id'      => $refundId,
                'refund_code'    => $refundCode,
                'total_refunded' => $refundTotal,
                'is_full_refund' => $isFullRefund,
                'items_count'    => count($refundItems),
            ]);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /**
     * Name of the column that moves when a row changes.
     *
     * Prefers updated_at, because a change that is not a creation, a voided
     * order or an adjusted loyalty balance, has to reach the client too, and
     * created_at never moves for those. Falls back to created_at where the
     * table has no updated_at, which still gives a working incremental pull
     * for new rows.
     *
     * The answer is held for the life of the request; the schema will not
     * change underneath one.
     */
    private static array $changeColumnCache = [];

    private function changeColumn(string $table): string
    {
        if (isset(self::$changeColumnCache[$table])) {
            return self::$changeColumnCache[$table];
        }

        $column = 'created_at';
        try {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE()
                   AND table_name = ?
                   AND column_name = 'updated_at'"
            );
            $stmt->execute([$table]);
            if ((int) $stmt->fetchColumn() > 0) {
                $column = 'updated_at';
            }
        } catch (Exception $e) {
            // Leave it at created_at: a working pull beats a failed request.
        }

        return self::$changeColumnCache[$table] = $column;
    }

    /**
     * An M-Pesa sale is paid when its reference (M-Pesa receipt or
     * CheckoutRequestID) is a confirmed payment in the store's payments inbox
     * that no other recorded sale has used, or a confirmed STK push.
     * Otherwise it stays pending until the STK callback confirms it.
     */
    private function mpesaPaymentStatus(int $vendorId, ?string $reference): string
    {
        if ($reference === null || $reference === '') {
            return 'pending';
        }

        try {
            $payment = (new PosMpesaPaymentService($this->pdo))->findByReference($vendorId, $reference);
            if ($payment) {
                return $payment['claimed_order_id'] === null ? 'paid' : 'pending';
            }

            $stmt = $this->pdo->prepare("
                SELECT 1 FROM isk_pos_stk_requests
                WHERE vendor_id = ?
                  AND status    = 'confirmed'
                  AND (mpesa_receipt = ? OR checkout_request_id = ?)
                LIMIT 1
            ");
            $stmt->execute([$vendorId, $reference, $reference]);

            return $stmt->fetchColumn() ? 'paid' : 'pending';
        } catch (Exception $e) {
            return 'pending';
        }
    }
}
