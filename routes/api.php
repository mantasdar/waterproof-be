<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// API v1 endpoints
Route::prefix('v1')->group(function () {
    // Product endpoints
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/products/type/{type}', [ProductController::class, 'byType']);
    Route::get('/featured', [ProductController::class, 'featured']);

    // Category endpoints
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/with-counts', [CategoryController::class, 'withProductCounts']);
    Route::get('/categories/{slugOrId}', [CategoryController::class, 'show']);
});
