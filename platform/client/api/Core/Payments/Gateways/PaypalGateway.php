<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use Exception;

/**
 * --------------------------------------------------------------------------
 * PaypalGateway
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles PayPal Checkout / REST API payments.
 *
 * Responsibilities:
 * - Create PayPal payment sessions
 * - Redirect customers to PayPal
 * - Verify completed payments
 *
 * Related Files:
 * - Core/Payments/PaymentGatewayFactory.php
 * - Webhooks/PaypalWebhook.php
 *
 * Config Keys Required:
 * - client_id
 * - client_secret
 * - environment (sandbox|live)
 *
 * Returns:
 * - charge(): array
 *
 */

class PaypalGateway
{
    // -------------------
    // Configuration
    // -------------------

    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    // -------------------
    // Process Payment
    // -------------------

    public function charge(array $data): array
    {
        $clientId     = $this->config['client_id'] ?? null;
        $clientSecret = $this->config['client_secret'] ?? null;
        $environment  = $this->config['environment'] ?? 'sandbox';

        if (!$clientId || !$clientSecret) {
            throw new Exception('PayPal credentials are missing');
        }

        // -------------------
        // Select API Base URL
        // -------------------

        $baseUrl = $environment === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';

        // TODO: Implement PayPal API integration

        return [
            'status'   => 'redirect',
            'gateway'  => 'paypal',
            'message'  => 'Redirecting to PayPal',
            'url'      => $baseUrl . '/checkoutnow?token=' . uniqid(),
            'ref'      => uniqid('pp_')
        ];
    }
}