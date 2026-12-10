<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * Address Model
 * --------------------------------------------------------------------------
 *
 * Handles address logic mapped to isk_user_profiles.
 *
 * Notes:
 * - One address per user
 * - Uses upsert pattern
 * - Safe for future multi-address expansion
 *
 */

class Address
{
    private PDO $pdo;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // --------------------------------------------------------------------------
    // Get Address
    // --------------------------------------------------------------------------

    public function getAddress(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                street_address,
                delivery_location,
                county,
                country
            FROM isk_user_profiles
            WHERE user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$profile) {
            return [
                'street_address'    => null,
                'delivery_location' => null,
                'county'            => null,
                'country'           => null,
            ];
        }

        return [
            'street_address'    => $profile['street_address'],
            'delivery_location' => $profile['delivery_location'],
            'county'            => $profile['county'],
            'country'           => $profile['country'],
        ];
    }

    // --------------------------------------------------------------------------
    // Save Address (Insert or Update)
    // --------------------------------------------------------------------------

    public function saveAddress(int $userId, array $data): void
    {
        $this->pdo->beginTransaction();

        try {

            $existsStmt = $this->pdo->prepare("
                SELECT id
                FROM isk_user_profiles
                WHERE user_id = ?
                LIMIT 1
            ");

            $existsStmt->execute([$userId]);
            $profileId = $existsStmt->fetchColumn();

            if ($profileId) {

                $update = $this->pdo->prepare("
                    UPDATE isk_user_profiles
                    SET
                        street_address    = ?,
                        delivery_location = ?,
                        county            = ?,
                        country           = ?,
                        updated_at        = NOW()
                    WHERE user_id = ?
                    LIMIT 1
                ");

                $update->execute([
                    $data['street_address'],
                    $data['delivery_location'],
                    $data['county'],
                    $data['country'],
                    $userId
                ]);

            } else {

                $insert = $this->pdo->prepare("
                    INSERT INTO isk_user_profiles
                    (
                        user_id,
                        street_address,
                        delivery_location,
                        county,
                        country,
                        created_at,
                        updated_at
                    )
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                ");

                $insert->execute([
                    $userId,
                    $data['street_address'],
                    $data['delivery_location'],
                    $data['county'],
                    $data['country']
                ]);
            }

            $this->pdo->commit();

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // --------------------------------------------------------------------------
    // Delete Address (Nullify Fields)
    // --------------------------------------------------------------------------

    public function deleteAddress(int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_user_profiles
            SET
                street_address    = NULL,
                delivery_location = NULL,
                county            = NULL,
                country           = NULL,
                updated_at        = NOW()
            WHERE user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);
    }
}