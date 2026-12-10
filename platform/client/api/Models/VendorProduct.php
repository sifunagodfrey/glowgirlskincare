<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * VendorProduct Model
 * --------------------------------------------------------------------------
 *
 * Handles product CRUD for vendor dashboard.
 *
 * IMPORTANT — vendor_id:
 *   isk_products.vendor_id = isk_vendors.id  (NOT isk_users.id)
 *   All methods accept $vendorId which must be isk_vendors.id,
 *   resolved via Vendor::findByUserId() in the controller.
 *
 * New products: is_active = 0, approval status = 'pending'.
 * Only approved + is_active=1 products appear in public listings.
 *
 */
class VendorProduct
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // PAGINATED PRODUCT LIST
    // ==========================================================

    /**
     * @param int   $vendorId  isk_vendors.id
     * @param array $filters   status, search, category, page, per_page
     */
    public function getList(int $vendorId, array $filters = []): array
    {
        $where   = 'WHERE p.vendor_id = :vendor_id';
        $params  = [':vendor_id' => $vendorId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 12)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['status'])) {
            $where .= $filters['status'] === 'active' ? ' AND p.is_active = 1' : ' AND p.is_active = 0';
        }
        if (!empty($filters['search'])) {
            $where .= ' AND p.name LIKE :search';
            $params[':search'] = '%' . trim($filters['search']) . '%';
        }
        if (!empty($filters['category'])) {
            $where .= ' AND p.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category'];
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_products p {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT p.id, p.name, p.slug, p.price, p.sale_price, p.currency,
                   p.stock_quantity, p.is_active, p.thumbnail,
                   p.category_id, p.created_at, p.is_variant, p.is_bulk_enabled,
                   c.name AS category_name,
                   a.status AS approval_status,
                   CASE WHEN p.is_variant = 1
                        THEN COALESCE(sagg.total_variant_stock, 0)
                        ELSE p.stock_quantity
                   END AS effective_stock_quantity,
                   vagg.min_variant_price, vagg.max_variant_price,
                   bagg.min_bulk_price, bagg.max_bulk_price
            FROM isk_products p
            LEFT JOIN isk_product_categories c ON c.id = p.category_id
            LEFT JOIN isk_product_approvals a   ON a.product_id = p.id
            LEFT JOIN (
                SELECT product_id, SUM(stock_quantity) AS total_variant_stock
                FROM isk_product_variants
                GROUP BY product_id
            ) sagg ON sagg.product_id = p.id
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
            {$where}
            ORDER BY p.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => array_map(function (array $row): array {
                // Variant/bulk products don't have one flat price — a
                // customer pays whatever the specific variant/tier they
                // pick costs. min/max reflect that spread; null for a
                // plain product (falls back to price/sale_price).
                $minPrice = $row['min_variant_price'] ?? $row['min_bulk_price'] ?? null;
                $maxPrice = $row['max_variant_price'] ?? $row['max_bulk_price'] ?? null;

                return [
                    'id'              => (int)  $row['id'],
                    'name'            => $row['name'],
                    'slug'            => $row['slug'],
                    'price'           => (float) $row['price'],
                    'sale_price'      => $row['sale_price'] ? (float) $row['sale_price'] : null,
                    'min_price'       => $minPrice !== null ? (float) $minPrice : null,
                    'max_price'       => $maxPrice !== null ? (float) $maxPrice : null,
                    // Entry-time currency, kept only for display so the
                    // vendor dashboard can label a product with the
                    // currency it was entered in — price/sale_price above
                    // are always the converted KES values.
                    'currency'        => $row['currency'] ?? 'KES',
                    // Variant-aware — see effective_stock_quantity comment above.
                    'stock_quantity'  => (int)  $row['effective_stock_quantity'],
                    'is_active'       => (bool) $row['is_active'],
                    'is_variant'      => (bool) ($row['is_variant'] ?? false),
                    'is_bulk_enabled' => (bool) ($row['is_bulk_enabled'] ?? false),
                    // Same double-prefix bug as the old show()/
                    // findByIdAndVendor() thumbnail logic — a thumbnail
                    // already stored with the 'uploads/...' prefix (the
                    // convention this API's own UploadService and the
                    // website's uploader both use) got '/uploads/'
                    // prepended a second time, breaking every image in
                    // the vendor product list.
                    'thumbnail'       => $this->normalizeThumbnailPath($row['thumbnail'] ?? null),
                    'category_id'     => (int) $row['category_id'],
                    'category_name'   => $row['category_name'],
                    'approval_status' => $row['approval_status'] ?? 'pending',
                    'created_at'      => $row['created_at'],
                ];
            }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []),
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // SINGLE PRODUCT (vendor view — includes inactive)
    // ==========================================================

    /**
     * @param int $productId  isk_products.id
     * @param int $vendorId   isk_vendors.id
     */
    public function findByIdAndVendor(int $productId, int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.name AS category_name,
                   a.status AS approval_status, a.reason AS approval_notes,
                   CASE WHEN p.is_variant = 1
                        THEN COALESCE(sagg.total_variant_stock, 0)
                        ELSE p.stock_quantity
                   END AS effective_stock_quantity
            FROM isk_products p
            LEFT JOIN isk_product_categories c ON c.id = p.category_id
            LEFT JOIN isk_product_approvals a   ON a.product_id = p.id
            LEFT JOIN (
                SELECT product_id, SUM(stock_quantity) AS total_variant_stock
                FROM isk_product_variants
                GROUP BY product_id
            ) sagg ON sagg.product_id = p.id
            WHERE p.id = ? AND p.vendor_id = ?
            LIMIT 1
        ");
        $stmt->execute([$productId, $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;

        // isk_media may not exist — wrap in try/catch so missing table never crashes
        $gallery = [];
        try {
            $galleryStmt = $this->pdo->prepare(
                "SELECT id, file_path, type FROM isk_media WHERE product_id = ? ORDER BY id ASC"
            );
            $galleryStmt->execute([$productId]);
            $gallery = $galleryStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { /* table doesn't exist yet */ }

        return [
            'id'                => (int)  $row['id'],
            'name'              => $row['name'],
            'slug'              => $row['slug'],
            'description'       => $row['detailed_description'] ?? null,
            'short_description' => $row['short_description']    ?? null,
            'price'             => (float) $row['price'],
            'sale_price'        => $row['sale_price'] ? (float) $row['sale_price'] : null,
            // Variant-aware — see effective_stock_quantity comment in getList().
            'stock_quantity'    => (int)  $row['effective_stock_quantity'],
            'is_active'         => (bool) $row['is_active'],
            'category_id'       => (int)  $row['category_id'],
            'category_name'     => $row['category_name'],
            'thumbnail'         => $this->normalizeThumbnailPath($row['thumbnail'] ?? null),
            'approval_status'   => $row['approval_status'] ?? 'pending',
            'approval_notes'    => $row['approval_notes'],
            'gallery'           => array_map(fn($img) => [
                'id'  => (int) $img['id'],
                // UploadService::upload() already returns a path prefixed
                // with /uploads/ — don't prepend it again here.
                'url' => str_starts_with($img['file_path'], '/uploads/')
                    ? $img['file_path']
                    : '/uploads/' . ltrim($img['file_path'], '/'),
                'type'=> $img['type'],
            ], $gallery),
            'created_at'        => $row['created_at'],
        ];
    }

    // ==========================================================
    // CREATE (pending approval)
    // ==========================================================

    /**
     * @param int   $vendorId  isk_vendors.id
     * @param array $data      product fields
     */
    public function create(int $vendorId, array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $slug = $this->generateSlug($data['name']);
            // Matches the website's Seller\ProductController::store():
            // use the vendor-supplied SKU if present, else auto-generate
            // one (the app always sends a freshly-generated one from
            // GET /vendor/products/sku/generate, but this fallback keeps
            // parity even if a caller omits it).
            $sku = !empty($data['sku']) ? trim((string) $data['sku']) : $this->generateSku();

            $stmt = $this->pdo->prepare("
                INSERT INTO isk_products
                    (vendor_id, name, slug, sku, detailed_description, short_description,
                     price, sale_price, stock_quantity, category_id, brand_id, label_id,
                     weight, length, width, height, source, `condition`, condition_notes,
                     is_active, currency, is_variant, is_bulk_enabled)
                VALUES
                    (:vendor_id, :name, :slug, :sku, :description, :short_description,
                     :price, :sale_price, :stock_quantity, :category_id, :brand_id, :label_id,
                     :weight, :length, :width, :height, :source, :condition, :condition_notes,
                     0, :currency, :is_variant, :is_bulk_enabled)
            ");
            $stmt->execute([
                ':vendor_id'          => $vendorId,
                ':name'               => $data['name'],
                ':slug'               => $slug,
                ':sku'                => $sku,
                ':description'        => $data['description']        ?? null,
                ':short_description'  => $data['short_description']  ?? null,
                ':price'              => (float) $data['price'],
                ':sale_price'         => isset($data['sale_price']) ? (float) $data['sale_price'] : null,
                ':stock_quantity'     => (int) ($data['stock_quantity'] ?? 0),
                ':category_id'        => (int) $data['category_id'],
                ':brand_id'           => $data['brand_id'] ?? null,
                ':label_id'           => $data['label_id'] ?? null,
                ':weight'             => $data['weight'] ?? null,
                ':length'             => $data['length'] ?? null,
                ':width'              => $data['width'] ?? null,
                ':height'             => $data['height'] ?? null,
                ':source'             => $data['source'] ?? 'local',
                ':condition'          => $data['condition'] ?? 'new',
                ':condition_notes'    => $data['condition_notes'] ?? null,
                ':is_variant'         => !empty($data['is_variant']) ? 1 : 0,
                ':is_bulk_enabled'    => !empty($data['is_bulk_enabled']) ? 1 : 0,
                ':currency'           => $data['currency'] ?? 'KES',
            ]);
            $productId = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare(
                "INSERT INTO isk_product_approvals (product_id, status) VALUES (?, 'pending')"
            )->execute([$productId]);

            $this->saveVariants($productId, $data['attributes'] ?? [], $data['variants'] ?? [], $sku);
            $this->saveBulkTiers($productId, $data['bulk_tiers'] ?? []);

            $this->pdo->commit();
            return $productId;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // UPDATE (resets approval)
    // ==========================================================

    /**
     * @param int   $productId  isk_products.id
     * @param int   $vendorId   isk_vendors.id
     * @param array $data       fields to update
     */
    public function update(int $productId, int $vendorId, array $data): bool
    {
        $this->pdo->beginTransaction();
        try {
            // Confirm ownership before anything else. rowCount() from the
            // UPDATE below is NOT a reliable "matched a row" signal — MySQL
            // returns 0 whenever no column value actually changed, even
            // though the WHERE matched (e.g. a vendor editing only bulk
            // tiers/variants while leaving name/price identical) — so we
            // can't gate the approval reset or variant/bulk-tier saves on it.
            $exists = $this->pdo->prepare(
                "SELECT 1 FROM isk_products WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $exists->execute([$productId, $vendorId]);
            $updated = (bool) $exists->fetchColumn();

            if ($updated) {
                // Keep the existing SKU unless the app explicitly sends a
                // new one (e.g. the vendor tapped "Regenerate") — never
                // silently wipe an existing SKU back to NULL.
                if (!empty($data['sku'])) {
                    $sku = trim((string) $data['sku']);
                } else {
                    $existingSkuStmt = $this->pdo->prepare("SELECT sku FROM isk_products WHERE id = ?");
                    $existingSkuStmt->execute([$productId]);
                    $sku = $existingSkuStmt->fetchColumn() ?: $this->generateSku();
                }

                $stmt = $this->pdo->prepare("
                    UPDATE isk_products
                    SET name=:name, sku=:sku, detailed_description=:description, short_description=:short_description,
                        price=:price, sale_price=:sale_price, stock_quantity=:stock_quantity,
                        category_id=:category_id, brand_id=:brand_id, label_id=:label_id,
                        weight=:weight, length=:length, width=:width, height=:height,
                        source=:source, `condition`=:condition, condition_notes=:condition_notes,
                        currency=:currency, is_variant=:is_variant, is_bulk_enabled=:is_bulk_enabled,
                        updated_at=NOW()
                    WHERE id=:id AND vendor_id=:vendor_id
                ");
                $stmt->execute([
                    ':name'              => $data['name'],
                    ':sku'               => $sku,
                    ':description'       => $data['description']       ?? null,
                    ':short_description' => $data['short_description'] ?? null,
                    ':price'             => (float) $data['price'],
                    ':sale_price'        => isset($data['sale_price']) ? (float) $data['sale_price'] : null,
                    ':stock_quantity'    => (int) ($data['stock_quantity'] ?? 0),
                    ':category_id'       => (int) $data['category_id'],
                    ':brand_id'          => $data['brand_id'] ?? null,
                    ':label_id'          => $data['label_id'] ?? null,
                    ':weight'            => $data['weight'] ?? null,
                    ':length'            => $data['length'] ?? null,
                    ':width'             => $data['width'] ?? null,
                    ':height'            => $data['height'] ?? null,
                    ':source'            => $data['source'] ?? 'local',
                    ':condition'         => $data['condition'] ?? 'new',
                    ':condition_notes'   => $data['condition_notes'] ?? null,
                    ':currency'          => $data['currency'] ?? 'KES',
                    ':is_variant'        => !empty($data['is_variant']) ? 1 : 0,
                    ':is_bulk_enabled'   => !empty($data['is_bulk_enabled']) ? 1 : 0,
                    ':id'                => $productId,
                    ':vendor_id'         => $vendorId,
                ]);

                $this->pdo->prepare(
                    "UPDATE isk_product_approvals SET status='pending', reason=NULL WHERE product_id=?"
                )->execute([$productId]);

                $this->saveVariants($productId, $data['attributes'] ?? [], $data['variants'] ?? [], $sku);
                $this->saveBulkTiers($productId, $data['bulk_tiers'] ?? []);
            }

            $this->pdo->commit();
            return $updated;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // SAVE VARIANTS (full replace — mirrors the website admin's
    // clearVariants()+saveVariants(), not the Seller panel's flatter,
    // unlinked version, since the read-side ProductVariant model expects
    // real attribute/value linkage to display correctly to customers)
    // ==========================================================

    /**
     * @param array  $attributes  [{name, values: [...]}]
     * @param array  $variants    [{attribute_values: {name: value}, sku, price, sale_price, stock}]
     * @param string $productSku  parent product's SKU, used as the base
     *                            for auto-generating a variant SKU when
     *                            the vendor didn't supply one.
     */
    private function saveVariants(int $productId, array $attributes, array $variants, string $productSku = ''): void
    {
        // Clear any existing variant data for this product — full
        // replace on every save, same as the website admin panel.
        $existingVariantIds = $this->pdo->prepare(
            "SELECT id FROM isk_product_variants WHERE product_id = ?"
        );
        $existingVariantIds->execute([$productId]);
        $variantIds = $existingVariantIds->fetchAll(PDO::FETCH_COLUMN);
        if ($variantIds) {
            $placeholders = implode(',', array_fill(0, count($variantIds), '?'));
            $this->pdo->prepare(
                "DELETE FROM isk_product_variant_attributes WHERE variant_id IN ($placeholders)"
            )->execute($variantIds);
        }
        $this->pdo->prepare("DELETE FROM isk_product_variants WHERE product_id = ?")->execute([$productId]);

        $existingAttrIds = $this->pdo->prepare(
            "SELECT id FROM isk_product_attributes WHERE product_id = ?"
        );
        $existingAttrIds->execute([$productId]);
        $attrIds = $existingAttrIds->fetchAll(PDO::FETCH_COLUMN);
        if ($attrIds) {
            $placeholders = implode(',', array_fill(0, count($attrIds), '?'));
            $this->pdo->prepare(
                "DELETE FROM isk_product_attribute_values WHERE attribute_id IN ($placeholders)"
            )->execute($attrIds);
        }
        $this->pdo->prepare("DELETE FROM isk_product_attributes WHERE product_id = ?")->execute([$productId]);

        if (empty($attributes) || empty($variants)) {
            return;
        }

        // Insert attributes + values, building a "Name:Value" -> ids map.
        $valueIdMap = [];
        $insertAttr = $this->pdo->prepare(
            "INSERT INTO isk_product_attributes (product_id, name, slug) VALUES (?, ?, ?)"
        );
        $insertValue = $this->pdo->prepare(
            "INSERT INTO isk_product_attribute_values (attribute_id, value, slug) VALUES (?, ?, ?)"
        );

        foreach ($attributes as $attr) {
            $name = trim((string) ($attr['name'] ?? ''));
            $values = $attr['values'] ?? [];
            if ($name === '' || empty($values)) {
                continue;
            }
            $insertAttr->execute([$productId, $name, $this->slugify($name)]);
            $attributeId = (int) $this->pdo->lastInsertId();

            foreach ($values as $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }
                $insertValue->execute([$attributeId, $value, $this->slugify($value)]);
                $valueId = (int) $this->pdo->lastInsertId();
                $valueIdMap["{$name}:{$value}"] = ['attribute_id' => $attributeId, 'value_id' => $valueId];
            }
        }

        $insertVariant = $this->pdo->prepare("
            INSERT INTO isk_product_variants
                (product_id, variant_code, sku, price, sale_price, stock_quantity, variant_signature)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $insertVariantAttr = $this->pdo->prepare("
            INSERT INTO isk_product_variant_attributes (variant_id, attribute_id, attribute_value_id)
            VALUES (?, ?, ?)
        ");

        $totalStock  = 0;
        $anyInserted = false;
        $variantSeq  = 0;

        foreach ($variants as $variant) {
            $attributeValues = $variant['attribute_values'] ?? [];
            if (empty($attributeValues)) {
                continue;
            }

            $resolved = [];
            $labels   = [];
            foreach ($attributeValues as $attrName => $value) {
                $key = trim((string) $attrName) . ':' . trim((string) $value);
                if (!isset($valueIdMap[$key])) {
                    continue; // unresolvable pair — skip silently, don't crash the whole save
                }
                $resolved[] = $valueIdMap[$key];
                $labels[]   = trim((string) $value);
            }
            if (empty($resolved)) {
                continue;
            }

            $valueIds = array_column($resolved, 'value_id');
            sort($valueIds);
            $signature   = hash('sha256', implode(',', $valueIds));
            $variantCode = implode(' / ', $labels);

            $price     = isset($variant['price']) ? (float) $variant['price'] : 0.0;
            $salePrice = isset($variant['sale_price']) && $variant['sale_price'] !== null && $variant['sale_price'] !== ''
                ? (float) $variant['sale_price'] : null;
            $stock = (int) ($variant['stock'] ?? $variant['stock_quantity'] ?? 0);

            // Website leaves variant SKU optional/manual; this app
            // auto-generates one from the parent product's SKU when the
            // vendor didn't supply one, per explicit request.
            $variantSeq++;
            $sku = !empty($variant['sku'])
                ? (string) $variant['sku']
                : $this->generateVariantSku($productSku, $variantSeq);

            $insertVariant->execute([$productId, $variantCode, $sku, $price, $salePrice, $stock, $signature]);
            $variantId = (int) $this->pdo->lastInsertId();

            foreach ($resolved as $r) {
                $insertVariantAttr->execute([$variantId, $r['attribute_id'], $r['value_id']]);
            }

            $totalStock  += $stock;
            $anyInserted  = true;
        }

        // Base row's stock becomes a rollup of variant stock, mirroring
        // the website admin controller — but only overwrite it when
        // variants actually exist, so a non-variant edit never clobbers
        // the flat stock_quantity the vendor just entered.
        if ($anyInserted) {
            $this->pdo->prepare("UPDATE isk_products SET stock_quantity = ? WHERE id = ?")
                ->execute([$totalStock, $productId]);
        }
    }

    // ==========================================================
    // SAVE BULK PRICING TIERS (full replace)
    // ==========================================================

    /**
     * @param array $tiers  [{min|min_quantity, max|max_quantity, price|price_per_unit}]
     */
    private function saveBulkTiers(int $productId, array $tiers): void
    {
        $this->pdo->prepare("DELETE FROM isk_product_bulk_pricing WHERE product_id = ?")
            ->execute([$productId]);

        if (empty($tiers)) {
            return;
        }

        $insert = $this->pdo->prepare("
            INSERT INTO isk_product_bulk_pricing (product_id, min_quantity, max_quantity, price_per_unit)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($tiers as $tier) {
            $min   = $tier['min'] ?? $tier['min_quantity'] ?? null;
            $price = $tier['price'] ?? $tier['price_per_unit'] ?? null;
            // Mirrors the website's own tolerance for sparse rows —
            // skip anything missing the two required fields.
            if ($min === null || $min === '' || $price === null || $price === '') {
                continue;
            }
            $max = $tier['max'] ?? $tier['max_quantity'] ?? null;

            $insert->execute([
                $productId,
                (int) $min,
                ($max !== null && $max !== '') ? (int) $max : null,
                (float) $price,
            ]);
        }
    }

    // ==========================================================
    // SLUGIFY (attribute/value slugs — uniqueness enforced by the DB's
    // own scoped UNIQUE constraints, no lookup needed here)
    // ==========================================================

    private function slugify(string $text): string
    {
        return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $text), '-'));
    }

    // ==========================================================
    // DEACTIVATE (soft delete)
    // ==========================================================

    /**
     * @param int $productId  isk_products.id
     * @param int $vendorId   isk_vendors.id
     */
    public function deactivate(int $productId, int $vendorId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE isk_products SET is_active=0, updated_at=NOW() WHERE id=? AND vendor_id=?"
        );
        $stmt->execute([$productId, $vendorId]);
        return $stmt->rowCount() > 0;
    }

    // ==========================================================
    // HARD DELETE — matches the website's Seller\ProductController::
    // destroy(), which calls $product->delete() (a real row deletion),
    // not a deactivate. The old destroy() endpoint only ever called
    // deactivate() above, despite its name — deleting a product never
    // actually removed it.
    //
    // isk_products has a mix of FK behaviors (verified live via
    // information_schema): most product-owned child tables CASCADE
    // (approvals, attributes, barcodes, location, variants,
    // expedite_options, order_gift_wrapping, contract_order_items,
    // contract_products) and are cleaned up automatically. Real
    // transaction-history tables RESTRICT the delete (isk_auctions,
    // isk_flash_sales, isk_order_items, isk_order_returns) — this
    // throws a descriptive exception in that case rather than letting
    // a raw SQL error reach the app, matching the *intent* of the
    // website's block (Eloquent would also fail there) with better UX
    // for a JSON API. Two POS tables carry the same kind of real
    // transaction history but have no FK constraint at all
    // (isk_pos_order_items, isk_pos_purchase_order_items) — checked
    // manually so they get the same protection. Everything else with a
    // product_id and no FK is disposable cache/wishlist/review data —
    // cleaned up here so deleting a product never leaves it orphaned.
    // ==========================================================

    /**
     * @throws \Exception with a user-facing message if the product has
     *                     real order/auction history and can't be deleted.
     */
    public function hardDelete(int $productId, int $vendorId): bool
    {
        $owns = $this->pdo->prepare("SELECT thumbnail FROM isk_products WHERE id = ? AND vendor_id = ?");
        $owns->execute([$productId, $vendorId]);
        $row = $owns->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        // Manually-checked equivalents of the DB's RESTRICT constraints,
        // for the two POS tables that carry real order history but
        // aren't FK-protected.
        foreach (['isk_pos_order_items', 'isk_pos_purchase_order_items'] as $table) {
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE product_id = ?");
            $check->execute([$productId]);
            if ((int) $check->fetchColumn() > 0) {
                throw new \Exception(
                    'This product cannot be deleted because it has order history. '
                    . 'Deactivate it instead to hide it from customers.'
                );
            }
        }

        $this->pdo->beginTransaction();
        try {
            // Disposable cache/convenience data — never blocks deletion.
            foreach ([
                'isk_cart_items', 'isk_wishlists', 'isk_media',
                'isk_product_reviews', 'isk_product_bulk_pricing',
                'isk_product_gift_wrapping', 'isk_abandoned_cart_logs',
                'isk_pos_product_expiry', 'isk_pos_scan_session_items',
                'isk_pos_stock_adjustments', 'isk_pos_stock_alerts',
                'isk_pos_supplier_products',
            ] as $table) {
                $this->pdo->prepare("DELETE FROM {$table} WHERE product_id = ?")->execute([$productId]);
            }

            $del = $this->pdo->prepare("DELETE FROM isk_products WHERE id = ? AND vendor_id = ?");
            $del->execute([$productId, $vendorId]);
            $deleted = $del->rowCount() > 0;

            $this->pdo->commit();
            return $deleted;
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            // MySQL errno 1451 = "Cannot delete or update a parent row:
            // a foreign key constraint fails" (RESTRICT tables).
            if ((int) $e->errorInfo[1] === 1451) {
                throw new \Exception(
                    'This product cannot be deleted because it has order or auction history. '
                    . 'Deactivate it instead to hide it from customers.'
                );
            }
            throw $e;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // SET ACTIVE / INACTIVE (bidirectional — reactivation needs no re-approval)
    // ==========================================================

    /**
     * @param int $productId  isk_products.id
     * @param int $vendorId   isk_vendors.id
     */
    public function setActive(int $productId, int $vendorId, bool $active): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE isk_products SET is_active = ?, updated_at = NOW() WHERE id = ? AND vendor_id = ?"
        );
        $stmt->execute([$active ? 1 : 0, $productId, $vendorId]);

        return $stmt->rowCount() > 0;
    }

    // ==========================================================
    // ENFORCE ACTIVE LIMIT (safety net, mirrors Seller\ProductController::enforceActiveLimit())
    // ==========================================================

    /**
     * Runs after every toggle regardless of direction, matching the website
     * exactly: if the vendor has no usable plan at all, everything gets
     * force-deactivated; if they're merely over a real cap (e.g. a plan
     * downgrade happened elsewhere), the excess gets force-deactivated too.
     */
    public function enforceActiveLimit(int $vendorId, int $limit): void
    {
        if ($limit === -1) {
            $this->pdo->prepare(
                "UPDATE isk_products SET is_active = 0, updated_at = NOW() WHERE vendor_id = ? AND is_active = 1"
            )->execute([$vendorId]);
            return;
        }

        if ($limit === 0) {
            return; // unlimited
        }

        if ($this->countActive($vendorId) > $limit) {
            $this->pdo->prepare(
                "UPDATE isk_products SET is_active = 0, updated_at = NOW() WHERE vendor_id = ? AND is_active = 1"
            )->execute([$vendorId]);
        }
    }

    // ==========================================================
    // SET THUMBNAIL
    // ==========================================================

    /**
     * @param string $path  bare relative path (no /uploads/ prefix — that's
     *                       prepended on read, same convention as elsewhere
     *                       in this class).
     */
    public function setThumbnail(int $productId, string $path): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE isk_products SET thumbnail = ?, updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$path, $productId]);
    }

    // ==========================================================
    // ADD GALLERY IMAGE
    // ==========================================================

    public function addGalleryImage(int $productId, string $filePath, string $type = 'image'): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO isk_media (product_id, file_path, type) VALUES (?, ?, ?)"
        );
        $stmt->execute([$productId, $filePath, $type]);
        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // GET APPROVAL STATUS
    // ==========================================================

    /**
     * @param int $productId  isk_products.id
     * @param int $vendorId   isk_vendors.id
     */
    public function getApprovalStatus(int $productId, int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.status, a.reason AS notes, a.created_at
            FROM isk_product_approvals a
            JOIN isk_products p ON p.id = a.product_id
            WHERE a.product_id = ? AND p.vendor_id = ?
            LIMIT 1
        ");
        $stmt->execute([$productId, $vendorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // COUNT ACTIVE (for plan limit check)
    // ==========================================================

    /**
     * @param int $vendorId  isk_vendors.id
     */
    public function countActive(int $vendorId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_products WHERE vendor_id = ? AND is_active = 1"
        );
        $stmt->execute([$vendorId]);
        return (int) $stmt->fetchColumn();
    }

    // ==========================================================
    // COUNT ALL (dashboard summary — every status)
    // ==========================================================

    /**
     * @param int $vendorId  isk_vendors.id
     */
    public function countAll(int $vendorId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_products WHERE vendor_id = ?"
        );
        $stmt->execute([$vendorId]);
        return (int) $stmt->fetchColumn();
    }

    // ==========================================================
    // SLUG GENERATOR
    // ==========================================================

    /**
     * Normalizes a stored thumbnail path into a relative '/uploads/...'
     * path (callers that need an absolute URL prepend their own base).
     * Guards against double-prefixing a path that already starts with
     * 'uploads/' — the bug that made every vendor-uploaded thumbnail
     * 404 (both this API's UploadService and the website's uploader
     * already store paths with that prefix included).
     */
    private function normalizeThumbnailPath(?string $thumbnail): ?string
    {
        if (empty($thumbnail)) {
            return null;
        }
        $clean = ltrim($thumbnail, '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        // Return a full URL (matching Product::imageUrl()'s convention) —
        // the app's thumbnailUrl getter only treats a value as "already
        // complete" when it starts with http, otherwise it prepends its
        // own uploads base URL. A relative path here (as this used to
        // return) got that base URL prepended a second time, producing
        // .../uploads/uploads/... on every vendor product list.
        if (str_starts_with($clean, 'uploads/')) {
            return image_url('/' . $clean);
        }
        return image_url('/uploads/products/images/' . $clean);
    }

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $base = $slug;
        $i    = 1;
        while (true) {
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM isk_products WHERE slug = ?");
            $check->execute([$slug]);
            if ((int) $check->fetchColumn() === 0) break;
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    // ==========================================================
    // SKU GENERATION
    // Mirrors the website's Seller\ProductController::generateProductSku()
    // exactly: 'ISK-' + zero-padded 8-digit sequence, starting at 111000,
    // continuing from the current max so numbers never reuse across
    // vendors/products, with a uniqueness-guaranteeing loop as a
    // safety net against manually-entered SKUs colliding with the
    // sequence.
    // ==========================================================

    public function generateSku(): string
    {
        $maxStmt = $this->pdo->query("
            SELECT MAX(CAST(SUBSTRING(sku, 5) AS UNSIGNED)) AS max_sku
            FROM isk_products
            WHERE sku LIKE 'ISK-%'
        ");
        $max  = $maxStmt->fetchColumn();
        $next = $max ? ((int) $max + 1) : 111000;

        do {
            $sku = 'ISK-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM isk_products WHERE sku = ?");
            $check->execute([$sku]);
            if ((int) $check->fetchColumn() === 0) {
                break;
            }
            $next++;
        } while (true);

        return $sku;
    }

    /**
     * Variant SKUs are optional/manual on the website — this app instead
     * auto-generates one per explicit request, derived from the parent
     * product's own SKU (base SKU + zero-padded 2-digit variant number,
     * e.g. ISK-00111005-01) so it stays human-readable and traceable to
     * its product, with a uniqueness loop against isk_product_variants.
     */
    public function generateVariantSku(string $productSku, int $seq): string
    {
        $base = $productSku !== '' ? $productSku : 'ISK-VARIANT';
        $n    = max(1, $seq);

        do {
            $sku = $base . '-' . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM isk_product_variants WHERE sku = ?");
            $check->execute([$sku]);
            if ((int) $check->fetchColumn() === 0) {
                break;
            }
            $n++;
        } while (true);

        return $sku;
    }
}
