<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * PosProduct Model
 * --------------------------------------------------------------------------
 *
 * Handles product catalogue sync between Isokoni and the POS device.
 *
 * Tables:
 *   isk_products              → main product data (vendor_id = isk_vendors.id)
 *   isk_product_variants      → product variants (size, colour, etc.)
 *   isk_product_categories    → category tree
 *   isk_product_barcodes      → barcode registry per product
 *   isk_product_approvals     → approval status
 *
 * New columns on isk_products (added by migration):
 *   is_listed_online  → 1 = visible on Isokoni marketplace
 *   is_pos_only       → 1 = POS-exclusive, was never pushed online
 *   pos_product_id    → POS internal reference ID
 *
 * POS API Contracts (from dev plan):
 *   Contract 3 — Pull catalogue: cursor-paginated, supports updated_since
 *   Contract 4 — Push new product: creates pending product on Isokoni
 *   Contract 5 — Sync toggle/stock: updates is_listed_online + stock
 *
 * Cursor pagination:
 *   next_cursor is base64({"id": last_product_id})
 *   POS sends ?cursor=eyJpZCI6MTAwfQ== to get next page
 *   updated_since=YYYY-MM-DD enables incremental sync (only changed products)
 *
 * IMPORTANT — vendor_id:
 *   isk_products.vendor_id = isk_vendors.id  (NOT isk_users.id)
 *   All methods accept $vendorId which must be isk_vendors.id,
 *   resolved via Vendor::findByUserId() in the controller.
 *
 */
class PosProduct
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CONTRACT 3 — PULL PRODUCT CATALOGUE
    // GET /pos/products  [pos-auth]
    // ==========================================================

    /**
     * Cursor-paginated product list for POS sync.
     * Returns all vendor products (POS-only included) so a cleared device can
     * restore its full catalogue. POS-only products remain excluded from the
     * marketplace by the separate marketplace query.
     *
     * @param int         $vendorId     isk_vendors.id
     * @param string|null $cursor       base64({"id": lastId}) from previous page
     * @param string|null $updatedSince YYYY-MM-DD for incremental sync
     * @param int         $limit        products per page (default 50, max 100)
     */
    public function getCatalogue(
        int     $vendorId,
        ?string $cursor        = null,
        ?string $updatedSince  = null,
        int     $limit         = 50
    ): array {

        $limit  = min(100, max(1, $limit));
        // Return every product owned by this vendor, POS-only included, so a
        // device whose local database was cleared can restore its full catalogue.
        // POS-only products are still excluded from the marketplace by the
        // separate marketplace query (Product.php: is_active = 1 AND
        // is_listed_online = 1), so returning them here never lists them online.
        $where  = "WHERE p.vendor_id = :vendor_id";
        $params = [':vendor_id' => $vendorId];

        // -------------------
        // Cursor-based pagination
        // -------------------

        if ($cursor) {
            $decoded = json_decode(base64_decode($cursor), true);
            $lastId  = (int) ($decoded['id'] ?? 0);
            if ($lastId > 0) {
                $where .= ' AND p.id > :cursor_id';
                $params[':cursor_id'] = $lastId;
            }
        }

        // -------------------
        // Incremental sync
        // -------------------

        if ($updatedSince) {
            $where .= ' AND p.updated_at >= :updated_since';
            $params[':updated_since'] = $updatedSince . ' 00:00:00';
        }

        // Fetch limit + 1 to detect has_more
        $fetchLimit = $limit + 1;

        $stmt = $this->pdo->prepare("
            SELECT
                p.id, p.name, p.slug, p.thumbnail, p.sku,
                p.price, p.sale_price,
                p.stock_quantity, p.is_active,
                p.is_listed_online, p.is_pos_only, p.pos_product_id,
                p.updated_at,
                c.id   AS category_id,
                c.name AS category_name,
                (
                    SELECT a.status
                    FROM isk_product_approvals a
                    WHERE a.product_id = p.id
                    ORDER BY a.id DESC
                    LIMIT 1
                ) AS approval_status
            FROM isk_products p
            LEFT JOIN isk_product_categories c ON c.id = p.category_id
            {$where}
            ORDER BY p.id ASC
            LIMIT :fetch_limit
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':fetch_limit', $fetchLimit, PDO::PARAM_INT);
        $stmt->execute();

        $rows    = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $hasMore = count($rows) > $limit;

        if ($hasMore) {
            array_pop($rows); // remove the extra row
        }

        $products    = [];
        $lastProduct = null;

        foreach ($rows as $row) {
            $product = $this->formatForPOS($row);

            // -------------------
            // Attach variants
            // -------------------

            $varStmt = $this->pdo->prepare("
                SELECT id, sku, variant_code, price, sale_price,
                       stock_quantity, image
                FROM isk_product_variants
                WHERE product_id = ?
                ORDER BY id ASC
            ");
            $varStmt->execute([$row['id']]);
            $product['variants'] = $varStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // -------------------
            // Attach barcodes
            // -------------------
            // Wrapped so a missing isk_product_barcodes table (older schemas)
            // never aborts the whole catalogue fetch.

            $barcodes = [];
            try {
                $barcodeStmt = $this->pdo->prepare("
                    SELECT barcode, format, is_primary
                    FROM isk_product_barcodes
                    WHERE product_id = ?
                    ORDER BY is_primary DESC, id ASC
                ");
                $barcodeStmt->execute([$row['id']]);
                $barcodes = $barcodeStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                $barcodes = [];
            }
            $product['barcode']  = !empty($barcodes) ? $barcodes[0]['barcode'] : null;
            $product['barcodes'] = $barcodes;

            $products[]  = $product;
            $lastProduct = $row;
        }

        $nextCursor = null;
        if ($hasMore && $lastProduct) {
            $nextCursor = base64_encode(json_encode(['id' => (int) $lastProduct['id']]));
        }

        return [
            'data'        => $products,
            'next_cursor' => $nextCursor,
            'has_more'    => $hasMore,
        ];
    }

    // ==========================================================
    // CONTRACT 4 — PUSH NEW PRODUCT FROM POS TO ISOKONI
    // POST /pos/products  [pos-auth]
    // ==========================================================

    /**
     * Creates or updates a product on Isokoni from a POS device.
     *
     * Deduplication: a product is identified by (vendor_id, pos_product_id).
     * If that pair already exists, the existing product is UPDATED rather than
     * a second row created. This is what prevents the same POS product being
     * pushed repeatedly and appearing many times on the marketplace.
     *
     * The scoping is per-vendor by design: two different vendors may each list
     * the same catalogue product (separate rows, separate stock), but a single
     * vendor can only ever have one row per POS product.
     *
     * A brand new product starts as is_active = 0, pending admin approval.
     * Updating an existing product does not reset its approval state.
     *
     * @param int   $vendorId  isk_vendors.id (NOT isk_users.id)
     * @param array $data      product fields
     */
    public function createFromPOS(int $vendorId, array $data): array
    {
        $this->pdo->beginTransaction();

        try {
            $posProductId = $data['pos_product_id'] ?? null;

            // ── Dedup: does this vendor already have this POS product? ──────
            $existingId = null;
            if ($posProductId !== null && $posProductId !== '') {
                $findStmt = $this->pdo->prepare("
                    SELECT id FROM isk_products
                    WHERE vendor_id = ? AND pos_product_id = ?
                    LIMIT 1
                ");
                $findStmt->execute([$vendorId, $posProductId]);
                $found = $findStmt->fetchColumn();
                if ($found !== false) {
                    $existingId = (int) $found;
                }
            }

            if ($existingId !== null) {
                // ── UPDATE the existing product ─────────────────────────────
                // Note: is_active / approval state are deliberately NOT reset,
                // so an already-approved product stays live when re-synced.
                $this->pdo->prepare("
                    UPDATE isk_products SET
                        name             = :name,
                        price            = :price,
                        stock_quantity   = :stock,
                        category_id      = :category_id,
                        is_listed_online = :is_listed_online,
                        updated_at       = NOW()
                    WHERE id = :id AND vendor_id = :vendor_id
                ")->execute([
                    ':name'             => trim($data['name']),
                    ':price'            => (float) $data['price'],
                    ':stock'            => (int) ($data['stock_quantity'] ?? 0),
                    ':category_id'      => (int) ($data['category_id'] ?? 1),
                    ':is_listed_online' => (int) ($data['is_listed_online'] ?? false),
                    ':id'               => $existingId,
                    ':vendor_id'        => $vendorId,
                ]);

                $productId = $existingId;

                // Keep the barcode in step, without duplicating it.
                if (!empty($data['barcode'])) {
                    $this->pdo->prepare("
                        INSERT IGNORE INTO isk_product_barcodes
                            (product_id, barcode, format, is_primary, source)
                        VALUES (?, ?, ?, 1, 'pos')
                    ")->execute([
                        $productId,
                        $data['barcode'],
                        $data['barcode_format'] ?? 'EAN-13',
                    ]);
                }

                $this->pdo->commit();

                return [
                    'isokoni_product_id' => $productId,
                    'created'            => false,
                    'updated'            => true,
                    'status'             => 'updated',
                ];
            }

            // ── INSERT a brand new product ──────────────────────────────────
            $slug = $this->generateSlug($data['name']);

            $stmt = $this->pdo->prepare("
                INSERT INTO isk_products
                    (vendor_id, name, slug, price, stock_quantity,
                     category_id, is_active, is_listed_online, is_pos_only,
                     pos_product_id, currency)
                VALUES
                    (:vendor_id, :name, :slug, :price, :stock,
                     :category_id, 0, :is_listed_online, :is_pos_only,
                     :pos_product_id, 'KES')
            ");

            $stmt->execute([
                ':vendor_id'        => $vendorId,
                ':name'             => trim($data['name']),
                ':slug'             => $slug,
                ':price'            => (float) $data['price'],
                ':stock'            => (int) ($data['stock_quantity'] ?? 0),
                ':category_id'      => (int) ($data['category_id'] ?? 1),
                ':is_listed_online' => (int) ($data['is_listed_online'] ?? false),
                ':is_pos_only'      => (int) ($data['is_pos_only'] ?? false),
                ':pos_product_id'   => $posProductId,
            ]);

            $productId = (int) $this->pdo->lastInsertId();

            // Create pending approval record
            $this->pdo->prepare("
                INSERT INTO isk_product_approvals (product_id, status)
                VALUES (?, 'pending')
            ")->execute([$productId]);

            // Store barcode if provided
            if (!empty($data['barcode'])) {
                $this->pdo->prepare("
                    INSERT IGNORE INTO isk_product_barcodes
                        (product_id, barcode, format, is_primary, source)
                    VALUES (?, ?, ?, 1, 'pos')
                ")->execute([
                    $productId,
                    $data['barcode'],
                    $data['barcode_format'] ?? 'EAN-13',
                ]);
            }

            $this->pdo->commit();

            return [
                'isokoni_product_id' => $productId,
                'created'            => true,
                'updated'            => false,
                'status'             => 'pending_approval',
            ];

        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // CONTRACT 5 — SYNC TOGGLE AND STOCK
    // POST /pos/products/{isokoni_product_id}/sync  [pos-auth]
    // ==========================================================

    /**
     * Updates is_listed_online toggle and/or stock_quantity.
     * Vendor-scoped — only their own products can be synced.
     * Idempotent — safe to call multiple times with same data.
     *
     * @param int   $isokoniProductId  isk_products.id
     * @param int   $vendorId          isk_vendors.id (NOT isk_users.id)
     * @param array $data              fields to update
     */
    public function sync(int $isokoniProductId, int $vendorId, array $data): array
    {
        // Verify ownership using isk_vendors.id
        $checkStmt = $this->pdo->prepare("
            SELECT id, is_listed_online, stock_quantity, name
            FROM isk_products
            WHERE id = ? AND vendor_id = ?
            LIMIT 1
        ");
        $checkStmt->execute([$isokoniProductId, $vendorId]);
        $product = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new \Exception('Product not found or does not belong to your store.');
        }

        $updates      = [];
        $params       = [];
        $stockUpdated = false;

        if (isset($data['is_listed_online'])) {
            $updates[] = 'is_listed_online = :listed_online';
            $params[':listed_online'] = (int) (bool) $data['is_listed_online'];
        }

        if (isset($data['stock_quantity'])) {
            $updates[] = 'stock_quantity = :stock_quantity';
            $params[':stock_quantity'] = (int) $data['stock_quantity'];
            $stockUpdated = true;
        }

        if (!empty($updates)) {
            $updates[]     = 'updated_at = NOW()';
            $params[':id'] = $isokoniProductId;

            $sql = "UPDATE isk_products SET " . implode(', ', $updates) . " WHERE id = :id";
            $this->pdo->prepare($sql)->execute($params);
        }

        // Determine online status string
        $approvalStmt = $this->pdo->prepare("
            SELECT status FROM isk_product_approvals WHERE product_id = ? LIMIT 1
        ");
        $approvalStmt->execute([$isokoniProductId]);
        $approval = $approvalStmt->fetchColumn() ?: 'pending';

        $listedOnline = isset($data['is_listed_online'])
            ? (bool) $data['is_listed_online']
            : (bool) $product['is_listed_online'];

        $onlineStatus = !$listedOnline
            ? 'unlisted'
            : ($approval === 'approved' ? 'live' : 'pending_approval');

        return [
            'success'       => true,
            'stock_updated' => $stockUpdated,
            'online_status' => $onlineStatus,
        ];
    }

    // ==========================================================
    // FORMAT FOR POS SYNC
    // ==========================================================

    private function formatForPOS(array $row): array
    {
        return [
            'id'               => (int)  $row['id'],
            'name'             => $row['name'],
            'slug'             => $row['slug'],
            'sku'              => $row['sku'] ?? null,
            'price'            => (float) $row['price'],
            'compare_price'    => $row['sale_price'] ? (float) $row['sale_price'] : null,
            'stock_quantity'   => (int)  $row['stock_quantity'],
            'is_active'        => (bool) $row['is_active'],
            'is_listed_online' => (bool) $row['is_listed_online'],
            'approval_status'  => $row['approval_status'] ?? 'pending',
            'thumbnail'        => !empty($row['thumbnail'])
                                    ? '/uploads/' . ltrim($row['thumbnail'], '/')
                                    : null,
            'category'         => [
                'id'   => $row['category_id'] ? (int) $row['category_id'] : null,
                'name' => $row['category_name'] ?? null,
            ],
            'updated_at'       => $row['updated_at'],
        ];
    }

    // ==========================================================
    // SLUG GENERATOR
    // ==========================================================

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
}
