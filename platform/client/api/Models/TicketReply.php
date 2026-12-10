<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;
use Isokoni\Api\Core\Services\UploadService;

/**
 * --------------------------------------------------------------------------
 * TicketReply Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Mirrors website logic from ticket-reply.php:
 * - Validates ticket ownership
 * - Optional attachment upload (whitelisted extensions)
 * - Inserts reply (is_read_by_admin = 0, is_read_by_user = 1)
 * - Updates ticket last_reply_at and re-opens ticket to 'open'
 *
 * Tables:
 * - isk_support_ticket_replies
 * - isk_support_tickets
 *
 * Related:
 * - Models/Ticket.php (ownership helper)
 *
 */

class TicketReply
{
    private PDO $pdo;
    private Ticket $ticket;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->ticket = new Ticket($pdo);
    }

    // ==========================================================
    // CREATE USER REPLY (+ optional upload)
    // ==========================================================

    public function createUserReply(
        int $userId,
        int $ticketId,
        string $message,
        ?array $file
    ): array {

        $message = trim($message);

        if ($message === '') {
            throw new Exception('Reply message cannot be empty.');
        }

        // Ensure ticket belongs to user (throws if not)
        $this->ticket->ensureOwnership($userId, $ticketId);

        $attachmentPath = null;

        // -------------------
        // Handle Attachment (optional)
        //
        // Routed through the same UploadService every other upload
        // endpoint (product images, store logo/banner) already uses,
        // instead of the previous hand-rolled move_uploaded_file()
        // here. That old code had two bugs: it computed the uploads
        // directory as a path relative to this file (__DIR__/../../
        // uploads), which doesn't land in the same physical folder
        // Laravel's public/uploads/ actually serves from, and it
        // stored attachment_path as "uploads/{filename}" flat with no
        // subfolder — unlike every other upload type, which lives
        // under its own subfolder (uploads/products/images/,
        // uploads/tickets/, etc). Both together are why ticket
        // attachments uploaded from the app ended up unreachable at
        // the URL the website/admin panel expects.
        // -------------------

        if ($file && !empty($file['name'])) {

            $uploader = new UploadService();
            $result   = $uploader->upload($file, 'tickets', null, true);

            if (!$result['success']) {
                throw new Exception($result['error'] ?? 'Failed to upload attachment.');
            }

            // Store without the leading slash, matching how every other
            // upload type's path is stored (see VendorProductController
            // ::uploadImages()) — UploadService::upload() returns it
            // with one so it's ready to hand straight to image_url().
            $attachmentPath = ltrim($result['path'], '/');
        }

        // -------------------
        // Insert reply + update ticket (transaction)
        // -------------------

        $this->pdo->beginTransaction();

        try {

            $insert = $this->pdo->prepare("
                INSERT INTO isk_support_ticket_replies
                    (ticket_id, sender_id, message, attachment_path, is_read_by_admin, is_read_by_user)
                VALUES
                    (?, ?, ?, ?, 0, 1)
            ");

            $insert->execute([
                $ticketId,
                $userId,
                $message,
                $attachmentPath
            ]);

            // Captured immediately after the INSERT — under this project's
            // PDO::ATTR_EMULATE_PREPARES=false setting, lastInsertId() gets
            // reset by any subsequent prepared statement (even a plain
            // UPDATE with no auto-increment column), so this must run
            // before the ticket-status update below, not after it.
            $replyId = (int) $this->pdo->lastInsertId();

            // Mirror website behavior: re-open ticket to 'open' on user reply
            $update = $this->pdo->prepare("
                UPDATE isk_support_tickets
                SET last_reply_at = NOW(),
                    status = 'open'
                WHERE id = ?
                LIMIT 1
            ");

            $update->execute([$ticketId]);

            $this->pdo->commit();

            return [
                'reply_id' => $replyId,
                'attachment_path' => $attachmentPath
            ];

        } catch (Exception $e) {

            $this->pdo->rollBack();

            // Best-effort cleanup if file uploaded but DB failed
            if ($attachmentPath) {
                (new UploadService())->delete($attachmentPath);
            }

            throw $e;
        }
    }
}