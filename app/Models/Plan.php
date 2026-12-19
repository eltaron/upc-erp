<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A SaaS pricing plan: which ERP modules it includes + usage limits. */
class Plan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'modules' => 'array',
            'limits' => 'array',
            'price_monthly' => 'decimal:2',
            'is_active' => 'boolean',
            'trial_days' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** Regional monthly prices, one row per market (SA, EG, …). */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    public function priceFor(?string $market): ?PlanPrice
    {
        if (! $market) {
            return null;
        }
        $market = strtoupper($market);

        return $this->relationLoaded('prices')
            ? $this->prices->firstWhere('market', $market)
            : $this->prices()->where('market', $market)->first();
    }

    /**
     * Resolve the monthly price for a market, with explicit fallback:
     *   1. the market's own plan_prices row
     *   2. the default market's row (flagged fallback=true)
     *   3. the legacy plans.price_monthly/currency columns
     *
     * @return array{amount: float, currency: string, market: string, fallback: bool}
     */
    public function resolvedPrice(?string $market): array
    {
        $market = strtoupper($market ?: config('saas.default_market', 'SA'));
        if ($row = $this->priceFor($market)) {
            return ['amount' => round((float) $row->price_monthly, 2),
                'currency' => strtoupper($row->currency), 'market' => $market, 'fallback' => false];
        }
        $default = strtoupper(config('saas.default_market', 'SA'));
        if ($market !== $default && ($row = $this->priceFor($default))) {
            return ['amount' => round((float) $row->price_monthly, 2),
                'currency' => strtoupper($row->currency), 'market' => $default, 'fallback' => true];
        }

        return ['amount' => round((float) $this->price_monthly, 2),
            'currency' => strtoupper($this->currency ?: config('upc.currency', 'SAR')),
            'market' => $market, 'fallback' => true];
    }

    /** Price this plan charges a given tenant (tenant's market). */
    public function priceForTenant(?Tenant $tenant): array
    {
        return $this->resolvedPrice($tenant?->marketCode());
    }

    /**
     * Module entitlement check. '*' = everything; a group grant like
     * 'crm' covers 'crm-leads' (same convention as Role::allows()).
     */
    public function allowsModule(string $module): bool
    {
        $modules = $this->modules ?? [];
        if (in_array('*', $modules, true) || in_array($module, $modules, true)) {
            return true;
        }
        foreach ($modules as $grant) {
            if (str_starts_with($module, $grant.'-')) {
                return true;
            }
        }

        return false;
    }

    public function limit(string $key): ?int
    {
        $value = ($this->limits ?? [])[$key] ?? null;

        return $value === null ? null : (int) $value;
    }
}
