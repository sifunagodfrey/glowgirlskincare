<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;
use Isokoni\Api\Core\Services\PosMpesaPaymentService;

/**
 * PosOfflineSyncController
 *
 * Processes offline actions queued by the POS device.
 *
 * When the POS loses internet, it queues actions locally in SQLite.
 * On reconnect it POSTs the queue here. Each action is idempotent
 * via local_ref (UUID from the device).
 *
 * Queue table: isk_pos_offline_queue (legacy, kept for compatibility)
 * Sales now write to isk_pos_orders + isk_pos_order_items (not isk_orders).
 *
 * Routes (auth + active subscription required):
 *   POST /pos/offline/sync    sync()    process queued actions
 *   GET  /pos/offline/status  status()  check pending/failed items
 *
 * On every authenticated request the middleware must also run:
 *   UPDATE isk_pos_sync_queue SET status='pending' WHERE status='processing'
 * to recover items stuck from a mid-sync crash.
 */
class PosOfflineSyncController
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
       SYNC OFFLINE QUEUE
       POST /pos/offline/sync  [auth]

       Body: {
         "actions": [
           {
             "local_ref":         "uuid-v4",
             "action_type":       "sale" | "stock_update" | "customer" | "purchase_order",
             "created_at_device": "2026-06-12T10:30:00",
             "session_id":        12,
             "payload":           { ...action-specific fields... }
           }
         ]
       }
       ========================================================== */

    public function sync(array $request): string
    {
        try {
            $userId  = (int) ($request['auth']['id'] ?? 0);
            $body    = $request['body'] ?? [];
            $actions = $body['actions'] ?? [];

            if (!is_array($actions) || empty($actions)) {
                return Response::badRequest('actions array is required and must not be empty.');
            }

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $sub = $this->subscription->getCurrent($vendor['id']);
            if (!$sub || !$sub['pos_enabled']) {
                return Response::forbidden('No active POS subscription.');
            }

            $results = [];

            foreach ($actions as $action) {
                $localRef   = $action['local_ref']         ?? null;
                $actionType = $action['action_type']       ?? null;
                $payload    = $action['payload']           ?? [];
                $deviceTime = $action['created_at_device'] ?? date('Y-m-d H:i:s');
                $sessionId  = isset($action['session_id']) ? (int) $action['session_id'] : null;

                if (!$localRef || !$actionType) {
                    $results[] = ['local_ref' => $localRef, 'status' => 'failed',
                                  'error' => 'local_ref and action_type are required.'];
                    continue;
                }

                /* --- Idempotency check --- */
                $dupStmt = $this->pdo->prepare("
                    SELECT id, status FROM isk_pos_offline_queue
                    WHERE vendor_id = ? AND local_ref = ? LIMIT 1
                ");
                $dupStmt->execute([$vendor['id'], $localRef]);
                $existing = $dupStmt->fetch(PDO::FETCH_ASSOC);

                if ($existing && $existing['status'] === 'synced') {
                    $results[] = ['local_ref' => $localRef, 'status' => 'duplicate'];
                    continue;
                }

                /* --- Upsert queue record --- */
                if (!$existing) {
                    $this->pdo->prepare("
                        INSERT INTO isk_pos_offline_queue
                            (vendor_id, session_id, action_type, payload,
                             local_ref, created_at_device, status)
                        VALUES (?, ?, ?, ?, ?, ?, 'pending')
                    ")->execute([
                        $vendor['id'], $sessionId, $actionType,
                        json_encode($payload), $localRef, $deviceTime,
                    ]);
                    $queueId = (int) $this->pdo->lastInsertId();
                } else {
                    $queueId = (int) $existing['id'];
                }

                /* --- Process --- */
                try {
                    $result = $this->processAction($actionType, $payload, $vendor, $userId, $sessionId, $sub);

                    $this->pdo->prepare(
                        "UPDATE isk_pos_offline_queue SET status='synced', synced_at=NOW() WHERE id=?"
                    )->execute([$queueId]);

                    $results[] = ['local_ref' => $localRef, 'status' => 'synced', 'result' => $result];

                } catch (\Throwable $e) {
                    try {
                        $this->pdo->prepare("
                            UPDATE isk_pos_offline_queue
                            SET status='failed', retry_count=retry_count+1, error_message=?
                            WHERE id=?
                        ")->execute([substr($e->getMessage(), 0, 500), $queueId]);
                    } catch (\Throwable $_) {}

                    $results[] = ['local_ref' => $localRef, 'status' => 'failed', 'error' => $e->getMessage()];
                }
            }

            $synced    = count(array_filter($results, fn($r) => $r['status'] === 'synced'));
            $failed    = count(array_filter($results, fn($r) => $r['status'] === 'failed'));
            $duplicate = count(array_filter($results, fn($r) => $r['status'] === 'duplicate'));

            return Response::success("Sync complete. Synced: {$synced}, Failed: {$failed}, Duplicate: {$duplicate}.", [
                'results' => $results,
                'summary' => compact('synced', 'failed', 'duplicate'),
            ]);

        } catch (\Throwable $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /* ==========================================================
       QUEUE STATUS
       GET /pos/offline/status  [auth]
       ========================================================== */

    public function status(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            /* Legacy queue summary */
            $stmt = $this->pdo->prepare("
                SELECT action_type, status, COUNT(*) AS count
                FROM isk_pos_offline_queue
                WHERE vendor_id = ?
                GROUP BY action_type, status
            ");
            $stmt->execute([$vendor['id']]);

            /* New sync queue summary */
            $sqStmt = $this->pdo->prepare("
                SELECT entity_type, status, COUNT(*) AS count
                FROM isk_pos_sync_queue
                WHERE vendor_id = ?
                GROUP BY entity_type, status
            ");
            $sqStmt->execute([$vendor['id']]);

            $failedStmt = $this->pdo->prepare("
                SELECT id, local_ref, action_type, error_message, retry_count, created_at_device
                FROM isk_pos_offline_queue
                WHERE vendor_id = ? AND status = 'failed'
                ORDER BY created_at_device DESC LIMIT 20
            ");
            $failedStmt->execute([$vendor['id']]);

            return Response::success('Offline queue status.', [
                'legacy_queue'  => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'sync_queue'    => $sqStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'failed_items'  => $failedStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);

        } catch (\Throwable $e) {
            return Response::serverError('Failed to fetch queue status: ' . $e->getMessage());
        }
    }

    /* ==========================================================
       SERVER LOGS
       GET /pos/offline/logs  [auth]
       Returns recent isk_pos_system_logs entries for this vendor.
       Query params: limit (default 50, max 200), event_type
       ========================================================== */

    public function logs(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $limit     = min(200, max(1, (int) ($query['limit'] ?? 50)));
            $eventType = $query['event_type'] ?? null;

            $where  = 'WHERE vendor_id = ?';
            $params = [$vendor['id']];

            if ($eventType) {
                $where    .= ' AND event_type = ?';
                $params[]  = $eventType;
            }

            $stmt = $this->pdo->prepare(
                "SELECT id, device_id, event_type, description, meta, created_at
                 FROM isk_pos_system_logs
                 {$where}
                 ORDER BY created_at DESC
                 LIMIT {$limit}"
            );
            $stmt->execute($params);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            /* Decode meta JSON for each row */
            foreach ($logs as &$row) {
                if (!empty($row['meta'])) {
                    $decoded = json_decode($row['meta'], true);
                    $row['meta'] = is_array($decoded) ? $decoded : $row['meta'];
                }
            }
            unset($row);

            return Response::success('System logs.', ['logs' => $logs, 'count' => count($logs)]);

        } catch (\Throwable $e) {
            return Response::serverError('Failed to fetch logs: ' . $e->getMessage());
        }
    }

    /* ==========================================================
       ACTION PROCESSORS
       ========================================================== */

    private function processAction(
        string $actionType,
        array  $payload,
        array  $vendor,
        int    $userId,
        ?int   $sessionId,
        array  $sub = []
    ): array {
        return match ($actionType) {
            'sale'           => $this->processSale($payload, $vendor, $sessionId, $sub),
            'stock_update'   => $this->processStockUpdate($payload, $vendor),
            'customer'       => $this->processCustomer($payload, $vendor),
            'purchase_order' => $this->processPurchaseOrder($payload, $vendor),
            default          => throw new Exception("Unsupported action_type: {$actionType}"),
        };
    }

    /**
     * Process an offline sale.
     * Writes to isk_pos_orders + isk_pos_order_items (NOT isk_orders).
     * This keeps POS sales completely separate from marketplace orders.
     */
    private function processSale(array $payload, array $vendor, ?int $sessionId, array $sub = []): array
    {
        if (empty($payload['items'])) {
            throw new Exception('Sale payload must include items.');
        }

        /* Check idempotency via local_id on isk_pos_orders */
        $localId = $payload['local_id'] ?? null;
        if ($localId) {
            $dupCheck = $this->pdo->prepare(
                "SELECT id, order_code FROM isk_pos_orders WHERE vendor_id = ? AND local_id = ? LIMIT 1"
            );
            $dupCheck->execute([$vendor['id'], $localId]);
            $dup = $dupCheck->fetch(PDO::FETCH_ASSOC);
            if ($dup) {
                return ['order_id' => $dup['id'], 'order_code' => $dup['order_code'], 'duplicate' => true];
            }
        }

        $items      = $payload['items'];
        $subtotal   = 0.0;
        $totalItems = 0;
        $orderItems = [];

        foreach ($items as $item) {
            /* Use server_product_id (isk_products.id) when available.
               Falls back to product_id (local SQLite id) for POS-only products. */
            $serverProductId = isset($item['server_product_id']) && $item['server_product_id']
                ? (int) $item['server_product_id']
                : null;
            $localProductId  = (int) ($item['product_id'] ?? 0);
            $resolvedId      = $serverProductId ?? $localProductId;

            $quantity  = (float) ($item['quantity']   ?? 0);
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $discount  = (float) ($item['discount']   ?? 0);
            $taxRate   = (float) ($item['tax_rate']   ?? 0);

            if ($quantity <= 0) {
                throw new Exception("Invalid item quantity: {$quantity}");
            }

            $productName = $item['product_name'] ?? "Product #{$resolvedId}";
            $sku         = $item['sku'] ?? null;

            /* Try to find the product on the server by its primary key first */
            $foundProductId = null;
            if ($resolvedId > 0) {
                $prodStmt = $this->pdo->prepare(
                    "SELECT id, name, sku FROM isk_products WHERE id = ? AND vendor_id = ? LIMIT 1"
                );
                $prodStmt->execute([$resolvedId, $vendor['id']]);
                $product = $prodStmt->fetch(PDO::FETCH_ASSOC);
                if ($product) {
                    $foundProductId = (int) $product['id'];
                    $productName    = $product['name'];
                    $sku            = $product['sku'] ?? $sku;
                }
            }

            /* Fall back to SKU lookup — the local product ID will not match the server
               when the product was created on the device and never synced as a product_create. */
            if (!$foundProductId && !empty($sku)) {
                $skuStmt = $this->pdo->prepare(
                    "SELECT id, name, sku FROM isk_products WHERE sku = ? AND vendor_id = ? LIMIT 1"
                );
                $skuStmt->execute([$sku, $vendor['id']]);
                $bySkuProduct = $skuStmt->fetch(PDO::FETCH_ASSOC);
                if ($bySkuProduct) {
                    $foundProductId = (int) $bySkuProduct['id'];
                    $productName    = $bySkuProduct['name'];
                    $sku            = $bySkuProduct['sku'] ?? $sku;
                }
            }

            /* Product not on server — create it for this vendor so stock
               can be tracked and it appears on the admin dashboard. */
            if (!$foundProductId) {
                /* Get default category */
                $defCat = $this->pdo->query(
                    "SELECT id FROM isk_product_categories WHERE parent_id IS NULL ORDER BY id ASC LIMIT 1"
                )->fetchColumn() ?: 2;

                /* Generate unique slug */
                $baseSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $productName), '-'));
                $slug     = $baseSlug;
                $si       = 1;
                while (true) {
                    $sc = $this->pdo->prepare("SELECT COUNT(*) FROM isk_products WHERE slug = ?");
                    $sc->execute([$slug]);
                    if ((int) $sc->fetchColumn() === 0) break;
                    $slug = $baseSlug . '-' . $si++;
                }

                /* Use INSERT IGNORE so a race condition or duplicate SKU from a
                   concurrent sync does not crash the transaction. */
                $this->pdo->prepare("
                    INSERT IGNORE INTO isk_products
                        (vendor_id, name, slug, price, stock_quantity,
                         category_id, sku, is_active, is_listed_online,
                         is_pos_only, currency, created_at, updated_at)
                    VALUES
                        (:vendor_id, :name, :slug, :price, :stock,
                         :category_id, :sku, 0, 0,
                         1, 'KES', NOW(), NOW())
                ")->execute([
                    ':vendor_id'   => $vendor['id'],
                    ':name'        => $productName,
                    ':slug'        => $slug,
                    ':price'       => $unitPrice,
                    ':stock'       => 0,
                    ':category_id' => (int) $defCat,
                    ':sku'         => $sku,
                ]);
                $insertedId = (int) $this->pdo->lastInsertId();

                if ($insertedId > 0) {
                    $foundProductId = $insertedId;
                    $this->pdo->prepare(
                        "INSERT IGNORE INTO isk_product_approvals (product_id, status) VALUES (?, 'pending')"
                    )->execute([$foundProductId]);
                } else {
                    /* INSERT IGNORE silently skipped due to a duplicate — re-fetch by SKU or name */
                    if (!empty($sku)) {
                        $reStmt = $this->pdo->prepare(
                            "SELECT id FROM isk_products WHERE sku = ? AND vendor_id = ? LIMIT 1"
                        );
                        $reStmt->execute([$sku, $vendor['id']]);
                    } else {
                        $reStmt = $this->pdo->prepare(
                            "SELECT id FROM isk_products WHERE slug = ? AND vendor_id = ? LIMIT 1"
                        );
                        $reStmt->execute([$slug, $vendor['id']]);
                    }
                    $foundProductId = (int) ($reStmt->fetchColumn() ?: 0);
                    if (!$foundProductId) {
                        throw new Exception("Could not resolve product '{$productName}' for sale sync.");
                    }
                }
            }

            $productId = $foundProductId;

            $taxAmount  = round((($unitPrice * $quantity) - $discount) * ($taxRate / 100), 2);
            $lineTotal  = round(($unitPrice * $quantity) - $discount, 2);
            $subtotal  += $lineTotal;
            $totalItems += $quantity;

            $orderItems[] = compact('productId', 'productName', 'sku', 'quantity',
                                    'unitPrice', 'discount', 'taxRate', 'taxAmount', 'lineTotal');
        }

        $orderDiscount = (float) ($payload['discount'] ?? 0);
        $loyaltyDiscount = (float) ($payload['loyalty_discount'] ?? 0);
        $taxTotal      = array_sum(array_column($orderItems, 'taxAmount'));
        $total         = max(0, $subtotal - $orderDiscount - $loyaltyDiscount);
        $paymentMethod = $payload['payment_method'] ?? 'cash';
        $storeId   = $vendor['store_id'] ?? '';
        $orderCode = 'POS-OFFLINE-' . strtoupper($storeId) . '-' . date('YmdHis') . rand(10, 99);

        $sid = $sessionId ?? ($payload['session_id'] ?? null);

        /*
         * Resolve customer_id to a valid isk_pos_customers.id on this server.
         *
         * The Flutter app sends its local SQLite customer_id (e.g. 10), which is
         * an autoincrement ID from the device's local database. That ID does NOT
         * correspond to a row in isk_pos_customers on the server, which causes:
         *   SQLSTATE[23000]: Integrity constraint violation: 1452 Cannot add or
         *   update a child row ... FOREIGN KEY (customer_id) REFERENCES
         *   isk_pos_customers (id) ON DELETE SET NULL
         *
         * Resolution order:
         *   1. If customer_phone is set, look up by phone + vendor_id — this is
         *      the most reliable match and works after customer sync too.
         *   2. If no phone match, try the raw customer_id as a server-side ID.
         *      This succeeds when the customer was created on the web dashboard
         *      and the IDs happen to align, but we validate before trusting it.
         *   3. If neither resolves, set customer_id = NULL.
         *      The order is still recorded; the customer linkage is simply absent.
         *      The FK is ON DELETE SET NULL so NULL is always safe.
         */
        $resolvedCustomerId = null;
        $customerPhone = $payload['customer_phone'] ?? null;

        if (!empty($customerPhone)) {
            $cPhoneStmt = $this->pdo->prepare(
                "SELECT id FROM isk_pos_customers WHERE vendor_id = ? AND phone = ? LIMIT 1"
            );
            $cPhoneStmt->execute([$vendor['id'], $customerPhone]);
            $resolvedCustomerId = $cPhoneStmt->fetchColumn() ?: null;
        }

        if (!$resolvedCustomerId && !empty($payload['customer_id'])) {
            $cIdStmt = $this->pdo->prepare(
                "SELECT id FROM isk_pos_customers WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $cIdStmt->execute([(int) $payload['customer_id'], $vendor['id']]);
            $resolvedCustomerId = $cIdStmt->fetchColumn() ?: null;
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("
                INSERT INTO isk_pos_orders
                    (vendor_id, store_id, order_code, session_id, subscription_id, device_id, cashier_name,
                     customer_id, customer_phone, payment_method, payment_status,
                     mpesa_reference, subtotal, discount, discount_type, tax_amount,
                     loyalty_discount, total, amount_tendered, change_given,
                     loyalty_points_earned, loyalty_points_redeemed,
                     notes, local_id, synced_at, created_at)
                VALUES
                    (:vendor_id, :store_id, :order_code, :session_id, :subscription_id, :device_id, :cashier_name,
                     :customer_id, :customer_phone, :payment_method, 'paid',
                     :mpesa_ref, :subtotal, :discount, 'fixed', :tax_amount,
                     :loyalty_disc, :total, :tendered, :change_given,
                     0, :loyalty_redeemed,
                     :notes, :local_id, NOW(), :created_at)
            ")->execute([
                ':vendor_id'       => $vendor['id'],
                ':store_id'        => $storeId,
                ':order_code'      => $orderCode,
                ':session_id'      => $sid,
                ':subscription_id' => $sub['id'] ?? null,
                ':device_id'       => $payload['device_id'] ?? null,
                ':cashier_name'    => $payload['cashier_name'] ?? null,
                ':customer_id'     => $resolvedCustomerId,
                ':customer_phone'  => $customerPhone,
                ':payment_method'  => $paymentMethod,
                ':mpesa_ref'       => $payload['mpesa_reference'] ?? null,
                ':subtotal'        => $subtotal,
                ':discount'        => $orderDiscount,
                ':tax_amount'      => $taxTotal,
                ':loyalty_disc'    => $loyaltyDiscount,
                ':total'           => $total,
                ':tendered'        => $payload['amount_tendered'] ?? null,
                ':change_given'    => $payload['change_given'] ?? null,
                ':loyalty_redeemed'=> $payload['loyalty_points_redeemed'] ?? 0,
                ':notes'           => $payload['notes'] ?? null,
                ':local_id'        => $localId,
                ':created_at'      => $payload['created_at'] ?? date('Y-m-d H:i:s'),
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            if ($paymentMethod === 'mpesa' && !empty($payload['mpesa_reference'])) {
                try {
                    (new PosMpesaPaymentService($this->pdo))
                        ->linkOrder((int) $vendor['id'], (string) $payload['mpesa_reference'], $orderId, $orderCode);
                } catch (Exception $e) {
                    // The sale is kept; the payment simply stays in the inbox.
                }
            }

            $itemStmt = $this->pdo->prepare("
                INSERT INTO isk_pos_order_items
                    (order_id, product_id, product_name, sku, unit_price,
                     quantity, discount, tax_rate, tax_amount, line_total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($orderItems as $oi) {
                $itemStmt->execute([
                    $orderId, $oi['productId'], $oi['productName'], $oi['sku'],
                    $oi['unitPrice'], $oi['quantity'], $oi['discount'],
                    $oi['taxRate'], $oi['taxAmount'], $oi['lineTotal'],
                ]);
                /* Deduct stock — product is always present (auto-created if needed) */
                $this->pdo->prepare(
                    "UPDATE isk_products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ? AND vendor_id = ?"
                )->execute([$oi['quantity'], $oi['productId'], $vendor['id']]);

                /* Stock audit */
                $this->pdo->prepare("
                    INSERT INTO isk_pos_stock_adjustments
                        (vendor_id, product_id, order_id, type, quantity, reason, reference)
                    VALUES (?, ?, ?, 'sale', ?, 'Offline POS sale', ?)
                ")->execute([$vendor['id'], $oi['productId'], $orderId, -$oi['quantity'], $orderCode]);
            }

            /* Update session totals */
            if ($sid) {
                $col = match ($paymentMethod) {
                    'mpesa' => 'total_mpesa_sales',
                    'card'  => 'total_card_sales',
                    default => 'total_cash_sales',
                };
                $this->pdo->prepare("
                    UPDATE isk_pos_sessions
                    SET {$col}           = {$col} + ?,
                        total_orders     = total_orders + 1,
                        total_items_sold = total_items_sold + ?,
                        updated_at       = NOW()
                    WHERE id = ? AND vendor_id = ?
                ")->execute([$total, $totalItems, $sid, $vendor['id']]);
            }

            /* System log */
            $this->pdo->prepare("
                INSERT INTO isk_pos_system_logs (vendor_id, event_type, description, meta)
                VALUES (?, 'sale', ?, ?)
            ")->execute([
                $vendor['id'],
                "Offline sale {$orderCode} synced — KES " . number_format($total, 2),
                json_encode(['order_id' => $orderId, 'items' => count($orderItems)]),
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return ['order_id' => $orderId, 'order_code' => $orderCode, 'total' => $total];
    }

    /**
     * Process a stock update from offline.
     * Uses vendor['id'] (isk_vendors.id) — matches isk_products.vendor_id.
     */
    private function processStockUpdate(array $payload, array $vendor): array
    {
        $productId = (int) ($payload['product_id']    ?? 0);
        $newStock  = (int) ($payload['stock_quantity'] ?? 0);

        if ($productId <= 0) {
            throw new Exception('stock_update requires product_id.');
        }

        $this->pdo->prepare(
            "UPDATE isk_products SET stock_quantity = ? WHERE id = ? AND vendor_id = ?"
        )->execute([$newStock, $productId, $vendor['id']]);

        $this->pdo->prepare("
            INSERT INTO isk_pos_stock_adjustments
                (vendor_id, product_id, type, quantity, reason)
            VALUES (?, ?, 'manual', ?, 'Offline stock sync')
        ")->execute([$vendor['id'], $productId, $newStock]);

        return ['product_id' => $productId, 'stock_quantity' => $newStock];
    }

    /**
     * Sync a customer record created offline.
     */
    private function processCustomer(array $payload, array $vendor): array
    {
        $phone = trim($payload['phone'] ?? '');
        if (empty($phone)) throw new Exception('customer sync requires phone.');

        $exists = $this->pdo->prepare(
            "SELECT id FROM isk_pos_customers WHERE vendor_id = ? AND phone = ? LIMIT 1"
        );
        $exists->execute([$vendor['id'], $phone]);
        $existingId = $exists->fetchColumn();

        if ($existingId) {
            return ['customer_id' => $existingId, 'action' => 'existing'];
        }

        $this->pdo->prepare("
            INSERT INTO isk_pos_customers
                (vendor_id, first_name, last_name, phone, email, synced_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ")->execute([
            $vendor['id'],
            trim($payload['first_name'] ?? 'Customer'),
            trim($payload['last_name']  ?? ''),
            $phone,
            trim($payload['email'] ?? ''),
        ]);

        return ['customer_id' => (int) $this->pdo->lastInsertId(), 'action' => 'created'];
    }

    /**
     * Sync a purchase order created offline.
     * Delegates to PosPurchaseOrderController logic.
     */
    private function processPurchaseOrder(array $payload, array $vendor): array
    {
        $poNumber = trim($payload['po_number'] ?? '');
        if (empty($poNumber)) throw new Exception('purchase_order sync requires po_number.');

        $exists = $this->pdo->prepare(
            "SELECT id FROM isk_pos_purchase_orders WHERE vendor_id = ? AND po_number = ? LIMIT 1"
        );
        $exists->execute([$vendor['id'], $poNumber]);
        $existingId = $exists->fetchColumn();

        if ($existingId) {
            return ['server_po_id' => $existingId, 'po_number' => $poNumber, 'action' => 'existing'];
        }

        $this->pdo->prepare("
            INSERT INTO isk_pos_purchase_orders
                (vendor_id, po_number, source, supplier_name, supplier_phone,
                 supplier_email, status, total_amount, expected_date,
                 notes, created_by_name, device_id, synced_at, created_at, updated_at)
            VALUES
                (:vendor_id, :po_number, :source, :sup_name, :sup_phone,
                 :sup_email, :status, :total, :expected,
                 :notes, :created_by, :device_id, NOW(), NOW(), NOW())
        ")->execute([
            ':vendor_id'  => $vendor['id'],
            ':po_number'  => $poNumber,
            ':source'     => $payload['source']        ?? 'local_supplier',
            ':sup_name'   => $payload['supplier_name'] ?? null,
            ':sup_phone'  => $payload['supplier_phone']?? null,
            ':sup_email'  => $payload['supplier_email']?? null,
            ':status'     => $payload['status']        ?? 'draft',
            ':total'      => (float) ($payload['total_amount'] ?? 0),
            ':expected'   => $payload['expected_date'] ?? null,
            ':notes'      => $payload['notes']         ?? null,
            ':created_by' => $payload['created_by_name'] ?? null,
            ':device_id'  => $payload['device_id']    ?? null,
        ]);
        $poId = (int) $this->pdo->lastInsertId();

        if (!empty($payload['items']) && is_array($payload['items'])) {
            $iStmt = $this->pdo->prepare("
                INSERT INTO isk_pos_purchase_order_items
                    (po_id, product_name, product_id, sku, quantity_ordered, quantity_received, unit_cost, line_total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($payload['items'] as $item) {
                $iStmt->execute([
                    $poId,
                    trim($item['product_name'] ?? 'Unknown'),
                    $item['product_id']        ?? null,
                    $item['sku']               ?? null,
                    (float) ($item['quantity_ordered']  ?? 0),
                    (float) ($item['quantity_received'] ?? 0),
                    (float) ($item['unit_cost']         ?? 0),
                    (float) ($item['line_total']        ?? 0),
                ]);
            }
        }

        return ['server_po_id' => $poId, 'po_number' => $poNumber, 'action' => 'created'];
    }
}
