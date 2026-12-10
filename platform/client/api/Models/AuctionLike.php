<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * AuctionLike Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_auction_likes
 *   id, auction_id, ip_address, created_at
 *
 * Likes are tracked by IP address (no user login required).
 * One like per IP per auction.
 *
 */
class AuctionLike
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // COUNT LIKES FOR AN AUCTION
    // ==========================================================

    public function count(int $auctionId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_auction_likes WHERE auction_id = ?"
        );
        $stmt->execute([$auctionId]);
        return (int) $stmt->fetchColumn();
    }

    // ==========================================================
    // CHECK IF IP ALREADY LIKED
    // ==========================================================

    public function hasLiked(int $auctionId, string $ipAddress): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_auction_likes WHERE auction_id = ? AND ip_address = ?"
        );
        $stmt->execute([$auctionId, $ipAddress]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ==========================================================
    // TOGGLE LIKE (add if not liked, remove if already liked)
    // ==========================================================

    public function toggle(int $auctionId, string $ipAddress): array
    {
        if ($this->hasLiked($auctionId, $ipAddress)) {
            $this->pdo->prepare(
                "DELETE FROM isk_auction_likes WHERE auction_id = ? AND ip_address = ?"
            )->execute([$auctionId, $ipAddress]);

            return ['liked' => false, 'total_likes' => $this->count($auctionId)];
        }

        $this->pdo->prepare(
            "INSERT INTO isk_auction_likes (auction_id, ip_address) VALUES (?, ?)"
        )->execute([$auctionId, $ipAddress]);

        return ['liked' => true, 'total_likes' => $this->count($auctionId)];
    }
}
