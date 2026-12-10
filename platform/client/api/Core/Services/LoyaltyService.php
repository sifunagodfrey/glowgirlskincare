<?php

namespace Isokoni\Api\Core\Services;

use PDO;
use Exception;

/**
 * LoyaltyService – handles earning points from orders using dynamic settings.
 *
 * Idempotent: will not award twice for the same order.
 * Uses database transactions to ensure consistency.
 * Reads loyalty configuration from isk_loyalty_settings.
 */
class LoyaltyService
{
    private PDO $pdo;
    private array $settings;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->settings = $this->loadSettings();
    }

    /**
     * Load loyalty settings from database.
     */
    private function loadSettings(): array
    {
        $stmt = $this->pdo->query("
            SELECT loyalty_enabled, kes_per_point, redemption_rate, min_redeem_points
            FROM isk_loyalty_settings
            LIMIT 1
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            // Fallback defaults if no row exists
            return [
                'loyalty_enabled'   => 0,
                'kes_per_point'     => 10.0,
                'redemption_rate'   => 0.01,
                'min_redeem_points' => 100,
            ];
        }
        return [
            'loyalty_enabled'   => (int) $row['loyalty_enabled'],
            'kes_per_point'     => (float) $row['kes_per_point'],
            'redemption_rate'   => (float) $row['redemption_rate'],
            'min_redeem_points' => (int) $row['min_redeem_points'],
        ];
    }

    /**
     * Earn points for a paid order.
     *
     * @param int   $userId
     * @param int   $orderId
     * @param float $orderTotal
     * @return int  points earned (0 if none)
     * @throws Exception
     */
    public function earnFromOrder(int $userId, int $orderId, float $orderTotal): int
    {
        // ─── Check if loyalty is enabled ──────────────────────────────────
        if (!$this->settings['loyalty_enabled']) {
            return 0;
        }

        $kesPerPoint = $this->settings['kes_per_point'];
        if ($kesPerPoint <= 0) {
            return 0;
        }

        // ─── Idempotency: already earned points for this order? ──────
        $stmt = $this->pdo->prepare("
            SELECT points_earned FROM isk_order_loyalty
            WHERE order_id = ? AND user_id = ? AND points_earned > 0
        ");
        $stmt->execute([$orderId, $userId]);
        if ($stmt->fetchColumn()) {
            return 0;
        }

        $pointsEarned = 0;
        $newBalance   = 0;
        $oldTierId    = null;
        $newTierId    = null;

        try {
            $this->pdo->beginTransaction();

            // ─── Re-check idempotency inside transaction with lock ──────
            $stmt = $this->pdo->prepare("
                SELECT points_earned FROM isk_order_loyalty
                WHERE order_id = ? AND user_id = ? AND points_earned > 0
                FOR UPDATE
            ");
            $stmt->execute([$orderId, $userId]);
            if ($stmt->fetchColumn()) {
                $this->pdo->rollBack();
                return 0;
            }

            // ─── Get or create loyalty point record ──────────────────────
            $stmt = $this->pdo->prepare("
                SELECT id, tier_id, points_balance, lifetime_points
                FROM isk_loyalty_points
                WHERE user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$userId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                $this->pdo->prepare("
                    INSERT INTO isk_loyalty_points (user_id, tier_id, points_balance, lifetime_points)
                    VALUES (?, 1, 0, 0)
                ")->execute([$userId]);
                // Re‑fetch the record
                $stmt = $this->pdo->prepare("
                    SELECT id, tier_id, points_balance, lifetime_points
                    FROM isk_loyalty_points
                    WHERE user_id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$userId]);
                $record = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            // ─── Calculate points ──────────────────────────────────────────
            $tierId       = (int) $record['tier_id'];
            $currentBalance = (int) $record['points_balance'];
            $lifetime     = (int) $record['lifetime_points'];

            // Get tier multiplier
            $stmt = $this->pdo->prepare("
                SELECT points_multiplier FROM isk_loyalty_tiers WHERE id = ?
            ");
            $stmt->execute([$tierId]);
            $multiplier = (float) ($stmt->fetchColumn() ?: 1.0);

            $rawPoints = ($orderTotal / $kesPerPoint) * $multiplier;
            $pointsEarned = (int) floor($rawPoints);

            if ($pointsEarned <= 0) {
                $this->pdo->rollBack();
                return 0;
            }

            $newBalance = $currentBalance + $pointsEarned;
            $newLifetime = $lifetime + $pointsEarned;
            $oldTierId = $tierId;

            // ─── Determine new tier ────────────────────────────────────────
            $stmt = $this->pdo->prepare("
                SELECT id FROM isk_loyalty_tiers
                WHERE is_active = 1 AND min_points <= ?
                ORDER BY min_points DESC
                LIMIT 1
            ");
            $stmt->execute([$newLifetime]);
            $newTierId = (int) ($stmt->fetchColumn() ?: $oldTierId);

            // ─── Update points record ──────────────────────────────────────
            $this->pdo->prepare("
                UPDATE isk_loyalty_points
                SET points_balance = ?,
                    lifetime_points = ?,
                    tier_id = ?
                WHERE user_id = ?
            ")->execute([$newBalance, $newLifetime, $newTierId, $userId]);

            // ─── Log transaction ──────────────────────────────────────────
            $this->pdo->prepare("
                INSERT INTO isk_loyalty_transactions
                    (user_id, order_id, type, points, description)
                VALUES (?, ?, 'earn', ?, ?)
            ")->execute([
                $userId,
                $orderId,
                $pointsEarned,
                "Points earned from order #{$orderId}"
            ]);

            // ─── Insert or update order_loyalty ──────────────────────────
            $stmt = $this->pdo->prepare("
                SELECT id, points_redeemed, discount_amount
                FROM isk_order_loyalty
                WHERE order_id = ? AND user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$orderId, $userId]);
            $orderLoyalty = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($orderLoyalty) {
                // Update existing row (keep redemption values)
                $this->pdo->prepare("
                    UPDATE isk_order_loyalty
                    SET points_earned = ?
                    WHERE id = ?
                ")->execute([$pointsEarned, $orderLoyalty['id']]);
            } else {
                // Create fresh row
                $this->pdo->prepare("
                    INSERT INTO isk_order_loyalty
                        (order_id, user_id, points_earned, points_redeemed, discount_amount)
                    VALUES (?, ?, ?, 0, 0)
                ")->execute([$orderId, $userId, $pointsEarned]);
            }

            $this->pdo->commit();

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        // ─── (Optional) Fire notifications or emails here ──────────────
        // You can implement a logger or queue later.

        return $pointsEarned;
    }

    /**
     * Get the points earned for an order (to return to the API caller).
     */
    public function getPointsEarnedForOrder(int $orderId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT points_earned FROM isk_order_loyalty WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        return (int) $stmt->fetchColumn();
    }
}