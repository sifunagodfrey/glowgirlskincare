<?php

/*
 * PosMpesaSettingsService
 *
 * Reads and saves a vendor's POS M-Pesa settings (isk_pos_vendor_mpesa).
 * Shared by the vendor web API (/vendor/pos/mpesa) and the POS app
 * (/pos/settings/mpesa) so both apply the same validation and storage rules.
 *
 * Modes:
 *   own_credentials    shortcode + consumer key + consumer secret + passkey
 *                      (optional till_number when the shortcode is a store number)
 *   isokoni_shortcode  till or paybill number only; Isokoni credentials are used
 *
 * Consumer key and secret are stored with MySQL AES_ENCRYPT using
 * POS_MPESA_ENCRYPT_KEY and are never returned; only has_* flags and masked
 * tails are exposed. Blank or masked values on save keep the stored value.
 *
 * Saving own_credentials settings also registers C2B confirmation URLs
 * (best effort) so direct till/paybill payments reach the POS payments inbox.
 */

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use PDO;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaGateway;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaException;

class PosMpesaSettingsService
{
    public const CONFIGURE_URL = 'https://isokoni.com/seller/pos/mpesa';

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Settings summary safe to return to any client.
     */
    public function summary(int $vendorId): array
    {
        $row = $this->loadRow($vendorId);
        $platformAvailable = VendorMpesaGateway::platformAvailable($this->pdo);

        if (!$row) {
            return [
                'configured'             => false,
                'is_active'              => false,
                'mode'                   => null,
                'shortcode_type'         => null,
                'shortcode'              => null,
                'till_number'            => null,
                'account_reference'      => null,
                'env'                    => null,
                'has_consumer_key'       => false,
                'has_consumer_secret'    => false,
                'has_passkey'            => false,
                'consumer_key_hint'      => null,
                'consumer_secret_hint'   => null,
                'passkey_hint'           => null,
                'isokoni_mode_available' => $platformAvailable,
                'payment_alerts'         => $this->alertsSummary(null, null),
                'last_tested_at'         => null,
                'configure_url'          => self::CONFIGURE_URL,
            ];
        }

        $mode = $row['mode'] === VendorMpesaGateway::MODE_ISOKONI
            ? VendorMpesaGateway::MODE_ISOKONI
            : VendorMpesaGateway::MODE_OWN;

        $hasKey     = (string) ($row['consumer_key_plain']    ?? '') !== '';
        $hasSecret  = (string) ($row['consumer_secret_plain'] ?? '') !== '';
        $hasPasskey = (string) ($row['passkey']               ?? '') !== '';
        $isActive   = (bool) $row['is_active'];

        $configured = $isActive && !empty($row['shortcode']) && (
            $mode === VendorMpesaGateway::MODE_ISOKONI
                ? $platformAvailable
                : ($hasKey && $hasSecret && $hasPasskey)
        );

        return [
            'configured'             => $configured,
            'is_active'              => $isActive,
            'mode'                   => $mode,
            'shortcode_type'         => $row['shortcode_type'] === VendorMpesaGateway::TYPE_TILL
                                        ? VendorMpesaGateway::TYPE_TILL
                                        : VendorMpesaGateway::TYPE_PAYBILL,
            'shortcode'              => $row['shortcode'],
            'till_number'            => $row['till_number'],
            'account_reference'      => $row['account_reference'],
            'env'                    => $mode === VendorMpesaGateway::MODE_OWN ? $row['env'] : null,
            'has_consumer_key'       => $hasKey,
            'has_consumer_secret'    => $hasSecret,
            'has_passkey'            => $hasPasskey,
            'consumer_key_hint'      => $this->mask($row['consumer_key_plain'] ?? null),
            'consumer_secret_hint'   => $this->mask($row['consumer_secret_plain'] ?? null),
            'passkey_hint'           => $this->mask($row['passkey'] ?? null),
            'isokoni_mode_available' => $platformAvailable,
            'payment_alerts'         => $this->alertsSummary($mode, $row),
            'last_tested_at'         => $row['last_tested_at'],
            'configure_url'          => self::CONFIGURE_URL,
        ];
    }

    /**
     * Validate and store settings.
     *
     * Body fields:
     *   mode               own_credentials | isokoni_shortcode   (default own_credentials)
     *   shortcode_type     paybill | till                        (default paybill)
     *   shortcode          digits, required
     *   till_number        digits, optional, own_credentials + till only
     *   account_reference  optional, max 12 chars
     *   consumer_key       own_credentials; required unless already stored
     *   consumer_secret    own_credentials; required unless already stored
     *   passkey            own_credentials; required unless already stored
     *   env                production | sandbox, own_credentials only
     *
     * @throws VendorMpesaException with a message safe to show the vendor
     */
    public function save(int $vendorId, int $userId, array $body): array
    {
        $mode = ($body['mode'] ?? VendorMpesaGateway::MODE_OWN) === VendorMpesaGateway::MODE_ISOKONI
            ? VendorMpesaGateway::MODE_ISOKONI
            : VendorMpesaGateway::MODE_OWN;

        $type = ($body['shortcode_type'] ?? VendorMpesaGateway::TYPE_PAYBILL) === VendorMpesaGateway::TYPE_TILL
            ? VendorMpesaGateway::TYPE_TILL
            : VendorMpesaGateway::TYPE_PAYBILL;

        $shortcode  = preg_replace('/\s+/', '', (string) ($body['shortcode'] ?? '')) ?? '';
        $tillNumber = preg_replace('/\s+/', '', (string) ($body['till_number'] ?? '')) ?? '';
        $accountRef = trim((string) ($body['account_reference'] ?? ''));
        $env        = ($body['env'] ?? 'production') === 'sandbox' ? 'sandbox' : 'production';

        if (!preg_match('/^\d{5,10}$/', $shortcode)) {
            throw new VendorMpesaException(
                $type === VendorMpesaGateway::TYPE_TILL
                    ? 'Enter a valid till number (digits only).'
                    : 'Enter a valid paybill number (digits only).'
            );
        }

        if ($tillNumber !== '' && !preg_match('/^\d{5,10}$/', $tillNumber)) {
            throw new VendorMpesaException('Till number must contain digits only.');
        }

        if (mb_strlen($accountRef) > 12) {
            throw new VendorMpesaException('Account reference can be at most 12 characters.');
        }

        if ($mode === VendorMpesaGateway::MODE_ISOKONI) {
            if (!VendorMpesaGateway::platformAvailable($this->pdo)) {
                throw new VendorMpesaException(
                    'Till / Paybill only mode is not available right now. Use your own Daraja credentials.'
                );
            }
            $tillNumber = '';
            $env        = 'production';
        }

        if ($type === VendorMpesaGateway::TYPE_PAYBILL) {
            $tillNumber = '';
        }

        $encKey   = $this->encryptionKey();
        $existing = $this->loadRow($vendorId);

        $newKey     = $this->credentialInput($body['consumer_key']    ?? null);
        $newSecret  = $this->credentialInput($body['consumer_secret'] ?? null);
        $newPasskey = $this->credentialInput($body['passkey']         ?? null);

        if ($mode === VendorMpesaGateway::MODE_OWN) {
            $missing = [];
            if ($newKey === null && (string) ($existing['consumer_key_plain'] ?? '') === '') {
                $missing[] = 'consumer key';
            }
            if ($newSecret === null && (string) ($existing['consumer_secret_plain'] ?? '') === '') {
                $missing[] = 'consumer secret';
            }
            if ($newPasskey === null && (string) ($existing['passkey'] ?? '') === '') {
                $missing[] = 'passkey';
            }
            if ($missing) {
                throw new VendorMpesaException(
                    'Enter your ' . implode(', ', $missing) . ', or choose "Till / Paybill only".'
                );
            }
        }

        $this->pdo->beginTransaction();
        try {
            if ($existing) {
                $this->pdo->prepare("
                    UPDATE isk_pos_vendor_mpesa
                    SET mode              = :mode,
                        shortcode         = :shortcode,
                        shortcode_type    = :shortcode_type,
                        till_number       = :till_number,
                        account_reference = :account_reference,
                        env               = :env,
                        callback_url      = :callback_url,
                        configured_by     = :configured_by,
                        is_active         = 1,
                        updated_at        = NOW()
                    WHERE vendor_id = :vendor_id
                ")->execute($this->plainParams($vendorId, $userId, $mode, $type, $shortcode, $tillNumber, $accountRef, $env));
            } else {
                $this->pdo->prepare("
                    INSERT INTO isk_pos_vendor_mpesa
                        (vendor_id, mode, shortcode, shortcode_type, till_number,
                         account_reference, env, callback_url, is_active,
                         configured_by, created_at, updated_at)
                    VALUES
                        (:vendor_id, :mode, :shortcode, :shortcode_type, :till_number,
                         :account_reference, :env, :callback_url, 1,
                         :configured_by, NOW(), NOW())
                ")->execute($this->plainParams($vendorId, $userId, $mode, $type, $shortcode, $tillNumber, $accountRef, $env));
            }

            if ($newKey !== null) {
                $this->pdo->prepare(
                    "UPDATE isk_pos_vendor_mpesa SET consumer_key_enc = AES_ENCRYPT(?, ?) WHERE vendor_id = ?"
                )->execute([$newKey, $encKey, $vendorId]);
            }
            if ($newSecret !== null) {
                $this->pdo->prepare(
                    "UPDATE isk_pos_vendor_mpesa SET consumer_secret_enc = AES_ENCRYPT(?, ?) WHERE vendor_id = ?"
                )->execute([$newSecret, $encKey, $vendorId]);
            }
            if ($newPasskey !== null) {
                $this->pdo->prepare(
                    "UPDATE isk_pos_vendor_mpesa SET passkey = ? WHERE vendor_id = ?"
                )->execute([$newPasskey, $vendorId]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $shortcodeChanged = !$existing || $existing['shortcode'] !== $shortcode;
        if ($mode === VendorMpesaGateway::MODE_OWN && ($shortcodeChanged || empty($existing['c2b_registered_at']))) {
            try {
                $this->registerC2b($vendorId);
            } catch (\Throwable $e) {
                error_log('[PosMpesaSettingsService] C2B registration skipped: ' . $e->getMessage());
            }
        }

        return $this->summary($vendorId);
    }

    /**
     * Register C2B confirmation URLs so direct till/paybill payments appear
     * in the POS payments inbox. Own-credentials vendors only.
     *
     * @throws VendorMpesaException
     */
    public function registerC2b(int $vendorId): array
    {
        return VendorMpesaGateway::forVendor($this->pdo, $vendorId)->registerC2bUrls();
    }

    // =========================================================
    // HELPERS
    // =========================================================

    /**
     * Whether direct (non-STK) till/paybill payments reach the POS inbox.
     */
    private function alertsSummary(?string $mode, ?array $row): array
    {
        if ($mode !== VendorMpesaGateway::MODE_OWN) {
            return [
                'available'     => false,
                'enabled'       => false,
                'registered_at' => null,
                'message'       => 'STK push payments appear automatically. Alerts for customers who pay the till '
                                 . 'directly need your own Daraja credentials.',
            ];
        }

        $enabled = !empty($row['c2b_registered_at']);

        return [
            'available'     => true,
            'enabled'       => $enabled,
            'registered_at' => $row['c2b_registered_at'] ?? null,
            'message'       => $enabled
                ? 'Payments made straight to your till or paybill appear in the POS.'
                : ($row['c2b_register_result'] ?? 'Not registered yet.'),
        ];
    }

    private function plainParams(
        int $vendorId,
        int $userId,
        string $mode,
        string $type,
        string $shortcode,
        string $tillNumber,
        string $accountRef,
        string $env
    ): array {
        return [
            ':vendor_id'         => $vendorId,
            ':mode'              => $mode,
            ':shortcode'         => $shortcode,
            ':shortcode_type'    => $type,
            ':till_number'       => $tillNumber !== '' ? $tillNumber : null,
            ':account_reference' => $accountRef !== '' ? $accountRef : null,
            ':env'               => $env,
            ':callback_url'      => VendorMpesaGateway::publicBaseUrl()
                                    . "/api/v1/webhooks/pos/mpesa/{$vendorId}",
            ':configured_by'     => $userId,
        ];
    }

    private function loadRow(int $vendorId): ?array
    {
        $encKey = $this->encryptionKey();

        $stmt = $this->pdo->prepare("
            SELECT
                mode,
                shortcode,
                shortcode_type,
                till_number,
                passkey,
                account_reference,
                env,
                is_active,
                last_tested_at,
                c2b_registered_at,
                c2b_register_result,
                AES_DECRYPT(consumer_key_enc,    :key1) AS consumer_key_plain,
                AES_DECRYPT(consumer_secret_enc, :key2) AS consumer_secret_plain
            FROM isk_pos_vendor_mpesa
            WHERE vendor_id = :vendor_id
            LIMIT 1
        ");
        $stmt->execute([':key1' => $encKey, ':key2' => $encKey, ':vendor_id' => $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Returns the trimmed credential, or null when the field was left blank
     * or still holds the masked placeholder shown by the client.
     */
    private function credentialInput(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === '' || str_contains($value, '•') || str_contains($value, '*')) {
            return null;
        }
        return $value;
    }

    private function mask(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        return '••••' . mb_substr($value, -4);
    }

    /**
     * @throws VendorMpesaException
     */
    private function encryptionKey(): string
    {
        $key = $_ENV['POS_MPESA_ENCRYPT_KEY'] ?? '';
        if ($key === '') {
            error_log('[PosMpesaSettingsService] POS_MPESA_ENCRYPT_KEY is not set in the API .env');
            throw new VendorMpesaException('M-Pesa settings are not available right now. Please contact support.');
        }
        return $key;
    }
}
