<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Manage\Products\BrandsController;
use App\Http\Controllers\Manage\Products\CategoriesController;
use App\Http\Controllers\Manage\Products\LabelsController;
use App\Http\Controllers\Manage\Products\ProductsController;
use App\Http\Controllers\Manage\Products\ReportsController;
use App\Http\Controllers\Manage\Products\FiltersController;

Route::middleware(['auth'])
    ->as('manage.')
    ->group(function () {

        Route::prefix('products')->as('products.')->group(function () {

            // ---------------
            // Media Library - JSON list of all uploaded product images for the picker modal
            // ---------------
            Route::get('/media-library', [ProductsController::class, 'mediaLibrary'])->name('mediaLibrary');

            // ---------------
            // Products (All / Create / Edit / Delete)
            // ---------------
            Route::prefix('all')->as('all.')->group(function () {
                Route::get('/',            [ProductsController::class, 'index'])->name('index');
                Route::get('/create',      [ProductsController::class, 'create'])->middleware('permission:create_products')->name('create');
                Route::post('/create',     [ProductsController::class, 'store'])->middleware('permission:create_products')->name('store');
                Route::get('/{id}',        [ProductsController::class, 'show'])->name('show');
                Route::get('/{id}/edit',   [ProductsController::class, 'edit'])->middleware('permission:edit_products')->name('edit');

                Route::put('/{id}/edit',   [ProductsController::class, 'update'])->middleware('permission:edit_products')->name('update');
                Route::delete('/{id}',     [ProductsController::class, 'destroy'])->middleware('permission:delete_products')->name('destroy');
                Route::post('/{id}/toggle-active', [ProductsController::class, 'toggleActive'])->middleware('permission:edit_products')->name('toggle-active');
            });
            Route::post('/reviews/{reviewId}/status', [ProductsController::class, 'updateReviewStatus'])->name('reviews.status');
            Route::post('/upload-media', [ProductsController::class, 'uploadMedia'])->middleware('permission:create_products|edit_products')->name('uploadMedia');
            // ---------------
            // Add Product (Quick add/create alias)
            // ---------------
            Route::prefix('add')->as('add.')->group(function () {
                Route::get('/create',      [ProductsController::class, 'create'])->middleware('permission:create_products')->name('create');
                Route::post('/create',     [ProductsController::class, 'store'])->middleware('permission:create_products')->name('store');
            });

            // Shared product / variant filter catalog
            Route::prefix('filters')->as('filters.')->group(function () {
                Route::get('/', [FiltersController::class, 'index'])->name('index');
                Route::get('/session-token', [FiltersController::class, 'session'])->name('session');
                Route::post('/groups', [FiltersController::class, 'group'])->name('group');
                Route::put('/groups/{id}', [FiltersController::class, 'rename'])->name('rename');
                Route::delete('/groups/{id}', [FiltersController::class, 'deleteGroup'])->name('deleteGroup');
                Route::post('/groups/{id}/options', [FiltersController::class, 'option'])->name('option');
                Route::put('/options/{id}/swatch', [FiltersController::class, 'updateSwatch'])->name('swatch');
                Route::delete('/options/{id}', [FiltersController::class, 'deleteOption'])->name('deleteOption');
            });

            // ---------------
            // Categories 
            // ---------------
            Route::prefix('categories')->as('categories.')->group(function () {
                Route::get('/',            [CategoriesController::class, 'index'])->name('index');
                Route::get('/create',      [CategoriesController::class, 'create'])->name('create');
                Route::post('/create',     [CategoriesController::class, 'store'])->name('store');
                Route::get('/{id}',        [CategoriesController::class, 'show'])->name('show');
                Route::get('/{id}/edit',   [CategoriesController::class, 'edit'])->name('edit');
                Route::post('/{id}/edit',  [CategoriesController::class, 'update'])->name('update');
                Route::delete('/{id}',     [CategoriesController::class, 'destroy'])->name('destroy');
            });

            // ---------------
            // Brands
            // ---------------
            Route::prefix('brands')->as('brands.')->group(function () {
                Route::get('/',            [BrandsController::class, 'index'])->name('index');
                Route::get('/create',      [BrandsController::class, 'create'])->name('create');
                Route::post('/create',     [BrandsController::class, 'store'])->name('store');
                Route::get('/{id}/edit',   [BrandsController::class, 'edit'])->name('edit');
                Route::post('/{id}/edit',  [BrandsController::class, 'update'])->name('update');
                Route::delete('/{id}',     [BrandsController::class, 'destroy'])->name('destroy');
            });

            // ---------------
            // Labels
            // ---------------
            Route::prefix('labels')->as('labels.')->group(function () {
                Route::get('/',            [LabelsController::class, 'index'])->name('index');
                Route::get('/create',      [LabelsController::class, 'create'])->name('create');
                Route::post('/create',     [LabelsController::class, 'store'])->name('store');
                Route::get('/{id}/edit',   [LabelsController::class, 'edit'])->name('edit');
                Route::post('/{id}/edit',  [LabelsController::class, 'update'])->name('update');
                Route::delete('/{id}',     [LabelsController::class, 'destroy'])->name('destroy');
            });

            // ---------------
            // Reports
            // ---------------
            Route::prefix('reports')->as('reports.')->group(function () {
                Route::get('/', [ReportsController::class, 'index'])->name('index');
            });

        });

    });
