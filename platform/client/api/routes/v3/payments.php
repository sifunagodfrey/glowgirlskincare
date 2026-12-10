<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Payment Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Pay for an already-created order using wallet balance. Sibling of the v1
 * /payments/mpesa, /payments/paypal, /payments/pesapal routes — but
 * synchronous, since a wallet debit needs no external gateway callback.
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Payments\WalletPaymentController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->post('/payments/wallet', [WalletPaymentController::class, 'pay']);
    });

});
