<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Auction;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Auction;
use Isokoni\Api\Models\AuctionComment;
use Isokoni\Api\Models\AuctionLike;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\UserMessage;
use Core\Services\NotificationEmailService;
use Core\Services\MailConfigService;

/**
 * --------------------------------------------------------------------------
 * AuctionListingController
 * --------------------------------------------------------------------------
 *
 * Handles public auction browsing and vendor auction management.
 *
 * Public routes (no auth):
 *   GET  /api/v2/auction/listings           → index()   paginated list
 *   GET  /api/v2/auction/listings/{id}      → show()    single auction detail
 *   POST /api/v2/auction/{id}/like          → like()    toggle like by IP
 *   POST /api/v2/auction/{id}/comment       → comment() post a comment
 *   GET  /api/v2/auction/{id}/comments      → comments() list comments
 *
 * Vendor routes (vendor middleware):
 *   POST /api/v2/auction/listings           → store()   create auction
 *   POST /api/v2/auction/listings/{id}      → update()  edit auction
 *   POST /api/v2/auction/listings/{id}/cancel → destroy() cancel auction
 *
 * Related Models:
 *   Auction.php, AuctionComment.php, AuctionLike.php
 *
 * Related Tables:
 *   isk_auctions, isk_products, isk_bids,
 *   isk_auction_comments, isk_auction_likes
 *
 */
class AuctionListingController
{
    private PDO $pdo;
    private Auction $auction;
    private AuctionComment $comments;
    private AuctionLike $likes;
    private User $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->auction  = new Auction($pdo);
        $this->comments = new AuctionComment($pdo);
        $this->likes    = new AuctionLike($pdo);
        $this->user     = new User($pdo);
    }

    // ==========================================================
    // PUBLIC — LIST AUCTIONS
    // GET /auction/listings
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $query = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'status'   => 'nullable|in:scheduled,active,ended',
                'mode'     => 'nullable|in:offline,live',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->auction->getAll([
                'status'   => $query['status']   ?? null,
                'mode'     => $query['mode']      ?? null,
                'search'   => $query['search']    ?? null,
                'page'     => $query['page']      ?? 1,
                'per_page' => $query['per_page']  ?? 12,
            ]);

            return Response::paginated($result, 'Auctions fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch auctions.');
        }
    }

    // ==========================================================
    // PUBLIC — SINGLE AUCTION DETAIL
    // GET /auction/listings/{id}
    // ==========================================================

    public function show(array $request): string
    {
        try {

            $id = (int) ($request['params']['id'] ?? 0);

            if ($id <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            // Scheduled auto-start / auto-end — see Auction::autoTransition()
            // doc comment for why this is reactive rather than cron-driven.
            $endInfo = $this->auction->autoTransition($id);
            if ($endInfo !== null && $endInfo['winner_user_id'] !== null) {
                $this->notifyAuctionWon($endInfo['winner_user_id'], $id, $endInfo['winning_bid']);
            }

            $auction = $this->auction->findById($id);

            if (!$auction) {
                return Response::notFound('Auction not found.');
            }

            // -------------------
            // Attach recent comments
            // -------------------

            $auction['recent_comments'] = $this->comments->getByAuction($id, 5);

            // -------------------
            // Has this visitor already liked it? Likes are tracked by IP
            // (isk_auction_likes has no user_id column), so this is the
            // same identity toggle()/count() already use. Without this,
            // the detail response gave the app no way to know the current
            // like state, so the like button always reset to "not liked"
            // on every page load — even right after the user just liked it.
            // -------------------

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $auction['is_liked'] = $this->likes->hasLiked($id, $ipAddress);

            // -------------------
            // Attach Jitsi domain for live auctions so the mobile app
            // can build the WebView URL without a separate API call.
            // Only included when auction_mode = 'live' to keep the
            // payload small for offline auctions.
            // -------------------
            // ── Jitsi domain (skip silently if table doesn't exist yet) ────
            $auction['jitsi_base_url'] = null;
            $auction['jitsi_api_key']  = null;
            try {
                if (($auction['auction_mode'] ?? '') === 'live') {
                    $jitsiStmt = $this->pdo->query("
                        SELECT base_url, api_key FROM isk_jitsi_settings
                        WHERE active = 1
                        LIMIT 1
                    ");
                    $jitsiRow = $jitsiStmt ? $jitsiStmt->fetch(\PDO::FETCH_ASSOC) : false;
                    $auction['jitsi_base_url'] = $jitsiRow['base_url'] ?? 'https://8x8.vc';
                    $auction['jitsi_api_key']  = $jitsiRow['api_key']  ?? null;
                }
            } catch (\Throwable $_jitsi) {
                // isk_jitsi_settings table not yet created — jitsi_domain stays null
            }

            return Response::success('Auction fetched successfully.', $auction);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch auction.');
        }
    }

    // ==========================================================
    // PUBLIC — GET COMMENTS
    // GET /auction/{id}/comments
    // ==========================================================

    public function comments(array $request): string
    {
        try {

            $id = (int) ($request['params']['id'] ?? 0);

            if ($id <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            $limit = min(50, max(1, (int) ($request['query']['limit'] ?? 20)));

            return Response::success(
                'Comments fetched.',
                $this->comments->getByAuction($id, $limit)
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch comments.');
        }
    }

    // ==========================================================
    // PUBLIC — LATEST COMMENTS (5s poll target, mirrors website's
    // AuctionController::latestComments())
    // GET /auction/{id}/comments/latest
    // ==========================================================

    public function latestComments(array $request): string
    {
        try {

            $id = (int) ($request['params']['id'] ?? 0);

            if ($id <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            return Response::success('Latest comments fetched.', [
                'comments' => $this->comments->getByAuction($id, 30),
                'count'    => $this->comments->countByAuction($id),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch latest comments.');
        }
    }

    // ==========================================================
    // PUBLIC — POST COMMENT
    // POST /auction/{id}/comment
    // ==========================================================

    public function comment(array $request): string
    {
        try {

            $id   = (int) ($request['params']['id'] ?? 0);
            $body = $request['body'] ?? [];

            if ($id <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            $validation = Validator::validate($body, [
                'comment'   => 'required|min:2|max:500',
                'user_name' => 'nullable|max:100',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $auction = $this->auction->findById($id);
            if (!$auction) {
                return Response::notFound('Auction not found.');
            }

            if (($auction['status'] ?? null) === 'scheduled') {
                return Response::badRequest('This auction has not started yet. Comments open when it starts.');
            }

            if ($this->auction->isEnded($id)) {
                return Response::badRequest('This auction has ended. Comments are closed.');
            }

            $userName = trim($body['user_name'] ?? 'Anonymous');
            $commentText = trim($body['comment']);

            $this->comments->create($id, $userName, $commentText);

            $this->notifyCommentPending($request, $auction, $commentText);

            return Response::success('Your comment has been submitted for approval.', [
                'user_name' => $userName,
                'comment'   => $commentText,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to post comment.');
        }
    }

    // ==========================================================
    // PUBLIC — TOGGLE LIKE
    // POST /auction/{id}/like
    // ==========================================================

    public function like(array $request): string
    {
        try {

            $id        = (int) ($request['params']['id'] ?? 0);
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

            if ($id <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            $result = $this->likes->toggle($id, $ipAddress);

            return Response::success(
                $result['liked'] ? 'Auction liked.' : 'Like removed.',
                $result
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to process like.');
        }
    }

    // ==========================================================
    // VENDOR — CREATE AUCTION
    // POST /auction/listings
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $vendorUserId = (int) ($request['auth']['id'] ?? 0);
            $body         = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'product_id'  => 'required|integer',
                'title'       => 'required|min:5|max:255',
                'start_price' => 'required|numeric',
                'start_time'  => 'required',
                'end_time'    => 'required',
                'auction_mode'=> 'nullable|in:offline,live',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            // -------------------
            // Validate product belongs to vendor
            // -------------------

            $productCheck = $this->pdo->prepare("
                SELECT id FROM isk_products
                WHERE id = ? AND vendor_id = ? AND is_active = 1
                LIMIT 1
            ");
            $productCheck->execute([(int)$body['product_id'], $vendorUserId]);

            if (!$productCheck->fetch()) {
                return Response::forbidden('Product not found or does not belong to your store.');
            }

            // -------------------
            // Validate dates
            // -------------------

            if (strtotime($body['start_time']) >= strtotime($body['end_time'])) {
                return Response::badRequest('End time must be after start time.');
            }

            $auctionId = $this->auction->create([
                'product_id'    => (int) $body['product_id'],
                'title'         => trim($body['title']),
                'description'   => $body['description']    ?? null,
                'auction_mode'  => $body['auction_mode']   ?? 'offline',
                'start_price'   => (float) $body['start_price'],
                'reserve_price' => isset($body['reserve_price']) ? (float)$body['reserve_price'] : null,
                'start_time'    => $body['start_time'],
                'end_time'      => $body['end_time'],
                'created_by'    => $vendorUserId,
            ]);

            return Response::success(
                'Auction created successfully.',
                ['auction_id' => $auctionId],
                null, 201
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // VENDOR — UPDATE AUCTION
    // POST /auction/listings/{id}
    // ==========================================================

    public function update(array $request): string
    {
        try {

            $vendorUserId = (int) ($request['auth']['id'] ?? 0);
            $auctionId    = (int) ($request['params']['id'] ?? 0);
            $body         = $request['body'] ?? [];

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            // -------------------
            // Ownership check
            // -------------------

            $auction = $this->auction->findByIdAndVendor($auctionId, $vendorUserId);

            if (!$auction) {
                return Response::forbidden('Auction not found or access denied.');
            }

            if ($auction['status'] !== 'scheduled') {
                return Response::badRequest('Only scheduled auctions can be edited.');
            }

            $validation = Validator::validate($body, [
                'title'       => 'required|min:5|max:255',
                'start_price' => 'required|numeric',
                'start_time'  => 'required',
                'end_time'    => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $updated = $this->auction->update($auctionId, [
                'title'         => trim($body['title']),
                'description'   => $body['description']    ?? null,
                'start_price'   => (float) $body['start_price'],
                'reserve_price' => isset($body['reserve_price']) ? (float)$body['reserve_price'] : null,
                'start_time'    => $body['start_time'],
                'end_time'      => $body['end_time'],
            ]);

            if (!$updated) {
                return Response::badRequest('Failed to update auction. It may no longer be in scheduled status.');
            }

            return Response::success('Auction updated successfully.');

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // VENDOR — CANCEL AUCTION
    // POST /auction/listings/{id}/cancel
    // ==========================================================

    public function destroy(array $request): string
    {
        try {

            $vendorUserId = (int) ($request['auth']['id'] ?? 0);
            $auctionId    = (int) ($request['params']['id'] ?? 0);

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            // -------------------
            // Ownership check
            // -------------------

            $auction = $this->auction->findByIdAndVendor($auctionId, $vendorUserId);

            if (!$auction) {
                return Response::forbidden('Auction not found or access denied.');
            }

            $cancelled = $this->auction->cancel($auctionId);

            if (!$cancelled) {
                return Response::badRequest(
                    'Cannot cancel this auction. It may already have bids placed or be in a non-cancellable status.'
                );
            }

            return Response::success('Auction cancelled successfully.');

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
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

    // ==========================================================
    // SIDE EFFECT — "your comment is pending approval" email.
    // Never allowed to break the comment-posting request. comment() is
    // now behind auth middleware specifically so this can identify a
    // real user to email (the route used to be public/anonymous).
    // ==========================================================

    private function notifyCommentPending(
        array $request,
        array $auction,
        string $commentText
    ): void {
        try {
            $userId = Auth::id($request);
            if ($userId === null) {
                return;
            }

            $user = $this->user->findById($userId);
            if (!$user || empty($user['email'])) {
                return;
            }

            MailConfigService::load($this->pdo);
            (new NotificationEmailService())->commentPendingApproval(
                ['comment' => $commentText],
                ['title' => $auction['title'] ?? 'Auction'],
                $user
            );
        } catch (\Throwable $e) {}
    }
}
