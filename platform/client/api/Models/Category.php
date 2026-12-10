<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * Category Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Recursive category tree
 * - Category retrieval by slug
 * - Descendant ID retrieval
 * - Image formatting
 *
 */

class Category
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET FULL CATEGORY TREE
    // ==========================================================

    public function getTree(): array
    {
        $categories = $this->getAll();

        return $this->buildTree($categories);
    }

    // ==========================================================
    // FIND CATEGORY BY SLUG
    // ==========================================================

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_product_categories
            WHERE slug = ?
            LIMIT 1
        ");

        $stmt->execute([$slug]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$category) {
            return null;
        }

        return $this->format($category);
    }

    // ==========================================================
    // GET ALL DESCENDANT IDS (INCLUDING PARENT)
    // ==========================================================

    public function getDescendantIds(int $parentId): array
    {
        $categories = $this->getAll();

        $map = [];
        foreach ($categories as $cat) {
            $map[$cat['parent_id']][] = $cat;
        }

        $ids = [$parentId];

        $this->collectChildren($parentId, $map, $ids);

        return $ids;
    }

    // ==========================================================
    // LOAD ALL CATEGORIES
    // ==========================================================

    private function getAll(): array
    {
        $stmt = $this->pdo->query("
            SELECT *
            FROM isk_product_categories
            ORDER BY name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================================
    // BUILD RECURSIVE TREE
    // ==========================================================

    private function buildTree(array $categories, ?int $parentId = null): array
    {
        $branch = [];

        foreach ($categories as $category) {

            if ((int)$category['parent_id'] === (int)$parentId) {

                $children = $this->buildTree(
                    $categories,
                    (int)$category['id']
                );

                $formatted = $this->format($category);

                if (!empty($children)) {
                    $formatted['children'] = $children;
                }

                $branch[] = $formatted;
            }
        }

        return $branch;
    }

    // ==========================================================
    // COLLECT CHILDREN RECURSIVELY
    // ==========================================================

    private function collectChildren(
        int $parentId,
        array $map,
        array &$ids
    ): void {
        if (!isset($map[$parentId])) {
            return;
        }

        foreach ($map[$parentId] as $child) {
            $ids[] = (int)$child['id'];
            $this->collectChildren(
                (int)$child['id'],
                $map,
                $ids
            );
        }
    }

    // ==========================================================
    // FORMAT CATEGORY STRUCTURE
    // ==========================================================

    private function format(array $category): array
    {
        return [
            'id'              => (int)$category['id'],
            'name'            => $category['name'],
            'slug'            => $category['slug'],
            'parent_id'       => $category['parent_id'] !== null
                ? (int)$category['parent_id']
                : null,
            'icon'            => $category['icon'],
            // Featured images: stored as plain filename in DB.
            // Physical location: public/uploads/categories/featured/filename.jpg
            // Matches Laravel template: asset('uploads/categories/featured/' . $cat['featured_image'])
            'featured_image'  => $this->imageUrl($category['featured_image'], 'uploads/categories/featured'),
            // Banner images: stored as plain filename in DB.
            // Physical location: public/uploads/categories/banners/filename.jpg
            'banner_image'    => $this->imageUrl($category['banner_image'], 'uploads/categories/banners'),
            'description'     => $category['description'],
            'commission_rate' => (float)$category['commission_rate'],
        ];
    }

    // ==========================================================
    // IMAGE URL HELPER
    // ==========================================================

    /**
     * Build a full image URL from a stored filename/path.
     *
     * The $defaultFolder is used when the stored value is a plain
     * filename with no path component (legacy data).
     *
     * Storage patterns in isk_product_categories:
     *
     *   Legacy — plain filename:
     *     'electronics.jpg'
     *     → URL: https://isokoni.com/uploads/categories/featured/electronics.jpg
     *     (matches: asset('uploads/categories/featured/' . $cat['featured_image'])
     *      in the Laravel website template)
     *
     *   New uploads — path already includes uploads/:
     *     'uploads/categories/featured/2026/05/abc.jpg'
     *     → URL: https://isokoni.com/uploads/categories/featured/2026/05/abc.jpg
     *
     * Rules:
     *   1. null / empty   → null (no image)
     *   2. starts 'http'  → return as-is
     *   3. strip leading /
     *   4. starts 'uploads/' → use directly
     *   5. plain filename  → prepend $defaultFolder
     */
    private function imageUrl(?string $filename, string $defaultFolder): ?string
    {
        if (! $filename || trim($filename) === '') {
            return null;
        }

        // Already a full URL
        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) {
            return $filename;
        }

        // Strip any leading slash
        $clean = ltrim($filename, '/');

        // Path already contains uploads/ prefix
        if (str_starts_with($clean, 'uploads/')) {
            return image_url('/' . $clean);
        }

        // Plain filename — prepend the category-specific folder
        return image_url('/' . rtrim($defaultFolder, '/') . '/' . $clean);
    }

    // ==========================================================
    // GET TREE FILTERED BY COUNTY
    // Only includes categories that have at least one qualifying
    // product from a vendor in one of the given counties — plus
    // their ancestors, so a matching subcategory doesn't vanish
    // along with a non-matching parent.
    // ==========================================================

    public function getTreeFilteredByCounty(array $countyIds): array
    {
        if (empty($countyIds)) {
            return $this->getTree();
        }

        $categories = $this->getAll();
        $matchingIds = $this->getCategoryIdsWithProductsInCounties($countyIds);

        if (empty($matchingIds)) {
            return [];
        }

        $byId = [];
        foreach ($categories as $cat) {
            $byId[(int)$cat['id']] = $cat;
        }

        // Walk each match up its parent chain so ancestors are kept too.
        $keepIds = [];
        foreach ($matchingIds as $id) {
            $current = $id;
            while ($current !== null && !isset($keepIds[$current])) {
                $keepIds[$current] = true;
                $current = isset($byId[$current]) && $byId[$current]['parent_id'] !== null
                    ? (int)$byId[$current]['parent_id']
                    : null;
            }
        }

        $filtered = array_values(array_filter(
            $categories,
            fn($cat) => isset($keepIds[(int)$cat['id']])
        ));

        return $this->buildTree($filtered);
    }

    // ==========================================================
    // CATEGORY IDS WITH QUALIFYING PRODUCTS IN GIVEN COUNTIES
    // Mirrors Product::baseWhere()'s active/listed/approved logic
    // and the same isk_vendors join used for the products county
    // filter, so a category only counts as "in" a county if a
    // customer could actually see and buy something there.
    // ==========================================================

    private function getCategoryIdsWithProductsInCounties(array $countyIds): array
    {
        $placeholders = [];
        $bindings = [];

        foreach ($countyIds as $i => $id) {
            $key = ":county_$i";
            $placeholders[] = $key;
            $bindings[$key] = $id;
        }

        $sql = "
            SELECT DISTINCT p.category_id
            FROM isk_products p
            LEFT JOIN isk_vendors v ON v.id = p.vendor_id
            WHERE p.is_active = 1
              AND p.is_listed_online = 1
              AND v.county_id IN (" . implode(',', $placeholders) . ")
              AND COALESCE(
                  (
                      SELECT a.status
                      FROM isk_product_approvals a
                      WHERE a.product_id = p.id
                      ORDER BY a.created_at DESC
                      LIMIT 1
                  ),
                  'approved'
              ) = 'approved'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
