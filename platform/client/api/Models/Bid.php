<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Bid Model
 * --------------------------------------------------------------------------
 *
 * Handles bid placement and retrieval.
 *
 * Table: isk_bids
 *   id, auction_id, user_id, bid_amount, platform,
 *   ip_address, user_agent, is_highest, created_at
 *
 * Key Business Rules:
 *   - Bid amount must exceed current_price (or start_price if no bids yet)
 *   - Bid can only be placed on active auctions (status = 'active')
 *   - When a new highest bid is placed, all previous is_highest flags are reset
 *   - current_price in isk_auctions is updated atomically in the same transaction
 *   - A user CAN outbid themselves (this is allowed)
 *
 * Related Models:
 *   Auction.php — lockForBid() and updateCurrentPrice() are called from here
 *
 */
class Bid
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // PUBLIC BID HISTORY
    // GET /auction/{id}/bids
    // ==========================================================

    /**
     * Paginated bid list for public display.
     * Shows bidder initials (not full name) for privacy.
     */
    public function getByAuction(int $auctionId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_bids WHERE auction_id = ? AND status = 'active'"
        );
        $countStmt->execute([$auctionId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                b.id,
                b.bid_amount,
                b.is_highest,
                b.created_at,
                b.platform,
                CONCAT(
                    UPPER(LEFT(u.first_name, 1)),
                    REPEAT('*', GREATEST(0, CHAR_LENGTH(u.first_name) - 1))
                ) AS bidder_name
            FROM isk_bids b
            JOIN isk_users u ON u.id = b.user_id
            WHERE b.auction_id = ? AND b.status = 'active'
            ORDER BY b.bid_amount DESC, b.created_at DESC
            LIMIT ? OFFSET ?
        ");

        $stmt->execute([$auctionId, $perPage, $offset]);

        return [
            'data' => array_map(function (array $row): array {
                return [
                    'id'          => (int) $row['id'],
                    'bid_amount'  => (float) $row['bid_amount'],
                    'is_highest'  => (bool) $row['is_highest'],
                    'bidder_name' => $row['bidder_name'],
                    'platform'    => $row['platform'],
                    'created_at'  => $row['created_at'],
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
    // VENDOR BID VIEW (full user info)
    // GET /auction/listings/{id}/bids  [vendor only]
    // ==========================================================

    public function getByAuctionForVendor(int $auctionId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                b.id,
                b.bid_amount,
                b.is_highest,
                b.platform,
                b.ip_address,
                b.created_at,
                u.id         AS user_id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone
            FROM isk_bids b
            JOIN isk_users u ON u.id = b.user_id
            WHERE b.auction_id = ?
            ORDER BY b.bid_amount DESC, b.created_at DESC
        ");

        $stmt->execute([$auctionId]);

        return array_map(function (array $row): array {
            return [
                'id'         => (int) $row['id'],
                'bid_amount' => (float) $row['bid_amount'],
                'is_highest' => (bool) $row['is_highest'],
                'platform'   => $row['platform'],
                'created_at' => $row['created_at'],
                'bidder' => [
                    'id'         => (int) $row['user_id'],
                    'name'       => trim($row['first_name'] . ' ' . $row['last_name']),
                    'email'      => $row['email'],
                    'phone'      => $row['phone'],
                ],
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    // ==========================================================
    // USER'S BID ON SPECIFIC AUCTION
    // GET /auction/{id}/my-bid  [auth]
    // ==========================================================

    public function getUserBid(int $auctionId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, bid_amount, is_highest, created_at
            FROM isk_bids
            WHERE auction_id = ? AND user_id = ?
            ORDER BY bid_amount DESC
            LIMIT 1
        ");

        $stmt->execute([$auctionId, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return [
            'id'         => (int) $row['id'],
            'bid_amount' => (float) $row['bid_amount'],
            'is_highest' => (bool) $row['is_highest'],
            'created_at' => $row['created_at'],
        ];
    }

    // ==========================================================
    // GET CURRENT HIGHEST BID AMOUNT
    // ==========================================================

    public function getHighestBidAmount(int $auctionId): ?float
    {
        $stmt = $this->pdo->prepare(
            "SELECT bid_amount FROM isk_bids WHERE auction_id = ? AND status = 'active' AND is_highest = 1 LIMIT 1"
        );
        $stmt->execute([$auctionId]);
        $val = $stmt->fetchColumn();

        return $val !== false ? (float) $val : null;
    }

    // ==========================================================
    // POLLING — LATEST BIDS (5s poll target)
    // GET /auction/{id}/bids/latest
    // ==========================================================

    /**
     * Lightweight snapshot for the room's live-polling loop, mirroring the
     * website's AuctionController::latestBids(): total bid count (for the
     * client's "only re-render if count changed" check) plus the top N
     * masked bids. Does not paginate — always the freshest N.
     */
    public function getLatestForAuction(int $auctionId, int $limit = 10): array
    {
        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_bids WHERE auction_id = ? AND status = 'active'"
        );
        $countStmt->execute([$auctionId]);
        $count = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                b.id,
                b.bid_amount,
                b.is_highest,
                b.created_at,
                b.platform,
                CONCAT(
                    UPPER(LEFT(u.first_name, 1)),
                    REPEAT('*', GREATEST(0, CHAR_LENGTH(u.first_name) - 1))
                ) AS bidder_name
            FROM isk_bids b
            JOIN isk_users u ON u.id = b.user_id
            WHERE b.auction_id = ? AND b.status = 'active'
            ORDER BY b.bid_amount DESC, b.created_at DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $auctionId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();

        $bids = array_map(function (array $row): array {
            return [
                'id'          => (int) $row['id'],
                'bid_amount'  => (float) $row['bid_amount'],
                'is_highest'  => (bool) $row['is_highest'],
                'bidder_name' => $row['bidder_name'],
                'platform'    => $row['platform'],
                'created_at'  => $row['created_at'],
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);

        return ['count' => $count, 'bids' => $bids];
    }

    // ==========================================================
    // PLACE BID (atomic transaction)
    // POST /auction/{id}/bid  [auth]
    // ==========================================================

    /**
     * Place a bid atomically:
     *   1. Lock auction row (FOR UPDATE)
     *   2. Validate auction is active and not expired
     *   3. Validate bid_amount > current threshold
     *   4. Reset all existing is_highest flags for this auction
     *   5. Insert new bid with is_highest = 1
     *   6. Update auction.current_price
     *
     * Throws Exception with descriptive message on any validation failure.
     *
     * @return array  The inserted bid data
     */
    public function placeBid(
        int    $auctionId,
        int    $userId,
        float  $bidAmount,
        string $platform   = 'mobile',
        string $ipAddress  = ''
    ): array {

        $this->pdo->beginTransaction();

        try {

            // -------------------
            // 1. Lock auction
            // -------------------

            // is_past_end computed in SQL (end_time <= NOW()), not via
            // PHP's strtotime()/time() — the app and DB servers can run
            // in different timezones (confirmed live: a 1-hour offset in
            // this environment), which silently breaks a PHP-side
            // comparison of a naive DB datetime string.
            $auctionStmt = $this->pdo->prepare("
                SELECT id, status, start_price, current_price, end_time,
                       (end_time <= NOW()) AS is_past_end
                FROM isk_auctions
                WHERE id = ?
                FOR UPDATE
            ");
            $auctionStmt->execute([$auctionId]);
            $auction = $auctionStmt->fetch(PDO::FETCH_ASSOC);

            if (!$auction) {
                throw new Exception('Auction not found.');
            }

            // -------------------
            // 2. Validate status
            // -------------------

            if ($auction['status'] !== 'active') {
                throw new Exception('This auction is not currently active.');
            }

            if ((bool) $auction['is_past_end']) {
                throw new Exception('This auction has already ended.');
            }

            // -------------------
            // 3. Validate amount
            // -------------------

            $threshold = $auction['current_price'] !== null
                ? (float) $auction['current_price']
                : (float) $auction['start_price'];

            // Minimum increment is a fixed KES 1 over the current price,
            // matching the website's RoomController::bid() rule exactly
            // (minRequired = currentHighestBid + 1).
            $minRequired = $threshold + 1;

            if ($bidAmount < $minRequired) {
                throw new Exception(
                    sprintf(
                        'Bid must be at least KES %s.',
                        number_format($minRequired, 2)
                    )
                );
            }

            // -------------------
            // 3b. Capture the previous highest bidder BEFORE resetting
            // flags, so the caller can send them an outbid notification.
            // -------------------

            $prevStmt = $this->pdo->prepare(
                "SELECT user_id, bid_amount FROM isk_bids
                 WHERE auction_id = ? AND status = 'active' AND is_highest = 1
                 LIMIT 1"
            );
            $prevStmt->execute([$auctionId]);
            $prevHighest = $prevStmt->fetch(PDO::FETCH_ASSOC);

            // -------------------
            // 4. Reset highest flags
            // -------------------

            $this->pdo->prepare(
                "UPDATE isk_bids SET is_highest = 0 WHERE auction_id = ?"
            )->execute([$auctionId]);

            // -------------------
            // 5. Insert bid
            // -------------------

            $insertStmt = $this->pdo->prepare("
                INSERT INTO isk_bids
                    (auction_id, user_id, bid_amount, platform, ip_address, is_highest, created_at)
                VALUES
                    (:auction_id, :user_id, :bid_amount, :platform, :ip_address, 1, NOW())
            ");

            $insertStmt->execute([
                ':auction_id' => $auctionId,
                ':user_id'    => $userId,
                ':bid_amount' => $bidAmount,
                ':platform'   => $platform,
                ':ip_address' => $ipAddress ?: null,
            ]);

            $bidId = (int) $this->pdo->lastInsertId();

            // -------------------
            // 6. Update current_price
            // -------------------

            $this->pdo->prepare(
                "UPDATE isk_auctions SET current_price = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$bidAmount, $auctionId]);

            $this->pdo->commit();

            return [
                'bid_id'               => $bidId,
                'auction_id'           => $auctionId,
                'bid_amount'           => $bidAmount,
                'is_highest'           => true,
                'previous_highest'     => $threshold,
                // Populated only when someone else actually held the top
                // spot (never for a user outbidding their own prior bid),
                // so the controller knows whether/who to email.
                'prev_highest_user_id' => ($prevHighest && (int) $prevHighest['user_id'] !== $userId)
                    ? (int) $prevHighest['user_id']
                    : null,
                'prev_highest_amount'  => $prevHighest ? (float) $prevHighest['bid_amount'] : null,
                'message'              => 'Bid placed successfully.',
            ];

        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
