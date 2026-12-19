<?php

namespace App\Providers;

use App\Saas\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sprint 16: auto-post source documents to the ledger. Only inside
        // a tenant-resolved request (never during seeding/console), and
        // accounting failures must never break the source document flow.
        $autoPost = function (string $method) {
            return function ($model) use ($method) {
                if (! app(TenantContext::class)->id()) {
                    return;
                }
                try {
                    app(\App\Accounting\AccountingService::class)->$method($model);
                } catch (\Throwable $e) {
                    report($e);
                }
            };
        };
        \App\Models\Invoice::created($autoPost('postInvoice'));
        \App\Models\Payment::created($autoPost('postPayment'));
        \App\Models\Expense::created($autoPost('postExpense'));
        \App\Models\Expense::updated($autoPost('postExpense'));
        \App\Models\PayrollRun::updated($autoPost('postPayroll'));
    }
}
