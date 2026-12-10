<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Shipping;

class ShippingController
{
    private Shipping $shipping;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->shipping = new Shipping($pdo);
    }

    // ==========================================================
    // GET COUNTIES
    // GET /locations/counties
    // ==========================================================

    public function counties(): string
    {
        try {

            $counties = $this->shipping->getCounties();

            return Response::success(
                'Counties fetched successfully.',
                [
                    'counties' => $counties
                ]
            );

        } catch (Exception $e) {

            return Response::badRequest(
                $e->getMessage()
            );
        }
    }

    // ==========================================================
    // GET LOCATIONS BY COUNTY
    // GET /locations/counties/{county_id}
    // ==========================================================

    public function locations(array $request): string
    {
        try {

            $countyId = (int) ($request['params']['county_id'] ?? 0);

            if ($countyId <= 0) {
                return Response::badRequest('Invalid county.');
            }

            $locations = $this->shipping->getLocationsByCounty($countyId);

            return Response::success(
                'Locations fetched successfully.',
                [
                    'locations' => $locations
                ]
            );

        } catch (Exception $e) {

            return Response::badRequest(
                $e->getMessage()
            );
        }
    }
}