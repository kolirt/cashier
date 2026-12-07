<?php

declare(strict_types=1);

use App\Infrastructure\Presentation\Web\Http\Controllers;

// Storefront (Web) routes. The shop is resolved from the request Host by
// ShopByHostMiddleware and stashed on the request attributes.

// Public storefront surface.
Route::get('config', [Controllers\StorefrontController::class, 'config']);
Route::get('catalog', [Controllers\StorefrontController::class, 'catalog']);
Route::get('pages/{key}', [Controllers\StorefrontController::class, 'page']);
Route::post('delivery/calc', [Controllers\StorefrontController::class, 'deliveryCalc']);

// Checkout is available to guests and authenticated clients alike.
Route::post('checkout', [Controllers\OrderController::class, 'checkout']);

// Public fiscal receipt page (rendered HTML fetched from Checkbox). The shop is
// resolved by host; a receipt of another shop is a 404.
Route::get('receipts/{uid}', [Controllers\ReceiptController::class, 'show']);

// Auth: registration + OTP + login are public; the rest need a client session.
Route::prefix('auth')->group(function () {
    Route::post('register', [Controllers\AuthController::class, 'register']);
    Route::post('otp', [Controllers\AuthController::class, 'otp']);
    Route::post('login', [Controllers\AuthController::class, 'login']);

    Route::group(['middleware' => 'auth:client'], function () {
        Route::get('me', [Controllers\AuthController::class, 'me']);
        Route::post('logout', [Controllers\AuthController::class, 'logout']);
    });
});

// Client cabinet (authenticated).
Route::group(['middleware' => 'auth:client'], function () {
    Route::get('account/balances', [Controllers\AccountController::class, 'balances']);
    Route::get('account/certificates', [Controllers\AccountController::class, 'certificates']);

    Route::get('orders', [Controllers\OrderController::class, 'index']);
    Route::get('orders/{order}', [Controllers\OrderController::class, 'show'])->whereUlid('order');
});

Route::get('/', fn () => abort(404));
