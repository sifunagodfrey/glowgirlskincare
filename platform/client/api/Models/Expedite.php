<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * Expedite Model
 * --------------------------------------------------------------------------
 *
 * Represents expedited delivery options from `isk_expedite_options`
 *
 * Responsibilities:
 * - Retrieve expedite configuration per product
 * - Ensure enabled state
 * - Decode JSON fields safely
 * - Proper casting
 *
 * Table Structure (expected):
 * - product_id
 * - available_times (JSON)
 * - extra_fee (JSON)
 * - is_enabled
 *
 * This model does NOT:
 * - Calculate totals
 * - Apply expedite fees
 * - Validate selected time
 *
 * That belongs to checkout/business logic.
 *
 */

class Expedite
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
            SELECT available_times, extra_fee, is_enabled
            FROM isk_expedite_options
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
            'available_times' => $this->safeJsonDecode($row['available_times']),
            'extra_fee' => $this->safeJsonDecode($row['extra_fee'])
        ];
    }

    // ==========================================================
    // SAFE JSON DECODE
    // ==========================================================

    private function safeJsonDecode(?string $json): array
    {
        if (!$json) {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }
}