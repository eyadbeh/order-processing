<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CommandController;

Route::prefix('orders')->group(function () {

    Route::post('/', [OrderController::class, 'store']);

    Route::get('/{orderId}', [OrderController::class, 'show']);

    Route::post(
        '/{orderId}/cancel',
        [OrderController::class, 'cancel']
    );

    Route::post(
        '/{orderId}/discount',
        [OrderController::class, 'discount']
    );
});

Route::post('/commands/undo', [CommandController::class, 'undo']);

Route::get('/command-logs', [CommandController::class, 'logs']);