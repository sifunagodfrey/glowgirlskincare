<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use Exception;

/**
 * --------------------------------------------------------------------------
 * PaystackGateway
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles card and bank payments via Paystack.
 *
 * Responsibilities:
 * - Initialize Paystack transaction
 * - Verify payment status
 *
 * Related Files:
 * - Core/Payments/PaymentGatewayFactory.php
 * - Webhooks/PaystackWebhook.php
 *
 * Config Keys Required:
 * - public_key
 * - secret_key
 * - callback_url
 * - currency
 *
 */

class PaystackGateway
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
        if (empty($this->config['secret_key'])) {
            throw new Exception('Paystack not configured');
        }

        // TODO: Implement Paystack API call

        return [
            'status'   => 'redirect',
            'gateway'  => 'paystack',
            'url'      => 'https://paystack.com/pay/' . uniqid(),
            'ref'      => uniqid('pst_')
        ];
    }
}