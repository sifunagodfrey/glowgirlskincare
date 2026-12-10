<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * GiftWrapping Model
 * --------------------------------------------------------------------------
 *
 * Represents gift wrapping options from `isk_product_gift_wrapping`
 *
 * Responsibilities:
 * - Retrieve gift wrapping configuration per product
 * - Ensure enabled state
 * - Proper casting
 *
 * Does NOT:
 * - Calculate totals
 * - Apply wrapping to cart
 *
 */

class GiftWrapping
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
    // GET BY PRODUCT
    // ==========================================================

    public function getByProduct(int $productId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT wrap_price, is_enabled
            FROM isk_product_gift_wrapping
            WHERE product_id = ?
            LIMIT 1
        ");

        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !(bool)$row['is_enabled']) {
            return null;
        }

        return $this->format($row);
    }

    // ==========================================================
    // FORMAT
    // ==========================================================

    private function format(array $row): array
    {
        return [
            'enabled' => (bool)$row['is_enabled'],
            'price_per_unit' => (float)$row['wrap_price']
        ];
    }
}