<?php

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SessionSecurity;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Each area has its own route file; all share the `web` group (sessions, CSRF, locale)
        then: function () {
            Route::group([], base_path('routes/pwa.php'));   // stateless (no web group)
            Route::middleware('web')->group(base_path('routes/profiles.php'));
            Route::middleware('web')->group(base_path('routes/site.php'));
            Route::middleware('web')->prefix('portal')->name('portal.')->group(base_path('routes/portal.php'));
            Route::middleware('web')->prefix('erp')->name('erp.')->group(base_path('routes/erp.php'));
            Route::middleware('web')->prefix('platform')->name('platform.')->group(base_path('routes/platform.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['platform.admin' => EnsurePlatformAdmin::class]);
        $middleware->validateCsrfTokens(except: ['billing/webhook', 'gps/ping', 'webhooks/whatsapp', 'webhooks/telegram']);
        $middleware->web(append: [SetLocale::class, ResolveTenant::class, SessionSecurity::class, SecurityHeaders::class]);

        // Unauthenticated → the login page of the area being visited
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('portal', 'portal/*') ? route('portal.login') : route('erp.login'));
        // Already signed in → that area's home
        $middleware->redirectUsersTo(fn (Request $r) => $r->is('platform', 'platform/*') ? route('platform.dashboard') : ($r->is('portal', 'portal/*') ? route('portal.dashboard') : route('erp.dashboard')));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
