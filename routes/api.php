<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RatesController;
use App\Http\Controllers\Api\TradeController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::get('rates', [RatesController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('user', [AuthController::class, 'user']);

        Route::get('wallet', [WalletController::class, 'show']);
        Route::post('wallet/deposit', [WalletController::class, 'deposit']);
        Route::get('wallet/transactions', [WalletController::class, 'transactions']);

        Route::post('trades/buy', [TradeController::class, 'buy']);
        Route::post('trades/sell', [TradeController::class, 'sell']);

        Route::get('transactions', [TransactionController::class, 'index']);
    });
});
