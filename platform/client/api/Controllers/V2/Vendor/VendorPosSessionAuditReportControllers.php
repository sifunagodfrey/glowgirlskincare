<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;

/*
 * VendorPosSessionController
 * Routes:
 *   GET /vendor/pos/sessions       index()
 *   GET /vendor/pos/sessions/{id}  show()
 * Resolves: Entry 21 (admin panel shows only 1 session)
 */
class VendorPosSessionController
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

            $countStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM isk_pos_sessions WHERE vendor_id = ?"
            );
            $countStmt->execute([$vendor['id']]);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT id, terminal_label, status, opening_float, closing_cash,
                       expected_cash, cash_variance, total_cash_sales, total_mpesa_sales,
                       total_card_sales, total_orders, total_items_sold, total_refunds,
                       total_discount_given, cashier_notes, opened_at, closed_at
                FROM isk_pos_sessions WHERE vendor_id = ?
                ORDER BY opened_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$vendor['id'], $perPage, $offset]);

            return Response::success('Sessions.', [
                'sessions'   => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch sessions.');
        }
    }

    public function show(array $request): string
    {
        try {
            $userId    = (int) ($request['auth']['id'] ?? 0);
            $sessionId = (int) ($request['params']['id'] ?? 0);
            $vendor    = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_sessions WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $stmt->execute([$sessionId, $vendor['id']]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$session) return Response::notFound('Session not found.');

            /* Orders in this session */
            $ordersStmt = $this->pdo->prepare("
                SELECT id, order_code, total, payment_method, payment_status,
                       customer_phone, is_voided, created_at
                FROM isk_pos_orders
                WHERE session_id = ? AND vendor_id = ?
                ORDER BY created_at ASC
            ");
            $ordersStmt->execute([$sessionId, $vendor['id']]);

            /* Cash movements */
            $cmStmt = $this->pdo->prepare(
                "SELECT type, amount, direction, reason, created_at FROM isk_pos_cash_movements WHERE session_id = ? ORDER BY created_at ASC"
            );
            $cmStmt->execute([$sessionId]);

            return Response::success('Session detail.', [
                'session'         => $session,
                'orders'          => $ordersStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'cash_movements'  => $cmStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch session.');
        }
    }
}


/*
 * VendorPosAuditController
 * Routes:
 *   GET /vendor/pos/audit-logs
 * Resolves: Entry 14 (audit logs blank)
 */
class VendorPosAuditController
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
            $perPage = min(100, (int) ($query['per_page'] ?? 30));
            $offset  = ($page - 1) * $perPage;

            $where  = 'WHERE vendor_id = ?';
            $params = [$vendor['id']];
            if (!empty($query['event_type'])) {
                $where    .= ' AND event_type = ?';
                $params[]  = $query['event_type'];
            }
            if (!empty($query['date_from'])) {
                $where    .= ' AND DATE(created_at) >= ?';
                $params[]  = $query['date_from'];
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_pos_system_logs {$where}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT id, device_id, event_type, description, severity, app_version, created_at
                FROM isk_pos_system_logs
                {$where}
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");
            $params[] = $perPage;
            $params[] = $offset;
            $stmt->execute($params);

            return Response::success('Audit logs.', [
                'logs'       => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch audit logs.');
        }
    }
}


/*
 * VendorPosReportController
 * Routes:
 *   GET    /vendor/pos/reports       index()
 *   POST   /vendor/pos/reports       store()
 *   DELETE /vendor/pos/reports/{id}  destroy()
 * Resolves: Entry 13 (no button to save reports)
 */
class VendorPosReportController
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
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare("
                SELECT id, name, report_type, filters, export_format, last_run_at, run_count, created_at
                FROM isk_pos_saved_reports
                WHERE vendor_id = ?
                ORDER BY created_at DESC
            ");
            $stmt->execute([$vendor['id']]);

            return Response::success('Saved reports.', ['reports' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch saved reports.');
        }
    }

    public function store(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $validation = Validator::validate($body, [
                'name'        => 'required|max:150',
                'report_type' => 'required|max:60',
            ]);
            if (!$validation['valid']) {
                return Response::validationError('name and report_type are required.', array_keys($validation['errors']));
            }

            $this->pdo->prepare("
                INSERT INTO isk_pos_saved_reports
                    (vendor_id, name, report_type, filters, columns, export_format)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([
                $vendor['id'],
                trim($body['name']),
                trim($body['report_type']),
                isset($body['filters']) ? json_encode($body['filters']) : '{}',
                isset($body['columns']) ? json_encode($body['columns']) : null,
                $body['export_format'] ?? 'pdf',
            ]);

            return Response::success('Report saved.', ['id' => (int) $this->pdo->lastInsertId()], statusCode: 201);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    public function destroy(array $request): string
    {
        try {
            $userId   = (int) ($request['auth']['id'] ?? 0);
            $reportId = (int) ($request['params']['id'] ?? 0);
            $vendor   = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $this->pdo->prepare(
                "DELETE FROM isk_pos_saved_reports WHERE id = ? AND vendor_id = ?"
            )->execute([$reportId, $vendor['id']]);

            return Response::success('Report deleted.');
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
