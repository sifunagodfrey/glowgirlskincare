<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Inbox;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\UserMessage;

/**
 * --------------------------------------------------------------------------
 * InboxController (v3)
 * --------------------------------------------------------------------------
 *
 * Admin <-> vendor/customer messaging. Mirrors the web client portal's
 * already-working Client\InboxController — one controller shared by both
 * customers (client.inbox.*) and vendors (seller.messages.*) on the
 * website, since the underlying logic only cares about the logged-in
 * user's id, not their role. Same here — plain 'auth', not role-specific.
 *
 * Routes:
 *   GET  /api/v3/inbox               [auth]  → index()
 *   GET  /api/v3/inbox/unread-count  [auth]  → unreadCount()
 *   GET  /api/v3/inbox/{id}          [auth]  → show()   (auto-marks read)
 *   POST /api/v3/inbox/{id}/reply    [auth]  → reply()
 *
 */
class InboxController
{
    private UserMessage $message;

    public function __construct(PDO $pdo)
    {
        $this->message = new UserMessage($pdo);
    }

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $result = $this->message->getInbox(
                $userId,
                (int) ($query['page'] ?? 1),
                (int) ($query['per_page'] ?? 20)
            );

            return Response::paginated($result, 'Inbox fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch inbox.');
        }
    }

    public function unreadCount(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $count  = $this->message->getUnreadCount($userId);

            return Response::success('Unread count fetched successfully.', ['unread_count' => $count]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch unread count.');
        }
    }

    public function show(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $messageId = (int) ($request['params']['id'] ?? 0);

            if ($messageId <= 0) {
                return Response::badRequest('Invalid message ID.');
            }

            $message = $this->message->find($userId, $messageId);

            if (!$message) {
                return Response::notFound('Message not found.');
            }

            if (!$message['is_read']) {
                $this->message->markAsRead($userId, $messageId);
                $message['is_read'] = 1;
                $message['status']  = 'read';
            }

            return Response::success('Message fetched successfully.', $message);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch message.');
        }
    }

    public function reply(array $request): string
    {
        try {

            $userId    = (int) ($request['auth']['id'] ?? 0);
            $messageId = (int) ($request['params']['id'] ?? 0);
            $body      = $request['body'] ?? [];

            if ($messageId <= 0) {
                return Response::badRequest('Invalid message ID.');
            }

            $validation = Validator::validate($body, [
                'message' => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            try {
                $newId = $this->message->reply($userId, $messageId, (string) $body['message']);
            } catch (Exception $e) {
                return Response::badRequest($e->getMessage());
            }

            return Response::success('Your reply has been sent.', ['id' => $newId]);

        } catch (Exception $e) {
            return Response::serverError('Failed to send reply.');
        }
    }
}
