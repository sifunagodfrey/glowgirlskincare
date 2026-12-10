<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\ProductReview;
use Isokoni\Api\Models\Order;

/**
 * --------------------------------------------------------------------------
 * ReviewController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Product review viewing + submission.
 *
 * Tables:
 * - isk_product_reviews
 * - isk_products
 * - isk_users
 * - isk_orders / isk_order_items (eligibility checks for store())
 *
 * Related Files:
 * - Models/ProductReview.php
 *
 * Routes:
 * - GET  /products/{slug}/reviews            (public)
 * - GET  /account/reviews                    (protected)
 * - POST /products/{id}/reviews              (protected)
 *
 * Notes:
 * - Public endpoint returns only approved reviews
 * - Protected list endpoint returns reviews created by authenticated user
 * - store() mirrors the website's Client\ProductReviewController::store():
 *   order must belong to the user and be 'completed', product must have
 *   been part of that order, one review per product+user (not scoped per
 *   order-item), new reviews always start 'pending'.
 *
 */

class ReviewController
{
    private ProductReview $reviews;
    private Order $orders;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->reviews = new ProductReview($pdo);
        $this->orders  = new Order($pdo);
    }

    // ==========================================================
    // PRODUCT REVIEWS (PUBLIC)
    // GET /products/{slug}/reviews
    // ==========================================================

    public function index(array $params): string
    {
        try {
            // Access slug from nested params array (same pattern as ProductController::show)
            $slug = $params['params']['slug'] ?? null;

            if (!$slug) {
                return Response::badRequest('Product slug is required.');
            }

            $productId = $this->reviews->getProductIdBySlug($slug);

            if (!$productId) {
                return Response::notFound('Product not found.');
            }

            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

            $result = $this->reviews->getApprovedByProduct(
                $productId,
                $page,
                $perPage
            );

            $summary      = $this->reviews->getSummary($productId);
            $distribution = $this->reviews->getDistribution($productId);

            return Response::success(
                'Reviews fetched successfully.',
                [
                    'summary' => $summary,
                    'distribution' => $distribution,
                    'reviews' => $result['data'] ?? [],
                ],
                [
                    'total' => $result['pagination']['total'] ?? 0,
                    'page' => $result['pagination']['page'] ?? 1,
                    'per_page' => $result['pagination']['per_page'] ?? 10,
                    'total_pages' => isset($result['pagination']['total'], $result['pagination']['per_page'])
                        ? (int) ceil(
                            ($result['pagination']['total']) /
                            max(1, (int) $result['pagination']['per_page'])
                        )
                        : 1
                ]
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to load reviews.');
        }
    }

    // ==========================================================
    // SUBMIT REVIEW (PROTECTED)
    // POST /products/{id}/reviews
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized();
            }

            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            $body = json_decode(file_get_contents('php://input'), true) ?? [];

            $validation = Validator::validate($body, [
                'order_id' => 'required|integer',
                'rating'   => 'required|integer',
                'comment'  => 'nullable|max:1000',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $rating = (int) $body['rating'];

            if ($rating < 1 || $rating > 5) {
                return Response::badRequest('Rating must be between 1 and 5.');
            }

            $orderId = (int) $body['order_id'];

            $order = $this->orders->findForStatus($userId, $orderId);

            if (!$order) {
                return Response::notFound('Order not found.');
            }

            if ($order['status'] !== 'completed') {
                return Response::badRequest('You can only review products from completed orders.');
            }

            if (!$this->reviews->orderContainsProduct($orderId, $productId)) {
                return Response::badRequest('This product was not part of that order.');
            }

            if ($this->reviews->hasUserReviewed($userId, $productId)) {
                return Response::badRequest('You have already reviewed this product.');
            }

            $reviewId = $this->reviews->create(
                $userId,
                $productId,
                $rating,
                isset($body['comment']) ? trim((string) $body['comment']) : null
            );

            return Response::success(
                'Review submitted successfully and is pending approval.',
                ['review_id' => $reviewId, 'status' => 'pending'],
                null,
                201
            );

        } catch (Exception $e) {

            return Response::serverError('Failed to submit review.');
        }
    }

    // ==========================================================
    // USER REVIEWS (PROTECTED)
    // GET /account/reviews
    // ==========================================================

    public function userReviews(array $request): string
    {
        try {

            if (empty($_SERVER['AUTH_USER_ID'])) {
                return Response::unauthorized('Authentication required.');
            }

            $userId = (int) $_SERVER['AUTH_USER_ID'];

            $data = $this->reviews->getByUser($userId);

            return Response::success(
                'User reviews fetched successfully.',
                $data
            );

        } catch (Exception $e) {

            return Response::serverError('Failed to load user reviews.');
        }
    }
}