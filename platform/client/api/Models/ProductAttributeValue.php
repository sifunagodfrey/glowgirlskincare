<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ProductAttributeValue Model
 * --------------------------------------------------------------------------
 *
 * Represents attribute values from `isk_product_attribute_values`
 *
 * Example:
 * - Red
 * - Blue
 * - Small
 * - Big
 *
 * Responsibilities:
 * - Retrieve values per attribute
 *
 */

class ProductAttributeValue
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET VALUES BY ATTRIBUTE
    // ==========================================================

    public function getByAttribute(int $attributeId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, value, slug
            FROM isk_product_attribute_values
            WHERE attribute_id = ?
            ORDER BY value ASC
        ");

        $stmt->execute([$attributeId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => [
            'id' => (int)$row['id'],
            'value' => $row['value'],
            'slug' => $row['slug']
        ], $rows);
    }
}