<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * PosPlan — PDO model for isk_pos_plans.
 *
 * Real live columns (confirmed from phpMyAdmin export June 2026):
 *   id, name, slug, description, price, billing_period, duration_days,
 *   grace_days, trial_days, max_terminals, max_products, features,
 *   is_active, sort_order, created_at, updated_at
 *
 * S2-2 adds: max_devices (via ALTER TABLE in s1_s2_surgical.sql)
 */
class PosPlan
{
    public function __construct(private PDO $pdo) {}

    // =========================================================
    // READ — used by GET /pos/plans
    // =========================================================

    /**
     * All active plans shaped for the Flutter POS client.
     * Excludes the internal pos-trial plan from public listing.
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                id, name, slug, description,
                price, billing_period, duration_days,
                trial_days, grace_days,
                max_terminals, max_products,
                COALESCE(max_devices, 1) AS max_devices,
                is_active, sort_order, features
            FROM isk_pos_plans
            WHERE is_active = 1
            ORDER BY sort_order ASC, price ASC
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([$this, 'shape'], $rows);
    }

    /**
     * Find a single active plan by ID.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                id, name, slug, description,
                price, billing_period, duration_days,
                trial_days, grace_days,
                max_terminals, max_products,
                COALESCE(max_devices, 1) AS max_devices,
                is_active, sort_order, features
            FROM isk_pos_plans
            WHERE id = :id AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->shape($row) : null;
    }

    /**
     * Find the trial plan (slug = 'pos-trial').
     * Used by PosSubscription::grantTrial().
     */
    public function findTrialPlan(): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, trial_days, COALESCE(max_devices, 1) AS max_devices, features
            FROM isk_pos_plans
            WHERE is_active = 1 AND slug = 'pos-trial'
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Cheapest active non-trial plan — fallback when pos-trial slug missing.
     */
    public function findCheapest(): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, trial_days, COALESCE(max_devices, 1) AS max_devices, features
            FROM isk_pos_plans
            WHERE is_active = 1 AND slug != 'pos-trial'
            ORDER BY price ASC
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // =========================================================
    // PRIVATE
    // =========================================================

    private function shape(array $row): array
    {
        $features = [];
        if (!empty($row['features'])) {
            $decoded  = json_decode($row['features'], true);
            $features = is_array($decoded) ? $decoded : [];
        }

        return [
            'id'             => (int)    $row['id'],
            'name'           => (string) $row['name'],
            'slug'           => (string) $row['slug'],
            'description'    => (string) ($row['description'] ?? ''),
            'price'          => (float)  $row['price'],
            'billing_period' => (string) $row['billing_period'],
            'duration_days'  => (int)    $row['duration_days'],
            'trial_days'     => (int)    ($row['trial_days'] ?? 0),
            'grace_days'     => (int)    ($row['grace_days'] ?? 0),
            'max_terminals'  => $row['max_terminals'] !== null ? (int) $row['max_terminals'] : null,
            'max_devices'    => (int)    ($row['max_devices'] ?? 1),
            'max_products'   => $row['max_products']  !== null ? (int) $row['max_products']  : null,
            'features'       => $features,
        ];
    }
}
