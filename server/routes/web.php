<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RecordController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

/*
|--------------------------------------------------------------------------
| 管理端（Blade + AdminLTE 4 + Font Awesome 7）
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->name('login.post');

    Route::middleware('admin.auth')->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('reconcile', [DashboardController::class, 'reconcile'])->name('reconcile');

        // 活动
        Route::get('activities', [AdminActivityController::class, 'index'])->name('activities.index');
        Route::get('activities/create', [AdminActivityController::class, 'create'])->name('activities.create');
        Route::post('activities', [AdminActivityController::class, 'save'])->name('activities.store');
        Route::get('activities/{id}/edit', [AdminActivityController::class, 'edit'])->name('activities.edit');
        Route::post('activities/{id}', [AdminActivityController::class, 'save'])->name('activities.update');
        Route::post('activities/{id}/toggle', [AdminActivityController::class, 'toggle'])->name('activities.toggle');
        Route::post('activities/{id}/prizes', [AdminActivityController::class, 'savePrizes'])->name('activities.prizes');

        // 记录
        Route::get('records', [RecordController::class, 'index'])->name('records.index');

        // 提现
        Route::get('withdraws', [RecordController::class, 'withdraws'])->name('withdraws.index');
        Route::post('withdraws/{id}/approve', [RecordController::class, 'approveWithdraw'])->name('withdraws.approve');
    });
});

/*
|--------------------------------------------------------------------------
| C 端抽奖页（PC 自适应 / 移动端浏览器共用，与 UniApp 同一套接口）
|--------------------------------------------------------------------------
*/
Route::get('lottery/{id}', fn (int $id) => view('lottery.show', ['activityId' => $id]))
    ->name('lottery.show');