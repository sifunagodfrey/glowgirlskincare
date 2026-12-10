<?php

declare(strict_types=1);

/*
 * Isokoni API v3 — Currency Routes
 *
 * Base URL: https://isokoni.com/api/v3/
 *
 * Public — lets the app show the same currency list + rates as the
 * website's topbar currency switcher. No auth: currency is a device-level
 * display preference, not tied to a user account (matches the website,
 * which persists it in a guest session).
 */

use Isokoni\Api\Controllers\V3\Currency\CurrencyController;

/** @var \Isokoni\Api\Core\Router $router */

$router->group(['prefix' => 'v3'], function (\Isokoni\Api\Core\Router $router) {

    $router->get('/currencies', [CurrencyController::class, 'list']);

});
