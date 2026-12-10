<?php

declare(strict_types=1);

namespace Isokoni\Api\Core;

use Isokoni\Api\Core\Model;
use RuntimeException;

/**
 * --------------------------------------------------------------------------
 * PaymentConfig
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Loads payment gateway configuration from isk_payment_methods table.
 *
 * Table:
 * - isk_payment_methods
 *
 * Responsibilities:
 * - Fetch active gateway by slug
 * - Decode JSON config
 * - Cache result (per request)
 * - Ensure gateway is active
 *
 * Related:
 * - MpesaService
 * - PaypalService
 * - PaystackService
 * - PaymentController
 *
 * Returns:
 * [
 *   name,
 *   slug,
 *   description,
 *   config => []
 * ]
 *
 */

class PaymentConfig extends Model
{
    protected static array $cache = [];

    /**
     * Load payment gateway config by slug
     */
    public static function load(string $slug): array
    {
        // ---------------------------------------------------------
        // Return cached version if exists
        // ---------------------------------------------------------
        if (isset(self::$cache[$slug])) {
            return self::$cache[$slug];
        }

        $instance = new self();

        $stmt = $instance->getConnection()->prepare("
            SELECT *
            FROM isk_payment_methods
            WHERE slug = :slug
            LIMIT 1
        ");

        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException("Payment method '{$slug}' not found.");
        }

        if ((int)$row['is_active'] !== 1) {
            throw new RuntimeException("Payment method '{$slug}' is disabled.");
        }

        $config = [];

        if (!empty($row['config'])) {
            $decoded = json_decode($row['config'], true);

            if (!is_array($decoded)) {
                throw new RuntimeException("Invalid config JSON for '{$slug}'.");
            }

            $config = $decoded;
        }

        $result = [
            'id'          => (int)$row['id'],
            'name'        => $row['name'],
            'slug'        => $row['slug'],
            'description' => $row['description'],
            'thumbnail'   => $row['thumbnail'],
            'user_input_label'       => $row['user_input_label'],
            'user_input_description' => $row['user_input_description'],
            'config'      => $config,
        ];

        // Cache
        self::$cache[$slug] = $result;

        return $result;
    }
}