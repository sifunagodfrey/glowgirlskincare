<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Contract Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Customer accept/reject of a pending B2B contract. Mirrors the web client
 * portal's already-working Client\Contract\DashboardController@accept/@reject
 * (routes/client.php) — this exposes the same mutation over the mobile API.
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Contract\ContractActionController;
use Isokoni\Api\Controllers\V3\Contract\ContractAccessController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        /* Contract Pricing — Accept / Reject */
        $router->post('/contract/{id}/accept', [ContractActionController::class, 'accept']);
        $router->post('/contract/{id}/reject', [ContractActionController::class, 'reject']);

        /* Contract Messages — customer -> admin */
        $router->post('/contract/{id}/messages', [ContractActionController::class, 'sendMessage']);

        /* Contract Shared Access — owner invites/revokes other users */
        $router->get('/contract/{id}/access',              [ContractAccessController::class, 'index']);
        $router->post('/contract/{id}/access',              [ContractAccessController::class, 'store']);
        $router->delete('/contract/{id}/access/{accessId}', [ContractAccessController::class, 'destroy']);
    });

});
