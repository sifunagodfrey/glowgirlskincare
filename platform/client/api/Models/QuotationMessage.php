<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * QuotationMessage Model (Fat Model)
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Send message (Requester → Admin)
 * - Load message thread (Requester visibility rules)
 * - Enforce ownership validation
 *
 * Tables:
 * - isk_quotation_messages
 * - isk_quotations
 * - isk_users
 *
 */

class QuotationMessage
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
    // SEND MESSAGE (Requester → Admin)
    // ==========================================================

    public function sendMessage(
        int $userId,
        int $quotationId,
        string $message
    ): void {

        $message = trim($message);

        if ($message === '') {
            throw new Exception('Message cannot be empty.');
        }

        // Ensure ownership
        $this->ensureOwnership($userId, $quotationId);

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_quotation_messages
            (
                quotation_id,
                sender_id,
                sender_type,
                is_visible_to_vendor,
                is_visible_to_requester,
                is_internal,
                message,
                sent_at
            )
            VALUES (?, ?, 'requester', 0, 1, 0, ?, NOW())
        ");

        $stmt->execute([
            $quotationId,
            $userId,
            $message
        ]);
    }

    // ==========================================================
    // SEND MESSAGE (Vendor → Admin)
    // ==========================================================

    /**
     * Mirrors Seller\QuotationController::sendMessage(). Caller is
     * responsible for the assignment check (VendorQuotation::
     * findByIdForVendor()) before calling this — this method only inserts.
     */
    public function sendFromVendor(int $vendorUserId, int $quotationId, string $message): void
    {
        $message = trim($message);

        if ($message === '') {
            throw new Exception('Message cannot be empty.');
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_quotation_messages
                (quotation_id, sender_id, sender_type, recipient_type,
                 message, is_visible_to_requester, is_visible_to_vendor, is_internal, sent_at)
            VALUES (?, ?, 'vendor', 'admin', ?, 0, 1, 0, NOW())
        ");

        $stmt->execute([$quotationId, $vendorUserId, $message]);
    }

    // ==========================================================
    // GET MESSAGE THREAD (Requester View)
    // ==========================================================

    public function getThreadForRequester(
        int $userId,
        int $quotationId
    ): array {

        // Ensure ownership
        $this->ensureOwnership($userId, $quotationId);

        $stmt = $this->pdo->prepare("
            SELECT 
                m.id,
                m.sender_id,
                m.sender_type,
                m.message,
                m.sent_at,
                u.first_name,
                u.last_name
            FROM isk_quotation_messages m
            LEFT JOIN isk_users u 
                ON m.sender_id = u.id
            WHERE m.quotation_id = ?
              AND m.is_internal = 0
              AND (
                    m.is_visible_to_requester = 1
                    OR (m.sender_type = 'requester' AND m.sender_id = ?)
                  )
            ORDER BY m.sent_at DESC
        ");

        $stmt->execute([
            $quotationId,
            $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ==========================================================
    // VALIDATE OWNERSHIP
    // ==========================================================

    private function ensureOwnership(
        int $userId,
        int $quotationId
    ): void {

        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_quotations
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $quotationId,
            $userId
        ]);

        if (!$stmt->fetchColumn()) {
            throw new Exception('Quotation not found.');
        }
    }
}