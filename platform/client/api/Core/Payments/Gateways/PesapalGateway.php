<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use Exception;

/**
 * --------------------------------------------------------------------------
 * PesapalGateway
 * --------------------------------------------------------------------------
 */

class PesapalGateway
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function charge(array $data): array
    {
        $consumerKey    = $this->config['consumer_key'] ?? null;
        $consumerSecret = $this->config['consumer_secret'] ?? null;
        $environment    = $this->config['environment'] ?? 'sandbox';
        $callbackUrl    = $this->config['callback_url'] ?? null;

        if (!$consumerKey || !$consumerSecret) {
            throw new Exception('PesaPal credentials missing');
        }

        $baseUrl = $environment === 'live'
            ? 'https://pay.pesapal.com/v3'
            : 'https://cybqa.pesapal.com/pesapalv3';

        return [
            'status'  => 'redirect',
            'gateway' => 'pesapal',
            'message' => 'Redirecting to PesaPal',
            'url'     => $baseUrl . '/checkout/' . uniqid(),
            'ref'     => uniqid('pesapal_')
        ];
    }
}