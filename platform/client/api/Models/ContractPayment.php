<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ContractPayment Model
 * --------------------------------------------------------------------------
 *
 * Tables:
 *   isk_contract_payments
 *     id, contract_id, order_id, user_id, amount, currency, method_id,
 *     reference, gateway_response, status (pending|paid|failed|cancelled|refunded),
 *     transaction_id, notes, created_at, updated_at
 *
 *   isk_contract_payment_logs
 *     id, payment_id, gateway_response, status, created_at
 *     (logs each gateway callback/event for this payment)
 *
 * method_id references isk_payment_methods.id (same table used by regular orders)
 *
 * NOTE: For M-Pesa, after STK push is initiated:
 *   1. A payment record is created with status = 'pending'
 *   2. reference = M-Pesa CheckoutRequestID
 *   3. The M-Pesa webhook must be extended to also look up contract payments
 *      by reference and update their status + the parent order's payment_status
 *
 */
class ContractPayment
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // CREATE PAYMENT RECORD
    // ==========================================================

    /**
     * Creates a payment record for a contract order.
     * Called after M-Pesa STK push is initiated or COD is confirmed.
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_contract_payments
                (contract_id, order_id, user_id, amount, currency,
                 method_id, reference, status, notes)
            VALUES
                (:contract_id, :order_id, :user_id, :amount, :currency,
                 :method_id, :reference, :status, :notes)
        ");

        $stmt->execute([
            ':contract_id' => (int) $data['contract_id'],
            ':order_id'    => (int) $data['order_id'],
            ':user_id'     => (int) $data['user_id'],
            ':amount'      => (float) $data['amount'],
            ':currency'    => $data['currency'] ?? 'KES',
            ':method_id'   => $data['method_id'] ?? null,
            ':reference'   => $data['reference'] ?? null,
            ':status'      => $data['status'] ?? 'pending',
            ':notes'       => $data['notes'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ==========================================================
    // UPDATE STATUS
    // ==========================================================

    public function updateStatus(int $paymentId, string $status, ?string $transactionId = null): void
    {
        $this->pdo->prepare("
            UPDATE isk_contract_payments
            SET status = ?,
                transaction_id = COALESCE(?, transaction_id),
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$status, $transactionId, $paymentId]);
    }

    // ==========================================================
    // FIND BY REFERENCE (for M-Pesa webhook)
    // ==========================================================

    public function findByReference(string $reference): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_contract_payments
            WHERE reference = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([$reference]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // FIND LATEST PAYMENT ATTEMPT FOR AN ORDER (for status polling)
    // ==========================================================

    public function findLatestByOrder(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_contract_payments
            WHERE order_id = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([$orderId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // GET PAYMENT METHOD ID BY SLUG
    // ==========================================================

    /**
     * Fetches the isk_payment_methods.id for a given slug (e.g. 'mpesa').
     * Returns null if the payment method is not found or inactive.
     */
    public function getMethodIdBySlug(string $slug): ?int
    {
        $stmt = $this->pdo->prepare("
            SELECT id FROM isk_payment_methods
            WHERE slug = ? AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$slug]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    // ==========================================================
    // LOG GATEWAY RESPONSE
    // ==========================================================

    public function logGatewayResponse(int $paymentId, string $status, string $response): void
    {
        $this->pdo->prepare("
            INSERT INTO isk_contract_payment_logs (payment_id, status, gateway_response)
            VALUES (?, ?, ?)
        ")->execute([$paymentId, $status, $response]);
    }
}
