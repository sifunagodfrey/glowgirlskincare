<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\UserMessage;
use Isokoni\Api\Models\UserDevice;
use Isokoni\Api\Core\Services\PushNotificationService;

/**
 * --------------------------------------------------------------------------
 * NotificationController
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles user inbox notifications and device registration.
 *
 * Tables:
 * - isk_user_messages
 * - isk_user_devices
 *
 * Related Files:
 * - Models/UserMessage.php
 * - Models/UserDevice.php
 * - Core/Services/PushNotificationService.php
 *
 * Routes:
 * - GET    /notifications
 * - GET    /notifications/{id}
 * - POST   /notifications/mark-read
 * - POST   /notifications/register-device
 *
 */

class NotificationController
{
    private UserMessage $messages;
    private UserDevice $devices;
    private PushNotificationService $push;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->messages = new UserMessage($pdo);
        $this->devices  = new UserDevice($pdo);
        $this->push     = new PushNotificationService($pdo);
    }

    // ==========================================================
    // LIST INBOX
    // ==========================================================

    public function index(array $request): string
    {
        try {

            if (empty($request['auth'])) {
                return Response::unauthorized();
            }

            $userId = (int) $request['auth']['id'];

            $data   = $this->messages->getInbox($userId);
            $unread = $this->messages->getUnreadCount($userId);

            return Response::success(
                'Inbox fetched successfully.',
                $data,
                ['unread_count' => $unread]
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to load inbox.');
        }
    }

    // ==========================================================
    // VIEW SINGLE MESSAGE
    // ==========================================================

    public function show(array $request, array $params): string
    {
        try {

            if (empty($request['auth']['id'])) {
                return Response::unauthorized();
            }

            $userId    = (int) $request['auth']['id'];
            $messageId = (int) ($params['id'] ?? 0);

            if ($messageId <= 0) {
                return Response::badRequest('Invalid message ID.');
            }

            $message = $this->messages->find($userId, $messageId);

            if (!$message) {
                return Response::notFound('Message not found.');
            }

            if ((int)$message['is_read'] === 0) {
                $this->messages->markAsRead($userId, $messageId);
                $message['is_read'] = 1;
                $message['status']  = 'read';
            }

            return Response::success(
                'Message fetched successfully.',
                $message
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to load message.');
        }
    }

    // ==========================================================
    // MARK MULTIPLE AS READ
    // ==========================================================

    public function markAsRead(array $request): string
    {
        try {

            if (empty($request['auth']['id'])) {
                return Response::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $ids   = $input['ids'] ?? [];

            if (!is_array($ids)) {
                return Response::badRequest('Invalid request format.');
            }

            $this->messages->markManyAsRead(
                (int) $request['auth']['id'],
                $ids
            );

            return Response::success('Messages marked as read.');

        } catch (Exception $e) {
            return Response::serverError('Failed to update messages.');
        }
    }

    // ==========================================================
    // REGISTER DEVICE TOKEN
    // ==========================================================

    public function registerDevice(array $request): string
    {
        try {

            if (empty($request['auth'])) {
                return Response::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $token    = trim($input['device_token'] ?? '');
            $platform = trim($input['platform'] ?? 'android');

            if ($token === '') {
                return Response::badRequest('Device token is required.');
            }

            if (!in_array($platform, ['android','ios','web'], true)) {
                return Response::badRequest('Invalid platform.');
            }

            $this->devices->register(
                (int) $request['auth']['id'],
                $token,
                $platform
            );

            return Response::success('Device registered successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to register device.');
        }
    }
}