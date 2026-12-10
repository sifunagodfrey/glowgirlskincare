<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;
use Isokoni\Api\Models\Category;

class Product
{
    private PDO $pdo;
    private Category $category;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->category = new Category($pdo);
    }

    // ==========================================================
    // LIST PRODUCTS
    // ==========================================================

    public function getAll(array $filters): array
    {
        if (!empty($filters['category'])) {
            $category = $this->category->findBySlug($filters['category']);
            if ($category) {
                $filters['category_ids'] =
                    $this->category->getDescendantIds((int)$category['id']);
            }
        }

        $countQuery = $this->buildCount($filters);
        $stmt = $this->pdo->prepare($countQuery['sql']);
        $stmt->execute($countQuery['bindings']);
        $total = (int)$stmt->fetchColumn();

        $dataQuery = $this->buildList($filters);
        $stmt = $this->pdo->prepare($dataQuery['sql']);

        foreach ($dataQuery['bindings'] as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $products = array_map(fn($row) => $this->transformCard($row), $rows);

        return [
            'data' => $products,
            'pagination' => [
                'total' => $total,
                'page' => (int)($filters['page'] ?? 1),
                'per_page' => (int)($filters['per_page'] ?? 12),
            ]
        ];
    }

    // ==========================================================
    // SINGLE PRODUCT
    // ==========================================================

    public function findBySlug(string $slug): ?array
    {
        $bindings = [':slug' => $slug];

        $sql =
            $this->baseSelect() .
            $this->baseJoins() .
            $this->baseWhere() .
            " AND p.slug = :slug " .
            " LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return null;
        }

        $productId = (int)$product['id'];

        return [
            ...$this->transformCard($product),
            'gallery'          => $this->getGallery($productId),
            'variants'         => $this->getVariants($productId),
            'bulk'             => $this->getBulkTiers($productId),
            'gift_wrapping'    => $this->getGiftWrapping($productId),
            'expedite'         => $this->getExpedite($productId),
            'related_products' => $this->getRelated($productId, (int)$product['category_id']),
            'vendor_products'  => $this->getVendorProducts($productId, (int)$product['vendor_id']),
            'specifications'   => $this->getSpecifications($product),
            'vendor'           => $this->getVendorInfo((int)$product['vendor_id']),
        ];
    }

    // ==========================================================
    // SPECIFICATIONS — detail-endpoint-only fields, mirrors the
    // website's product show page "Specifications" tab.
    // ==========================================================

    private function getSpecifications(array $product): array
    {
        $brandName = null;

        if (!empty($product['brand_id'])) {
            $stmt = $this->pdo->prepare("SELECT name FROM isk_brands WHERE id = ? LIMIT 1");
            $stmt->execute([(int) $product['brand_id']]);
            $brandName = $stmt->fetchColumn() ?: null;
        }

        return [
            'sku'             => $product['sku'] ?? null,
            'condition'       => $product['condition'] ?? null,
            'condition_notes' => $product['condition_notes'] ?? null,
            'brand'           => $brandName,
            'weight'          => $product['weight'] ?? null,
            'length'          => $product['length'] ?? null,
            'width'           => $product['width'] ?? null,
            'height'          => $product['height'] ?? null,
            'currency'        => $product['currency'] ?? null,
            'source'          => $product['source'] ?? null,
            'is_vat_exempt'   => (bool) ($product['is_vat_exempt'] ?? false),
        ];
    }

    // ==========================================================
    // VENDOR INFO — for the detail endpoint's "Seller Info" tab.
    // ==========================================================

    private function getVendorInfo(int $vendorId): ?array
    {
        if ($vendorId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT business_name, slug, store_id, logo_path, location
            FROM isk_vendors
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$vendorId]);
        $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$vendor) {
            return null;
        }

        // Fetch the store slug from isk_stores
        $storeSlug = null;
        if (!empty($vendor['store_id'])) {
            $stmtStore = $this->pdo->prepare("SELECT slug FROM isk_stores WHERE id = ? LIMIT 1");
            $stmtStore->execute([$vendor['store_id']]);
            $storeSlug = $stmtStore->fetchColumn() ?: null;
        }

        return [
            'name'       => $vendor['business_name'] ?? null,
            'slug'       => $vendor['slug'] ?? null,
            'store_id'   => $vendor['store_id'] ?? null,
            'store_slug' => $storeSlug, // ✅ this is what the app needs
            'logo_url'   => $this->imageUrl($vendor['logo_path'] ?? null),
            'location'   => $vendor['location'] ?? null,
        ];
    }

    // ==========================================================
    // TRANSFORM PRODUCT CARD
    // ==========================================================

    private function transformCard(array $row): array
    {
        return [
            'id'        => (int)($row['id'] ?? 0),
            'name'      => $row['name'] ?? '',
            'slug'      => $row['slug'] ?? '',
            'thumbnail' => $this->imageUrl($row['thumbnail'] ?? null),
            'category'  => [
                'id'   => (int)($row['category_id'] ?? 0),
                'name' => $row['category_name'] ?? null,
                'slug' => $row['category_slug'] ?? null,
            ],
            'type'  => $this->detectType($row),
            'price' => [
                'min'      => (float)($row['display_min_price'] ?? $row['price'] ?? 0),
                'max'      => (float)($row['display_max_price'] ?? $row['price'] ?? 0),
                'currency' => $row['currency'] ?? 'KES',
            ],
            // Description fields — present on detail endpoint (p.*) and needed
            // by the Flutter product detail page to show description below Add to Cart.
            'short_description'    => $row['short_description']    ?? null,
            'detailed_description' => $row['detailed_description'] ?? null,
            // Stock + sale price — were silently dropped here before, so every
            // client (list AND detail) always saw them as missing/null
            // regardless of the real column value.
            // effective_stock_quantity (from baseSelect()'s CASE) is the
            // variant-aware figure; callers that don't go through
            // baseSelect() (getRelated()/getVendorProducts()) fall back
            // to the flat column.
            'stock_quantity' => isset($row['effective_stock_quantity'])
                ? (int) $row['effective_stock_quantity']
                : (isset($row['stock_quantity']) ? (int) $row['stock_quantity'] : null),
            'sale_price'     => isset($row['sale_price']) ? (float) $row['sale_price'] : null,
        ];
    }

    private function detectType(array $row): string
    {
        if (!empty($row['is_variant'])) return 'variant';
        if (!empty($row['is_bulk_enabled'])) return 'bulk';
        return 'simple';
    }

    // ==========================================================
    // QUERY BUILDER
    // ==========================================================

    private function buildList(array $filters): array
    {
        $bindings = [];

        $sql =
            $this->baseSelect() .
            $this->baseJoins() .
            $this->baseWhere() .
            $this->applyFilters($filters, $bindings) .
            $this->applySort($filters) .
            $this->applyPagination($filters, $bindings);

        return compact('sql', 'bindings');
    }

    private function buildCount(array $filters): array
    {
        $bindings = [];

        $sql =
            $this->baseCountSelect() .
            $this->baseJoins() .
            $this->baseWhere() .
            $this->applyFilters($filters, $bindings);

        return compact('sql', 'bindings');
    }

    private function baseSelect(): string
    {
        return "
            SELECT
                p.*,
                c.name AS category_name,
                c.slug AS category_slug,

                vagg.min_variant_price,
                vagg.max_variant_price,

                bagg.min_bulk_price,
                bagg.max_bulk_price,

                COALESCE(vagg.min_variant_price, bagg.min_bulk_price, p.price) AS display_min_price,
                COALESCE(vagg.max_variant_price, bagg.max_bulk_price, p.price) AS display_max_price,

                -- p.stock_quantity is a flat field vendors set once and
                -- rarely keep in sync once a product has variants — the
                -- real availability is the sum of each variant's own
                -- stock. Falls back to the flat column for non-variant
                -- products, which don't have any isk_product_variants rows.
                CASE WHEN p.is_variant = 1
                     THEN COALESCE(sagg.total_variant_stock, 0)
                     ELSE p.stock_quantity
                END AS effective_stock_quantity
        ";
    }

    private function baseCountSelect(): string
    {
        return "SELECT COUNT(DISTINCT p.id) AS total ";
    }

    private function baseJoins(): string
    {
        return "
            FROM isk_products p

            LEFT JOIN isk_product_categories c ON c.id = p.category_id

            LEFT JOIN isk_vendors v ON v.id = p.vendor_id   -- <-- ADD THIS LINE
            LEFT JOIN isk_stores s ON s.id = CAST(v.store_id AS UNSIGNED)

            LEFT JOIN (
                SELECT product_id,
                       MIN(COALESCE(sale_price, price)) AS min_variant_price,
                       MAX(COALESCE(sale_price, price)) AS max_variant_price
                FROM isk_product_variants
                GROUP BY product_id
            ) vagg ON vagg.product_id = p.id

            LEFT JOIN (
                SELECT product_id,
                       MIN(price_per_unit) AS min_bulk_price,
                       MAX(price_per_unit) AS max_bulk_price
                FROM isk_product_bulk_pricing
                GROUP BY product_id
            ) bagg ON bagg.product_id = p.id

            LEFT JOIN (
                SELECT product_id, SUM(stock_quantity) AS total_variant_stock
                FROM isk_product_variants
                GROUP BY product_id
            ) sagg ON sagg.product_id = p.id
        ";
    }

    private function baseWhere(): string
    {
        return "
            WHERE p.is_active = 1
              AND p.is_listed_online = 1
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
        /*
         * is_listed_online = 1 (new column, DEFAULT 1):
         *   Excludes POS-only products that were never pushed to the marketplace.
         *   All existing products default to 1, so this has no impact on current data.
         *
         * COALESCE(..., 'approved'):
         *   The new database (isk_isokoni) has an empty isk_product_approvals table —
         *   no approval records were migrated. Without COALESCE, the subquery returns
         *   NULL for every product → NULL = 'approved' is FALSE → zero products shown.
         *   COALESCE treats a missing record as 'approved' (backward compatible),
         *   while still hiding products with an explicit 'pending' or 'rejected' record.
         */
    }

    private function applyFilters(array $filters, array &$bindings): string
    {
        $sql = "";

        // ----------------------------------
        // SEARCH
        // ----------------------------------

        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE :search1 OR p.slug LIKE :search2 OR p.sku LIKE :search3) ";

            $searchValue = '%' . trim($filters['search']) . '%';

            $bindings[':search1'] = $searchValue;
            $bindings[':search2'] = $searchValue;
            $bindings[':search3'] = $searchValue;
        }

        // ----------------------------------
        // VENDOR
        // ----------------------------------

        if (!empty($filters['vendor_id'])) {
            $sql .= " AND p.vendor_id = :vendor_id ";
            $bindings[':vendor_id'] = (int)$filters['vendor_id'];
        }

        // ----------------------------------
        // CATEGORY
        // ----------------------------------

        if (!empty($filters['category_ids'])) {

            $ids = $filters['category_ids'];
            $placeholders = [];

            foreach ($ids as $i => $id) {
                $key = ":cat_$i";
                $placeholders[] = $key;
                $bindings[$key] = (int)$id;
            }

            $sql .= " AND p.category_id IN (" . implode(',', $placeholders) . ")";
        }

        // ----------------------------------
        // PRICE FILTER
        // ----------------------------------

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $sql .= " AND COALESCE(vagg.min_variant_price, bagg.min_bulk_price, p.price) >= :min_price ";
            $bindings[':min_price'] = (float)$filters['min_price'];
        }

        if (!empty($filters['max_price'])) {
            $sql .= " AND COALESCE(vagg.max_variant_price, bagg.max_bulk_price, p.price) <= :max_price ";
            $bindings[':max_price'] = (float)$filters['max_price'];
        }

        // ----------------------------------
        // COUNTY FILTER (location)
        // ----------------------------------
        // $_GET['county'] can arrive as a plain string ('34' or '34,12')
        // or, when the client sends county[]=34, as an array (['34']).
        // explode() requires a string, so passing it an array threw an
        // uncaught TypeError (TypeError extends Error, not Exception, so
        // the controller's "catch (Exception $e)" never caught it) ->
        // fatal 500 with a generic "unexpected error" message.
        if (!empty($filters['county'])) {

            $rawCounty = $filters['county'];

            $countyIds = is_array($rawCounty)
                ? array_map('intval', $rawCounty)
                : array_map('intval', explode(',', (string)$rawCounty));

            $countyIds = array_values(array_filter($countyIds, fn($id) => $id > 0));

            if (!empty($countyIds)) {
                $placeholders = [];
                foreach ($countyIds as $i => $id) {
                    $key = ":county_$i";
                    $placeholders[] = $key;
                    $bindings[$key] = $id;
                }
                // Filters by the vendor's STORE location, not the vendor's own
                // location — these can differ (e.g. vendor lives in one county,
                // sells out of a store in another).
                $sql .= " AND EXISTS (
                            SELECT 1 FROM isk_counties co
                            WHERE co.id IN (" . implode(',', $placeholders) . ")
                            AND s.location LIKE CONCAT('%', co.name, '%')
                          ) ";
            }
        }

        // ----------------------------------
        // PRODUCT TYPE FILTER
        // ----------------------------------

        if (!empty($filters['type'])) {

            if ($filters['type'] === 'bulk') {
                $sql .= " AND p.is_bulk_enabled = 1 ";
            }

            if ($filters['type'] === 'variant') {
                $sql .= " AND p.is_variant = 1 ";
            }

            if ($filters['type'] === 'simple') {
                $sql .= " AND p.is_variant = 0 AND p.is_bulk_enabled = 0 ";
            }

            // ----------------------------------
            // GIFT WRAPPING PRODUCTS
            // ----------------------------------

            if ($filters['type'] === 'gift_wrapping') {
                $sql .= "
                    AND EXISTS (
                        SELECT 1
                        FROM isk_product_gift_wrapping gw
                        WHERE gw.product_id = p.id
                        AND gw.is_enabled = 1
                    )
                ";
            }

            // ----------------------------------
            // EXPEDITE PRODUCTS
            // ----------------------------------

            if ($filters['type'] === 'expedite') {
                $sql .= "
                    AND EXISTS (
                        SELECT 1
                        FROM isk_expedite_options eo
                        WHERE eo.product_id = p.id
                        AND eo.is_enabled = 1
                    )
                ";
            }
        }

        return $sql;
    }

    private function applySort(array $filters): string
    {
        return " ORDER BY p.created_at DESC ";
    }

    private function applyPagination(array $filters, array &$bindings): string
    {
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(100, max(1, (int)($filters['per_page'] ?? 12)));

        $offset = ($page - 1) * $perPage;

        $bindings[':limit']  = $perPage;
        $bindings[':offset'] = $offset;

        return " LIMIT :limit OFFSET :offset ";
    }

    // ==========================================================
    // HELPERS
    // ==========================================================

    private function getGallery(int $productId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT file_path FROM isk_media
            WHERE product_id = ? AND type = 'image'
        ");
        $stmt->execute([$productId]);

        return array_map(
            // Pass the full stored path — do NOT use basename() here.
            // basename() was stripping the folder structure, causing gallery
            // images to resolve to the wrong URL (uploads/filename.jpg instead
            // of uploads/product-gallery/year/month/filename.jpg).
            fn($path) => $this->imageUrl($path),
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    private function getVariants(int $productId): array
    {
        $variantModel = new ProductVariant($this->pdo);

        return $variantModel->getByProduct($productId);
    }

    // ==========================================================
    // BULK TIERS
    // ==========================================================

    private function getBulkTiers(int $productId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                min_quantity,
                max_quantity,
                price_per_unit
            FROM isk_product_bulk_pricing
            WHERE product_id = ?
            ORDER BY min_quantity ASC
        ");

        $stmt->execute([$productId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(function ($row) {

            return [
                'min_quantity'   => (int)$row['min_quantity'],
                'max_quantity'   => $row['max_quantity'] !== null
                                    ? (int)$row['max_quantity']
                                    : null,
                'price_per_unit' => (float)$row['price_per_unit'],
            ];

        }, $rows);
    }

    private function getGiftWrapping(int $productId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT wrap_price FROM isk_product_gift_wrapping
            WHERE product_id = ? AND is_enabled = 1 LIMIT 1
        ");

        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? [
            'enabled'        => true,
            'price_per_unit' => (float)$row['wrap_price'],
        ] : null;
    }

    private function getExpedite(int $productId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT available_times, extra_fee
            FROM isk_expedite_options
            WHERE product_id = ? AND is_enabled = 1 LIMIT 1
        ");

        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        return [
            'enabled'         => true,
            'available_times' => $this->safeJsonDecode($row['available_times']),
            'extra_fee'       => $this->safeJsonDecode($row['extra_fee']),
        ];
    }

    /**
     * Matches Expedite::safeJsonDecode() — a malformed/NULL JSON column
     * (e.g. an empty string, or literal 'null') previously made
     * json_decode() return null, which downstream code assumed was
     * always an array. Note this can't fully resolve the {} vs []
     * ambiguity (PHP's json_decode(..., true) collapses both empty JSON
     * objects and empty JSON arrays to the same empty PHP array) — the
     * Flutter side guards against that separately.
     */
    private function safeJsonDecode(?string $json): array
    {
        if (!$json) {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function getRelated(int $productId, int $categoryId): array
    {
        // Was missing the is_listed_online + approval-status checks that
        // baseWhere() (the single-product lookup) enforces — a product
        // that's is_active=1 but still pending re-approval (e.g. after a
        // vendor edit) or unlisted could show up here, then 404 the
        // moment the customer tapped into it via findBySlug().
        $stmt = $this->pdo->prepare("
            SELECT
                p.*,
                c.name AS category_name,
                c.slug AS category_slug,
                p.price AS display_min_price,
                p.price AS display_max_price,
                CASE WHEN p.is_variant = 1
                     THEN COALESCE(sagg.total_variant_stock, 0)
                     ELSE p.stock_quantity
                END AS effective_stock_quantity
            FROM isk_products p
            LEFT JOIN isk_product_categories c ON c.id = p.category_id
            LEFT JOIN (
                SELECT product_id, SUM(stock_quantity) AS total_variant_stock
                FROM isk_product_variants
                GROUP BY product_id
            ) sagg ON sagg.product_id = p.id
            WHERE p.category_id = ?
              AND p.id != ?
              AND p.is_active = 1
              AND p.is_listed_online = 1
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
            ORDER BY p.created_at DESC
            LIMIT 4
        ");

        $stmt->execute([$categoryId, $productId]);

        return array_map(fn($row) => $this->transformCard($row), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function getVendorProducts(int $productId, int $vendorId): array
    {
        // Same fix as getRelated() above — see that comment.
        $stmt = $this->pdo->prepare("
            SELECT
                p.*,
                c.name AS category_name,
                c.slug AS category_slug,
                p.price AS display_min_price,
                p.price AS display_max_price,
                CASE WHEN p.is_variant = 1
                     THEN COALESCE(sagg.total_variant_stock, 0)
                     ELSE p.stock_quantity
                END AS effective_stock_quantity
            FROM isk_products p
            LEFT JOIN isk_product_categories c ON c.id = p.category_id
            LEFT JOIN (
                SELECT product_id, SUM(stock_quantity) AS total_variant_stock
                FROM isk_product_variants
                GROUP BY product_id
            ) sagg ON sagg.product_id = p.id
            WHERE p.vendor_id = ?
              AND p.id != ?
              AND p.is_active = 1
              AND p.is_listed_online = 1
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
            ORDER BY p.created_at DESC
            LIMIT 4
        ");

        $stmt->execute([$vendorId, $productId]);

        return array_map(fn($row) => $this->transformCard($row), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    // ==========================================================
    // IMAGE URL BUILDER
    // ==========================================================

    /**
     * Build a full image URL from a stored path.
     *
     * Matches the normalization logic used in the Laravel website template
     * (home.blade.php auction section):
     *
     *   $normalizedThumb = !str_starts_with($rawThumb, 'uploads/')
     *       ? 'uploads/products/images/' . $rawThumb   ← old plain filename
     *       : $rawThumb;                                ← new path already has uploads/
     *
     * Storage patterns in isk_products.thumbnail / isk_media.file_path:
     *
     *   Legacy (old PHP site):
     *     'product.jpg'
     *     → file lives at: public/uploads/products/images/product.jpg
     *     → URL:           https://isokoni.com/uploads/products/images/product.jpg
     *
     *   New uploads (UploadService):
     *     '/uploads/product-gallery/2026/05/abc.jpg'  (leading slash)
     *     'uploads/products/images/2026/05/abc.jpg'   (no leading slash)
     *     → URL: https://isokoni.com/uploads/...
     *
     * Rules applied in order:
     *   1. null / empty  → placeholder
     *   2. starts with 'http'  → already a full URL, return as-is
     *   3. strip leading '/'
     *   4. starts with 'uploads/'  → use directly
     *   5. otherwise (plain filename, no path)  → prepend uploads/products/images/
     */
    private function imageUrl(?string $filename): string
    {
        if (! $filename || trim($filename) === '') {
            return image_url('/uploads/product-placeholder.jpg');
        }

        // Already a full URL — pass straight through
        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) {
            return $filename;
        }

        // Normalise: strip any leading slash so we can inspect the path cleanly
        $clean = ltrim($filename, '/');

        // Path already includes uploads/ prefix (new uploads or correctly stored paths)
        // e.g. 'uploads/products/images/2026/05/abc.jpg'
        //      'uploads/product-gallery/2026/05/abc.jpg'
        if (str_starts_with($clean, 'uploads/')) {
            return image_url('/' . $clean);
        }

        // Plain filename only — legacy data stored without folder path.
        // The Laravel website template normalises these to uploads/products/images/.
        // e.g. 'my-product-photo.jpg' → uploads/products/images/my-product-photo.jpg
        return image_url('/uploads/products/images/' . $clean);
    }

    // ==========================================================
    // FIND BY ID AND VENDOR
    // ==========================================================

    /**
     * Find a product by its ID that belongs to the given vendor (user_id).
     *
     * Called by VendorProductController::show() to serve the vendor's
     * own product detail page in the Flutter seller app.
     *
     * Security: requires BOTH product ID and vendor's user ID — a vendor
     * cannot access another vendor's product even if they know the ID.
     *
     * Returns null if:
     *   - Product does not exist
     *   - Product belongs to a different vendor
     */
    public function findByIdAndVendor(int $productId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                p.id,
                p.name,
                p.slug,
                p.description,
                p.price,
                p.compare_price,
                p.cost_price,
                p.stock_quantity,
                p.sku,
                p.barcode,
                p.unit,
                p.product_type,
                p.is_active,
                p.is_listed_online,
                p.is_pos_only,
                p.is_variant,
                p.is_bulk_enabled,
                p.low_stock_threshold,
                p.vendor_id,
                p.thumbnail,
                p.images,
                p.created_at,
                p.updated_at,
                c.name  AS category_name,
                c.id    AS category_id,
                c.slug  AS category_slug,
                COALESCE(
                    (
                        SELECT a.status
                        FROM isk_product_approvals a
                        WHERE a.product_id = p.id
                        ORDER BY a.created_at DESC
                        LIMIT 1
                    ),
                    'pending'
                ) AS approval_status
            FROM isk_products p
            LEFT JOIN isk_product_categories c ON c.id = p.category_id
            WHERE p.id = ? AND p.vendor_id = ?
            LIMIT 1
        ");

        $stmt->execute([$productId, $userId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return null;
        }

        // Build full thumbnail URL using the same normalization as the rest of the model
        $product['thumbnail_url'] = $this->imageUrl($product['thumbnail'] ?? null);

        // Decode images JSON array (stored as JSON string in DB)
        $images = $product['images'] ?? '[]';
        $product['images'] = is_string($images)
            ? (json_decode($images, true) ?? [])
            : ($images ?? []);

        // Build gallery URLs for each stored image path
        $product['gallery'] = array_map(
            fn($img) => $this->imageUrl($img),
            $product['images']
        );

        return $product;
    }
}