<?php

return [

    'name' => 'Isokoni API',

    'env' => $_ENV['APP_ENV'] ?? 'production',

    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),

    'base_url' => $_ENV['APP_URL'] ?? 'https://isokoni.com/api',

    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Africa/Nairobi',

    'pagination' => [
        'limit' => 20,
    ],
];