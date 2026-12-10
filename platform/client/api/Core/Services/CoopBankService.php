<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use Isokoni\Api\Core\PaymentConfig;

/**
 * --------------------------------------------------------------------------
 * CoopBankService
 * --------------------------------------------------------------------------
 *
 * Handles Co-operative Bank of Kenya (CoopPay) STK Push payments.
 *
 * Config loaded from isk_payment_methods where slug = 'coopbank':
 *   basic_auth         → base64 encoded client_id:client_secret
 *   operator_code      → operator code assigned by CoopBank
 *   user_id            → user ID assigned by CoopBank
 *   currency           → KES
 *   iso2_country_code  → KE
 *   token_url          → https://openapi.co-opbank.co.ke/token
 *   stk_url            → https://openapi.co-opbank.co.ke/FT/stk/1.0.0
 *   stk_status_url     → https://openapi.co-opbank.co.ke/Enquiry/STK/1.0.0/
 *   stk_callback_url   → must point to: https://isokoni.com/api/v1/webhooks/coopbank
 *
 * IMPORTANT — update callback URL in DB:
 *   UPDATE isk_payment_methods
 *   SET config = JSON_SET(config, '$.stk_callback_url',
 *       'https://isokoni.com/api/v1/webhooks/coopbank')
 *   WHERE slug = 'coopbank';
 *
 * STK Push Flow:
 *   1. Request OAuth token using basic_auth
 *   2. POST STK push with phone + amount + MessageReference
 *   3. Customer receives USSD prompt on phone
 *   4. Customer approves → CoopBank POSTs to stk_callback_url
 *   5. Webhook credits wallet
 *
 * Returns (stkPush):
 *   ['success' => bool, 'data' => array|null, 'error' => string|null]
 *   On success, data contains MessageReference for webhook matching.
 *
 */

class CoopBankService
{
    private array $config;

    public function __construct()
    {
        $gateway      = PaymentConfig::load('coopbank');
        $this->config = $gateway['config'];
    }

    // ==========================================================
    // GENERATE OAUTH TOKEN
    // ==========================================================

    private function generateToken(): ?string
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->config['token_url'],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $this->config['basic_auth'],
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error || !$response) {
            return null;
        }

        $json = json_decode($response, true);

        return $json['access_token'] ?? null;
    }

    // ==========================================================
    // STK PUSH
    // ==========================================================

    /**
     * Initiate a CoopBank STK push to the customer's phone.
     *
     * @param  string $phone      Format: 254XXXXXXXXX (no +, no leading 0)
     * @param  float  $amount     Amount in KES (whole number, no cents)
     * @param  string $reference  Unique reference (used to match webhook callback)
     * @param  string $narration  Short description shown to customer on USSD prompt
     *
     * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
     */
    public function stkPush(
        string $phone,
        float  $amount,
        string $reference,
        string $narration = 'Isokoni Wallet Top-up'
    ): array {

        $token = $this->generateToken();

        if (!$token) {
            return [
                'success' => false,
                'error'   => 'Unable to authenticate with CoopBank. Please try again.',
                'data'    => null,
            ];
        }

        $payload = [
            'MessageReference'    => $reference,
            'CallBackUrl'         => $this->config['stk_callback_url'],
            'OperatorCode'        => $this->config['operator_code'],
            'TransactionCurrency' => $this->config['currency'] ?? 'KES',
            'MobileNumber'        => $phone,
            'Narration'           => $narration,
            'Amount'              => round($amount, 2),
            'MessageDateTime'     => date('c'),
            'OtherDetails'        => [
                ['Name' => 'Ref', 'Value' => $reference],
            ],
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->config['stk_url'],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$token}",
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'error'   => 'CoopBank connection error: ' . $error,
                'data'    => null,
            ];
        }

        $data = json_decode($response ?? '', true);

        // CoopBank returns MessageCode "0" on success
        $messageCode = (string) ($data['MessageCode'] ?? '-1');

        if ($messageCode === '0') {
            return [
                'success' => true,
                'data'    => $data,
                'error'   => null,
            ];
        }

        return [
            'success' => false,
            'error'   => $data['MessageDescription'] ?? 'CoopBank STK push failed.',
            'data'    => $data,
        ];
    }

    // ==========================================================
    // CHECK STK STATUS (polling fallback)
    // ==========================================================

    /**
     * Query the status of a pending STK push.
     * Use this to poll if the callback has not fired within 30s.
     *
     * @param  string $messageReference  The reference sent in stkPush()
     * @return array  ['success' => bool, 'paid' => bool, 'data' => array]
     */
    public function checkStatus(string $messageReference): array
    {
        $token = $this->generateToken();

        if (!$token) {
            return ['success' => false, 'paid' => false, 'data' => []];
        }

        $url = rtrim($this->config['stk_status_url'], '/') . '/' . urlencode($messageReference);

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$token}",
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data        = json_decode($response ?? '', true) ?? [];
        $messageCode = (string) ($data['MessageCode'] ?? '-1');

        return [
            'success' => true,
            'paid'    => $messageCode === '0',
            'data'    => $data,
        ];
    }
}