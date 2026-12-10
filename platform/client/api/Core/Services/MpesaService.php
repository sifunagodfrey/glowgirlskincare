<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use Isokoni\Api\Core\PaymentConfig;

/**
 * --------------------------------------------------------------------------
 * MpesaService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles MPESA OAuth and STK push payments.
 *
 * Related Files:
 * - config/mpesa.php
 * - PaymentController.php
 * - PaymentConfig.php
 *
 * Returns:
 * [
 *   success => bool,
 *   data => array|null,
 *   error => string|null
 * ]
 *
 */

class MpesaService
{
    private array $config;

    public function __construct()
    {
        $gateway      = PaymentConfig::load('mpesa');
        $this->config = $gateway['config'];
    }

    private function baseUrl(): string
    {
        return ($this->config['env'] ?? 'production') === 'sandbox'
            ? 'https://sandbox.safaricom.co.ke'
            : 'https://api.safaricom.co.ke';
    }

    private function generateToken(): ?string
    {
        if (empty($this->config['consumer_key']) || empty($this->config['consumer_secret'])) {
            return null;
        }

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $this->baseUrl() . '/oauth/v1/generate?grant_type=client_credentials',
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode(
                    $this->config['consumer_key'] . ':' . $this->config['consumer_secret']
                )
            ],
            CURLOPT_RETURNTRANSFER => true,
            // No timeout was set here at all — a slow/hung Safaricom
            // response could block indefinitely. Called at the start of
            // every stkPush()/queryStatus() call, so this alone made
            // each of the subscription poll loop's 18 attempts capable
            // of hanging well past the intended 90s total window.
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $json = json_decode($response ?? '', true);

        return $json['access_token'] ?? null;
    }

    public function stkPush(
        string $phone,
        float $amount,
        string $reference,
        string $description = 'Isokoni Order Payment'
    ): array {

        $token = $this->generateToken();

        if (! $token) {
            return [
                'success' => false,
                'error'   => 'Unable to authenticate with MPESA'
            ];
        }

        $timestamp = date('YmdHis');
        $password  = base64_encode(
            $this->config['shortcode'] .
            $this->config['passkey'] .
            $timestamp
        );

        $payload = [
            'BusinessShortCode' => $this->config['shortcode'],
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => (int) round($amount),
            'PartyA'            => $phone,
            'PartyB'            => $this->config['shortcode'],
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $this->config['callback_url'],
            'AccountReference'  => $reference,
            'TransactionDesc'   => $description
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $this->baseUrl() . '/mpesa/stkpush/v1/processrequest',
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$token}",
                "Content-Type: application/json"
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'error'   => $error
            ];
        }

        return [
            'success' => true,
            'data'    => json_decode($response ?? '', true)
        ];
    }

    // ==========================================================
    // QUERY STK PUSH STATUS
    // ==========================================================

    /**
     * Actively queries Safaricom for the result of a previously-initiated
     * STK push. Used by client-driven polling flows (e.g. vendor store
     * subscription purchase) that need to resolve payment status without
     * relying on the callback webhook.
     */
    public function queryStatus(string $checkoutRequestId): array
    {
        $token = $this->generateToken();

        if (! $token) {
            return [
                'success' => false,
                'error'   => 'Unable to authenticate with MPESA'
            ];
        }

        $timestamp = date('YmdHis');
        $password  = base64_encode(
            $this->config['shortcode'] .
            $this->config['passkey'] .
            $timestamp
        );

        $payload = [
            'BusinessShortCode' => $this->config['shortcode'],
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $this->baseUrl() . '/mpesa/stkpushquery/v1/query',
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$token}",
                "Content-Type: application/json"
            ],
            CURLOPT_RETURNTRANSFER => true,
            // This runs up to 18 times in the subscription payment poll
            // loop — a hung connection here (previously unbounded) was
            // the root cause of both "timeout too long" and "status
            // stuck on pending" (a curl hang/error was silently
            // swallowed by the app's poll loop's empty catch block,
            // rather than ever getting a real ResultCode back).
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'error'   => $error
            ];
        }

        return [
            'success' => true,
            'data'    => json_decode($response ?? '', true)
        ];
    }
}