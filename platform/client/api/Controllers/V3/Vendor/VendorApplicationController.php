<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Vendor;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Services\UploadService;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\VendorApplication;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * VendorApplicationController (v3)
 * --------------------------------------------------------------------------
 *
 * Any logged-in user applies to become a vendor. Mirrors the web
 * dashboard's already-working Seller\StoreApplicationController::store() —
 * same fields, same validation intent, same pending-status DB writes, same
 * single admin notification (no applicant email — the website doesn't
 * send one here either).
 *
 * Routes:
 *   POST /api/v3/vendor/application         [auth]  → store()
 *   GET  /api/v3/vendor/application/status  [auth]  → status()
 *   GET  /api/v3/vendor/application/meta    [auth]  → meta()
 *
 *   store() multipart/form-data:
 *     business_name, email, phone, national_id, county_id, category_id (required)
 *     national_id_path (required file), certificate_path (optional file)
 *     store_description?, address?
 *   national_id matches the website's public form regex (^\d{8,12}$).
 *   county_id resolves to a county name (same table isk_counties the website
 *   reads) which is stored in isk_vendors.location, exactly like
 *   SellerRegistrationController does.
 *
 */
class VendorApplicationController
{
    private PDO               $pdo;
    private User               $user;
    private Vendor             $vendor;
    private VendorApplication  $application;

    public function __construct(PDO $pdo)
    {
        $this->pdo         = $pdo;
        $this->user        = new User($pdo);
        $this->vendor       = new Vendor($pdo);
        $this->application = new VendorApplication($pdo);
    }

    public function store(array $request): string
    {
        $uploadedPaths = [];
        $uploader = null;
        $applicationSaved = false;

        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'business_name' => 'required|max:255',
                'email'         => 'required|email',
                'phone'         => 'required',
                'national_id'   => 'required',
                'county_id'     => 'required|integer',
                'category_id'   => 'required|integer',
                'address'       => 'nullable|max:255',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            // National ID mirrors the website's public registration rule exactly
            // (SellerRegistrationController: required|string|min:8|max:12|regex:/^\d{8,12}$/)
            if (!preg_match('/^\d{8,12}$/', (string) $body['national_id'])) {
                return Response::validationError('Validation failed.', ['national_id']);
            }

            if ($this->application->emailExists((string) $body['email'])) {
                return Response::validationError('Validation failed.', ['email']);
            }

            $categoryId = (int) $body['category_id'];
            if (!$this->application->categoryExists($categoryId)) {
                return Response::badRequest('Selected category does not exist.');
            }

            $countyId = (int) $body['county_id'];
            $countyName = $this->application->countyName($countyId);
            if ($countyName === null) {
                return Response::badRequest('Selected county does not exist.');
            }

            if (empty($_FILES['national_id_path'])) {
                return Response::validationError('Validation failed.', ['national_id_path']);
            }

            $configuredRoot = trim($_ENV['VENDOR_UPLOAD_DISK_PATH'] ?? '');
            $uploadsRoot = $configuredRoot !== '' ? realpath($configuredRoot) : false;
            if ($uploadsRoot === false || !is_dir($uploadsRoot)) {
                error_log('Vendor application: VENDOR_UPLOAD_DISK_PATH must point to the website uploads directory.');
                return Response::serverError('Document storage is unavailable.');
            }

            $uploader = new UploadService($uploadsRoot);

            $nationalIdResult = $uploader->upload($_FILES['national_id_path'], 'vendors/ids');
            if (!$nationalIdResult['success']) {
                return Response::badRequest($nationalIdResult['error'] ?? 'National ID upload failed.');
            }
            $uploadedPaths[] = $nationalIdResult['path'];

            $certificatePath = null;
            if (!empty($_FILES['certificate_path']['name'])) {
                $certResult = $uploader->upload($_FILES['certificate_path'], 'vendors/certificates');
                if (!$certResult['success']) {
                    return Response::badRequest($certResult['error'] ?? 'Certificate upload failed.');
                }
                $certificatePath = $certResult['path'];
                $uploadedPaths[] = $certificatePath;
            }

            $user = $this->user->findById($userId);

            if (!$user) {
                return Response::notFound('User not found.');
            }

            $vendorId = $this->application->create(
                $userId,
                $user,
                [
                    'business_name'     => trim((string) $body['business_name']),
                    'email'             => strtolower(trim((string) $body['email'])),
                    'phone'             => (string) $body['phone'],
                    'national_id'       => (string) $body['national_id'],
                    'store_description' => $body['store_description'] ?? null,
                    'location'          => $countyName,
                    'address'           => $body['address'] ?? null,
                    'category_id'       => $categoryId,
                ],
                $nationalIdResult['path'],
                $certificatePath
            );
            $applicationSaved = true;

            try {
                AdminNotificationService::notify(
                    $this->pdo,
                    'New vendor application submitted',
                    "Vendor application from '{$body['business_name']}' has been submitted and is pending approval.",
                    '/manage/marketplace/vendors/' . $vendorId,
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success('Application submitted successfully.', [
                'vendor_id' => $vendorId,
                'status'    => 'pending',
            ], null, 201);

        } catch (Throwable $e) {
            return Response::serverError('Application submission failed.');
        } finally {
            if (!$applicationSaved && $uploader !== null) {
                foreach ($uploadedPaths as $path) {
                    try {
                        if (!$uploader->delete($path)) {
                            error_log('Vendor application: could not remove an uploaded document.');
                        }
                    } catch (Throwable $e) {
                        error_log('Vendor application: could not remove an uploaded document.');
                    }
                }
            }
        }
    }

    // ==========================================================
    // APPLICATION STATUS
    // GET /vendor/application/status  [auth]
    // ==========================================================

    /**
     * Lets the app tell "never applied" apart from "pending"/"rejected"/
     * "approved" without needing the vendor role (a pending applicant is
     * still role_id=4 and would otherwise just get a blunt 403 from the
     * 'vendor' middleware on /vendor/dashboard).
     */
    public function status(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('No vendor application found.');
            }

            return Response::success('Application status fetched.', [
                'status'        => $vendor['status'],
                'business_name' => $vendor['business_name'],
                'submitted_at'  => $vendor['created_at'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch application status.');
        }
    }

    // ==========================================================
    // REGISTRATION FORM META (counties)
    // GET /vendor/application/meta  [auth]
    // ==========================================================

    /**
     * Categories are already served by the public GET /categories endpoint
     * (CategoryController::index) — only counties need a dedicated lookup,
     * since nothing else in the API exposes isk_counties yet.
     */
    public function meta(array $request): string
    {
        try {
            return Response::success('Registration form data fetched.', [
                'counties' => $this->application->getCounties(),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch registration form data.');
        }
    }
}
