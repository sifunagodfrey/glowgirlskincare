<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Auction;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Auction;
use Isokoni\Api\Models\AuctionWinner;
use Isokoni\Api\Models\AuctionOrder;
use Isokoni\Api\Models\Shipping;

/**
 * --------------------------------------------------------------------------
 * AuctionCheckoutController
 * --------------------------------------------------------------------------
 *
 * Handles the winner checkout flow after an auction ends.
 *
 * Routes (all require auth middleware):
 *   GET  /api/v2/auction/my-wins         → myWins()     list won auctions
 *   POST /api/v2/auction/{id}/checkout   → store()      place auction order
 *   GET  /api/v2/auction/orders/{id}     → orderDetail() view order
 *
 * Checkout Flow:
 *   1. Customer calls GET /auction/my-wins — sees auctions they won
 *   2. For each win where is_checkout_enabled = 1, they can checkout
 *   3. POST /auction/{auction_id}/checkout creates an isk_auction_orders record
 *   4. isk_auction_winners.confirmed is set to 1
 *   5. Customer then pays via AuctionPaymentController
 *
 * Validation:
 *   - User must be the recorded winner in isk_auction_winners
 *   - Auction must have is_checkout_enabled = 1
 *   - checkout_deadline must not have passed
 *   - Order must not already exist for this auction/winner
 *
 * Related Models:
 *   Auction.php, AuctionWinner.php, AuctionOrder.php
 *
 * Related Tables:
 *   isk_auctions, isk_auction_winners, isk_auction_orders
 *
 */
class AuctionCheckoutController
{
    private PDO $pdo;
    private Auction $auction;
    private AuctionWinner $winner;
    private AuctionOrder $order;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->auction = new Auction($pdo);
        $this->winner  = new AuctionWinner($pdo);
        $this->order   = new AuctionOrder($pdo);
    }

    // ==========================================================
    // MY WINS (pending checkout)
    // GET /auction/my-wins  [auth]
    // ==========================================================

    public function myWins(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);

            $wins = $this->winner->getAllWins($userId);

            $pendingCount = count(array_filter(
                $wins,
                fn (array $w): bool => !$w['confirmed'] && $w['payment_status'] === 'pending'
            ));

            return Response::success(
                'Your auction wins fetched successfully.',
                [
                    'pending_checkouts' => $pendingCount,
                    'wins'              => $wins,
                ]
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch your wins.');
        }
    }

    // ==========================================================
    // SHIPPING QUOTE (winner-only) — county + location -> fee
    // GET /auction/{id}/shipping-quote?county_id=&location_id=  [auth]
    // ==========================================================

    public function shippingQuote(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $auctionId = (int) ($request['params']['id'] ?? 0);
            $query     = $request['query'] ?? [];

            if ($auctionId <= 0) {
                return Response::badRequest('Invalid auction ID.');
            }

            $countyId   = (int) ($query['county_id'] ?? 0);
            $locationId = (int) ($query['location_id'] ?? 0);

            if ($countyId <= 0 || $locationId <= 0) {
                return Response::badRequest('county_id and location_id are required.');
            }

            $winnerRecord = $this->winner->findByAuctionAndUser($auctionId, $userId);
            if (!$winnerRecord) {
                return Response::forbidden('You are not the winner of this auction.');
            }

            [$weight, $volume] = $this->productDimensions($auctionId);

            $shipping = new Shipping($this->pdo);

            try {
                $fee = $shipping->calculateShipping(
                    (float) $winnerRecord['winning_bid'],
                    $weight,
                    $volume,
                    $countyId,
                    $locationId
                );
            } catch (Exception $e) {
                return Response::badRequest('Invalid delivery location.');
            }

            return Response::success('Shipping quote calculated.', [
                'shipping_fee' => $fee,
                'delivery'     => $shipping->getDeliveryInfo($countyId, $locationId),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to calculate shipping.');
        }
    }

    // ==========================================================
    // Loads the auction's linked product weight/volume, for
    // shipping-fee calculation. Returns [weight, volume].
    // ==========================================================

    private function productDimensions(int $auctionId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT p.weight, p.length, p.width, p.height
            FROM isk_products p
            JOIN isk_auctions a ON a.product_id = p.id
            WHERE a.id = ?
            LIMIT 1
        ");
        $stmt->execute([$auctionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $weight = (float) ($row['weight'] ?? 0);
        $volume = (float) ($row['length'] ?? 0)
            * (float) ($row['width'] ?? 0)
            * (float) ($row['height'] ?? 0);

        return [$weight, $volume];
    }

    // ==========================================================
    // CREATE AUCTION ORDER (winner checkout)
    // POST /auction/{id}/checkout  [auth]
    // {id} = auction_id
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

            // -------------------
            // Validate request body
            // -------------------

            $validation = Validator::validate($body, [
                'delivery_address' => 'required|min:5',
                'payment_method'   => 'required|in:mpesa,cash_on_delivery',
                'county_id'        => 'required|integer',
                'location_id'      => 'required|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            // -------------------
            // Verify auction exists and is ended
            // -------------------

            $auction = $this->auction->findById($auctionId);

            if (!$auction) {
                return Response::notFound('Auction not found.');
            }

            if ($auction['status'] !== 'ended') {
                return Response::badRequest('This auction has not ended yet. Checkout is not available.');
            }

            if (!(bool) $auction['is_checkout_enabled']) {
                return Response::badRequest('Checkout is not enabled for this auction.');
            }

            // -------------------
            // Check checkout deadline
            // -------------------

            if (!empty($auction['checkout_deadline'])) {
                if (strtotime($auction['checkout_deadline']) < time()) {
                    return Response::badRequest('The checkout deadline for this auction has passed.');
                }
            }

            // -------------------
            // Verify user is the winner
            // -------------------

            $winnerRecord = $this->winner->findByAuctionAndUser($auctionId, $userId);

            if (!$winnerRecord) {
                return Response::forbidden('You are not the winner of this auction.');
            }

            if ((bool) $winnerRecord['confirmed']) {
                return Response::badRequest('You have already completed checkout for this auction.');
            }

            // -------------------
            // Check no existing order
            // -------------------

            if ($this->order->existsForAuctionAndWinner($auctionId, $userId)) {
                return Response::badRequest('An order already exists for this auction.');
            }

            // -------------------
            // Compute shipping fee server-side — never trust a
            // client-supplied value for a money field, same principle
            // as Checkout::resolvePrice() for bulk product pricing.
            // -------------------

            $countyId   = (int) $body['county_id'];
            $locationId = (int) $body['location_id'];

            [$weight, $volume] = $this->productDimensions($auctionId);
            $shipping = new Shipping($this->pdo);

            try {
                $shippingFee = $shipping->calculateShipping(
                    (float) $winnerRecord['winning_bid'],
                    $weight,
                    $volume,
                    $countyId,
                    $locationId
                );
            } catch (Exception $e) {
                return Response::badRequest('Invalid delivery location.');
            }

            // -------------------
            // Create auction order
            // -------------------

            $orderId = $this->order->create([
                'auction_id'       => $auctionId,
                'winner_id'        => $userId,
                'amount'           => (float) $winnerRecord['winning_bid'],
                'shipping_fee'     => $shippingFee,
                'payment_method'   => $body['payment_method'],
                'delivery_address' => trim($body['delivery_address']),
                'notes'            => $body['notes'] ?? null,
            ]);

            // -------------------
            // Mark winner as confirmed
            // -------------------

            $this->winner->markConfirmed($auctionId, $orderId);

            // Return the same full, formatted order shape orderDetail() uses
            // (AuctionOrder::format()) — the app's AuctionOrderModel always
            // parses this shape (needs 'id', 'order_code', 'total_amount',
            // etc.). Previously this returned a partial ad hoc array with no
            // 'id' key at all, which crashed the app with a null-cast error
            // the instant checkout completed.
            return Response::success(
                'Checkout completed. Proceed to payment.',
                $this->order->findByIdAndUser($orderId, $userId),
                null, 201
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // ORDER DETAIL
    // GET /auction/orders/{id}  [auth]
    // {id} = auction_order_id
    // ==========================================================

    public function orderDetail(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $order = $this->order->findByIdAndUser($orderId, $userId);

            if (!$order) {
                return Response::notFound('Auction order not found.');
            }

            return Response::success('Auction order fetched successfully.', $order);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch auction order.');
        }
    }
}
