<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Checkout Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Product validation
 * - Variant validation
 * - Stock validation
 * - Gift wrapping calculation
 * - Expedite calculation
 * - Shipping calculation (dynamic)
 * - Grand total calculation
 *
 * IMPORTANT
 * - Product weight and dimensions are loaded from database
 * - Client never sends shipping dimensions
 *
 */

class Checkout
{
    private PDO $pdo;
    private GiftWrapping $giftWrapping;
    private Expedite $expedite;
    private ProductVariant $variants;
    private Shipping $shipping;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->giftWrapping = new GiftWrapping($pdo);
        $this->expedite     = new Expedite($pdo);
        $this->variants     = new ProductVariant($pdo);
        $this->shipping     = new Shipping($pdo);
    }

    // ==========================================================
    // PREVIEW CHECKOUT
    // ==========================================================

    public function preview(
        array $items,
        ?int $shippingCountyId,
        ?int $shippingLocationId
    ): array {

        $subtotal       = 0.0;
        $giftTotal      = 0.0;
        $expediteTotal  = 0.0;

        $totalWeight    = 0.0;
        $totalVolume    = 0.0;

        $processedItems = [];

        foreach ($items as $item) {

            $productId = (int)($item['product_id'] ?? 0);

            if ($productId <= 0) {
                throw new Exception('Invalid product.');
            }

            $variantId = $item['variant_id'] ?? null;

                    if ($variantId === '' || $variantId === 'null') {
                        $variantId = null;
                    }

                    if ($variantId !== null) {
                        $variantId = (int)$variantId;
                    }

            $quantity  = max(1, (int)($item['quantity'] ?? 1));

            $product = $this->getProduct($productId);

            if (!$product) {
                throw new Exception('Product not found.');
            }

            // -------------------
            // Load checkout options (gift wrap + expedite)
            // -------------------

            $giftOption = $this->giftWrapping->getByProduct($productId);
            $expediteOption = $this->expedite->getByProduct($productId);

            // -------------------
            // Resolve price
            // -------------------

            $unitPrice = $this->resolvePrice(
                $product,
                $variantId,
                $quantity
            );

            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;

            // -------------------
            // Load dimensions from DB
            // -------------------

            $weight = (float) ($product['weight'] ?? 0);
            $length = (float) ($product['length'] ?? 0);
            $width  = (float) ($product['width'] ?? 0);
            $height = (float) ($product['height'] ?? 0);

            $totalWeight += ($weight * $quantity);

            $volume = $length * $width * $height;
            $totalVolume += ($volume * $quantity);

            // -------------------
            // Gift wrapping
            // -------------------

            $giftFee = 0.0;

            if (!empty($item['gift_wrap']) && $giftOption) {

                $giftFee = $giftOption['price_per_unit'] * $quantity;
                $giftTotal += $giftFee;
            }

            // -------------------
            // Expedite
            // -------------------

            $expediteFee = 0.0;

            if (!empty($item['expedite_time']) && $expediteOption) {

                $selectedTime = (string)$item['expedite_time'];

                if (isset($expediteOption['extra_fee'][$selectedTime])) {

                    $fee = (float)$expediteOption['extra_fee'][$selectedTime];

                    $expediteFee = $fee * $quantity;
                    $expediteTotal += $expediteFee;
                }
            }

            $processedItems[] = [
                'product_id'   => $productId,
                'name'         => $product['name'],
                'quantity'     => $quantity,
                'unit_price'   => $unitPrice,
                'line_total'   => $lineTotal,

                // -------------------
                // Checkout options
                // -------------------

                'gift_wrap_available' => $giftOption ? true : false,
                'gift_wrap_price'     => $giftOption['price_per_unit'] ?? 0,

                'expedite_available'  => $expediteOption ? true : false,
                // Structured {time, fee} pairs — the app shows only the fee,
                // never the raw time-window label, so the fee must travel
                // alongside each option rather than as a bare string list.
                'expedite_times'      => $this->buildExpediteOptions($expediteOption),

                // -------------------
                // Fees
                // -------------------

                'gift_fee'     => $giftFee,
                'expedite_fee' => $expediteFee,
            ];
        }

       // -------------------
        // Shipping calculation
        // -------------------

        $shippingFee = 0.0;
        $deliveryInfo = null;

        if ($shippingCountyId && $shippingLocationId) {

            $shippingFee = $this->shipping->calculateShipping(
                $subtotal,
                $totalWeight,
                $totalVolume,
                $shippingCountyId,
                $shippingLocationId
            );

           $delivery = $this->shipping->getDeliveryInfo(
                $shippingCountyId,
                $shippingLocationId
            );

            if ($delivery) {
                $deliveryInfo = $delivery;
            }
        }

        // -------------------
        // Grand total
        // -------------------

        $grandTotal =
            $subtotal +
            $giftTotal +
            $expediteTotal +
            $shippingFee;

        return [
            'items' => $processedItems,
            'delivery' => $deliveryInfo,
            'summary' => [
                'subtotal'       => $subtotal,
                'gift_total'     => $giftTotal,
                'expedite_total' => $expediteTotal,
                'shipping_fee'   => $shippingFee,
                'grand_total'    => $grandTotal,
            ]
        ];
    }

    // ==========================================================
    // BUILD EXPEDITE OPTIONS (time + fee pairs)
    // ==========================================================

    private function buildExpediteOptions(?array $expediteOption): array
    {
        if (!$expediteOption) {
            return [];
        }

        $times = $expediteOption['available_times'] ?? [];
        $fees  = $expediteOption['extra_fee'] ?? [];

        return array_map(
            fn($time) => [
                'time' => $time,
                'fee'  => (float) ($fees[$time] ?? 0),
            ],
            $times
        );
    }

    // ==========================================================
    // GET PRODUCT
    // ==========================================================

    private function getProduct(int $productId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                id,
                name,
                price,
                sale_price,
                stock_quantity,
                is_variant,
                is_bulk_enabled,
                weight,
                length,
                width,
                height
            FROM isk_products
            WHERE id = ?
              AND is_active = 1
            LIMIT 1
        ");

        $stmt->execute([$productId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // RESOLVE PRICE
    // ==========================================================

    private function resolvePrice(
        array $product,
        ?int $variantId,
        int $quantity
    ): float {

        // -------------------
        // Variant product
        // -------------------

        if ((int)$product['is_variant'] === 1) {

            if ($variantId === null) {
                throw new Exception('Variant selection required.');
            }

            $variant = $this->variants->find($variantId);

            if (!$variant) {
                throw new Exception('Invalid product variant.');
            }

            if ($variant['stock_quantity'] < $quantity) {
                throw new Exception('Insufficient variant stock.');
            }

            return $variant['sale_price']
                ?? $variant['price'];
        }

        // -------------------
        // Bulk / wholesale product — price lives entirely in per-tier
        // rows (isk_product_bulk_pricing); product.price is frequently
        // just NULL/0 for a bulk-only product, since there is no single
        // "regular" unit price. This was previously falling through to
        // the simple-product branch below and charging KES 0 for the
        // whole line — a real-money bug, not just a display glitch,
        // since OrdersController::store() uses this exact total.
        // -------------------

        if (!empty($product['is_bulk_enabled'])) {

            $stmt = $this->pdo->prepare("
                SELECT min_quantity, max_quantity, price_per_unit
                FROM isk_product_bulk_pricing
                WHERE product_id = ?
                ORDER BY min_quantity ASC
            ");
            $stmt->execute([(int) $product['id']]);
            $tiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($tiers) {
                $matched = null;

                foreach ($tiers as $tier) {
                    $min = (int) $tier['min_quantity'];
                    $max = $tier['max_quantity'] !== null ? (int) $tier['max_quantity'] : null;

                    if ($quantity >= $min && ($max === null || $quantity <= $max)) {
                        $matched = $tier;
                        break;
                    }
                }

                // Quantity exceeds every defined range — the highest
                // tier applies (matches the app's own fallback logic).
                $matched ??= end($tiers);

                return (float) $matched['price_per_unit'];
            }
        }

        // -------------------
        // Simple product
        // -------------------

        if ((int)$product['stock_quantity'] < $quantity) {
            throw new Exception('Insufficient product stock.');
        }

        return (float)(
            $product['sale_price']
            ?? $product['price']
        );
    }
}