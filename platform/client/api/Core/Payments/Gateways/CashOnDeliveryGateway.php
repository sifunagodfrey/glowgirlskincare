<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

/**
 * --------------------------------------------------------------------------
 * CashOnDeliveryGateway
 * --------------------------------------------------------------------------
 */

class CashOnDeliveryGateway
{
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function charge(array $data): array
    {
        return [
            'status'  => 'pending',
            'gateway' => 'cash_on_delivery',
            'message' => 'Payment due on delivery',
            'ref'     => uniqid('cod_')
        ];
    }
}