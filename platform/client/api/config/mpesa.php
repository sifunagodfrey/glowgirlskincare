<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Environment
    |--------------------------------------------------------------------------
    | Real value will be pulled from isk_payment_methods table
    */
    'env' => 'production',

    /*
    |--------------------------------------------------------------------------
    | Fallback Callback URL
    |--------------------------------------------------------------------------
    */
    'callback_url' => 'https://isokoni.com/payments/mpesa/mpesa_callback.php',

    /*
    |--------------------------------------------------------------------------
    | Notes:
    |--------------------------------------------------------------------------
    | DO NOT store keys here.
    | Use PaymentConfig::load('mpesa') to fetch credentials from DB.
    */
];
