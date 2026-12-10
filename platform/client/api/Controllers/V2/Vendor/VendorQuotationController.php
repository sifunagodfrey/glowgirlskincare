<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\VendorQuotation;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\User;
use Isokoni\Api\Core\Services\UploadService;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * VendorQuotationController
 * --------------------------------------------------------------------------
 *
 * Vendor-side quotation (RFQ) management.
 * All routes require vendor middleware.
 *
 * Routes:
 *   GET  /api/v2/vendor/quotations              → index()   list assigned RFQs
 *   GET  /api/v2/vendor/quotations/{id}         → show()    full RFQ detail
 *   POST /api/v2/vendor/quotations/{id}/respond → respond() submit pricing
 *
 * Access Gate:
 *   Every method checks isk_vendor_plans.access_to_quotations = 1.
 *   If the vendor's plan does not allow quotations, returns 403 with
 *   a clear upgrade message.
 *
 * Workflow:
 *   1. Admin creates RFQ assignment in isk_quotation_responses (on website)
 *   2. Vendor sees it via GET /vendor/quotations (status = 'pending')
 *   3. Vendor views details via GET /vendor/quotations/{id}
 *   4. Vendor submits their price via POST /vendor/quotations/{id}/respond
 *      → response status changes to 'submitted'
 *   5. Admin reviews and sets is_visible_to_customer = 1 if approved
 *   6. Customer sees and accepts the response
 *
 * Response body for respond():
 *   total_price              float    required
 *   response_notes           string   optional
 *   estimated_delivery_days  string   optional  (datetime format YYYY-MM-DD HH:MM:SS)
 *
 * Related Model:  VendorQuotation.php
 * Related Tables: isk_quotations, isk_quotation_items,
 *                 isk_quotation_responses, isk_quotation_messages,
 *                 isk_vendor_plans
 *
 */
class VendorQuotationController
{
    private PDO $pdo;
    private VendorQuotation $quotation;
    private Vendor $vendor;
    private User $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo       = $pdo;
        $this->quotation = new VendorQuotation($pdo);
        $this->vendor    = new Vendor($pdo);
        $this->user      = new User($pdo);
    }

    // ==========================================================
    // RESOLVE isk_vendors.id FROM THE AUTHENTICATED isk_users.id
    // ==========================================================

    /**
     * The website's admin assignment (Manage\Quotations\PendingController
     * ::update()) and its own vendor portal (Seller\QuotationController)
     * both store/read isk_quotation_responses.vendor_id as isk_vendors.id
     * — NOT the vendor's isk_users.id. Every VendorQuotation model method
     * compares against that same column, so the JWT's user id must be
     * resolved to the vendor's own id first, or an assignment made on the
     * website can never match here (quotations invisible to the vendor).
     */
    private function resolveVendorId(int $userId): ?int
    {
        $vendor = $this->vendor->findByUserId($userId);
        return $vendor ? (int) $vendor['id'] : null;
    }

    // ==========================================================
    // LIST ASSIGNED QUOTATIONS
    // GET /vendor/quotations  [vendor]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);

            // -------------------
            // Plan gate check
            // -------------------

            if (!$this->quotation->hasQuotationAccess($userId)) {
                return Response::forbidden(
                    'Your current vendor plan does not include access to quotation requests. ' .
                    'Please upgrade your plan to participate in RFQ bidding.'
                );
            }

            $query = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'status'   => 'nullable|in:pending,submitted,under_review,approved_by_admin,rejected_by_admin,accepted,rejected',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $vendorId = $this->resolveVendorId($userId);
            if (!$vendorId) {
                return Response::notFound('Vendor profile not found.');
            }

            $result = $this->quotation->getAssigned($vendorId, [
                'status'   => $query['status']   ?? null,
                'page'     => $query['page']     ?? 1,
                'per_page' => $query['per_page'] ?? 10,
            ]);

            return Response::paginated($result, 'Quotations fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch quotations.');
        }
    }

    // ==========================================================
    // SINGLE QUOTATION DETAIL
    // GET /vendor/quotations/{id}  [vendor]
    // {id} = quotation_id
    // ==========================================================

    public function show(array $request): string
    {
        try {

            $userId      = (int) ($request['auth']['id'] ?? 0);
            $quotationId = (int) ($request['params']['id'] ?? 0);

            // Every non-success branch below now logs which one fired —
            // from the app this endpoint has repeatedly been reported as
            // "stuck loading" with no way to tell whether it's actually
            // hanging, or resolving fast to an error the UI just renders
            // as a blank/loading-looking state. This makes the real
            // cause visible in the PHP error log on the very next
            // attempt instead of requiring another guess.
            if (!$this->quotation->hasQuotationAccess($userId)) {
                error_log("VendorQuotationController::show — forbidden: user_id={$userId} has no quotation access (plan gate).");
                return Response::forbidden(
                    'Your current vendor plan does not include access to quotation requests.'
                );
            }

            if ($quotationId <= 0) {
                error_log("VendorQuotationController::show — bad request: invalid quotation id from user_id={$userId}.");
                return Response::badRequest('Invalid quotation ID.');
            }

            $vendorId = $this->resolveVendorId($userId);
            if (!$vendorId) {
                error_log("VendorQuotationController::show — vendor profile not found for user_id={$userId}.");
                return Response::notFound('Vendor profile not found.');
            }

            $detail = $this->quotation->findByIdForVendor($quotationId, $vendorId, $userId);

            if (!$detail) {
                error_log("VendorQuotationController::show — quotation_id={$quotationId} not found or not assigned to vendor_id={$vendorId} (user_id={$userId}).");
                return Response::notFound(
                    'Quotation not found or not assigned to you.'
                );
            }

            return Response::success('Quotation detail fetched.', $detail);

        } catch (Exception $e) {
            error_log('VendorQuotationController::show — exception: ' . $e->getMessage() . ' — ' . $e->getTraceAsString());
            return Response::serverError('Failed to fetch quotation.');
        }
    }

    // ==========================================================
    // SUBMIT RESPONSE
    // POST /vendor/quotations/{id}/respond  [vendor]
    // {id} = quotation_id
    // ==========================================================

    /**
     * Vendor submits or updates their pricing for an assigned RFQ.
     * Can only submit when response status is 'pending' or 'submitted'.
     * Status becomes 'submitted' after calling this endpoint.
     *
     * Request body:
     *   total_price              (float, required)  total price for all items
     *   response_notes           (string, optional) explanation or terms
     *   estimated_delivery_days  (string, optional) proposed delivery datetime
     */
    public function respond(array $request): string
    {
        try {

            $userId      = (int) ($request['auth']['id'] ?? 0);
            $quotationId = (int) ($request['params']['id'] ?? 0);
            $body        = $request['body'] ?? [];

            // -------------------
            // Plan gate
            // -------------------

            if (!$this->quotation->hasQuotationAccess($userId)) {
                return Response::forbidden(
                    'Your current vendor plan does not include access to quotation requests.'
                );
            }

            if ($quotationId <= 0) {
                return Response::badRequest('Invalid quotation ID.');
            }

            // -------------------
            // Validate input
            // -------------------

            $validation = Validator::validate($body, [
                'total_price' => 'required|numeric',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            if ((float) $body['total_price'] <= 0) {
                return Response::badRequest('Total price must be greater than zero.');
            }

            // -------------------
            // Optional supporting document
            // -------------------

            $documentPath = null;
            $file = $_FILES['document'] ?? null;

            if (!empty($file['tmp_name'])) {
                $result = (new UploadService())->upload(
                    $file,
                    'quotations',
                    10 * 1024 * 1024
                );

                if (!($result['success'] ?? false)) {
                    return Response::badRequest(
                        $result['error'] ?? 'Failed to upload document.'
                    );
                }

                $documentPath = $result['path'];
            }

            // -------------------
            // Submit response (model validates assignment + lock status)
            // -------------------

            $vendorId = $this->resolveVendorId($userId);
            if (!$vendorId) {
                return Response::notFound('Vendor profile not found.');
            }

            $this->quotation->submitResponse($quotationId, $vendorId, [
                'total_price'             => (float) $body['total_price'],
                'response_notes'          => $body['response_notes']          ?? null,
                'estimated_delivery_days' => $body['estimated_delivery_days'] ?? null,
            ], $documentPath);

            $this->notifyResponded($userId, $vendorId, $quotationId, (float) $body['total_price']);

            return Response::success(
                'Your quotation response has been submitted and is awaiting admin review.',
                [
                    'quotation_id' => $quotationId,
                    'status'       => 'submitted',
                    'total_price'  => (float) $body['total_price'],
                ]
            );

        } catch (Exception $e) {
            // Model throws descriptive messages for business rule failures
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // SIDE EFFECTS — never allowed to break the main request
    // ==========================================================

    private function notifyResponded(int $userId, int $vendorId, int $quotationId, float $totalPrice): void
    {
        try {
            $detail         = $this->quotation->findByIdForVendor($quotationId, $vendorId, $userId);
            $quotation      = $detail['quotation'] ?? ['id' => $quotationId, 'subject' => 'Quotation'];
            $user           = $this->user->findById($userId) ?? [];
            $vendorProfile  = $this->vendor->findByUserId($userId) ?? [];
            $vendorForEmail = array_merge($vendorProfile, [
                'email'      => $user['email']      ?? ($vendorProfile['email'] ?? ''),
                'first_name' => $user['first_name']  ?? ($vendorProfile['business_name'] ?? 'Vendor'),
            ]);

            (new NotificationEmailService())->quotationResponseConfirmation(
                $vendorForEmail,
                $quotation,
                ['total_price' => $totalPrice]
            );
        } catch (Throwable $e) {}

        try {
            $vendorProfile = $this->vendor->findByUserId($userId) ?? [];
            $businessName  = $vendorProfile['business_name'] ?? 'A vendor';

            AdminNotificationService::notify(
                $this->pdo,
                'New quotation response submitted',
                "{$businessName} submitted a response on quotation #{$quotationId}.",
                '/manage/quotations/pending/' . $quotationId,
                $userId
            );
        } catch (Throwable $e) {}
    }
}
