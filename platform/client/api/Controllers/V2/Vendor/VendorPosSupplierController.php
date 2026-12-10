<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;

/*
 * VendorPosSupplierController
 *
 * Vendor views and manages suppliers from the website dashboard.
 * Data comes from isk_pos_suppliers — synced from the POS app.
 *
 * Routes:
 *   GET   /vendor/pos/suppliers       index()
 *   POST  /vendor/pos/suppliers       store()
 *   PATCH /vendor/pos/suppliers/{id}  update()
 *
 * Resolves: Entry 22 (supplier details visible to admin and vendor on website)
 */
class VendorPosSupplierController
{
    private PDO    $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare("
                SELECT id, name, contact_name, phone, email, address, city,
                       tax_pin, payment_terms, is_active, synced_at, created_at
                FROM isk_pos_suppliers
                WHERE vendor_id = ?
                ORDER BY name ASC
            ");
            $stmt->execute([$vendor['id']]);

            return Response::success('Suppliers.', ['suppliers' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch suppliers.');
        }
    }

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

            $this->pdo->prepare("
                INSERT INTO isk_pos_suppliers
                    (vendor_id, name, contact_name, phone, email, address, city, tax_pin, payment_terms, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $vendor['id'], trim($body['name']),
                $body['contact_name'] ?? null, $body['phone'] ?? null,
                $body['email'] ?? null, $body['address'] ?? null,
                $body['city'] ?? null, $body['tax_pin'] ?? null,
                $body['payment_terms'] ?? null, $body['notes'] ?? null,
            ]);

            return Response::success('Supplier created.', ['id' => (int) $this->pdo->lastInsertId()], statusCode: 201);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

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
                    name = COALESCE(:name, name),
                    contact_name = COALESCE(:contact_name, contact_name),
                    phone = COALESCE(:phone, phone),
                    email = COALESCE(:email, email),
                    address = COALESCE(:address, address),
                    city = COALESCE(:city, city),
                    tax_pin = COALESCE(:tax_pin, tax_pin),
                    payment_terms = COALESCE(:payment_terms, payment_terms),
                    is_active = COALESCE(:is_active, is_active),
                    notes = COALESCE(:notes, notes),
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([
                ':name'          => $body['name'] ?? null,
                ':contact_name'  => $body['contact_name'] ?? null,
                ':phone'         => $body['phone'] ?? null,
                ':email'         => $body['email'] ?? null,
                ':address'       => $body['address'] ?? null,
                ':city'          => $body['city'] ?? null,
                ':tax_pin'       => $body['tax_pin'] ?? null,
                ':payment_terms' => $body['payment_terms'] ?? null,
                ':is_active'     => isset($body['is_active']) ? (int) $body['is_active'] : null,
                ':notes'         => $body['notes'] ?? null,
                $supplierId,
            ]);

            return Response::success('Supplier updated.');
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
