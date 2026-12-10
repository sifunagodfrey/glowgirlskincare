<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * PendingUser Model
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles all database operations related to isk_pending_users table.
 *
 * Responsibilities:
 * - Store pending signup records (step 1)
 * - Retrieve pending user for OTP verification (step 2)
 * - Delete old pending records to prevent duplicates
 *
 * Table:
 * - isk_pending_users
 *
 * Used By:
 * - AuthController::registerStart()
 * - AuthController::registerVerify()
 *
 */

class PendingUser
{
    // -------------------
    // Constructor
    // -------------------

    public function __construct(
        private PDO $pdo
    ) {}

    // -------------------
    // Find By Email
    // -------------------

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_pending_users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);

        $pending = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pending ?: null;
    }

    // -------------------
    // Find By Email And Code
    // -------------------

    public function findByEmailAndCode(string $email, string $code): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM isk_pending_users
            WHERE email = ? AND verification_code = ?
            LIMIT 1
        ");

        $stmt->execute([$email, $code]);

        $pending = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pending ?: null;
    }

    // -------------------
    // Delete By Email
    // -------------------

    public function deleteByEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM isk_pending_users
            WHERE email = ?
        ");

        return $stmt->execute([$email]);
    }

    // -------------------
    // Delete By ID
    // -------------------

    public function deleteById(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM isk_pending_users
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$id]);
    }

    // -------------------
    // Create Pending User
    // -------------------

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_pending_users
            (first_name, last_name, email, phone, password_hash,
             verification_code, expires_at, resend_available_at,
             ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $data['first_name'] ?? null,
            $data['last_name'] ?? null,
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['password_hash'] ?? null,
            $data['verification_code'] ?? null,
            $data['expires_at'] ?? null,
            $data['resend_available_at'] ?? null,
            $data['ip_address'] ?? null,
            $data['user_agent'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // -------------------
    // Check If Pending Code Expired
    // -------------------

    public function isExpired(array $pending): bool
    {
        $expiresAt = (string) ($pending['expires_at'] ?? '');

        if ($expiresAt === '') {
            return true;
        }

        return strtotime($expiresAt) < time();
    }

    // -------------------
    // Check If Resend Allowed
    // -------------------

    public function canResend(array $pending): bool
    {
        $resendAt = (string) ($pending['resend_available_at'] ?? '');

        if ($resendAt === '') {
            return true;
        }

        return strtotime($resendAt) <= time();
    }
}