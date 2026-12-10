<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\OrderTracking;

/**
 * --------------------------------------------------------------------------
 * OrderTrackingController
 * --------------------------------------------------------------------------
 *
 * Public API endpoint for tracking orders without login.
 *
 * Route:
 * POST /api/v1/orders/track
 *
 * No authentication required.
 *
 */

class OrderTrackingController
{
    private OrderTracking $tracking;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->tracking = new OrderTracking($pdo);
    }

    // ==========================================================
    // TRACK ORDER (PUBLIC)
    // ==========================================================

    public function track(): string
    {
        try {

            $rawInput = file_get_contents('php://input');

            if (!$rawInput) {
                return Response::badRequest('Request body is required.');
            }

            $input = json_decode($rawInput, true);

            if (!is_array($input)) {
                return Response::badRequest('Invalid JSON payload.');
            }

            Validator::required(
                $input['order_code'] ?? null,
                'Order code is required.'
            );

            Validator::required(
                $input['email'] ?? null,
                'Email is required.'
            );

            $orderCode = trim((string)$input['order_code']);
            $email     = trim((string)$input['email']);

            if ($orderCode === '' || $email === '') {
                return Response::badRequest(
                    'Order code and email cannot be empty.'
                );
            }

            $order = $this->tracking->trackByCodeAndEmail(
                $orderCode,
                $email
            );

            if (!$order) {
                return Response::notFound(
                    'No order found with that code and email address.'
                );
            }

            return Response::success(
                'Order found.',
                $order
            );

        } catch (Exception $e) {

            return Response::serverError(
                'Unable to process tracking request.'
            );
        }
    }
}