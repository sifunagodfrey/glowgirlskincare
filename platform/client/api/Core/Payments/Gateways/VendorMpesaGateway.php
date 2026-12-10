<?php

/*
 * VendorMpesaGateway
 *
 * Sends M-Pesa STK push requests for POS sales on behalf of a single vendor,
 * and queries Safaricom for the result of a push when the callback is late.
 *
 * Each vendor row in isk_pos_vendor_mpesa selects one of two modes:
 *
 *   own_credentials
 *     The vendor's own Daraja app is used. Token, BusinessShortCode and
 *     password come from the vendor's consumer key, consumer secret,
 *     shortcode and passkey (key and secret AES-encrypted at rest).
 *     For a till (Buy Goods) the shortcode is the store/head-office number
 *     and till_number, when set, is used as PartyB.
 *
 *   isokoni_shortcode
 *     The vendor only supplies a till or paybill number. Token,
 *     BusinessShortCode and password come from the Isokoni platform M-Pesa
 *     credentials (isk_payment_methods, slug "mpesa"), and PartyB is the
 *     vendor's till or paybill, so the money settles directly to the vendor.
 *
 * The callback URL is always generated here, never taken from the vendor:
 *   {site}/api/v1/webhooks/pos/mpesa/{vendor_id}/{signature}
 * where {site} is APP_URL without a trailing "/api" (see publicBaseUrl()),
 * and signature is an HMAC of the vendor id keyed with POS_MPESA_ENCRYPT_KEY.
 *
 * Usage:
 *   $gateway = VendorMpesaGateway::forVendor($pdo, $vendorId);
 *   $push    = $gateway->pushDirect(['phone' => '0712345678', 'amount' => 500, 'sale_number' => 'S-001']);
 *   $state   = $gateway->queryStatus($push['checkout_request_id']);
 */

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use PDO;
use Exception;

class VendorMpesaGateway
{
    public const MODE_OWN     = 'own_credentials';
    public const MODE_ISOKONI = 'isokoni_shortcode';

    public const TYPE_PAYBILL = 'paybill';
    public const TYPE_TILL    = 'till';

    private const TX_PAYBILL = 'CustomerPayBillOnline';
    private const TX_TILL    = 'CustomerBuyGoodsOnline';

    private function __construct(
        private PDO   $pdo,
        private int   $vendorId,
        private array $config,
    ) {}

    // =========================================================
    // FACTORY
    // =========================================================

    /**
     * Build a gateway for the vendor's active POS M-Pesa settings.
     *
     * @throws VendorMpesaException when settings are missing or incomplete
     */
    public static function forVendor(PDO $pdo, int $vendorId): self
    {
        $encKey = self::encryptionKey();

        $stmt = $pdo->prepare("
            SELECT
                mode,
                shortcode,
                shortcode_type,
                till_number,
                passkey,
                account_reference,
                env,
                AES_DECRYPT(consumer_key_enc,    :key1) AS consumer_key,
                AES_DECRYPT(consumer_secret_enc, :key2) AS consumer_secret
            FROM isk_pos_vendor_mpesa
            WHERE vendor_id = :vendor_id
              AND is_active  = 1
            LIMIT 1
        ");
        $stmt->execute([':key1' => $encKey, ':key2' => $encKey, ':vendor_id' => $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || empty($row['shortcode'])) {
            throw new VendorMpesaException(
                'M-Pesa is not set up for this store. Add your till or paybill ' .
                'number, or your Daraja credentials, in POS M-Pesa settings.'
            );
        }

        $mode = ($row['mode'] ?? self::MODE_OWN) === self::MODE_ISOKONI
            ? self::MODE_ISOKONI
            : self::MODE_OWN;

        $type = ($row['shortcode_type'] ?? self::TYPE_PAYBILL) === self::TYPE_TILL
            ? self::TYPE_TILL
            : self::TYPE_PAYBILL;

        $vendorShortcode = trim((string) $row['shortcode']);
        $accountRef      = trim((string) ($row['account_reference'] ?? ''));

        if ($mode === self::MODE_ISOKONI) {
            $platform = self::platformCredentials($pdo);

            $config = [
                'consumer_key'       => $platform['consumer_key'],
                'consumer_secret'    => $platform['consumer_secret'],
                'business_shortcode' => $platform['shortcode'],
                'passkey'            => $platform['passkey'],
                'env'                => $platform['env'],
                'party_b'            => $vendorShortcode,
            ];
        } else {
            $consumerKey    = (string) ($row['consumer_key']    ?? '');
            $consumerSecret = (string) ($row['consumer_secret'] ?? '');
            $passkey        = (string) ($row['passkey']         ?? '');

            if ($consumerKey === '' || $consumerSecret === '' || $passkey === '') {
                throw new VendorMpesaException(
                    'Your M-Pesa Daraja credentials are incomplete. Re-enter the consumer key, ' .
                    'consumer secret and passkey, or switch to "Till / Paybill only" mode.'
                );
            }

            $tillNumber = trim((string) ($row['till_number'] ?? ''));

            $config = [
                'consumer_key'       => $consumerKey,
                'consumer_secret'    => $consumerSecret,
                'business_shortcode' => $vendorShortcode,
                'passkey'            => $passkey,
                'env'                => strtolower((string) ($row['env'] ?? 'production')),
                'party_b'            => ($type === self::TYPE_TILL && $tillNumber !== '')
                                        ? $tillNumber
                                        : $vendorShortcode,
            ];
        }

        $config['mode']              = $mode;
        $config['shortcode_type']    = $type;
        $config['transaction_type']  = $type === self::TYPE_TILL ? self::TX_TILL : self::TX_PAYBILL;
        $config['account_reference'] = $accountRef;
        $config['callback_url']      = self::callbackUrl($vendorId);

        return new self($pdo, $vendorId, $config);
    }

    /**
     * True when the vendor has settings that can send an STK push.
     */
    public static function hasCredentials(PDO $pdo, int $vendorId): bool
    {
        try {
            self::forVendor($pdo, $vendorId);
            return true;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * True when the Isokoni platform M-Pesa method is active and complete,
     * meaning vendors can use "Till / Paybill only" mode.
     */
    public static function platformAvailable(PDO $pdo): bool
    {
        try {
            self::platformCredentials($pdo);
            return true;
        } catch (Exception) {
            return false;
        }
    }

    // =========================================================
    // CALLBACK URL AND SIGNATURE
    // =========================================================

    /**
     * Public site root used to build callback addresses. The API's APP_URL
     * is its own base (https://isokoni.com/api), so a trailing "/api" is
     * removed before "/api/v1/..." is added; a plain site root works too.
     */
    public static function publicBaseUrl(): string
    {
        $base = rtrim((string) ($_ENV['APP_URL'] ?? ''), '/');
        if ($base === '') {
            $base = 'https://isokoni.com';
        }
        if (str_ends_with($base, '/api')) {
            $base = substr($base, 0, -4);
        }
        return $base;
    }

    public static function callbackUrl(int $vendorId): string
    {
        return self::publicBaseUrl() . "/api/v1/webhooks/pos/mpesa/{$vendorId}/" . self::callbackSignature($vendorId);
    }

    public static function callbackSignature(int $vendorId): string
    {
        return substr(hash_hmac('sha256', "pos-mpesa-callback:{$vendorId}", self::encryptionKey()), 0, 40);
    }

    public static function verifyCallbackSignature(int $vendorId, string $signature): bool
    {
        if ($vendorId <= 0 || $signature === '') {
            return false;
        }
        return hash_equals(self::callbackSignature($vendorId), $signature);
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    public function mode(): string
    {
        return $this->config['mode'];
    }

    public function partyB(): string
    {
        return $this->config['party_b'];
    }

    // =========================================================
    // STK PUSH (POS checkout, no order row required)
    // =========================================================

    /**
     * Send an STK push for a POS sale before the sale is recorded.
     *
     * @param  array $data  [ phone, amount, sale_number ]
     * @return array        [ checkout_request_id, merchant_request_id, phone, mode, party_b ]
     * @throws VendorMpesaException
     */
    public function pushDirect(array $data): array
    {
        $saleNumber = trim((string) ($data['sale_number'] ?? 'POS'));

        $result = $this->sendStkPush(
            $this->formatPhone((string) $data['phone']),
            (float) $data['amount'],
            $this->config['account_reference'] !== '' ? $this->config['account_reference'] : $saleNumber,
            "POS {$saleNumber}"
        );

        $this->touchLastTested();

        return $result;
    }

    // =========================================================
    // STK PUSH (existing isk_orders row)
    // =========================================================

    /**
     * Send an STK push for an order stored in isk_orders.
     *
     * @param  array $data  [ order_id, amount, phone, user_id ]
     * @return array        [ status => 'pending', ref => CheckoutRequestID ]
     * @throws VendorMpesaException
     */
    public function charge(array $data): array
    {
        $orderId = (int) $data['order_id'];
        $userId  = (int) $data['user_id'];
        $amount  = (float) $data['amount'];

        $stmt = $this->pdo->prepare("SELECT order_code FROM isk_orders WHERE id = ? LIMIT 1");
        $stmt->execute([$orderId]);
        $orderCode = $stmt->fetchColumn();

        if (!$orderCode) {
            throw new VendorMpesaException('Order not found.');
        }

        $result = $this->sendStkPush(
            $this->formatPhone((string) $data['phone']),
            $amount,
            $this->config['account_reference'] !== '' ? $this->config['account_reference'] : (string) $orderCode,
            "Order {$orderCode}"
        );

        $checkoutId = $result['checkout_request_id'];

        $this->pdo->prepare("
            UPDATE isk_orders
            SET mpesa_checkout_request_id = ?,
                phone          = ?,
                payment_status = 'pending',
                updated_at     = NOW()
            WHERE id = ?
        ")->execute([$checkoutId, $result['phone'], $orderId]);

        $methodStmt = $this->pdo->prepare("SELECT id FROM isk_payment_methods WHERE slug = 'mpesa' LIMIT 1");
        $methodStmt->execute();
        $methodId = (int) $methodStmt->fetchColumn();

        if ($methodId) {
            $this->pdo->prepare("
                INSERT INTO isk_payments
                    (user_id, order_id, amount, method_id, status, reference, created_at)
                VALUES (?, ?, ?, ?, 'pending', ?, NOW())
            ")->execute([$userId, $orderId, (int) round($amount), $methodId, $checkoutId]);
        }

        $this->touchLastTested();

        return ['status' => 'pending', 'ref' => $checkoutId];
    }

    // =========================================================
    // STK QUERY (fallback when the callback has not arrived)
    // =========================================================

    /**
     * Ask Safaricom for the result of an earlier STK push.
     *
     * @return array [ state => pending|confirmed|failed, result_code => ?string, desc => string ]
     */
    public function queryStatus(string $checkoutRequestId): array
    {
        $timestamp = $this->timestamp();

        try {
            $response = $this->post('/mpesa/stkpushquery/v1/query', [
                'BusinessShortCode' => $this->config['business_shortcode'],
                'Password'          => $this->password($timestamp),
                'Timestamp'         => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId,
            ]);
        } catch (Exception $e) {
            return ['state' => 'pending', 'result_code' => null, 'desc' => 'Status check unavailable.'];
        }

        // While the customer has not responded Safaricom returns an errorCode
        // such as 500.001.1001 ("The transaction is being processed").
        if (!isset($response['ResultCode'])) {
            return [
                'state'       => 'pending',
                'result_code' => null,
                'desc'        => (string) ($response['errorMessage'] ?? 'Waiting for customer.'),
            ];
        }

        $code = (string) $response['ResultCode'];
        $desc = (string) ($response['ResultDesc'] ?? '');

        return [
            'state'       => $code === '0' ? 'confirmed' : 'failed',
            'result_code' => $code,
            'desc'        => $desc !== '' ? $desc : ($code === '0' ? 'Payment confirmed' : 'Payment failed'),
        ];
    }

    // =========================================================
    // C2B URL REGISTRATION (direct till/paybill payment alerts)
    // =========================================================

    /**
     * Base URL for the vendor's C2B validation/confirmation callbacks.
     * Safaricom rejects C2B URLs that contain "mpesa" or "safaricom".
     */
    public static function c2bBaseUrl(int $vendorId): string
    {
        return self::publicBaseUrl() . "/api/v1/webhooks/pos/c2b/{$vendorId}/" . self::callbackSignature($vendorId);
    }

    /**
     * Register the vendor's C2B confirmation URL with Safaricom so payments
     * made straight to the till/paybill reach the POS payments inbox.
     *
     * Only possible with the vendor's own Daraja app: Safaricom only lets the
     * app linked to a shortcode register URLs for it. For a till, the store
     * (head-office) number is registered.
     *
     * @return array [ registered => bool, message => string ]
     * @throws VendorMpesaException when the vendor is not in own_credentials mode
     */
    public function registerC2bUrls(): array
    {
        if ($this->config['mode'] !== self::MODE_OWN) {
            throw new VendorMpesaException(
                'Payment alerts for direct till payments need your own Daraja credentials.'
            );
        }

        $base    = self::c2bBaseUrl($this->vendorId);
        $payload = [
            'ShortCode'       => $this->config['business_shortcode'],
            'ResponseType'    => 'Completed',
            'ConfirmationURL' => "{$base}/confirmation",
            'ValidationURL'   => "{$base}/validation",
        ];

        $result = $this->post('/mpesa/c2b/v2/registerurl', $payload);

        if (!$this->c2bRegisterOk($result)) {
            $result = $this->post('/mpesa/c2b/v1/registerurl', $payload);
        }

        $ok      = $this->c2bRegisterOk($result);
        $message = (string) ($result['ResponseDescription'] ?? $result['errorMessage'] ?? ($ok ? 'Success' : 'Registration failed'));

        try {
            $this->pdo->prepare("
                UPDATE isk_pos_vendor_mpesa
                SET c2b_registered_at   = IF(?, NOW(), c2b_registered_at),
                    c2b_register_result = ?
                WHERE vendor_id = ?
            ")->execute([$ok ? 1 : 0, substr($message, 0, 255), $this->vendorId]);
        } catch (Exception) {
            // Informational only
        }

        return ['registered' => $ok, 'message' => $message];
    }

    private function c2bRegisterOk(array $result): bool
    {
        $code = (string) ($result['ResponseCode'] ?? $result['ResponseCode '] ?? '');
        if ($code === '0' || $code === '00000000') {
            return true;
        }
        return stripos((string) ($result['ResponseDescription'] ?? ''), 'success') !== false;
    }

    // =========================================================
    // INTERNALS
    // =========================================================

    /**
     * @return array [ checkout_request_id, merchant_request_id, phone, mode, party_b ]
     * @throws VendorMpesaException
     */
    private function sendStkPush(string $phone, float $amount, string $accountRef, string $description): array
    {
        $amountInt = (int) round($amount);
        if ($amountInt < 1) {
            throw new VendorMpesaException('Amount must be at least KSh 1.');
        }

        $timestamp = $this->timestamp();

        $payload = [
            'BusinessShortCode' => $this->config['business_shortcode'],
            'Password'          => $this->password($timestamp),
            'Timestamp'         => $timestamp,
            'TransactionType'   => $this->config['transaction_type'],
            'Amount'            => $amountInt,
            'PartyA'            => $phone,
            'PartyB'            => $this->config['party_b'],
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $this->config['callback_url'],
            'AccountReference'  => $this->cleanText($accountRef, 12, 'POS'),
            'TransactionDesc'   => $this->cleanText($description, 13, 'POS Sale'),
        ];

        $result = $this->post('/mpesa/stkpush/v1/processrequest', $payload);

        if (!isset($result['CheckoutRequestID'])) {
            $desc = $result['errorMessage'] ?? $result['ResponseDescription'] ?? 'Unknown error';
            throw new VendorMpesaException("Safaricom rejected the STK push: {$desc}");
        }

        return [
            'checkout_request_id' => (string) $result['CheckoutRequestID'],
            'merchant_request_id' => $result['MerchantRequestID'] ?? null,
            'phone'               => $phone,
            'mode'                => $this->config['mode'],
            'party_b'             => $this->config['party_b'],
        ];
    }

    /**
     * @throws VendorMpesaException
     */
    private function post(string $path, array $payload): array
    {
        $token = $this->accessToken();

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->baseUrl() . $path,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$token}",
                'Content-Type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            error_log("[VendorMpesaGateway] vendor {$this->vendorId} {$path} cURL error: {$curlErr}");
            throw new VendorMpesaException('Could not reach Safaricom. Check the internet connection and try again.');
        }

        $decoded = json_decode((string) $response, true);

        if (!is_array($decoded)) {
            error_log("[VendorMpesaGateway] vendor {$this->vendorId} {$path} invalid response: {$response}");
            throw new VendorMpesaException('Safaricom returned an unexpected response. Try again.');
        }

        return $decoded;
    }

    /**
     * @throws VendorMpesaException
     */
    private function accessToken(): string
    {
        $credentials = base64_encode("{$this->config['consumer_key']}:{$this->config['consumer_secret']}");

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->baseUrl() . '/oauth/v1/generate?grant_type=client_credentials',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ["Authorization: Basic {$credentials}"],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            error_log("[VendorMpesaGateway] vendor {$this->vendorId} token cURL error: {$curlErr}");
            throw new VendorMpesaException('Could not reach Safaricom. Check the internet connection and try again.');
        }

        $data = json_decode((string) $response, true);

        if (empty($data['access_token'])) {
            error_log("[VendorMpesaGateway] vendor {$this->vendorId} token rejected ({$this->config['mode']})");
            throw new VendorMpesaException(
                $this->config['mode'] === self::MODE_ISOKONI
                    ? 'Isokoni M-Pesa is temporarily unavailable. Please contact support.'
                    : 'Safaricom rejected your consumer key or secret. Check your M-Pesa credentials.'
            );
        }

        return (string) $data['access_token'];
    }

    private function password(string $timestamp): string
    {
        return base64_encode($this->config['business_shortcode'] . $this->config['passkey'] . $timestamp);
    }

    private function timestamp(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Africa/Nairobi')))->format('YmdHis');
    }

    private function baseUrl(): string
    {
        return $this->config['env'] === 'sandbox'
            ? 'https://sandbox.safaricom.co.ke'
            : 'https://api.safaricom.co.ke';
    }

    private function cleanText(string $value, int $max, string $fallback): string
    {
        $value = trim(preg_replace('/[^A-Za-z0-9 \-_.#]/', '', $value) ?? '');
        if ($value === '') {
            $value = $fallback;
        }
        return substr($value, 0, $max);
    }

    /**
     * @throws VendorMpesaException
     */
    private function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (str_starts_with($digits, '254')) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (!preg_match('/^[17]\d{8}$/', $digits)) {
            throw new VendorMpesaException('Enter a valid Safaricom number, for example 0712 345 678.');
        }

        return '254' . $digits;
    }

    private function touchLastTested(): void
    {
        try {
            $this->pdo->prepare(
                "UPDATE isk_pos_vendor_mpesa SET last_tested_at = NOW() WHERE vendor_id = ?"
            )->execute([$this->vendorId]);
        } catch (Exception) {
            // Informational only
        }
    }

    /**
     * Isokoni platform credentials used for "Till / Paybill only" mode.
     *
     * @return array [ consumer_key, consumer_secret, shortcode, passkey, env ]
     * @throws VendorMpesaException
     */
    private static function platformCredentials(PDO $pdo): array
    {
        $stmt = $pdo->prepare(
            "SELECT config FROM isk_payment_methods WHERE slug = 'mpesa' AND is_active = 1 LIMIT 1"
        );
        $stmt->execute();
        $config = json_decode((string) $stmt->fetchColumn(), true);

        $required = ['consumer_key', 'consumer_secret', 'shortcode', 'passkey'];

        if (!is_array($config)) {
            throw new VendorMpesaException('Isokoni M-Pesa is not available right now. Please contact support.');
        }

        foreach ($required as $field) {
            if (empty($config[$field])) {
                throw new VendorMpesaException('Isokoni M-Pesa is not available right now. Please contact support.');
            }
        }

        return [
            'consumer_key'    => (string) $config['consumer_key'],
            'consumer_secret' => (string) $config['consumer_secret'],
            'shortcode'       => (string) $config['shortcode'],
            'passkey'         => (string) $config['passkey'],
            'env'             => strtolower((string) ($config['env'] ?? 'production')) === 'sandbox'
                                 ? 'sandbox'
                                 : 'production',
        ];
    }

    /**
     * @throws VendorMpesaException
     */
    private static function encryptionKey(): string
    {
        $key = $_ENV['POS_MPESA_ENCRYPT_KEY'] ?? '';
        if ($key === '') {
            error_log('[VendorMpesaGateway] POS_MPESA_ENCRYPT_KEY is not set in the API .env');
            throw new VendorMpesaException('M-Pesa is not available right now. Please contact support.');
        }
        return $key;
    }
}
