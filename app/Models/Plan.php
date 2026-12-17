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
