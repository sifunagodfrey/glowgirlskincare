<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ContractMessage Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_contract_messages
 *   id, contract_id, subject, message, sent_at
 *
 * Messages are created by admins on the website and are
 * read-only from the customer's perspective in the mobile app.
 *
 */
class ContractMessage
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET MESSAGES FOR A CONTRACT
    // GET /contract/{id}/messages  [auth]
    // ==========================================================

    public function getByContract(int $contractId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_contract_messages WHERE contract_id = ?"
        );
        $countStmt->execute([$contractId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT id, subject, message, sent_at
            FROM isk_contract_messages
            WHERE contract_id = ?
            ORDER BY sent_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$contractId, $perPage, $offset]);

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
    // SEND A MESSAGE (customer -> admin)
    // POST /v3/contract/{id}/messages  [auth]
    // ==========================================================

    /**
     * Mirrors Client\Contract\MessageController::store(). The table has no
     * sender_id/sender_type column — every row is implicitly understood by
     * context (admin messages are created on the website; this is the one
     * and only customer-facing write path into the same table).
     */
    public function create(int $contractId, ?string $subject, string $message): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_contract_messages (contract_id, subject, message, sent_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$contractId, $subject, $message]);

        return (int) $this->pdo->lastInsertId();
    }
}
