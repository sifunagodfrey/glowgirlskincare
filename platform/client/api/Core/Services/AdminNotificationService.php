<?php

declare(strict_types=1);

namespace Core\Services;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * AdminNotificationService
 * --------------------------------------------------------------------------
 *
 * Writes a broadcast message into isk_system_messages — the same table the
 * Laravel admin panel's AdminNotificationService (app/Services) writes to.
 * This is a separate PHP codebase from Laravel but shares the same MySQL
 * database, so a direct insert here shows up in the admin message center
 * exactly like a Laravel-triggered notification would.
 *
 * Silent on failure — logs but never throws, so a failed notification
 * never breaks the primary operation (e.g. accepting a contract).
 *
 */
class AdminNotificationService
{
    public static function notify(
        PDO $pdo,
        string $subject,
        string $message,
        string $relatedUrl,
        ?int $senderId = null
    ): void {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO isk_system_messages
                    (sender_id, recipient_id, subject, message, related_url, is_read, is_user_read, created_at)
                VALUES (?, NULL, ?, ?, ?, 0, 0, NOW())
            ");
            $stmt->execute([$senderId ?? 1, $subject, $message, $relatedUrl]);

        } catch (Exception $e) {
            self::log($e->getMessage());
        }
    }

    private static function log(string $message): void
    {
        $logDir  = __DIR__ . '/../../storage/logs';
        $logFile = $logDir . '/mail.log';
        if (!is_dir($logDir)) mkdir($logDir, 0775, true);
        file_put_contents(
            $logFile,
            '[' . date('Y-m-d H:i:s') . '] AdminNotificationService: ' . $message . PHP_EOL,
            FILE_APPEND
        );
    }
}
