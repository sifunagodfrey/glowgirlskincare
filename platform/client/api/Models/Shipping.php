<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Shipping Model
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Retrieve counties
 * - Retrieve locations per county
 * - Retrieve location distance
 * - Retrieve shipping settings
 * - Calculate shipping dynamically
 *
 * Shipping Formula (same as website):
 *
 * shipping =
 *   base_rate
 * + weight_charge
 * + volume_charge
 * + distance_charge
 *
 * Free shipping:
 *   if subtotal >= free_shipping_threshold → shipping = 0
 *
 * Tables:
 * - isk_counties
 * - isk_location_pricing
 * - isk_shipping_settings
 *
 */

class Shipping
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
    // GET COUNTIES
    // ==========================================================

    public function getCounties(): array
    {
        $stmt = $this->pdo->query("
            SELECT id, name
            FROM isk_counties
            ORDER BY name ASC
        ");

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => [
            'id'   => (int) $row['id'],
            'name' => $row['name'],
        ], $rows);
    }

    // ==========================================================
    // GET LOCATIONS BY COUNTY
    // ==========================================================

    public function getLocationsByCounty(int $countyId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                id,
                location_name,
                distance,
                estimated_delivery
            FROM isk_location_pricing
            WHERE county_id = ?
            ORDER BY location_name ASC
        ");

        $stmt->execute([$countyId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => [
            'id'                 => (int) $row['id'],
            'location_name'      => $row['location_name'],
            'distance_km'        => $row['distance'] !== null ? (float)$row['distance'] : 0.0,
            'estimated_delivery' => $row['estimated_delivery'] !== null ? (float)$row['estimated_delivery'] : null,
        ], $rows);
    }

    // ==========================================================
    // GET LOCATION DISTANCE
    // ==========================================================

    public function getLocationDistance(
        int $countyId,
        int $locationId
    ): float {

        $stmt = $this->pdo->prepare("
            SELECT distance
            FROM isk_location_pricing
            WHERE id = ?
              AND county_id = ?
            LIMIT 1
        ");

        $stmt->execute([$locationId, $countyId]);

        $distance = $stmt->fetchColumn();

        if ($distance === false) {
            throw new Exception('Invalid delivery location.');
        }

        return (float) $distance;
    }
    // ==========================================================
// GET DELIVERY INFO
// ==========================================================

public function getDeliveryInfo(
    int $countyId,
    int $locationId
): ?array {

    $stmt = $this->pdo->prepare("
        SELECT
            distance,
            estimated_delivery
        FROM isk_location_pricing
        WHERE id = ?
          AND county_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $locationId,
        $countyId
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return null;
    }

    $days = isset($row['estimated_delivery'])
        ? (float) $row['estimated_delivery']
        : 1;

    $hours = $days * 24;

    // -------------------
    // Format delivery time
    // -------------------

    if ($hours < 24) {

        $formatted =
            round($hours) . ' hour' .
            (round($hours) == 1 ? '' : 's');

    } else {

        $days = floor($hours / 24);

        $remainingHours = $hours - ($days * 24);

        if ($remainingHours > 0) {

            $formatted =
                $days . ' day' .
                ($days == 1 ? '' : 's') .
                ' ' .
                round($remainingHours) .
                ' hour' .
                (round($remainingHours) == 1 ? '' : 's');

        } else {

            $formatted =
                $days . ' day' .
                ($days == 1 ? '' : 's');
        }
    }

    return [
        'distance_km' => (float) ($row['distance'] ?? 0),
        'hours'       => $hours,
        'formatted'   => $formatted
    ];
    }
    // ==========================================================
    // GET SHIPPING SETTINGS
    // ==========================================================

    public function getShippingSettings(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                base_rate,
                weight_threshold,
                weight_rate,
                volume_divisor,
                volume_multiplier,
                distance_rate,
                free_shipping_threshold
            FROM isk_shipping_settings
            LIMIT 1
        ");

        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$settings) {
            throw new Exception('Shipping settings not configured.');
        }

        return [
            'base_rate'               => (float) $settings['base_rate'],
            'weight_threshold'        => (float) $settings['weight_threshold'],
            'weight_rate'             => (float) $settings['weight_rate'],
            'volume_divisor'          => (float) $settings['volume_divisor'],
            'volume_multiplier'       => (float) $settings['volume_multiplier'],
            'distance_rate'           => (float) $settings['distance_rate'],
            'free_shipping_threshold' => (float) $settings['free_shipping_threshold'],
        ];
    }

    // ==========================================================
    // CALCULATE SHIPPING COST
    // ==========================================================

    public function calculateShipping(
        float $subtotal,
        float $totalWeight,
        float $totalVolume,
        int $countyId,
        int $locationId
    ): float {

        $settings = $this->getShippingSettings();

        $distance = $this->getLocationDistance(
            $countyId,
            $locationId
        );

        // -------------------
        // Base rate
        // -------------------

        $shipping = $settings['base_rate'];

        // -------------------
        // Weight charge
        // -------------------

        $weightCharge = 0.0;

        if ($totalWeight > $settings['weight_threshold']) {

            $weightCharge =
                ($totalWeight - $settings['weight_threshold'])
                * $settings['weight_rate'];
        }

        // -------------------
        // Volume charge
        // -------------------

        $volumeCharge =
            ($totalVolume / $settings['volume_divisor'])
            * $settings['volume_multiplier'];

        // -------------------
        // Distance charge
        // -------------------

        $distanceCharge = 0.0;

        if ($distance > 10) {

            $distanceCharge =
                ($distance - 10)
                * $settings['distance_rate'];
        }

        // -------------------
        // Calculate shipping
        // -------------------

        $shipping +=
            $weightCharge +
            $volumeCharge +
            $distanceCharge;

        // -------------------
        // Free shipping rule
        // -------------------

        if (
            $settings['free_shipping_threshold'] > 0
            && $subtotal >= $settings['free_shipping_threshold']
        ) {
            $shipping = 0;
        }

        return round($shipping, 2);
    }
}