<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;
use Isokoni\Api\Core\Services\PasswordService;

/**
 * --------------------------------------------------------------------------
 * ContractUserAccess Model
 * --------------------------------------------------------------------------
 *
 * Table: isk_contract_user_access
 *   id, contract_id, staff_user_id, role (manager|admin),
 *   status (active|disabled) DEFAULT 'active', added_by, created_at
 *
 * Mirrors the web client portal's App\Services\ContractAccessService::grant()
 * and Client\Contract\DashboardController::destroyAccess() — only the
 * contract OWNER may grant or revoke access (matches the strict
 * `where('user_id', Auth::id())` ownership check on the web side, not the
 * broader `accessibleBy()` scope used for viewing).
 *
 */
class ContractUserAccess
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // LIST ACCESS FOR A CONTRACT (owner only)
    // GET /v3/contract/{id}/access  [auth]
    // ==========================================================

    public function listByContract(int $contractId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                a.id, a.role, a.status, a.created_at,
                u.id AS user_id, u.first_name, u.last_name, u.email
            FROM isk_contract_user_access a
            JOIN isk_users u ON u.id = a.staff_user_id
            WHERE a.contract_id = ?
            ORDER BY a.created_at DESC
        ");
        $stmt->execute([$contractId]);

        return array_map(function (array $row): array {
            return [
                'id'         => (int) $row['id'],
                'role'       => $row['role'],
                'status'     => $row['status'],
                'created_at' => $row['created_at'],
                'user'       => [
                    'id'    => (int) $row['user_id'],
                    'name'  => trim($row['first_name'] . ' ' . $row['last_name']),
                    'email' => $row['email'],
                ],
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    // ==========================================================
    // GRANT ACCESS BY EMAIL (owner only)
    // POST /v3/contract/{id}/access  [auth]
    // ==========================================================

    /**
     * If the email doesn't belong to an existing user, a new customer
     * account is created with a random password (bcrypt via
     * PasswordService — matches website hashing exactly), and the
     * temporary password is returned so it can be included in the
     * invitation email. The caller is responsible for sending that email;
     * this method never leaks the temp password anywhere except its
     * return value.
     *
     * Returns ['ok' => bool, 'message' => string, 'access' => ?array,
     *          'user' => ?array, 'temp_password' => ?string]
     */
    public function grant(int $contractId, int $ownerUserId, string $email, string $role): array
    {
        $email = strtolower(trim($email));

        // -------------------
        // The contract owner already has full access implicitly.
        // -------------------
        $ownerStmt = $this->pdo->prepare("SELECT email FROM isk_users WHERE id = ? LIMIT 1");
        $ownerStmt->execute([$ownerUserId]);
        $ownerEmail = $ownerStmt->fetchColumn();

        if ($ownerEmail && strtolower($ownerEmail) === $email) {
            return [
                'ok'      => false,
                'message' => 'This email belongs to the contract owner, who already has full access.',
            ];
        }

        $userModel = new User($this->pdo);
        $user      = $userModel->findByEmail($email);
        $tempPassword = null;
        $isNewAccount = false;

        if (!$user) {
            $tempPassword = bin2hex(random_bytes(5)); // 10-char random temp password
            $isNewAccount = true;

            $userId = $userModel->create([
                'first_name' => 'Contract',
                'last_name'  => 'User',
                'email'      => $email,
                'password'   => (new PasswordService())->hash($tempPassword),
                'role_id'    => 4, // Auth::ROLE_CUSTOMER
            ]);

            $user = $userModel->findById($userId);
        }

        // -------------------
        // Prevent duplicate access rows for the same user + contract.
        // -------------------
        $existingStmt = $this->pdo->prepare("
            SELECT id FROM isk_contract_user_access
            WHERE contract_id = ? AND staff_user_id = ?
            LIMIT 1
        ");
        $existingStmt->execute([$contractId, $user['id']]);

        if ($existingStmt->fetchColumn()) {
            return [
                'ok'      => false,
                'message' => 'This user already has access to this contract.',
            ];
        }

        $insert = $this->pdo->prepare("
            INSERT INTO isk_contract_user_access
                (contract_id, staff_user_id, role, status, added_by, created_at)
            VALUES (?, ?, ?, 'active', ?, NOW())
        ");
        $insert->execute([$contractId, $user['id'], $role, $ownerUserId]);

        return [
            'ok'            => true,
            'message'       => 'Access granted and an invitation email has been sent to ' . $email . '.',
            'access_id'     => (int) $this->pdo->lastInsertId(),
            'user'          => $user,
            'is_new_account'=> $isNewAccount,
            'temp_password' => $tempPassword,
        ];
    }

    // ==========================================================
    // REVOKE ACCESS (owner only)
    // DELETE /v3/contract/{id}/access/{accessId}  [auth]
    // ==========================================================

    public function revoke(int $contractId, int $accessId): bool
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM isk_contract_user_access
            WHERE id = ? AND contract_id = ?
        ");
        $stmt->execute([$accessId, $contractId]);

        return $stmt->rowCount() > 0;
    }
}
