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

Route::middleware('auth:client')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->defaults('area', 'portal')->name('logout');

    // Scoped JSON API used by UPC.store (server mode)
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
