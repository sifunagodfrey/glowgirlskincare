<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use PDOException;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Core\Services\UploadService;

/**
 * --------------------------------------------------------------------------
 * VendorStoreController
 * --------------------------------------------------------------------------
 *
 * Manages the vendor's public store profile and personal account details.
 *
 * Routes (vendor middleware required):
 *   GET  /api/v2/vendor/store          → show()          store profile
 *   POST /api/v2/vendor/store          → update()        update store
 *   POST /api/v2/vendor/store/logo     → uploadLogo()    upload logo
 *   POST /api/v2/vendor/store/banner   → uploadBanner()  upload banner
 *   GET  /api/v2/vendor/profile        → profile()       personal details
 *   POST /api/v2/vendor/profile        → updateProfile() update personal
 *
 * Logo/banner uploads are multipart/form-data.
 * Files are stored via UploadService and path saved in isk_vendors.
 *
 * Related Models:  Vendor.php
 * Related Tables:  isk_vendors, isk_vendor_plans, isk_vendor_payment_methods
 *
 */
class VendorStoreController
{
    private PDO $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

    // ==========================================================
    // STORE PROFILE
    // GET /vendor/store  [vendor]
    // ==========================================================

    public function show(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

             // Fetch the store slug from isk_stores
            $storeSlug = null;
            if (!empty($vendor['store_id'])) {
                $stmt = $this->pdo->prepare("SELECT slug FROM isk_stores WHERE id = ? LIMIT 1");
                $stmt->execute([$vendor['store_id']]);
                $storeSlug = $stmt->fetchColumn() ?: null;
            }
            $vendor['store_slug'] = $storeSlug;

            // -------------------
            // Add payment methods (payout details)
            // -------------------

            $paymentMethods = $this->vendor->getPaymentMethods($vendor['id']);
            $expedite       = $this->vendor->getExpediteSettings($vendor['id']);
            $subscription   = $this->vendor->getActiveSubscription($vendor['id']);

            return Response::success('Store profile fetched.', [
                'vendor'          => $vendor,
                'payment_methods' => $paymentMethods,
                'expedite'        => $expedite,
                'subscription'    => $subscription,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch store profile.');
        }
    }

    // ==========================================================
    // UPDATE STORE
    // POST /vendor/store  [vendor]
    // ==========================================================

    public function update(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            // Max lengths must match the real isk_vendors column widths
            // (varchar(100)/(100)/(15)/(120)/(50)) — the previous, looser
            // limits let a value pass validation and then fail as an
            // uncaught PDOException ("Data too long for column ...") when
            // the update ran, surfacing a raw SQL error to the vendor.
            $validation = Validator::validate($body, [
                'business_name' => 'required|min:2|max:100',
                'location'      => 'nullable|max:100',
                'phone'         => 'nullable|max:15',
                'slug'          => 'nullable|max:120',
                'email'         => 'nullable|email|max:50',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $this->vendor->updateStore($vendor['id'], [
                'business_name'     => trim($body['business_name']),
                'location'          => $body['location']          ?? null,
                'store_description' => $body['store_description'] ?? null,
                'phone'             => $body['phone']             ?? null,
                'slug'              => isset($body['slug']) ? trim($body['slug']) : null,
                'email'             => $body['email']             ?? null,
            ]);

            return Response::success('Store profile updated successfully.');

        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if ($code === 1062) {
                $message = str_contains($e->getMessage(), 'unique_email')
                    ? 'That email is already in use by another vendor.'
                    : 'That store URL is already in use — please choose a different one.';
                return Response::badRequest($message);
            }
            if ($code === 1406) {
                return Response::badRequest('One of the values entered is too long. Please shorten it and try again.');
            }
            return Response::serverError('Failed to update store profile.');
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // UPLOAD LOGO
    // POST /vendor/store/logo  [vendor]
    // ==========================================================

    public function uploadLogo(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            if (empty($_FILES['logo'])) {
                return Response::badRequest('No logo file uploaded. Send as multipart field: logo');
            }

            $uploader = new UploadService();
            $result   = $uploader->upload($_FILES['logo'], 'vendor-logos');

            if (!$result['success']) {
                return Response::badRequest($result['error'] ?? 'Upload failed.');
            }

            // Save the relative path (e.g. /uploads/vendor-logos/2026/05/abc.jpg) to DB
            $this->vendor->updateLogo($vendor['id'], $result['path']);

            return Response::success('Logo uploaded successfully.', [
                'logo_url' => image_url($result['path']),
            ]);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // UPLOAD BANNER
    // POST /vendor/store/banner  [vendor]
    // ==========================================================

    public function uploadBanner(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            if (empty($_FILES['banner'])) {
                return Response::badRequest('No banner file uploaded. Send as multipart field: banner');
            }

            $uploader = new UploadService();
            $result   = $uploader->upload($_FILES['banner'], 'vendor-banners');

            if (!$result['success']) {
                return Response::badRequest($result['error'] ?? 'Upload failed.');
            }

            // Save the relative path (e.g. /uploads/vendor-banners/2026/05/abc.jpg) to DB
            $this->vendor->updateBanner($vendor['id'], $result['path']);

            return Response::success('Banner uploaded successfully.', [
                'banner_url' => image_url($result['path']),
            ]);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // PERSONAL PROFILE
    // GET /vendor/profile  [vendor]
    // ==========================================================

    public function profile(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            return Response::success('Profile fetched.', [
                'id'           => $vendor['id'],
                'first_name'   => $vendor['first_name'],
                'last_name'    => $vendor['last_name'],
                'email'        => $vendor['email'],
                'phone'        => $vendor['phone'],
                'national_id'  => $vendor['national_id'] ?? null,
                'location'     => $vendor['location'],
                'status'       => $vendor['status'],
                'created_at'   => $vendor['created_at'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch profile.');
        }
    }

    // ==========================================================
    // UPDATE PERSONAL PROFILE
    // POST /vendor/profile  [vendor]
    // ==========================================================

    public function updateProfile(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $validation = Validator::validate($body, [
                'first_name' => 'required|min:2|max:50',
                'last_name'  => 'nullable|max:50',
                'phone'      => 'nullable|max:20',
                'location'   => 'nullable|max:255',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $this->vendor->updateProfile($vendor['id'], [
                'first_name' => trim($body['first_name']),
                'last_name'  => $body['last_name'] ?? null,
                'phone'      => $body['phone']     ?? null,
                'location'   => $body['location']  ?? null,
            ]);

            return Response::success('Profile updated successfully.');

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
