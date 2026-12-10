<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\VendorProduct;
use Isokoni\Api\Models\ProductVariant;
use Isokoni\Api\Core\Services\UploadService;
use Core\Services\NotificationEmailService;
use Core\Services\CurrencyConversionService;

/**
 * --------------------------------------------------------------------------
 * VendorProductController
 * --------------------------------------------------------------------------
 *
 * Product CRUD for vendors. All routes require vendor middleware.
 *
 * Routes:
 *   GET  /api/v2/vendor/products                → index()          list
 *   POST /api/v2/vendor/products                → store()          create
 *   GET  /api/v2/vendor/products/{id}           → show()           detail
 *   POST /api/v2/vendor/products/{id}           → update()         edit
 *   POST /api/v2/vendor/products/{id}/delete    → destroy()        hard delete
 *   POST /api/v2/vendor/products/{id}/images    → uploadImages()   gallery
 *   GET  /api/v2/vendor/products/{id}/approval  → approvalStatus() check status
 *
 * Product Approval Flow:
 *   - create() → product is_active = 0 → isk_product_approvals status = 'pending'
 *   - Admin approves on website → is_active = 1, approval status = 'approved'
 *   - update() → approval status resets to 'pending' (requires re-approval)
 *   - destroy() → real row deletion (VendorProduct::hardDelete()), matching
 *     the website. Blocked with a friendly message if the product has real
 *     order/auction history. Use VendorProductStatusController::toggle()
 *     to deactivate a product instead of removing it.
 *
 * Plan Limit:
 *   - Vendors on plan with product_limit > 0 cannot exceed it
 *   - Enforced at activation time only (VendorProductStatusController),
 *     matching the website — creation itself is never blocked, since new
 *     products always start is_active=0.
 *
 * Bulk Pricing:
 *   - Gated by Vendor::planAllowsBulkPricing() — a vendor whose plan
 *     doesn't allow it gets a 403 on store()/update() if is_bulk_enabled
 *     is set.
 *
 * Related Models:  Vendor.php, VendorProduct.php
 * Related Tables:  isk_products, isk_product_approvals, isk_media, isk_vendors,
 *                   isk_product_attributes, isk_product_attribute_values,
 *                   isk_product_variants, isk_product_variant_attributes,
 *                   isk_product_bulk_pricing
 *
 */
class VendorProductController
{
    private PDO $pdo;
    private Vendor $vendor;
    private VendorProduct $product;
    private User $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->vendor  = new Vendor($pdo);
        $this->product = new VendorProduct($pdo);
        $this->user    = new User($pdo);
    }

    // ==========================================================
    // LIST PRODUCTS
    // GET /vendor/products  [vendor]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'status'   => 'nullable|in:active,inactive',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            $result = $this->product->getList($vendorId, [
                'status'   => $query['status']   ?? null,
                'search'   => $query['search']   ?? null,
                'category' => $query['category'] ?? null,
                'page'     => $query['page']     ?? 1,
                'per_page' => $query['per_page'] ?? 12,
            ]);

            return Response::paginated($result, 'Products fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch products.');
        }
    }

    // ==========================================================
    // SINGLE PRODUCT DETAIL
    // GET /vendor/products/{id}  [vendor]
    // ==========================================================

    public function show(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            // ── Direct safe query (no joins to potentially-missing tables) ──
            $stmt = $this->pdo->prepare("
                SELECT
                    p.id, p.name, p.slug, p.detailed_description AS description, p.short_description, p.price,
                    p.stock_quantity, p.is_active, p.thumbnail, p.currency,
                    p.sku, p.sale_price, p.category_id, p.brand_id, p.label_id, p.vendor_id, p.created_at,
                    p.is_variant, p.is_bulk_enabled,
                    p.weight, p.length, p.width, p.height,
                    p.source, p.`condition`, p.condition_notes
                FROM isk_products p
                WHERE p.id = ? AND p.vendor_id = ?
                LIMIT 1
            ");
            $stmt->execute([$productId, $vendorId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$row) {
                return Response::notFound('Product not found.');
            }

            // Category name — safe separate query
            $categoryName = null;
            try {
                $catStmt = $this->pdo->prepare(
                    "SELECT name FROM isk_product_categories WHERE id = ? LIMIT 1"
                );
                $catStmt->execute([$row['category_id']]);
                $cat = $catStmt->fetch(\PDO::FETCH_ASSOC);
                $categoryName = $cat['name'] ?? null;
            } catch (\Throwable $e) {}

            // Brand name — safe separate query
            $brandName = null;
            if (!empty($row['brand_id'])) {
                try {
                    $brandStmt = $this->pdo->prepare(
                        "SELECT name FROM isk_brands WHERE id = ? LIMIT 1"
                    );
                    $brandStmt->execute([$row['brand_id']]);
                    $brand = $brandStmt->fetch(\PDO::FETCH_ASSOC);
                    $brandName = $brand['name'] ?? null;
                } catch (\Throwable $e) {}
            }

            // Approval status — safe separate query
            $approvalStatus = 'pending';
            try {
                $approvalStmt = $this->pdo->prepare(
                    "SELECT status FROM isk_product_approvals WHERE product_id = ? ORDER BY id DESC LIMIT 1"
                );
                $approvalStmt->execute([$productId]);
                $approval = $approvalStmt->fetch(\PDO::FETCH_ASSOC);
                $approvalStatus = $approval['status'] ?? 'pending';
            } catch (\Throwable $e) {}

            // Variants — safe separate query, only meaningful when is_variant
            $variants = [];
            if (!empty($row['is_variant'])) {
                try {
                    $variants = (new ProductVariant($this->pdo))->getByProduct($productId);
                } catch (\Throwable $e) {}
            }

            // p.stock_quantity is a flat field vendors set once and rarely
            // keep in sync once a product has variants — real availability
            // is the sum of each variant's own stock (same rule as
            // getList()/findByIdAndVendor()). This endpoint fetches
            // $variants separately above, so reuse it instead of a second query.
            $effectiveStock = !empty($row['is_variant'])
                ? array_sum(array_column($variants, 'stock_quantity'))
                : (int) $row['stock_quantity'];

            // Bulk pricing tiers — safe separate query, only meaningful when is_bulk_enabled
            $bulkPricing = [];
            if (!empty($row['is_bulk_enabled'])) {
                try {
                    $bulkStmt = $this->pdo->prepare("
                        SELECT id, min_quantity, max_quantity, price_per_unit, label
                        FROM isk_product_bulk_pricing
                        WHERE product_id = ?
                        ORDER BY min_quantity ASC
                    ");
                    $bulkStmt->execute([$productId]);
                    $bulkPricing = array_map(fn($t) => [
                        'id'             => (int) $t['id'],
                        'min_quantity'   => (int) $t['min_quantity'],
                        'max_quantity'   => $t['max_quantity'] !== null ? (int) $t['max_quantity'] : null,
                        'price_per_unit' => (float) $t['price_per_unit'],
                        'label'          => $t['label'],
                    ], $bulkStmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
                } catch (\Throwable $e) {}
            }

            // Variant/bulk products don't have one flat price — reuse the
            // arrays already fetched above instead of a separate query.
            $minPrice = null;
            $maxPrice = null;
            if (!empty($row['is_variant']) && !empty($variants)) {
                $variantPrices = array_map(
                    fn($v) => $v['sale_price'] ?? $v['price'],
                    $variants
                );
                $minPrice = min($variantPrices);
                $maxPrice = max($variantPrices);
            } elseif (!empty($row['is_bulk_enabled']) && !empty($bulkPricing)) {
                $tierPrices = array_column($bulkPricing, 'price_per_unit');
                $minPrice = min($tierPrices);
                $maxPrice = max($tierPrices);
            }

            // Thumbnail URL — use the same canonical image_url() helper
            // Product::imageUrl() and VendorProduct::normalizeThumbnailPath()
            // both use. This previously reconstructed the URL by hand with
            // getenv('APP_URL'), which (a) returns empty in this environment
            // since Dotenv populates $_ENV/$_SERVER but not the process env
            // getenv() reads, silently producing a host-less relative URL,
            // and (b) even when set, APP_URL is the API's own base
            // (https://isokoni.com/api) — the wrong host for public assets,
            // which live under ASSET_URL (https://isokoni.com/public).
            $thumbnail = null;
            if (!empty($row['thumbnail'])) {
                $clean = ltrim((string) $row['thumbnail'], '/');
                if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
                    $thumbnail = $clean;
                } elseif (str_starts_with($clean, 'uploads/')) {
                    $thumbnail = image_url('/' . $clean);
                } else {
                    $thumbnail = image_url('/uploads/products/images/' . $clean);
                }
            }

            // Gallery images — previously hardcoded to [], so additional
            // photos beyond the thumbnail never appeared in the edit
            // form. Same safe try/catch as VendorProduct::findByIdAndVendor()
            // in case isk_media doesn't exist in an older environment.
            $gallery = [];
            try {
                $galleryStmt = $this->pdo->prepare(
                    "SELECT id, file_path, type FROM isk_media WHERE product_id = ? ORDER BY id ASC"
                );
                $galleryStmt->execute([$productId]);
                foreach ($galleryStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $img) {
                    $imgClean = ltrim((string) $img['file_path'], '/');
                    $imgUrl = (str_starts_with($imgClean, 'http://') || str_starts_with($imgClean, 'https://'))
                        ? $imgClean
                        : rtrim(getenv('APP_URL') ?: '', '/') . '/'
                            . (str_starts_with($imgClean, 'uploads/') ? $imgClean : 'uploads/products/images/' . $imgClean);
                    $gallery[] = [
                        'id'   => (int) $img['id'],
                        'url'  => $imgUrl,
                        'type' => $img['type'],
                    ];
                }
            } catch (\Throwable $e) {}

            $product = [
                'id'              => (int)    $row['id'],
                'name'            => (string) $row['name'],
                'sku'             => (string) ($row['sku'] ?? ''),
                'description'     => $row['description'] ?? null,
                'short_description' => $row['short_description'] ?? null,
                'price'           => (float)  $row['price'],
                'min_price'       => $minPrice !== null ? (float) $minPrice : null,
                'max_price'       => $maxPrice !== null ? (float) $maxPrice : null,
                // Entry-time currency, for display only — price above is
                // always the converted KES value (see preparePricingPayload()).
                'currency'        => $row['currency'] ?? 'KES',
                'stock_quantity'  => (int)    $effectiveStock,
                'is_active'       => (bool)   $row['is_active'],
                'is_variant'      => (bool)   ($row['is_variant'] ?? false),
                'is_bulk_enabled' => (bool)   ($row['is_bulk_enabled'] ?? false),
                'variants'        => $variants,
                'bulk_pricing'    => $bulkPricing,
                'thumbnail'       => $thumbnail,
                'thumbnail_url'   => $thumbnail,
                'category_id'     => (int)    ($row['category_id'] ?? 0),
                'category_name'   => $categoryName,
                'brand_id'        => $row['brand_id'] !== null ? (int) $row['brand_id'] : null,
                'brand_name'      => $brandName,
                'label_id'        => $row['label_id'] !== null ? (int) $row['label_id'] : null,
                'weight'          => $row['weight'] !== null ? (float) $row['weight'] : null,
                'length'          => $row['length'] !== null ? (float) $row['length'] : null,
                'width'           => $row['width'] !== null ? (float) $row['width'] : null,
                'height'          => $row['height'] !== null ? (float) $row['height'] : null,
                'source'          => $row['source'] ?? 'local',
                'condition'       => $row['condition'] ?? 'new',
                'condition_notes' => $row['condition_notes'] ?? null,
                'approval_status' => $approvalStatus,
                'gallery'         => $gallery,
                'created_at'      => $row['created_at'],
            ];

            return Response::success('Product fetched successfully.', $product);

        } catch (\Exception $e) {
            return Response::serverError('Failed to fetch product: ' . $e->getMessage());
        }
    }


    // ==========================================================
    // CREATE PRODUCT
    // POST /vendor/products  [vendor]
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'name'           => 'required|min:3|max:255',
                'price'          => 'required|numeric',
                'category_id'    => 'required|integer',
                'stock_quantity' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            // Note: no plan-limit check here, matching the website — new
            // products always start is_active=0, so the plan cap only
            // matters at activation time (VendorProductStatusController).

            $data = [
                'name'              => trim($body['name']),
                'description'       => $body['description']       ?? null,
                'short_description' => $body['short_description'] ?? null,
                'price'             => (float) $body['price'],
                'sale_price'        => isset($body['sale_price']) ? (float) $body['sale_price'] : null,
                'stock_quantity'    => (int) ($body['stock_quantity'] ?? 0),
                'category_id'       => (int) $body['category_id'],
                'brand_id'          => !empty($body['brand_id']) ? (int) $body['brand_id'] : null,
                'label_id'          => !empty($body['label_id']) ? (int) $body['label_id'] : null,
                'weight'            => isset($body['weight']) ? (float) $body['weight'] : null,
                'length'            => isset($body['length']) ? (float) $body['length'] : null,
                'width'             => isset($body['width']) ? (float) $body['width'] : null,
                'height'            => isset($body['height']) ? (float) $body['height'] : null,
                'source'            => in_array($body['source'] ?? null, ['local', 'aliexpress'], true)
                    ? $body['source'] : 'local',
                'condition'         => in_array($body['condition'] ?? null, ['new', 'used', 'refurbished'], true)
                    ? $body['condition'] : 'new',
                'condition_notes'   => $body['condition_notes'] ?? null,
            ];

            $error = $this->preparePricingPayload($body, $userId, $data);
            if ($error !== null) {
                return $error;
            }

            $productId = $this->product->create($vendorId, $data);

            $this->notifyProductSubmitted($userId, $productId, trim($body['name']));

            return Response::success(
                'Product created successfully. It will be visible after admin approval.',
                ['product_id' => $productId],
                null, 201
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // UPDATE PRODUCT
    // POST /vendor/products/{id}  [vendor]
    // ==========================================================

    public function update(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);
            $body      = $request['body'] ?? [];

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            $validation = Validator::validate($body, [
                'name'        => 'required|min:3|max:255',
                'price'       => 'required|numeric',
                'category_id' => 'required|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            // The update SQL always writes every one of these columns (no
            // partial-column UPDATE support), so a request that simply
            // doesn't include one of these keys — e.g. the app's edit form
            // omits any field left blank — would silently null out an
            // existing value. Fall back to the current DB value for any
            // key absent from the request, so "not sent" means "leave
            // unchanged", not "clear it". Confirmed live for description;
            // same risk applied to every optional field below.
            $existingStmt = $this->pdo->prepare(
                "SELECT detailed_description, short_description, sale_price, brand_id, label_id,
                        weight, length, width, height, condition_notes
                 FROM isk_products WHERE id = ? AND vendor_id = ?"
            );
            $existingStmt->execute([$productId, $vendorId]);
            $existingRow = $existingStmt->fetch(\PDO::FETCH_ASSOC) ?: [];

            $fallback = fn(string $key) => array_key_exists($key, $body) ? $body[$key] : ($existingRow[$key] ?? null);

            $rawSalePrice = $fallback('sale_price');
            $rawBrandId   = $fallback('brand_id');
            $rawLabelId   = $fallback('label_id');
            $rawWeight    = $fallback('weight');
            $rawLength    = $fallback('length');
            $rawWidth     = $fallback('width');
            $rawHeight    = $fallback('height');

            $data = [
                'name'              => trim($body['name']),
                'description'       => $body['description']       ?? ($existingRow['detailed_description'] ?? null),
                'short_description' => $body['short_description'] ?? ($existingRow['short_description'] ?? null),
                'price'             => (float) $body['price'],
                'sale_price'        => $rawSalePrice !== null && $rawSalePrice !== '' ? (float) $rawSalePrice : null,
                'stock_quantity'    => (int) ($body['stock_quantity'] ?? 0),
                'category_id'       => (int) $body['category_id'],
                'brand_id'          => !empty($rawBrandId) ? (int) $rawBrandId : null,
                'label_id'          => !empty($rawLabelId) ? (int) $rawLabelId : null,
                'weight'            => $rawWeight !== null && $rawWeight !== '' ? (float) $rawWeight : null,
                'length'            => $rawLength !== null && $rawLength !== '' ? (float) $rawLength : null,
                'width'             => $rawWidth  !== null && $rawWidth  !== '' ? (float) $rawWidth  : null,
                'height'            => $rawHeight !== null && $rawHeight !== '' ? (float) $rawHeight : null,
                'source'            => in_array($body['source'] ?? null, ['local', 'aliexpress'], true)
                    ? $body['source'] : 'local',
                'condition'         => in_array($body['condition'] ?? null, ['new', 'used', 'refurbished'], true)
                    ? $body['condition'] : 'new',
                'condition_notes'   => $fallback('condition_notes'),
            ];

            $error = $this->preparePricingPayload($body, $userId, $data);
            if ($error !== null) {
                return $error;
            }

            $updated = $this->product->update($productId, $vendorId, $data);

            if (!$updated) {
                return Response::notFound('Product not found or update failed.');
            }

            $this->notifyProductSubmitted($userId, $productId, trim($body['name']));

            return Response::success('Product updated. Changes require re-approval before going live.');

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // DEACTIVATE PRODUCT
    // POST /vendor/products/{id}/delete  [vendor]
    // ==========================================================

    public function destroy(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            $existing = $this->product->findByIdAndVendor($productId, $vendorId);
            if (!$existing) {
                return Response::notFound('Product not found.');
            }

            // Real deletion, matching the website's Seller\ProductController
            // ::destroy() ($product->delete()) — the endpoint's own name
            // ("delete") previously only ever deactivated the product.
            try {
                $result = $this->product->hardDelete($productId, $vendorId);
            } catch (\Exception $e) {
                // Product has real order/auction history (FK RESTRICT, or
                // one of the two POS tables checked manually) — friendly
                // message instead of a raw SQL error.
                return Response::badRequest($e->getMessage());
            }

            if (!$result) {
                return Response::notFound('Product not found.');
            }

            // Best-effort — a missing/already-gone file must never block
            // the response, the DB row is already deleted.
            if (!empty($existing['thumbnail'])) {
                try {
                    (new UploadService())->delete($existing['thumbnail']);
                } catch (\Throwable $e) {}
            }

            $this->notifyProductDeleted($userId, $productId, $existing['name'] ?? '');

            return Response::success('Product deleted successfully.');

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // UPLOAD GALLERY IMAGES
    // POST /vendor/products/{id}/images  [vendor]
    // ==========================================================

    public function uploadImages(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            // Verify ownership
            $product = $this->product->findByIdAndVendor($productId, $vendorId);
            if (!$product) {
                return Response::forbidden('Product not found or access denied.');
            }

            if (empty($_FILES['images'])) {
                return Response::badRequest('No images uploaded. Send as multipart field: images[]');
            }

            $uploader = new UploadService();
            $uploaded = [];
            $errors   = [];
            $needsThumbnail = empty($product['thumbnail']);

            // Handle multiple file uploads (images[])
            $files = $_FILES['images'];

            // Normalize single vs multiple file upload
            if (!is_array($files['name'])) {
                $files = [
                    'name'     => [$files['name']],
                    'type'     => [$files['type']],
                    'tmp_name' => [$files['tmp_name']],
                    'error'    => [$files['error']],
                    'size'     => [$files['size']],
                ];
            }

            foreach ($files['name'] as $i => $name) {
                $file = [
                    'name'     => $name,
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];

                // upload() returns ['success', 'path', 'error']. Flat
                // storage (no year/month split) so this lands in the
                // exact same directory the website's own uploader uses:
                // uploads/products/images/{filename} — previously this
                // used a separate 'product-gallery' folder with a
                // year/month split the website has never used.
                $result = $uploader->upload($file, 'products/images', null, true);

                if ($result['success']) {
                    // First image, when the product has no thumbnail yet,
                    // becomes the thumbnail instead of a gallery entry —
                    // matches the app's flow of uploading exactly one file
                    // right after create/update as the product's photo.
                    if ($needsThumbnail) {
                        // Store the path exactly as UploadService returned it
                        // (including the uploads/ prefix) — both read paths
                        // (VendorProduct::normalizeThumbnailPath() and this
                        // controller's own show()) only treat a value as
                        // "already has its folder path" when it starts with
                        // uploads/; stripping that prefix here made every
                        // freshly uploaded thumbnail get its folder segment
                        // duplicated on read (.../products/images/products/
                        // images/...), while legacy thumbnails (stored with
                        // the prefix already) displayed fine.
                        $thumbPath = ltrim($result['path'], '/');
                        $this->product->setThumbnail($productId, $thumbPath);
                        $uploaded[] = [
                            'media_id' => null,
                            'url'      => image_url($result['path']),
                            'is_thumbnail' => true,
                        ];
                        $needsThumbnail = false;
                        continue;
                    }

                    $mediaId    = $this->product->addGalleryImage($productId, $result['path']);
                    $uploaded[] = [
                        'media_id' => $mediaId,
                        'url'      => image_url($result['path']),
                    ];
                } else {
                    $errors[] = $result['error'] ?? "Failed to upload: {$name}";
                }
            }

            return Response::success(
                count($uploaded) . ' image(s) uploaded successfully.',
                [
                    'uploaded' => $uploaded,
                    'errors'   => $errors,
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // APPROVAL STATUS
    // GET /vendor/products/{id}/approval  [vendor]
    // ==========================================================

    public function approvalStatus(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) {
                return Response::badRequest('Invalid product ID.');
            }

            $vendorId = $this->resolveVendorId($userId);
            if ($vendorId === null) {
                return Response::forbidden('No vendor profile found for this account.');
            }

            $status = $this->product->getApprovalStatus($productId, $vendorId);

            if ($status === null) {
                return Response::notFound('Product not found or no approval record.');
            }

            return Response::success('Approval status fetched.', $status);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch approval status.');
        }
    }

    // ==========================================================
    // FORM SUPPORT — CATEGORIES
    // GET /vendor/form/categories  [vendor]
    // Flat list of all product categories for the Add/Edit Product dropdown.
    // ==========================================================

    public function formCategories(array $request): string
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, parent_id
                FROM isk_product_categories
                ORDER BY parent_id ASC, name ASC
            ");
            $stmt->execute();
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $categories = array_map(fn($r) => [
                'id'        => (int) $r['id'],
                'name'      => $r['name'],
                'parent_id' => $r['parent_id'] ? (int) $r['parent_id'] : null,
            ], $rows);

            return Response::success('Categories fetched.', $categories);
        } catch (\Exception $e) {
            return Response::serverError('Failed to fetch categories.');
        }
    }

    // ==========================================================
    // FORM SUPPORT — BRANDS
    // GET /vendor/form/brands  [vendor]
    // All active brands for the Add/Edit Product dropdown.
    // ==========================================================

    public function formBrands(array $request): string
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name
                FROM isk_brands
                ORDER BY name ASC
            ");
            $stmt->execute();
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $brands = array_map(fn($r) => [
                'id'   => (int) $r['id'],
                'name' => $r['name'],
            ], $rows);

            return Response::success('Brands fetched.', $brands);
        } catch (\Exception $e) {
            return Response::serverError('Failed to fetch brands.');
        }
    }

    // ==========================================================
    // FORM SUPPORT — LABELS
    // GET /vendor/form/labels  [vendor]
    // All active labels for the Add/Edit Product dropdown.
    // ==========================================================

    public function formLabels(array $request): string
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name
                FROM isk_product_labels
                ORDER BY name ASC
            ");
            $stmt->execute();
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $labels = array_map(fn($r) => [
                'id'   => (int) $r['id'],
                'name' => $r['name'],
            ], $rows);

            return Response::success('Labels fetched.', $labels);
        } catch (\Exception $e) {
            return Response::serverError('Failed to fetch labels.');
        }
    }

    // ==========================================================
    // GENERATE SKU (product or variant) — used both to auto-fill a
    // new product/variant's SKU and for the "Regenerate" button.
    // GET /vendor/products/sku/generate?type=product
    // GET /vendor/products/sku/generate?type=variant&parent_sku=ISK-00111005&seq=1
    // ==========================================================

    public function generateSku(array $request): string
    {
        try {
            $query = $request['query'] ?? [];
            $type  = $query['type'] ?? 'product';

            if ($type === 'variant') {
                $parentSku = trim((string) ($query['parent_sku'] ?? ''));
                $seq       = (int) ($query['seq'] ?? 1);
                $sku = $this->product->generateVariantSku($parentSku, $seq);
            } else {
                $sku = $this->product->generateSku();
            }

            return Response::success('SKU generated.', ['sku' => $sku]);
        } catch (\Exception $e) {
            return Response::serverError('Failed to generate SKU.');
        }
    }

    // ==========================================================
    // RESOLVE isk_vendors.id FROM THE JWT'S RAW isk_users.id
    // isk_products.vendor_id = isk_vendors.id, never isk_users.id —
    // every VendorProduct model call below must be scoped by this,
    // not the raw auth id.
    // ==========================================================

    private function resolveVendorId(int $userId): ?int
    {
        $vendor = $this->vendor->findByUserId($userId);
        return $vendor ? (int) $vendor['id'] : null;
    }

    // ==========================================================
    // PREPARE PRICING PAYLOAD — currency conversion, variant/bulk
    // mutual-exclusion, bulk-pricing plan gate, and variant/bulk-tier
    // shape normalization, shared by store() and update().
    //
    // Mutates $data (adds/converts price, sale_price, is_variant,
    // is_bulk_enabled, and — when applicable — attributes/variants or
    // bulk_tiers). Returns null on success, or a ready-to-return
    // Response JSON string on validation/permission failure.
    // ==========================================================

    private function preparePricingPayload(array $body, int $userId, array &$data): ?string
    {
        $isVariant = !empty($body['is_variant']);
        $isBulk    = !empty($body['is_bulk_enabled']);

        if ($isVariant && $isBulk) {
            return Response::validationError(
                'A product cannot be both a variant product and bulk-priced at the same time.',
                ['is_variant', 'is_bulk_enabled']
            );
        }

        $currency  = strtoupper(trim((string) ($body['currency'] ?? 'KES')));
        $converter = new CurrencyConversionService($this->pdo);

        // Stored purely for display — so the vendor dashboard can label a
        // product's price with the currency it was actually entered in
        // instead of leaving the vendor to guess. price/sale_price are
        // still always converted to and stored in KES below; unchanged.
        $data['currency'] = $currency;

        $data['price'] = $converter->toBase((float) $data['price'], $currency);
        if ($data['sale_price'] !== null) {
            $data['sale_price'] = $converter->toBase((float) $data['sale_price'], $currency);
        }

        $data['is_variant']      = $isVariant;
        $data['is_bulk_enabled'] = $isBulk;

        if ($isVariant) {
            $attributes = $body['attributes'] ?? [];
            $variants   = $body['variants']   ?? [];

            if (empty($attributes) || empty($variants)) {
                return Response::validationError(
                    'Variant products require at least one attribute and one variant.',
                    ['attributes', 'variants']
                );
            }

            foreach ($variants as $v) {
                if (!isset($v['price']) || (float) $v['price'] <= 0) {
                    return Response::validationError(
                        'Each variant requires a price greater than 0.',
                        ['variants']
                    );
                }
            }

            foreach ($variants as &$v) {
                $v['price'] = $converter->toBase((float) $v['price'], $currency);
                if (isset($v['sale_price']) && $v['sale_price'] !== null && $v['sale_price'] !== '') {
                    $v['sale_price'] = $converter->toBase((float) $v['sale_price'], $currency);
                }
            }
            unset($v);

            $data['attributes'] = $attributes;
            $data['variants']   = $variants;
        }

        if ($isBulk) {
            if (!$this->vendor->planAllowsBulkPricing($userId)) {
                return Response::forbidden(
                    'Your current plan does not allow bulk pricing. Please upgrade to enable this feature.'
                );
            }

            $bulkMin   = $body['bulk_min']   ?? [];
            $bulkMax   = $body['bulk_max']   ?? [];
            $bulkPrice = $body['bulk_price'] ?? [];
            $tiers     = [];

            foreach ($bulkMin as $i => $min) {
                $price = $bulkPrice[$i] ?? null;
                if ($min === null || $min === '' || $price === null || $price === '') {
                    continue;
                }
                $tiers[] = [
                    'min'   => $min,
                    'max'   => $bulkMax[$i] ?? null,
                    'price' => $converter->toBase((float) $price, $currency),
                ];
            }

            $data['bulk_tiers'] = $tiers;
        }

        return null;
    }

    // ==========================================================
    // SIDE EFFECTS — never allowed to break the main request
    // ==========================================================

    private function notifyProductSubmitted(int $userId, int $productId, string $productName): void
    {
        try {
            $user          = $this->user->findById($userId) ?? [];
            $vendorProfile = $this->vendor->findByUserId($userId) ?? [];
            $vendorForEmail = array_merge($vendorProfile, [
                'email'      => $user['email']      ?? ($vendorProfile['email'] ?? ''),
                'first_name' => $user['first_name']  ?? ($vendorProfile['business_name'] ?? 'Vendor'),
            ]);

            (new NotificationEmailService())->productSubmitted(
                $vendorForEmail,
                ['id' => $productId, 'name' => $productName]
            );
        } catch (Throwable $e) {}
    }

    private function notifyProductDeleted(int $userId, int $productId, string $productName): void
    {
        try {
            $user          = $this->user->findById($userId) ?? [];
            $vendorProfile = $this->vendor->findByUserId($userId) ?? [];
            $vendorForEmail = array_merge($vendorProfile, [
                'email'      => $user['email']      ?? ($vendorProfile['email'] ?? ''),
                'first_name' => $user['first_name']  ?? ($vendorProfile['business_name'] ?? 'Vendor'),
            ]);

            (new NotificationEmailService())->productDeleted(
                $vendorForEmail,
                ['id' => $productId, 'name' => $productName]
            );
        } catch (Throwable $e) {}
    }
}
