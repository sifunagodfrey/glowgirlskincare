<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Newsletter Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * All newsletter business logic lives here.
 *
 * Tables:
 * - isk_newsletter_subscribers
 * - isk_users
 *
 */

class Newsletter
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // --------------------------------------------------------------------------
    // Public Subscribe (Idempotent)
    // --------------------------------------------------------------------------

    public function subscribe(string $email): void
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_newsletter_subscribers
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $exists = $stmt->fetchColumn();

        if ($exists) {

            $update = $this->pdo->prepare("
                UPDATE isk_newsletter_subscribers
                SET is_verified = 1,
                    unsubscribed_at = NULL
                WHERE email = ?
                LIMIT 1
            ");

            $update->execute([$email]);

        } else {

            $insert = $this->pdo->prepare("
                INSERT INTO isk_newsletter_subscribers
                (
                    email,
                    is_verified,
                    subscribed_at
                )
                VALUES (?, 1, NOW())
            ");

            $insert->execute([$email]);
        }
    }

    // --------------------------------------------------------------------------
    // Get Preferences
    // --------------------------------------------------------------------------

    public function getPreferences(int $userId): array
    {
        $email = $this->getUserEmail($userId);

        $stmt = $this->pdo->prepare("
            SELECT 
                receive_promotions,
                receive_suggestions,
                receive_order_updates,
                receive_news_updates
            FROM isk_newsletter_subscribers
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (! $row) {
            return [
                'receive_promotions'    => 0,
                'receive_suggestions'   => 0,
                'receive_order_updates' => 0,
                'receive_news_updates'  => 0,
            ];
        }

        return array_map('intval', $row);
    }

    // --------------------------------------------------------------------------
    // Update Preferences (Transactional)
    // --------------------------------------------------------------------------

    public function updatePreferences(
        int $userId,
        array $data
    ): void {

        $email = $this->getUserEmail($userId);

        $this->pdo->beginTransaction();

        try {

            $stmt = $this->pdo->prepare("
                SELECT id
                FROM isk_newsletter_subscribers
                WHERE email = ?
                LIMIT 1
            ");

            $stmt->execute([$email]);
            $exists = $stmt->fetchColumn();

            $preferences = [
                'receive_promotions'    => (int) ($data['receive_promotions'] ?? 0),
                'receive_suggestions'   => (int) ($data['receive_suggestions'] ?? 0),
                'receive_order_updates' => (int) ($data['receive_order_updates'] ?? 0),
                'receive_news_updates'  => (int) ($data['receive_news_updates'] ?? 0),
            ];

            if ($exists) {

                $update = $this->pdo->prepare("
                    UPDATE isk_newsletter_subscribers
                    SET
                        receive_promotions    = ?,
                        receive_suggestions   = ?,
                        receive_order_updates = ?,
                        receive_news_updates  = ?,
                        is_verified           = 1,
                        unsubscribed_at       = NULL
                    WHERE email = ?
                    LIMIT 1
                ");

                $update->execute([
                    $preferences['receive_promotions'],
                    $preferences['receive_suggestions'],
                    $preferences['receive_order_updates'],
                    $preferences['receive_news_updates'],
                    $email
                ]);

            } else {

                $insert = $this->pdo->prepare("
                    INSERT INTO isk_newsletter_subscribers
                    (
                        email,
                        is_verified,
                        subscribed_at,
                        receive_promotions,
                        receive_suggestions,
                        receive_order_updates,
                        receive_news_updates
                    )
                    VALUES (?, 1, NOW(), ?, ?, ?, ?)
                ");

                $insert->execute([
                    $email,
                    $preferences['receive_promotions'],
                    $preferences['receive_suggestions'],
                    $preferences['receive_order_updates'],
                    $preferences['receive_news_updates']
                ]);
            }

            $this->pdo->commit();

        } catch (Exception $e) {

            $this->pdo->rollBack();
            throw $e;
        }
    }

    // --------------------------------------------------------------------------
    // Get User Email
    // --------------------------------------------------------------------------

    private function getUserEmail(int $userId): string
    {
        $stmt = $this->pdo->prepare("
            SELECT email
            FROM isk_users
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);
        $email = $stmt->fetchColumn();

        if (! $email) {
            throw new Exception('User not found.');
        }

        return (string) $email;
    }
}