<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments;

use PDO;
use Exception;
use Isokoni\Api\Core\Payments\Gateways\MpesaGateway;
use Isokoni\Api\Core\Payments\Gateways\PesapalGateway;
use Isokoni\Api\Core\Payments\Gateways\PaypalGateway;
use Isokoni\Api\Core\Payments\Gateways\PaystackGateway;
use Isokoni\Api\Core\Payments\Gateways\CashOnDeliveryGateway;
use Isokoni\Api\Core\Payments\Gateways\CoopBankGateway;

/**
 * --------------------------------------------------------------------------
 * PaymentGatewayFactory
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Creates and returns the correct payment gateway instance
 * based on the selected payment method slug.
 *
 * Responsibilities:
 * - Map payment slug → gateway class
 * - Inject required dependencies (PDO, config)
 * - Prevent unsupported gateways
 *
 * Related Files:
 * - Controllers/PaymentController.php
 * - Core/Payments/Gateways/*
 *
 * Usage:
 *
 * $gateway = PaymentGatewayFactory::make(
 *     $pdo,
 *     'mpesa',
 *     $config
 * );
 *
 */

class PaymentGatewayFactory
{
    // -------------------
    // Create Gateway
    // -------------------

    public static function make(
        PDO $pdo,
        string $slug,
        array $config
    ): object {

        return match ($slug) {

            // -------------------
            // Mobile Money
            // -------------------

            'mpesa' => new MpesaGateway($pdo, $config),

            'pesapal' => new PesapalGateway($config),

            // -------------------
            // Card / Online
            // -------------------

            'paypal' => new PaypalGateway($config),

            'paystack' => new PaystackGateway($config),

            // -------------------
            // Offline
            // -------------------

            'cash_on_delivery' => new CashOnDeliveryGateway($config),

            // -------------------
            // Unsupported Gateway
            // -------------------

            'coopbank' => new CoopBankGateway($pdo, $config),

            default => throw new Exception(
                "Unsupported payment gateway: {$slug}"
            )
        };
    }
}