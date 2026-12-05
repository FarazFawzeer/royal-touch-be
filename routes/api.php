<?php

use App\Http\Controllers\Api\StorefrontController;
use Illuminate\Support\Facades\Route;

/*
| Customer website API (public). Base URL: /api
*/
Route::middleware('throttle:120,1')->group(function () {
    Route::get('settings', [StorefrontController::class, 'settings']);
    Route::get('brands', [StorefrontController::class, 'brands']);
    Route::get('categories', [StorefrontController::class, 'categories']);
    Route::get('products', [StorefrontController::class, 'products']);
    Route::get('products/{slug}', [StorefrontController::class, 'product']);
});

Route::post('orders', [StorefrontController::class, 'placeOrder'])->middleware('throttle:10,1');
