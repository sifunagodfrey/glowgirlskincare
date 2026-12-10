<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Customer;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\LoyaltyPoints;

/**
 * --------------------------------------------------------------------------
 * LoyaltyController
 * --------------------------------------------------------------------------
 *
 * Customer-facing loyalty points management.
 *
 * Public routes (no auth):
 *   GET /api/v2/loyalty/tiers         → tiers()        all tier definitions
 *
 * Protected routes (auth required):
 *   GET  /api/v2/loyalty/balance      → balance()      points + tier summary
 *   GET  /api/v2/loyalty/transactions → transactions() history of earn/redeem
 *   POST /api/v2/loyalty/redeem       → redeem()       preview redemption
 *
 * Points Economy:
 *   Earn:  1 point per KES 10 spent × tier multiplier (set in LoyaltyPoints model)
 *   Redeem: 100 points = KES 1 discount (max 20% of order total)
 *   Min redeem: 100 points
 *
 * Points are earned automatically when an order is paid (triggered by
 * the M-Pesa webhook or COD confirmation — see OrderService or webhook).
 * Redemption happens at checkout — not here.
 * This controller handles READ + preview only.
 *
 * Related Model:  LoyaltyPoints.php
 * Related Tables: isk_loyalty_points, isk_loyalty_tiers,
 *                 isk_loyalty_transactions, isk_order_loyalty
 *
 */
class LoyaltyController
{
    private PDO $pdo;
    private LoyaltyPoints $loyalty;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->loyalty = new LoyaltyPoints($pdo);
    }

    // ==========================================================
    // ALL TIERS (public)
    // GET /loyalty/tiers
    // ==========================================================

    public function tiers(array $request): string
    {
        try {

            $tiers = $this->loyalty->getTiers();

            return Response::success('Loyalty tiers fetched.', [
                'tiers'          => $tiers,
                'points_per_kes' => LoyaltyPoints::POINTS_PER_KES,
                'kes_per_point'  => LoyaltyPoints::POINT_TO_KES,
                'min_redeem'     => LoyaltyPoints::MIN_REDEEM,
                'max_redeem_pct' => LoyaltyPoints::MAX_REDEEM_PCT,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch tiers.');
        }
    }

    // ==========================================================
    // BALANCE + TIER
    // GET /loyalty/balance  [auth]
    // ==========================================================

    public function balance(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $balance = $this->loyalty->getBalance($userId);

            return Response::success('Loyalty balance fetched.', $balance);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch loyalty balance.');
        }
    }

    // ==========================================================
    // TRANSACTION HISTORY
    // GET /loyalty/transactions  [auth]
    // ==========================================================

    public function transactions(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'type'     => 'nullable|in:earn,redeem,expire,adjust',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->loyalty->getTransactions($userId, [
                'type'     => $query['type']     ?? null,
                'page'     => $query['page']     ?? 1,
                'per_page' => $query['per_page'] ?? 15,
            ]);

            return Response::paginated($result, 'Loyalty transactions fetched.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch transactions.');
        }
    }

    // ==========================================================
    // PREVIEW REDEMPTION
    // POST /loyalty/redeem  [auth]
    // ==========================================================

    /**
     * Calculates how much discount the customer gets if they redeem
     * a given number of points against a given order total.
     *
     * This is a PREVIEW only — no points are deducted here.
     * Actual deduction happens at order creation (in CheckoutController).
     *
     * Request body:
     *   points_to_redeem  (int)    → how many points to use
     *   order_total       (float)  → the order amount to apply against
     */
    public function redeem(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'points_to_redeem' => 'required|integer',
                'order_total'      => 'required|numeric',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $pointsToRedeem = (int)   $body['points_to_redeem'];
            $orderTotal     = (float) $body['order_total'];

            if ($orderTotal <= 0) {
                return Response::badRequest('Order total must be greater than zero.');
            }

            $preview = $this->loyalty->previewRedemption($userId, $orderTotal, $pointsToRedeem);

            return Response::success(
                'Redemption preview calculated. Points are not deducted until checkout.',
                $preview
            );

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }

    /**
     * Earn loyalty points for a paid order.
     * POST /loyalty/earn  [auth]
     *
     * Request body:
     *   order_id (int) → the order ID to earn points for
     *
     * Idempotent: will not award twice for the same order.
     */
    public function earn(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'order_id' => 'required|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $orderId = (int) $body['order_id'];

            // 1) Verify order exists, belongs to the user, and is paid
            $stmt = $this->pdo->prepare("
                SELECT id, user_id, payment_status, total
                FROM isk_orders
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$orderId, $userId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return Response::badRequest('Order not found or does not belong to you.');
            }

            if ($order['payment_status'] !== 'paid') {
                return Response::badRequest('Order is not paid.');
            }

             // ─── Use the new LoyaltyService ──────────────────────────────────
            $service = new \Isokoni\Api\Core\Services\LoyaltyService($this->pdo);
            $pointsEarned = $service->earnFromOrder(
                $userId,
                $orderId,
                (float) $order['total']
            );

            // ─── Fetch tier change status (optional) ─────────────────────────
            // You could query isk_loyalty_points to get current tier and compare
            // with a previous value, but for simplicity we'll return false.
            $tierChanged = false;
            $newTier     = null;

            return Response::success('Loyalty points earned.', [
                'points_earned' => $pointsEarned,
                'tier_changed'  => $tierChanged,
                'new_tier'      => $newTier,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to earn loyalty points: ' . $e->getMessage());
        }
    }
}
