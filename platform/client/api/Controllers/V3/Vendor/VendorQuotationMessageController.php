<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Vendor;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\VendorQuotation;
use Isokoni\Api\Models\QuotationMessage;
use Core\Services\AdminNotificationService;
use Core\Services\NotificationEmailService;

/**
 * --------------------------------------------------------------------------
 * VendorQuotationMessageController (v3)
 * --------------------------------------------------------------------------
 *
 * Vendor sends a message to admin about a quotation (RFQ) they've been
 * assigned — distinct from VendorQuotationController::respond(), which is
 * the actual priced offer. Mirrors the web dashboard's already-working
 * Seller\QuotationController::sendMessage().
 *
 * Route:
 *   POST /api/v3/vendor/quotations/{id}/message  [vendor]  → send()
 *   Body: { message: string }
 *
 */
class VendorQuotationMessageController
{
    private PDO              $pdo;
    private Vendor           $vendor;
    private User              $user;
    private VendorQuotation  $quotation;
    private QuotationMessage $message;

    public function __construct(PDO $pdo)
    {
        $this->pdo       = $pdo;
        $this->vendor    = new Vendor($pdo);
        $this->user      = new User($pdo);
        $this->quotation = new VendorQuotation($pdo);
        $this->message   = new QuotationMessage($pdo);
    }

    public function send(array $request): string
    {
        try {

            $userId      = (int) ($request['auth']['id'] ?? 0);
            $quotationId = (int) ($request['params']['id'] ?? 0);
            $body        = $request['body'] ?? [];

            if ($quotationId <= 0) {
                return Response::badRequest('Invalid quotation ID.');
            }

            // Same plan gate the other vendor quotation actions
            // (index/show/respond) already enforce in this API.
            if (!$this->quotation->hasQuotationAccess($userId)) {
                return Response::forbidden(
                    'Your current vendor plan does not include access to quotation requests.'
                );
            }

            $validation = Validator::validate($body, [
                'message' => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            // Confirms this vendor is actually assigned to the quotation
            // (has a response row) — same check show()/respond() use.
            $detail = $this->quotation->findByIdForVendor($quotationId, $userId);

            if (!$detail) {
                return Response::notFound('Quotation not found or not assigned to you.');
            }

            try {
                $this->message->sendFromVendor($userId, $quotationId, (string) $body['message']);
            } catch (Exception $e) {
                return Response::badRequest($e->getMessage());
            }

            try {
                $vendor       = $this->vendor->findByUserId($userId);
                $businessName = $vendor['business_name'] ?? 'A vendor';

                AdminNotificationService::notify(
                    $this->pdo,
                    'Vendor sent a message on quotation',
                    "{$businessName} sent a message regarding quotation #{$quotationId}.",
                    '/manage/quotations/' . $quotationId,
                    $userId
                );
            } catch (Throwable $e) {}

            try {
                $vendorProfile  = $this->vendor->findByUserId($userId) ?? [];
                $user           = $this->user->findById($userId) ?? [];
                $quotation      = $detail['quotation'] ?? ['id' => $quotationId, 'subject' => 'Quotation'];
                $vendorForEmail = array_merge($vendorProfile, [
                    'email'      => $user['email']     ?? ($vendorProfile['email'] ?? ''),
                    'first_name' => $user['first_name'] ?? ($vendorProfile['business_name'] ?? 'Vendor'),
                ]);

                (new NotificationEmailService())->quotationVendorMessageConfirmation(
                    $vendorForEmail,
                    $quotation,
                    (string) $body['message']
                );
            } catch (Throwable $e) {}

            return Response::success('Message sent to admin.');

        } catch (Exception $e) {
            return Response::serverError('Failed to send message.');
        }
    }
}
