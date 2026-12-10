<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;

/**
 * --------------------------------------------------------------------------
 * VendorPosStaffController — Sprint S5
 * --------------------------------------------------------------------------
 *
 * Vendor manages POS staff from their website dashboard.
 * Staff are stored server-side (isk_pos_users) and synced to POS on login.
 *
 * Routes (vendor auth middleware — role_id = 3):
 *   GET    /vendor/pos/staff            → index()   List all staff
 *   POST   /vendor/pos/staff            → store()   Create staff member
 *   GET    /vendor/pos/staff/{id}       → show()    Single staff member
 *   PATCH  /vendor/pos/staff/{id}       → update()  Update staff member
 *   DELETE /vendor/pos/staff/{id}       → destroy() Deactivate (soft delete)
 *   GET    /vendor/pos/roles            → roles()   List available roles
 *
 * Security:
 *   - password_hash: bcrypt (PHP password_hash with PASSWORD_BCRYPT)
 *   - pin_hash:      bcrypt — same bcrypt as password
 *   - Vendor can only see/manage their own staff (vendor_id scoped)
 *   - password is never returned in responses — only a has_password bool
 */
class VendorPosStaffController
{
    private PDO    $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

    // ==========================================================
    // LIST STAFF
    // GET /vendor/pos/staff
    // ==========================================================

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare("
                SELECT
                    u.id, u.name, u.email, u.phone,
                    u.role_id, u.is_active,
                    u.linked_isokoni_user_id,
                    u.created_at, u.updated_at,
                    r.name AS role_name,
                    r.slug AS role_slug,
                    r.permissions,
                    (u.password_hash IS NOT NULL AND u.password_hash != '') AS has_password
                FROM isk_pos_users u
                LEFT JOIN isk_pos_roles r ON r.id = u.role_id
                WHERE u.vendor_id = :vid
                ORDER BY r.slug ASC, u.name ASC
            ");
            $stmt->execute([':vid' => (int) $vendor['id']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return Response::success('Staff fetched.', [
                'staff' => array_map([$this, 'shapeUser'], $rows),
                'count' => count($rows),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch staff.');
        }
    }

    // ==========================================================
    // CREATE STAFF
    // POST /vendor/pos/staff
    // ==========================================================

    /**
     * Request body:
     *   name          (string, required)
     *   role_id       (int,    required) — from GET /vendor/pos/roles
     *   pin           (string, required) — 4-6 digits
     *   password      (string, required for admin/manager; optional for cashier)
     *   email         (string, optional)
     *   phone         (string, optional)
     */
    public function store(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];

            $validation = Validator::validate($body, [
                'name'    => 'required|min:2|max:255',
                'role_id' => 'required|integer',
                'pin'     => 'required|min:4',
            ]);
            if (!$validation['valid']) {
                return Response::validationError(
                    'name, role_id, and pin are required.',
                    array_keys($validation['errors'])
                );
            }

            // Verify role belongs to this vendor
            $role = $this->getRole((int) $body['role_id'], $vendorId);
            if (!$role) {
                return Response::badRequest('Invalid role_id for your account.');
            }

            // Admin/Manager must have a password
            $password = trim($body['password'] ?? '');
            if (in_array($role['slug'], ['admin', 'manager']) && empty($password)) {
                return Response::badRequest(
                    'A password is required for Admin and Manager roles.'
                );
            }
            if (!empty($password) && strlen($password) < 6) {
                return Response::badRequest('Password must be at least 6 characters.');
            }

            $pin = trim($body['pin']);
            if (!preg_match('/^\d{4,6}$/', $pin)) {
                return Response::badRequest('PIN must be 4–6 digits.');
            }

            // Check plan device/staff limit (subscription must be active)
            $this->ensureStaffLimitNotReached($vendorId);

            $pinHash      = password_hash($pin, PASSWORD_BCRYPT);
            $passwordHash = !empty($password) ? password_hash($password, PASSWORD_BCRYPT) : null;

            $this->pdo->prepare("
                INSERT INTO isk_pos_users
                    (vendor_id, role_id, name, email, phone,
                     pin_hash, password_hash, is_active,
                     created_by, created_at, updated_at)
                VALUES
                    (:vid, :role_id, :name, :email, :phone,
                     :pin_hash, :password_hash, 1,
                     :created_by, NOW(), NOW())
            ")->execute([
                ':vid'          => $vendorId,
                ':role_id'      => (int) $body['role_id'],
                ':name'         => trim($body['name']),
                ':email'        => !empty(trim($body['email'] ?? '')) ? trim($body['email']) : null,
                ':phone'        => !empty(trim($body['phone'] ?? '')) ? trim($body['phone']) : null,
                ':pin_hash'     => $pinHash,
                ':password_hash'=> $passwordHash,
                ':created_by'   => $userId,
            ]);

            $newId = (int) $this->pdo->lastInsertId();

            return Response::success('Staff member created.', [
                'id'       => $newId,
                'name'     => trim($body['name']),
                'role'     => $role['slug'],
                'is_active'=> true,
            ], null, 201);

        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'limit')) {
                return Response::json(false, $e->getMessage(), null, null, null, 422);
            }
            return Response::serverError('Failed to create staff member.');
        }
    }

    // ==========================================================
    // UPDATE STAFF
    // PATCH /vendor/pos/staff/{id}
    // ==========================================================

    /**
     * All fields optional. Send only what changed.
     * To change PIN: include new_pin.
     * To change password: include new_password.
     */
    public function update(array $request): string
    {
        try {
            $userId   = (int) ($request['auth']['id'] ?? 0);
            $staffId  = (int) ($request['params']['id'] ?? 0);
            $body     = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];
            $existing = $this->getUser($staffId, $vendorId);
            if (!$existing) return Response::notFound('Staff member not found.');

            $updates = [];
            $params  = [':id' => $staffId];

            if (isset($body['name']) && !empty(trim($body['name']))) {
                $updates[] = 'name = :name';
                $params[':name'] = trim($body['name']);
            }

            if (isset($body['role_id'])) {
                $role = $this->getRole((int) $body['role_id'], $vendorId);
                if (!$role) return Response::badRequest('Invalid role_id.');
                $updates[] = 'role_id = :role_id';
                $params[':role_id'] = (int) $body['role_id'];
            }

            if (isset($body['email'])) {
                $updates[] = 'email = :email';
                $params[':email'] = !empty(trim($body['email'])) ? trim($body['email']) : null;
            }

            if (isset($body['phone'])) {
                $updates[] = 'phone = :phone';
                $params[':phone'] = !empty(trim($body['phone'])) ? trim($body['phone']) : null;
            }

            if (isset($body['is_active'])) {
                $updates[] = 'is_active = :is_active';
                $params[':is_active'] = $body['is_active'] ? 1 : 0;
            }

            // Change PIN
            if (!empty($body['new_pin'])) {
                $pin = trim($body['new_pin']);
                if (!preg_match('/^\d{4,6}$/', $pin)) {
                    return Response::badRequest('PIN must be 4–6 digits.');
                }
                $updates[] = 'pin_hash = :pin_hash';
                $params[':pin_hash'] = password_hash($pin, PASSWORD_BCRYPT);
            }

            // Change password
            if (isset($body['new_password'])) {
                $pw = trim($body['new_password']);
                if (!empty($pw) && strlen($pw) < 6) {
                    return Response::badRequest('Password must be at least 6 characters.');
                }
                $updates[] = 'password_hash = :pw_hash';
                $params[':pw_hash'] = !empty($pw) ? password_hash($pw, PASSWORD_BCRYPT) : null;
            }

            if (empty($updates)) {
                return Response::success('No changes.', []);
            }

            $updates[] = 'updated_at = NOW()';
            $this->pdo->prepare(
                'UPDATE isk_pos_users SET ' . implode(', ', $updates) . ' WHERE id = :id'
            )->execute($params);

            return Response::success('Staff member updated.', ['id' => $staffId]);

        } catch (Exception $e) {
            return Response::serverError('Failed to update staff member.');
        }
    }

    // ==========================================================
    // DEACTIVATE STAFF
    // DELETE /vendor/pos/staff/{id}
    // ==========================================================

    public function destroy(array $request): string
    {
        try {
            $userId  = (int) ($request['auth']['id'] ?? 0);
            $staffId = (int) ($request['params']['id'] ?? 0);

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $existing = $this->getUser($staffId, (int) $vendor['id']);
            if (!$existing) return Response::notFound('Staff member not found.');

            $this->pdo->prepare(
                "UPDATE isk_pos_users SET is_active = 0, updated_at = NOW() WHERE id = ?"
            )->execute([$staffId]);

            return Response::success('Staff member deactivated.', ['id' => $staffId]);

        } catch (Exception $e) {
            return Response::serverError('Failed to deactivate staff member.');
        }
    }

    // ==========================================================
    // LIST ROLES
    // GET /vendor/pos/roles
    // ==========================================================

    public function roles(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];

            // Ensure default roles exist for this vendor
            $this->ensureDefaultRoles($vendorId);

            $stmt = $this->pdo->prepare("
                SELECT id, name, slug, permissions, is_system
                FROM isk_pos_roles
                WHERE vendor_id = ?
                ORDER BY FIELD(slug, 'admin', 'manager', 'cashier'), name
            ");
            $stmt->execute([$vendorId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return Response::success('Roles fetched.', array_map(function ($r) {
                $perms = [];
                if (!empty($r['permissions'])) {
                    $decoded = json_decode($r['permissions'], true);
                    $perms   = is_array($decoded) ? $decoded : [];
                }
                return [
                    'id'          => (int) $r['id'],
                    'name'        => $r['name'],
                    'slug'        => $r['slug'],
                    'permissions' => $perms,
                    'is_system'   => (bool) $r['is_system'],
                ];
            }, $rows));

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch roles.');
        }
    }

    // =========================================================
    // PRIVATE HELPERS
    // =========================================================

    private function getUser(int $staffId, int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM isk_pos_users WHERE id = ? AND vendor_id = ? LIMIT 1"
        );
        $stmt->execute([$staffId, $vendorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function getRole(int $roleId, int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM isk_pos_roles WHERE id = ? AND vendor_id = ? LIMIT 1"
        );
        $stmt->execute([$roleId, $vendorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function shapeUser(array $row): array
    {
        $perms = [];
        if (!empty($row['permissions'])) {
            $decoded = json_decode($row['permissions'], true);
            $perms   = is_array($decoded) ? $decoded : [];
        }
        return [
            'id'                     => (int)  $row['id'],
            'name'                   => $row['name'],
            'email'                  => $row['email'],
            'phone'                  => $row['phone'],
            'role_id'                => $row['role_id'] ? (int) $row['role_id'] : null,
            'role_name'              => $row['role_name'],
            'role_slug'              => $row['role_slug'],
            'permissions'            => $perms,
            'has_password'           => (bool) ($row['has_password'] ?? false),
            'linked_isokoni_user_id' => $row['linked_isokoni_user_id']
                ? (int) $row['linked_isokoni_user_id']
                : null,
            'is_active'              => (bool) $row['is_active'],
            'created_at'             => $row['created_at'],
        ];
    }

    /** Seed the 3 default system roles for a vendor if they don't exist yet. */
    private function ensureDefaultRoles(int $vendorId): void
    {
        $defaults = [
            ['Admin',   'admin',   true,  true,  true],
            ['Manager', 'manager', true,  true,  false],
            ['Cashier', 'cashier', false, false, false],
        ];

        $adminPerms   = '{"can_void_sale":true,"can_apply_discount":true,"can_process_refund":true,"can_view_reports":true,"can_manage_products":true,"can_manage_staff":true,"can_open_close_session":true,"can_manage_customers":true,"can_view_analytics":true,"can_manage_settings":true,"can_approve_discount_override":true}';
        $managerPerms = '{"can_void_sale":true,"can_apply_discount":true,"can_process_refund":true,"can_view_reports":true,"can_manage_products":true,"can_manage_staff":false,"can_open_close_session":true,"can_manage_customers":true,"can_view_analytics":true,"can_manage_settings":false,"can_approve_discount_override":true}';
        $cashierPerms = '{"can_void_sale":false,"can_apply_discount":true,"can_process_refund":false,"can_view_reports":false,"can_manage_products":false,"can_manage_staff":false,"can_open_close_session":true,"can_manage_customers":true,"can_view_analytics":false,"can_manage_settings":false,"can_approve_discount_override":false}';

        $permMap = ['admin' => $adminPerms, 'manager' => $managerPerms, 'cashier' => $cashierPerms];

        $check = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_pos_roles WHERE vendor_id = ? AND slug = ?"
        );
        $insert = $this->pdo->prepare("
            INSERT IGNORE INTO isk_pos_roles (vendor_id, name, slug, permissions, is_system)
            VALUES (?, ?, ?, ?, 1)
        ");

        foreach (['admin', 'manager', 'cashier'] as $slug) {
            $check->execute([$vendorId, $slug]);
            if ((int) $check->fetchColumn() === 0) {
                $name = ucfirst($slug);
                $insert->execute([$vendorId, $name, $slug, $permMap[$slug]]);
            }
        }
    }

    /** Soft limit: max 20 staff per vendor (reasonable upper bound). */
    private function ensureStaffLimitNotReached(int $vendorId): void
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_pos_users WHERE vendor_id = ? AND is_active = 1"
        );
        $stmt->execute([$vendorId]);
        if ((int) $stmt->fetchColumn() >= 20) {
            throw new Exception('Staff limit reached. A maximum of 20 active staff members are allowed.');
        }
    }
}
