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
 * PosSupplierController
 *
 * Manages supplier records synced from the POS app.
 * Accepts POS Bearer token auth (same as all other /pos/ routes).
 *
 * Routes:
 *   GET   /pos/suppliers        index()   list suppliers for this vendor
 *   POST  /pos/suppliers        store()   create or upsert a supplier
 *   PATCH /pos/suppliers/{id}   update()  update an existing supplier
 */
class PosSupplierController
{
    private PDO             $pdo;
    private Vendor          $vendor;
    private PosSubscription $subscription;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->vendor       = new Vendor($pdo);
        $this->subscription = new PosSubscription($pdo);
    }

    /* ==========================================================
       LIST
       GET /pos/suppliers  [auth]
       ========================================================== */
    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare("
                SELECT id, name, contact_name, phone, email,
                       address, city, is_active, created_at
                FROM isk_pos_suppliers
                WHERE vendor_id = ?
                ORDER BY name ASC
            ");
            $stmt->execute([$vendor['id']]);

            return Response::success('Suppliers.', [
                'suppliers' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch suppliers.');
        }
    }

    /* ==========================================================
       CREATE / UPSERT
       POST /pos/suppliers  [auth]

       Body: { name, contact_name?, phone?, email?, address?, is_active? }

       If a supplier with the same name already exists for this vendor,
       returns the existing record (idempotent — safe to retry).
       ========================================================== */
    public function store(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $validation = Validator::validate($body, ['name' => 'required|max:255']);
            if (!$validation['valid']) {
                return Response::validationError('name is required.', ['name']);
            }

            $name = trim($body['name']);

            /* Idempotency — return existing supplier if same name already exists */
            $dupStmt = $this->pdo->prepare(
                "SELECT id FROM isk_pos_suppliers WHERE vendor_id = ? AND name = ? LIMIT 1"
            );
            $dupStmt->execute([$vendor['id'], $name]);
            $existingId = $dupStmt->fetchColumn();
            if ($existingId) {
                return Response::success('Supplier already exists.', [
                    'id'        => (int) $existingId,
                    'duplicate' => true,
                ]);
            }

            $this->pdo->prepare("
                INSERT INTO isk_pos_suppliers
                    (vendor_id, name, contact_name, phone, email, address, is_active, synced_at, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ")->execute([
                $vendor['id'],
                $name,
                $body['contact_name'] ?? null,
                $body['phone']        ?? null,
                ($body['email'] ?? null) ?: null,
                $body['address']      ?? null,
                isset($body['is_active']) ? (int) $body['is_active'] : 1,
            ]);

            return Response::success('Supplier created.', [
                'id'        => (int) $this->pdo->lastInsertId(),
                'duplicate' => false,
            ], statusCode: 201);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /* ==========================================================
       UPDATE
       PATCH /pos/suppliers/{id}  [auth]
       ========================================================== */
    public function update(array $request): string
    {
        try {
            $userId     = (int) ($request['auth']['id'] ?? 0);
            $supplierId = (int) ($request['params']['id'] ?? 0);
            $body       = $request['body'] ?? [];
            $vendor     = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $check = $this->pdo->prepare(
                "SELECT id FROM isk_pos_suppliers WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $check->execute([$supplierId, $vendor['id']]);
            if (!$check->fetchColumn()) return Response::notFound('Supplier not found.');

            $this->pdo->prepare("
                UPDATE isk_pos_suppliers SET
                    name         = COALESCE(:name, name),
                    contact_name = COALESCE(:contact_name, contact_name),
                    phone        = COALESCE(:phone, phone),
                    email        = COALESCE(:email, email),
                    address      = COALESCE(:address, address),
                    is_active    = COALESCE(:is_active, is_active),
                    synced_at    = NOW(),
                    updated_at   = NOW()
                WHERE id = ?
            ")->execute([
                ':name'         => $body['name']         ?? null,
                ':contact_name' => $body['contact_name'] ?? null,
                ':phone'        => $body['phone']        ?? null,
                ':email'        => ($body['email']  ?? null) ?: null,
                ':address'      => $body['address']      ?? null,
                ':is_active'    => isset($body['is_active']) ? (int) $body['is_active'] : null,
                $supplierId,
            ]);

            return Response::success('Supplier updated.', ['id' => $supplierId]);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
