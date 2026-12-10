<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;
use Exception;

/**
 * --------------------------------------------------------------------------
 * PaymentPreference Model
 * --------------------------------------------------------------------------
 *
 * Handles:
 * - Retrieve available active payment methods
 * - Retrieve current user payment preference
 * - Insert or update payment preference
 *
 */

class PaymentPreference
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
    // Get Payment Settings
    // --------------------------------------------------------------------------

    public function getPaymentSettings(int $userId): array
    {
        return [
            'current_preference' => $this->getCurrentPreference($userId),
            'available_methods'  => $this->getActiveMethods(),
        ];
    }

    // --------------------------------------------------------------------------
    // Update Payment Preference
    // --------------------------------------------------------------------------

    public function updatePaymentPreference(
        int $userId,
        int $paymentMethodId,
        ?array $details = null
    ): void {

        if (!$this->isValidPaymentMethod($paymentMethodId)) {
            throw new Exception('Invalid or inactive payment method.');
        }

        $this->pdo->beginTransaction();

        try {

            $detailsJson = $details
                ? json_encode($details, JSON_UNESCAPED_UNICODE)
                : null;

            $stmt = $this->pdo->prepare("
                SELECT id
                FROM isk_customer_payment_preferences
                WHERE user_id = ?
                LIMIT 1
            ");

            $stmt->execute([$userId]);
            $exists = $stmt->fetchColumn();

            if ($exists) {

                $update = $this->pdo->prepare("
                    UPDATE isk_customer_payment_preferences
                    SET payment_method_id = ?,
                        details           = ?,
                        updated_at        = NOW()
                    WHERE user_id = ?
                    LIMIT 1
                ");

                $update->execute([
                    $paymentMethodId,
                    $detailsJson,
                    $userId
                ]);

            } else {

                $insert = $this->pdo->prepare("
                    INSERT INTO isk_customer_payment_preferences
                    (
                        user_id,
                        payment_method_id,
                        details,
                        created_at,
                        updated_at
                    )
                    VALUES (?, ?, ?, NOW(), NOW())
                ");

                $insert->execute([
                    $userId,
                    $paymentMethodId,
                    $detailsJson
                ]);
            }

            $this->pdo->commit();

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // --------------------------------------------------------------------------
    // Get Current Preference
    // --------------------------------------------------------------------------

    private function getCurrentPreference(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                p.payment_method_id,
                p.details,
                m.name,
                m.slug,
                m.user_input_label,
                m.user_input_description,
                m.thumbnail
            FROM isk_customer_payment_preferences p
            JOIN isk_payment_methods m 
                ON m.id = p.payment_method_id
            WHERE p.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return [
            'payment_method_id'      => (int) $row['payment_method_id'],
            'name'                   => $row['name'],
            'slug'                   => $row['slug'],
            'user_input_label'       => $row['user_input_label'],
            'user_input_description' => $row['user_input_description'],
            'thumbnail'              => $row['thumbnail'],
            'details'                => $row['details']
                ? json_decode($row['details'], true)
                : null,
        ];
    }

    // --------------------------------------------------------------------------
    // Get Active Payment Methods
    // --------------------------------------------------------------------------

    private function getActiveMethods(): array
    {
        $stmt = $this->pdo->query("
            SELECT 
                id,
                name,
                slug,
                description,
                user_input_label,
                user_input_description,
                thumbnail
            FROM isk_payment_methods
            WHERE is_active = 1
            ORDER BY name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // --------------------------------------------------------------------------
    // Validate Payment Method
    // --------------------------------------------------------------------------

    private function isValidPaymentMethod(int $methodId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM isk_payment_methods
            WHERE id = ?
              AND is_active = 1
            LIMIT 1
        ");

        $stmt->execute([$methodId]);

        return (bool) $stmt->fetchColumn();
    }

    // --------------------------------------------------------------------------
    // Get Method Name (for confirmation email)
    // --------------------------------------------------------------------------

    public function getMethodName(int $methodId): ?string
    {
        $stmt = $this->pdo->prepare("
            SELECT name FROM isk_payment_methods WHERE id = ? LIMIT 1
        ");

        $stmt->execute([$methodId]);
        $name = $stmt->fetchColumn();

        return $name !== false ? (string) $name : null;
    }
}