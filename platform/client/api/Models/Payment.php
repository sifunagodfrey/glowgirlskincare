<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Payment Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles payment method retrieval and configuration loading.
 *
 * Tables:
 * - isk_payment_methods
 *
 * Responsibilities:
 * - Fetch active methods
 * - Validate active method
 * - Decode and validate JSON config
 * - Fail safely
 *
 */

class Payment
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // --------------------------------------------------------------------------
    // Get Active Payment Methods
    // --------------------------------------------------------------------------

    public function getActiveMethods(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                name,
                slug,
                description,
                user_input_label,
                user_input_description,
                thumbnail
            FROM isk_payment_methods
            WHERE is_active = 1
            ORDER BY name ASC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------------------------------
    // Get Gateway Config (Validated + Active Only)
    // --------------------------------------------------------------------------

    public function getMethodConfig(string $slug): array
    {
        if ($slug === '') {
            throw new Exception('Invalid payment method.');
        }

        $stmt = $this->pdo->prepare("
            SELECT id, config
            FROM isk_payment_methods
            WHERE slug = :slug
              AND is_active = 1
            LIMIT 1
        ");

        $stmt->execute([
            'slug' => $slug
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("Payment method not found or inactive: {$slug}");
        }

        // No config required
        if (empty($row['config'])) {
            return [];
        }

        $config = json_decode($row['config'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception(
                "Invalid JSON configuration for payment method: {$slug}"
            );
        }

        if (!is_array($config)) {
            throw new Exception(
                "Malformed configuration for payment method: {$slug}"
            );
        }

        return $config;
    }

    // --------------------------------------------------------------------------
    // Validate Payment Method Exists & Active
    // --------------------------------------------------------------------------

    public function validateMethod(string $slug): void
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_payment_methods
            WHERE slug = ?
              AND is_active = 1
            LIMIT 1
        ");

        $stmt->execute([$slug]);

        if (!$stmt->fetchColumn()) {
            throw new Exception("Invalid or inactive payment method: {$slug}");
        }
    }
}