<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Auction;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Core\Services\MailConfigService;
use Core\Services\NotificationEmailService;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Auction;
use Isokoni\Api\Models\Bid;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\UserMessage;

/**
 * --------------------------------------------------------------------------
 * AuctionBidController
 * --------------------------------------------------------------------------
 *
 * Handles bid placement and bid history retrieval.
 *
 * Public routes (no auth):
 *   GET  /api/v2/auction/{id}/bids       → index()     public bid list (names masked)
 *
 * Customer routes (auth middleware):
 *   POST /api/v2/auction/{id}/bid        → store()     place a bid
 *   GET  /api/v2/auction/{id}/my-bid     → myBid()     user's bid on this auction
 *
 * Vendor routes (vendor middleware):
 *   GET  /api/v2/auction/listings/{id}/bids → vendorView() full bid list with user info
 *
 * Related Models:  Bid.php, Auction.php
 * Related Tables:  isk_bids, isk_auctions, isk_users
 *
 */
class AuctionBidController
{
    private PDO $pdo;
    private Bid $bid;
    private Auction $auction;
    private User $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->bid     = new Bid($pdo);
        $this->auction = new Auction($pdo);
        $this->user    = new User($pdo);
    }

    // ==========================================================
    // PUBLIC — BID HISTORY (names masked)
    // GET /auction/{id}/bids
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $auctionId = (int) ($request['params']['id'] ?? 0);

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            $auction = $this->auction->findById($auctionId);
            if (!$auction) {
                return Response::notFound('Auction not found.');
            }

            $page    = max(1, (int) ($request['query']['page'] ?? 1));
            $perPage = min(50, max(1, (int) ($request['query']['per_page'] ?? 20)));

            $result = $this->bid->getByAuction($auctionId, $page, $perPage);

            return Response::paginated($result, 'Bids fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch bids.');
        }
    }

    // ==========================================================
    // PUBLIC — LATEST BIDS (5s poll target, mirrors website's
    // AuctionController::latestBids())
    // GET /auction/{id}/bids/latest
    // ==========================================================

    public function latest(array $request): string
    {
        try {

            $auctionId = (int) ($request['params']['id'] ?? 0);

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            // Scheduled auto-start / auto-end — this 5s poll is what
            // guarantees an auction closes out within seconds of its
            // end_time even if nobody else touches it. See
            // Auction::autoTransition() doc comment for why this is
            // reactive rather than cron-driven.
            $endInfo = $this->auction->autoTransition($auctionId);
            if ($endInfo !== null && $endInfo['winner_user_id'] !== null) {
                $this->notifyAuctionWon($endInfo['winner_user_id'], $auctionId, $endInfo['winning_bid']);
            }

            $status = $this->auction->getLiveStatus($auctionId);
            if (!$status) {
                return Response::notFound('Auction not found.');
            }

            $result = $this->bid->getLatestForAuction($auctionId, 10);

            return Response::success('Latest bids fetched.', [
                'count'         => $result['count'],
                'highest_bid'   => $status['current_price'],
                'bids'          => $result['bids'],
                'stream_status' => $status['stream_status'],
                'status'        => $status['status'],
                'is_ended'      => $status['is_ended'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch latest bids.');
        }
    }

    // ==========================================================
    // CUSTOMER — PLACE BID
    // POST /auction/{id}/bid  [auth]
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $auctionId = (int) ($request['params']['id'] ?? 0);
            $body      = $request['body'] ?? [];

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            // A bid attempt is also a valid trigger to close out an
            // auction whose end_time has already passed — otherwise a
            // stale 'active' row would keep accepting bids until the
            // next poll/view happens to touch it.
            $endInfo = $this->auction->autoTransition($auctionId);
            if ($endInfo !== null && $endInfo['winner_user_id'] !== null) {
                $this->notifyAuctionWon($endInfo['winner_user_id'], $auctionId, $endInfo['winning_bid']);
            }

            // -------------------
            // Validate input
            // -------------------

            $validation = Validator::validate($body, [
                'bid_amount' => 'required|numeric',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $bidAmount = (float) $body['bid_amount'];

            if ($bidAmount <= 0) {
                return Response::badRequest('Bid amount must be greater than zero.');
            }

            // -------------------
            // Determine client IP and platform
            // -------------------

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
            $platform  = 'mobile';  // this API is for the Flutter app

            // -------------------
            // Place bid (all validation happens inside Bid::placeBid)
            // -------------------

            $result = $this->bid->placeBid(
                $auctionId,
                $userId,
                $bidAmount,
                $platform,
                $ipAddress
            );

            // ── Email: bid placed + outbid notification ──────────────
            try {
                MailConfigService::load($this->pdo);
                $svc = new NotificationEmailService();

                $aStmt = $this->pdo->prepare(
                    "SELECT id, title, end_time FROM isk_auctions WHERE id = ? LIMIT 1"
                );
                $aStmt->execute([$auctionId]);
                $auctionRow = $aStmt->fetch(\PDO::FETCH_ASSOC);

                $uStmt = $this->pdo->prepare(
                    "SELECT id, first_name, email FROM isk_users WHERE id = ? LIMIT 1"
                );
                $uStmt->execute([$userId]);
                $bidderRow = $uStmt->fetch(\PDO::FETCH_ASSOC);

                if ($auctionRow && $bidderRow) {
                    // Use $bidAmount (the local variable in this controller)
                    $svc->bidPlaced(
                        ['bid_amount' => $bidAmount],
                        $auctionRow,
                        $bidderRow
                    );
                }

                // Outbid notification — get previous highest bidder from result
                $prevUserId = $result['prev_highest_user_id'] ?? null;
                if ($prevUserId && $prevUserId !== $userId) {
                    $prevStmt = $this->pdo->prepare(
                        "SELECT id, first_name, email FROM isk_users WHERE id = ? LIMIT 1"
                    );
                    $prevStmt->execute([$prevUserId]);
                    $prevUser = $prevStmt->fetch(\PDO::FETCH_ASSOC);
                    if ($prevUser && $auctionRow) {
                        $svc->outbid(
                            ['bid_amount' => $result['prev_highest_amount'] ?? 0, 'user_id' => $prevUserId],
                            $auctionRow,
                            $bidAmount,
                            $prevUser
                        );
                    }
                }
            } catch (\Throwable $e) {}
            // ────────────────────────────────────────────────────────

            return Response::success('Bid placed successfully.', $result, null, 201);

        } catch (Exception $e) {
            // placeBid throws descriptive exceptions for business rule failures
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // CUSTOMER — MY BID ON THIS AUCTION
    // GET /auction/{id}/my-bid  [auth]
    // ==========================================================

    public function myBid(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $auctionId = (int) ($request['params']['id'] ?? 0);

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            $bid = $this->bid->getUserBid($auctionId, $userId);

            if (!$bid) {
                return Response::success('You have not placed a bid on this auction.', null);
            }

            // -------------------
            // Get current highest for context
            // -------------------

            $highest = $this->bid->getHighestBidAmount($auctionId);

            return Response::success('Your bid fetched successfully.', [
                'your_bid'        => $bid,
                'current_highest' => $highest,
                'is_winning'      => $bid['is_highest'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch your bid.');
        }
    }

    // ==========================================================
    // VENDOR — FULL BID LIST (with user details)
    // GET /auction/listings/{id}/bids  [vendor]
    // ==========================================================

    public function vendorView(array $request): string
    {
        try {

            $vendorUserId = (int) ($request['auth']['id'] ?? 0);
            $auctionId    = (int) ($request['params']['id'] ?? 0);

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            // -------------------
            // Verify auction belongs to vendor's products
            // -------------------

            $auction = $this->auction->findByIdAndVendor($auctionId, $vendorUserId);

            if (!$auction) {
                return Response::forbidden('Auction not found or access denied.');
            }

            $bids = $this->bid->getByAuctionForVendor($auctionId);

            return Response::success('Bids fetched successfully.', [
                'auction_id'    => $auctionId,
                'total_bids'    => count($bids),
                'current_price' => $auction['current_price'] ?? $auction['start_price'],
                'bids'          => $bids,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch bids.');
        }
    }

    // ==========================================================
    // SIDE EFFECT — winner email when autoTransition() just ended
    // an auction with a winner. Never allowed to break the request.
    // ==========================================================

    private function notifyAuctionWon(int $winnerUserId, int $auctionId, float $winningBid): void
    {
        try {
            $user = $this->user->findById($winnerUserId);
            if (!$user) {
                return;
            }

            $titleStmt = $this->pdo->prepare("SELECT title FROM isk_auctions WHERE id = ? LIMIT 1");
            $titleStmt->execute([$auctionId]);
            $title = $titleStmt->fetchColumn();

            MailConfigService::load($this->pdo);
            (new NotificationEmailService())->auctionWon(
                ['title' => $title ?: 'Auction'],
                $user,
                $winningBid
            );
        } catch (\Throwable $e) {}

        try {
            $safeTitle = $title ?: 'Auction';
            (new UserMessage($this->pdo))->create(
                $winnerUserId,
                'You Won an Auction: ' . $safeTitle,
                "Congratulations, you won the auction for \"{$safeTitle}\" with a winning bid of KES "
                    . number_format($winningBid, 2) . '. Please complete checkout before the deadline.',
                'auction',
                $auctionId
            );
        } catch (\Throwable $e) {}
    }
}
