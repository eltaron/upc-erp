<?php

namespace App\Models;

use App\Saas\SiteTheme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A customer company on the SaaS platform. */
class Tenant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'vat_rate' => 'decimal:2',
            'specializations' => 'array', 'role_seats' => 'array', 'site_published' => 'boolean'];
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
            // Sprint 22: package identity shown on the tenant site / ERP.
            'accountType' => $this->account_type,
            'companyType' => $this->company_type,
            'companyTypeLabel' => $this->companyTypeLabel(),
            'specializations' => array_values((array) ($this->specializations ?? [])),
            // Sprint 23: public site identity.
            'theme' => $this->siteTheme(),
            'siteUrl' => $this->siteUrl(),
            'sitePublished' => $this->isSitePublished(),
        ];
    }

    /** Chosen public-site theme slug (default by account type). */
    public function siteTheme(): string
    {
        return SiteTheme::normalize($this->theme, $this->account_type);
    }

    public function siteUrl(): string
    {
        return url('/site/'.$this->slug);
    }

    /** Public pages are live only when published and not suspended. */
    public function isSitePublished(): bool
    {
        return ! $this->isSuspended() && ($this->site_published ?? true);
    }

    /** The tenant's public profile (slug match preferred). */
    public function publicProfile(): ?Profile
    {
        return Profile::withoutTenantScope()
            ->where('tenant_id', $this->id)->where('published', true)
            ->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', [$this->slug])
            ->orderBy('id')->first();
    }

    public function isEngineerAccount(): bool
    {
        return $this->account_type === 'engineer';
    }

    /** Localized company-type label (null for engineer accounts / unset). */
    public function companyTypeLabel(): ?string
    {
        if (! $this->company_type) {
            return null;
        }
        $label = SignupRequest::COMPANY_TYPES[$this->company_type] ?? null;

        return $label ? tr($label['ar'], $label['en']) : $this->company_type;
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
