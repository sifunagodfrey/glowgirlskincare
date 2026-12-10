<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ContractCustomer Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_contract_customers
 *   id, user_id, contract_reference, contract_title, start_date, end_date,
 *   status (active|expired|pending), contract_description, created_at, contract_file
 *
 * A contract is created by admin on the website and assigned to a customer.
 * The mobile API only exposes READ access for customers.
 *
 * Key Rules:
 *   - Viewable by the assigned user (user_id) or anyone with an active
 *     grant in isk_contract_user_access (see ContractUserAccess) —
 *     mirrors the website's Contract::scopeAccessibleBy()
 *   - Status 'active' + today within start_date/end_date = orderable
 *   - contract_file is a path to a PDF — serve as download URL if present
 *
 * Related Tables:
 *   isk_contract_products → products + custom prices under this contract
 *   isk_contract_orders   → orders placed under this contract
 *   isk_contract_messages → messages related to the contract
 *
 */
class ContractCustomer
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CUSTOMER'S CONTRACTS LIST
    // GET /contract/my-contracts  [auth]
    // ==========================================================

    /**
     * Paginated list of contracts for a specific customer.
     * Includes order count and payment summary per contract.
     */
    public function getByUser(int $userId, array $filters = []): array
    {
        // Owner OR an active grant in isk_contract_user_access — mirrors
        // the website's Contract::scopeAccessibleBy(), which this only
        // ever had the stricter owner-only half of (see
        // ContractUserAccess's doc comment: the broader accessibleBy()
        // scope is used for viewing, the strict user_id check only for
        // granting/revoking access). Without this, a user invited to a
        // contract could never see it at all — it just never appeared
        // in their list.
        $where   = "WHERE (c.user_id = :user_id OR EXISTS (
            SELECT 1 FROM isk_contract_user_access ua
            WHERE ua.contract_id = c.id AND ua.staff_user_id = :access_user_id AND ua.status = 'active'
        ))";
        $params  = [':user_id' => $userId, ':access_user_id' => $userId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 10)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['status'])) {
            $where .= ' AND c.status = :status';
            $params[':status'] = $filters['status'];
        }

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_contract_customers c {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                c.id,
                c.contract_reference,
                c.contract_title,
                c.start_date,
                c.end_date,
                c.status,
                c.created_at,
                c.contract_file,
                COUNT(DISTINCT o.id)               AS total_orders,
                COUNT(DISTINCT cp.id)              AS total_products,
                COALESCE(SUM(o.total_amount), 0)   AS total_ordered_value
            FROM isk_contract_customers c
            LEFT JOIN isk_contract_orders o  ON o.contract_id = c.id
            LEFT JOIN isk_contract_products cp ON cp.contract_id = c.id
            {$where}
            GROUP BY c.id
            ORDER BY
                FIELD(c.status, 'active', 'pending', 'expired') ASC,
                c.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'data' => array_map([$this, 'formatCard'], $rows),
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // SINGLE CONTRACT (user scoped)
    // GET /contract/{id}  [auth]
    // ==========================================================

    public function findByIdAndUser(int $contractId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                c.*,
                COUNT(DISTINCT o.id)              AS total_orders,
                COUNT(DISTINCT cp.id)             AS total_products,
                SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END) AS total_paid
            FROM isk_contract_customers c
            LEFT JOIN isk_contract_orders o    ON o.contract_id = c.id
            LEFT JOIN isk_contract_products cp ON cp.contract_id = c.id
            WHERE c.id = ? AND (c.user_id = ? OR EXISTS (
                SELECT 1 FROM isk_contract_user_access ua
                WHERE ua.contract_id = c.id AND ua.staff_user_id = ? AND ua.status = 'active'
            ))
            GROUP BY c.id
            LIMIT 1
        ");

        $stmt->execute([$contractId, $userId, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->formatDetail($row) : null;
    }

    // ==========================================================
    // VALIDATE CONTRACT IS ACTIVE & ORDERABLE
    // ==========================================================

    /**
     * Check if a contract can be ordered against right now:
     *   - status = 'active'
     *   - today is within start_date and end_date
     *   - belongs to this user, or they hold an active access grant
     *
     * Returns null with $reason set if not orderable.
     */
    public function isOrderable(int $contractId, int $userId, string &$reason): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id, status, start_date, end_date
            FROM isk_contract_customers c
            WHERE id = ? AND (c.user_id = ? OR EXISTS (
                SELECT 1 FROM isk_contract_user_access ua
                WHERE ua.contract_id = c.id AND ua.staff_user_id = ? AND ua.status = 'active'
            ))
            LIMIT 1
        ");
        $stmt->execute([$contractId, $userId, $userId]);
        $c = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$c) {
            $reason = 'Contract not found.';
            return false;
        }

        if ($c['status'] !== 'active') {
            $reason = 'This contract is not active.';
            return false;
        }

        $today = date('Y-m-d');

        if ($c['start_date'] && $today < $c['start_date']) {
            $reason = 'This contract has not started yet (starts ' . $c['start_date'] . ').';
            return false;
        }

        if ($c['end_date'] && $today > $c['end_date']) {
            $reason = 'This contract has expired (ended ' . $c['end_date'] . ').';
            return false;
        }

        return true;
    }

    // ==========================================================
    // ACCEPT — customer accepts a pending contract
    // POST /v3/contract/{id}/accept  [auth]
    // ==========================================================

    /**
     * Move a contract from 'pending' to 'active'.
     * Only allowed if the contract belongs to this user and is still 'pending'.
     * Returns the updated contract on success, or null with $reason set on failure.
     */
    public function accept(int $contractId, int $userId, string &$reason): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, status FROM isk_contract_customers
            WHERE id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$contractId, $userId]);
        $c = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$c) {
            $reason = 'Contract not found.';
            return null;
        }

        if ($c['status'] !== 'pending') {
            $reason = 'This contract has already been responded to.';
            return null;
        }

        $update = $this->pdo->prepare(
            "UPDATE isk_contract_customers SET status = 'active' WHERE id = ?"
        );
        $update->execute([$contractId]);

        return $this->findByIdAndUser($contractId, $userId);
    }

    // ==========================================================
    // REJECT — customer rejects a pending contract
    // POST /v3/contract/{id}/reject  [auth]
    // ==========================================================

    /**
     * Move a contract from 'pending' to 'expired' (this project's existing
     * convention for "declined", matching the web client portal's behavior).
     * Returns the updated contract on success, or null with $reason set on failure.
     */
    public function reject(int $contractId, int $userId, string &$reason): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, status FROM isk_contract_customers
            WHERE id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$contractId, $userId]);
        $c = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$c) {
            $reason = 'Contract not found.';
            return null;
        }

        if ($c['status'] !== 'pending') {
            $reason = 'This contract has already been responded to.';
            return null;
        }

        $update = $this->pdo->prepare(
            "UPDATE isk_contract_customers SET status = 'expired' WHERE id = ?"
        );
        $update->execute([$contractId]);

        return $this->findByIdAndUser($contractId, $userId);
    }

    // ==========================================================
    // DASHBOARD SUMMARY
    // GET /contract/dashboard  [auth]
    // ==========================================================

    public function getDashboardSummary(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*)                        AS total_contracts,
                SUM(c.status = 'active')        AS active_contracts,
                SUM(c.status = 'expired')       AS expired_contracts,
                SUM(c.status = 'pending')       AS pending_contracts
            FROM isk_contract_customers c
            WHERE c.user_id = ?
        ");
        $stmt->execute([$userId]);
        $counts = $stmt->fetch(PDO::FETCH_ASSOC);

        $orderStmt = $this->pdo->prepare("
            SELECT
                COUNT(o.id)                                   AS total_orders,
                SUM(o.payment_status = 'unpaid')              AS unpaid_orders,
                COALESCE(SUM(o.total_amount), 0)              AS total_value,
                SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END) AS total_paid
            FROM isk_contract_orders o
            JOIN isk_contract_customers c ON c.id = o.contract_id AND c.user_id = ?
        ");
        $orderStmt->execute([$userId]);
        $orders = $orderStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'contracts' => [
                'total'   => (int) ($counts['total_contracts']   ?? 0),
                'active'  => (int) ($counts['active_contracts']  ?? 0),
                'expired' => (int) ($counts['expired_contracts'] ?? 0),
                'pending' => (int) ($counts['pending_contracts'] ?? 0),
            ],
            'orders' => [
                'total'       => (int)   ($orders['total_orders']  ?? 0),
                'unpaid'      => (int)   ($orders['unpaid_orders'] ?? 0),
                'total_value' => (float) ($orders['total_value']   ?? 0),
                'total_paid'  => (float) ($orders['total_paid']    ?? 0),
            ],
        ];
    }

    // ==========================================================
    // FORMAT HELPERS
    // ==========================================================

    private function formatCard(array $row): array
    {
        return [
            'id'                 => (int) $row['id'],
            'contract_reference' => $row['contract_reference'],
            'contract_title'     => $row['contract_title'],
            'start_date'         => $row['start_date'],
            'end_date'           => $row['end_date'],
            'status'             => $row['status'],
            'is_orderable'       => $this->checkOrderable($row),
            'total_products'     => (int)   ($row['total_products']     ?? 0),
            'total_orders'       => (int)   ($row['total_orders']       ?? 0),
            'total_ordered_value'=> (float) ($row['total_ordered_value'] ?? 0),
            'created_at'         => $row['created_at'],
            // The website's ContractDocumentStorage::store() already
            // returns a path prefixed with 'uploads/' (e.g.
            // "uploads/documents/contract-terms.pdf") for anything
            // uploaded through the current admin flow — unconditionally
            // prepending another '/uploads/' produced a broken
            // '/uploads/uploads/...' URL (404). Older rows created before
            // that helper existed store a bare filename with no prefix at
            // all, so both forms must be handled.
            'contract_file_url'  => !empty($row['contract_file'])
                                        ? '/' . ltrim(
                                            str_starts_with(ltrim((string) $row['contract_file'], '/'), 'uploads/')
                                                ? ltrim((string) $row['contract_file'], '/')
                                                : 'uploads/' . ltrim((string) $row['contract_file'], '/'),
                                            '/'
                                          )
                                        : null,
        ];
    }

    private function formatDetail(array $row): array
    {
        $card = $this->formatCard($row);
        $card['contract_description'] = $row['contract_description'] ?? null;
        $card['total_paid']           = (float) ($row['total_paid'] ?? 0);
        return $card;
    }

    private function checkOrderable(array $row): bool
    {
        if ($row['status'] !== 'active') return false;
        $today = date('Y-m-d');
        if (!empty($row['start_date']) && $today < $row['start_date']) return false;
        if (!empty($row['end_date'])   && $today > $row['end_date'])   return false;
        return true;
    }
}
