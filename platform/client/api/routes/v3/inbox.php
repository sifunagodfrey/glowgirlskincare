<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Inbox Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Admin <-> vendor/customer messaging. Mirrors the web client portal's
 * already-working Client\InboxController — shared by both roles there,
 * shared here too (plain 'auth', not role-specific).
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Inbox\InboxController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->get('/inbox',                [InboxController::class, 'index']);
        // Static route registered before the dynamic {id} one below so it
        // isn't swallowed by it.
        $router->get('/inbox/unread-count',   [InboxController::class, 'unreadCount']);
        $router->get('/inbox/{id}',           [InboxController::class, 'show']);
        $router->post('/inbox/{id}/reply',    [InboxController::class, 'reply']);
    });

});
