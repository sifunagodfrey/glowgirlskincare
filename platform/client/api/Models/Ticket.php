<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Ticket Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Mirrors website logic for client-side ticketing:
 * - tickets.php (list with last message + unread admin replies count)
 * - ticket-view.php (fetch ticket, mark read, load replies)
 *
 * Tables:
 * - isk_support_tickets
 * - isk_support_ticket_replies
 * - isk_users (role_id used to detect admin replies)
 *
 * Related Models:
 * - Models/TicketReply.php (reply creation + uploads)
 *
 */

class Ticket
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CREATE TICKET
    // ==========================================================

    public function create(
        int $userId,
        string $subject,
        string $message,
        ?string $department = null,
        ?string $urgency = null
    ): int {

        $subject = trim($subject);
        $message = trim($message);

        if ($subject === '' || $message === '') {
            throw new Exception('Subject and message are required.');
        }

        $department = $department ? strtolower(trim($department)) : null;
        $urgency    = $urgency ? strtolower(trim($urgency)) : null;

        // -------------------
        // Whitelist enums (mirror DB enums)
        // -------------------

        $allowedDepartments = ['support','billing','marketing','technical','logistics'];
        $allowedUrgency     = ['low','medium','high','critical'];

        if ($department && !in_array($department, $allowedDepartments, true)) {
            $department = null; // fallback to DB default
        }

        if ($urgency && !in_array($urgency, $allowedUrgency, true)) {
            $urgency = null; // fallback to DB default
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_support_tickets
                (user_id, subject, message, department, urgency, status, last_reply_at)
            VALUES
                (:user_id, :subject, :message, COALESCE(:department, 'support'), COALESCE(:urgency, 'low'), 'open', NOW())
        ");

        $stmt->execute([
            'user_id'     => $userId,
            'subject'     => $subject,
            'message'     => $message,
            'department'  => $department,
            'urgency'     => $urgency
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // LIST TICKETS BY USER (mirrors tickets.php)
    // - includes last message snippet
    // - includes unread admin replies count
    // ==========================================================

    public function listByUser(int $userId, int $page = 1, int $perPage = 15): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM isk_support_tickets WHERE user_id = ?");
        $countStmt->execute([$userId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                t.id,
                t.subject,
                t.department,
                t.urgency,
                t.status,
                t.last_reply_at,
                t.created_at,
                (
                    SELECT r.message
                    FROM isk_support_ticket_replies r
                    WHERE r.ticket_id = t.id
                    ORDER BY r.created_at DESC
                    LIMIT 1
                ) AS last_message,
                (
                    SELECT COUNT(*)
                    FROM isk_support_ticket_replies r
                    JOIN isk_users u ON r.sender_id = u.id
                    WHERE r.ticket_id = t.id
                      AND u.role_id = 1
                      AND r.is_read_by_user = 0
                ) AS unread_admin_replies
            FROM isk_support_tickets t
            WHERE t.user_id = ?
            ORDER BY t.created_at DESC
            LIMIT ? OFFSET ?
        ");

        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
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
    // GET TICKET + REPLIES + MARK READ (mirrors ticket-view.php)
    // ==========================================================

    public function findWithRepliesAndMarkRead(
        int $userId,
        int $ticketId
    ): ?array {

        // -------------------
        // Fetch ticket (ownership enforced)
        // -------------------

        $stmt = $this->pdo->prepare("
            SELECT t.*, u.first_name, u.last_name, u.email
            FROM isk_support_tickets t
            JOIN isk_users u ON t.user_id = u.id
            WHERE t.id = ?
              AND t.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$ticketId, $userId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            return null;
        }

        // -------------------
        // Mark replies as read by user
        // (website marks all replies read by user)
        // -------------------

        $markStmt = $this->pdo->prepare("
            UPDATE isk_support_ticket_replies
            SET is_read_by_user = 1
            WHERE ticket_id = ?
        ");

        $markStmt->execute([$ticketId]);

        // -------------------
        // Fetch replies
        // -------------------

        $replyStmt = $this->pdo->prepare("
            SELECT r.*, us.first_name, us.last_name, us.role_id
            FROM isk_support_ticket_replies r
            JOIN isk_users us ON r.sender_id = us.id
            WHERE r.ticket_id = ?
            ORDER BY r.created_at ASC
        ");

        $replyStmt->execute([$ticketId]);
        $replies = $replyStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'ticket'  => $ticket,
            'replies' => $replies
        ];
    }

    // ==========================================================
    // OWNERSHIP CHECK
    // ==========================================================

    public function ensureOwnership(int $userId, int $ticketId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, subject, status
            FROM isk_support_tickets
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$ticketId, $userId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            throw new Exception('Ticket not found or access denied.');
        }

        return $ticket;
    }
}