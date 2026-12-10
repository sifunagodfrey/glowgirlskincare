<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * LoyaltyPoints Model
 * --------------------------------------------------------------------------
 *
 * Tables:
 *   isk_loyalty_points
 *     id, user_id (UNIQUE), tier_id (FK to isk_loyalty_tiers.id),
 *     points_balance (redeemable now), lifetime_points (all-time, for tier),
 *     updated_at
 *
 *   isk_loyalty_tiers
 *     id, name, min_points, discount_percent, points_multiplier,
 *     badge_icon, is_active, created_at
 *
 *   isk_loyalty_transactions
 *     id, user_id, order_id, type (earn|redeem|expire|adjust),
 *     points (positive or negative), description, created_at
 *
 *   isk_order_loyalty
 *     id, order_id (UNIQUE), user_id, points_earned,
 *     points_redeemed, discount_amount, created_at, updated_at
 *
 * Points Economy (Isokoni defaults — adjust as needed):
 *   Earn:   1 point per KES 10 spent × tier_multiplier
 *           e.g. Bronze (1.0x): KES 100 order → 10 points
 *                Gold   (1.5x): KES 100 order → 15 points
 *
 *   Redeem: 100 points = KES 1 discount (POINT_TO_KES = 0.01)
 *           So 500 points = KES 5 discount
 *
 *   Tiers:
 *     Bronze   → 0    lifetime points (discount 0%,  multiplier 1.00x)
 *     Silver   → 500  lifetime points (discount 2%,  multiplier 1.25x)
 *     Gold     → 2000 lifetime points (discount 5%,  multiplier 1.50x)
 *     Platinum → 5000 lifetime points (discount 10%, multiplier 2.00x)
 *
 */
class LoyaltyPoints
{
    private PDO $pdo;

    // Points economy constants
    public const POINTS_PER_KES  = 0.1;  // earn 1 point per KES 10 spent (0.1 pts/KES)
    public const POINT_TO_KES    = 0.01; // 100 points = KES 1 (1 point = KES 0.01)
    public const MIN_REDEEM      = 100;  // minimum points to redeem at once
    public const MAX_REDEEM_PCT  = 20;   // max % of order total payable with points

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET ALL TIERS (public — no auth needed)
    // GET /loyalty/tiers
    // ==========================================================

    public function getTiers(): array
    {
        $stmt = $this->pdo->query("
            SELECT id, name, min_points, discount_percent,
                   points_multiplier, badge_icon
            FROM isk_loyalty_tiers
            WHERE is_active = 1
            ORDER BY min_points ASC
        ");
        return array_map(function (array $row): array {
            return [
                'id'                => (int) $row['id'],
                'name'              => $row['name'],
                'min_points'        => (int) $row['min_points'],
                'discount_percent'  => (float) $row['discount_percent'],
                'points_multiplier' => (float) $row['points_multiplier'],
                'badge_icon'        => $row['badge_icon'],
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    // ==========================================================
    // GET BALANCE + TIER FOR A USER
    // GET /loyalty/balance  [auth]
    // ==========================================================

    public function getBalance(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                lp.points_balance,
                lp.lifetime_points,
                lp.updated_at,
                t.id                AS tier_id,
                t.name              AS tier_name,
                t.discount_percent,
                t.points_multiplier,
                t.badge_icon,
                t.min_points        AS tier_min_points,
                next_t.name         AS next_tier_name,
                next_t.min_points   AS next_tier_min_points
            FROM isk_loyalty_points lp
            JOIN isk_loyalty_tiers t      ON t.id = lp.tier_id
            LEFT JOIN isk_loyalty_tiers next_t
                ON next_t.min_points > t.min_points
                AND next_t.is_active = 1
            WHERE lp.user_id = ?
            ORDER BY next_t.min_points ASC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // If no loyalty record yet, return defaults
        if (!$row) {
            $tiers = $this->getTiers();
            $bronze = $tiers[0] ?? [];
            return [
                'points_balance'    => 0,
                'lifetime_points'   => 0,
                'kes_value'         => 0.00,
                'tier'              => $bronze,
                'next_tier'         => $tiers[1] ?? null,
                'points_to_next_tier' => isset($tiers[1]) ? $tiers[1]['min_points'] : null,
                'updated_at'        => null,
            ];
        }

        $balance    = (int) $row['points_balance'];
        $lifetime   = (int) $row['lifetime_points'];
        $nextMin    = $row['next_tier_min_points'] ? (int) $row['next_tier_min_points'] : null;

        return [
            'points_balance'      => $balance,
            'lifetime_points'     => $lifetime,
            'kes_value'           => round($balance * self::POINT_TO_KES, 2),
            'tier' => [
                'id'               => (int) $row['tier_id'],
                'name'             => $row['tier_name'],
                'min_points'       => (int) $row['tier_min_points'],
                'discount_percent' => (float) $row['discount_percent'],
                'multiplier'       => (float) $row['points_multiplier'],
                'badge_icon'       => $row['badge_icon'],
            ],
            'next_tier' => $row['next_tier_name'] ? [
                'name'       => $row['next_tier_name'],
                'min_points' => $nextMin,
                'points_needed' => $nextMin - $lifetime,
            ] : null,
            'updated_at' => $row['updated_at'],
        ];
    }

    // ==========================================================
    // TRANSACTION HISTORY
    // GET /loyalty/transactions  [auth]
    // ==========================================================

    public function getTransactions(int $userId, array $filters = []): array
    {
        $where   = 'WHERE t.user_id = :user_id';
        $params  = [':user_id' => $userId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 15)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['type'])) {
            $where .= ' AND t.type = :type';
            $params[':type'] = $filters['type'];
        }

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_loyalty_transactions t {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                t.id, t.type, t.points, t.description, t.created_at,
                t.order_id,
                o.order_code
            FROM isk_loyalty_transactions t
            LEFT JOIN isk_orders o ON o.id = t.order_id
            {$where}
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => array_map(function (array $row): array {
                return [
                    'id'          => (int) $row['id'],
                    'type'        => $row['type'],
                    'points'      => (int) $row['points'],
                    'kes_value'   => round(abs($row['points']) * self::POINT_TO_KES, 2),
                    'description' => $row['description'],
                    'order_id'    => $row['order_id'] ? (int) $row['order_id'] : null,
                    'order_code'  => $row['order_code'],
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
    // CALCULATE REDEEMABLE POINTS FOR AN ORDER TOTAL
    // POST /loyalty/redeem  [auth]
    // ==========================================================

    /**
     * Preview how many points a customer can use and what KES discount
     * they would get, given an order total.
     *
     * Rules:
     *   - Minimum redeem: MIN_REDEEM points
     *   - Maximum discount: MAX_REDEEM_PCT% of order total
     *   - Customer must have enough balance
     *
     * Returns the redemption preview — actual deduction happens at order creation.
     */
    public function previewRedemption(int $userId, float $orderTotal, int $pointsToRedeem): array
    {
        $balance = $this->getBalance($userId);
        $currentBalance = $balance['points_balance'];

        if ($pointsToRedeem < self::MIN_REDEEM) {
            throw new \Exception(
                'Minimum redemption is ' . self::MIN_REDEEM . ' points.'
            );
        }

        if ($pointsToRedeem > $currentBalance) {
            throw new \Exception(
                "You only have {$currentBalance} points available."
            );
        }

        // Max discount = MAX_REDEEM_PCT% of order total
        $maxDiscountKes = $orderTotal * (self::MAX_REDEEM_PCT / 100);
        $requestedKes   = round($pointsToRedeem * self::POINT_TO_KES, 2);
        $discountKes    = min($requestedKes, $maxDiscountKes);

        // Recalculate actual points used (if capped)
        $actualPoints = (int) floor($discountKes / self::POINT_TO_KES);

        return [
            'points_requested'   => $pointsToRedeem,
            'points_applied'     => $actualPoints,
            'discount_amount'    => $discountKes,
            'order_total_after'  => round($orderTotal - $discountKes, 2),
            'balance_before'     => $currentBalance,
            'balance_after'      => $currentBalance - $actualPoints,
            'max_discount_pct'   => self::MAX_REDEEM_PCT,
            'kes_per_point'      => self::POINT_TO_KES,
        ];
    }

    // ==========================================================
    // EARN POINTS (called when order is paid)
    // ==========================================================

    /**
     * Awards points for a completed order.
     * Atomic: inserts transaction + upserts balance + checks tier upgrade.
     *
     * Points = floor(order_total * POINTS_PER_KES * tier_multiplier)
     */
    public function earnFromOrder(int $userId, int $orderId, float $orderTotal): array
    {
        // Idempotency guard — mirrors the website's LoyaltyService::
        // earnFromOrder(), which checks isk_order_loyalty first so a
        // retried webhook (or any other double-call) never double-awards.
        $existing = $this->pdo->prepare(
            "SELECT points_earned FROM isk_order_loyalty WHERE order_id = ?"
        );
        $existing->execute([$orderId]);
        $alreadyEarned = (int) ($existing->fetchColumn() ?: 0);

        if ($alreadyEarned > 0) {
            return ['points_earned' => 0];
        }

        $this->pdo->beginTransaction();

        try {

            // Get current tier multiplier
            $tierStmt = $this->pdo->prepare("
                SELECT t.points_multiplier
                FROM isk_loyalty_points lp
                JOIN isk_loyalty_tiers t ON t.id = lp.tier_id
                WHERE lp.user_id = ?
                LIMIT 1
            ");
            $tierStmt->execute([$userId]);
            $multiplier = (float) ($tierStmt->fetchColumn() ?: 1.0);

            $pointsEarned = (int) floor($orderTotal * self::POINTS_PER_KES * $multiplier);

            if ($pointsEarned <= 0) {
                $this->pdo->rollBack();
                return ['points_earned' => 0];
            }

            // Upsert loyalty_points record
            $this->pdo->prepare("
                INSERT INTO isk_loyalty_points
                    (user_id, tier_id, points_balance, lifetime_points)
                VALUES (?, 1, ?, ?)
                ON DUPLICATE KEY UPDATE
                    points_balance  = points_balance  + VALUES(points_balance),
                    lifetime_points = lifetime_points + VALUES(lifetime_points)
            ")->execute([$userId, $pointsEarned, $pointsEarned]);

            // Log transaction
            $this->pdo->prepare("
                INSERT INTO isk_loyalty_transactions
                    (user_id, order_id, type, points, description)
                VALUES (?, ?, 'earn', ?, ?)
            ")->execute([
                $userId, $orderId, $pointsEarned,
                "Points earned for order #{$orderId}",
            ]);

            // Record in order_loyalty
            $this->pdo->prepare("
                INSERT INTO isk_order_loyalty (order_id, user_id, points_earned)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE points_earned = VALUES(points_earned)
            ")->execute([$orderId, $userId, $pointsEarned]);

            // Tier before earning (for change detection below) — the
            // upsert above defaults new records to tier_id=1 (Bronze).
            $beforeTierStmt = $this->pdo->prepare(
                "SELECT tier_id FROM isk_loyalty_points WHERE user_id = ?"
            );
            $beforeTierStmt->execute([$userId]);
            $tierIdBefore = (int) ($beforeTierStmt->fetchColumn() ?: 1);

            // Check tier upgrade
            $this->upgradeTierIfNeeded($userId);

            $result = ['points_earned' => $pointsEarned];

            $afterTierStmt = $this->pdo->prepare(
                "SELECT tier_id FROM isk_loyalty_points WHERE user_id = ?"
            );
            $afterTierStmt->execute([$userId]);
            $tierIdAfter = (int) ($afterTierStmt->fetchColumn() ?: $tierIdBefore);

            if ($tierIdAfter !== $tierIdBefore) {
                $tiersStmt = $this->pdo->prepare(
                    "SELECT id, name, min_points FROM isk_loyalty_tiers WHERE id IN (?, ?)"
                );
                $tiersStmt->execute([$tierIdBefore, $tierIdAfter]);
                $tiers = [];
                foreach ($tiersStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $t) {
                    $tiers[(int) $t['id']] = $t;
                }
                if (isset($tiers[$tierIdBefore], $tiers[$tierIdAfter])) {
                    $result['tier_changed'] = true;
                    $result['old_tier']     = $tiers[$tierIdBefore];
                    $result['new_tier']     = $tiers[$tierIdAfter];
                }
            }

            $this->pdo->commit();

            return $result;

        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // REDEEM POINTS (called at order creation)
    // ==========================================================

    /**
     * Deducts points from balance and records in order_loyalty.
     * Call this after order is created (have orderId).
     * Must be inside caller's transaction.
     */
    public function redeemForOrder(int $userId, int $orderId, int $points, float $discountAmount): void
    {
        // Deduct from balance
        $this->pdo->prepare("
            UPDATE isk_loyalty_points
            SET points_balance = points_balance - ?
            WHERE user_id = ? AND points_balance >= ?
        ")->execute([$points, $userId, $points]);

        // Log transaction (negative points)
        $this->pdo->prepare("
            INSERT INTO isk_loyalty_transactions
                (user_id, order_id, type, points, description)
            VALUES (?, ?, 'redeem', ?, ?)
        ")->execute([
            $userId, $orderId, -$points,
            "Points redeemed for KES " . number_format($discountAmount, 2) . " discount on order #{$orderId}",
        ]);

        // Record in order_loyalty
        $this->pdo->prepare("
            INSERT INTO isk_order_loyalty
                (order_id, user_id, points_redeemed, discount_amount)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                points_redeemed = VALUES(points_redeemed),
                discount_amount = VALUES(discount_amount)
        ")->execute([$orderId, $userId, $points, $discountAmount]);
    }

    // ==========================================================
    // TIER UPGRADE CHECK (internal)
    // ==========================================================

    private function upgradeTierIfNeeded(int $userId): void
    {
        $stmt = $this->pdo->prepare("
            SELECT lp.lifetime_points, lp.tier_id,
                   MAX(t.id) AS eligible_tier_id
            FROM isk_loyalty_points lp
            JOIN isk_loyalty_tiers t
                ON t.min_points <= lp.lifetime_points
                AND t.is_active = 1
            WHERE lp.user_id = ?
            GROUP BY lp.lifetime_points, lp.tier_id
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && (int)$row['eligible_tier_id'] > (int)$row['tier_id']) {
            $this->pdo->prepare("
                UPDATE isk_loyalty_points
                SET tier_id = ?
                WHERE user_id = ?
            ")->execute([$row['eligible_tier_id'], $userId]);
        }
    }
}
