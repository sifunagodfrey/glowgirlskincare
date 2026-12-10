<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Isokoni API — Master Route File
|--------------------------------------------------------------------------
|
| V1  prefix = 'v1'   FROZEN — live Play Store app
| V2  prefix = 'v2'   active development
| POS prefix = 'pos'  POS Flutter app
|
| CRITICAL: prefix must be 'v1' NOT 'api/v1'.
| The Router strips '/api/' from the incoming path internally.
| Using 'api/v1' causes 404 on every single route.
|
*/

use Isokoni\Api\Core\Router;
use Isokoni\Api\Core\Middleware;

// V1 controllers
use Isokoni\Api\Controllers\AuthController;
use Isokoni\Api\Controllers\HomeController;
use Isokoni\Api\Controllers\ProductController;
use Isokoni\Api\Controllers\CategoryController;
use Isokoni\Api\Controllers\ReviewController;
use Isokoni\Api\Controllers\NewsletterController;
use Isokoni\Api\Controllers\AccountController;
use Isokoni\Api\Controllers\AddressController;
use Isokoni\Api\Controllers\CheckoutController;
use Isokoni\Api\Controllers\OrdersController;
use Isokoni\Api\Controllers\PaymentController;
use Isokoni\Api\Controllers\WishlistController;
use Isokoni\Api\Controllers\QuotationController;
use Isokoni\Api\Controllers\TicketController;
use Isokoni\Api\Controllers\NotificationController;
use Isokoni\Api\Controllers\OrderTrackingController;
use Isokoni\Api\Controllers\ShippingController;

// V2 controllers
use Isokoni\Api\Controllers\V2\Auction\AuctionDashboardController;
use Isokoni\Api\Controllers\V2\Auction\AuctionListingController;
use Isokoni\Api\Controllers\V2\Auction\AuctionBidController;
use Isokoni\Api\Controllers\V2\Auction\AuctionCheckoutController;
use Isokoni\Api\Controllers\V2\Auction\AuctionPaymentController;
use Isokoni\Api\Controllers\V2\Contract\ContractDashboardController;
use Isokoni\Api\Controllers\V2\Contract\ContractCheckoutController;
use Isokoni\Api\Controllers\V2\Contract\ContractPaymentController;
use Isokoni\Api\Controllers\V2\Customer\LoyaltyController;
use Isokoni\Api\Controllers\V2\Customer\WalletController;

// POS controllers
use Isokoni\Api\Controllers\V2\Pos\PosAuthController;
use Isokoni\Api\Controllers\V2\Pos\PosSubscriptionController;
use Isokoni\Api\Controllers\V2\Pos\PosProductController;
use Isokoni\Api\Controllers\V2\Pos\PosSessionController;
use Isokoni\Api\Controllers\V2\Pos\PosOrderController;
use Isokoni\Api\Controllers\V2\Pos\PosOfflineSyncController;

// Webhook
use Isokoni\Api\Controllers\Webhooks\PaymentWebhookController;

/** @var Router $router */

// ==========================================================================
// V1 — FROZEN  (do NOT change this block — it powers the live app)
// ==========================================================================

$router->group([
    'prefix' => 'v1'
], function (Router $router) {

    /*
    |----------------------------------------------------------------------
    | PUBLIC — no auth required
    |----------------------------------------------------------------------
    */

    // Auth
    $router->post('/auth/register/start',    [AuthController::class, 'registerStart']);
    $router->post('/auth/register/verify',   [AuthController::class, 'registerVerify']);
    $router->post('/auth/login',             [AuthController::class, 'login']);
    $router->post('/auth/verify-2fa',        [AuthController::class, 'verifyLoginTwoFactor']);
    $router->post('/auth/app/exchange-code', [AuthController::class, 'exchangeAppCode']);
    $router->post('/auth/forgot-password',   [AuthController::class, 'forgotPassword']);
    $router->post('/auth/reset-password',    [AuthController::class, 'resetPassword']);

    // Home
    $router->get('/home', [HomeController::class, 'index']);

    // Products
    $router->get('/products',                        [ProductController::class, 'index']);
    $router->get('/products/{slug}',                 [ProductController::class, 'show']);
    $router->get('/products/{slug}/related',         [ProductController::class, 'related']);
    $router->get('/products/{slug}/vendor-products', [ProductController::class, 'vendorProducts']);
    $router->get('/products/{slug}/reviews',         [ReviewController::class, 'index']);

    // Categories
    $router->get('/categories',                   [CategoryController::class, 'index']);
    $router->get('/categories/{slug}/products',   [CategoryController::class, 'products']);
    $router->get('/categories/{slug}',            [CategoryController::class, 'show']);

    // Newsletter subscribe
    $router->post('/newsletters/subscribe', [NewsletterController::class, 'subscribe']);

    // Shipping locations
    $router->get('/locations/counties',             [ShippingController::class, 'counties']);
    $router->get('/locations/counties/{county_id}', [ShippingController::class, 'locations']);

    // Checkout preview (public — used for shipping estimate before login)
    $router->post('/checkout/preview', [CheckoutController::class, 'preview']);

    // M-Pesa Webhook — PUBLIC (Safaricom calls this directly, no JWT)
    $router->post('/webhooks/mpesa',    [PaymentWebhookController::class, 'mpesa']);

    // POS M-Pesa STK callback, one signed URL per vendor: /webhooks/pos/mpesa/{vendor_id}/{sig}
    $router->post('/webhooks/pos/mpesa/{vendor_id}/{sig}', [PaymentWebhookController::class, 'posMpesa']);

    // POS C2B (direct till/paybill payments), registered per vendor. Path must not contain "mpesa".
    $router->post('/webhooks/pos/c2b/{vendor_id}/{sig}/validation',   [PaymentWebhookController::class, 'posC2bValidation']);
    $router->post('/webhooks/pos/c2b/{vendor_id}/{sig}/confirmation', [PaymentWebhookController::class, 'posC2bConfirmation']);

    // CoopBank Webhook — PUBLIC (CoopBank calls this directly, no JWT)
    $router->post('/webhooks/coopbank', [PaymentWebhookController::class, 'coopbank']);

    /*
    |----------------------------------------------------------------------
    | PROTECTED — auth middleware
    |----------------------------------------------------------------------
    */

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (Router $router) {

        // Auth
        $router->post('/auth/logout', [AuthController::class, 'logout']);
        $router->get('/auth/me',      [AuthController::class, 'me']);

        // Account
        $router->get('/account/dashboard',         [AccountController::class, 'dashboard']);
        $router->get('/account/settings',          [AccountController::class, 'settings']);
        $router->post('/account/settings',         [AccountController::class, 'updateSettings']);
        $router->post('/account/change-password',  [AccountController::class, 'changePassword']);
        $router->get('/account/payment-settings',  [AccountController::class, 'paymentSettings']);
        $router->post('/account/payment-settings', [AccountController::class, 'updatePaymentSettings']);

        // Addresses
        $router->get('/addresses',       [AddressController::class, 'index']);
        $router->post('/addresses',      [AddressController::class, 'store']);
        $router->post('/addresses/{id}', [AddressController::class, 'update']);
        $router->post('/addresses/{id}', [AddressController::class, 'destroy']);

        // Checkout & Orders
        $router->post('/checkout',            [CheckoutController::class, 'store']);
        $router->post('/orders',              [OrdersController::class, 'store']);
        $router->get('/orders',               [OrdersController::class, 'index']);
        $router->get('/orders/{id}',          [OrdersController::class, 'show']);
        $router->get('/orders/{id}/tracking', [OrdersController::class, 'tracking']);
        $router->post('/orders/{id}/pay',     [OrdersController::class, 'retryPayment']);
        $router->post('/orders/track',        [OrderTrackingController::class, 'track']);

        // Payments
        $router->post('/payments/coopbank',        [PaymentController::class, 'coopbank']);
        $router->get('/payments/coopbank/status',   [PaymentController::class, 'coopbankStatus']);
        $router->post('/payments/mpesa',            [PaymentController::class, 'mpesa']);
        $router->post('/payments/paypal',           [PaymentController::class, 'paypal']);
        $router->post('/payments/pesapal',          [PaymentController::class, 'pesapal']);
        $router->get('/payments/status/{order_id}', [PaymentController::class, 'status']);

        // Wishlist
        $router->get('/wishlist',                [WishlistController::class, 'index']);
        $router->get('/wishlist/count',          [WishlistController::class, 'count']);
        $router->post('/wishlist',               [WishlistController::class, 'store']);
        $router->post('/wishlist/{product_id}',  [WishlistController::class, 'destroy']);

        // Quotations
        $router->get('/quotations',               [QuotationController::class, 'list']);
        $router->post('/quotations',              [QuotationController::class, 'create']);
        $router->get('/quotations/{id}',          [QuotationController::class, 'show']);
        $router->post('/quotations/{id}/message', [QuotationController::class, 'sendMessage']);

        // Tickets
        $router->get('/tickets',               [TicketController::class, 'index']);
        $router->post('/tickets',              [TicketController::class, 'create']);
        $router->get('/tickets/{id}',          [TicketController::class, 'show']);
        $router->post('/tickets/{id}/replies', [TicketController::class, 'reply']);

        // Notifications
        $router->get('/notifications',                  [NotificationController::class, 'index']);
        $router->post('/notifications/mark-read',       [NotificationController::class, 'markAsRead']);
        $router->post('/notifications/register-device', [NotificationController::class, 'registerDevice']);

        // Newsletter preferences
        $router->get('/newsletter/preferences',  [NewsletterController::class, 'preferences']);
        $router->post('/newsletter/preferences', [NewsletterController::class, 'updatePreferences']);

        // Reviews
        $router->post('/products/{id}/reviews', [ReviewController::class, 'store']);
    });

});

// ==========================================================================
// V2 — Active Development
// ==========================================================================

$router->group([
    'prefix' => 'v2'
], function (Router $router) {

    /*
    |----------------------------------------------------------------------
    | Vendor Dashboard — vendor role required
    |----------------------------------------------------------------------
    | Moved to routes/v2/vendor.php (required at the bottom of this file,
    | alongside the other version route files) — this inline block used
    | to be an incomplete DUPLICATE of that file (missing /vendor/form/*,
    | /vendor/subscriptions/cancel, and every /vendor/pos/* route), and
    | since THIS block is what actually ran, that whole file was dead
    | code with none of its routes reachable. Confirmed live: this was
    | the root cause of "Endpoint not found" on the vendor staff page
    | and the vendor product form's category/brand/label dropdowns.
    */

    /* Auction routes for vendors (not part of vendor.php — Auction domain) */
    $router->group([
        'middleware' => [[Middleware::class, 'vendor']],
    ], function (Router $router) {
        $router->get('/auction/dashboard',             [AuctionDashboardController::class, 'index']);
        $router->post('/auction/listings',             [AuctionListingController::class, 'store']);
        $router->post('/auction/listings/{id}',        [AuctionListingController::class, 'update']);
        $router->post('/auction/listings/{id}/cancel', [AuctionListingController::class, 'destroy']);
        $router->get('/auction/listings/{id}/bids',    [AuctionBidController::class, 'vendorView']);
    });

    /*
    |----------------------------------------------------------------------
    | Auction — Public
    |----------------------------------------------------------------------
    */
    $router->get('/auction/listings',        [AuctionListingController::class, 'index']);
    $router->get('/auction/listings/{id}',   [AuctionListingController::class, 'show']);
    $router->get('/auction/{id}/bids',       [AuctionBidController::class, 'index']);
    $router->get('/auction/{id}/bids/latest', [AuctionBidController::class, 'latest']);
    $router->get('/auction/{id}/comments',   [AuctionListingController::class, 'comments']);
    $router->get('/auction/{id}/comments/latest', [AuctionListingController::class, 'latestComments']);
    $router->post('/auction/{id}/like',      [AuctionListingController::class, 'like']);

    /*
    |----------------------------------------------------------------------
    | Auction — Customer (auth)
    |----------------------------------------------------------------------
    */
    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (Router $router) {
        // Moved here from the public group above — the app already
        // requires login before ever calling this (see
        // _requireLogin('post a comment') in auction_detail_page.dart),
        // and identifying the commenter server-side is what lets the
        // "your comment is pending approval" email actually be sent.
        $router->post('/auction/{id}/comment',              [AuctionListingController::class, 'comment']);
        $router->post('/auction/{id}/bid',                  [AuctionBidController::class, 'store']);
        $router->get('/auction/{id}/my-bid',                [AuctionBidController::class, 'myBid']);
        $router->get('/auction/my-wins',                    [AuctionCheckoutController::class, 'myWins']);
        $router->get('/auction/{id}/shipping-quote',        [AuctionCheckoutController::class, 'shippingQuote']);
        $router->post('/auction/{id}/checkout',             [AuctionCheckoutController::class, 'store']);
        $router->get('/auction/orders/{id}',                [AuctionCheckoutController::class, 'orderDetail']);
        $router->post('/auction/{id}/pay/mpesa',            [AuctionPaymentController::class, 'mpesa']);
        $router->post('/auction/{id}/pay/cash-on-delivery', [AuctionPaymentController::class, 'cashOnDelivery']);
        $router->get('/auction/orders/{id}/payment-status', [AuctionPaymentController::class, 'status']);
    });

    /*
    |----------------------------------------------------------------------
    | Contract Pricing (auth)
    |----------------------------------------------------------------------
    */
    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (Router $router) {
        $router->get('/contract/dashboard',                        [ContractDashboardController::class, 'index']);
        $router->get('/contract/my-contracts',                     [ContractDashboardController::class, 'list']);
        // These literal /contract/orders... routes must be registered
        // before the wildcard /contract/{id} below — routes match in
        // registration order, and {id} greedily matched the literal word
        // "orders" as a contract id (producing "Invalid contract ID."),
        // so the entire order/invoice list was unreachable.
        $router->get('/contract/orders',                           [ContractCheckoutController::class, 'orders']);
        $router->get('/contract/orders/{id}',                      [ContractCheckoutController::class, 'orderDetail']);
        $router->post('/contract/orders/{id}/pay/mpesa',           [ContractPaymentController::class, 'mpesa']);
        $router->post('/contract/orders/{id}/pay/cash-on-delivery',[ContractPaymentController::class, 'cashOnDelivery']);
        $router->get('/contract/orders/{id}/invoices',             [ContractPaymentController::class, 'invoices']);
        $router->get('/contract/orders/{id}/payment-status',       [ContractPaymentController::class, 'status']);
        $router->get('/contract/{id}',                             [ContractDashboardController::class, 'show']);
        $router->get('/contract/{id}/products',                    [ContractDashboardController::class, 'products']);
        $router->get('/contract/{id}/messages',                    [ContractDashboardController::class, 'messages']);
        $router->post('/contract/{id}/checkout',                   [ContractCheckoutController::class, 'store']);
    });

    /*
    |----------------------------------------------------------------------
    | Customer Extensions
    |----------------------------------------------------------------------
    */
    $router->get('/loyalty/tiers', [LoyaltyController::class, 'tiers']); // public

    $router->group([
        'middleware' => [[Middleware::class, 'auth']],
    ], function (Router $router) {
        $router->get('/loyalty/balance',      [LoyaltyController::class, 'balance']);
        $router->get('/loyalty/transactions', [LoyaltyController::class, 'transactions']);
        $router->post('/loyalty/redeem',      [LoyaltyController::class, 'redeem']);
        $router->post('/loyalty/earn',        [LoyaltyController::class, 'earn']);
        $router->get('/wallet/balance',          [WalletController::class, 'balance']);
        $router->get('/wallet/transactions',     [WalletController::class, 'transactions']);
        $router->post('/wallet/topup/mpesa',     [WalletController::class, 'topupMpesa']);
        $router->post('/wallet/topup/coopbank',  [WalletController::class, 'topupCoopbank']);
        $router->get('/wallet/topup/status',     [WalletController::class, 'topupStatus']);
    });

});

// ==========================================================================
// V3 — Active Development
// All V3 routes are split into their own files under routes/v3/ (keeps
// api.php clean as V3 grows). Each file registers its own prefix='v3'
// group internally — same pattern as pos.php below.
// ==========================================================================

require __DIR__ . '/v2/vendor.php';
require __DIR__ . '/v3/currency.php';
require __DIR__ . '/v3/contract.php';
require __DIR__ . '/v3/payments.php';
require __DIR__ . '/v3/orders.php';
require __DIR__ . '/v3/wallet.php';
require __DIR__ . '/v3/quotations.php';
require __DIR__ . '/v3/vendor.php';
require __DIR__ . '/v3/inbox.php';
require __DIR__ . '/v3/tickets.php';

// ==========================================================================
// POS — Point of Sale App
// All POS routes are in routes/pos.php (keeps api.php clean).
// pos.php registers its own prefix='pos' group internally.
// ==========================================================================

require __DIR__ . '/pos.php';

