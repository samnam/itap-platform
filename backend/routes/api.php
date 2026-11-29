<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Company;
use App\Http\Controllers\Api\ProductController;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\ResolveCompany;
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

    /*
    | Company dashboard. Every query is scoped to the caller's own company (ResolveCompany);
    | settings that change who gets notified are owner/admin only.
    */
    Route::prefix('company')->middleware(ResolveCompany::class)->group(function () {
        Route::put('/profile/info', [Company\ProfileController::class, 'update'])->middleware(ResolveCompany::class.':admin');

        Route::get('/employees', [Company\EmployeeController::class, 'index']);
        Route::get('/employees/department', [Company\EmployeeController::class, 'byDepartment']);
        Route::get('/employees/slug/check', [Company\EmployeeController::class, 'checkSlug']);
        Route::get('/employees/{id}/info', [Company\EmployeeController::class, 'show'])->whereNumber('id');

        Route::get('/departments', [Company\DepartmentController::class, 'index']);
        Route::get('/departments/export', [Company\DepartmentController::class, 'export']);
        Route::get('/locations', [Company\LocationController::class, 'index']);
        Route::get('/services', [Company\ServiceController::class, 'index']);
        Route::get('/media', [Company\MediaController::class, 'index']);
        Route::get('/business-hours', [Company\BusinessHoursController::class, 'index']);
        Route::get('/settings/branding', [Company\SettingsController::class, 'branding']);
        Route::get('/settings/qr-config', [Company\SettingsController::class, 'qrConfig']);
        Route::get('/nfc-tags', [Company\NfcTagController::class, 'index']);
        Route::get('/nfc-tags/{id}', [Company\NfcTagController::class, 'show']);

        Route::prefix('analytics')->controller(Company\AnalyticsController::class)->group(function () {
            Route::get('/overview', 'overview');
            Route::get('/activity', 'activity');
            Route::get('/devices', 'devices');
            Route::get('/leads-heatmap', 'leadsHeatmap');
            Route::get('/top-employees', 'topEmployees');
        });

        // Changes: owners and company admins only.
        Route::middleware(ResolveCompany::class.':admin')->group(function () {
            Route::post('/employees', [Company\EmployeeController::class, 'store']);
            Route::match(['put', 'post'], '/employees/{id}/info', [Company\EmployeeController::class, 'update'])->whereNumber('id');
            Route::delete('/employees/{id}', [Company\EmployeeController::class, 'destroy'])->whereNumber('id');

            Route::post('/departments', [Company\DepartmentController::class, 'store']);
            Route::post('/departments/import', [Company\DepartmentController::class, 'import']);
            Route::put('/departments/{id}', [Company\DepartmentController::class, 'update'])->whereNumber('id');
            Route::delete('/departments/{id}', [Company\DepartmentController::class, 'destroy'])->whereNumber('id');

            Route::post('/locations', [Company\LocationController::class, 'store']);
            Route::put('/locations/{id}', [Company\LocationController::class, 'update'])->whereNumber('id');
            Route::delete('/locations/{id}', [Company\LocationController::class, 'destroy'])->whereNumber('id');

            Route::post('/services', [Company\ServiceController::class, 'store']);
            Route::post('/services/reorder', [Company\ServiceController::class, 'reorder']);
            Route::post('/services/{id}', [Company\ServiceController::class, 'update'])->whereNumber('id');
            Route::delete('/services/{id}', [Company\ServiceController::class, 'destroy'])->whereNumber('id');

            Route::post('/media', [Company\MediaController::class, 'store']);
            Route::delete('/media/{id}', [Company\MediaController::class, 'destroy'])->whereNumber('id');

            Route::post('/business-hours', [Company\BusinessHoursController::class, 'store']);
            Route::post('/settings/branding', [Company\SettingsController::class, 'updateBranding']);
            Route::put('/settings/qr-config', [Company\SettingsController::class, 'updateQrConfig']);

            Route::post('/nfc-tags/assign', [Company\NfcTagController::class, 'assign']);
            Route::post('/nfc-tags/{id}/unassign', [Company\NfcTagController::class, 'unassign']);
            Route::post('/nfc-tags/{id}/blacklist', [Company\NfcTagController::class, 'blacklist']);

            Route::get('/leads/notification-settings', [Company\SettingsController::class, 'leadNotifications']);
            Route::put('/leads/notification-settings', [Company\SettingsController::class, 'updateLeadNotifications']);
            Route::post('/leads/notification-settings/resubscribe', [Company\SettingsController::class, 'resubscribe']);
        });
    });
});

// Public company profile (/co/{slug}). Registered last so it never shadows the routes above.
Route::get('/company/{slug}', [Company\ProfileController::class, 'show'])
    ->where('slug', '[A-Za-z0-9][A-Za-z0-9-]*')->middleware('throttle:120,1');
