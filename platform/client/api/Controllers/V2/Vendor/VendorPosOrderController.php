<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;

/*
 * VendorPosOrderController
 *
 * Vendor views POS sales from the website dashboard.
 * All data comes from isk_pos_orders (not isk_orders).
 *
 * Routes:
 *   GET /vendor/pos/orders       index()  list
 *   GET /vendor/pos/orders/{id}  show()   detail
 *
 * Resolves: Entry 22 (POS data visible on website)
 */
class VendorPosOrderController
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

            $where  = 'WHERE o.vendor_id = ?';
            $params = [$vendor['id']];

            if (!empty($query['session_id'])) {
                $where    .= ' AND o.session_id = ?';
                $params[]  = (int) $query['session_id'];
            }
            if (!empty($query['date_from'])) {
                $where    .= ' AND DATE(o.created_at) >= ?';
                $params[]  = $query['date_from'];
            }
            if (!empty($query['date_to'])) {
                $where    .= ' AND DATE(o.created_at) <= ?';
                $params[]  = $query['date_to'];
            }
            if (isset($query['is_voided'])) {
                $where    .= ' AND o.is_voided = ?';
                $params[]  = (int) $query['is_voided'];
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_pos_orders o {$where}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT o.id, o.order_code, o.session_id, o.cashier_name,
                       o.customer_phone, o.payment_method, o.payment_status,
                       o.subtotal, o.discount, o.total, o.loyalty_discount,
                       o.loyalty_points_earned, o.is_voided, o.receipt_number,
                       o.kra_status, o.created_at
                FROM isk_pos_orders o
                {$where}
                ORDER BY o.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $params[] = $perPage;
            $params[] = $offset;
            $stmt->execute($params);

            return Response::success('POS orders.', [
                'orders'     => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch POS orders.');
        }
    }

    public function show(array $request): string
    {
        try {
            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);
            $vendor  = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_orders WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $stmt->execute([$orderId, $vendor['id']]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) return Response::notFound('Order not found.');

            $itemsStmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_order_items WHERE order_id = ?"
            );
            $itemsStmt->execute([$orderId]);

            return Response::success('Order detail.', [
                'order' => $order,
                'items' => $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch order.');
        }
    }
}
