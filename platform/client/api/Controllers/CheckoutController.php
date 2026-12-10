<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Checkout;

/**
 * --------------------------------------------------------------------------
 * CheckoutController
 * --------------------------------------------------------------------------
 *
 * Handles checkout preview requests.
 *
 * Responsibilities:
 * - Accept cart payload
 * - Validate required fields
 * - Delegate calculation to Checkout model
 *
 */

class CheckoutController
{
    private Checkout $checkout;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->checkout = new Checkout($pdo);
    }

    // ==========================================================
    // PREVIEW CHECKOUT
    // POST /checkout/preview
    // ==========================================================

    public function preview(array $request): string
    {
        try {

            // -------------------
            // Request body
            // -------------------

            $input = $request['body'] ?? [];

            if (!$input) {
                return Response::badRequest('Invalid JSON payload.');
            }

            // -------------------
            // Validate cart items
            // -------------------

            Validator::required(
                $input['items'] ?? null,
                'Cart items are required.'
            );

            if (!is_array($input['items']) || empty($input['items'])) {
                return Response::badRequest('Cart cannot be empty.');
            }

            // -------------------
            // Shipping inputs
            // -------------------

            $shippingCountyId = isset($input['shipping_county_id'])
                ? (int) $input['shipping_county_id']
                : null;

            $shippingLocationId = isset($input['shipping_location_id'])
                ? (int) $input['shipping_location_id']
                : null;

            // -------------------
            // Call checkout model
            // -------------------

            $result = $this->checkout->preview(
                $input['items'],
                $shippingCountyId,
                $shippingLocationId
            );

            return Response::success(
                'Checkout preview generated successfully.',
                $result
            );

        } catch (Exception $e) {

            return Response::badRequest(
                $e->getMessage()
            );
        }
    }
}