<?php

namespace App\Jobs;

use App\Saas\BillingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Queued wrapper around the SaaS billing cycle (trial conversion, renewals,
 * past-due marking). Scheduled daily; runs on the configured queue connection
 * (database by default, Redis when available). The `saas:billing-cycle`
 * artisan command remains for manual runs.
 */
class RunBillingCycle implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function handle(): void
    {
        BillingService::runCycle();
    }
}
