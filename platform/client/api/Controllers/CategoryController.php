<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Category;
use Isokoni\Api\Models\Product;

class CategoryController
{
    private Category $category;
    private Product $product;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->category = new Category($pdo);
        $this->product  = new Product($pdo);
    }

    // ==========================================================
    // LIST ALL CATEGORIES
    // GET /categories
    // ==========================================================

    public function index(): string
    {
        try {

            $countyIds = $this->parseCountyIds($_GET['county'] ?? null);

            $categories = !empty($countyIds)
                ? $this->category->getTreeFilteredByCounty($countyIds)
                : $this->category->getTree();

            return Response::success(
                'Categories fetched successfully.',
                ['categories' => $categories]
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch categories.');
        }
    }

    // ==========================================================
    // PARSE COUNTY IDS
    // Same array-or-comma-string handling as Product::applyFilters()'s
    // county fix — county[]=34 arrives as an array, county=34,12 as a
    // string, and this normalizes both without ever calling explode()
    // on an array (that's the bug that caused the products TypeError).
    // ==========================================================

    private function parseCountyIds($raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $ids = is_array($raw)
            ? array_map('intval', $raw)
            : array_map('intval', explode(',', (string)$raw));

        return array_values(array_filter($ids, fn($id) => $id > 0));
    }

    // ==========================================================
    // SHOW SINGLE CATEGORY
    // GET /categories/{slug}
    // ==========================================================

    public function show(array $params): string
    {
        try {

            $slug = $params['slug'] ?? null;

            Validator::required($slug, 'Category slug is required.');

            $category = $this->category->findBySlug($slug);

            if (!$category) {
                return Response::notFound('Category not found.');
            }

            return Response::success(
                'Category fetched successfully.',
                ['category' => $category]
            );

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // PRODUCTS BY CATEGORY
    // GET /categories/{slug}/products
    // ==========================================================

    // ==========================================================
    // PRODUCTS BY CATEGORY
    // GET /categories/{slug}/products
    // ==========================================================

   public function products(array $request, array $params): string
    {
        try {

            $slug = $params['slug'] ?? null;

            Validator::required($slug, 'Category slug is required.');

            $category = $this->category->findBySlug($slug);

            if (!$category) {
                return Response::notFound('Category not found.');
            }

            $filters = [
                'search'    => $_GET['search'] ?? null,
                'category'  => $slug,
                'min_price' => $_GET['min_price'] ?? null,
                'max_price' => $_GET['max_price'] ?? null,
                'vendor_id' => $_GET['vendor_id'] ?? null,
                'county'    => $_GET['county'] ?? null,
                'type'      => $_GET['type'] ?? null,
                'sort'      => $_GET['sort'] ?? 'newest',
                'page'      => $_GET['page'] ?? 1,
                'per_page'  => $_GET['per_page'] ?? 12,
            ];

            $result = $this->product->getAll($filters);

            return Response::success(
                'Category products fetched successfully.',
                $result
            );

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }
}