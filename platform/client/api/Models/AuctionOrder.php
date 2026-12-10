<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * AuctionOrder Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_auction_orders
 *   id, auction_id, winner_id, order_code, amount, shipping_fee,
 *   total_amount (GENERATED = amount + shipping_fee),
 *   payment_method, payment_status, shipping_status,
 *   delivery_address, notes, created_at, updated_at
 *
 * IMPORTANT:
 *   total_amount is a GENERATED column — never include it in INSERT/UPDATE.
 *   MySQL computes it automatically as (amount + shipping_fee).
 *
 * payment_method: mpesa | cash_on_delivery
 * payment_status: pending | paid | failed | refunded
 * shipping_status: pending | dispatched | delivered | cancelled
 *
 * NOTE: M-Pesa callback for auction orders requires the webhook
 *       (controllers/Webhooks/PaymentWebhookController.php) to be
 *       extended to handle auction order payment confirmation.
 *       A future column `mpesa_checkout_request_id` should be added:
 *       ALTER TABLE isk_auction_orders ADD COLUMN mpesa_checkout_request_id VARCHAR(100) NULL;
 *
 */
class AuctionOrder
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // FIND ORDER BY ID (user scoped)
    // GET /auction/orders/{id}  [auth]
    // ==========================================================

    public function findByIdAndUser(int $orderId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                ao.*,
                a.title AS auction_title,
                p.name  AS product_name,
                p.thumbnail AS product_thumbnail
            FROM isk_auction_orders ao
            JOIN isk_auctions a ON a.id = ao.auction_id
            JOIN isk_products p ON p.id = a.product_id
            WHERE ao.id = ? AND ao.winner_id = ?
            LIMIT 1
        ");
        $stmt->execute([$orderId, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->format($row) : null;
    }

    // ==========================================================
    // CHECK IF ORDER ALREADY EXISTS FOR THIS WINNER
    // ==========================================================

    public function existsForAuctionAndWinner(int $auctionId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM isk_auction_orders
            WHERE auction_id = ? AND winner_id = ?
        ");
        $stmt->execute([$auctionId, $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ==========================================================
    // FIND BY MPESA CHECKOUT REQUEST ID (for webhook)
    // ==========================================================

    /**
     * NOTE: This requires adding mpesa_checkout_request_id column.
     * Run: ALTER TABLE isk_auction_orders
     *        ADD COLUMN mpesa_checkout_request_id VARCHAR(100) NULL;
     */
    public function findByMpesaCheckoutRequestId(string $checkoutRequestId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_auction_orders
            WHERE mpesa_checkout_request_id = ?
            LIMIT 1
        ");
        $stmt->execute([$checkoutRequestId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // CREATE AUCTION ORDER
    // POST /auction/{id}/checkout  [auth — winner only]
    // ==========================================================

    /**
     * Creates an order record after the winner confirms checkout.
     * Note: total_amount column is GENERATED — do NOT include in INSERT.
     */
    public function create(array $data): int
    {
        $orderCode = 'AISK' . time() . random_int(100, 999);

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_auction_orders
                (auction_id, winner_id, order_code, amount, shipping_fee,
                 payment_method, delivery_address, notes)
            VALUES
                (:auction_id, :winner_id, :order_code, :amount, :shipping_fee,
                 :payment_method, :delivery_address, :notes)
        ");

        $stmt->execute([
            ':auction_id'      => (int) $data['auction_id'],
            ':winner_id'       => (int) $data['winner_id'],
            ':order_code'      => $orderCode,
            ':amount'          => (float) $data['amount'],
            ':shipping_fee'    => (float) ($data['shipping_fee'] ?? 0),
            ':payment_method'  => $data['payment_method'] ?? 'mpesa',
            ':delivery_address'=> $data['delivery_address'] ?? null,
            ':notes'           => $data['notes'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // UPDATE PAYMENT STATUS (M-Pesa webhook / COD confirm)
    // ==========================================================

    public function updatePaymentStatus(int $orderId, string $status): void
    {
        $this->pdo->prepare("
            UPDATE isk_auction_orders
            SET payment_status = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$status, $orderId]);
    }

    // ==========================================================
    // STORE MPESA CHECKOUT REQUEST ID
    // ==========================================================

    /**
     * Requires ALTER TABLE isk_auction_orders
     *   ADD COLUMN mpesa_checkout_request_id VARCHAR(100) NULL;
     */
    public function storeMpesaReference(int $orderId, string $checkoutRequestId): void
    {
        $this->pdo->prepare("
            UPDATE isk_auction_orders
            SET mpesa_checkout_request_id = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([$checkoutRequestId, $orderId]);
    }

    // ==========================================================
    // FORMAT
    // ==========================================================

    private function format(array $row): array
    {
        return [
            'id'                          => (int) $row['id'],
            'auction_id'                  => (int) $row['auction_id'],
            'order_code'                  => $row['order_code'],
            'amount'                      => (float) $row['amount'],
            'shipping_fee'                => (float) ($row['shipping_fee'] ?? 0),
            'total_amount'                => (float) $row['total_amount'],
            'payment_method'              => $row['payment_method'],
            'payment_status'              => $row['payment_status'],
            'shipping_status'             => $row['shipping_status'],
            'delivery_address'            => $row['delivery_address'],
            'notes'                       => $row['notes'],
            'created_at'                  => $row['created_at'],
            'updated_at'                  => $row['updated_at'],
            'auction_title'               => $row['auction_title']    ?? null,
            'product_name'                => $row['product_name']     ?? null,
            'mpesa_checkout_request_id'   => $row['mpesa_checkout_request_id'] ?? null,
            'product_thumbnail'          => self::productImageUrl($row['product_thumbnail'] ?? null),
        ];
    }

    // ==========================================================
    // IMAGE URL HELPER
    // ==========================================================

    /**
     * Mirrors Auction::productImageUrl() / AuctionWinner::productImageUrl()
     * exactly. The previous version always prepended a bare '/uploads/',
     * double-prefixing thumbnails already stored as 'uploads/products/
     * images/xxx.jpg'.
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
}
