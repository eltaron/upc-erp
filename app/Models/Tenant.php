<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A customer company on the SaaS platform. */
class Tenant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'vat_rate' => 'decimal:2'];
    }

    /** Branding shown in ERP/portal/site boot data. */
    public function branding(): array
    {
        return [
            'name' => $this->display_name ?: $this->name,
            'slug' => $this->slug,
            'logo' => $this->logo_path,
            'primaryColor' => $this->primary_color,
            'currency' => $this->currency ?: config('upc.currency', 'SAR'),
            'vatRate' => (float) ($this->vat_rate ?? config('upc.vat_rate', 15)),
            'timezone' => $this->timezone ?: config('app.timezone'),
            'locale' => $this->locale ?: 'ar',
        ];
    }

    public function billingInvoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function tenantSettings(): HasMany
    {
        return $this->hasMany(TenantSetting::class);
    }

    public function numberingSequences(): HasMany
    {
        return $this->hasMany(NumberingSequence::class);
    }

    /** Tenant's pricing market code (SA/EG); inferred from currency if unset. */
    public function marketCode(): string
    {
        if (! empty($this->market)) {
            return strtoupper($this->market);
        }
        foreach (config('saas.markets', []) as $code => $market) {
            if (strtoupper($this->currency ?? '') === strtoupper($market['currency'] ?? '')) {
                return strtoupper($code);
            }
        }

        return strtoupper(config('saas.default_market', 'SA'));
    }

    public function marketConfig(): array
    {
        return config('saas.markets.'.$this->marketCode(), []);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** Latest subscription (trial/active/past_due/cancelled). */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function plan(): ?Plan
    {
        return $this->subscription?->plan;
    }

    /**
     * Is an ERP module included in this tenant's plan?
     * No subscription / no plan = everything allowed (legacy local install),
     * so existing single-company use never breaks.
     */
    public function entitledTo(string $module): bool
    {
        $subscription = $this->subscription;
        if (! $subscription || ! $subscription->plan) {
            return true;
        }
        if (! $subscription->isUsable()) {
            return false;
        }

        return $subscription->plan->allowsModule($module);
    }
}
