<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Auction;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Auction;
use Isokoni\Api\Models\Bid;
use Isokoni\Api\Models\AuctionWinner;

/**
 * --------------------------------------------------------------------------
 * AuctionDashboardController
 * --------------------------------------------------------------------------
 *
 * Vendor-only auction overview dashboard.
 *
 * Routes (vendor middleware required):
 *   GET /api/v2/auction/dashboard  → index()
 *
 * Returns:
 *   - Auction counts by status (active, scheduled, ended, cancelled)
 *   - Total bids received across all vendor's auctions
 *   - Pending winner checkouts (won but not yet paid)
 *   - Recent auctions (last 5)
 *
 * Related Models:  Auction.php, Bid.php, AuctionWinner.php
 * Related Tables:  isk_auctions, isk_bids, isk_auction_winners, isk_products
 *
 */
class AuctionDashboardController
{
    private PDO $pdo;
    private Auction $auction;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->auction = new Auction($pdo);
    }

    // ==========================================================
    // VENDOR AUCTION DASHBOARD
    // GET /auction/dashboard  [vendor]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $vendorUserId = (int) ($request['auth']['id'] ?? 0);

            // -------------------
            // Auction counts
            // -------------------

            $stats = $this->auction->getVendorStats($vendorUserId);

            // -------------------
            // Total bids received across all vendor auctions
            // -------------------

            $bidStmt = $this->pdo->prepare("
                SELECT COUNT(b.id) AS total_bids
                FROM isk_bids b
                JOIN isk_auctions a   ON a.id = b.auction_id
                JOIN isk_products p   ON p.id = a.product_id
                WHERE p.vendor_id = ?
            ");
            $bidStmt->execute([$vendorUserId]);
            $totalBids = (int) $bidStmt->fetchColumn();

            // -------------------
            // Pending winner checkouts (ended auctions with unconfirmed winners)
            // -------------------

            $pendingStmt = $this->pdo->prepare("
                SELECT COUNT(w.id) AS pending_checkouts
                FROM isk_auction_winners w
                JOIN isk_auctions a  ON a.id = w.auction_id
                JOIN isk_products p  ON p.id = a.product_id
                WHERE p.vendor_id = ?
                  AND w.confirmed = 0
                  AND w.payment_status = 'pending'
            ");
            $pendingStmt->execute([$vendorUserId]);
            $pendingCheckouts = (int) $pendingStmt->fetchColumn();

            // -------------------
            // Recent auctions (last 5)
            // -------------------

            $recentStmt = $this->pdo->prepare("
                SELECT
                    a.id, a.title, a.status, a.start_time, a.end_time,
                    a.start_price, a.current_price,
                    p.name AS product_name,
                    COUNT(DISTINCT b.id) AS total_bids
                FROM isk_auctions a
                JOIN isk_products p ON p.id = a.product_id AND p.vendor_id = ?
                LEFT JOIN isk_bids b ON b.auction_id = a.id
                GROUP BY a.id
                ORDER BY a.created_at DESC
                LIMIT 5
            ");
            $recentStmt->execute([$vendorUserId]);
            $recentAuctions = $recentStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            return Response::success('Auction dashboard loaded.', [
                'summary' => [
                    'total_auctions'    => $stats['total_auctions'],
                    'active'            => $stats['active'],
                    'scheduled'         => $stats['scheduled'],
                    'ended'             => $stats['ended'],
                    'cancelled'         => $stats['cancelled'],
                    'total_bids'        => $totalBids,
                    'pending_checkouts' => $pendingCheckouts,
                ],
                'recent_auctions' => array_map(function (array $row): array {
                    return [
                        'id'            => (int) $row['id'],
                        'title'         => $row['title'],
                        'status'        => $row['status'],
                        'product_name'  => $row['product_name'],
                        'start_time'    => $row['start_time'],
                        'end_time'      => $row['end_time'],
                        'start_price'   => (float) $row['start_price'],
                        'current_price' => $row['current_price'] !== null
                                            ? (float) $row['current_price']
                                            : null,
                        'total_bids'    => (int) $row['total_bids'],
                    ];
                }, $recentAuctions),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to load auction dashboard.');
        }
    }
}
