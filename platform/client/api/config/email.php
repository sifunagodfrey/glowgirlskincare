<?php

return [

    // -------------------
    // Default Sender
    // -------------------
    'from_name'  => 'Isokoni Support',
    'from_email' => 'no-reply@isokoni.com',

    // -------------------
    // SMTP Configuration
    // -------------------
    'smtp' => [
        'host'       => 'smtp-relay.brevo.com',
        'port'       => 587,
        'username'   => '',
        'password'   => '',
        'encryption' => 'tls',
        'auth'       => true,
    ],

];