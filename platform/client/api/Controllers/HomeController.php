<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Home;

/**
 * --------------------------------------------------------------------------
 * HomeController
 * --------------------------------------------------------------------------
 *
 * Route:
 * - GET /home
 *
 * Purpose:
 * Returns structured homepage data.
 *
 */

class HomeController
{
    private Home $home;

    public function __construct(PDO $pdo)
    {
        $this->home = new Home($pdo);
    }

    // ==========================================================
    // GET HOME DATA
    // ==========================================================

    public function index(): string
    {
        try {

            $userId = $_SERVER['AUTH_USER_ID'] ?? null;

            $data = $this->home->build(
                $userId ? (int)$userId : null
            );

            return Response::success(
                'Home data fetched successfully.',
                $data
            );

        } catch (Exception $e) {

            return Response::serverError(
                'Failed to load homepage.'
            );
        }
    }
}