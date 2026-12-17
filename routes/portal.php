<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Portal\PortalApiController;
use Illuminate\Support\Facades\Route;

/* Client portal — prefix /portal, names portal.*, guard `client` */

Route::middleware('guest:client')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'show')->defaults('area', 'portal')->name('login');
    Route::post('/login', 'login')->defaults('area', 'portal')->middleware('throttle:10,1');
});
Route::redirect('/login.html', '/portal/login');
Route::middleware('guest:client')->controller(\App\Http\Controllers\Portal\ClientPasswordResetController::class)->group(function () {
    Route::get('/forgot-password', 'requestForm')->name('password.request');
    Route::post('/forgot-password', 'sendLink')->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', 'resetForm')->name('password.reset');
    Route::post('/reset-password', 'reset')->name('password.update')->middleware('throttle:10,1');
});

Route::middleware('auth:client')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->defaults('area', 'portal')->name('logout');
    Route::post('/impersonate-stop', [\App\Http\Controllers\Erp\SystemController::class, 'stopImpersonation'])->name('impersonate.stop');

    // Scoped JSON API used by UPC.store (server mode)
    Route::get('/api/real-estate/statement/{id}', [PortalApiController::class, 'statement'])->name('api.statement');
    Route::get('/api/notifications-center', [PortalApiController::class, 'notifications'])->name('api.notifications');
    Route::post('/api/notifications-center/read-all', [PortalApiController::class, 'markAllNotificationsRead'])->name('api.notifications.read-all');
    Route::post('/api/notifications-center/{id}/read', [PortalApiController::class, 'markNotificationRead'])->name('api.notifications.read');
    Route::get('/api/requests/{id}/timeline', [PortalApiController::class, 'requestTimeline'])->name('api.requests.timeline');
    Route::get('/documents/{id}/download', [PortalApiController::class, 'downloadDocument'])->name('documents.download');
    // Sprint 12: owner after-sales maintenance
    Route::prefix('api/maintenance')->name('api.maintenance.')->controller(\App\Http\Controllers\Portal\MaintenanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/rate', 'rate')->name('rate');
    });
    Route::prefix('api')->controller(PortalApiController::class)->group(function () {
        Route::get('/{resource}', 'index');
        Route::post('/{resource}', 'store')->middleware('throttle:30,1');
        Route::put('/{resource}/{id}', 'update');
    });

    // home = /portal/dashboard (a bare /portal would break relative links inside the pages)
    Route::redirect('/', '/portal/dashboard');
    Route::get('/dashboard', PageController::class)->defaults('area', 'portal')->defaults('page', 'dashboard')->name('dashboard');
    Route::get('/{page}', PageController::class)->defaults('area', 'portal')->where('page', '[a-z\-]+(\.html)?')->name('page');
});
