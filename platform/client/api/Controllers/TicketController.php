<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Ticket;
use Isokoni\Api\Models\TicketReply;
use Isokoni\Api\Models\User;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * TicketController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Client-side support ticket endpoints (requester/customer/vendor side).
 * Mirrors website logic:
 * - customers/tickets.php
 * - customers/ticket-view.php
 * - customers/ticket-reply.php
 *
 * Architecture:
 * - Fat Model (business logic inside Models)
 * - No Core\Services
 * - Controller only orchestrates auth/validation/response
 *
 * Tables:
 * - isk_support_tickets
 * - isk_support_ticket_replies
 * - isk_users (role_id used to identify admin replies)
 *
 * Related Files:
 * - Models/Ticket.php
 * - Models/TicketReply.php
 *
 * Routes (suggested):
 * - GET    /tickets
 * - POST   /tickets
 * - GET    /tickets/{id}
 * - POST   /tickets/{id}/replies   (multipart/form-data for uploads)
 *
 */

class TicketController
{
    private PDO $pdo;
    private Ticket $ticket;
    private TicketReply $reply;
    private User $user;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->ticket = new Ticket($pdo);
        $this->reply  = new TicketReply($pdo);
        $this->user   = new User($pdo);
    }

    // ==========================================================
    // LIST MY TICKETS
    // GET /tickets
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $data = $this->ticket->listByUser((int) $userId);

            return Response::success(
                'Tickets fetched successfully.',
                $data
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // CREATE TICKET
    // POST /tickets
    // Body: JSON
    // ==========================================================

    public function create(array $request): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $input = json_decode(
                file_get_contents('php://input'),
                true
            ) ?? [];

            $validation = Validator::validate($input, [
                'subject'    => 'required|string|max:255',
                'message'    => 'required|string',
                'department' => 'nullable|string',
                'urgency'    => 'nullable|string'
            ]);

            if (! $validation['valid']) {
                return Response::validationError(
                    'Validation failed.',
                    array_keys($validation['errors'])
                );
            }

            $ticketId = $this->ticket->create(
                (int) $userId,
                (string) $input['subject'],
                (string) $input['message'],
                $input['department'] ?? null,
                $input['urgency'] ?? null
            );

            $user = $this->user->findById((int) $userId) ?? [];

            try {
                (new NotificationEmailService())->send_raw(
                    $user['email'] ?? '',
                    'Support Ticket Received',
                    "<p>Hi " . htmlspecialchars($user['first_name'] ?? 'there', ENT_QUOTES) . ",</p>" .
                    "<p>Your support ticket has been received. Our team will respond shortly.</p>" .
                    "<p><strong>Subject:</strong> " . htmlspecialchars((string) $input['subject'], ENT_QUOTES) . "</p>"
                );
            } catch (Throwable $e) {}

            try {
                $name = $user['first_name'] ?? 'A customer';
                AdminNotificationService::notify(
                    $this->pdo,
                    'New support ticket created',
                    "{$name} has created a new support ticket (#{$ticketId}).",
                    '/manage/tickets/' . $ticketId,
                    (int) $userId
                );
            } catch (Throwable $e) {}

            return Response::success(
                'Ticket created successfully.',
                ['ticket_id' => $ticketId]
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // VIEW TICKET (DETAILS + REPLIES)
    // GET /tickets/{id}
    // Mirrors: ticket-view.php (includes marking replies read)
    // ==========================================================

    public function show(array $request, array $params): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $ticketId = (int) ($params['id'] ?? 0);

            if ($ticketId <= 0) {
                return Response::badRequest('Invalid ticket ID.');
            }

            $details = $this->ticket->findWithRepliesAndMarkRead(
                (int) $userId,
                $ticketId
            );

            if (!$details) {
                return Response::notFound('Ticket not found.');
            }

            // Ready-to-use URL alongside the raw stored path, same
            // reasoning as reply() below.
            foreach ($details['replies'] as &$reply) {
                $reply['attachment_url'] = !empty($reply['attachment_path'])
                    ? image_url($reply['attachment_path'])
                    : null;
            }
            unset($reply);

            return Response::success(
                'Ticket fetched successfully.',
                $details
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // REPLY TO TICKET (+ optional upload)
    // POST /tickets/{id}/replies
    // Content-Type: multipart/form-data
    // Fields:
    // - message (required)
    // - attachment (optional file)
    // ==========================================================

    public function reply(array $request, array $params): string
    {
        try {

            $userId = Auth::id($request);

            if (!$userId) {
                return Response::unauthorized('Authentication required.');
            }

            $ticketId = (int) ($params['id'] ?? 0);

            if ($ticketId <= 0) {
                return Response::badRequest('Invalid ticket ID.');
            }

            $message = isset($_POST['message']) ? trim((string) $_POST['message']) : '';

            if ($message === '') {
                return Response::badRequest('Message is required.');
            }

            $file = $_FILES['attachment'] ?? null;

            $result = $this->reply->createUserReply(
                (int) $userId,
                $ticketId,
                $message,
                $file
            );

            // Give the app a ready-to-use URL alongside the raw stored
            // path — matches how product images already return both
            // (see VendorProductController::uploadImages()) — so
            // callers don't need to know the uploads base URL/path
            // convention themselves.
            $result['attachment_url'] = isset($result['attachment_path'])
                ? image_url($result['attachment_path'])
                : null;

            return Response::success(
                'Reply sent successfully.',
                $result
            );

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }
}