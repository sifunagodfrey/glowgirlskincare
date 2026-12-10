<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use PDO;
use Exception;
use Isokoni\Api\Models\UserDevice;

/**
 * --------------------------------------------------------------------------
 * PushNotificationService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Sends push notifications using Firebase Cloud Messaging (FCM).
 *
 * Responsibilities:
 * - Retrieve user device tokens
 * - Send push notifications
 * - Handle invalid tokens
 * - Deactivate failed tokens
 *
 * Related Tables:
 * - isk_user_devices
 *
 * Environment Required:
 * - FCM_SERVER_KEY (stored in .env)
 *
 */

class PushNotificationService
{
    private PDO $pdo;
    private UserDevice $devices;
    private string $fcmUrl = 'https://fcm.googleapis.com/fcm/send';
    private string $serverKey;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->devices  = new UserDevice($pdo);
        $this->serverKey = $_ENV['FCM_SERVER_KEY'] ?? '';
    }

    // ==========================================================
    // SEND TO SINGLE USER
    // ==========================================================

    public function sendToUser(
        int $userId,
        string $title,
        string $body,
        array $data = []
    ): void {

        $tokens = $this->devices->getActiveTokens($userId);

        if (empty($tokens)) {
            return;
        }

        $this->send($tokens, $title, $body, $data);
    }

    // ==========================================================
    // CORE SEND METHOD
    // ==========================================================

    private function send(
        array $tokens,
        string $title,
        string $body,
        array $data = []
    ): void {

        if ($this->serverKey === '') {
            throw new Exception('FCM_SERVER_KEY not configured.');
        }

        $payload = [
            'registration_ids' => $tokens,
            'notification' => [
                'title' => $title,
                'body'  => $body,
                'sound' => 'default',
            ],
            'data' => $data
        ];

        $headers = [
            'Authorization: key=' . $this->serverKey,
            'Content-Type: application/json'
        ];

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $this->fcmUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $response = curl_exec($ch);

        if ($response === false) {
            curl_close($ch);
            throw new Exception('FCM request failed.');
        }

        $result = json_decode($response, true);

        curl_close($ch);

        // ------------------------------------------------------
        // Handle invalid tokens
        // ------------------------------------------------------

        if (!empty($result['results'])) {

            foreach ($result['results'] as $index => $res) {

                if (isset($res['error'])) {

                    if (in_array($res['error'], [
                        'NotRegistered',
                        'InvalidRegistration'
                    ], true)) {

                        $this->devices->deactivate($tokens[$index]);
                    }
                }
            }
        }
    }
}