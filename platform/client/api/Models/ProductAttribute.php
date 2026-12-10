<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ProductVariant Model
 * --------------------------------------------------------------------------
 *
 * Handles product variant retrieval and formatting.
 *
 * Responsibilities:
 * - Fetch variants for a product
 * - Fetch a single variant
 * - Join attribute names + values
 * - Safely decode JSON attributes
 * - Normalize data types
 *
 */

class ProductVariant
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
    // GET ALL VARIANTS FOR PRODUCT
    // ==========================================================

    public function getByProduct(int $productId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                pv.id,
                pv.price,
                pv.sale_price,
                pv.stock_quantity,
                pv.image,
                JSON_ARRAYAGG(
                    JSON_OBJECT(
                        'attribute_name', a.name,
                        'value', v.value
                    )
                ) AS attributes
            FROM isk_product_variants pv
            LEFT JOIN isk_product_variant_attributes pva
                ON pva.variant_id = pv.id
            LEFT JOIN isk_product_attributes a
                ON a.id = pva.attribute_id
            LEFT JOIN isk_product_attribute_values v
                ON v.id = pva.attribute_value_id
            WHERE pv.product_id = ?
            GROUP BY pv.id
            ORDER BY pv.id ASC
        ");

        $stmt->execute([$productId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map([$this, 'format'], $rows);
    }

    // ==========================================================
    // FIND SINGLE VARIANT
    // ==========================================================

    public function find(int $variantId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                pv.id,
                pv.price,
                pv.sale_price,
                pv.stock_quantity,
                pv.image,
                JSON_ARRAYAGG(
                    JSON_OBJECT(
                        'attribute_name', a.name,
                        'value', v.value
                    )
                ) AS attributes
            FROM isk_product_variants pv
            LEFT JOIN isk_product_variant_attributes pva
                ON pva.variant_id = pv.id
            LEFT JOIN isk_product_attributes a
                ON a.id = pva.attribute_id
            LEFT JOIN isk_product_attribute_values v
                ON v.id = pva.attribute_value_id
            WHERE pv.id = ?
            GROUP BY pv.id
            LIMIT 1
        ");

        $stmt->execute([$variantId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->format($row);
    }

    // ==========================================================
    // FORMAT VARIANT DATA
    // ==========================================================

    private function format(array $row): array
    {
        // -------------------
        // Decode attributes safely
        // -------------------

        $attributes = [];

        if (!empty($row['attributes'])) {

            $decoded = json_decode($row['attributes'], true);

            if (is_array($decoded)) {

                // Remove null entries caused by LEFT JOIN
                $attributes = array_values(
                    array_filter($decoded, fn($attr) => !empty($attr['attribute_name']))
                );
            }
        }

        return [

            'id' => isset($row['id']) ? (int)$row['id'] : 0,

            'attributes' => $attributes,

            'price' => isset($row['price'])
                ? (float)$row['price']
                : 0.0,

            'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== null
                ? (float)$row['sale_price']
                : null,

            'stock_quantity' => isset($row['stock_quantity'])
                ? (int)$row['stock_quantity']
                : 0,

            'image' => !empty($row['image'])
                ? '/uploads/' . ltrim($row['image'], '/')
                : null
        ];
    }
}