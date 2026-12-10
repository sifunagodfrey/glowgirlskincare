<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Quotation Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Create quotation with multiple items
 * - List quotations (with response count + pagination + search)
 * - Get full quotation details
 * - Get approved vendor responses (store_id only)
 * - Validate ownership
 *
 * Tables:
 * - isk_quotations
 * - isk_quotation_items
 * - isk_quotation_responses
 * - isk_vendors
 *
 */

class Quotation
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CREATE QUOTATION (WITH ITEMS)
    // ==========================================================

    public function create(
        int $userId,
        string $subject,
        ?string $notes,
        ?string $preferredResponseDate,
        array $items,
        ?string $documentPath = null
    ): int {

        if (empty($items) && $documentPath === null) {
            throw new Exception('At least one quotation item or a document is required.');
        }

        $this->pdo->beginTransaction();

        try {

            // Insert quotation
            $stmt = $this->pdo->prepare("
                INSERT INTO isk_quotations (
                    user_id,
                    subject,
                    notes,
                    preferred_response_date,
                    document_path
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $subject,
                $notes,
                $preferredResponseDate,
                $documentPath
            ]);

            $quotationId = (int) $this->pdo->lastInsertId();

            // Insert items
            $itemStmt = $this->pdo->prepare("
                INSERT INTO isk_quotation_items (
                    quotation_id,
                    product_name,
                    quantity,
                    unit,
                    notes
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($items as $item) {

                if (empty(trim($item['product_name'] ?? ''))) {
                    continue;
                }

                $itemStmt->execute([
                    $quotationId,
                    trim($item['product_name']),
                    (int) ($item['quantity'] ?? 1),
                    $item['unit'] ?? null,
                    $item['notes'] ?? null
                ]);
            }

            $this->pdo->commit();

            return $quotationId;

        } catch (Exception $e) {

            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // LIST USER QUOTATIONS (PAGINATED + SEARCH)
    // ==========================================================

    public function listByUser(
        int $userId,
        int $page = 1,
        int $perPage = 10,
        ?string $search = null
    ): array {

        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $params = ['user_id' => $userId];
        $where  = "WHERE q.user_id = :user_id";

        if (!empty($search)) {
            $where .= " AND q.subject LIKE :search";
            $params['search'] = '%' . $search . '%';
        }

        // Count
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_quotations q
            $where
        ");

        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Fetch data with response count
        $stmt = $this->pdo->prepare("
            SELECT 
                q.id,
                q.subject,
                q.status,
                q.created_at,
                COUNT(r.id) AS total_responses
            FROM isk_quotations q
            LEFT JOIN isk_quotation_responses r
                ON r.quotation_id = q.id
            $where
            GROUP BY q.id
            ORDER BY q.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'data' => $data,
            'pagination' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage
            ]
        ];
    }

    // ==========================================================
    // GET FULL QUOTATION DETAILS
    // ==========================================================

    public function findWithDetails(int $userId, int $quotationId): ?array
    {
        // Validate ownership
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_quotations
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$quotationId, $userId]);

        $quotation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$quotation) {
            return null;
        }

        // Items
        $itemsStmt = $this->pdo->prepare("
            SELECT *
            FROM isk_quotation_items
            WHERE quotation_id = ?
        ");

        $itemsStmt->execute([$quotationId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Approved responses only
        $responseStmt = $this->pdo->prepare("
            SELECT 
                r.id,
                r.total_price,
                r.estimated_delivery_days,
                r.response_notes,
                r.status,
                r.created_at,
                v.store_id
            FROM isk_quotation_responses r
            JOIN isk_vendors v
                ON v.id = r.vendor_id
            WHERE r.quotation_id = ?
              AND r.is_visible_to_customer = 1
              AND r.status IN ('approved_by_admin','accepted')
            ORDER BY r.total_price ASC
        ");

        $responseStmt->execute([$quotationId]);

        $responses = $responseStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'quotation' => $quotation,
            'items'     => $items,
            'responses' => $responses
        ];
    }

    // ==========================================================
    // ACCEPT QUOTATION
    // POST /v3/quotations/{id}/accept  [auth]
    // ==========================================================

    /**
     * Mirrors the web client portal's Client\QuotationController::accept():
     * only allowed once a vendor has actually responded (status = 'responded').
     */
    public function accept(int $userId, int $quotationId, string &$reason): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, status FROM isk_quotations
            WHERE id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$quotationId, $userId]);
        $q = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$q) {
            $reason = 'Quotation not found.';
            return null;
        }

        if ($q['status'] !== 'responded') {
            $reason = 'This quotation cannot be accepted yet.';
            return null;
        }

        $this->pdo->prepare(
            "UPDATE isk_quotations SET status = 'accepted' WHERE id = ?"
        )->execute([$quotationId]);

        return $this->findBare($quotationId);
    }

    // ==========================================================
    // REJECT QUOTATION
    // POST /v3/quotations/{id}/reject  [auth]
    // ==========================================================

    /**
     * Mirrors Client\QuotationController::reject(): unlike accept(), a
     * quotation can be rejected even before any vendor has responded —
     * the customer is simply declining to continue.
     */
    public function reject(int $userId, int $quotationId, string &$reason): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, status FROM isk_quotations
            WHERE id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$quotationId, $userId]);
        $q = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$q) {
            $reason = 'Quotation not found.';
            return null;
        }

        if (!in_array($q['status'], ['pending', 'responded'], true)) {
            $reason = 'This quotation can no longer be rejected.';
            return null;
        }

        $this->pdo->prepare(
            "UPDATE isk_quotations SET status = 'rejected' WHERE id = ?"
        )->execute([$quotationId]);

        return $this->findBare($quotationId);
    }

    // ==========================================================
    // VENDOR EMAILS FOR A QUOTATION'S RESPONSES
    // ==========================================================

    /**
     * Every vendor with a response on this quotation, excluding ones admin
     * already rejected (they don't need to hear about the customer's
     * decision on a response that's already dead).
     *
     * IMPORTANT: isk_quotation_responses.vendor_id = isk_users.id, per the
     * doc comment and working queries in VendorQuotation.php — NOT
     * isk_vendors.id. (Quotation::findWithDetails() above joins through
     * isk_vendors for its `store_id` field, which is a separate, pre-existing
     * inconsistency in this codebase — not something introduced here.)
     */
    public function getResponseVendors(int $quotationId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT DISTINCT u.id, u.email, u.first_name, u.last_name
            FROM isk_quotation_responses r
            JOIN isk_users u ON u.id = r.vendor_id
            WHERE r.quotation_id = ?
              AND r.status != 'rejected_by_admin'
        ");
        $stmt->execute([$quotationId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ==========================================================
    // BARE QUOTATION ROW (no items/responses — for action responses)
    // ==========================================================

    private function findBare(int $quotationId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM isk_quotations WHERE id = ? LIMIT 1");
        $stmt->execute([$quotationId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // VALIDATE OWNERSHIP
    // ==========================================================

    public function ensureOwnership(int $userId, int $quotationId): void
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_quotations
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$quotationId, $userId]);

        if (!$stmt->fetchColumn()) {
            throw new Exception('Quotation not found.');
        }
    }
}