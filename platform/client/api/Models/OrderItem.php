<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * OrderItem Model
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Insert order items
 * - Retrieve items by order
 * - Deduct stock safely
 *
 * Tables:
 * - isk_order_items
 * - isk_product_variants
 * - isk_products
 *
 */

class OrderItem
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
    // INSERT ITEMS
    // ==========================================================

    // ==========================================================
// INSERT ITEMS
// ==========================================================

public function insertMany(int $orderId, array $items): void
{
    $stmt = $this->pdo->prepare("
        INSERT INTO isk_order_items (
            order_id,
            product_id,
            variant_id,
            variant_label,
            vendor_id,
            product_name,
            quantity,
            price,
            vendor_income,
            isokoni_income
        ) VALUES (
            :order_id,
            :product_id,
            :variant_id,
            :variant_label,
            :vendor_id,
            :product_name,
            :quantity,
            :price,
            0,
            0
        )
    ");

    foreach ($items as $item) {

        // -------------------
        // Normalize inputs
        // -------------------

        $productId = (int)($item['product_id'] ?? 0);
        $variantId = $item['variant_id'] ?? null;
        $quantity  = max(1, (int)($item['quantity'] ?? 1));

        if ($productId <= 0) {
            throw new Exception('Invalid product.');
        }

        // -------------------
        // Load product
        // -------------------

        $productStmt = $this->pdo->prepare("
            SELECT p.name, v.user_id AS vendor_id, p.price
            FROM isk_products p
            LEFT JOIN isk_vendors v ON v.id = p.vendor_id
            WHERE p.id = ?
            LIMIT 1
        ");

        $productStmt->execute([$productId]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception('Product not found.');
        }

        $variantLabel = null;
        $price = (float)$product['price'];

        // -------------------
        // Variant support
        // -------------------

        if (!empty($variantId)) {

            $variantStmt = $this->pdo->prepare("
                SELECT
                    pv.price,
                    GROUP_CONCAT(
                        CONCAT(a.name, ': ', v.value)
                        ORDER BY a.name
                        SEPARATOR ' | '
                    ) AS label
                FROM isk_product_variants pv
                JOIN isk_product_variant_attributes pva
                    ON pva.variant_id = pv.id
                JOIN isk_product_attributes a
                    ON a.id = pva.attribute_id
                JOIN isk_product_attribute_values v
                    ON v.id = pva.attribute_value_id
                WHERE pv.id = ?
                GROUP BY pv.id
                LIMIT 1
            ");

            $variantStmt->execute([$variantId]);
            $variant = $variantStmt->fetch(PDO::FETCH_ASSOC);

            if ($variant) {
                $variantLabel = $variant['label'];
                $price = (float)$variant['price'];
            }
        }

        // -------------------
        // Insert order item
        // -------------------

        $stmt->execute([
            'order_id'      => $orderId,
            'product_id'    => $productId,
            'variant_id'    => $variantId,
            'variant_label' => $variantLabel,
            'vendor_id'     => $product['vendor_id'],
            'product_name'  => $product['name'],
            'quantity'      => $quantity,
            'price'         => $price,
        ]);
    }
}

    // ==========================================================
    // GET ITEMS BY ORDER
    // ==========================================================

    public function getByOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_order_items
            WHERE order_id = ?
        ");

        $stmt->execute([$orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ==========================================================
    // DEDUCT STOCK PER ITEM
    // ==========================================================

    public function deductStock(array $items): void
    {
        foreach ($items as $item) {
             // -------------------
            // Validate item structure
            // -------------------

            if (!isset($item['product_id'])) {
                throw new Exception('Invalid order item: missing product_id.');
            }

            $variantId = $item['variant_id'] ?? null;
            $quantity  = max(1, (int)($item['quantity'] ?? 1));

            if (!empty($item['variant_id'])) {

                $stmt = $this->pdo->prepare("
                    UPDATE isk_product_variants
                    SET stock_quantity = stock_quantity - :qty
                    WHERE id = :id
                      AND stock_quantity >= :qty_check
                ");

                $stmt->execute([
                    'qty'       => $item['quantity'],
                    'id'        => $item['variant_id'],
                    'qty_check' => $item['quantity'],
                ]);

            } else {

                $stmt = $this->pdo->prepare("
                    UPDATE isk_products
                    SET stock_quantity = stock_quantity - :qty
                    WHERE id = :id
                      AND stock_quantity >= :qty_check
                ");

                $stmt->execute([
                    'qty'       => $item['quantity'],
                    'id'        => $item['product_id'],
                    'qty_check' => $item['quantity'],
                ]);
            }

            if ($stmt->rowCount() === 0) {
                throw new Exception('Stock deduction failed.');
            }
        }
    }

    // ==========================================================
    // RESTORE STOCK PER ITEM (mirror of deductStock, for cancellations)
    // ==========================================================

    public function restoreStock(array $items): void
    {
        foreach ($items as $item) {

            if (!isset($item['product_id'])) {
                throw new Exception('Invalid order item: missing product_id.');
            }

            $quantity = max(1, (int)($item['quantity'] ?? 1));

            if (!empty($item['variant_id'])) {

                $stmt = $this->pdo->prepare("
                    UPDATE isk_product_variants
                    SET stock_quantity = stock_quantity + :qty
                    WHERE id = :id
                ");

                $stmt->execute([
                    'qty' => $quantity,
                    'id'  => $item['variant_id']
                ]);

            } else {

                $stmt = $this->pdo->prepare("
                    UPDATE isk_products
                    SET stock_quantity = stock_quantity + :qty
                    WHERE id = :id
                ");

                $stmt->execute([
                    'qty' => $quantity,
                    'id'  => $item['product_id']
                ]);
            }
        }
    }
}