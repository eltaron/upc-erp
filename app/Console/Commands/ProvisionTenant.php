<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Saas\ProvisionTenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Onboard a new customer company (shared logic: ProvisionTenantService,
 * also used by Platform Admin):
 *   php artisan saas:provision-tenant "Acme Contracting" acme \
 *       --admin-email=owner@acme.example --plan=pro
 */
class ProvisionTenant extends Command
{
    protected $signature = 'saas:provision-tenant
        {name : Company name}
        {slug : Subdomain slug (lowercase, unique)}
        {--admin-email= : Tenant admin email}
        {--admin-name= : Tenant admin name}
        {--admin-password= : Tenant admin password (generated if omitted)}
        {--plan=basic : Plan slug (basic|pro|enterprise)}
        {--market= : Pricing market code (SA|EG), default SA}';

    protected $description = 'Provision a new SaaS tenant with roles, trial subscription and admin user';

    public function handle(ProvisionTenantService $service): int
    {
        $slug = Str::slug($this->argument('slug'));
        $plan = Plan::where('slug', $this->option('plan'))->first();
        if (! $plan) {
            $this->error("Plan [{$this->option('plan')}] not found — run php artisan db:seed --class=SaasSeeder first.");

            return self::FAILURE;
        }

        try {
            $result = $service->provision(
                $this->argument('name'), $slug, $plan,
                $this->option('admin-email') ?: null,
                $this->option('admin-name') ?: null,
                $this->option('admin-password') ?: null,
                $this->option('market') ?: null,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $tenant = $result['tenant'];
        $this->info("Tenant [{$tenant->slug}] provisioned on plan [{$plan->slug}] (trial ".($plan->trial_days ?? config('saas.trial_days', 14)).' days).');
        $this->line("Admin login: {$result['admin']->email}");
        if ($result['generated_password']) {
            $this->warn("Admin password (shown once): {$result['password']}");
        }
        $this->line('Local access: send header X-Tenant-Slug: '.$tenant->slug
            .' or set SAAS_BASE_DOMAIN and use '.$tenant->slug.'.<base-domain>');

        return self::SUCCESS;
    }
}
