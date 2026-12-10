<?php

declare(strict_types=1);

namespace Core\Services;

use PDO;
use Throwable;
use Isokoni\Api\Models\Order;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\UserMessage;
use Isokoni\Api\Models\LoyaltyPoints;

/**
 * --------------------------------------------------------------------------
 * OrderService
 * --------------------------------------------------------------------------
 *
 * Single choke point for payment-driven order status transitions, called by
 * every gateway webhook handler (M-Pesa, CoopBank, Pesapal, PayPal) and the
 * wallet-payment flow. Delegates the actual DB mutation to the Order model,
 * then fires the customer email + in-app inbox notification for the new
 * status — so every payment outcome notifies the customer from one place
 * instead of duplicating that logic in each webhook handler.
 *
 * This class was referenced by PaymentWebhookController but never existed —
 * every payment webhook was fatal-erroring on `new OrderService($pdo)`
 * before this file was added.
 */
class OrderService
{
    private PDO         $pdo;
    private Order       $order;
    private User        $user;
    private UserMessage $messages;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->order    = new Order($pdo);
        $this->user     = new User($pdo);
        $this->messages = new UserMessage($pdo);
    }

    public function markAsPaid(int $orderId): void
    {
        $this->order->markAsPaid($orderId);
        $this->notify($orderId, 'paid');
        $this->earnLoyaltyPoints($orderId);
    }

    public function markAsCancelled(int $orderId): void
    {
        $this->order->markAsCancelled($orderId);
        $this->notify($orderId, 'cancelled');
    }

    public function markAsFailed(int $orderId): void
    {
        $this->order->markAsFailed($orderId);
        $this->notify($orderId, 'failed');
    }

    // ==========================================================
    // EARN LOYALTY POINTS — silent on failure, never breaks the
    // calling webhook. Idempotent (LoyaltyPoints::earnFromOrder()
    // guards against double-earning on a retried webhook).
    // ==========================================================

    private function earnLoyaltyPoints(int $orderId): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT user_id, total FROM isk_orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return;
            }

            $userId = (int) $order['user_id'];
            $result = (new LoyaltyPoints($this->pdo))->earnFromOrder($userId, $orderId, (float) $order['total']);

            if (($result['points_earned'] ?? 0) <= 0) {
                return;
            }

            $user = $this->user->findById($userId) ?? [];
            $pointsEarned = (int) $result['points_earned'];
            $kesValue     = round($result['points_earned'] * LoyaltyPoints::POINT_TO_KES, 2);

            try {
                (new NotificationEmailService())->loyaltyPointsEarned(
                    $user,
                    $pointsEarned,
                    $kesValue,
                    (string) $orderId
                );
            } catch (Throwable $e) {}

            try {
                $this->messages->create(
                    $userId,
                    'Loyalty Points Earned',
                    "You earned {$pointsEarned} loyalty points from order #{$orderId}.",
                    'order',
                    $orderId
                );
            } catch (Throwable $e) {}

            if (!empty($result['tier_changed'])) {
                try {
                    (new NotificationEmailService())->loyaltyTierChanged(
                        $user,
                        $result['old_tier'],
                        $result['new_tier']
                    );
                } catch (Throwable $e) {}

                try {
                    $oldTierName = $result['old_tier']['name'] ?? 'your previous tier';
                    $newTierName = $result['new_tier']['name'] ?? 'a new tier';
                    $this->messages->create(
                        $userId,
                        'Loyalty Tier Changed',
                        "Your loyalty tier changed from {$oldTierName} to {$newTierName}."
                    );
                } catch (Throwable $e) {}
            }
        } catch (Throwable $e) {}
    }

    // ==========================================================
    // NOTIFY (email + inbox) — silent on failure, never breaks the
    // calling webhook.
    // ==========================================================

    private function notify(int $orderId, string $newStatus): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM isk_orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return;
            }

            $user = $this->user->findById((int) $order['user_id']) ?? [];

            try {
                (new NotificationEmailService())->orderStatusChanged($order, $user, $newStatus);
            } catch (Throwable $e) {}

            try {
                $label = ucwords(str_replace('_', ' ', $newStatus));
                $this->messages->create(
                    (int) $order['user_id'],
                    'Order Update: ' . $order['order_code'],
                    "Your order {$order['order_code']} is now: {$label}.",
                    'order',
                    $orderId
                );
            } catch (Throwable $e) {}

        } catch (Throwable $e) {}
    }
}
