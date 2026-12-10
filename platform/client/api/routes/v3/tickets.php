<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Support Ticket Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Mirrors the web client portal's already-working Client\TicketController.
 * The (dead) v1 route pointing at Isokoni\Api\Controllers\TicketController
 * (a class that doesn't exist anywhere in this checkout) is left untouched
 * — this is a fresh v3 build, not a fix to that ambiguous reference.
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Ticket\TicketController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->get('/tickets',            [TicketController::class, 'index']);
        $router->post('/tickets',           [TicketController::class, 'store']);
        $router->get('/tickets/{id}',       [TicketController::class, 'show']);
        $router->post('/tickets/{id}/reply', [TicketController::class, 'storeReply']);
    });

});
