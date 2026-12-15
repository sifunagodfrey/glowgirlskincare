<?php

use App\Http\Controllers\Frontend\HomeController;
use Illuminate\Support\Facades\Route;

// -------------------
// Web Routes Entry Point
// -------------------

// Public site: these routes show the Coming Soon page while it is switched on
// (Admin > Settings > Coming Soon). The admin portal is never affected.
// The registration order (auth, client, manage, frontend) is unchanged.
Route::middleware(\App\Http\Middleware\ComingSoonMode::class)->group(function () {

    // Root Homepage - only on main domain, not admin subdomain
    if (env('ADMIN_DOMAIN', '') === '' || request()->getHost() !== env('ADMIN_DOMAIN', '')) {
        Route::get('/', [HomeController::class, 'index'])->name('home');
    }

    require __DIR__.'/auth.php';
    require __DIR__.'/client.php';
});

// Admin portal (always available)
require __DIR__.'/manage.php';

Route::middleware(\App\Http\Middleware\ComingSoonMode::class)->group(function () {
    require __DIR__.'/frontend.php';
});
