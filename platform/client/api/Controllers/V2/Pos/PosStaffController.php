<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;

/*
 * PosStaffController
 *
 * Staff management is done entirely on the POS. The website shows the same
 * data by reading from isk_pos_users scoped to the vendor. The vendor
 * (super admin / store owner) is the Isokoni account holder and is managed
 * only on the website — they are never in isk_pos_users.
 *
 * Routes (POS bearer token required):
 *   GET    /pos/staff/roles  → roles()    Fetch role list
 *   GET    /pos/staff        → index()    Fetch all staff (with hashes for local auth)
 *   POST   /pos/staff        → create()   Create a new staff member from POS
 *   PATCH  /pos/staff/{id}   → update()   Edit staff member details / PIN
 *   DELETE /pos/staff/{id}   → destroy()  Soft-delete (deactivate) staff member
 *
 * Security:
 *   - pin_hash is stored as a bcrypt hash server-side using PASSWORD_BCRYPT.
 *   - Hashes are returned to the POS over HTTPS and stored in local SQLite
 *     for offline PIN login — they cannot be reversed.
 *   - The owner/super admin (isk_vendors) is never in isk_pos_users and
 *     cannot be deleted or modified through these endpoints.
 */
class PosStaffController
{
    private PDO $pdo;
    private Vendor $vendor;
    private PosSubscription $subscription;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->vendor       = new Vendor($pdo);
        $this->subscription = new PosSubscription($pdo);
    }

    // ==========================================================
    // GET /pos/staff
    // ==========================================================

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];

            $stmt = $this->pdo->prepare("
                SELECT
                    u.id,
                    u.name,
                    u.email,
                    u.phone,
                    u.role_id,
                    u.pin_hash,
                    u.password_hash,
                    u.linked_isokoni_user_id,
                    u.is_active,
                    u.updated_at,
                    r.name        AS role_name,
                    r.slug        AS role_slug,
                    r.permissions AS role_permissions
                FROM isk_pos_users u
                LEFT JOIN isk_pos_roles r ON r.id = u.role_id
                WHERE u.vendor_id = :vid
                ORDER BY r.slug ASC, u.name ASC
            ");
            $stmt->execute([':vid' => $vendorId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $staff = array_map(function ($row) {
                $perms = [];
                if (!empty($row['role_permissions'])) {
                    $decoded = json_decode($row['role_permissions'], true);
                    $perms   = is_array($decoded) ? $decoded : [];
                }
                return [
                    'id'                     => (int)  $row['id'],
                    'name'                   => $row['name'],
                    'email'                  => $row['email'],
                    'phone'                  => $row['phone'],
                    'role_id'                => $row['role_id'] ? (int) $row['role_id'] : null,
                    'role_name'              => $row['role_name'] ?? 'Cashier',
                    'role_slug'              => $row['role_slug'] ?? 'cashier',
                    'permissions'            => $perms,
                    'pin_hash'               => $row['pin_hash'],
                    'password_hash'          => $row['password_hash'],
                    'linked_isokoni_user_id' => $row['linked_isokoni_user_id']
                        ? (int) $row['linked_isokoni_user_id']
                        : null,
                    'is_active'              => (bool) $row['is_active'],
                    'updated_at'             => $row['updated_at'],
                ];
            }, $rows);

            return Response::success('Staff fetched.', [
                'staff'     => $staff,
                'count'     => count($staff),
                'synced_at' => date('Y-m-d\TH:i:s\Z'),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch staff.');
        }
    }

    // ==========================================================
    // POST /pos/staff
    // ==========================================================

    public function create(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $validation = Validator::validate($body, [
                'name'    => 'required',
                'role_id' => 'required|integer',
                'pin'     => 'required',
            ]);
            if (!$validation['valid']) {
                return Response::validationError(
                    'name, role_id and pin are required.',
                    array_keys($validation['errors'])
                );
            }

            $vendorId = (int) $vendor['id'];
            $pin      = trim($body['pin']);

            if (strlen($pin) < 4 || strlen($pin) > 6) {
                return Response::badRequest('PIN must be 4–6 digits.');
            }

            // Verify role belongs to this vendor.
            // POS devices send a role_id that is a LOCAL id and will not match
            // this vendor's server role ids, so we resolve in three steps:
            //   1. Try the given role_id for this vendor.
            //   2. Fall back to matching role_slug for this vendor.
            //   3. As a last resort, create the role for this vendor from the
            //      slug so the staff member can still be saved.
            $reqRoleId = (int) ($body['role_id'] ?? 0);
            $reqSlug   = strtolower(trim((string) ($body['role_slug'] ?? '')));
            if ($reqSlug === '' || !in_array($reqSlug, ['admin', 'manager', 'cashier'], true)) {
                $reqSlug = 'cashier';
            }

            $roleStmt = $this->pdo->prepare(
                "SELECT id, slug FROM isk_pos_roles WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $roleStmt->execute([$reqRoleId, $vendorId]);
            $role = $roleStmt->fetch(PDO::FETCH_ASSOC);

            if (!$role) {
                $slugStmt = $this->pdo->prepare(
                    "SELECT id, slug FROM isk_pos_roles WHERE slug = ? AND vendor_id = ? LIMIT 1"
                );
                $slugStmt->execute([$reqSlug, $vendorId]);
                $role = $slugStmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$role) {
                // Create the role for this vendor from the slug.
                $roleName = ucfirst($reqSlug);
                $this->pdo->prepare(
                    "INSERT INTO isk_pos_roles (vendor_id, name, slug, permissions, is_system, created_at, updated_at)
                     VALUES (?, ?, ?, '{}', 0, NOW(), NOW())"
                )->execute([$vendorId, $roleName, $reqSlug]);
                $role = [
                    'id'   => (int) $this->pdo->lastInsertId(),
                    'slug' => $reqSlug,
                ];
            }

            $resolvedRoleId = (int) $role['id'];

            $pinHash  = password_hash($pin, PASSWORD_BCRYPT);
            $pwHash   = null;
            if (!empty(trim($body['password'] ?? ''))) {
                $pwHash = password_hash(trim($body['password']), PASSWORD_BCRYPT);
            }

            $this->pdo->prepare("
                INSERT INTO isk_pos_users
                    (vendor_id, name, email, phone, role_id, pin_hash,
                     password_hash, is_active, created_at, updated_at)
                VALUES
                    (:vendor_id, :name, :email, :phone, :role_id, :pin_hash,
                     :password_hash, 1, NOW(), NOW())
            ")->execute([
                ':vendor_id'     => $vendorId,
                ':name'          => trim($body['name']),
                ':email'         => !empty(trim($body['email'] ?? '')) ? trim($body['email']) : null,
                ':phone'         => !empty(trim($body['phone'] ?? '')) ? trim($body['phone']) : null,
                ':role_id'       => $resolvedRoleId,
                ':pin_hash'      => $pinHash,
                ':password_hash' => $pwHash,
            ]);

            $newId = (int) $this->pdo->lastInsertId();

            return Response::success('Staff member created.', [
                'id'        => $newId,
                'pin_hash'  => $pinHash,
                'role_id'   => $resolvedRoleId,
                'role_slug' => $role['slug'] ?? $reqSlug,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to create staff member.');
        }
    }

    // ==========================================================
    // PATCH /pos/staff/{id}
    // ==========================================================

    public function update(array $request): string
    {
        try {
            $userId    = (int) ($request['auth']['id'] ?? 0);
            $staffId   = (int) ($request['params']['id'] ?? 0);
            $body      = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];

            // Verify staff member belongs to this vendor
            $existing = $this->pdo->prepare(
                "SELECT id FROM isk_pos_users WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $existing->execute([$staffId, $vendorId]);
            if (!$existing->fetch()) {
                return Response::notFound('Staff member not found.');
            }

            $fields = ['updated_at = NOW()'];
            $params = [':id' => $staffId];

            if (!empty(trim($body['name'] ?? ''))) {
                $fields[] = 'name = :name';
                $params[':name'] = trim($body['name']);
            }
            if (array_key_exists('email', $body)) {
                $fields[] = 'email = :email';
                $params[':email'] = !empty(trim($body['email'])) ? trim($body['email']) : null;
            }
            if (array_key_exists('phone', $body)) {
                $fields[] = 'phone = :phone';
                $params[':phone'] = !empty(trim($body['phone'])) ? trim($body['phone']) : null;
            }
            if (!empty($body['role_id']) || !empty($body['role_slug'])) {
                // Resolve the role the same way create() does: try role_id for
                // this vendor, then role_slug, then create from slug. POS sends
                // a local role_id that will not match server ids, so role_slug
                // is the reliable key.
                $reqRoleId = (int) ($body['role_id'] ?? 0);
                $reqSlug   = strtolower(trim((string) ($body['role_slug'] ?? '')));
                if ($reqSlug !== '' && !in_array($reqSlug, ['admin', 'manager', 'cashier'], true)) {
                    $reqSlug = '';
                }

                $rStmt = $this->pdo->prepare(
                    "SELECT id FROM isk_pos_roles WHERE id = ? AND vendor_id = ? LIMIT 1"
                );
                $rStmt->execute([$reqRoleId, $vendorId]);
                $rRole = $rStmt->fetch(PDO::FETCH_ASSOC);

                if (!$rRole && $reqSlug !== '') {
                    $rsStmt = $this->pdo->prepare(
                        "SELECT id FROM isk_pos_roles WHERE slug = ? AND vendor_id = ? LIMIT 1"
                    );
                    $rsStmt->execute([$reqSlug, $vendorId]);
                    $rRole = $rsStmt->fetch(PDO::FETCH_ASSOC);
                }

                if (!$rRole && $reqSlug !== '') {
                    $this->pdo->prepare(
                        "INSERT INTO isk_pos_roles (vendor_id, name, slug, permissions, is_system, created_at, updated_at)
                         VALUES (?, ?, ?, '{}', 0, NOW(), NOW())"
                    )->execute([$vendorId, ucfirst($reqSlug), $reqSlug]);
                    $rRole = ['id' => (int) $this->pdo->lastInsertId()];
                }

                if ($rRole) {
                    $fields[] = 'role_id = :role_id';
                    $params[':role_id'] = (int) $rRole['id'];
                }
            }
            if (array_key_exists('is_active', $body)) {
                $fields[] = 'is_active = :is_active';
                $params[':is_active'] = $body['is_active'] ? 1 : 0;
            }

            // PIN change — only update if a new PIN was provided
            $newPinHash = null;
            if (!empty(trim($body['pin'] ?? ''))) {
                $pin = trim($body['pin']);
                if (strlen($pin) < 4 || strlen($pin) > 6) {
                    return Response::badRequest('PIN must be 4–6 digits.');
                }
                $newPinHash = password_hash($pin, PASSWORD_BCRYPT);
                $fields[]   = 'pin_hash = :pin_hash';
                $params[':pin_hash'] = $newPinHash;
            }
            if (!empty(trim($body['password'] ?? ''))) {
                $fields[]   = 'password_hash = :password_hash';
                $params[':password_hash'] = password_hash(trim($body['password']), PASSWORD_BCRYPT);
            }

            $sql = 'UPDATE isk_pos_users SET ' . implode(', ', $fields) . ' WHERE id = :id';
            $this->pdo->prepare($sql)->execute($params);

            // Return the resolved role so the POS stays in sync.
            $roleOut = $this->pdo->prepare(
                "SELECT r.id, r.slug FROM isk_pos_users u
                 LEFT JOIN isk_pos_roles r ON r.id = u.role_id
                 WHERE u.id = ? LIMIT 1"
            );
            $roleOut->execute([$staffId]);
            $roleRow = $roleOut->fetch(PDO::FETCH_ASSOC) ?: [];

            return Response::success('Staff member updated.', [
                'id'        => $staffId,
                'pin_hash'  => $newPinHash,
                'role_id'   => isset($roleRow['id']) ? (int) $roleRow['id'] : null,
                'role_slug' => $roleRow['slug'] ?? null,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to update staff member.');
        }
    }

    // ==========================================================
    // DELETE /pos/staff/{id}  — soft delete (deactivate)
    // ==========================================================

    public function destroy(array $request): string
    {
        try {
            $userId  = (int) ($request['auth']['id'] ?? 0);
            $staffId = (int) ($request['params']['id'] ?? 0);

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $vendorId = (int) $vendor['id'];

            $existing = $this->pdo->prepare(
                "SELECT id FROM isk_pos_users WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $existing->execute([$staffId, $vendorId]);
            if (!$existing->fetch()) {
                return Response::notFound('Staff member not found.');
            }

            $this->pdo->prepare(
                "UPDATE isk_pos_users SET is_active = 0, updated_at = NOW() WHERE id = ?"
            )->execute([$staffId]);

            return Response::success('Staff member deactivated.');

        } catch (Exception $e) {
            return Response::serverError('Failed to deactivate staff member.');
        }
    }

    // ==========================================================
    // GET /pos/staff/roles
    // ==========================================================

    public function roles(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare("
                SELECT id, name, slug, permissions, is_system
                FROM isk_pos_roles
                WHERE vendor_id = ?
                ORDER BY FIELD(slug, 'admin', 'manager', 'cashier'), name
            ");
            $stmt->execute([(int) $vendor['id']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $roles = array_map(function ($r) {
                $perms = [];
                if (!empty($r['permissions'])) {
                    $decoded = json_decode($r['permissions'], true);
                    $perms   = is_array($decoded) ? $decoded : [];
                }
                return [
                    'id'          => (int)  $r['id'],
                    'name'        => $r['name'],
                    'slug'        => $r['slug'],
                    'permissions' => $perms,
                    'is_system'   => (bool) $r['is_system'],
                ];
            }, $rows);

            return Response::success('Roles fetched.', $roles);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch roles.');
        }
    }
}
