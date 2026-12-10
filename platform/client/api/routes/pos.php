<?php

declare(strict_types=1);

/*
 * Isokoni POS — API Routes
 *
 * Base URL: https://isokoni.com/api/pos/
 *
 * Route ordering rules (IMPORTANT):
 *   /pos/products/search          BEFORE /pos/products/{id}
 *   /pos/purchase-orders/isokoni  BEFORE /pos/purchase-orders/sync
 *   /pos/customers/{id}/loyalty   BEFORE /pos/customers/{id}
 *   /pos/sessions/current         BEFORE /pos/sessions/{id}
 *   /pos/devices/register         BEFORE /pos/devices/{id}
 *   /pos/staff/roles              BEFORE /pos/staff/{id}
 *
 * Auth middleware responsibilities on every protected request:
 *   1. Validate Bearer JWT
 *   2. UPDATE isk_pos_devices SET last_seen_at=NOW(), is_online=1
 *      WHERE device_id = (from request header X-Device-Id) AND vendor_id = vendor_id
 *   3. UPDATE isk_pos_sync_queue SET status='pending'
 *      WHERE status='processing' AND vendor_id = vendor_id
 */

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V2\Pos\PosAuthController;
use Isokoni\Api\Controllers\V2\Pos\PosSubscriptionController;
use Isokoni\Api\Controllers\V2\Pos\PosProductController;
use Isokoni\Api\Controllers\V2\Pos\PosSessionController;
use Isokoni\Api\Controllers\V2\Pos\PosOrderController;
use Isokoni\Api\Controllers\V2\Pos\PosCustomerController;
use Isokoni\Api\Controllers\V2\Pos\PosOfflineSyncController;
use Isokoni\Api\Controllers\V2\Pos\PosDeviceController;
use Isokoni\Api\Controllers\V2\Pos\PosSettingsMpesaController;
use Isokoni\Api\Controllers\V2\Pos\PosMpesaController;
use Isokoni\Api\Controllers\V2\Pos\PosTimsController;
use Isokoni\Api\Controllers\V2\Pos\PosPurchaseOrderController;
use Isokoni\Api\Controllers\V2\Pos\PosStaffController;
use Isokoni\Api\Controllers\V2\Pos\PosSupplierController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'pos'], function (\Isokoni\Api\Core\Router $router) {

    /* ── PUBLIC ────────────────────────────────────────────────── */

    $router->post('/auth/login',    [PosAuthController::class, 'login']);
    $router->get('/plans',          [PosSubscriptionController::class, 'plans']);

    /* ── PROTECTED ─────────────────────────────────────────────── */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (\Isokoni\Api\Core\Router $router) {

        /* Auth */
        $router->get('/auth/subscription',            [PosAuthController::class, 'subscription']);

        /* Subscriptions */
        $router->get('/subscriptions',                [PosSubscriptionController::class, 'index']);
        $router->post('/subscriptions/pay/mpesa',     [PosSubscriptionController::class, 'payMpesa']);
        $router->get('/subscriptions/status',         [PosSubscriptionController::class, 'status']);

        /* Devices (register BEFORE /{id}) */
        $router->post('/devices/register',            [PosDeviceController::class, 'register']);
        $router->post('/devices/heartbeat',           [PosDeviceController::class, 'heartbeat']);
        $router->get('/devices',                      [PosDeviceController::class, 'index']);
        $router->patch('/devices/{id}/rename',        [PosDeviceController::class, 'rename']);
        $router->delete('/devices/{id}',              [PosDeviceController::class, 'destroy']);

        /* Settings */
        $router->get('/settings/mpesa',               [PosSettingsMpesaController::class, 'index']);
        $router->post('/settings/mpesa',              [PosSettingsMpesaController::class, 'save']);
        $router->post('/settings/mpesa/c2b-register', [PosSettingsMpesaController::class, 'registerC2b']);

        /* M-Pesa STK push */
        $router->post('/mpesa/stk-push',              [PosMpesaController::class, 'push']);
        $router->get('/mpesa/stk-status/{ref}',       [PosMpesaController::class, 'status']);
        $router->get('/mpesa/payments',               [PosMpesaController::class, 'payments']);
        $router->post('/mpesa/payments/{id}/claim',   [PosMpesaController::class, 'claim']);
        $router->post('/mpesa/payments/{id}/release', [PosMpesaController::class, 'release']);

        /* KRA TIMS */
        $router->post('/tims/submit',                 [PosTimsController::class, 'submit']);

        /* Products (search and approval-status BEFORE /{id}) */
        $router->get('/products/search',              [PosProductController::class, 'search']);
        $router->get('/products/stock/updates',       [PosProductController::class, 'stockUpdates']);
        $router->get('/products/{id}/approval-status',[PosProductController::class, 'approvalStatus']);
        $router->get('/products',                     [PosProductController::class, 'index']);
        $router->post('/products',                    [PosProductController::class, 'store']);
        $router->post('/products/{id}/sync',          [PosProductController::class, 'sync']);

        /* Sessions (current BEFORE /{id}) */
        $router->get('/terminals',                    [PosSessionController::class, 'terminals']);
        $router->post('/sessions',                    [PosSessionController::class, 'open']);
        $router->get('/sessions/current',             [PosSessionController::class, 'current']);
        $router->get('/sessions',                     [PosSessionController::class, 'history']);
        $router->post('/sessions/{id}/close',         [PosSessionController::class, 'close']);

        /* Orders */
        $router->post('/orders',                      [PosOrderController::class, 'store']);
        $router->get('/orders',                       [PosOrderController::class, 'index']);
        $router->post('/orders/{id}/refund',          [PosOrderController::class, 'refund']);

        /* Customers (loyalty BEFORE /{id} bare) */
        $router->get('/customers',                    [PosCustomerController::class, 'index']);
        $router->post('/customers',                   [PosCustomerController::class, 'store']);
        $router->patch('/customers/{id}/loyalty',     [PosCustomerController::class, 'adjustLoyalty']);
        $router->get('/customers/{id}',               [PosCustomerController::class, 'show']);

        /* Purchase Orders (isokoni and sync BEFORE /{id}) */
        $router->post('/purchase-orders/isokoni',     [PosPurchaseOrderController::class, 'b2b']);
        $router->post('/purchase-orders/sync',        [PosPurchaseOrderController::class, 'sync']);
        $router->get('/purchase-orders',              [PosPurchaseOrderController::class, 'index']);

        /* Offline Sync */
        $router->post('/offline/sync',                [PosOfflineSyncController::class, 'sync']);
        $router->get('/offline/status',               [PosOfflineSyncController::class, 'status']);
        $router->get('/offline/logs',                 [PosOfflineSyncController::class, 'logs']);

        /* Suppliers */
        $router->get('/suppliers',                    [PosSupplierController::class, 'index']);
        $router->post('/suppliers',                   [PosSupplierController::class, 'store']);
        $router->patch('/suppliers/{id}',             [PosSupplierController::class, 'update']);

        /* Staff (roles BEFORE /{id}) */
        $router->get('/staff/roles',                  [PosStaffController::class, 'roles']);
        $router->get('/staff',                        [PosStaffController::class, 'index']);
        $router->post('/staff',                       [PosStaffController::class, 'create']);
        $router->patch('/staff/{id}',                 [PosStaffController::class, 'update']);
        $router->delete('/staff/{id}',                [PosStaffController::class, 'destroy']);

    });

});
