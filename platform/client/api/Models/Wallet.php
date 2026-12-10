<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Wallet Model
 * --------------------------------------------------------------------------
 *
 * Tables:
 *   isk_wallets
 *     id, user_id (UNIQUE), balance, currency, is_active,
 *     created_at, updated_at
 *
 *   isk_wallet_transactions
 *     id, user_id, wallet_id, type (credit|debit|refund|reversal),
 *     amount, balance_after, reference, description, order_id, created_at
 *
 *   isk_pending_wallet_mpesa
 *     id, user_id, checkout_request_id (UNIQUE), amount, phone, status
 *
 * Key Rules:
 *   - Never update balance directly. Always insert a transaction + update
 *     balance atomically inside a transaction.
 *   - balance_after is recorded on every transaction for audit trail.
 *   - amount is always positive — direction determined by type.
 *   - A frozen wallet (is_active = 0) cannot be credited or debited.
 *
 */
class Wallet
{
    private PDO $pdo;

    public const MIN_TOPUP = 10.00; // KES

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET WALLET BALANCE
    // GET /wallet/balance  [auth]
    // ==========================================================

    /**
     * Returns the wallet record for a user.
     * Returns zero-balance response if wallet does not exist yet.
     */
    public function getByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, balance, currency, is_active, created_at, updated_at
            FROM isk_wallets
            WHERE user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return [
                'wallet_id'  => null,
                'balance'    => 0.00,
                'currency'   => 'KES',
                'is_active'  => true,
                'created_at' => null,
            ];
        }

        return [
            'wallet_id'  => (int) $row['id'],
            'balance'    => (float) $row['balance'],
            'currency'   => $row['currency'],
            'is_active'  => (bool) $row['is_active'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }

    // ==========================================================
    // TRANSACTION HISTORY
    // GET /wallet/transactions  [auth]
    // ==========================================================

    public function getTransactions(int $userId, array $filters = []): array
    {
        $where   = 'WHERE wt.user_id = :user_id';
        $params  = [':user_id' => $userId];
        $page    = max(1, (int)($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int)($filters['per_page'] ?? 15)));
        $offset  = ($page - 1) * $perPage;

        if (!empty($filters['type'])) {
            $where .= ' AND wt.type = :type';
            $params[':type'] = $filters['type'];
        }

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_wallet_transactions wt {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            SELECT
                wt.id, wt.type, wt.amount, wt.balance_after,
                wt.reference, wt.description, wt.order_id,
                wt.created_at,
                o.order_code
            FROM isk_wallet_transactions wt
            LEFT JOIN isk_orders o ON o.id = wt.order_id
            {$where}
            ORDER BY wt.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => array_map(function (array $row): array {
                return [
                    'id'            => (int) $row['id'],
                    'type'          => $row['type'],
                    'amount'        => (float) $row['amount'],
                    'balance_after' => (float) $row['balance_after'],
                    'reference'     => $row['reference'],
                    'description'   => $row['description'],
                    'order_id'      => $row['order_id'] ? (int) $row['order_id'] : null,
                    'order_code'    => $row['order_code'],
                    'created_at'    => $row['created_at'],
                ];
            }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []),
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / max(1, $perPage)),
            ],
        ];
    }

    // ==========================================================
    // CREDIT WALLET (atomic — used by M-Pesa webhook)
    // ==========================================================

    /**
     * Credits the wallet atomically:
     *   1. Upsert isk_wallets (create if first top-up)
     *   2. Fetch new balance
     *   3. Insert isk_wallet_transactions
     *
     * Must be called inside a transaction by the webhook handler.
     */
    public function credit(int $userId, float $amount, string $reference, string $description = ''): array
    {
        if ($amount <= 0) {
            throw new Exception('Credit amount must be greater than zero.');
        }

        // Upsert wallet
        $this->pdo->prepare("
            INSERT INTO isk_wallets (user_id, balance, currency)
            VALUES (?, ?, 'KES')
            ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)
        ")->execute([$userId, $amount]);

        // Get wallet id and new balance
        $walletStmt = $this->pdo->prepare(
            "SELECT id, balance FROM isk_wallets WHERE user_id = ? LIMIT 1"
        );
        $walletStmt->execute([$userId]);
        $wallet = $walletStmt->fetch(PDO::FETCH_ASSOC);

        $walletId   = (int) $wallet['id'];
        $newBalance = (float) $wallet['balance'];

        // Log transaction
        $this->pdo->prepare("
            INSERT INTO isk_wallet_transactions
                (user_id, wallet_id, type, amount, balance_after, reference, description)
            VALUES (?, ?, 'credit', ?, ?, ?, ?)
        ")->execute([
            $userId, $walletId, $amount, $newBalance,
            $reference, $description ?: 'Wallet top-up',
        ]);

        return [
            'wallet_id'   => $walletId,
            'credited'    => $amount,
            'new_balance' => $newBalance,
        ];
    }

    // ==========================================================
    // DEBIT WALLET (for checkout payment)
    // ==========================================================

    /**
     * Debits the wallet atomically:
     *   1. Check balance is sufficient
     *   2. Deduct from isk_wallets
     *   3. Insert isk_wallet_transactions
     *
     * Returns false if insufficient balance (caller should handle gracefully).
     * Throws on unexpected errors.
     */
    public function debit(
        int     $userId,
        float   $amount,
        string  $description = '',
        ?int    $orderId     = null,
        ?string $reference   = null
    ): bool {
        if ($amount <= 0) {
            throw new Exception('Debit amount must be greater than zero.');
        }

        $this->pdo->beginTransaction();

        try {

            // Lock wallet row
            $stmt = $this->pdo->prepare("
                SELECT id, balance, is_active
                FROM isk_wallets
                WHERE user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$userId]);
            $wallet = $stmt->fetch(PDO::FETCH_ASSOC);

            // No wallet or insufficient balance
            if (!$wallet || (float) $wallet['balance'] < $amount) {
                $this->pdo->rollBack();
                return false;
            }

            if (!(bool) $wallet['is_active']) {
                $this->pdo->rollBack();
                throw new Exception('Your wallet is currently frozen. Please contact support.');
            }

            $walletId   = (int) $wallet['id'];
            $newBalance = round((float) $wallet['balance'] - $amount, 2);

            // Deduct
            $this->pdo->prepare("
                UPDATE isk_wallets SET balance = ? WHERE id = ?
            ")->execute([$newBalance, $walletId]);

            // Log
            $this->pdo->prepare("
                INSERT INTO isk_wallet_transactions
                    (user_id, wallet_id, type, amount, balance_after,
                     description, order_id, reference)
                VALUES (?, ?, 'debit', ?, ?, ?, ?, ?)
            ")->execute([
                $userId, $walletId, $amount, $newBalance,
                $description ?: 'Wallet payment',
                $orderId,
                $reference,
            ]);

            $this->pdo->commit();
            return true;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // STORE PENDING M-PESA TOP-UP
    // ==========================================================

    public function storePendingTopup(int $userId, string $checkoutRequestId, float $amount, string $phone): void
    {
        $this->pdo->prepare("
            INSERT INTO isk_pending_wallet_mpesa
                (user_id, checkout_request_id, amount, phone, status)
            VALUES (?, ?, ?, ?, 'pending')
            ON DUPLICATE KEY UPDATE status = 'pending', updated_at = NOW()
        ")->execute([$userId, $checkoutRequestId, $amount, $phone]);
    }

    // ==========================================================
    // FIND PENDING TOP-UP BY CHECKOUT REQUEST ID (for webhook)
    // ==========================================================

    public function findPendingTopup(string $checkoutRequestId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_pending_wallet_mpesa
            WHERE checkout_request_id = ? AND status = 'pending'
            LIMIT 1
        ");
        $stmt->execute([$checkoutRequestId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // MARK PENDING TOP-UP STATUS
    // ==========================================================

    public function markTopupStatus(string $checkoutRequestId, string $status): void
    {
        $this->pdo->prepare("
            UPDATE isk_pending_wallet_mpesa
            SET status = ?, updated_at = NOW()
            WHERE checkout_request_id = ?
        ")->execute([$status, $checkoutRequestId]);
    }

    // ==========================================================
    // CHECK SUFFICIENT BALANCE
    // ==========================================================

    public function hasSufficientBalance(int $userId, float $amount): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT balance FROM isk_wallets WHERE user_id = ? LIMIT 1"
        );
        $stmt->execute([$userId]);
        $balance = (float) ($stmt->fetchColumn() ?: 0);
        return $balance >= $amount;
    }

    // ==========================================================
    // FIND PENDING MPESA TOP-UP BY USER (for status polling)
    // ==========================================================

    public function findPendingTopupByUser(string $checkoutRequestId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_pending_wallet_mpesa
            WHERE checkout_request_id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$checkoutRequestId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ==========================================================
    // COOPBANK PENDING TOP-UP METHODS
    // ==========================================================

    public function storePendingCoopbankTopup(
        int    $userId,
        string $messageReference,
        float  $amount,
        string $phone
    ): void {
        $this->pdo->prepare("
            INSERT INTO isk_pending_wallet_coopbank
                (user_id, message_reference, amount, phone, status)
            VALUES (?, ?, ?, ?, 'pending')
            ON DUPLICATE KEY UPDATE status = 'pending', updated_at = NOW()
        ")->execute([$userId, $messageReference, $amount, $phone]);
    }

    public function findPendingCoopbankTopup(string $messageReference): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_pending_wallet_coopbank
            WHERE message_reference = ? AND status = 'pending'
            LIMIT 1
        ");
        $stmt->execute([$messageReference]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findPendingCoopbankTopupByUser(string $messageReference, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_pending_wallet_coopbank
            WHERE message_reference = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$messageReference, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function markCoopbankTopupStatus(string $messageReference, string $status): void
    {
        $this->pdo->prepare("
            UPDATE isk_pending_wallet_coopbank
            SET status = ?, updated_at = NOW()
            WHERE message_reference = ?
        ")->execute([$status, $messageReference]);
    }
}
