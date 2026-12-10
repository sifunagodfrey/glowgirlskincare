<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * Auction Model
 * --------------------------------------------------------------------------
 *
 * Handles all database operations for auction listings.
 *
 * Tables Used:
 *   Primary:   isk_auctions
 *   Joined:    isk_products (product name, thumbnail, vendor_id)
 *              isk_bids (bid counts)
 *              isk_auction_likes (like counts)
 *
 * Business Rules:
 *   - Public listing never shows cancelled auctions
 *   - Vendor can only edit/cancel auctions for their own products
 *   - Auction editable only if status = 'scheduled'
 *   - Auction cancellable only if no bids placed yet
 *   - Bid min threshold = current_price ?? start_price
 *
 */
class Auction
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // PUBLIC LISTING
    // GET /auction/listings
    // ==========================================================

    /**
     * Paginated list for public auction browsing.
     *
     * Filters:
     *   status   → scheduled | active | ended
     *   mode     → offline | live
     *   search   → title or product name
     *   page, per_page
     */
    public function getAll(array $filters = []): array
    {
        $this->autoTransitionDueAuctions();

        $where   = "WHERE a.status != 'cancelled'";
        $params  = [];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 12)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['status'])) {
            $where .= ' AND a.status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['mode'])) {
            $where .= ' AND a.auction_mode = :mode';
            $params[':mode'] = $filters['mode'];
        }

        if (!empty($filters['search'])) {
            $where .= ' AND (a.title LIKE :search OR p.name LIKE :search)';
            $params[':search'] = '%' . trim($filters['search']) . '%';
        }

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT a.id)
            FROM isk_auctions a
            LEFT JOIN isk_products p ON p.id = a.product_id
            {$where}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                a.id, a.title, a.auction_mode, a.stream_platform,
                a.stream_status, a.start_price, a.reserve_price,
                a.current_price, a.status, a.start_time, a.end_time,
                a.is_checkout_enabled, a.winner_id, a.created_at,
                p.id        AS product_id,
                p.name      AS product_name,
                p.slug      AS product_slug,
                p.thumbnail AS product_thumbnail,
                p.vendor_id AS vendor_id,
                COUNT(DISTINCT b.id) AS total_bids,
                COUNT(DISTINCT l.id) AS total_likes
            FROM isk_auctions a
            LEFT JOIN isk_products p      ON p.id = a.product_id
            LEFT JOIN isk_bids b          ON b.auction_id = a.id
            LEFT JOIN isk_auction_likes l ON l.auction_id = a.id
            {$where}
            GROUP BY a.id
            ORDER BY FIELD(a.status,'active','scheduled','ended') ASC, a.start_time ASC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => array_map([$this, 'formatCard'], $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []),
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // HAS THIS AUCTION ENDED? (SQL-side time check — avoids PHP/DB
    // timezone drift, same reasoning as Bid::placeBid()'s is_past_end)
    // ==========================================================

    public function isEnded(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT (status != 'active' OR end_time <= NOW()) AS is_ended
            FROM isk_auctions
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        $val = $stmt->fetchColumn();

        return $val === false ? true : (bool) $val;
    }

    // ==========================================================
    // SINGLE AUCTION DETAIL
    // GET /auction/listings/{id}
    // ==========================================================

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                a.*,
                p.id                AS product_id,
                p.name              AS product_name,
                p.slug              AS product_slug,
                p.thumbnail         AS product_thumbnail,
                p.short_description AS product_description,
                p.vendor_id         AS vendor_id,
                w.first_name        AS winner_first_name,
                w.last_name         AS winner_last_name,
                COUNT(DISTINCT b.id) AS total_bids,
                COUNT(DISTINCT l.id) AS total_likes
            FROM isk_auctions a
            LEFT JOIN isk_products p      ON p.id = a.product_id
            LEFT JOIN isk_users w         ON w.id = a.winner_id
            LEFT JOIN isk_bids b          ON b.auction_id = a.id
            LEFT JOIN isk_auction_likes l ON l.auction_id = a.id
            WHERE a.id = ?
            GROUP BY a.id
            LIMIT 1
        ");

        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->formatDetail($row) : null;
    }

    // ==========================================================
    // VENDOR — AUCTIONS FOR THEIR PRODUCTS
    // ==========================================================

    /**
     * Returns auctions linked to the vendor's products.
     * isk_products.vendor_id = vendor's user ID from isk_users.
     */
    public function getByVendor(int $vendorUserId, array $filters = []): array
    {
        $where   = 'WHERE p.vendor_id = :vendor_id';
        $params  = [':vendor_id' => $vendorUserId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 12)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['status'])) {
            $where .= ' AND a.status = :status';
            $params[':status'] = $filters['status'];
        }

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT a.id)
            FROM isk_auctions a
            LEFT JOIN isk_products p ON p.id = a.product_id
            {$where}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                a.id, a.title, a.status, a.auction_mode,
                a.start_price, a.current_price,
                a.start_time, a.end_time, a.winner_id,
                a.is_checkout_enabled, a.created_at,
                p.name AS product_name, p.thumbnail AS product_thumbnail,
                COUNT(DISTINCT b.id) AS total_bids
            FROM isk_auctions a
            LEFT JOIN isk_products p ON p.id = a.product_id
            LEFT JOIN isk_bids b    ON b.auction_id = a.id
            {$where}
            GROUP BY a.id
            ORDER BY a.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // OWNERSHIP CHECK
    // ==========================================================

    /**
     * Verify auction belongs to the vendor (via product.vendor_id).
     * Returns the auction row if owned, null otherwise.
     */
    public function findByIdAndVendor(int $auctionId, int $vendorUserId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.*
            FROM isk_auctions a
            JOIN isk_products p ON p.id = a.product_id
            WHERE a.id = ? AND p.vendor_id = ?
            LIMIT 1
        ");
        $stmt->execute([$auctionId, $vendorUserId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // CREATE (Vendor)
    // ==========================================================

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_auctions
                (product_id, title, description, auction_mode,
                 start_price, reserve_price, start_time, end_time, created_by)
            VALUES
                (:product_id, :title, :description, :auction_mode,
                 :start_price, :reserve_price, :start_time, :end_time, :created_by)
        ");

        $stmt->execute([
            ':product_id'    => (int) $data['product_id'],
            ':title'         => $data['title'],
            ':description'   => $data['description'] ?? null,
            ':auction_mode'  => $data['auction_mode'] ?? 'offline',
            ':start_price'   => (float) $data['start_price'],
            ':reserve_price' => isset($data['reserve_price']) ? (float) $data['reserve_price'] : null,
            ':start_time'    => $data['start_time'],
            ':end_time'      => $data['end_time'],
            ':created_by'    => (int) $data['created_by'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // UPDATE (Vendor — only scheduled auctions)
    // ==========================================================

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_auctions
            SET title         = :title,
                description   = :description,
                start_price   = :start_price,
                reserve_price = :reserve_price,
                start_time    = :start_time,
                end_time      = :end_time,
                updated_at    = NOW()
            WHERE id = :id AND status = 'scheduled'
        ");

        $stmt->execute([
            ':title'         => $data['title'],
            ':description'   => $data['description'] ?? null,
            ':start_price'   => (float) $data['start_price'],
            ':reserve_price' => isset($data['reserve_price']) ? (float) $data['reserve_price'] : null,
            ':start_time'    => $data['start_time'],
            ':end_time'      => $data['end_time'],
            ':id'            => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    // ==========================================================
    // CANCEL (Vendor — only if no bids)
    // ==========================================================

    /**
     * Cancel an auction. Returns false if bids already placed.
     */
    public function cancel(int $id): bool
    {
        $bidCheck = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_bids WHERE auction_id = ?"
        );
        $bidCheck->execute([$id]);

        if ((int) $bidCheck->fetchColumn() > 0) {
            return false; // cannot cancel — bids exist
        }

        $stmt = $this->pdo->prepare("
            UPDATE isk_auctions
            SET status = 'cancelled', updated_at = NOW()
            WHERE id = ? AND status IN ('scheduled', 'active')
        ");
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    // ==========================================================
    // POLLING — LIVE STATUS SNAPSHOT (5s poll target)
    // ==========================================================

    /**
     * Lightweight status-only fetch for the live-polling endpoints
     * (bids/latest, comments/latest) — avoids the heavier joins/counts
     * that findById() does. Mirrors the fields the website's
     * AuctionController::latestBids() computes: status, stream_status,
     * current_price, and end_time (used to derive is_ended).
     */
    public function getLiveStatus(int $id): ?array
    {
        // is_past_end computed in SQL (end_time <= NOW()) — see
        // autoTransition()'s doc comment for why this must never be a
        // PHP-side strtotime()/time() comparison.
        $stmt = $this->pdo->prepare("
            SELECT id, status, stream_status, current_price, start_price, end_time,
                   (end_time IS NOT NULL AND end_time <= NOW()) AS is_past_end
            FROM isk_auctions
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return [
            'status'        => $row['status'],
            'stream_status' => $row['stream_status'],
            'current_price' => $row['current_price'] !== null
                ? (float) $row['current_price']
                : (float) $row['start_price'],
            'end_time'      => $row['end_time'],
            'is_ended'      => $row['status'] === 'ended'
                || $row['status'] === 'cancelled'
                || (bool) $row['is_past_end'],
        ];
    }

    // ==========================================================
    // SCHEDULED AUTO-START / AUTO-END
    // ==========================================================
    //
    // The website drives these transitions via two artisan commands
    // (auctions:start-scheduled, auctions:end-expired) run every minute
    // by system cron. This API has no cron of its own, so the same
    // transitions are applied reactively instead — triggered from the
    // endpoints a viewer/bidder actually hits (single-auction detail,
    // the 5s bid-poll, placing a bid, and the listing query), so an
    // auction never sits stale for more than the polling interval.

    /**
     * Advances a single auction if it's due:
     *   scheduled -> active   (start_time has passed)
     *   active    -> ended    (end_time has passed, winner determined)
     *
     * Safe to call on every request — a cheap no-op when nothing is due.
     * Returns end-of-auction info only when THIS call is the one that
     * just closed it out (so the caller can send the winner email),
     * null otherwise.
     */
    public function autoTransition(int $id): ?array
    {
        // Due-ness is computed entirely in SQL (start_time <= NOW(),
        // end_time <= NOW()) rather than comparing a fetched datetime
        // string against PHP's time()/strtotime() — the app server and
        // DB server can run in different timezones (confirmed live: a
        // 1-hour offset in this environment), which silently breaks any
        // PHP-side comparison of a naive DB datetime string.
        $stmt = $this->pdo->prepare("
            SELECT status,
                   (start_time IS NOT NULL AND start_time <= NOW()) AS start_due,
                   (end_time   IS NOT NULL AND end_time   <= NOW()) AS end_due
            FROM isk_auctions
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        if ($row['status'] === 'scheduled' && (bool) $row['start_due']) {
            $this->pdo->prepare(
                "UPDATE isk_auctions SET status = 'active', updated_at = NOW() WHERE id = ? AND status = 'scheduled'"
            )->execute([$id]);
            $row['status'] = 'active';
        }

        if ($row['status'] === 'active' && (bool) $row['end_due']) {
            return $this->endAuctionNow($id);
        }

        return null;
    }

    /**
     * Bulk version of the scheduled/active-due check used by getAll()
     * so listing status badges stay accurate without anyone having
     * opened the specific auction yet. Public so it can also be run
     * on a schedule (see cron/transition_auctions.php) — relying on
     * getAll() alone means a due auction only flips the moment someone
     * next loads the listing, which can lag well behind its actual
     * start_time/end_time if traffic is quiet.
     */
    public function autoTransitionDueAuctions(): void
    {
        $stmt = $this->pdo->query("
            SELECT id FROM isk_auctions
            WHERE (status = 'scheduled' AND start_time <= NOW())
               OR (status = 'active' AND end_time <= NOW())
        ");
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $this->autoTransition((int) $id);
        }
    }

    /**
     * Mirrors the website's Auction::endAuction() exactly: locks the
     * auction row, finds the highest still-valid bid (status='active' —
     * a bid can be marked 'outdated' if the vendor edits the auction
     * mid-flight, matching the website's bids()->active() scope), and
     * either records a winner (respecting reserve_price) or closes the
     * auction with none. Idempotent — re-checks status='active' under
     * the lock so two concurrent callers can't both process the same
     * auction.
     */
    private function endAuctionNow(int $id): ?array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, reserve_price FROM isk_auctions WHERE id = ? AND status = 'active' FOR UPDATE"
            );
            $stmt->execute([$id]);
            $auction = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$auction) {
                // Already processed by a concurrent request.
                $this->pdo->rollBack();
                return null;
            }

            $bidStmt = $this->pdo->prepare("
                SELECT user_id, bid_amount
                FROM isk_bids
                WHERE auction_id = ? AND status = 'active'
                ORDER BY bid_amount DESC, created_at ASC
                LIMIT 1
            ");
            $bidStmt->execute([$id]);
            $highestBid = $bidStmt->fetch(PDO::FETCH_ASSOC);

            $reserve   = $auction['reserve_price'] !== null ? (float) $auction['reserve_price'] : 0.0;
            $hasWinner = $highestBid && (!$reserve || (float) $highestBid['bid_amount'] >= $reserve);

            if ($hasWinner) {
                $winnerId   = (int) $highestBid['user_id'];
                $winningBid = (float) $highestBid['bid_amount'];

                $this->pdo->prepare("
                    UPDATE isk_auctions
                    SET status = 'ended', stream_status = 'ended', winner_id = ?,
                        is_checkout_enabled = 1,
                        checkout_deadline = DATE_ADD(NOW(), INTERVAL 48 HOUR),
                        updated_at = NOW()
                    WHERE id = ?
                ")->execute([$winnerId, $id]);

                // Mirrors AuctionWinner::create() — done inline here
                // rather than instantiating that model, to keep Auction
                // self-contained (no circular model dependency).
                $this->pdo->prepare("
                    INSERT INTO isk_auction_winners (auction_id, user_id, winning_bid, notified, created_at)
                    VALUES (?, ?, ?, 0, NOW())
                ")->execute([$id, $winnerId, $winningBid]);

                $result = [
                    'ended'          => true,
                    'winner_user_id' => $winnerId,
                    'winning_bid'    => $winningBid,
                ];
            } else {
                $this->pdo->prepare("
                    UPDATE isk_auctions
                    SET status = 'ended', stream_status = 'ended', winner_id = NULL,
                        is_checkout_enabled = 0, updated_at = NOW()
                    WHERE id = ?
                ")->execute([$id]);

                $result = ['ended' => true, 'winner_user_id' => null, 'winning_bid' => null];
            }

            $this->pdo->commit();
            return $result;

        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            return null;
        }
    }

    // ==========================================================
    // UPDATE CURRENT PRICE (after bid placed)
    // ==========================================================

    public function updateCurrentPrice(int $id, float $amount): void
    {
        $this->pdo->prepare(
            "UPDATE isk_auctions SET current_price = ?, updated_at = NOW() WHERE id = ?"
        )->execute([$amount, $id]);
    }

    // ==========================================================
    // LOCK FOR BID (use inside transaction only)
    // ==========================================================

    /**
     * Fetch auction with FOR UPDATE lock.
     * Must be called inside an open transaction.
     */
    public function lockForBid(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, status, start_price, current_price, end_time
            FROM isk_auctions
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // VENDOR DASHBOARD STATS
    // ==========================================================

    public function getVendorStats(int $vendorUserId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(DISTINCT a.id)          AS total_auctions,
                SUM(a.status = 'active')      AS active_count,
                SUM(a.status = 'scheduled')   AS scheduled_count,
                SUM(a.status = 'ended')       AS ended_count,
                SUM(a.status = 'cancelled')   AS cancelled_count
            FROM isk_auctions a
            JOIN isk_products p ON p.id = a.product_id AND p.vendor_id = ?
        ");
        $stmt->execute([$vendorUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_auctions'  => (int) ($row['total_auctions']  ?? 0),
            'active'          => (int) ($row['active_count']    ?? 0),
            'scheduled'       => (int) ($row['scheduled_count'] ?? 0),
            'ended'           => (int) ($row['ended_count']     ?? 0),
            'cancelled'       => (int) ($row['cancelled_count'] ?? 0),
        ];
    }

    // ==========================================================
    // FORMAT HELPERS (private)
    // ==========================================================

    private function formatCard(array $row): array
    {
        return [
            'id'                  => (int) $row['id'],
            'title'               => $row['title'],
            'auction_mode'        => $row['auction_mode'],
            'stream_platform'     => $row['stream_platform'] ?? 'none',
            'stream_status'       => $row['stream_status']   ?? 'pending',
            'stream_room'         => $row['stream_room']     ?? null,
            'status'              => $row['status'],
            'start_price'         => (float) $row['start_price'],
            'current_price'       => $row['current_price'] !== null
                                        ? (float) $row['current_price']
                                        : null,
            'start_time'          => $row['start_time'],
            'end_time'            => $row['end_time'],
            'total_bids'          => (int) ($row['total_bids']  ?? 0),
            'total_likes'         => (int) ($row['total_likes'] ?? 0),
            'has_winner'          => !empty($row['winner_id']),
            'is_checkout_enabled' => (bool) $row['is_checkout_enabled'],
            'product' => [
                'id'   => (int) ($row['product_id'] ?? 0),
                'name' => $row['product_name']      ?? null,
                'slug' => $row['product_slug']      ?? null,
                // Field is named 'image' to match Flutter AuctionProductInfo.fromJson
                // which reads json['image']. The old API used 'image'; the rewritten
                // API mistakenly used 'thumbnail', causing images to be null in the app.
                'image' => $this->productImageUrl($row['product_thumbnail'] ?? null),
            ],
        ];
    }

    private function formatDetail(array $row): array
    {
        $card = $this->formatCard($row);
        $card['description']                = $row['description']       ?? null;
        $card['reserve_price']              = $row['reserve_price'] !== null
                                                ? (float) $row['reserve_price']
                                                : null;
        $card['checkout_deadline']          = $row['checkout_deadline'] ?? null;
        $card['winner_id']                  = $row['winner_id'] ? (int) $row['winner_id'] : null;
        // The app's "Won by {name}" banner (AuctionModel.winnerName) reads
        // this nested object — without it, every ended auction showed
        // "Won by a bidder" regardless of who actually won. Names are
        // masked the same way Bid::getByAuction()'s bidder_name already
        // is (first letter + asterisks) — a winner's real name must never
        // be shown in full, same privacy rule as every other bidder.
        $card['winner']                     = $row['winner_id'] ? [
            'first_name' => $this->maskName($row['winner_first_name'] ?? ''),
            'last_name'  => $this->maskName($row['winner_last_name']  ?? ''),
        ] : null;
        $card['product']['description']     = $row['product_description'] ?? null;
        $card['product']['vendor_id']       = $row['vendor_id'] ? (int) $row['vendor_id'] : null;
        return $card;
    }

    // ==========================================================
    // IMAGE URL HELPER
    // ==========================================================

    /**
     * Build a full product image URL from the stored thumbnail path.
     *
     * Uses the same normalization logic as Product::imageUrl():
     *   - plain filename  → uploads/products/images/filename.jpg
     *   - uploads/...     → use path directly
     *   - http://...      → return as-is
     *   - null/empty      → null
     */
    private function productImageUrl(?string $filename): ?string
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

        // Legacy plain filename — lives in uploads/products/images/
        return image_url('/uploads/products/images/' . $clean);
    }

    // ==========================================================
    // NAME MASKING HELPER
    // ==========================================================

    /**
     * Masks a name to first letter + asterisks, e.g. "Sifuna" -> "S*****".
     * Mirrors Bid::getByAuction()'s bidder_name CONCAT exactly, so the
     * winner's name in the detail response is never shown in full —
     * same privacy rule as every other bidder.
     */
    private function maskName(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }
        $first = mb_strtoupper(mb_substr($name, 0, 1));
        $rest  = max(0, mb_strlen($name) - 1);
        return $first . str_repeat('*', $rest);
    }
}
