<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

/*
| Paths mirror the legacy app.itap.qa API so existing mobile app versions keep working.
| See docs/API_CONTRACT.md.
*/

Route::post('/login', [AuthController::class, 'login']);
Route::get('/products', [ProductController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('admin')->middleware(EnsureSuperAdmin::class)->group(function () {
        Route::get('/statistics', Admin\StatisticsController::class);
        Route::get('/search', [Admin\SearchController::class, 'index']);
        Route::get('/search/counts', [Admin\SearchController::class, 'counts']);
        Route::get('/orders', [Admin\OrderController::class, 'index']);
        Route::get('/orders-stats', [Admin\OrderController::class, 'stats']);
        Route::put('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus']);
        Route::get('/nfc-tags', [Admin\NfcTagController::class, 'index']);
        Route::get('/notifications/history', [Admin\NotificationController::class, 'history']);
        Route::post('/notifications/send', [Admin\NotificationController::class, 'send']);
        Route::post('/users/bulk-delete', [Admin\UserAdminController::class, 'bulkDelete']);
        Route::post('/companies/bulk-delete', [Admin\UserAdminController::class, 'bulkDeleteCompanies']);
        // Deliberately not ported: analytics/fake, leads/random, nfc-tags/fake-claimed (test-data generators).
    });
});
