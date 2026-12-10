<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * VendorBalance Model
 * --------------------------------------------------------------------------
 *
 * getByVendorId() computes the available balance LIVE — net earnings
 * from paid orders (via VendorRevenue) minus already-withdrawn/pending
 * amounts — mirroring the website's Seller\RevenueController exactly.
 * isk_vendor_balances (below in credit()/debit()) is never actually
 * populated by anything in this codebase and is kept only as harmless,
 * unused legacy code — nothing currently calls credit()/debit().
 *
 * NOTE: isk_vendor_withdrawals.vendor_id = isk_vendors.id, NOT isk_users.id
 *
 */
class VendorBalance
{
    private PDO $pdo;
    private VendorRevenue $revenue;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->revenue = new VendorRevenue($pdo);
    }

    // ==========================================================
    // GET BALANCE (live-computed)
    // ==========================================================

    /**
     * @param int $vendorId      isk_vendors.id — used for withdrawals
     * @param int $vendorUserId  isk_users.id — used for order-item earnings
     */
    public function getByVendorId(int $vendorId, int $vendorUserId): array
    {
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
        $pending = (float) $pendingStmt->fetchColumn();

        $lastPayoutStmt = $this->pdo->prepare(
            "SELECT MAX(processed_at) FROM isk_vendor_withdrawals WHERE vendor_id = ? AND status = 'paid'"
        );
        $lastPayoutStmt->execute([$vendorId]);
        $lastPayout = $lastPayoutStmt->fetchColumn() ?: null;

        return [
            'available'   => round(max(0.0, $lifetime - $withdrawn - $pending), 2),
            'pending'     => round($pending, 2),
            'total'       => $lifetime,
            'currency'    => 'KES',
            'last_payout' => $lastPayout,
        ];
    }

    // ==========================================================
    // CREDIT (called after order paid)
    // ==========================================================

    public function credit(int $vendorId, float $amount): void
    {
        $this->pdo->prepare("
            INSERT INTO isk_vendor_balances (vendor_id, balance)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)
        ")->execute([$vendorId, $amount]);
    }

    // ==========================================================
    // DEBIT (called after withdrawal approved)
    // ==========================================================

    public function debit(int $vendorId, float $amount): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_vendor_balances
            SET balance = balance - ?, last_payout = NOW()
            WHERE vendor_id = ? AND balance >= ?
        ");
        $stmt->execute([$amount, $vendorId, $amount]);
        return $stmt->rowCount() > 0;
    }
}
