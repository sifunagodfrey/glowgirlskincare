<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;
use Isokoni\Api\Core\Services\PasswordService;

/**
 * --------------------------------------------------------------------------
 * VendorApplication Model
 * ---------------------s-----------------------------------------------------
 *
 * Mirrors the web dashboard's already-working
 * Seller\StoreApplicationController::store() field-for-field: creates a
 * pending isk_stores row and a pending isk_vendors row (plan_id=1,
 * status='pending', is_active=0) linked together. No applicant email is
 * sent here — matches the website exactly, which only fires an admin
 * notification on submission.
 *
 * Tables:
 *   isk_stores   — id, name, slug, email, phone, description, location,
 *                  address, is_active
 *   isk_vendors  — see Vendor.php for full column list
 *
 */
class VendorApplication
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // UNIQUENESS / EXISTENCE CHECKS (mirror Laravel validation rules)
    // ==========================================================

    public function emailExists(string $email): bool
    {
        // Rejected applications don't block re-applying — only an
        // active/pending vendor row with this email counts as a conflict.
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM isk_vendors WHERE email = ? AND status != 'rejected' LIMIT 1"
        );
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM isk_product_categories WHERE id = ? LIMIT 1");
        $stmt->execute([$categoryId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Resolves a county id to its name (mirrors
     * SellerRegistrationController's `DB::table('isk_counties')->where('id', ...)`
     * lookup) — returns null if the id doesn't exist.
     */
    public function countyName(int $countyId): ?string
    {
        $stmt = $this->pdo->prepare("SELECT name FROM isk_counties WHERE id = ? LIMIT 1");
        $stmt->execute([$countyId]);
        $name = $stmt->fetchColumn();
        return $name !== false ? (string) $name : null;
    }

    /**
     * Full county list for the registration form's dropdown.
     */
    public function getCounties(): array
    {
        $stmt = $this->pdo->query("SELECT id, name FROM isk_counties ORDER BY name ASC");
        return array_map(
            fn(array $row) => ['id' => (int) $row['id'], 'name' => $row['name']],
            $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []
        );
    }

    // ==========================================================
    // SUBMIT APPLICATION
    // POST /v3/vendor/application  [auth]
    // ==========================================================

    /**
     * @param array $user  the applicant's full isk_users row (first_name/last_name)
     * @param array $data  business_name, email, phone, national_id, location
     *                     (resolved county name), category_id (required);
     *                     store_description?, address? (optional)
     */
    public function create(int $userId, array $user, array $data, ?string $nationalIdPath, ?string $certificatePath): int
    {
        $this->pdo->beginTransaction();

        try {
            $storeSlug = $this->generateSlug($data['business_name']);

            $storeStmt = $this->pdo->prepare("
                INSERT INTO isk_stores
                    (name, slug, email, phone, description, location, address, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0)
            ");
            $storeStmt->execute([
                $data['business_name'],
                $storeSlug,
                $data['email'],
                $data['phone'],
                $data['store_description'] ?? '',
                $data['location'] ?? '',
                $data['address'] ?? '',
            ]);
            $storeId = (int) $this->pdo->lastInsertId();

            // Website generates a second, separate slug (own uniqid()) for
            // the vendor row rather than reusing the store's — mirrored here.
            $vendorSlug = $this->generateSlug($data['business_name']);

            // isk_vendors has three NOT NULL columns the website's own
            // Vendor::create() call never sets explicitly (password_hash,
            // email_verified_at, category_id) — see the class docblock.
            // Vendors authenticate via isk_users/JWT, so password_hash here
            // is a throwaway value nothing ever reads back.
            $placeholderHash = (new PasswordService())->hash(bin2hex(random_bytes(16)));
            $categoryId       = (int) $data['category_id'];

            $vendorStmt = $this->pdo->prepare("
                INSERT INTO isk_vendors
                    (user_id, first_name, last_name, email, phone, national_id,
                     business_name, slug, store_id, store_description, location,
                     category_id, national_id_path, certificate_path,
                     password_hash, email_verified_at,
                     plan_id, status, is_active, created_at, updated_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1, 'pending', 0, NOW(), NOW())
            ");
            $vendorStmt->execute([
                $userId,
                $user['first_name'],
                $user['last_name'],
                $data['email'],
                $data['phone'],
                $data['national_id'],
                $data['business_name'],
                $vendorSlug,
                $storeId,
                $data['store_description'] ?? '',
                $data['location'] ?? '',
                $categoryId,
                $nationalIdPath,
                $certificatePath,
                $placeholderHash,
            ]);
            $vendorId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            return $vendorId;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // SLUG GENERATOR (matches Str::slug($name) . '-' . uniqid())
    // ==========================================================

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        return $slug . '-' . uniqid();
    }
}
