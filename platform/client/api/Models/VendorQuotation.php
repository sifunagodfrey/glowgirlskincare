<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * VendorQuotation Model
 * --------------------------------------------------------------------------
 *
 * Manages quotation (RFQ) visibility and response for vendors.
 *
 * Tables:
 *   isk_quotations           → the RFQ header (created by customer)
 *   isk_quotation_items      → items requested in the RFQ
 *   isk_quotation_responses  → vendor responses (assigned by admin)
 *     vendor_id = isk_vendors.id — matches how the website's admin
 *     assignment (Manage\Quotations\PendingController::update()) and its
 *     own vendor portal (Seller\QuotationController) both write/read this
 *     column. Every $vendorUserId param in this class must therefore be
 *     the vendor's isk_vendors.id, already resolved by the caller
 *     (VendorQuotationController::resolveVendorId()) — NOT the raw JWT
 *     isk_users.id.
 *   isk_quotation_messages   → messages, identity-scoped to this vendor
 *     (sender_type='vendor' AND sender_id=vendorUserId) OR
 *     (sender_type='admin' AND recipient_id=vendorUserId) — never trusts
 *     is_visible_to_vendor alone, matching the website's Seller\
 *     QuotationController::show() exactly (prevents cross-vendor leakage
 *     on multi-vendor-assigned quotations)
 *
 * Access Control:
 *   A vendor can ONLY see/respond to quotations if:
 *   1. Their vendor plan has access_to_quotations = 1
 *   2. They have a record in isk_quotation_responses with vendor_id = their isk_vendors.id
 *      (admin assigns vendors to quotations on the website)
 *
 * Response Status Flow:
 *   pending → submitted → under_review → approved_by_admin / rejected_by_admin
 *
 * Vendor can submit/edit response when status = 'pending' or 'submitted'.
 * Once under_review or beyond, response is locked.
 *
 */
class VendorQuotation
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CHECK PLAN ACCESS
    // ==========================================================

    /**
     * Check if the vendor's current plan allows quotation access.
     * Uses isk_vendors.plan_id → isk_vendor_plans.access_to_quotations.
     */
    public function hasQuotationAccess(int $vendorUserId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT p.access_to_quotations
            FROM isk_vendors v
            JOIN isk_vendor_plans p ON p.id = v.plan_id
            WHERE v.user_id = ? AND v.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$vendorUserId]);
        $val = $stmt->fetchColumn();
        return $val !== false && (bool) $val;
    }

    // ==========================================================
    // PAGINATED ASSIGNED QUOTATIONS LIST
    // GET /vendor/quotations  [vendor]
    // ==========================================================

    /**
     * Returns quotations assigned to this vendor by admin.
     * A vendor is assigned when isk_quotation_responses.vendor_id = vendorUserId.
     *
     * Filters:
     *   status → pending | submitted | under_review | approved_by_admin
     *            | rejected_by_admin | accepted | rejected
     */
    public function getAssigned(int $vendorUserId, array $filters = []): array
    {
        $where   = 'WHERE qr.vendor_id = :vendor_id';
        $params  = [':vendor_id' => $vendorUserId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 10)));
        $offset  = ($page - 1) * $perPage;

        // -------------------
        // Filter by response status
        // -------------------

        if (!empty($filters['status'])) {
            $where .= ' AND qr.status = :status';
            $params[':status'] = $filters['status'];
        }

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT qr.id)
            FROM isk_quotation_responses qr
            JOIN isk_quotations q ON q.id = qr.quotation_id
            {$where}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                qr.id             AS response_id,
                qr.status         AS response_status,
                qr.total_price,
                qr.is_accepted,
                qr.is_visible_to_customer,
                qr.created_at     AS assigned_at,
                q.id              AS quotation_id,
                q.subject,
                q.status          AS quotation_status,
                q.preferred_response_date,
                q.created_at      AS requested_at,
                COUNT(qi.id)      AS item_count,
                u.first_name      AS requester_first_name,
                u.last_name       AS requester_last_name
            FROM isk_quotation_responses qr
            JOIN isk_quotations q       ON q.id = qr.quotation_id
            JOIN isk_users u            ON u.id = q.user_id
            LEFT JOIN isk_quotation_items qi ON qi.quotation_id = q.id
            {$where}
            GROUP BY qr.id
            ORDER BY
                FIELD(qr.status, 'pending', 'submitted', 'under_review',
                      'approved_by_admin', 'rejected_by_admin', 'accepted', 'rejected'),
                q.preferred_response_date ASC,
                q.created_at DESC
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
                    'response_id'            => (int) $row['response_id'],
                    'quotation_id'           => (int) $row['quotation_id'],
                    'subject'                => $row['subject'],
                    'quotation_status'       => $row['quotation_status'],
                    'response_status'        => $row['response_status'],
                    'total_price'            => $row['total_price'] ? (float) $row['total_price'] : null,
                    'is_accepted'            => (bool) $row['is_accepted'],
                    'is_visible_to_customer' => (bool) $row['is_visible_to_customer'],
                    'item_count'             => (int) $row['item_count'],
                    'preferred_response_date'=> $row['preferred_response_date'],
                    'assigned_at'            => $row['assigned_at'],
                    'requested_at'           => $row['requested_at'],
                    'requester_name'         => trim($row['requester_first_name'] . ' ' . $row['requester_last_name']),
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
    // SINGLE QUOTATION DETAIL (vendor scoped)
    // GET /vendor/quotations/{id}  [vendor]
    // {id} = quotation_id
    // ==========================================================

    /**
     * Returns full quotation detail — only if this vendor is assigned.
     * Includes items and vendor's own response.
     *
     * $vendorId and $userId are deliberately separate params: the
     * response-assignment check needs isk_vendors.id (matching
     * isk_quotation_responses.vendor_id), while the message visibility
     * check needs isk_users.id (matching isk_quotation_messages.sender_id
     * /recipient_id — the website's Seller\QuotationController writes the
     * vendor's user_id there, a different id space from the response
     * table). Passing one id for both was the original bug.
     */
    public function findByIdForVendor(int $quotationId, int $vendorId, int $userId): ?array
    {
        // -------------------
        // Verify vendor is assigned to this quotation
        // -------------------

        $responseStmt = $this->pdo->prepare("
            SELECT *
            FROM isk_quotation_responses
            WHERE quotation_id = ? AND vendor_id = ?
            LIMIT 1
        ");
        $responseStmt->execute([$quotationId, $vendorId]);
        $response = $responseStmt->fetch(PDO::FETCH_ASSOC);

        if (!$response) {
            return null; // not assigned to this vendor
        }

        // -------------------
        // Quotation header
        // -------------------

        $qStmt = $this->pdo->prepare("
            SELECT q.*, u.first_name, u.last_name
            FROM isk_quotations q
            JOIN isk_users u ON u.id = q.user_id
            WHERE q.id = ?
            LIMIT 1
        ");
        $qStmt->execute([$quotationId]);
        $quotation = $qStmt->fetch(PDO::FETCH_ASSOC);

        if (!$quotation) return null;

        // -------------------
        // Items
        // -------------------

        $itemStmt = $this->pdo->prepare("
            SELECT id, product_name, quantity, unit, notes
            FROM isk_quotation_items
            WHERE quotation_id = ?
            ORDER BY id ASC
        ");
        $itemStmt->execute([$quotationId]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // -------------------
        // Messages visible to vendor
        // -------------------

        // Identity-scoped, matching the website's Seller\QuotationController
        // ::show() exactly — never trust is_visible_to_vendor alone, since a
        // quotation assigned to multiple vendors would otherwise leak one
        // vendor's admin conversation to every other assigned vendor.
        $msgStmt = $this->pdo->prepare("
            SELECT m.id, m.sender_type, m.message, m.sent_at,
                   u.first_name, u.last_name
            FROM isk_quotation_messages m
            JOIN isk_users u ON u.id = m.sender_id
            WHERE m.quotation_id = :quotation_id
              AND (
                    (m.sender_type = 'vendor' AND m.sender_id = :vendor_user_id)
                    OR (m.sender_type = 'admin' AND m.recipient_id = :vendor_user_id_2)
                  )
            ORDER BY m.sent_at ASC
        ");
        $msgStmt->execute([
            ':quotation_id'      => $quotationId,
            ':vendor_user_id'    => $userId,
            ':vendor_user_id_2'  => $userId,
        ]);
        $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'quotation' => [
                'id'                     => (int) $quotation['id'],
                'subject'                => $quotation['subject'],
                'notes'                  => $quotation['notes'],
                'status'                 => $quotation['status'],
                'preferred_response_date'=> $quotation['preferred_response_date'],
                'created_at'             => $quotation['created_at'],
                'document_path'          => $quotation['document_path'] ?? null,
                'requester_name'         => trim($quotation['first_name'] . ' ' . $quotation['last_name']),
            ],
            'items'    => array_map(function (array $item): array {
                return [
                    'id'           => (int) $item['id'],
                    'product_name' => $item['product_name'],
                    'quantity'     => (int) $item['quantity'],
                    'unit'         => $item['unit'],
                    'notes'        => $item['notes'],
                ];
            }, $items),
            'my_response' => $this->formatResponse($response),
            'messages'    => array_map(function (array $msg): array {
                return [
                    'id'          => (int) $msg['id'],
                    'sender_type' => $msg['sender_type'],
                    'sender_name' => trim($msg['first_name'] . ' ' . $msg['last_name']),
                    'message'     => $msg['message'],
                    'sent_at'     => $msg['sent_at'],
                ];
            }, $messages),
        ];
    }

    // ==========================================================
    // SUBMIT OR UPDATE VENDOR RESPONSE
    // POST /vendor/quotations/{id}/respond  [vendor]
    // ==========================================================

    /**
     * Vendor submits their pricing response.
     * Can only submit when response status is 'pending' or 'submitted'.
     * Throws exception if locked (under_review or beyond).
     */
    public function submitResponse(
        int $quotationId,
        int $vendorUserId,
        array $data,
        ?string $documentPath = null
    ): bool {
        // Verify assignment and check status
        $stmt = $this->pdo->prepare("
            SELECT id, status
            FROM isk_quotation_responses
            WHERE quotation_id = ? AND vendor_id = ?
            LIMIT 1
        ");
        $stmt->execute([$quotationId, $vendorUserId]);
        $response = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$response) {
            throw new \Exception('This quotation is not assigned to you.');
        }

        // Lock check — cannot edit once admin has reviewed
        $lockedStatuses = ['under_review', 'approved_by_admin', 'rejected_by_admin', 'accepted', 'rejected'];
        if (in_array($response['status'], $lockedStatuses)) {
            throw new \Exception(
                "Your response cannot be edited — it is currently '{$response['status']}'."
            );
        }

        $this->pdo->beginTransaction();

        try {
            $update = $this->pdo->prepare("
                UPDATE isk_quotation_responses
                SET
                    total_price              = :total_price,
                    response_notes           = :response_notes,
                    estimated_delivery_days  = :estimated_delivery_days,
                    document_path            = COALESCE(:document_path, document_path),
                    status                   = 'submitted'
                WHERE id = :id
            ");

            $ok = $update->execute([
                ':total_price'             => (float) $data['total_price'],
                ':response_notes'          => $data['response_notes']          ?? null,
                ':estimated_delivery_days' => $data['estimated_delivery_days'] ?? null,
                ':document_path'           => $documentPath,
                ':id'                      => (int) $response['id'],
            ]);

            // Mirrors the website's Seller\QuotationController::respond(),
            // which flips the parent RFQ to 'responded' right after creating
            // the response — required for Quotation::accept() to ever work.
            $this->pdo->prepare("
                UPDATE isk_quotations
                SET status = 'responded'
                WHERE id = :id AND status = 'pending'
            ")->execute([':id' => $quotationId]);

            $this->pdo->commit();

            return $ok;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // GET RESPONSE STATS (for dashboard)
    // ==========================================================

    public function getStats(int $vendorUserId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*)                                 AS total_assigned,
                SUM(qr.status = 'pending')               AS pending_response,
                SUM(qr.status = 'submitted')             AS submitted,
                SUM(qr.status = 'under_review')          AS under_review,
                SUM(qr.status = 'approved_by_admin')     AS approved,
                SUM(qr.status = 'rejected_by_admin')     AS rejected,
                SUM(qr.is_accepted = 1)                  AS accepted_won
            FROM isk_quotation_responses qr
            WHERE qr.vendor_id = ?
        ");
        $stmt->execute([$vendorUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_assigned'  => (int) ($row['total_assigned']  ?? 0),
            'pending_response'=> (int) ($row['pending_response'] ?? 0),
            'submitted'       => (int) ($row['submitted']        ?? 0),
            'under_review'    => (int) ($row['under_review']     ?? 0),
            'approved'        => (int) ($row['approved']         ?? 0),
            'rejected'        => (int) ($row['rejected']         ?? 0),
            'accepted_won'    => (int) ($row['accepted_won']     ?? 0),
        ];
    }

    // ==========================================================
    // FORMAT RESPONSE
    // ==========================================================

    private function formatResponse(array $row): array
    {
        return [
            'id'                     => (int) $row['id'],
            'status'                 => $row['status'],
            'total_price'            => $row['total_price'] ? (float) $row['total_price'] : null,
            'response_notes'         => $row['response_notes'],
            'estimated_delivery_days'=> $row['estimated_delivery_days'],
            'document_path'          => $row['document_path'] ?? null,
            'is_accepted'            => (bool) $row['is_accepted'],
            'is_visible_to_customer' => (bool) $row['is_visible_to_customer'],
            'created_at'             => $row['created_at'],
            'can_edit'               => in_array($row['status'], ['pending', 'submitted']),
        ];
    }
}
