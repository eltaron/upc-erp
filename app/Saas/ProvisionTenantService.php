<?php

namespace App\Saas;

use App\Models\Plan;
use App\Models\Profile;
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
     * @param  string|null  $adminPasswordHash  pre-hashed password (signup approval);
     *                                          takes precedence over $adminPassword and
     *                                          is never returned to the caller
     * @param  array  $tenantAttributes  extra tenant columns (account_type,
     *                                   company_type, specializations, role_seats)
     * @return array{tenant: Tenant, admin: User, password: ?string, generated_password: bool}
     */
    public function provision(
        string $name,
        string $slug,
        Plan $plan,
        ?string $adminEmail = null,
        ?string $adminName = null,
        ?string $adminPassword = null,
        ?string $market = null,
        ?string $adminPasswordHash = null,
        array $tenantAttributes = [],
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
        $generated = ! $adminPassword && ! $adminPasswordHash;
        // A pre-hashed password is stored as-is (the User 'hashed' cast
        // leaves already-hashed values untouched) and never echoed back.
        $storedPassword = $adminPasswordHash ?: ($adminPassword ?: Str::password(14));
        $returnedPassword = $adminPasswordHash ? null : $storedPassword;
        $trialDays = (int) ($plan->trial_days ?? config('saas.trial_days', 14));

        return DB::transaction(function () use ($name, $slug, $plan, $adminEmail, $adminName, $storedPassword, $returnedPassword, $generated, $trialDays, $market, $marketConfig, $tenantAttributes) {
            // Sprint 23: default public-site theme by account type
            // (engineer → eng-nour, company → upc) unless explicitly set.
            $accountType = $tenantAttributes['account_type'] ?? $plan->account_type;
            $tenantAttributes['account_type'] ??= $accountType;
            $tenantAttributes['theme'] = SiteTheme::normalize(
                $tenantAttributes['theme'] ?? null, $accountType);
            $tenantAttributes['site_published'] ??= true;

            $tenant = Tenant::create($tenantAttributes + [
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
                'password' => $storedPassword,
                'status' => 'active',
                'role_id' => $adminRole->id,
                'is_platform_admin' => false,
            ]);

            // Sprint 23: every account gets themed public pages from day
            // one (/site/{slug} + /profile/{slug}); slug is globally unique
            // for profiles, so only claim it when free.
            if (! Profile::withoutTenantScope()->where('slug', $slug)->exists()) {
                Profile::withoutTenantScope()->create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $admin->id,
                    'type' => $accountType === 'engineer' ? 'engineer' : 'company',
                    'slug' => $slug,
                    'name' => $name,
                    'headline' => Plan::ACCOUNT_TYPE_LABELS[$accountType]['ar'] ?? null,
                    'email' => $adminEmail,
                    'theme' => $tenant->theme,
                    'published' => true,
                ]);
            }

            return [
                'tenant' => $tenant,
                'admin' => $admin,
                'password' => $returnedPassword,
                'generated_password' => $generated,
            ];
        });
    }
}
