<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * User Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - User retrieval
 * - Authentication helpers
 * - Password reset
 * - App login codes
 * - Dashboard summary
 * - Account settings
 * - Profile updates
 *
 */

class User
{
    // -------------------
    // Constructor
    // -------------------

    public function __construct(
        private PDO $pdo
    ) {}

    // ==========================================================
    // BASIC FINDERS
    // ==========================================================

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_users
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Vendor-application flags for /auth/me, so the app can tell "never
     * applied" apart from "pending"/"approved"/"rejected" without needing
     * the vendor role (a pending applicant is still role_id=4).
     */
    public function getVendorStatusFlags(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT status FROM isk_vendors WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $status = $stmt->fetchColumn();

        return [
            'vendor_status'        => $status !== false ? $status : null,
            'is_vendor_capable'    => $status !== false,
            'can_switch_to_vendor' => $status === 'approved',
        ];
    }

    // ==========================================================
    // CREATE USER
    // ==========================================================

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_users
            (
                first_name,
                last_name,
                email,
                phone,
                password,
                role_id,
                is_active,
                created_at,
                updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        $stmt->execute([
            $data['first_name'],
            $data['last_name'] ?? null,
            $data['email'],
            $data['phone'] ?? null,
            $data['password'], // already hashed
            $data['role_id'],
            $data['is_active'] ?? 1,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // DASHBOARD
    // ==========================================================

    public function getDashboardSummary(int $userId): array
    {
        $ordersStmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM isk_orders 
            WHERE user_id = ?
        ");
        $ordersStmt->execute([$userId]);
        $totalOrders = (int)$ordersStmt->fetchColumn();

        $pendingStmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_orders
            WHERE user_id = ?
              AND status IN ('pending','processing')
        ");
        $pendingStmt->execute([$userId]);
        $pendingOrders = (int)$pendingStmt->fetchColumn();

        $wishlistStmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_wishlists
            WHERE user_id = ?
        ");
        $wishlistStmt->execute([$userId]);
        $wishlistCount = (int)$wishlistStmt->fetchColumn();

        return [
            'total_orders'   => $totalOrders,
            'pending_orders' => $pendingOrders,
            'wishlist_items' => $wishlistCount,
        ];
    }

    // ==========================================================
    // ACCOUNT SETTINGS
    // ==========================================================

    public function getAccountSettings(int $userId): array
    {
        // gender lives on isk_user_profiles, not isk_users — selecting
        // u.gender previously threw "Unknown column" on every call.
        // address_line_1/address_line_2/postal_code never existed on
        // isk_user_profiles either. city/county_id/location_id were also
        // never real columns (confirmed via DESCRIBE) — the website's own
        // App\Models\Client\Address (same isk_user_profiles table) only
        // ever writes county + delivery_location, which mirrors this fix.
        $stmt = $this->pdo->prepare("
            SELECT
                u.id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                p.gender,
                p.street_address,
                p.delivery_location,
                p.county
            FROM isk_users u
            LEFT JOIN isk_user_profiles p
                ON p.user_id = u.id
            WHERE u.id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return [];
        }

        return [
            'user' => [
                'id'         => (int)$user['id'],
                'first_name' => $user['first_name'],
                'last_name'  => $user['last_name'],
                'email'      => $user['email'],
                'phone'      => $user['phone'],
                'gender'     => $user['gender'],
            ],
            'profile' => [
                'address_line_1'    => $user['street_address'],
                'county'            => $user['county'],
                'delivery_location' => $user['delivery_location'],
            ]
        ];
    }

    // ==========================================================
    // UPDATE ACCOUNT SETTINGS
    // ==========================================================

    public function updateAccountSettings(int $userId, array $data): bool
    {
        $this->pdo->beginTransaction();

        try {

            // -------------------
            // Update Users Table
            // -------------------

            // gender was previously (incorrectly) set on isk_users, which
            // has no such column — moved to isk_user_profiles below.
            $stmt = $this->pdo->prepare("
                UPDATE isk_users
                SET first_name = ?,
                    last_name  = ?,
                    email      = ?,
                    phone      = ?,
                    updated_at = NOW()
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $data['first_name'],
                $data['last_name'] ?? null,
                $data['email'],
                $data['phone'] ?? null,
                $userId
            ]);

            // -------------------
            // Update or Insert Profile
            // -------------------

            $profileExists = $this->pdo->prepare("
                SELECT id FROM isk_user_profiles WHERE user_id = ?
            ");
            $profileExists->execute([$userId]);

            // address_line_1/address_line_2/postal_code never existed as
            // columns on isk_user_profiles — every call to this method
            // threw "Unknown column" before reaching either branch below.
            // street_address/city/county_id/location_id are the real,
            // currently-existing columns this now writes to.
            if ($profileExists->fetch()) {

                $updateProfile = $this->pdo->prepare("
                    UPDATE isk_user_profiles
                    SET gender             = ?,
                        street_address     = ?,
                        delivery_location  = ?,
                        county             = ?
                    WHERE user_id = ?
                ");

                $updateProfile->execute([
                    $data['gender'] ?? null,
                    $data['address_line_1'] ?? null,
                    $data['delivery_location'] ?? null,
                    $data['county'] ?? null,
                    $userId
                ]);

            } else {

                $insertProfile = $this->pdo->prepare("
                    INSERT INTO isk_user_profiles
                    (user_id, gender, street_address, delivery_location, county)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $insertProfile->execute([
                    $userId,
                    $data['gender'] ?? null,
                    $data['address_line_1'] ?? null,
                    $data['delivery_location'] ?? null,
                    $data['county'] ?? null,
                ]);
            }

            $this->pdo->commit();
            return true;

        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // AUTH HELPERS
    // ==========================================================

    public function updatePassword(int $id, string $hash): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET password = ?,
                password_reset_code = NULL,
                password_reset_expires_at = NULL,
                updated_at = NOW()
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$hash, $id]);
    }

    public function setPasswordResetCode(int $id, string $code, string $expiresAt): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET password_reset_code = ?,
                password_reset_expires_at = ?
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$code, $expiresAt, $id]);
    }

    // -------------------
    // Validate Password Reset Code
    // -------------------

    public function validatePasswordResetCode(int $id, string $code): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT password_reset_expires_at
            FROM isk_users
            WHERE id = ?
              AND password_reset_code = ?
            LIMIT 1
        ");

        $stmt->execute([$id, $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $expiresAt = $row['password_reset_expires_at'];

        if (!$expiresAt) {
            return false;
        }

        return strtotime($expiresAt) >= time();
    }

    public function clearPasswordResetCode(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET password_reset_code = NULL,
                password_reset_expires_at = NULL
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$id]);
    }

    public function setTwoFactorCode(int $id, string $code, string $expiresAt): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET twofa_code = ?,
                twofa_expires_at = ?
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$code, $expiresAt, $id]);
    }

    // -------------------
    // Validate Two-Factor Code
    // -------------------

    public function validateTwoFactorCode(int $id, string $code): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT twofa_expires_at
            FROM isk_users
            WHERE id = ?
              AND twofa_code = ?
            LIMIT 1
        ");

        $stmt->execute([$id, $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $expiresAt = $row['twofa_expires_at'];

        if (!$expiresAt) {
            return false;
        }

        return strtotime($expiresAt) >= time();
    }

    public function clearTwoFactorCode(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET twofa_code = NULL,
                twofa_expires_at = NULL
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$id]);
    }

    public function setAppLoginCode(int $id, string $code, string $expiresAt): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET app_login_code = ?,
                app_login_expires_at = ?
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$code, $expiresAt, $id]);
    }

    public function findByAppLoginCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_users
            WHERE app_login_code = ?
            LIMIT 1
        ");

        $stmt->execute([$code]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function clearAppLoginCode(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_users
            SET app_login_code = NULL,
                app_login_expires_at = NULL
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$id]);
    }

    // ==========================================================
    // ACTIVE CHECK
    // ==========================================================

    /**
     * Check whether a user account is considered active.
     *
     * The database schema changed when the site migrated to Laravel.
     *
     * OLD schema (isokoni_marketplace — was working):
     *   Column: is_active tinyint(1) DEFAULT 1
     *   Active when: is_active = 1
     *
     * NEW schema (isk_isokoni — current):
     *   Column is_active was REMOVED entirely.
     *   Replaced by: status enum('active','suspended','pending') DEFAULT 'active'
     *   Active when: status = 'active'
     *
     * Because the API's SELECT * returns whatever columns exist, we check
     * which schema is in use by looking at which key is present in the row.
     */
    public function isActive(array $user): bool
    {
        // New schema: status enum('active','suspended','pending')
        if (array_key_exists('status', $user)) {
            return $user['status'] === 'active';
        }

        // Old schema fallback: is_active tinyint(1)
        return (int)($user['is_active'] ?? 0) === 1;
    }
}
