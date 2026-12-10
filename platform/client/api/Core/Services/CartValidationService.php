<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use PDO;
use Exception;
use Isokoni\Api\Models\Product;
use Isokoni\Api\Models\ProductVariant;

/**
 * --------------------------------------------------------------------------
 * CartValidationService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Validates cart items sent from the mobile application before checkout
 * or payment processing.
 *
 * Since mobile cart is stored locally (NOT in DB), this service:
 * - Verifies product existence
 * - Enforces active + approved products (via Product model)
 * - Validates required variants
 * - Resolves correct price (sale_price > price)
 * - Enforces stock limits
 * - Calculates line totals
 * - Calculates subtotal
 *
 * This service DOES NOT:
 * - Persist cart
 * - Create orders
 * - Handle payment
 *
 * Related Files:
 * - Controllers/CheckoutController.php
 * - Controllers/PaymentController.php
 * - Core/Services/CheckoutService.php
 * - Core/Payments/PaymentService.php
 * - Models/Product.php
 * - Models/ProductVariant.php
 *
 */

class CartValidationService
{
    // -------------------
    // Properties
    // -------------------

    private PDO $pdo;
    private Product $productModel;
    private ProductVariant $variantModel;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->productModel = new Product($pdo);
        $this->variantModel = new ProductVariant($pdo);
    }

    // ==========================================================
    // VALIDATE CART
    // ==========================================================

    /**
     * Validate cart items and return normalized structure
     *
     * @param array $items
     * @return array
     * @throws Exception
     */
    public function validate(array $items): array
    {
        if (empty($items)) {
            throw new Exception('Cart is empty.');
        }

        $validatedItems = [];
        $subtotal = 0.0;

        foreach ($items as $index => $item) {

            // -------------------
            // Basic validation
            // -------------------

            if (
                !isset($item['product_id']) ||
                !isset($item['quantity'])
            ) {
                throw new Exception("Invalid cart item at position {$index}.");
            }

            $productId = (int) $item['product_id'];
            $quantity  = max(1, (int) $item['quantity']);
            $variantId = isset($item['variant_id'])
                ? (int) $item['variant_id']
                : null;

            // -------------------
            // Load product
            // -------------------

            $product = $this->productModel->find($productId);

            if (!$product) {
                throw new Exception("Product ID {$productId} is invalid or unavailable.");
            }

            $price = (float) $product['price'];
            $stock = (int) $product['stock_quantity'];
            $variantLabel = null;

            // -------------------
            // Variant Handling
            // -------------------

            if ($product['is_variant']) {

                if (!$variantId) {
                    throw new Exception("Variant is required for product '{$product['name']}'.");
                }

                $variant = $this->variantModel->find($variantId);

                if (!$variant) {
                    throw new Exception("Invalid variant selected for product '{$product['name']}'.");
                }

                // Resolve correct price (sale_price > price)
                $price = $variant['sale_price'] ?? $variant['price'];
                $stock = $variant['stock_quantity'];
                $variantLabel = $variant['label'];
            }

            // -------------------
            // Stock Validation
            // -------------------

            if ($stock <= 0) {
                throw new Exception("Product '{$product['name']}' is out of stock.");
            }

            if ($quantity > $stock) {
                throw new Exception(
                    "Only {$stock} unit(s) available for '{$product['name']}'."
                );
            }

            // -------------------
            // Calculate Line Total
            // -------------------

            $lineTotal = $price * $quantity;
            $subtotal += $lineTotal;

            // -------------------
            // Build Normalized Item
            // -------------------

            $validatedItems[] = [
                'product_id'     => $product['id'],
                'variant_id'     => $variantId,
                'product_name'   => $product['name'],
                'variant_label'  => $variantLabel,
                'vendor_id'      => $product['vendor_id'],
                'price'          => (float) $price,
                'quantity'       => $quantity,
                'total'          => (float) $lineTotal,
                'currency'       => $product['currency'],
                'thumbnail'      => $product['thumbnail'],
            ];
        }

        // -------------------
        // Final Response
        // -------------------

        return [
            'items'    => $validatedItems,
            'subtotal' => (float) $subtotal,
            'currency' => 'KES',
        ];
    }
}