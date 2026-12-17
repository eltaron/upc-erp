<?php

namespace App\Models\Concerns;

use Illuminate\Validation\ValidationException;

/** Currency column: defaults from the tenant's currency (config fallback), validated ISO-4217. */
trait HasCurrency
{
    public static function bootHasCurrency(): void
    {
        static::saving(function ($model) {
            $currency = strtoupper(trim((string) ($model->currency ?? '')));
            if ($currency === '') {
                $tenant = \App\Models\Tenant::find($model->tenant_id ?? app(\App\Saas\TenantContext::class)->id());
                $currency = strtoupper((string) ($tenant?->currency ?: config('upc.currency', 'SAR')));
            }
            if (! preg_match('/^[A-Z]{3}$/', $currency)) {
                throw ValidationException::withMessages([
                    'currency' => tr('رمز العملة غير صالح (ISO مثل SAR أو EGP)', 'Invalid currency code (ISO, e.g. SAR or EGP)'),
                ]);
            }
            $model->currency = $currency;
        });
    }
}
