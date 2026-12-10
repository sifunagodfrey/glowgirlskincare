<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PayPal Mode
    |--------------------------------------------------------------------------
    | Live or Sandbox.
    | REAL value will come from isk_payment_methods table.
    */
    'mode' => 'sandbox',

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    */
    'currency' => 'USD',

    /*
    |--------------------------------------------------------------------------
    | API Endpoints (Sandbox & Live)
    |--------------------------------------------------------------------------
    */
    'endpoints' => [
        'sandbox' => [
            'oauth'  => 'https://api-m.sandbox.paypal.com/v1/oauth2/token',
            'order'  => 'https://api-m.sandbox.paypal.com/v2/checkout/orders',
        ],
        'live' => [
            'oauth'  => 'https://api-m.paypal.com/v1/oauth2/token',
            'order'  => 'https://api-m.paypal.com/v2/checkout/orders',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Callback URL
    |--------------------------------------------------------------------------
    | PayPal returns to this URL after payment approval.
    | Admin can override through DB using isk_payment_methods.
    */
    'callback_url' => 'https://isokoni.com/paypal/paypal_callback.php',

    /*
    |--------------------------------------------------------------------------
    | Note:
    |--------------------------------------------------------------------------
    | DO NOT store client_id or client_secret here.
    | These MUST be loaded dynamically using PaymentConfig::load('paypal'),
    | because the database holds all real credentials.
    |
    | Example from DB:
    | {
    |   "mode": "live",
    |   "client_id": "xxx",
    |   "client_secret": "yyy",
    |   "currency": "USD"
    | }
    |
    | This config file is fallback ONLY.
    */
];
