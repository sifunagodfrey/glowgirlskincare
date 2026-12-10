<?php
/**
 * --------------------------------------------------------------------------
 * Notification Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_notifications
 *
 * Purpose:
 * Stores system notifications sent to users.
 *
 * Responsibilities:
 * - Push notification records
 * - Read/unread status
 * - System alerts
 *
 * Related Controllers:
 * - NotificationController
 *
 * Related Models:
 * - User
 *
 * Used In Responses:
 * - Notifications list
 */
declare(strict_types=1);

namespace Isokoni\Api\Models;

use Isokoni\Api\Core\Model;
use PDO;

class Notification extends Model
{
    protected static string $table = 'isk_notifications';
    protected static string $primaryKey = 'id';

    // -----------------------------------------------------
    // GET USER NOTIFICATIONS
    // -----------------------------------------------------
    public static function forUser(int $userId): array
    {
        $db = self::getConnection();

        $stmt = $db->prepare("
            SELECT id, title, message, is_read, created_at
            FROM isk_notifications
            WHERE user_id = ?
            ORDER BY id DESC
        ");
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -----------------------------------------------------
    // MARK AS READ
    // -----------------------------------------------------
    public static function markRead(int $id, int $userId): bool
    {
        $db = self::getConnection();

        $stmt = $db->prepare("
            UPDATE isk_notifications
            SET is_read = 1
            WHERE id = :id AND user_id = :uid
        ");

        return $stmt->execute([
            'id'  => $id,
            'uid' => $userId
        ]);
    }

    // -----------------------------------------------------
    // CREATE NOTIFICATION
    // -----------------------------------------------------
    public static function send(int $userId, string $title, string $message): bool
    {
        $db = self::getConnection();

        $stmt = $db->prepare("
            INSERT INTO isk_notifications (user_id, title, message)
            VALUES (:uid, :title, :msg)
        ");

        return $stmt->execute([
            'uid'   => $userId,
            'title' => $title,
            'msg'   => $message
        ]);
    }
}
