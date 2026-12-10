<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * AuctionComment Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_auction_comments
 *   id, auction_id, user_name, comment, status, created_at
 *
 * Note: user_name is stored as a plain string (not a FK).
 * Comments are anonymous or display a user-supplied name.
 *
 * Moderation (matches the website's AuctionComment::scopeActive() /
 * AuctionController::storeComment()): new comments are inserted as
 * 'pending' and only become visible to readers once an admin approves
 * them on the website (flips status to 'active'). Nothing here approves
 * comments — that stays an admin-only action, same as today.
 *
 */
class AuctionComment
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_OUTDATED = 'outdated';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET COMMENTS FOR AN AUCTION (approved only)
    // ==========================================================

    public function getByAuction(int $auctionId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, user_name, comment, created_at
            FROM isk_auction_comments
            WHERE auction_id = ? AND status = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$auctionId, self::STATUS_ACTIVE, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ==========================================================
    // COUNT COMMENTS FOR AN AUCTION (approved only)
    // ==========================================================

    public function countByAuction(int $auctionId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM isk_auction_comments
            WHERE auction_id = ? AND status = ?
        ");
        $stmt->execute([$auctionId, self::STATUS_ACTIVE]);
        return (int) $stmt->fetchColumn();
    }

    // ==========================================================
    // ADD COMMENT (pending admin approval, matches the website)
    // ==========================================================

    public function create(int $auctionId, string $userName, string $comment): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_auction_comments (auction_id, user_name, comment, status, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$auctionId, $userName, $comment, self::STATUS_PENDING]);
        return (int) $this->pdo->lastInsertId();
    }
}
