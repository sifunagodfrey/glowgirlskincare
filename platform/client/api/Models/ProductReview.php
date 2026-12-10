<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * ProductReview Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Responsibilities:
 * - Fetch approved product reviews
 * - Get review summary (count + average rating)
 * - Get rating distribution (1–5 stars)
 * - Check if user has reviewed product
 * - List reviews submitted by a specific user
 *
 * Tables:
 * - isk_product_reviews
 * - isk_products
 * - isk_users
 *
 * Notes:
 * - Only reviews with status = 'approved' are publicly visible
 * - No review submission logic here (view-only)
 *
 */

class ProductReview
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
    // GET PRODUCT ID BY SLUG
    // ==========================================================

    public function getProductIdBySlug(string $slug): ?int
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_products
            WHERE slug = ?
            LIMIT 1
        ");

        $stmt->execute([$slug]);
        $id = $stmt->fetchColumn();

        return $id ? (int)$id : null;
    }

    // ==========================================================
    // GET APPROVED REVIEWS (PAGINATED)
    // ==========================================================

    public function getApprovedByProduct(
        int $productId,
        int $page = 1,
        int $perPage = 10
    ): array {

        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_product_reviews
            WHERE product_id = ?
              AND status = 'approved'
        ");

        $countStmt->execute([$productId]);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT 
                r.id,
                r.rating,
                r.comment,
                r.created_at,
                u.first_name,
                u.last_name
            FROM isk_product_reviews r
            JOIN isk_users u ON u.id = r.user_id
            WHERE r.product_id = ?
              AND r.status = 'approved'
            ORDER BY r.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        $stmt->bindValue(1, $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage
            ]
        ];
    }

    // ==========================================================
    // REVIEW SUMMARY (COUNT + AVERAGE)
    // ==========================================================

    public function getSummary(int $productId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) AS total_reviews,
                COALESCE(AVG(rating), 0) AS average_rating
            FROM isk_product_reviews
            WHERE product_id = ?
              AND status = 'approved'
        ");

        $stmt->execute([$productId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_reviews' => (int)$result['total_reviews'],
            'average_rating' => round((float)$result['average_rating'], 1)
        ];
    }

    // ==========================================================
    // RATING DISTRIBUTION
    // ==========================================================

    public function getDistribution(int $productId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT rating, COUNT(*) as total
            FROM isk_product_reviews
            WHERE product_id = ?
              AND status = 'approved'
            GROUP BY rating
        ");

        $stmt->execute([$productId]);

        $distribution = [
            5 => 0,
            4 => 0,
            3 => 0,
            2 => 0,
            1 => 0
        ];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $distribution[(int)$row['rating']] = (int)$row['total'];
        }

        return $distribution;
    }

    // ==========================================================
    // CHECK IF USER HAS REVIEWED
    // ==========================================================

    public function hasUserReviewed(int $userId, int $productId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_product_reviews
            WHERE user_id = ?
              AND product_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId, $productId]);

        return (bool)$stmt->fetchColumn();
    }

    // ==========================================================
    // VERIFY PRODUCT WAS PART OF THIS ORDER
    // ==========================================================

    public function orderContainsProduct(int $orderId, int $productId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT 1 FROM isk_order_items
            WHERE order_id = ? AND product_id = ?
            LIMIT 1
        ");

        $stmt->execute([$orderId, $productId]);

        return (bool) $stmt->fetchColumn();
    }

    // ==========================================================
    // CREATE REVIEW
    // POST /products/{id}/reviews  [auth]
    //
    // Mirrors the website's Client\ProductReviewController::store() —
    // always created as 'pending', awaiting admin approval.
    // ==========================================================

    public function create(
        int $userId,
        int $productId,
        int $rating,
        ?string $comment
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_product_reviews
                (product_id, user_id, rating, comment, status, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");

        $stmt->execute([$productId, $userId, $rating, $comment]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // LIST REVIEWS BY USER
    // ==========================================================

    public function getByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                r.id,
                r.rating,
                r.comment,
                r.status,
                r.created_at,
                p.id AS product_id,
                p.name,
                p.slug,
                p.thumbnail
            FROM isk_product_reviews r
            JOIN isk_products p ON p.id = r.product_id
            WHERE r.user_id = ?
            ORDER BY r.created_at DESC
        ");

        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}