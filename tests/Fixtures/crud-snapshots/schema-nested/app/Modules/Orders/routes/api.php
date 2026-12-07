<?php

declare(strict_types=1);

use App\Modules\Orders\Controllers\BasketController;
use App\Modules\Orders\Controllers\BasketItemController;
use App\Modules\Orders\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Loaded with the "api" middleware group and the /api prefix.
// Route::get('/orders', ListController::class);

Route::apiResource('orders', OrderController::class)->names('api.orders')
    ->missing(fn ($request) => abort($request->user() === null ? 403 : 404));

Route::apiResource('baskets', BasketController::class)->names('api.baskets')
    ->missing(fn ($request) => abort($request->user() === null ? 403 : 404));

Route::apiResource('baskets.basket-items', BasketItemController::class)->names('api.baskets.basket-items')
    ->missing(fn ($request) => abort($request->user() === null ? 403 : 404));
