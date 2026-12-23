<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DrawController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| C 端 API（PC 自适应端 / UniApp 多端 共用）
|--------------------------------------------------------------------------
| 统一响应 { code, msg, data, trace_id }
| 鉴权：Authorization: Bearer {api_token}
*/

Route::prefix('v1')->group(function () {

    // ---------- 公开接口 ----------
    Route::post('auth/sms-code', [AuthController::class, 'sendCode']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::get('activities', [ActivityController::class, 'index']);
    Route::get('activities/{id}/publicity', [ActivityController::class, 'publicity']);

    // ---------- 需登录 ----------
    Route::middleware('api.auth')->group(function () {

        Route::get('user/profile', [AuthController::class, 'profile']);

        // 活动
        Route::get('activities/{id}', [ActivityController::class, 'show']);

        // 抽奖
        Route::post('activities/{id}/draw', [DrawController::class, 'draw']);
        Route::get('draw-records', [DrawController::class, 'records']);

        // 券
        Route::get('tickets', [TicketController::class, 'index']);
        Route::post('activities/{id}/sign-in', [TicketController::class, 'signIn']);

        // 钱包
        Route::get('wallet', [WalletController::class, 'show']);
        Route::get('wallet/logs', [WalletController::class, 'logs']);
        Route::post('withdraw', [WalletController::class, 'withdraw']);
        Route::get('withdraw/orders', [WalletController::class, 'withdrawOrders']);
    });
});