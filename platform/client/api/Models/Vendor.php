<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * Vendor Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_vendors
 *   id, user_id, first_name, last_name, email, phone, national_id,
 *   business_name, slug, store_id, location, category_id,
 *   store_description, logo_path, banner_path, plan_id,
 *   subscription_started, subscription_expires_at, is_active,
 *   status (pending|approved|rejected), created_at, updated_at
 *
 * CRITICAL — Two IDs:
 *   isk_vendors.id       → vendor record ID (used by balances, withdrawals, revenue)
 *   isk_vendors.user_id  → the isk_users.id from JWT token
 *
 *   Always call findByUserId() first to resolve both.
 *   isk_products.vendor_id       = isk_vendors.id  (NOT isk_users.id)
 *   isk_vendor_balances.vendor_id= isk_vendors.id
 *
 */
class Vendor
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // FIND BY USER ID (from JWT token)
    // ==========================================================

    /**
     * Resolves the vendor record for the authenticated user.
     * Call this at the start of every vendor controller method.
     * Returns null if the user has no vendor profile.
     */
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                v.*,
                p.name                AS plan_name,
                p.price               AS plan_price,
                p.product_limit,
                p.allow_bulk_pricing,
                p.access_to_quotations,
                p.support_level
            FROM isk_vendors v
            LEFT JOIN isk_vendor_plans p ON p.id = v.plan_id
            WHERE v.user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->format($row) : null;
    }

    // ==========================================================
    // PRODUCT ACTIVATION LIMIT (3-step, mirrors Seller\ProductController::getProductLimit())
    // ==========================================================

    /**
     * Returns:
     *   -1  → no usable plan at all, vendor cannot activate any product
     *    0  → unlimited
     *   >0  → the actual cap
     *
     * Step 1: an active, current row in isk_subscriptions (paid plan).
     * Step 2: fallback to the vendor's own plan_id, only if that plan
     *         itself is still active (matches the website's
     *         `$plan && $plan->is_active` check exactly).
     * Step 3: nothing usable → -1.
     */
    public function getProductLimit(int $userId): int
    {
        $vendor = $this->findByUserId($userId);

        if (!$vendor) {
            return -1;
        }

        $subStmt = $this->pdo->prepare("
            SELECT p.product_limit
            FROM isk_subscriptions s
            JOIN isk_vendor_plans p ON p.id = s.plan_id
            WHERE s.vendor_id = ? AND s.is_current = 1 AND s.status = 'active'
            ORDER BY s.created_at DESC
            LIMIT 1
        ");
        $subStmt->execute([$vendor['id']]);
        $sub = $subStmt->fetch(PDO::FETCH_ASSOC);

        if ($sub) {
            return (int) ($sub['product_limit'] ?? 0);
        }

        if (!empty($vendor['plan_id'])) {
            $planStmt = $this->pdo->prepare(
                "SELECT product_limit FROM isk_vendor_plans WHERE id = ? AND is_active = 1 LIMIT 1"
            );
            $planStmt->execute([$vendor['plan_id']]);
            $plan = $planStmt->fetch(PDO::FETCH_ASSOC);

            if ($plan) {
                return (int) ($plan['product_limit'] ?? 0);
            }
        }

        return -1;
    }

    // ==========================================================
    // PLAN ALLOWS BULK PRICING
    // Mirrors the website's Seller\Vendor::planAllows('allow_bulk_pricing')
    // exactly: a direct plan_id lookup, deliberately NOT routed through
    // the isk_subscriptions-first logic getProductLimit() uses — the
    // website itself keeps these two checks on different sources.
    // ==========================================================

    public function planAllowsBulkPricing(int $userId): bool
    {
        // findByUserId()'s JOIN already resolves allow_bulk_pricing straight
        // from the vendor's plan_id with no is_active filter — the exact
        // same unconditional lookup the website's planAllows() performs.
        $vendor = $this->findByUserId($userId);

        return (bool) ($vendor['allow_bulk_pricing'] ?? false);
    }

    // ==========================================================
    // FIND BY VENDOR ID (isk_vendors.id)
    // ==========================================================

    public function findById(int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT v.*, p.name AS plan_name, p.product_limit, p.access_to_quotations
            FROM isk_vendors v
            LEFT JOIN isk_vendor_plans p ON p.id = v.plan_id
            WHERE v.id = ?
            LIMIT 1
        ");
        $stmt->execute([$vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->format($row) : null;
    }

    // ==========================================================
    // UPDATE STORE PROFILE
    // ==========================================================

    public function updateStore(int $vendorId, array $data): bool
    {
        // slug/email use COALESCE so an omitted/null value preserves the
        // vendor's existing value rather than wiping it out.
        $stmt = $this->pdo->prepare("
            UPDATE isk_vendors
            SET business_name     = :business_name,
                location          = :location,
                store_description = :store_description,
                phone             = :phone,
                slug              = COALESCE(:slug, slug),
                email             = COALESCE(:email, email),
                updated_at        = NOW()
            WHERE id = :id
        ");

        return $stmt->execute([
            ':business_name'     => $data['business_name'],
            ':location'          => $data['location']          ?? null,
            ':store_description' => $data['store_description'] ?? null,
            ':phone'             => $data['phone']             ?? null,
            ':slug'              => $data['slug']               ?? null,
            ':email'             => $data['email']              ?? null,
            ':id'                => $vendorId,
        ]);
    }

    // ==========================================================
    // UPDATE LOGO
    // ==========================================================

    public function updateLogo(int $vendorId, string $path): void
    {
        $this->pdo->prepare(
            "UPDATE isk_vendors SET logo_path = ?, updated_at = NOW() WHERE id = ?"
        )->execute([$path, $vendorId]);
    }

    // ==========================================================
    // UPDATE BANNER
    // ==========================================================

    public function updateBanner(int $vendorId, string $path): void
    {
        $this->pdo->prepare(
            "UPDATE isk_vendors SET banner_path = ?, updated_at = NOW() WHERE id = ?"
        )->execute([$path, $vendorId]);
    }

    // ==========================================================
    // UPDATE PERSONAL PROFILE
    // ==========================================================

    public function updateProfile(int $vendorId, array $data): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_vendors
            SET first_name = :first_name,
                last_name  = :last_name,
                phone      = :phone,
                location   = :location,
                updated_at = NOW()
            WHERE id = :id
        ");

        return $stmt->execute([
            ':first_name' => $data['first_name'],
            ':last_name'  => $data['last_name']  ?? null,
            ':phone'      => $data['phone']       ?? null,
            ':location'   => $data['location']    ?? null,
            ':id'         => $vendorId,
        ]);
    }

    // ==========================================================
    // GET ACTIVE SUBSCRIPTION
    // ==========================================================

    public function getActiveSubscription(int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT s.*, p.name AS plan_name, p.price AS plan_price, p.product_limit
            FROM isk_subscriptions s
            JOIN isk_vendor_plans p ON p.id = s.plan_id
            WHERE s.vendor_id = ? AND s.is_current = 1 AND s.status = 'active'
            ORDER BY s.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$vendorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // GET PAYOUT METHODS
    // ==========================================================

    public function getPaymentMethods(int $vendorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, method, bank_name, account_number, account_name,
                   branch, mpesa_phone, mpesa_receiver_name, created_at
            FROM isk_vendor_payment_methods
            WHERE vendor_id = ?
            ORDER BY id DESC
        ");
        $stmt->execute([$vendorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ==========================================================
    // GET EXPEDITE SETTINGS
    // ==========================================================

    public function getExpediteSettings(int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM isk_vendor_expedite_settings WHERE vendor_id = ? LIMIT 1"
        );
        $stmt->execute([$vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        return [
            'id'             => (int) $row['id'],
            'is_enabled'     => (bool) $row['is_enabled'],
            'pricing_mode'   => $row['pricing_mode'],
            'base_fee'       => (float) $row['base_fee'],
            'multiplier'     => (float) $row['multiplier'],
            'available_times'=> !empty($row['available_times'])
                                    ? json_decode($row['available_times'], true)
                                    : [],
            'extra_fee'      => !empty($row['extra_fee'])
                                    ? json_decode($row['extra_fee'], true)
                                    : [],
        ];
    }

    // ==========================================================
    // FORMAT
    // ==========================================================

    private function format(array $row): array
    {
        return [
            'id'                      => (int) $row['id'],
            'user_id'                 => (int) $row['user_id'],
            'first_name'              => $row['first_name'],
            'last_name'               => $row['last_name'],
            'email'                   => $row['email'],
            'phone'                   => $row['phone'],
            'business_name'           => $row['business_name'],
            'slug'                    => $row['slug'],
            'store_id'                => $row['store_id'],
            'location'                => $row['location'],
            'category_id'             => (int) $row['category_id'],
            'store_description'       => $row['store_description'],
            'logo_url'                => !empty($row['logo_path'])
                                            ? '/uploads/' . ltrim($row['logo_path'], '/')
                                            : null,
            'banner_url'              => !empty($row['banner_path'])
                                            ? '/uploads/' . ltrim($row['banner_path'], '/')
                                            : null,
            'status'                  => $row['status'],
            'is_active'               => (bool) $row['is_active'],
            'plan_id'                 => (int) $row['plan_id'],
            'plan_name'               => $row['plan_name']               ?? null,
            'plan_price'              => isset($row['plan_price'])
                                            ? (float) $row['plan_price'] : null,
            'product_limit'           => isset($row['product_limit'])
                                            ? (int) $row['product_limit'] : null,
            'access_to_quotations'    => (bool) ($row['access_to_quotations'] ?? false),
            'allow_bulk_pricing'      => (bool) ($row['allow_bulk_pricing'] ?? false),
            'subscription_started'    => $row['subscription_started'],
            'subscription_expires_at' => $row['subscription_expires_at'],
            'created_at'              => $row['created_at'],
        ];
    }
}
