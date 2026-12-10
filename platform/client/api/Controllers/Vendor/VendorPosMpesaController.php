<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;

/**
 * ─────────────────────────────────────────────────────────────────────────────
 * VendorPosMpesaController — Sprint S3
 * ─────────────────────────────────────────────────────────────────────────────
 *
 * Website vendor dashboard — vendor configures their POS M-Pesa credentials.
 *
 * Routes (vendor middleware — role_id = 3):
 *   GET  /vendor/pos/mpesa  → show()    Returns masked credentials + status
 *   POST /vendor/pos/mpesa  → save()    Save/update encrypted credentials
 *
 * Security:
 *   - consumer_key and consumer_secret are AES-256 encrypted before storing
 *   - show() returns masked values only (e.g. "••••••••A1B2") — never plain text
 *   - Callback URL is system-generated from vendor_id — vendor cannot change it
 *   - POS_MPESA_ENCRYPT_KEY must be set in .env
 */
class VendorPosMpesaController
{
    private PDO    $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

    // ==========================================================
    // GET /vendor/pos/mpesa
    // ==========================================================

    /**
     * Returns current M-Pesa configuration (masked credentials).
     * Used by the website vendor dashboard settings page.
     */
    public function show(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $row = $this->getRow((int) $vendor['id']);

            if (!$row) {
                // No credentials yet — return empty template
                return Response::success('M-Pesa not configured.', [
                    'configured'        => false,
                    'shortcode'         => null,
                    'consumer_key'      => null,
                    'consumer_secret'   => null,
                    'passkey'           => null,
                    'account_reference' => null,
                    'env'               => 'production',
                    'callback_url'      => $this->buildCallbackUrl((int) $vendor['id']),
                    'last_tested_at'    => null,
                ]);
            }

            return Response::success('M-Pesa configuration fetched.', [
                'configured'        => true,
                'shortcode'         => $row['shortcode'],
                // Mask credentials — show last 4 chars only
                'consumer_key'      => $this->mask($row['consumer_key_plain']),
                'consumer_secret'   => $this->mask($row['consumer_secret_plain']),
                'passkey'           => $this->mask($row['passkey']),
                'account_reference' => $row['account_reference'],
                'env'               => $row['env'],
                'callback_url'      => $row['callback_url']
                    ?? $this->buildCallbackUrl((int) $vendor['id']),
                'last_tested_at'    => $row['last_tested_at'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to load M-Pesa settings.');
        }
    }

    // ==========================================================
    // POST /vendor/pos/mpesa
    // ==========================================================

    /**
     * Save or update vendor M-Pesa credentials.
     * Encrypts consumer_key and consumer_secret before storing.
     *
     * Request body:
     *   shortcode           (string, required) Safaricom business shortcode
     *   consumer_key        (string, required) Safaricom API consumer key
     *   consumer_secret     (string, required) Safaricom API consumer secret
     *   passkey             (string, required) Lipa na M-Pesa passkey
     *   account_reference   (string, optional) Default account reference
     *   env                 (string, optional) production|sandbox (default: production)
     *
     * Note: callback_url is ALWAYS generated server-side — not accepted from request.
     */
    public function save(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $validation = Validator::validate($body, [
                'shortcode'       => 'required',
                'consumer_key'    => 'required',
                'consumer_secret' => 'required',
                'passkey'         => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError(
                    'shortcode, consumer_key, consumer_secret and passkey are required.',
                    array_keys($validation['errors'])
                );
            }

            $vendorId    = (int) $vendor['id'];
            $encKey      = $this->getEncryptionKey();
            $callbackUrl = $this->buildCallbackUrl($vendorId);
            $env         = in_array($body['env'] ?? '', ['sandbox', 'production'])
                           ? $body['env']
                           : 'production';

            $existing = $this->pdo->prepare(
                "SELECT id FROM isk_pos_vendor_mpesa WHERE vendor_id = ? LIMIT 1"
            );
            $existing->execute([$vendorId]);
            $exists = $existing->fetch(PDO::FETCH_ASSOC);

            if ($exists) {
                // Update — only overwrite credentials if non-empty (allows partial update)
                $updateFields  = [
                    'shortcode         = :shortcode',
                    'account_reference = :account_reference',
                    'env               = :env',
                    'callback_url      = :callback_url',
                    'configured_by     = :configured_by',
                    'is_active         = 1',
                    'updated_at        = NOW()',
                ];
                $params = [
                    ':shortcode'         => trim($body['shortcode']),
                    ':account_reference' => trim($body['account_reference'] ?? 'POS Order'),
                    ':env'               => $env,
                    ':callback_url'      => $callbackUrl,
                    ':configured_by'     => $userId,
                    ':vendor_id'         => $vendorId,
                ];

                // Only update encrypted fields if non-empty (vendor may re-save form without re-entering)
                if (!empty(trim($body['consumer_key'])) && !str_contains($body['consumer_key'], '•')) {
                    $updateFields[] = 'consumer_key_enc = AES_ENCRYPT(:consumer_key, :enc_key_ck)';
                    $params[':consumer_key']  = trim($body['consumer_key']);
                    $params[':enc_key_ck']    = $encKey;
                }
                if (!empty(trim($body['consumer_secret'])) && !str_contains($body['consumer_secret'], '•')) {
                    $updateFields[] = 'consumer_secret_enc = AES_ENCRYPT(:consumer_secret, :enc_key_cs)';
                    $params[':consumer_secret'] = trim($body['consumer_secret']);
                    $params[':enc_key_cs']      = $encKey;
                }
                if (!empty(trim($body['passkey'])) && !str_contains($body['passkey'], '•')) {
                    $updateFields[] = 'passkey = :passkey';
                    $params[':passkey'] = trim($body['passkey']);
                }

                $sql = 'UPDATE isk_pos_vendor_mpesa SET '
                    . implode(', ', $updateFields)
                    . ' WHERE vendor_id = :vendor_id';

                $this->pdo->prepare($sql)->execute($params);

            } else {
                // Insert new row
                $this->pdo->prepare("
                    INSERT INTO isk_pos_vendor_mpesa
                        (vendor_id, consumer_key_enc, consumer_secret_enc,
                         shortcode, passkey, account_reference, env,
                         callback_url, is_active, configured_by, created_at, updated_at)
                    VALUES
                        (:vendor_id,
                         AES_ENCRYPT(:consumer_key,    :enc_key_ck),
                         AES_ENCRYPT(:consumer_secret, :enc_key_cs),
                         :shortcode, :passkey, :account_reference, :env,
                         :callback_url, 1, :configured_by, NOW(), NOW())
                ")->execute([
                    ':vendor_id'        => $vendorId,
                    ':consumer_key'     => trim($body['consumer_key']),
                    ':enc_key_ck'       => $encKey,
                    ':consumer_secret'  => trim($body['consumer_secret']),
                    ':enc_key_cs'       => $encKey,
                    ':shortcode'        => trim($body['shortcode']),
                    ':passkey'          => trim($body['passkey']),
                    ':account_reference'=> trim($body['account_reference'] ?? 'POS Order'),
                    ':env'              => $env,
                    ':callback_url'     => $callbackUrl,
                    ':configured_by'    => $userId,
                ]);
            }

            return Response::success('M-Pesa credentials saved successfully.', [
                'shortcode'    => trim($body['shortcode']),
                'env'          => $env,
                'callback_url' => $callbackUrl,
            ]);

        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'ENCRYPT_KEY')) {
                return Response::serverError('Server configuration error. Contact support.');
            }
            return Response::serverError('Failed to save M-Pesa credentials.');
        }
    }

    // =========================================================
    // PRIVATE HELPERS
    // =========================================================

    /**
     * Load row with decrypted fields for internal use (never returned to client).
     */
    private function getRow(int $vendorId): ?array
    {
        $encKey = $this->getEncryptionKey();

        $stmt = $this->pdo->prepare("
            SELECT
                shortcode,
                passkey,
                account_reference,
                env,
                callback_url,
                last_tested_at,
                AES_DECRYPT(consumer_key_enc,    :key) AS consumer_key_plain,
                AES_DECRYPT(consumer_secret_enc, :key) AS consumer_secret_plain
            FROM isk_pos_vendor_mpesa
            WHERE vendor_id = :vendor_id
              AND is_active  = 1
            LIMIT 1
        ");
        $stmt->execute([':key' => $encKey, ':vendor_id' => $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Mask a credential: show only last 4 characters. */
    private function mask(?string $value): ?string
    {
        if ($value === null || strlen($value) === 0) return null;
        $len = mb_strlen($value);
        if ($len <= 4) return str_repeat('•', $len);
        return str_repeat('•', $len - 4) . mb_substr($value, -4);
    }

    private function buildCallbackUrl(int $vendorId): string
    {
        $base = rtrim($_ENV['APP_URL'] ?? 'https://isokoni.com', '/');
        return "{$base}/api/v1/webhooks/pos/mpesa/{$vendorId}";
    }

    private function getEncryptionKey(): string
    {
        $key = $_ENV['POS_MPESA_ENCRYPT_KEY'] ?? '';
        if (empty($key)) {
            throw new Exception('POS_MPESA_ENCRYPT_KEY not set in .env');
        }
        return $key;
    }
}
