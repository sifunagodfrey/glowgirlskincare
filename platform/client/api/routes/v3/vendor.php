<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Vendor Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * - Reactivate a paused product without going through re-approval. Mirrors
 *   Seller\ProductController::toggleStatus().
 * - Vendor sends a message to admin about an assigned quotation. Mirrors
 *   Seller\QuotationController::sendMessage().
 * - Any logged-in user applies to become a vendor. Mirrors
 *   Seller\StoreApplicationController::store(). Plain 'auth', not
 *   'vendor' — the applicant isn't a vendor yet.
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V3\Vendor\VendorProductStatusController;
use Isokoni\Api\Controllers\V3\Vendor\VendorQuotationMessageController;
use Isokoni\Api\Controllers\V3\Vendor\VendorApplicationController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    /* ── VENDOR ────────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'vendor']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->post('/vendor/products/{id}/toggle-status', [VendorProductStatusController::class, 'toggle']);
        $router->post('/vendor/quotations/{id}/message',      [VendorQuotationMessageController::class, 'send']);
    });

    /* ── ANY LOGGED-IN USER ───────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        $router->post('/vendor/application', [VendorApplicationController::class, 'store']);
        $router->get('/vendor/application/status', [VendorApplicationController::class, 'status']);
        $router->get('/vendor/application/meta', [VendorApplicationController::class, 'meta']);
    });

});
