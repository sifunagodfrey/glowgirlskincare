<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Ticket;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Ticket;
use Isokoni\Api\Models\TicketReply;
use Isokoni\Api\Models\User;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * TicketController (v3)
 * --------------------------------------------------------------------------
 *
 * Support ticket create/reply. Mirrors the web client portal's already-
 * working Client\TicketController — the model layer (Ticket.php,
 * TicketReply.php) already existed fully-built and dormant; only the
 * controller and routes were missing, so this is a wiring job more than a
 * from-scratch build.
 *
 * Routes:
 *   GET  /api/v3/tickets            [auth]  → index()
 *   POST /api/v3/tickets            [auth]  → store()
 *   GET  /api/v3/tickets/{id}       [auth]  → show()   (auto-marks admin replies read)
 *   POST /api/v3/tickets/{id}/reply [auth]  → storeReply()
 *
 */
class TicketController
{
    private PDO         $pdo;
    private Ticket       $ticket;
    private TicketReply  $reply;
    private User         $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo   = $pdo;
        $this->ticket = new Ticket($pdo);
        $this->reply  = new TicketReply($pdo);
        $this->user   = new User($pdo);
    }

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $result = $this->ticket->listByUser(
                $userId,
                (int) ($query['page'] ?? 1),
                (int) ($query['per_page'] ?? 15)
            );

            return Response::paginated($result, 'Tickets fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch tickets.');
        }
    }

    public function store(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'subject'    => 'required|max:255',
                'department' => 'required|in:support,billing,marketing,technical,logistics',
                'urgency'    => 'required|in:low,medium,high,critical',
                'message'    => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            try {
                $ticketId = $this->ticket->create(
                    $userId,
                    (string) $body['subject'],
                    (string) $body['message'],
                    (string) $body['department'],
                    (string) $body['urgency']
                );
            } catch (Exception $e) {
                return Response::badRequest($e->getMessage());
            }

            // Website behavior: if the initial submission includes an
            // attachment, it's stored as a reply row (already read by the
            // user) carrying the same message text — the ticket row itself
            // has no attachment column. Attaching this way also naturally
            // sets last_reply_at, harmlessly, since the ticket is brand new.
            $attachmentPath = null;
            if (!empty($_FILES['attachment']['name'])) {
                try {
                    $uploadDir = rtrim($_ENV['UPLOAD_DISK_PATH'] ?? '', '/') . '/tickets';
                    $result = $this->reply->createUserReply(
                        $userId,
                        $ticketId,
                        (string) $body['message'],
                        $_FILES['attachment'],
                        $uploadDir
                    );
                    $attachmentPath = $result['attachment_path'];
                } catch (Exception $e) {
                    return Response::badRequest($e->getMessage());
                }
            }

            try {
                $user = $this->user->findById($userId) ?? [];
                (new NotificationEmailService())->send_raw(
                    $user['email'] ?? '',
                    'Support Ticket Received',
                    "<p>Hi " . htmlspecialchars($user['first_name'] ?? 'there', ENT_QUOTES) . ",</p>" .
                    "<p>Your support ticket has been received. Our team will respond shortly.</p>" .
                    "<p><strong>Subject:</strong> " . htmlspecialchars((string) $body['subject'], ENT_QUOTES) . "</p>"
                );
            } catch (Throwable $e) {}

            try {
                $name = $this->user->findById($userId)['first_name'] ?? 'A customer';
                AdminNotificationService::notify(
                    $this->pdo,
                    'New support ticket created',
                    "{$name} has created a new support ticket (#{$ticketId}).",
                    '/manage/tickets/' . $ticketId,
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success('Your support ticket has been submitted successfully.', [
                'ticket_id'       => $ticketId,
                'attachment_path' => $attachmentPath,
            ], null, 201);

        } catch (Exception $e) {
            return Response::serverError('Failed to submit ticket.');
        }
    }

    public function show(array $request): string
    {
        try {

            $userId   = (int) ($request['auth']['id'] ?? 0);
            $ticketId = (int) ($request['params']['id'] ?? 0);

            if ($ticketId <= 0) {
                return Response::badRequest('Invalid ticket ID.');
            }

            $result = $this->ticket->findWithRepliesAndMarkRead($userId, $ticketId);

            if (!$result) {
                return Response::notFound('Ticket not found.');
            }

            return Response::success('Ticket fetched successfully.', $result);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch ticket.');
        }
    }

    public function storeReply(array $request): string
    {
        try {

            $userId   = (int) ($request['auth']['id'] ?? 0);
            $ticketId = (int) ($request['params']['id'] ?? 0);
            $body     = $request['body'] ?? [];

            if ($ticketId <= 0) {
                return Response::badRequest('Invalid ticket ID.');
            }

            $validation = Validator::validate($body, [
                'reply_message' => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $file = !empty($_FILES['attachment']['name']) ? $_FILES['attachment'] : null;
            $uploadDir = rtrim($_ENV['UPLOAD_DISK_PATH'] ?? '', '/') . '/tickets';

            try {
                $result = $this->reply->createUserReply(
                    $userId,
                    $ticketId,
                    (string) $body['reply_message'],
                    $file,
                    $uploadDir
                );
            } catch (Exception $e) {
                return Response::badRequest($e->getMessage());
            }

            try {
                $name = $this->user->findById($userId)['first_name'] ?? 'A customer';
                AdminNotificationService::notify(
                    $this->pdo,
                    'Customer replied to support ticket',
                    "{$name} has replied to ticket #{$ticketId}.",
                    '/manage/tickets/' . $ticketId,
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success('Your reply has been sent.', $result);

        } catch (Exception $e) {
            return Response::serverError('Failed to send reply.');
        }
    }
}
