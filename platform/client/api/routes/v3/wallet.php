<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Wallet Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Customer withdrawing their own wallet balance out — distinct from the v2
 * wallet top-up/balance/transactions routes and from the vendor-earnings
 * withdrawal routes (different table, different feature). Mirrors the web
 * client portal's already-working Client\WalletController::processWithdraw().
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Customer\WalletWithdrawalController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->post('/wallet/withdraw', [WalletWithdrawalController::class, 'withdraw']);
    });

});
