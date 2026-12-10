<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Order Action Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Customer-initiated order lifecycle actions — cancel a not-yet-fulfilled
 * order, or request a return on a completed one. Mirrors the web client
 * portal's already-working Client\OrderController::cancel() and
 * Client\ReturnController::store().
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Orders\OrderActionController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->post('/orders/{id}/cancel', [OrderActionController::class, 'cancel']);
        $router->post('/orders/returns',     [OrderActionController::class, 'requestReturn']);
    });

});
