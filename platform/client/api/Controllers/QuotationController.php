<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Quotation;
use Isokoni\Api\Models\QuotationMessage;
use Isokoni\Api\Models\User;
use Isokoni\Api\Core\Services\UploadService;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * QuotationController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles client-side (requester) RFQ operations.
 *
 * This controller mirrors website logic:
 * - request-quotation.php
 * - quotation-history.php
 * - quotation-view.php
 *
 * Architecture:
 * - Fat Model
 * - No service layer
 * - Controller only orchestrates
 *
 * Tables Used:
 * - isk_quotations
 * - isk_quotation_items
 * - isk_quotation_responses
 * - isk_quotation_messages
 * - isk_vendors
 *
 * Related Models:
 * - Models/Quotation.php
 * - Models/QuotationMessage.php
 *
 * Routes:
 * - POST   /quotations
 * - GET    /quotations
 * - GET    /quotations/{id}
 * - POST   /quotations/{id}/messages
 *
 */

class QuotationController
{
    private PDO $pdo;
    private Quotation $quotation;
    private QuotationMessage $message;
    private User $user;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo       = $pdo;
        $this->quotation = new Quotation($pdo);
        $this->message   = new QuotationMessage($pdo);
        $this->user      = new User($pdo);
    }

    // ==========================================================
    // CREATE QUOTATION
    // POST /quotations
    // ==========================================================

    public function create(array $request): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            // The router already parses multipart/form-data into $_POST for
            // us (see Router::getRequestBody()), so this works for both a
            // plain JSON body and a multipart body carrying a document.
            $input = $request['body'] ?? [];
            $file  = $_FILES['document'] ?? null;
            $hasDocument = !empty($file['tmp_name']);

            // A document attachment is supplementary, not a substitute for
            // itemized details — items are always required, whether or
            // not a document is also attached.
            $validation = Validator::validate($input, [
                'subject'                  => 'required|string|max:255',
                'preferred_response_date'  => 'nullable|date',
                'notes'                    => 'nullable|string',
                'items'                    => 'required|array|min:1'
            ]);

            if (!$validation['valid']) {
                return Response::validationError(
                    'Validation failed.',
                    array_keys($validation['errors'])
                );
            }

            $documentPath = null;

            if ($hasDocument) {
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

            $quotationId = $this->quotation->create(
                $userId,
                $input['subject'],
                $input['notes'] ?? null,
                $input['preferred_response_date'] ?? null,
                $input['items'] ?? [],
                $documentPath
            );

            $this->notifyCreated($userId, $quotationId, $input['subject']);

            return Response::success(
                'Quotation created successfully.',
                ['quotation_id' => $quotationId]
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // LIST USER QUOTATIONS
    // GET /quotations?page=&search=
    // ==========================================================

    public function list(array $request): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $page   = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $search = isset($_GET['search'])
                ? trim($_GET['search'])
                : null;

            $result = $this->quotation->listByUser(
                $userId,
                $page,
                10,
                $search
            );

            return Response::success(
                'Quotations fetched successfully.',
                $result
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // VIEW QUOTATION DETAILS
    // GET /quotations/{id}
    // ==========================================================

    public function show(array $request, array $params): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $quotationId = (int) ($params['id'] ?? 0);

            if ($quotationId <= 0) {
                return Response::badRequest('Invalid quotation ID.');
            }

            $details = $this->quotation->findWithDetails(
                $userId,
                $quotationId
            );

            if (!$details) {
                return Response::notFound('Quotation not found.');
            }

            // Attach message thread
            $messages = $this->message->getThreadForRequester(
                $userId,
                $quotationId
            );

            $details['messages'] = $messages;

            return Response::success(
                'Quotation details fetched successfully.',
                $details
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // SEND MESSAGE (Requester → Admin)
    // POST /quotations/{id}/messages
    // ==========================================================

    public function sendMessage(array $request, array $params): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $quotationId = (int) ($params['id'] ?? 0);

            if ($quotationId <= 0) {
                return Response::badRequest('Invalid quotation ID.');
            }

            $input = json_decode(
                file_get_contents('php://input'),
                true
            ) ?? [];

            $validation = Validator::validate($input, [
                'message' => 'required|string'
            ]);

            if (!$validation['valid']) {
                return Response::validationError(
                    'Validation failed.',
                    array_keys($validation['errors'])
                );
            }

            $this->message->sendMessage(
                $userId,
                $quotationId,
                $input['message']
            );

            $this->notifyMessageSent($userId, $quotationId, $input['message']);

            return Response::success(
                'Message sent successfully.'
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // SIDE EFFECTS — never allowed to break the main request
    // ==========================================================

    private function notifyCreated(int $userId, int $quotationId, string $subject): void
    {
        try {
            $user = $this->user->findById($userId) ?? [];

            (new NotificationEmailService())->quotationRequestConfirmation(
                $user,
                ['id' => $quotationId, 'subject' => $subject]
            );
        } catch (Throwable $e) {}

        try {
            $user = $user ?? ($this->user->findById($userId) ?? []);
            $name = $user['first_name'] ?? 'A customer';

            AdminNotificationService::notify(
                $this->pdo,
                'New quotation request submitted',
                "{$name} submitted a new quotation request: \"{$subject}\".",
                '/manage/quotations/pending/' . $quotationId,
                $userId
            );
        } catch (Throwable $e) {}
    }

    private function notifyMessageSent(int $userId, int $quotationId, string $message): void
    {
        try {
            $user      = $this->user->findById($userId) ?? [];
            $details   = $this->quotation->findWithDetails($userId, $quotationId);
            $quotation = $details['quotation'] ?? ['id' => $quotationId, 'subject' => 'Quotation'];

            (new NotificationEmailService())->quotationMessageConfirmation(
                $user,
                $quotation,
                $message
            );
        } catch (Throwable $e) {}

        try {
            $user = $user ?? ($this->user->findById($userId) ?? []);
            $name = $user['first_name'] ?? 'A customer';

            AdminNotificationService::notify(
                $this->pdo,
                'Customer sent a message on quotation',
                "{$name} sent a message regarding quotation #{$quotationId}.",
                '/manage/quotations/pending/' . $quotationId,
                $userId
            );
        } catch (Throwable $e) {}
    }
}