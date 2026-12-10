<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Quotation Action Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Customer accept/reject of a vendor's quotation (RFQ) response. Mirrors
 * the web client portal's already-working Client\QuotationController::
 * accept()/reject().
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Quotation\QuotationActionController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->post('/quotations/{id}/accept', [QuotationActionController::class, 'accept']);
        $router->post('/quotations/{id}/reject', [QuotationActionController::class, 'reject']);
    });

});
