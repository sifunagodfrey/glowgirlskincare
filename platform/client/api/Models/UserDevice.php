<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

class UserDevice
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // REGISTER OR UPDATE TOKEN
    // ==========================================================

    public function register(
        int $userId,
        string $token,
        string $platform
    ): void {

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_user_devices 
                (user_id, device_token, platform, is_active)
            VALUES (?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                platform = VALUES(platform),
                is_active = 1
        ");

        $stmt->execute([$userId, $token, $platform]);
    }

    // ==========================================================
    // DEACTIVATE TOKEN
    // ==========================================================

    public function deactivate(string $token): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_user_devices
            SET is_active = 0
            WHERE device_token = ?
        ");

        $stmt->execute([$token]);
    }

    // ==========================================================
    // GET USER ACTIVE TOKENS
    // ==========================================================

    public function getActiveTokens(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT device_token
            FROM isk_user_devices
            WHERE user_id = ?
              AND is_active = 1
        ");

        $stmt->execute([$userId]);

        return array_column(
            $stmt->fetchAll(PDO::FETCH_ASSOC),
            'device_token'
        );
    }
}