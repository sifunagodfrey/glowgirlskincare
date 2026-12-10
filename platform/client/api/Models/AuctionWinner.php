<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * AuctionWinner Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_auction_winners
 *   id, auction_id, user_id, winning_bid, confirmed,
 *   checkout_id, payment_status, notified, notified_at, created_at
 *
 * A winner record is created when:
 *   - An auction ends (status = 'ended')
 *   - is_checkout_enabled = 1
 *   - The highest bidder is recorded
 *
 * payment_status: pending | paid | cancelled
 * confirmed: 0 = not yet checked out, 1 = order placed
 *
 */
class AuctionWinner
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // FIND WINNER FOR AN AUCTION
    // ==========================================================

    public function findByAuction(int $auctionId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                w.*,
                u.first_name, u.last_name, u.email, u.phone
            FROM isk_auction_winners w
            JOIN isk_users u ON u.id = w.user_id
            WHERE w.auction_id = ?
            LIMIT 1
        ");
        $stmt->execute([$auctionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // CHECK IF USER IS WINNER
    // ==========================================================

    public function findByAuctionAndUser(int $auctionId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_auction_winners
            WHERE auction_id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$auctionId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // CUSTOMER — ALL THEIR WINS (pending checkout, ordered, and paid)
    // GET /auction/my-wins  [auth]
    // ==========================================================

    /**
     * Returns every auction won by the user — pending checkout, already
     * ordered, and already paid alike — so past wins remain visible on
     * the "My Wins" dashboard instead of disappearing once acted on.
     * Joins auction and product data for display.
     *
     * Previously filtered to confirmed=0 AND payment_status='pending',
     * which made a win vanish from this list the moment the customer
     * completed checkout or paid — even though the app's own UI (see
     * AuctionWinnerModel/_StatusPill) already has dedicated 'Ordered'
     * and 'Paid' states meant to display exactly those wins.
     */
    public function getAllWins(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                w.id          AS winner_id,
                w.auction_id,
                w.winning_bid,
                w.confirmed,
                w.payment_status,
                w.checkout_id,
                w.created_at  AS won_at,
                a.title       AS auction_title,
                a.checkout_deadline,
                a.is_checkout_enabled,
                p.name        AS product_name,
                p.thumbnail   AS product_thumbnail
            FROM isk_auction_winners w
            JOIN isk_auctions a ON a.id = w.auction_id
            JOIN isk_products p ON p.id = a.product_id
            WHERE w.user_id = ?
            ORDER BY w.created_at DESC
        ");
        $stmt->execute([$userId]);

        return array_map(function (array $row): array {
            return [
                'winner_id'           => (int) $row['winner_id'],
                'auction_id'          => (int) $row['auction_id'],
                'winning_bid'         => (float) $row['winning_bid'],
                'confirmed'           => (bool) $row['confirmed'],
                'payment_status'      => $row['payment_status'],
                'checkout_id'         => $row['checkout_id'] ? (int) $row['checkout_id'] : null,
                'won_at'              => $row['won_at'],
                'checkout_deadline'   => $row['checkout_deadline'],
                'is_checkout_enabled' => (bool) $row['is_checkout_enabled'],
                'auction_title'       => $row['auction_title'],
                'product_name'        => $row['product_name'],
                'product_thumbnail'   => self::productImageUrl($row['product_thumbnail'] ?? null),
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    // ==========================================================
    // IMAGE URL HELPER
    // ==========================================================

    /**
     * Build a full product image URL from the stored thumbnail path.
     * Mirrors Auction::productImageUrl() / Product::imageUrl() exactly:
     *   - plain filename  → uploads/products/images/filename.jpg
     *   - uploads/...     → use path directly
     *   - http://...      → return as-is
     *   - null/empty      → null
     *
     * The previous version always prepended a bare '/uploads/', which
     * double-prefixed thumbnails already stored as 'uploads/products/
     * images/xxx.jpg', producing a broken image URL on the "won
     * auctions" card.
     */
    private static function productImageUrl(?string $filename): ?string
    {
        if (! $filename || trim($filename) === '') {
            return null;
        }

        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) {
            return $filename;
        }

        $clean = ltrim($filename, '/');

        if (str_starts_with($clean, 'uploads/')) {
            return image_url('/' . $clean);
        }

        return image_url('/uploads/products/images/' . $clean);
    }

    // ==========================================================
    // CREATE WINNER RECORD
    // ==========================================================

    public function create(int $auctionId, int $userId, float $winningBid): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_auction_winners
                (auction_id, user_id, winning_bid, notified, created_at)
            VALUES
                (?, ?, ?, 0, NOW())
        ");
        $stmt->execute([$auctionId, $userId, $winningBid]);
        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // MARK CONFIRMED (checkout placed)
    // ==========================================================

    public function markConfirmed(int $auctionId, int $checkoutOrderId): void
    {
        $this->pdo->prepare("
            UPDATE isk_auction_winners
            SET confirmed = 1, checkout_id = ?
            WHERE auction_id = ?
        ")->execute([$checkoutOrderId, $auctionId]);
    }

    // ==========================================================
    // MARK PAID
    // ==========================================================

    /**
     * $orderId, when given, also reconciles confirmed/checkout_id — a
     * self-healing safety net for when markConfirmed() didn't already
     * set them at checkout time (confirmed live: a real winner row was
     * found stuck at confirmed=0/checkout_id=NULL despite its order
     * already being paid, which left "My Wins" treating an already-paid
     * auction as still open for checkout). Only fills them in if still
     * unset, so it never overwrites a checkout_id from a different order.
     */
    public function markPaid(int $auctionId, ?int $orderId = null): void
    {
        if ($orderId !== null) {
            $this->pdo->prepare("
                UPDATE isk_auction_winners
                SET payment_status = 'paid',
                    confirmed      = 1,
                    checkout_id    = COALESCE(checkout_id, ?)
                WHERE auction_id = ?
            ")->execute([$orderId, $auctionId]);
            return;
        }

        $this->pdo->prepare("
            UPDATE isk_auction_winners
            SET payment_status = 'paid'
            WHERE auction_id = ?
        ")->execute([$auctionId]);
    }
}
