<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * Home Model
 * --------------------------------------------------------------------------
 *
 * Builds structured homepage response for the mobile app.
 *
 * Sections returned:
 * - banners
 * - categories (top categories)
 * - category_sections (product rails)
 *
 */

class Home
{
    private PDO $pdo;
    private Product $product;
    private Category $category;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->product = new Product($pdo);
        $this->category = new Category($pdo);
    }

    // ==========================================================
    // BUILD HOMEPAGE RESPONSE
    // ==========================================================

    public function build(?int $userId = null): array
    {
        return [
            'banners' => $this->getBanners(),

            // Top horizontal category icons
            'categories' => $this->getTopCategories(),

            // Product rails
            'category_sections' => $this->getCategorySections()
        ];
    }

   // ==========================================================
    // BANNERS
    // ==========================================================

    // -------------------
    // Homepage feature banners
    // Each banner links to a major marketplace capability
    // -------------------

    private function getBanners(): array
        {
            return [
                [
                    'title' => 'Gift Wrapping Service',
                    'image' => image_url('/uploads/banners/gift-wrapping-banner-2026.jpg'),
                    'link'  => '/gift-wrapping-products'
                ],
                [
                    'title' => 'Get Price Quotations',
                    'image' => image_url('/uploads/banners/price-quotation-banner-2026.jpg'),
                    'link'  => '/customer/rfq'
                ],
                [
                    'title' => 'Bulk & Wholesale Products',
                    'image' => image_url('/uploads/banners/wholesale-pricing-banner-2026.jpg'),
                    'link'  => '/wholesale-products'
                ],
                [
                    'title' => 'Online Live Auctions',
                    'image' => image_url('/uploads/banners/live-auction-banners-2026.jpg'),
                    'link'  => '/auctions'
                ],
                [
                    'title' => 'Expedited Delivery',
                    'image' => image_url('/uploads/banners/expedited-delivery-banner-2026.jpg'),
                    'link'  => '/expedite-products'
                ]
            ];
        }

    // ==========================================================
    // TOP CATEGORIES
    // ==========================================================

    private function getTopCategories(): array
    {
        $tree = $this->category->getTree();

        return array_slice($tree, 0, 8);
    }

    // ==========================================================
    // CATEGORY PRODUCT RAILS
    // ==========================================================

    private function getCategorySections(): array
    {
        return [
            $this->buildCategorySection('Electronics', 'electronics'),
            $this->buildWholesaleSection(),
            $this->buildCategorySection('Automobiles', 'automobiles'),
            $this->buildCategorySection('Baby Products', 'baby-products'),
            $this->buildCategorySection('Computers', 'computers'),
            $this->buildCategorySection('Home & Kitchen', 'home-kitchen'),
        ];
    }

    // ==========================================================
    // STANDARD CATEGORY SECTION
    // ==========================================================

    private function buildCategorySection(
        string $name,
        string $slug,
        int $limit = 8
    ): array {

        $category = $this->category->findBySlug($slug);

        $products = $this->product->getAll([
            'category' => $slug,
            'page' => 1,
            'per_page' => $limit
        ]);

        return [
            'id' => $category['id'] ?? null,
            'name' => $name,
            'slug' => $slug,
            'products' => $products['data']
        ];
    }

    // ==========================================================
    // WHOLESALE PRODUCT SECTION
    // ==========================================================

    private function buildWholesaleSection(int $limit = 8): array
    {
        $products = $this->product->getAll([
            'type' => 'bulk',
            'page' => 1,
            'per_page' => $limit
        ]);

        return [
            'id' => null,
            'name' => 'Wholesale Products',
            'slug' => 'wholesale',
            'products' => $products['data']
        ];
    }
}