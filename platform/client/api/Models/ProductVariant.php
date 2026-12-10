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
 * - Normalize data types
 *
 * Deliberately does NOT use JSON_ARRAYAGG/JSON_OBJECT (the original
 * implementation did, and it silently 500s on MariaDB < 10.5, which does
 * not support JSON_ARRAYAGG at all — confirmed against the live dev DB,
 * MariaDB 10.4.32). Attribute/value pairs are instead fetched in a
 * second query and grouped in PHP, which works identically on any
 * MySQL/MariaDB version.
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
            SELECT id, sku, variant_code, price, sale_price, stock_quantity, image
            FROM isk_product_variants
            WHERE product_id = ?
            ORDER BY id ASC
        ");
        $stmt->execute([$productId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (empty($rows)) {
            return [];
        }

        $attributesByVariant = $this->getAttributesForVariants(array_column($rows, 'id'));

        return array_map(
            fn(array $row) => $this->format($row, $attributesByVariant[(int) $row['id']] ?? []),
            $rows
        );
    }

    // ==========================================================
    // FIND SINGLE VARIANT
    // ==========================================================

    public function find(int $variantId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, sku, variant_code, price, sale_price, stock_quantity, image
            FROM isk_product_variants
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$variantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $attributesByVariant = $this->getAttributesForVariants([$variantId]);

        return $this->format($row, $attributesByVariant[$variantId] ?? []);
    }

    // ==========================================================
    // ATTRIBUTE NAME/VALUE PAIRS FOR A SET OF VARIANT IDS
    // Grouped by variant_id, PHP-side — no JSON aggregation, portable
    // across any MySQL/MariaDB version.
    // ==========================================================

    private function getAttributesForVariants(array $variantIds): array
    {
        if (empty($variantIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($variantIds), '?'));
        $stmt = $this->pdo->prepare("
            SELECT pva.variant_id, a.name AS attribute_name, v.value
            FROM isk_product_variant_attributes pva
            JOIN isk_product_attributes a       ON a.id = pva.attribute_id
            JOIN isk_product_attribute_values v ON v.id = pva.attribute_value_id
            WHERE pva.variant_id IN ($placeholders)
        ");
        $stmt->execute($variantIds);

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $grouped[(int) $row['variant_id']][] = [
                'attribute_name' => $row['attribute_name'],
                'value'          => $row['value'],
            ];
        }

        return $grouped;
    }

    // ==========================================================
    // FORMAT VARIANT DATA
    // ==========================================================

    private function format(array $row, array $attributes): array
    {
        return [
            'id' => isset($row['id']) ? (int)$row['id'] : 0,

            'sku' => $row['sku'] ?? null,

            'variant_code' => $row['variant_code'] ?? null,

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
                : null,
        ];
    }
}
