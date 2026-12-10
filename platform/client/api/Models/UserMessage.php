<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * UserMessage Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Mirrors the web client portal's Client\InboxController — shared by both
 * customers and vendors (routes/client.php's client.inbox.* and
 * seller.php's seller.messages.* both point at the same controller).
 *
 * Ownership check mirrors Message::scopeForReceiver() exactly: a message
 * belongs to a user if EITHER receiver_id OR user_id matches them (user_id
 * is described in the schema as "secondary recipient reference, kept in
 * sync with receiver_id" — some messages, e.g. broadcasts, only carry one
 * of the two). Every method below was fixed to use this
 * `receiver_id = ? OR user_id = ?` pair, since none of them had ever
 * actually been exercised until this feature wired them up.
 *
 * Responsibilities:
 * - Fetch inbox list (paginated)
 * - Fetch single message
 * - Mark message as read
 * - Mark multiple messages as read
 * - Get unread count
 * - Reply to a message (creates a new message back to the original sender)
 *
 * Tables:
 * - isk_user_messages
 * - isk_users
 *
 */

class UserMessage
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // LIST INBOX (paginated)
    // ==========================================================

    public function getInbox(int $userId, int $page = 1, int $perPage = 20): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_user_messages WHERE receiver_id = ? OR user_id = ?"
        );
        $countStmt->execute([$userId, $userId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                m.id, m.subject, m.message, m.is_read, m.status,
                m.related_type, m.related_id, m.created_at,
                m.sender_id,
                u.first_name AS sender_first,
                u.last_name AS sender_last
            FROM isk_user_messages m
            LEFT JOIN isk_users u ON u.id = m.sender_id
            WHERE m.receiver_id = ? OR m.user_id = ?
            ORDER BY m.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $userId, PDO::PARAM_INT);
        $stmt->bindValue(3, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // CREATE (generic inbox notification)
    // ==========================================================

    /**
     * Inserts a new inbox row for $userId. Mirrors the web app's
     * CustomerNotificationService::notify() signature so both systems stay
     * conceptually aligned (subject, message, optional related record for
     * deep-linking, e.g. related_type='order', related_id=$orderId).
     */
    public function create(
        int $userId,
        string $subject,
        string $message,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?int $senderId = null
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_user_messages
                (sender_id, receiver_id, user_id, subject, message,
                 related_type, related_id, status, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'sent', 0, NOW())
        ");
        $stmt->execute([
            $senderId,
            $userId,
            $userId,
            $subject,
            $message,
            $relatedType,
            $relatedId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // GET SINGLE MESSAGE
    // ==========================================================

    public function find(int $userId, int $messageId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                m.*,
                u.first_name AS sender_first,
                u.last_name AS sender_last
            FROM isk_user_messages m
            LEFT JOIN isk_users u ON u.id = m.sender_id
            WHERE m.id = ?
              AND (m.receiver_id = ? OR m.user_id = ?)
            LIMIT 1
        ");

        $stmt->execute([$messageId, $userId, $userId]);

        $message = $stmt->fetch(PDO::FETCH_ASSOC);

        return $message ?: null;
    }

    // ==========================================================
    // MARK AS READ
    // ==========================================================

    public function markAsRead(int $userId, int $messageId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_user_messages
            SET is_read = 1,
                status = 'read'
            WHERE id = ?
              AND (receiver_id = ? OR user_id = ?)
        ");

        $stmt->execute([$messageId, $userId, $userId]);
    }

    // ==========================================================
    // MARK MULTIPLE AS READ
    // ==========================================================

    public function markManyAsRead(int $userId, array $ids): void
    {
        if (empty($ids)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $this->pdo->prepare("
            UPDATE isk_user_messages
            SET is_read = 1,
                status = 'read'
            WHERE (receiver_id = ? OR user_id = ?)
              AND id IN ($placeholders)
        ");

        $stmt->execute(array_merge([$userId, $userId], $ids));
    }

    // ==========================================================
    // UNREAD COUNT
    // ==========================================================

    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM isk_user_messages
            WHERE (receiver_id = ? OR user_id = ?)
              AND is_read = 0
        ");

        $stmt->execute([$userId, $userId]);

        return (int) $stmt->fetchColumn();
    }

    // ==========================================================
    // REPLY (creates a new message back to the original sender)
    // POST /v3/inbox/{id}/reply  [auth]
    // ==========================================================

    /**
     * Mirrors Client\InboxController::reply() exactly: the reply is just a
     * new row in the same table, sender/receiver swapped, subject prefixed
     * "Re: " (not doubled if already a reply), related back to the
     * original message's id.
     *
     * Throws with a message suitable for a 400 response — matching the
     * website's two failure cases (not found / no sender to reply to).
     */
    public function reply(int $userId, int $originalMessageId, string $message): int
    {
        $stmt = $this->pdo->prepare("
            SELECT id, sender_id, subject
            FROM isk_user_messages
            WHERE id = ? AND (receiver_id = ? OR user_id = ?)
            LIMIT 1
        ");
        $stmt->execute([$originalMessageId, $userId, $userId]);
        $original = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$original) {
            throw new Exception('Message not found.');
        }

        if (!$original['sender_id']) {
            throw new Exception('This message has no sender to reply to.');
        }

        $subject = str_starts_with((string) $original['subject'], 'Re: ')
            ? $original['subject']
            : 'Re: ' . $original['subject'];

        $insert = $this->pdo->prepare("
            INSERT INTO isk_user_messages
                (sender_id, receiver_id, user_id, subject, message,
                 related_type, related_id, status, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, 'message', ?, 'sent', 0, NOW())
        ");
        $insert->execute([
            $userId,
            $original['sender_id'],
            $original['sender_id'],
            $subject,
            $message,
            $originalMessageId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
