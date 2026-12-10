<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\PosSubscription;
use Isokoni\Api\Models\PosProduct;
use Isokoni\Api\Models\Vendor;

/**
 * --------------------------------------------------------------------------
 * PosProductController  — Sprint S4 updated
 * --------------------------------------------------------------------------
 *
 * Routes:
 *   GET   /pos/products                  → index()          Contract 3
 *   POST  /pos/products                  → store()          Contract 4 (FIXED)
 *   POST  /pos/products/{id}/sync        → sync()           Contract 5
 *   GET   /pos/products/search           → search()         S4-2 NEW
 *   GET   /pos/products/{id}/approval-status → approvalStatus() S4-5 NEW
 *
 * FIX — vendor_id correction:
 *   All product create/sync/query operations now use $vendor['id']
 *   (isk_vendors.id) instead of $userId (isk_users.id).
 *   isk_products.vendor_id = isk_vendors.id — this matches how the
 *   website vendor dashboard and marketplace queries work.
 */
class PosProductController
{
    private PDO $pdo;
    private PosProduct $product;
    private PosSubscription $subscription;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->product      = new PosProduct($pdo);
        $this->subscription = new PosSubscription($pdo);
        $this->vendor       = new Vendor($pdo);
    }

    // ==========================================================
    // CONTRACT 3 — PULL PRODUCT CATALOGUE
    // GET /pos/products  [auth]
    // ==========================================================

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $vendor = $this->resolveVendor($userId);
            if (is_string($vendor)) return $vendor;

            $subCheck = $this->checkSubscription($vendor['id']);
            if (is_string($subCheck)) return $subCheck;

            $result = $this->product->getCatalogue(
                vendorId:    $vendor['id'],          // FIX: was $userId (isk_users.id)
                cursor:      $query['cursor']        ?? null,
                updatedSince: $query['updated_since'] ?? null,
                limit:       (int) ($query['limit']  ?? 50)
            );

            return Response::success('Product catalogue fetched.', $result);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch product catalogue.');
        }
    }

    // ==========================================================
    // S4-2 — SEARCH ISOKONI CATALOGUE (APPROVED PRODUCTS ONLY)
    // GET /pos/products/search?q=&limit=10  [auth]
    // ==========================================================

    /**
     * Predictive search across ALL approved Isokoni products.
     * Used by the POS "Add Product from Isokoni" screen.
     *
     * Query params:
     *   q      (string, required) — search term (min 2 chars)
     *   limit  (int,    optional) — max results, default 15, max 30
     *
     * Searches: product name, SKU, barcode value
     * Returns:  only products with isk_product_approvals.status = 'approved'
     *           and isk_products.is_active = 1
     *
     * Response shape matches Contract 3 product object so POS can
     * reuse the same ProductCard widget.
     */
    public function search(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $vendor = $this->resolveVendor($userId);
            if (is_string($vendor)) return $vendor;

            $subCheck = $this->checkSubscription($vendor['id']);
            if (is_string($subCheck)) return $subCheck;

            $q     = trim($query['q'] ?? '');
            $limit = min(30, max(1, (int) ($query['limit'] ?? 15)));

            if (mb_strlen($q) < 2) {
                return Response::success('Search results.', ['data' => [], 'query' => $q]);
            }

            $like = '%' . $q . '%';

            // Search name, SKU, and barcode — only approved + active products
            // FIX: JOIN isk_vendors on v.id = p.vendor_id (not v.user_id)
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT
                    p.id,
                    p.name,
                    p.slug,
                    p.sku,
                    p.price,
                    p.sale_price,
                    p.stock_quantity,
                    p.thumbnail,
                    p.is_active,
                    p.is_listed_online,
                    p.is_pos_only,
                    p.vendor_id,
                    c.id   AS category_id,
                    c.name AS category_name,
                    v.business_name AS vendor_name,
                    a.status AS approval_status
                FROM isk_products p
                INNER JOIN isk_product_approvals a ON a.product_id = p.id
                LEFT  JOIN isk_product_categories c ON c.id = p.category_id
                LEFT  JOIN isk_vendors v ON v.id = p.vendor_id
                LEFT  JOIN isk_product_barcodes b ON b.product_id = p.id
                WHERE p.is_active = 1
                  AND a.status    = 'approved'
                  AND (
                      p.name LIKE :q1
                   OR p.sku  LIKE :q2
                   OR b.barcode LIKE :q3
                  )
                ORDER BY
                    CASE WHEN p.name LIKE :exact THEN 0 ELSE 1 END,
                    p.name ASC
                LIMIT :lim
            ");

            $stmt->bindValue(':q1',   $like);
            $stmt->bindValue(':q2',   $like);
            $stmt->bindValue(':q3',   $like);
            $stmt->bindValue(':exact', $q . '%');
            $stmt->bindValue(':lim',  $limit, PDO::PARAM_INT);
            $stmt->execute();

            $rows     = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $products = [];

            foreach ($rows as $row) {
                // Fetch primary barcode
                $bStmt = $this->pdo->prepare("
                    SELECT barcode, format
                    FROM isk_product_barcodes
                    WHERE product_id = ?
                    ORDER BY is_primary DESC, id ASC
                    LIMIT 1
                ");
                $bStmt->execute([$row['id']]);
                $primaryBarcode = $bStmt->fetch(PDO::FETCH_ASSOC);

                $products[] = [
                    'id'              => (int)  $row['id'],
                    'name'            => $row['name'],
                    'slug'            => $row['slug'],
                    'sku'             => $row['sku'],
                    'price'           => (float) $row['price'],
                    'compare_price'   => $row['sale_price'] ? (float) $row['sale_price'] : null,
                    'stock_quantity'  => (int)  $row['stock_quantity'],
                    'is_active'       => (bool) $row['is_active'],
                    'is_listed_online'=> (bool) $row['is_listed_online'],
                    'approval_status' => $row['approval_status'],
                    'thumbnail'       => !empty($row['thumbnail'])
                        ? '/uploads/' . ltrim($row['thumbnail'], '/')
                        : null,
                    'barcode'         => $primaryBarcode['barcode'] ?? null,
                    'barcode_format'  => $primaryBarcode['format']  ?? null,
                    'category'        => [
                        'id'   => $row['category_id'] ? (int) $row['category_id'] : null,
                        'name' => $row['category_name'] ?? null,
                    ],
                    'vendor'          => [
                        'id'   => (int) $row['vendor_id'],
                        'name' => $row['vendor_name'] ?? null,
                    ],
                ];
            }

            return Response::success('Search results.', [
                'data'  => $products,
                'query' => $q,
                'count' => count($products),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Search failed.');
        }
    }

    // ==========================================================
    // CONTRACT 4 — PUSH NEW PRODUCT FROM POS TO ISOKONI (FIXED)
    // POST /pos/products  [auth]
    // ==========================================================

    /**
     * S4-1 Fix: ensures product enters isk_product_approvals and
     * notifies the vendor.  Response shape unchanged (Contract 4 frozen).
     *
     * FIX: passes $vendor['id'] (isk_vendors.id) to createFromPOS,
     * not $userId (isk_users.id).
     */
    public function store(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->resolveVendor($userId);
            if (is_string($vendor)) return $vendor;

            $subCheck = $this->checkSubscription($vendor['id']);
            if (is_string($subCheck)) return $subCheck;

            // Product-limit-per-plan enforcement (server-side authority).
            // Skipped when this push updates a product the vendor already has,
            // since an update adds no new product to their count.
            $limitError = $this->enforceProductLimit(
                $vendor['id'],
                $body['pos_product_id'] ?? null
            );
            if (is_string($limitError)) return $limitError;

            $validation = Validator::validate($body, [
                'name'  => 'required|min:2|max:255',
                'price' => 'required|numeric',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            if ((float) $body['price'] <= 0) {
                return Response::badRequest('Price must be greater than zero.');
            }

            // ----------------------------------------------------------------
            // category_id: optional from POS — fall back to first root category.
            // POS vendors may not have mapped their local categories to Isokoni
            // categories yet. Using a default prevents the sync from failing
            // silently. Admin can re-categorise after approval.
            // ----------------------------------------------------------------
            $categoryId = isset($body['category_id']) ? (int) $body['category_id'] : null;

            if ($categoryId !== null) {
                $catStmt = $this->pdo->prepare(
                    "SELECT id FROM isk_product_categories WHERE id = ? LIMIT 1"
                );
                $catStmt->execute([$categoryId]);
                if (!$catStmt->fetch()) {
                    $categoryId = null; // invalid — fall through to default
                }
            }

            if ($categoryId === null) {
                $defStmt = $this->pdo->query(
                    "SELECT id FROM isk_product_categories
                     WHERE parent_id IS NULL ORDER BY id ASC LIMIT 1"
                );
                $categoryId = (int) ($defStmt->fetchColumn() ?: 2);
            }

            $body['category_id'] = $categoryId;

            $result = $this->product->createFromPOS($vendor['id'], [  // FIX: was $userId
                'name'             => trim($body['name']),
                'price'            => (float) $body['price'],
                'category_id'      => (int) $body['category_id'],
                'stock_quantity'   => (int) ($body['stock_quantity'] ?? 0),
                'barcode'          => $body['barcode']        ?? null,
                'barcode_format'   => $body['barcode_format'] ?? 'EAN-13',
                'pos_product_id'   => $body['pos_product_id'] ?? null,
                'is_listed_online' => isset($body['is_listed_online'])
                                        ? (bool) $body['is_listed_online']
                                        : false,
                'is_pos_only'      => isset($body['is_pos_only'])
                                        ? (bool) $body['is_pos_only']
                                        : false,
            ]);

            // Only announce a genuinely new product. A re-sync of an existing
            // one updates in place and must not spam approval notifications.
            $isNew = ($result['created'] ?? false) === true;

            if ($isNew) {
                // Notify vendor that product is pending approval
                $this->notifyVendor(
                    userId:  $userId,
                    title:   'Product submitted for approval',
                    message: sprintf(
                        'Your product "%s" has been submitted to Isokoni and is pending admin approval. ' .
                        'It will appear on the marketplace once approved.',
                        trim($body['name'])
                    )
                );

                // Notify admins
                $this->notifyAdmins(
                    title:   'New product pending approval',
                    message: sprintf(
                        'Vendor "%s" submitted a new product from POS: "%s". ' .
                        'Review at /admin/products/approvals.',
                        $vendor['business_name'] ?? 'Unknown',
                        trim($body['name'])
                    )
                );
            }

            return Response::success(
                $isNew
                    ? 'Product pushed to Isokoni. It will appear on the marketplace after admin approval.'
                    : 'Existing product updated on Isokoni.',
                $result,
                null, $isNew ? 201 : 200
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // CONTRACT 5 — SYNC PRODUCT TOGGLE + STOCK
    // POST /pos/products/{id}/sync  [auth]
    // ==========================================================

    public function sync(array $request): string
    {
        try {
            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);
            $body      = $request['body'] ?? [];

            if ($productId <= 0) return Response::badRequest('Invalid product ID.');

            $vendor = $this->resolveVendor($userId);
            if (is_string($vendor)) return $vendor;

            $subCheck = $this->checkSubscription($vendor['id']);
            if (is_string($subCheck)) return $subCheck;

            if (!isset($body['is_listed_online']) && !isset($body['stock_quantity'])) {
                return Response::badRequest('Provide at least one of: is_listed_online or stock_quantity.');
            }

            if (isset($body['stock_quantity']) && (int) $body['stock_quantity'] < 0) {
                return Response::badRequest('stock_quantity cannot be negative.');
            }

            $result = $this->product->sync($productId, $vendor['id'], $body);  // FIX: was $userId

            // S8-2: Fetch current server stock qty and add to response.
            $serverStockQty = null;
            if (isset($body['stock_quantity'])) {
                $stockStmt = $this->pdo->prepare(
                    "SELECT stock_quantity FROM isk_products WHERE id = ? LIMIT 1"
                );
                $stockStmt->execute([$productId]);
                $row = $stockStmt->fetch(\PDO::FETCH_ASSOC);
                $serverStockQty = $row ? (float) $row['stock_quantity'] : null;
            }
            $result['server_stock_quantity'] = $serverStockQty;

            return Response::success('Product synced successfully.', $result);

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // S4-5 — APPROVAL STATUS POLL
    // GET /pos/products/{id}/approval-status  [auth]
    // ==========================================================

    public function approvalStatus(array $request): string
    {
        try {
            $userId    = (int) ($request['auth']['id'] ?? 0);
            $productId = (int) ($request['params']['id'] ?? 0);

            if ($productId <= 0) return Response::badRequest('Invalid product ID.');

            $vendor = $this->resolveVendor($userId);
            if (is_string($vendor)) return $vendor;

            // FIX: verify ownership using isk_vendors.id, not isk_users.id
            $productStmt = $this->pdo->prepare("
                SELECT p.id, p.name, p.is_active, p.is_listed_online,
                       a.status AS approval_status,
                       a.reason,
                       a.created_at AS approval_updated_at
                FROM isk_products p
                LEFT JOIN isk_product_approvals a ON a.product_id = p.id
                WHERE p.id = ? AND p.vendor_id = ?
                LIMIT 1
            ");
            $productStmt->execute([$productId, $vendor['id']]);  // FIX: was $userId
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                return Response::notFound('Product not found or does not belong to your store.');
            }

            $approvalStatus = $product['approval_status'] ?? 'pending';
            $isListed       = (bool) $product['is_listed_online'];
            $isActive       = (bool) $product['is_active'];

            if ($approvalStatus === 'approved' && $isActive && $isListed) {
                $status = 'live';
            } elseif ($approvalStatus === 'rejected') {
                $status = 'rejected';
            } else {
                $status = 'pending_approval';
            }

            return Response::success('Approval status fetched.', [
                'product_id'  => $productId,
                'name'        => $product['name'],
                'status'      => $status,
                'reason'      => $product['reason'] ?? null,
                'updated_at'  => $product['approval_updated_at'] ?? null,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch approval status.');
        }
    }

    // ==========================================================
    // INTERNAL HELPERS
    // ==========================================================

    /**
     * Online -> POS stock reconciliation.
     *
     * Returns stock changes that originated ONLINE (logged in
     * isk_pos_stock_pull_log) since the caller's cursor, plus product
     * descriptions changed since then. The POS applies deltas additively to its
     * local copy and overwrites local descriptions (website wins). Everything
     * is vendor-scoped.
     *
     * GET /api/pos/products/stock/updates?since=<log id cursor>&since_ts=<iso>
     */
    public function stockUpdates(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->resolveVendor($userId);
            if (is_string($vendor)) return $vendor;

            $subCheck = $this->checkSubscription($vendor['id']);
            if (is_string($subCheck)) return $subCheck;

            $since = (int) ($request['query']['since'] ?? 0);

            // 1. Online-origin stock deltas since the cursor, vendor-scoped.
            $deltaStmt = $this->pdo->prepare("
                SELECT l.id AS server_delta_id,
                       l.product_id AS isokoni_product_id,
                       l.variant_id AS isokoni_variant_id,
                       l.delta
                FROM isk_pos_stock_pull_log l
                WHERE l.vendor_id = ? AND l.id > ?
                ORDER BY l.id ASC
                LIMIT 500
            ");
            $deltaStmt->execute([$vendor['id'], $since]);
            $deltaRows = $deltaStmt->fetchAll(PDO::FETCH_ASSOC);

            $deltas = array_map(function ($r) {
                return [
                    'server_delta_id'    => (int) $r['server_delta_id'],
                    'isokoni_product_id' => (int) $r['isokoni_product_id'],
                    'isokoni_variant_id' => $r['isokoni_variant_id'] !== null
                        ? (int) $r['isokoni_variant_id'] : null,
                    'delta'              => (float) $r['delta'],
                ];
            }, $deltaRows);

            // The cursor advances to the highest log id seen this round.
            $nextCursor = $since;
            foreach ($deltaRows as $r) {
                if ((int) $r['server_delta_id'] > $nextCursor) {
                    $nextCursor = (int) $r['server_delta_id'];
                }
            }

            // 2. Description updates (website wins). Bounded by a timestamp the
            //    POS sends back each round.
            $sinceTs = $request['query']['since_ts'] ?? null;
            $descriptions = [];
            if ($sinceTs !== null && $sinceTs !== '') {
                $descStmt = $this->pdo->prepare("
                    SELECT id AS isokoni_product_id,
                           COALESCE(detailed_description, short_description) AS description
                    FROM isk_products
                    WHERE vendor_id = ? AND updated_at > ?
                    ORDER BY updated_at ASC
                    LIMIT 500
                ");
                $descStmt->execute([
                    $vendor['id'],
                    date('Y-m-d H:i:s', strtotime($sinceTs)),
                ]);
                $descriptions = array_map(function ($r) {
                    return [
                        'isokoni_product_id' => (int) $r['isokoni_product_id'],
                        'description'        => $r['description'],
                    ];
                }, $descStmt->fetchAll(PDO::FETCH_ASSOC));
            }

            return Response::success('Stock updates fetched.', [
                'deltas'       => $deltas,
                'descriptions' => $descriptions,
                'next_cursor'  => (string) $nextCursor,
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch stock updates.');
        }
    }

    private function resolveVendor(int $userId): array|string
    {
        $vendor = $this->vendor->findByUserId($userId);
        if (!$vendor) return Response::notFound('Vendor profile not found.');
        return $vendor;
    }

    private function checkSubscription(int $vendorId): ?string
    {
        $sub = $this->subscription->getCurrent($vendorId);
        if (!$sub) {
            return Response::forbidden(
                'No active POS subscription. Subscribe at /api/pos/plans.'
            );
        }
        return null;
    }

    /**
     * Enforces the vendor's plan product limit. Returns a Response string when
     * the vendor is at or over their limit, or null when they may proceed.
     * NULL / 0 max_products means unlimited.
     *
     * When [$posProductId] identifies a product the vendor ALREADY has, the
     * push is an update rather than a new product, so the limit does not apply.
     */
    private function enforceProductLimit(int $vendorId, ?string $posProductId = null): ?string
    {
        // An update to an existing product never adds to the count.
        if ($posProductId !== null && $posProductId !== '') {
            $exists = $this->pdo->prepare(
                "SELECT 1 FROM isk_products
                 WHERE vendor_id = ? AND pos_product_id = ? LIMIT 1"
            );
            $exists->execute([$vendorId, $posProductId]);
            if ($exists->fetchColumn() !== false) {
                return null;
            }
        }

        $sub = $this->subscription->getCurrent($vendorId);
        $maxProducts = $sub['max_products'] ?? null;
        if ($maxProducts === null || (int) $maxProducts === 0) {
            return null; // unlimited
        }

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_products WHERE vendor_id = ? AND is_active = 1"
        );
        $countStmt->execute([$vendorId]);
        $current = (int) $countStmt->fetchColumn();

        if ($current >= (int) $maxProducts) {
            return Response::forbidden(
                "Product limit reached for your plan ({$maxProducts}). "
                . "Upgrade your POS plan to add more products."
            );
        }
        return null;
    }

    /** Send a notification to the vendor (in isk_notifications). */
    private function notifyVendor(int $userId, string $title, string $message): void
    {
        try {
            $this->pdo->prepare("
                INSERT INTO isk_notifications (user_id, title, message, type, created_at)
                VALUES (?, ?, ?, 'system', NOW())
            ")->execute([$userId, $title, $message]);
        } catch (Exception) {
            // Notification failure must never block the product push
        }
    }

    /** Notify all admin users (role_id = 1) about new pending product. */
    private function notifyAdmins(string $title, string $message): void
    {
        try {
            $admins = $this->pdo->prepare(
                "SELECT id FROM isk_users WHERE role_id = 1 AND status = 'active' LIMIT 10"
            );
            $admins->execute();
            $insert = $this->pdo->prepare("
                INSERT INTO isk_notifications (user_id, title, message, type, created_at)
                VALUES (?, ?, ?, 'system', NOW())
            ");
            foreach ($admins->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
                $insert->execute([$adminId, $title, $message]);
            }
        } catch (Exception) {
            // Non-critical
        }
    }
}
