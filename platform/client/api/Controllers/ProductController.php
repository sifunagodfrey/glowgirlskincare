<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Product;
use Isokoni\Api\Models\ProductReview;
use Isokoni\Api\Models\Wishlist;

class ProductController
{
    private PDO $pdo;
    private Product $product;
    private ProductReview $reviews;
    private Wishlist $wishlist;

    // -------------------
    // Constructor
    // -------------------

     public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->product  = new Product($pdo);
        $this->reviews  = new ProductReview($pdo);
        $this->wishlist = new Wishlist($pdo);
    }

    // ==========================================================
    // LIST PRODUCTS
    // GET /products
    // ==========================================================

    public function index(): string
    {
        try {

            $filters = [
                'search'    => $_GET['search'] ?? null,
                'category'  => $_GET['category'] ?? null,
                'vendor_id' => $_GET['vendor_id'] ?? null,
                'min_price' => $_GET['min_price'] ?? null,
                'max_price' => $_GET['max_price'] ?? null,
                'county'    => $_GET['county'] ?? null, 
                'type'      => $_GET['type'] ?? null,
                'sort'      => $_GET['sort'] ?? 'newest',
                'page'      => $_GET['page'] ?? 1,
                'per_page'  => $_GET['per_page'] ?? 12,
            ];

            $result = $this->product->getAll($filters);

            return Response::success(
                'Products fetched successfully.',
                $result
            );

                } catch (\Throwable $e) {
            // \Throwable also catches TypeError/Error (not just Exception),
            // so a bug like the county[]-array TypeError above returns a
            // clean 400 instead of an uncaught fatal 500.
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // SHOW SINGLE PRODUCT
    // GET /products/{slug}
    // ==========================================================

   public function show(array $params): string
    {
        try {

            $slug = $params['params']['slug'] ?? null;

            Validator::required($slug, 'Product slug is required.');

            $product = $this->product->findBySlug($slug);

            if (!$product) {
                return Response::notFound('Product not found.');
            }

            $productId = (int) $product['id'];

            // -------------------
            // Review Summary
            // -------------------

            $summary = $this->reviews->getSummary($productId);

            $product['review_count']   = $summary['total_reviews'];
            $product['average_rating'] = $summary['average_rating'];

            // -------------------
            // Auth-based Flags
            // -------------------

            $product['has_reviewed']   = false;
            $product['is_in_wishlist'] = false;

            if (!empty($_SERVER['AUTH_USER_ID'])) {

                $userId = (int) $_SERVER['AUTH_USER_ID'];

                $product['has_reviewed'] = $this->reviews
                    ->hasUserReviewed($userId, $productId);

                $product['is_in_wishlist'] = $this->wishlist
                    ->exists($userId, $productId);
            }

            return Response::success(
                'Product fetched successfully.',
                [
                    'product'  => array_diff_key($product, array_flip([
                        'gallery',
                        'variants',
                        'bulk',
                        'gift_wrapping',
                        'expedite',
                        'related_products',
                        'vendor_products',
                        'specifications',
                        'vendor',
                    ])),
                    'gallery'  => $product['gallery'] ?? [],
                    'variants' => $product['variants'] ?? [],
                    'bulk'     => $product['bulk'] ?? [],
                    'gift_wrapping' => $product['gift_wrapping'] ?? null,
                    'expedite' => $product['expedite'] ?? null,
                    'related_products' => $product['related_products'] ?? [],
                    'vendor_products'  => $product['vendor_products'] ?? [],
                    'specifications'   => $product['specifications'] ?? [],
                    'vendor'           => $product['vendor'] ?? null,
                ]
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // RELATED PRODUCTS
    // GET /products/{slug}/related
    // ==========================================================

    public function related(array $params): string
    {
        try {

            $slug = $params['params']['slug'] ?? null;

            Validator::required($slug, 'Product slug is required.');

            $product = $this->product->findBySlug($slug);

            if (!$product) {
                return Response::notFound('Product not found.');
            }

            return Response::success(
                'Related products fetched successfully.',
                [
                    'related_products' => $product['related_products'] ?? []
                ]
            );

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // VENDOR PRODUCTS
    // GET /products/{slug}/vendor-products
    // ==========================================================

    public function vendorProducts(array $params): string
    {
        try {

            $slug = $params['params']['slug'] ?? null;

            Validator::required($slug, 'Product slug is required.');

            $product = $this->product->findBySlug($slug);

            if (!$product) {
                return Response::notFound('Product not found.');
            }

            return Response::success(
                'Vendor products fetched successfully.',
                [
                    'vendor_products' => $product['vendor_products'] ?? []
                ]
            );

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }
}