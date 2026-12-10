<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * SystemLog Model
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles all database operations related to isk_system_logs table.
 *
 * Responsibilities:
 * - Record important system activities (login success/fail, password reset, etc.)
 * - Support guest logging (nullable user_id)
 *
 * Table:
 * - isk_system_logs
 *
 * Used By:
 * - AuthController (login success/failure)
 * - AuthController (forgot/reset password events)
 * - Any other module that needs audit/activity logs
 *
 */

class SystemLog
{
    // -------------------
    // Constructor
    // -------------------

    public function __construct(
        private PDO $pdo
    ) {}

    // -------------------
    // Create Log Entry
    // -------------------
    /**
     * Insert a new system log record.
     *
     * @param int|null $userId Nullable for guest events
     * @param string   $description Activity message
     * @param string|null $ipAddress IPv4/IPv6 address (optional)
     * @param string|null $userAgent Browser/device info (optional)
     * @param int $isRead Defaults to 0 (unread)
     */
    public function create(
        ?int $userId,
        string $description,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        int $isRead = 0
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_system_logs
            (user_id, description, ip_address, user_agent, is_read, created_at)
            VALUES (:user_id, :description, :ip_address, :user_agent, :is_read, NOW())
        ");

        $stmt->execute([
            'user_id'     => $userId,
            'description' => $description,
            'ip_address'  => $ipAddress,
            'user_agent'  => $userAgent,
            'is_read'     => $isRead,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // -------------------
    // Mark One Log As Read
    // -------------------

    public function markAsRead(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_system_logs
            SET is_read = 1
            WHERE id = ?
            LIMIT 1
        ");

        return $stmt->execute([$id]);
    }

    // -------------------
    // Get Logs For User (Latest First)
    // -------------------

    public function getByUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min($limit, 200));

        $stmt = $this->pdo->prepare("
            SELECT id, user_id, description, ip_address, user_agent, created_at, is_read
            FROM isk_system_logs
            WHERE user_id = ?
            ORDER BY id DESC
            LIMIT {$limit}
        ");

        $stmt->execute([$userId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows ?: [];
    }
}