<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * VendorWithdrawal Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_vendor_withdrawals
 *   id, vendor_id (→ isk_vendors.id), amount,
 *   method (Mpesa|Bank Transfer), status (pending|approved|rejected|paid),
 *   requested_at, processed_at, notes
 *
 */
class VendorWithdrawal
{
    private PDO $pdo;
    private VendorRevenue $revenue;
    private const MIN_WITHDRAWAL = 100.00;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->revenue = new VendorRevenue($pdo);
    }

    // ==========================================================
    // PAGINATED LIST
    // ==========================================================

    public function getByVendorId(int $vendorId, array $filters = []): array
    {
        $where   = 'WHERE vendor_id = :vendor_id';
        $params  = [':vendor_id' => $vendorId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 10)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['status'])) {
            $where .= ' AND status = :status';
            $params[':status'] = $filters['status'];
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_vendor_withdrawals {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT id, amount, method, status, notes, requested_at, processed_at
            FROM isk_vendor_withdrawals
            {$where}
            ORDER BY requested_at DESC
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
                    'id'           => (int) $row['id'],
                    'amount'       => (float) $row['amount'],
                    'method'       => $row['method'],
                    'status'       => $row['status'],
                    'notes'        => $row['notes'],
                    'requested_at' => $row['requested_at'],
                    'processed_at' => $row['processed_at'],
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
    // REQUEST WITHDRAWAL (validates balance + pending check)
    // ==========================================================

    /**
     * @param int $vendorId      isk_vendors.id
     * @param int $vendorUserId  isk_users.id — needed for live earnings lookup
     */
    public function request(int $vendorId, int $vendorUserId, float $amount, string $method): int
    {
        if ($amount < self::MIN_WITHDRAWAL) {
            throw new \Exception('Minimum withdrawal is KES ' . number_format(self::MIN_WITHDRAWAL, 2) . '.');
        }

        // Live-computed balance, matching the website's
        // Seller\StoreWithdrawalController::store() exactly — no
        // "single pending withdrawal" restriction, since the website
        // doesn't have one either.
        $lifetime = $this->revenue->getSummary($vendorUserId)['total'];

        $withdrawnStmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM isk_vendor_withdrawals WHERE vendor_id = ? AND status = 'paid'"
        );
        $withdrawnStmt->execute([$vendorId]);
        $withdrawn = (float) $withdrawnStmt->fetchColumn();

        $pendingStmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM isk_vendor_withdrawals WHERE vendor_id = ? AND status IN ('pending', 'approved')"
        );
        $pendingStmt->execute([$vendorId]);
        $pendingAmount = (float) $pendingStmt->fetchColumn();

        $balance = max(0.0, $lifetime - $withdrawn - $pendingAmount);

        if ($balance < $amount) {
            throw new \Exception(sprintf(
                'Insufficient balance. Available: KES %s, Requested: KES %s.',
                number_format($balance, 2), number_format($amount, 2)
            ));
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_vendor_withdrawals (vendor_id, amount, method, status)
            VALUES (?, ?, ?, 'pending')
        ");
        $stmt->execute([$vendorId, $amount, $method]);
        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // COUNT PENDING
    // ==========================================================

    public function countPending(int $vendorId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_vendor_withdrawals WHERE vendor_id = ? AND status = 'pending'"
        );
        $stmt->execute([$vendorId]);
        return (int) $stmt->fetchColumn();
    }
}
