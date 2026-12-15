<?php

use App\Http\Controllers\Manage\Settings\EmailController;
use App\Http\Controllers\Manage\Settings\GoogleController;
use App\Http\Controllers\Manage\Settings\OptimizationController;
use App\Http\Controllers\Manage\Settings\VatController;
use App\Http\Controllers\Manage\Settings\BrandingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->as('manage.')
    ->group(function () {

        Route::prefix('settings')->as('settings.')->group(function () {

            Route::prefix('branding')->as('branding.')->group(function () {
                Route::get('/', [BrandingController::class, 'index'])->name('index');
                Route::post('/', [BrandingController::class, 'update'])->name('update');
            });

            // ---------------
            // VAT Settings
            // ---------------
            Route::prefix('vat')->as('vat.')->group(function () {
                Route::get('/', [VatController::class, 'index'])->name('index');
                Route::post('/', [VatController::class, 'store'])->name('store');
                Route::post('/{id}/apply', [VatController::class, 'apply'])->name('apply');
            });

            // ---------------
            // Email Settings
            // ---------------
            Route::prefix('email')->as('email.')->group(function () {
                Route::get('/', [EmailController::class, 'index'])->name('index');
                Route::post('/', [EmailController::class, 'update'])->name('update');
            });

            // ---------------
            // Login Security Settings
            // ---------------
            Route::prefix('security')->as('security.')->group(function () {
                Route::get('/',  [\App\Http\Controllers\Manage\Settings\SecurityController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Manage\Settings\SecurityController::class, 'update'])->name('update');
            });

            // ---------------
            // Contact & Social Settings
            // ---------------
            Route::prefix('contact')->as('contact.')->group(function () {
                Route::get('/',  [\App\Http\Controllers\Manage\Settings\ContactController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Manage\Settings\ContactController::class, 'update'])->name('update');
            });

            // ---------------
            // Coming Soon mode
            // ---------------
            Route::prefix('coming-soon')->as('coming-soon.')->group(function () {
                Route::get('/',  [\App\Http\Controllers\Manage\Settings\ComingSoonController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Manage\Settings\ComingSoonController::class, 'update'])->name('update');
                Route::post('/preview-key', [\App\Http\Controllers\Manage\Settings\ComingSoonController::class, 'regeneratePreviewKey'])->name('preview-key');
            });

            // ---------------
            // Google Settings (Sign-in with Google)
            // ---------------
            Route::prefix('google')->as('google.')->group(function () {
                Route::get('/', [GoogleController::class, 'index'])->name('index');
                Route::post('/', [GoogleController::class, 'update'])->name('update');
                Route::post('/clear', [GoogleController::class, 'clear'])->name('clear');
            });

            // ---------------
            // Optimization Tools
            // ---------------
            Route::prefix('optimization')->as('optimization.')->group(function () {
                Route::get('/', [OptimizationController::class, 'index'])->name('index');
                Route::post('/clear-cache', [OptimizationController::class, 'clearCache'])->name('clear-cache');
                Route::post('/warm-views', [OptimizationController::class, 'warmViews'])->name('warm-views');
                Route::post('/optimize-assets', [OptimizationController::class, 'optimizeAssets'])->name('optimize-assets');
                Route::post('/clean-database', [OptimizationController::class, 'cleanDatabase'])->name('clean-database');
            });

        });

    });
