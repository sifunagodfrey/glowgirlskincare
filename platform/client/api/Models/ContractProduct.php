<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ContractProduct Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_contract_products
 *   id, contract_id, product_id, custom_price, currency (KES|USD), start_date, end_date
 *
 * IMPORTANT: Each product in a contract has its OWN start_date and end_date
 * that is separate from the contract's overall dates. A product can expire
 * earlier than the contract itself. Always check per-product validity.
 *
 * Joins with isk_products for full product display data.
 *
 * Key Rule:
 *   A product is available for ordering if:
 *     cp.start_date <= CURDATE() AND (cp.end_date IS NULL OR cp.end_date >= CURDATE())
 *
 */
class ContractProduct
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET CONTRACT PRODUCTS (for customer browsing)
    // GET /contract/{id}/products  [auth]
    // ==========================================================

    /**
     * Returns all products in a contract with their custom prices.
     * Joins isk_products for product info (name, thumbnail, slug).
     * Marks products as available/expired based on per-product dates.
     *
     * Filters:
     *   available_only → only return products whose dates are still valid
     *   search         → product name LIKE search
     *   page, per_page
     */
    public function getByContract(int $contractId, array $filters = []): array
    {
        $where  = 'WHERE cp.contract_id = :contract_id';
        $params = [':contract_id' => $contractId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(100, max(1, (int)($filters['per_page'] ?? 20)));
        $offset  = ($page - 1) * $perPage;

        // -------------------
        // Only show currently valid products
        // -------------------

        if (!empty($filters['available_only'])) {
            $where .= " AND cp.start_date <= CURDATE()
                        AND (cp.end_date IS NULL OR cp.end_date >= CURDATE())";
        }

        if (!empty($filters['search'])) {
            $where .= ' AND p.name LIKE :search';
            $params[':search'] = '%' . trim($filters['search']) . '%';
        }

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT cp.id)
            FROM isk_contract_products cp
            JOIN isk_products p ON p.id = cp.product_id
            {$where}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                cp.id             AS contract_product_id,
                cp.product_id,
                cp.custom_price,
                cp.currency,
                cp.start_date     AS price_start_date,
                cp.end_date       AS price_end_date,
                p.name,
                p.slug,
                p.thumbnail,
                p.short_description,
                p.stock_quantity,
                p.is_active,
                (
                    cp.start_date <= CURDATE()
                    AND (cp.end_date IS NULL OR cp.end_date >= CURDATE())
                ) AS is_available
            FROM isk_contract_products cp
            JOIN isk_products p ON p.id = cp.product_id
            {$where}
            ORDER BY p.name ASC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'data' => array_map(function (array $row): array {
                return [
                    'contract_product_id' => (int) $row['contract_product_id'],
                    'product_id'          => (int) $row['product_id'],
                    'name'                => $row['name'],
                    'slug'                => $row['slug'],
                    'thumbnail'           => !empty($row['thumbnail'])
                                                ? '/uploads/' . ltrim($row['thumbnail'], '/')
                                                : null,
                    'short_description'   => $row['short_description'] ?? null,
                    'custom_price'        => (float) $row['custom_price'],
                    'currency'            => $row['currency'],
                    'stock_quantity'      => (int) ($row['stock_quantity'] ?? 0),
                    'is_active'           => (bool) $row['is_active'],
                    'is_available'        => (bool) $row['is_available'],
                    'price_start_date'    => $row['price_start_date'],
                    'price_end_date'      => $row['price_end_date'],
                ];
            }, $rows),
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // VALIDATE PRODUCTS FOR CHECKOUT
    // ==========================================================

    /**
     * Validates a list of product_ids + quantities for checkout.
     * Returns resolved items with custom_price, or throws on failure.
     *
     * @param int   $contractId
     * @param array $items  [ ['product_id' => X, 'quantity' => Y], ... ]
     * @return array  Resolved items with custom_price and line_total
     * @throws \Exception with descriptive message on validation failure
     */
    public function validateAndResolveItems(int $contractId, array $items): array
    {
        $today    = date('Y-m-d');
        $resolved = [];
        $total    = 0.0;

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity  = (int) ($item['quantity']   ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                throw new \Exception(
                    "Invalid product_id or quantity in order items."
                );
            }

            // -------------------
            // Fetch contract price for this product
            // -------------------

            $stmt = $this->pdo->prepare("
                SELECT
                    cp.custom_price, cp.currency,
                    cp.start_date, cp.end_date,
                    p.name, p.stock_quantity, p.is_active, p.is_bulk_enabled
                FROM isk_contract_products cp
                JOIN isk_products p ON p.id = cp.product_id
                WHERE cp.contract_id = ?
                  AND cp.product_id  = ?
                LIMIT 1
            ");
            $stmt->execute([$contractId, $productId]);
            $cp = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cp) {
                throw new \Exception(
                    "Product ID {$productId} is not part of this contract."
                );
            }

            // -------------------
            // Check per-product date validity
            // -------------------

            if ($today < $cp['start_date']) {
                throw new \Exception(
                    "Contract price for '{$cp['name']}' is not yet active (starts {$cp['start_date']})."
                );
            }

            if (!empty($cp['end_date']) && $today > $cp['end_date']) {
                throw new \Exception(
                    "Contract price for '{$cp['name']}' has expired (ended {$cp['end_date']})."
                );
            }

            // -------------------
            // Check product is active
            // -------------------

            if (!(bool) $cp['is_active']) {
                throw new \Exception(
                    "Product '{$cp['name']}' is currently unavailable."
                );
            }

            // -------------------
            // Check stock — skipped for bulk-enabled products, same as
            // Checkout::resolvePrice(). Bulk products are ordered against
            // tiered pricing, not a tracked stock_quantity, so that column
            // isn't meaningful for them and was wrongly rejecting valid
            // contract orders as "unavailable"/out of stock.
            // -------------------

            if (empty($cp['is_bulk_enabled']) && (int) $cp['stock_quantity'] < $quantity) {
                throw new \Exception(
                    "Insufficient stock for '{$cp['name']}'. Available: {$cp['stock_quantity']}, Requested: {$quantity}."
                );
            }

            $lineTotal  = (float) $cp['custom_price'] * $quantity;
            $total     += $lineTotal;

            $resolved[] = [
                'product_id'   => $productId,
                'product_name' => $cp['name'],
                'quantity'     => $quantity,
                'unit_price'   => (float) $cp['custom_price'],
                'currency'     => $cp['currency'],
                'line_total'   => $lineTotal,
            ];
        }

        return [
            'items'       => $resolved,
            'total_amount'=> round($total, 2),
        ];
    }

    // ==========================================================
    // GET SINGLE CONTRACT PRODUCT (for validation)
    // ==========================================================

    public function findByContractAndProduct(int $contractId, int $productId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT cp.*, p.name, p.slug, p.thumbnail
            FROM isk_contract_products cp
            JOIN isk_products p ON p.id = cp.product_id
            WHERE cp.contract_id = ? AND cp.product_id = ?
            LIMIT 1
        ");
        $stmt->execute([$contractId, $productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
