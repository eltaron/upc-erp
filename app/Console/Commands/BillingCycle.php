<?php

namespace App\Console\Commands;

use App\Saas\BillingService;
use Illuminate\Console\Command;

/** Daily subscription billing cycle: trial conversion, renewals, past-due marking. */
class BillingCycle extends Command
{
    protected $signature = 'saas:billing-cycle';

    protected $description = 'Run the SaaS billing cycle (trial conversion, renewals, past-due marking)';

    public function handle(): int
    {
        $counts = BillingService::runCycle();
        $this->info("Billing cycle done: {$counts['trials_converted']} trial(s) converted, {$counts['renewals']} renewal invoice(s), {$counts['past_due']} invoice(s) marked past due.");

        return self::SUCCESS;
    }
}
