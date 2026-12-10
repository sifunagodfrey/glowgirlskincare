<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;

/**
 * PosPurchaseOrderController
 *
 * Routes (POS bearer token required):
 *   POST /pos/purchase-orders/isokoni  b2b()    B2B order to another Isokoni vendor
 *   POST /pos/purchase-orders/sync     sync()   Push local PO to server
 *   GET  /pos/purchase-orders          index()  List vendor POs
 *
 * Key fix from old version:
 *   b2b() now creates a marketplace order in isk_orders (source='pos') so the
 *   target vendor sees it in their order dashboard — this is correct because a
 *   B2B marketplace order IS an isk_orders record. However the POS-side PO
 *   record is stored in isk_pos_purchase_orders, not isk_orders.
 *
 *   The b2b() method here keeps writing to isk_orders for the marketplace order
 *   (correct — the target vendor needs to fulfil it) but also writes the buyer's
 *   side to isk_pos_purchase_orders (for POS visibility).
 */
class PosPurchaseOrderController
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
       SYNC LOCAL PO TO SERVER
       POST /pos/purchase-orders/sync  [bearer]
       ========================================================== */

    public function sync(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];

            if (empty($body['po_number'])) {
                return Response::badRequest('po_number is required.');
            }
            if (!in_array($body['status'] ?? '', [
                'pending','approved','pending_delivery','received','cancelled',
                'draft','sent','confirmed'
            ])) {
                return Response::badRequest('Invalid status value.');
            }
            if (!in_array($body['source'] ?? '', ['local_supplier','isokoni_vendor','contract'])) {
                return Response::badRequest('source must be local_supplier, isokoni_vendor, or contract.');
            }

            $poNumber    = trim($body['po_number']);
            $source      = $body['source'];
            $status      = $body['status'];
            $totalAmount = (float) ($body['total_amount'] ?? 0);
            $items       = is_array($body['items'] ?? null) ? $body['items'] : [];

            $expectedDate = !empty($body['expected_date'])
                ? date('Y-m-d', strtotime($body['expected_date'])) : null;
            $receivedAt = !empty($body['received_at'])
                ? date('Y-m-d H:i:s', strtotime($body['received_at'])) : null;

            $inspectedBy      = $body['inspected_by']    ?? null;
            $inspectedAt      = !empty($body['inspected_at'])
                ? date('Y-m-d H:i:s', strtotime($body['inspected_at'])) : null;
            $inspectionNotes  = $body['inspection_notes']  ?? null;
            $inspectionStatus = in_array($body['inspection_status'] ?? '', ['pending','passed','failed'])
                ? $body['inspection_status'] : 'pending';

            $isokonoOrderRef = $body['isokoni_order_ref'] ?? null;
            $targetVendorId  = $body['target_vendor_id']  ?? null;

            // Last-update-wins: the POS sends the time of its local edit. The
            // server keeps whichever side changed the order most recently.
            $incomingUpdatedAt = !empty($body['updated_at'])
                ? date('Y-m-d H:i:s', strtotime($body['updated_at'])) : null;

            $this->pdo->beginTransaction();
            try {
                $existing = $this->pdo->prepare(
                    "SELECT id, updated_at FROM isk_pos_purchase_orders WHERE vendor_id = ? AND po_number = ? LIMIT 1"
                );
                $existing->execute([$vendorId, $poNumber]);
                $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
                $existingId  = $existingRow['id'] ?? null;

                if ($existingId) {
                    // Last-update-wins: skip the overwrite when the server copy
                    // is newer than the incoming POS edit. This preserves a more
                    // recent website edit the POS has not pulled yet.
                    $serverUpdatedAt = $existingRow['updated_at'] ?? null;
                    $serverIsNewer = $incomingUpdatedAt !== null
                        && $serverUpdatedAt !== null
                        && strtotime($serverUpdatedAt) > strtotime($incomingUpdatedAt);

                    if ($serverIsNewer) {
                        $this->pdo->prepare(
                            "UPDATE isk_pos_purchase_orders SET synced_at = NOW() WHERE id = ?"
                        )->execute([$existingId]);
                        $this->pdo->commit();
                        return Response::success('Server copy is newer; kept.', [
                            'id'        => (int) $existingId,
                            'po_number' => $poNumber,
                            'applied'   => false,
                            'kept'      => 'server',
                        ]);
                    }

                    $this->pdo->prepare("
                        UPDATE isk_pos_purchase_orders SET
                            source            = :source,
                            supplier_name     = :sup_name,
                            supplier_phone    = :sup_phone,
                            supplier_email    = :sup_email,
                            supplier_address  = :sup_address,
                            status            = :status,
                            total_amount      = :total,
                            expected_date     = :expected,
                            received_at       = :received,
                            notes             = :notes,
                            created_by_name   = :created_by,
                            device_id         = :device_id,
                            inspected_by      = :insp_by,
                            inspected_at      = :insp_at,
                            inspection_notes  = :insp_notes,
                            inspection_status = :insp_status,
                            po_source         = :po_source,
                            isokoni_order_ref = :iso_ref,
                            target_vendor_id  = :target_vid,
                            synced_at         = NOW(),
                            updated_at        = NOW()
                        WHERE id = :id
                    ")->execute([
                        ':source'      => $source,
                        ':sup_name'    => $body['supplier_name']    ?? null,
                        ':sup_phone'   => $body['supplier_phone']   ?? null,
                        ':sup_email'   => $body['supplier_email']   ?? null,
                        ':sup_address' => $body['supplier_address'] ?? null,
                        ':status'      => $status,
                        ':total'       => $totalAmount,
                        ':expected'    => $expectedDate,
                        ':received'    => $receivedAt,
                        ':notes'       => $body['notes']            ?? null,
                        ':created_by'  => $body['created_by_name'] ?? null,
                        ':device_id'   => $body['device_id']       ?? null,
                        ':insp_by'     => $inspectedBy,
                        ':insp_at'     => $inspectedAt,
                        ':insp_notes'  => $inspectionNotes,
                        ':insp_status' => $inspectionStatus,
                        ':po_source'   => $source,
                        ':iso_ref'     => $isokonoOrderRef,
                        ':target_vid'  => $targetVendorId,
                        ':id'          => $existingId,
                    ]);
                    $poId = (int) $existingId;
                } else {
                    $this->pdo->prepare("
                        INSERT INTO isk_pos_purchase_orders
                            (vendor_id, po_number, source, supplier_name,
                             supplier_phone, supplier_email, supplier_address, status, total_amount,
                             expected_date, received_at, notes, created_by_name,
                             device_id, inspected_by, inspected_at,
                             inspection_notes, inspection_status,
                             po_source, isokoni_order_ref, target_vendor_id,
                             synced_at, created_at, updated_at)
                        VALUES
                            (:vendor_id, :po_number, :source, :sup_name,
                             :sup_phone, :sup_email, :sup_address, :status, :total,
                             :expected, :received, :notes, :created_by,
                             :device_id, :insp_by, :insp_at,
                             :insp_notes, :insp_status,
                             :po_source, :iso_ref, :target_vid,
                             NOW(), NOW(), NOW())
                    ")->execute([
                        ':vendor_id'   => $vendorId,
                        ':po_number'   => $poNumber,
                        ':source'      => $source,
                        ':sup_name'    => $body['supplier_name']    ?? null,
                        ':sup_phone'   => $body['supplier_phone']   ?? null,
                        ':sup_email'   => $body['supplier_email']   ?? null,
                        ':sup_address' => $body['supplier_address'] ?? null,
                        ':status'      => $status,
                        ':total'       => $totalAmount,
                        ':expected'    => $expectedDate,
                        ':received'    => $receivedAt,
                        ':notes'       => $body['notes']            ?? null,
                        ':created_by'  => $body['created_by_name'] ?? null,
                        ':device_id'   => $body['device_id']       ?? null,
                        ':insp_by'     => $inspectedBy,
                        ':insp_at'     => $inspectedAt,
                        ':insp_notes'  => $inspectionNotes,
                        ':insp_status' => $inspectionStatus,
                        ':po_source'   => $source,
                        ':iso_ref'     => $isokonoOrderRef,
                        ':target_vid'  => $targetVendorId,
                    ]);
                    $poId = (int) $this->pdo->lastInsertId();
                }

                /* Replace items — always use product_name and unit_cost from payload */
                $this->pdo->prepare(
                    "DELETE FROM isk_pos_purchase_order_items WHERE po_id = ?"
                )->execute([$poId]);

                $itemStmt = $this->pdo->prepare("
                    INSERT INTO isk_pos_purchase_order_items
                        (po_id, product_name, product_id, sku,
                         quantity_ordered, quantity_received, quantity_remaining, unit_cost, line_total)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($items as $item) {
                    $qOrdered  = (float) ($item['quantity_ordered']  ?? 0);
                    $qReceived = (float) ($item['quantity_received'] ?? 0);
                    $itemStmt->execute([
                        $poId,
                        trim($item['product_name'] ?? 'Unknown product'),
                        $item['product_id']   ?? null,
                        $item['sku']          ?? null,
                        $qOrdered,
                        $qReceived,
                        max(0, $qOrdered - $qReceived),
                        (float) ($item['unit_cost']  ?? 0),
                        (float) ($item['line_total'] ?? 0),
                    ]);
                }

                $this->pdo->commit();
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }

            return Response::success('Purchase order synced.', [
                'server_po_id' => $poId,
                'po_number'    => $poNumber,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Purchase order sync failed: ' . $e->getMessage());
        }
    }

    /* ==========================================================
       LIST PURCHASE ORDERS
       GET /pos/purchase-orders  [bearer]
       ========================================================== */

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $vendor   = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];
            $page     = max(1, (int) ($query['page']     ?? 1));
            $perPage  = min(50, (int) ($query['per_page'] ?? 20));
            $offset   = ($page - 1) * $perPage;

            $where  = 'WHERE vendor_id = ?';
            $params = [$vendorId];
            if (!empty($query['status'])) {
                $where    .= ' AND status = ?';
                $params[]  = $query['status'];
            }
            if (!empty($query['approval_status'])) {
                $where    .= ' AND approval_status = ?';
                $params[]  = $query['approval_status'];
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_pos_purchase_orders {$where}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT id, po_number, source, po_source, supplier_name, status,
                       approval_status, approved_by, approved_at,
                       rejected_by, rejection_reason,
                       total_amount, expected_date, received_at, notes,
                       inspection_status, isokoni_order_ref,
                       created_by_name, synced_at, created_at, updated_at
                FROM isk_pos_purchase_orders
                {$where}
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");
            $params[] = $perPage;
            $params[] = $offset;
            $stmt->execute($params);

            return Response::success('Purchase orders fetched.', [
                'orders'     => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => ['total' => $total, 'page' => $page, 'per_page' => $perPage],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch purchase orders.');
        }
    }

    /* ==========================================================
       B2B ORDER FROM ISOKONI MARKETPLACE
       POST /pos/purchase-orders/isokoni  [bearer]

       Creates a marketplace order (isk_orders, source='pos') so the
       target vendor sees it in their order dashboard.
       Also records the buyer's PO in isk_pos_purchase_orders.
       ========================================================== */

    public function b2b(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $buyerVendor = $this->vendor->findByUserId($userId);
            if (!$buyerVendor) return Response::notFound('Vendor profile not found.');

            if (empty($body['target_vendor_id'])) return Response::badRequest('target_vendor_id is required.');
            if (empty($body['items']) || !is_array($body['items'])) return Response::badRequest('items array is required.');
            if (empty($body['po_number'])) return Response::badRequest('po_number is required.');

            $targetVendorId = (int) $body['target_vendor_id'];
            $poNumber       = trim($body['po_number']);
            $notes          = $body['notes'] ?? null;

            /* Verify target vendor */
            $tvStmt = $this->pdo->prepare("SELECT * FROM isk_vendors WHERE id = ? LIMIT 1");
            $tvStmt->execute([$targetVendorId]);
            $targetVendor = $tvStmt->fetch(PDO::FETCH_ASSOC);
            if (!$targetVendor) return Response::notFound('Target vendor not found.');
            if ($targetVendor['status'] !== 'approved') {
                return Response::badRequest('Target vendor is not active on the marketplace.');
            }
            if ((int) $targetVendor['id'] === (int) $buyerVendor['id']) {
                return Response::badRequest('You cannot place a B2B order to your own store.');
            }

            /* Validate items */
            $validatedItems = [];
            $orderTotal     = 0.0;

            foreach ($body['items'] as $item) {
                $productId = (int)   ($item['product_id'] ?? 0);
                $quantity  = max(1, (int) ($item['quantity'] ?? 1));
                $unitPrice = (float) ($item['unit_price'] ?? 0);

                if ($productId <= 0 || $unitPrice <= 0) {
                    return Response::badRequest("Invalid item: product_id={$productId}");
                }

                /* isk_products.vendor_id = isk_vendors.id */
                $prodStmt = $this->pdo->prepare("
                    SELECT p.id, p.name, p.price, p.stock_quantity
                    FROM isk_products p
                    INNER JOIN isk_product_approvals a ON a.product_id = p.id
                    WHERE p.id = ? AND p.vendor_id = ? AND p.is_active = 1 AND a.status = 'approved'
                    LIMIT 1
                ");
                $prodStmt->execute([$productId, $targetVendorId]);
                $product = $prodStmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    return Response::badRequest("Product ID {$productId} is not available from this vendor.");
                }

                $lineTotal        = $unitPrice * $quantity;
                $orderTotal      += $lineTotal;
                $validatedItems[] = [
                    'product_id'   => $productId,
                    'product_name' => $product['name'],
                    'quantity'     => $quantity,
                    'unit_price'   => $unitPrice,
                    'line_total'   => $lineTotal,
                    'vendor_id'    => $targetVendorId,
                ];
            }

            $orderCode = 'B2B-' . strtoupper(substr(md5($userId . $targetVendorId . microtime()), 0, 12));

            $this->pdo->beginTransaction();
            try {
                /* Create marketplace order — target vendor fulfils this */
                $this->pdo->prepare("
                    INSERT INTO isk_orders
                        (user_id, vendor_id, order_code, status, payment_status,
                         total, tax, shipping_cost, currency, notes, source, created_at, updated_at)
                    VALUES
                        (:user_id, :vendor_id, :order_code, 'pending', 'pending',
                         :total, 0.00, 0.00, 'KES', :notes, 'pos', NOW(), NOW())
                ")->execute([
                    ':user_id'    => $userId,
                    ':vendor_id'  => $targetVendorId,
                    ':order_code' => $orderCode,
                    ':total'      => $orderTotal,
                    ':notes'      => $notes ? "B2B PO: {$poNumber}. {$notes}" : "B2B Purchase Order: {$poNumber}",
                ]);
                $orderId = (int) $this->pdo->lastInsertId();

                $itemStmt = $this->pdo->prepare("
                    INSERT INTO isk_order_items
                        (order_id, product_id, vendor_id, product_name,
                         quantity, price, vendor_income, isokoni_income, source)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, 'pos')
                ");
                foreach ($validatedItems as $vi) {
                    $vendorIncome = round($vi['line_total'] * 0.90, 2);
                    $itemStmt->execute([
                        $orderId, $vi['product_id'], $targetVendorId,
                        $vi['product_name'], $vi['quantity'], $vi['unit_price'], $vendorIncome,
                    ]);
                }

                /* Notify target vendor */
                $this->pdo->prepare("
                    INSERT INTO isk_notifications (user_id, title, message, type, created_at)
                    VALUES (?, ?, ?, 'order', NOW())
                ")->execute([
                    $targetVendor['user_id'],
                    'New B2B Purchase Order',
                    sprintf(
                        '%s has placed a B2B purchase order (%s) totalling KES %.2f. Review at /vendor/orders/%s.',
                        $buyerVendor['business_name'] ?? 'A POS vendor',
                        $poNumber,
                        $orderTotal,
                        $orderCode
                    ),
                ]);

                /* Record buyer's PO in isk_pos_purchase_orders */
                $this->pdo->prepare("
                    INSERT INTO isk_pos_purchase_orders
                        (vendor_id, po_number, source, supplier_name, status,
                         total_amount, po_source, isokoni_order_ref,
                         target_vendor_id, synced_at, created_at, updated_at)
                    VALUES
                        (:vendor_id, :po_number, 'isokoni_vendor', :sup_name, 'sent',
                         :total, 'isokoni_vendor', :order_ref,
                         :target_vid, NOW(), NOW(), NOW())
                    ON DUPLICATE KEY UPDATE
                        isokoni_order_ref = :order_ref2,
                        status = 'sent',
                        synced_at = NOW()
                ")->execute([
                    ':vendor_id'  => $buyerVendor['id'],
                    ':po_number'  => $poNumber,
                    ':sup_name'   => $targetVendor['business_name'],
                    ':total'      => $orderTotal,
                    ':order_ref'  => $orderCode,
                    ':order_ref2' => $orderCode,
                    ':target_vid' => $targetVendorId,
                ]);

                $this->pdo->commit();
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }

            return Response::success('B2B order placed successfully.', [
                'order_ref'       => $orderCode,
                'order_id'        => $orderId,
                'total'           => $orderTotal,
                'target_vendor'   => $targetVendor['business_name'],
                'status'          => 'pending',
                'items_count'     => count($validatedItems),
            ], statusCode: 201);

        } catch (Exception $e) {
            return Response::serverError('B2B order failed: ' . $e->getMessage());
        }
    }
}
