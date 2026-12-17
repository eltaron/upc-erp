<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Erp\ResourceApiController;
use App\Http\Controllers\Erp\SystemController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
| Staff ERP — prefix /erp, names erp.*, guard `web`.
|
| Every module in config('upc.erp_nav') is served by ONE page route:
|   GET /erp/{page}                → resources/views/erp/pages/{page}.blade.php (role-checked)
| and ONE generic JSON API driven by App\Erp\Registry:
|   GET|POST /erp/api/{resource}   PUT|DELETE /erp/api/{resource}/{id}
*/

Route::middleware('guest:web')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'show')->defaults('area', 'erp')->name('login');
    Route::post('/login', 'login')->defaults('area', 'erp')->middleware('throttle:10,1');
});
Route::redirect('/login.html', '/erp/login');

Route::middleware('auth:web')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->defaults('area', 'erp')->name('logout');

    Route::prefix('api')->name('api.')->controller(ResourceApiController::class)->group(function () {
        Route::get('/{resource}', 'index')->name('index');
        Route::post('/{resource}', 'store')->name('store');
        Route::post('/{resource}/bulk-delete', 'bulkDestroy')->name('bulk');
        Route::post('/{resource}/order', 'order')->name('order');
        Route::put('/{resource}/{id}', 'update')->name('update');      // id = numeric id or slug; settings objects use /{key}/value
        Route::delete('/{resource}/{id}', 'destroy')->name('destroy');
    });

    // System tools (permission-checked inside)
    Route::prefix('system')->name('system.')->controller(SystemController::class)->group(function () {
        Route::get('/stats', 'stats')->name('stats');
        Route::get('/backup', 'backup')->name('backup');
        Route::post('/reset-site', 'resetSite')->name('reset-site');
        Route::post('/clear-cache', 'clearCache')->name('clear-cache');
    });
    Route::get('/impersonate/{client}', [SystemController::class, 'impersonate'])->name('impersonate');

    // home = /erp/dashboard (a bare /erp would break relative links inside the pages)
    Route::redirect('/', '/erp/dashboard');
    Route::get('/dashboard', PageController::class)->defaults('area', 'erp')->defaults('page', 'dashboard')->name('dashboard');
    Route::get('/{page}', PageController::class)->defaults('area', 'erp')->where('page', '[a-z\-]+(\.html)?')->name('page');
});
