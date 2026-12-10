<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Wishlist Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Responsibilities:
 * - Add product to wishlist
 * - Remove product from wishlist
 * - Check if product exists in wishlist
 * - List user wishlist (paginated)
 *
 * Tables:
 * - isk_wishlists
 * - isk_products
 *
 */

class Wishlist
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
    // ADD TO WISHLIST
    // ==========================================================

    public function add(int $userId, int $productId): void
    {
        $stmt = $this->pdo->prepare("
            INSERT IGNORE INTO isk_wishlists (user_id, product_id)
            VALUES (?, ?)
        ");

        $stmt->execute([$userId, $productId]);
    }

    // ==========================================================
    // REMOVE FROM WISHLIST
    // ==========================================================

    public function remove(int $userId, int $productId): void
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM isk_wishlists
            WHERE user_id = ?
              AND product_id = ?
        ");

        $stmt->execute([$userId, $productId]);
    }

    // ==========================================================
    // CHECK IF EXISTS
    // ==========================================================

    public function exists(int $userId, int $productId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_wishlists
            WHERE user_id = ?
              AND product_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId, $productId]);

        return (bool)$stmt->fetchColumn();
    }

    // ==========================================================
    // COUNT FOR USER (lightweight, for a badge)
    // ==========================================================

    public function countForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM isk_wishlists WHERE user_id = ?
        ");
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    // ==========================================================
    // LIST USER WISHLIST (PAGINATED)
    // ==========================================================

    public function getByUser(
        int $userId,
        int $page = 1,
        int $perPage = 10
    ): array {

        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_wishlists
            WHERE user_id = ?
        ");

        $countStmt->execute([$userId]);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                p.id,
                p.name,
                p.slug,
                p.thumbnail,
                p.price
            FROM isk_wishlists w
            JOIN isk_products p ON p.id = w.product_id
            WHERE w.user_id = :user_id
            ORDER BY w.id DESC
            LIMIT :limit OFFSET :offset
        ");

        // PDO rejects mixing positional (?) and named (:x) placeholders in
        // the same statement — this previously threw "Invalid parameter
        // number" on every call, regardless of auth.
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        // p.thumbnail was returned raw — never normalized into a full URL
        // via image_url() the way every other product-facing endpoint
        // does. That's fine for older products (bare filenames like
        // "cannon.jpg", which the app's fallback URL-builder already
        // handles), but any product uploaded since the uploads/products/
        // images/ convention was introduced stores the full relative path
        // (e.g. "uploads/products/images/xyz.jpg"). The app naively
        // prepends its own uploads-path base to whatever it's given, so
        // an already-prefixed path became .../uploads/uploads/products/
        // images/xyz.jpg — a 404, which is why the image silently failed
        // to render. Normalize it the same way VendorProductController::
        // show() and Product::baseSelect() already do.
        $rows = array_map(function (array $row): array {
            if (!empty($row['thumbnail'])) {
                $clean = ltrim((string) $row['thumbnail'], '/');
                if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
                    $row['thumbnail'] = $clean;
                } elseif (str_starts_with($clean, 'uploads/')) {
                    $row['thumbnail'] = image_url('/' . $clean);
                } else {
                    $row['thumbnail'] = image_url('/uploads/products/images/' . $clean);
                }
            }
            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));

        return [
            'data' => $rows,
            'pagination' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage
            ]
        ];
    }
}