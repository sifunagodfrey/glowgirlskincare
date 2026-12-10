<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;

/*
 * VendorPosPurchaseOrderController
 *
 * Vendor/admin manages purchase orders from the website dashboard.
 * Approval workflow: manager creates on POS, admin/super-admin approves here.
 *
 * Routes:
 *   GET   /vendor/pos/purchase-orders              index()   list
 *   GET   /vendor/pos/purchase-orders/{id}         show()    detail + items
 *   PATCH /vendor/pos/purchase-orders/{id}/approve approve()
 *   PATCH /vendor/pos/purchase-orders/{id}/reject  reject()
 *
 * Resolves: Entry 5, Entry 9, PO approval workflow (client Feature 1 request)
 */
class VendorPosPurchaseOrderController
{
    private PDO    $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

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

            $where  = 'WHERE vendor_id = ?';
            $params = [$vendor['id']];

            if (!empty($query['approval_status'])) {
                $where    .= ' AND approval_status = ?';
                $params[]  = $query['approval_status'];
            }
            if (!empty($query['status'])) {
                $where    .= ' AND status = ?';
                $params[]  = $query['status'];
            }
            if (!empty($query['source'])) {
                $where    .= ' AND source = ?';
                $params[]  = $query['source'];
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_pos_purchase_orders {$where}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT id, po_number, source, supplier_name, status, approval_status,
                       total_amount, expected_date, received_at, inspection_status,
                       isokoni_order_ref, approved_by, approved_at, rejected_by,
                       rejection_reason, created_by_name, synced_at, created_at
                FROM isk_pos_purchase_orders
                {$where}
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");
            $params[] = $perPage;
            $params[] = $offset;
            $stmt->execute($params);

            return Response::success('Purchase orders.', [
                'orders'     => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch purchase orders.');
        }
    }

    public function show(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $poId   = (int) ($request['params']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $poStmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_purchase_orders WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $poStmt->execute([$poId, $vendor['id']]);
            $po = $poStmt->fetch(PDO::FETCH_ASSOC);
            if (!$po) return Response::notFound('Purchase order not found.');

            $itemsStmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_purchase_order_items WHERE po_id = ?"
            );
            $itemsStmt->execute([$poId]);

            return Response::success('Purchase order detail.', [
                'order' => $po,
                'items' => $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch purchase order.');
        }
    }

    public function approve(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $poId   = (int) ($request['params']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $poStmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_purchase_orders WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $poStmt->execute([$poId, $vendor['id']]);
            $po = $poStmt->fetch(PDO::FETCH_ASSOC);
            if (!$po) return Response::notFound('Purchase order not found.');

            if ($po['approval_status'] === 'approved') {
                return Response::badRequest('This purchase order is already approved.');
            }

            $approvedBy = $body['approved_by'] ?? ('User #' . $userId);

            $this->pdo->prepare("
                UPDATE isk_pos_purchase_orders SET
                    approval_status = 'approved',
                    status          = 'approved',
                    approved_by     = ?,
                    approved_at     = NOW(),
                    updated_at      = NOW()
                WHERE id = ?
            ")->execute([$approvedBy, $poId]);

            return Response::success('Purchase order approved.', [
                'po_id'       => $poId,
                'po_number'   => $po['po_number'],
                'approved_by' => $approvedBy,
            ]);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    public function reject(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $poId   = (int) ($request['params']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            if (empty($body['rejection_reason'])) {
                return Response::badRequest('rejection_reason is required when rejecting a purchase order.');
            }

            $poStmt = $this->pdo->prepare(
                "SELECT id, po_number FROM isk_pos_purchase_orders WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $poStmt->execute([$poId, $vendor['id']]);
            $po = $poStmt->fetch(PDO::FETCH_ASSOC);
            if (!$po) return Response::notFound('Purchase order not found.');

            $rejectedBy = $body['rejected_by'] ?? ('User #' . $userId);

            $this->pdo->prepare("
                UPDATE isk_pos_purchase_orders SET
                    approval_status  = 'rejected',
                    status           = 'cancelled',
                    rejected_by      = ?,
                    rejected_at      = NOW(),
                    rejection_reason = ?,
                    updated_at       = NOW()
                WHERE id = ?
            ")->execute([$rejectedBy, trim($body['rejection_reason']), $poId]);

            return Response::success('Purchase order rejected.', [
                'po_id'            => $poId,
                'po_number'        => $po['po_number'],
                'rejection_reason' => $body['rejection_reason'],
            ]);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /**
     * Edit a purchase order from the vendor dashboard.
     *
     * Only the editable fields are updated; approval fields are left to
     * approve()/reject(). Every edit stamps updated_at = NOW() so the POS,
     * on its next sync, sees the website change as the newer one and adopts
     * it (last-update-wins).
     *
     * PATCH /vendor/pos/purchase-orders/{id}
     */
    public function update(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $poId   = (int) ($request['params']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $poStmt = $this->pdo->prepare(
                "SELECT id, status FROM isk_pos_purchase_orders WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $poStmt->execute([$poId, $vendor['id']]);
            $po = $poStmt->fetch(PDO::FETCH_ASSOC);
            if (!$po) return Response::notFound('Purchase order not found.');

            // Whitelist of columns the dashboard may edit, mapped to the body
            // keys that carry them. Anything not present in the body is left
            // untouched.
            $allowed = [
                'supplier_name'    => 'supplier_name',
                'supplier_phone'   => 'supplier_phone',
                'supplier_email'   => 'supplier_email',
                'supplier_address' => 'supplier_address',
                'notes'            => 'notes',
                'expected_date'    => 'expected_date',
                'total_amount'     => 'total_amount',
                'status'           => 'status',
            ];

            $sets   = [];
            $params = [];
            foreach ($allowed as $col => $key) {
                if (!array_key_exists($key, $body)) continue;
                if ($col === 'status') {
                    if (!in_array($body['status'], [
                        'pending','approved','pending_delivery','received','cancelled'
                    ], true)) {
                        return Response::badRequest('Invalid status value.');
                    }
                }
                if ($col === 'expected_date') {
                    $sets[]   = "expected_date = ?";
                    $params[] = !empty($body['expected_date'])
                        ? date('Y-m-d', strtotime($body['expected_date'])) : null;
                    continue;
                }
                if ($col === 'total_amount') {
                    $sets[]   = "total_amount = ?";
                    $params[] = (float) $body['total_amount'];
                    continue;
                }
                $sets[]   = "{$col} = ?";
                $params[] = $body[$key];
            }

            if (empty($sets)) {
                return Response::badRequest('No editable fields supplied.');
            }

            $sets[]   = "updated_at = NOW()";
            $params[] = $poId;

            $sql = "UPDATE isk_pos_purchase_orders SET " . implode(', ', $sets)
                 . " WHERE id = ?";
            $this->pdo->prepare($sql)->execute($params);

            return Response::success('Purchase order updated.', [
                'po_id'   => $poId,
                'applied' => true,
            ]);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
