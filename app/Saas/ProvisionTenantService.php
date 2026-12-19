<?php

namespace App\Saas;

use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Shared tenant onboarding used by both the artisan command
 * (saas:provision-tenant) and the Platform Admin UI, so the two
 * paths can never drift apart.
 */
class ProvisionTenantService
{
    /**
     * @return array{tenant: Tenant, admin: User, password: string, generated_password: bool}
     */
    public function provision(
        string $name,
        string $slug,
        Plan $plan,
        ?string $adminEmail = null,
        ?string $adminName = null,
        ?string $adminPassword = null,
        ?string $market = null,
    ): array {
        $market = strtoupper($market ?: config('saas.default_market', 'SA'));
        $marketConfig = config("saas.markets.{$market}");
        if (! $marketConfig) {
            throw new InvalidArgumentException("Unknown market [{$market}].");
        }
        $slug = Str::slug($slug);
        if ($slug === '' || Tenant::where('slug', $slug)->exists()) {
            throw new InvalidArgumentException("Tenant [$slug] already exists or is invalid.");
        }

        // Provisioning creates one admin user — the plan must allow at least one.
        $userLimit = $plan->limit('users');
        if ($userLimit !== null && $userLimit >= 0 && $userLimit < 1) {
            throw new InvalidArgumentException('Plan user quota does not allow provisioning an admin user.');
        }

        $adminEmail = $adminEmail ?: "admin@{$slug}.example";
        $generated = ! $adminPassword;
        $adminPassword = $adminPassword ?: Str::password(14);
        $trialDays = (int) ($plan->trial_days ?? config('saas.trial_days', 14));

        return DB::transaction(function () use ($name, $slug, $plan, $adminEmail, $adminName, $adminPassword, $generated, $trialDays, $market, $marketConfig) {
            $tenant = Tenant::create([
                'name' => $name,
                'display_name' => $name,
                'slug' => $slug,
                'status' => 'active',
                'market' => $market,
                'currency' => $marketConfig['currency'],
                'vat_rate' => $marketConfig['vat_rate'],
                'timezone' => $marketConfig['timezone'],
            ]);

            Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'trial',
                'trial_ends_at' => now()->addDays($trialDays),
                'current_period_start' => now(),
                'current_period_end' => now()->addDays($trialDays),
            ]);

            // Copy role templates from tenant #1 (or shared roles).
            $templates = Role::withoutTenantScope()
                ->where(fn ($q) => $q->whereNull('tenant_id')
                    ->orWhere('tenant_id', Tenant::where('slug', config('saas.default_tenant'))->value('id')))
                ->get();

            $adminRole = null;
            foreach ($templates as $template) {
                $role = Role::withoutTenantScope()->create([
                    'tenant_id' => $tenant->id,
                    'slug' => $template->slug,
                    'name' => $template->getTranslations('name'),
                    'modules' => $template->modules,
                ]);
                if ($template->slug === 'admin') {
                    $adminRole = $role;
                }
            }
            $adminRole ??= Role::withoutTenantScope()->create([
                'tenant_id' => $tenant->id, 'slug' => 'admin',
                'name' => ['ar' => 'مدير النظام', 'en' => 'Administrator'], 'modules' => ['*'],
            ]);

            $admin = User::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'name' => $adminName ?: $name.' Admin',
                'email' => $adminEmail,
                'password' => $adminPassword,
                'status' => 'active',
                'role_id' => $adminRole->id,
                'is_platform_admin' => false,
            ]);

            return [
                'tenant' => $tenant,
                'admin' => $admin,
                'password' => $adminPassword,
                'generated_password' => $generated,
            ];
        });
    }
}
