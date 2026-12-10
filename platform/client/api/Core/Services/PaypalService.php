<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use Isokoni\Api\Core\PaymentConfig;

/**
 * --------------------------------------------------------------------------
 * PaypalService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles PayPal order creation and capture.
 *
 * Related Files:
 * - config/paypal.php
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

class PaypalService
{
    private array $config;

    public function __construct()
    {
        $this->config = PaymentConfig::load('paypal');
    }

    private function token(): ?string
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $this->config['oauth_url'],
            CURLOPT_USERPWD => $this->config['client_id'] . ':' . $this->config['secret_key'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_RETURNTRANSFER => true
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $json = json_decode($response ?? '', true);

        return $json['access_token'] ?? null;
    }

    public function createOrder(string $reference, float $amount): array
    {
        $token = $this->token();

        if (! $token) {
            return [
                'success' => false,
                'error'   => 'PayPal authentication failed'
            ];
        }

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $reference,
                'amount' => [
                    'currency_code' => $this->config['currency'],
                    'value' => number_format($amount, 2, '.', '')
                ]
            ]]
        ];

        $ch = curl_init($this->config['api_url']);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Authorization: Bearer {$token}"
            ],
            CURLOPT_RETURNTRANSFER => true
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