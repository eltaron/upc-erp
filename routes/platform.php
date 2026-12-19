<?php

use App\Http\Controllers\Platform\BillingController;
use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\SubscriptionController;
use App\Http\Controllers\Platform\TenantController;
use App\Http\Controllers\Platform\TenantUserController;
use Illuminate\Support\Facades\Route;

/*
| Platform Admin — prefix /platform, names platform.*, guard `web`.
| Platform team only (users.is_platform_admin); tenant staff get 403.
*/

Route::middleware(['auth:web', 'platform.admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('tenants', TenantController::class)->except(['destroy']);
    Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/activate', [TenantController::class, 'activate'])->name('tenants.activate');
    Route::post('/tenants/{tenant}/extend-trial', [TenantController::class, 'extendTrial'])->name('tenants.extend-trial');
    Route::post('/tenants/{tenant}/subscription', [SubscriptionController::class, 'storeForTenant'])->name('tenants.subscription.store');

    Route::resource('plans', PlanController::class)->except(['show', 'destroy']);
    Route::post('/plans/{plan}/toggle-active', [PlanController::class, 'toggleActive'])->name('plans.toggle-active');

    Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'edit', 'update']);

    Route::prefix('billing')->name('billing.')->controller(BillingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{invoice}', 'show')->name('show');
        Route::post('/{invoice}/payments', 'recordPayment')->name('payments.store');
        Route::post('/{invoice}/mark-paid', 'markPaid')->name('mark-paid');
        Route::post('/{invoice}/void', 'void')->name('void');
    });
    Route::post('/tenants/{tenant}/billing-invoice', [BillingController::class, 'generate'])->name('tenants.billing-invoice');

    Route::get('/users', [TenantUserController::class, 'index'])->name('users.index');
    Route::post('/users/{userId}/toggle-platform-admin', [TenantUserController::class, 'togglePlatformAdmin'])
        ->name('users.toggle-platform-admin');
});
