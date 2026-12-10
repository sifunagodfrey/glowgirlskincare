<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Wishlist;

/**
 * --------------------------------------------------------------------------
 * WishlistController
 * --------------------------------------------------------------------------
 *
 * Routes:
 * - GET    /wishlist
 * - POST   /wishlist
 * - DELETE /wishlist/{product_id}
 *
 */

class WishlistController
{
    private Wishlist $wishlist;

    public function __construct(PDO $pdo)
    {
        $this->wishlist = new Wishlist($pdo);
    }

    // ==========================================================
    // LIST WISHLIST
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = Auth::id($request);
            if (!$userId) {
                return Response::unauthorized();
            }

            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;

            $result = $this->wishlist->getByUser($userId, $page);

            return Response::paginated(
                $result,
                'Wishlist fetched successfully.'
            );

        } catch (Exception $e) {

            return Response::serverError('Failed to load wishlist.');
        }
    }

    // ==========================================================
    // WISHLIST COUNT (lightweight, for a badge)
    // ==========================================================

    public function count(array $request): string
    {
        try {

            $userId = Auth::id($request);
            if (!$userId) {
                return Response::unauthorized();
            }

            return Response::success(
                'Wishlist count fetched successfully.',
                ['count' => $this->wishlist->countForUser($userId)]
            );

        } catch (Exception $e) {

            return Response::serverError('Failed to load wishlist count.');
        }
    }

    // ==========================================================
    // ADD TO WISHLIST
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $userId = Auth::id($request);
            if (!$userId) {
                return Response::unauthorized();
            }

            $input = json_decode(
                file_get_contents('php://input'),
                true
            );

            $productId = (int) ($input['product_id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product.');
            }

            $this->wishlist->add(
                $userId,
                $productId
            );

            return Response::success('Added to wishlist.');

        } catch (Exception $e) {

            return Response::serverError('Failed to add to wishlist.');
        }
    }

    // ==========================================================
    // REMOVE FROM WISHLIST
    // ==========================================================

    public function destroy(array $request): string
    {
        try {

            $userId = Auth::id($request);
            if (!$userId) {
                return Response::unauthorized();
            }

            $productId = (int) ($request['params']['product_id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product.');
            }

            $this->wishlist->remove(
                $userId,
                $productId
            );

            return Response::success('Removed from wishlist.');

        } catch (Exception $e) {

            return Response::serverError('Failed to remove from wishlist.');
        }
    }
}