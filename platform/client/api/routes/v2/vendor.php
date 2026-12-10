<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| V2 — Vendor Dashboard Routes
|--------------------------------------------------------------------------
|
| All routes require the vendor middleware (role_id = 3).
| Base URL: https://isokoni.com/api/v2/vendor/
|
*/

use Isokoni\Api\Core\Middleware;
use Isokoni\Api\Controllers\V2\Vendor\VendorDashboardController;
use Isokoni\Api\Controllers\V2\Vendor\VendorStoreController;
use Isokoni\Api\Controllers\V2\Vendor\VendorProductController;
use Isokoni\Api\Controllers\V2\Vendor\VendorOrderController;
use Isokoni\Api\Controllers\V2\Vendor\VendorEarningsController;
use Isokoni\Api\Controllers\V2\Vendor\VendorQuotationController;
// use Isokoni\Api\Controllers\V2\Vendor\VendorQuotationMessageController;
use Isokoni\Api\Controllers\V2\Vendor\VendorSubscriptionController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosStaffController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosMpesaController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosOrderController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosSessionController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosSupplierController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosPurchaseOrderController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosAnalyticsController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosAuditController;
use Isokoni\Api\Controllers\V2\Vendor\VendorPosReportController;
use Isokoni\Api\Controllers\V3\Vendor\VendorQuotationMessageController;

/** @var \Isokoni\Api\Core\Router $router */

// NOTE: this file was previously never require()'d anywhere — api.php had
// its own inline, incomplete duplicate of the vendor route group instead
// (missing /vendor/form/*, /vendor/subscriptions/cancel, and every
// /vendor/pos/* route below). That inline block has been removed in favor
// of this file; wrapping our own 'prefix' => 'v2' here (matching the
// pattern every routes/v3/*.php file already uses) lets this be required
// at the top level of api.php alongside the other version route files.
$router->group(['prefix' => 'v2'], function (\Isokoni\Api\Core\Router $router) {

$router->group([
    'middleware' => [[Middleware::class, 'vendor']],
], function (\Isokoni\Api\Core\Router $router) {

    /* Dashboard */
    $router->get('/vendor/dashboard', [VendorDashboardController::class, 'index']);

    /* Store */
    $router->get('/vendor/store',           [VendorStoreController::class, 'show']);
    $router->post('/vendor/store',          [VendorStoreController::class, 'update']);
    $router->post('/vendor/store/logo',     [VendorStoreController::class, 'uploadLogo']);
    $router->post('/vendor/store/banner',   [VendorStoreController::class, 'uploadBanner']);
    $router->get('/vendor/profile',         [VendorStoreController::class, 'profile']);
    $router->post('/vendor/profile',        [VendorStoreController::class, 'updateProfile']);

    /* Products */
    $router->get('/vendor/products',                    [VendorProductController::class, 'index']);
    $router->post('/vendor/products',                   [VendorProductController::class, 'store']);
    $router->get('/vendor/products/{id}',               [VendorProductController::class, 'show']);
    $router->post('/vendor/products/{id}',              [VendorProductController::class, 'update']);
    $router->post('/vendor/products/{id}/delete',       [VendorProductController::class, 'destroy']);
    $router->post('/vendor/products/{id}/images',       [VendorProductController::class, 'uploadImages']);
    $router->get('/vendor/products/{id}/approval',      [VendorProductController::class, 'approvalStatus']);

    // -------------------
    // Product Form Support (dropdown data for Add / Edit Product form)
    // -------------------

    $router->get('/vendor/form/categories', [VendorProductController::class, 'formCategories']);
    $router->get('/vendor/form/brands',     [VendorProductController::class, 'formBrands']);
    $router->get('/vendor/form/labels',     [VendorProductController::class, 'formLabels']);
    $router->get('/vendor/products/sku/generate', [VendorProductController::class, 'generateSku']);


    /* Orders */
    $router->get('/vendor/orders',                      [VendorOrderController::class, 'index']);
    $router->get('/vendor/orders/{id}',                 [VendorOrderController::class, 'show']);
    $router->post('/vendor/orders/{id}/status',         [VendorOrderController::class, 'updateStatus']);

    /* Earnings & Withdrawals */
    $router->get('/vendor/earnings',                    [VendorEarningsController::class, 'index']);
    $router->get('/vendor/earnings/balance',            [VendorEarningsController::class, 'balance']);
    $router->get('/vendor/withdrawals',                 [VendorEarningsController::class, 'withdrawals']);
    $router->post('/vendor/withdrawals',                [VendorEarningsController::class, 'requestWithdrawal']);

    /* Vendor Subscriptions */
    $router->get('/vendor/subscriptions',               [VendorSubscriptionController::class, 'current']);
    $router->get('/vendor/subscriptions/plans',         [VendorSubscriptionController::class, 'plans']);
    $router->post('/vendor/subscriptions/pay/mpesa',    [VendorSubscriptionController::class, 'payMpesa']);
    $router->post('/vendor/subscriptions/pay/status',   [VendorSubscriptionController::class, 'payStatus']);
    $router->post('/vendor/subscriptions/cancel',       [VendorSubscriptionController::class, 'cancel']);

    /* Quotations */
    $router->get('/vendor/quotations',                  [VendorQuotationController::class, 'index']);
    $router->get('/vendor/quotations/{id}',             [VendorQuotationController::class, 'show']);
    $router->post('/vendor/quotations/{id}/respond',    [VendorQuotationController::class, 'respond']);
    $router->post('/vendor/quotations/{id}/message',     [VendorQuotationMessageController::class, 'send']);
    /* ──────────────────────────────────────────────────────────
       POS Staff (managed from vendor website)
    ────────────────────────────────────────────────────────── */
    $router->get('/vendor/pos/roles',                   [VendorPosStaffController::class, 'roles']);
    $router->get('/vendor/pos/staff',                   [VendorPosStaffController::class, 'index']);
    $router->post('/vendor/pos/staff',                  [VendorPosStaffController::class, 'store']);
    $router->patch('/vendor/pos/staff/{id}',            [VendorPosStaffController::class, 'update']);
    $router->delete('/vendor/pos/staff/{id}',           [VendorPosStaffController::class, 'destroy']);

    /* POS M-Pesa (managed from vendor website) */
    $router->get('/vendor/pos/mpesa',                   [VendorPosMpesaController::class, 'show']);
    $router->post('/vendor/pos/mpesa',                  [VendorPosMpesaController::class, 'save']);
    $router->post('/vendor/pos/mpesa/c2b-register',     [VendorPosMpesaController::class, 'registerC2b']);

    /* ──────────────────────────────────────────────────────────
       POS Data Visibility (read POS data on vendor website)
    ────────────────────────────────────────────────────────── */

    /* POS Orders */
    $router->get('/vendor/pos/orders',                          [VendorPosOrderController::class, 'index']);
    $router->get('/vendor/pos/orders/{id}',                     [VendorPosOrderController::class, 'show']);

    /* POS Sessions */
    $router->get('/vendor/pos/sessions',                        [VendorPosSessionController::class, 'index']);
    $router->get('/vendor/pos/sessions/{id}',                   [VendorPosSessionController::class, 'show']);

    /* Suppliers */
    $router->get('/vendor/pos/suppliers',                       [VendorPosSupplierController::class, 'index']);
    $router->post('/vendor/pos/suppliers',                      [VendorPosSupplierController::class, 'store']);
    $router->patch('/vendor/pos/suppliers/{id}',                [VendorPosSupplierController::class, 'update']);

    /* Purchase Orders + Approval */
    $router->get('/vendor/pos/purchase-orders',                 [VendorPosPurchaseOrderController::class, 'index']);
    $router->get('/vendor/pos/purchase-orders/{id}',            [VendorPosPurchaseOrderController::class, 'show']);
    $router->patch('/vendor/pos/purchase-orders/{id}/approve',  [VendorPosPurchaseOrderController::class, 'approve']);
    $router->patch('/vendor/pos/purchase-orders/{id}/reject',   [VendorPosPurchaseOrderController::class, 'reject']);
    $router->patch('/vendor/pos/purchase-orders/{id}',          [VendorPosPurchaseOrderController::class, 'update']);

    /* Analytics / P&L */
    $router->get('/vendor/pos/analytics',                       [VendorPosAnalyticsController::class, 'index']);

    /* Audit Logs */
    $router->get('/vendor/pos/audit-logs',                      [VendorPosAuditController::class, 'index']);

    /* Saved Reports */
    $router->get('/vendor/pos/reports',                         [VendorPosReportController::class, 'index']);
    $router->post('/vendor/pos/reports',                        [VendorPosReportController::class, 'store']);
    $router->delete('/vendor/pos/reports/{id}',                 [VendorPosReportController::class, 'destroy']);

});

});
