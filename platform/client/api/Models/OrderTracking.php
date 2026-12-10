<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * OrderTracking Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Public tracking (order_code + email)
 * - Authenticated tracking (user_id + order_id)
 * - Fetch order items
 * - Build structured tracking timeline
 *
 * Tables:
 * - isk_orders
 * - isk_users
 * - isk_order_items
 *
 */

class OrderTracking
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // PUBLIC TRACKING (order_code + email)
    // ==========================================================

    public function trackByCodeAndEmail(
        string $orderCode,
        string $email
    ): ?array {

        $stmt = $this->pdo->prepare("
            SELECT
                o.*,
                u.first_name,
                u.last_name
            FROM isk_orders o
            JOIN isk_users u ON o.user_id = u.id
            WHERE o.order_code = :order_code
              AND u.email = :email
            LIMIT 1
        ");

        $stmt->execute([
            'order_code' => $orderCode,
            'email'      => $email
        ]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        $items = $this->fetchOrderItems((int)$order['id']);

        return [
            'order_code'        => $order['order_code'],
            'customer_name'     => trim(
                ($order['first_name'] ?? '') . ' ' .
                ($order['last_name'] ?? '')
            ),
            'status'            => $order['status'],
            'payment_status'    => $order['payment_status'],
            'shipping_status'   => $order['shipping_status'],
            'total'             => (float)$order['total'],
            'currency'          => $order['currency'] ?? 'KES',
            'created_at'        => $order['created_at'],
            'expected_delivery' => $order['expected_delivery'],
            'timeline'          => $this->buildTimeline($order),
            'items'             => $items
        ];
    }

    // ==========================================================
    // AUTHENTICATED TRACKING (user_id + order_id)
    // ==========================================================

    public function getTimelineForUser(
        int $userId,
        int $orderId
    ): ?array {

        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_orders
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        return [
            'order_id'          => (int)$order['id'],
            'order_code'        => $order['order_code'],
            'status'            => $order['status'],
            'payment_status'    => $order['payment_status'],
            'shipping_status'   => $order['shipping_status'],
            'expected_delivery' => $order['expected_delivery'],
            'timeline'          => $this->buildTimeline($order)
        ];
    }

    // ==========================================================
    // FETCH ORDER ITEMS
    // ==========================================================

    private function fetchOrderItems(int $orderId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                product_name,
                quantity,
                price,
                total
            FROM isk_order_items
            WHERE order_id = ?
        ");

        $stmt->execute([$orderId]);

        return array_map(
            function ($item) {
                return [
                    'product_name' => $item['product_name'],
                    'quantity'     => (int)$item['quantity'],
                    'price'        => (float)$item['price'],
                    'total'        => (float)$item['total']
                ];
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []
        );
    }

    // ==========================================================
    // BUILD TRACKING TIMELINE
    // ==========================================================

    private function buildTimeline(array $order): array
    {
        $timeline = [];

        // -------------------
        // Order Placed
        // -------------------

        $timeline[] = [
            'step'        => 'Order Placed',
            'status'      => 'completed',
            'description' => 'Order was successfully placed.',
            'date'        => $order['created_at']
        ];

        // -------------------
        // Payment
        // -------------------

        $isPaid = strtolower($order['payment_status']) === 'paid';

        $timeline[] = [
            'step'        => 'Payment',
            'status'      => $isPaid ? 'completed' : 'pending',
            'description' => $isPaid
                ? 'Payment received successfully.'
                : 'Awaiting payment confirmation.',
            'date'        => $order['updated_at']
        ];

        // -------------------
        // Processing
        // -------------------

        if (in_array($order['status'], [
            'processing',
            'in_transit',
            'delivered',
            'completed'
        ])) {
            $timeline[] = [
                'step'        => 'Processing',
                'status'      => $order['status'] === 'processing'
                    ? 'in_progress'
                    : 'completed',
                'description' => 'Order is being prepared.',
                'date'        => $order['updated_at']
            ];
        }

        // -------------------
        // Shipping
        // -------------------

        if (in_array($order['shipping_status'], [
            'shipped',
            'in_transit',
            'delivered'
        ])) {
            $timeline[] = [
                'step'        => 'Shipping',
                'status'      => $order['shipping_status'] === 'delivered'
                    ? 'completed'
                    : 'in_progress',
                'description' => 'Order is on the way.',
                'date'        => $order['updated_at']
            ];
        }

        // -------------------
        // Delivered
        // -------------------

        if ($order['shipping_status'] === 'delivered') {
            $timeline[] = [
                'step'        => 'Delivered',
                'status'      => 'completed',
                'description' => 'Order has been delivered.',
                'date'        => $order['updated_at']
            ];
        }

        // -------------------
        // Customer Confirmation
        // -------------------

        if (($order['customer_confirmed'] ?? null) === 'yes') {
            $timeline[] = [
                'step'        => 'Customer Confirmation',
                'status'      => 'completed',
                'description' => 'Customer confirmed order completion.',
                'date'        => $order['customer_confirmed_at']
            ];
        }

        return $timeline;
    }
}