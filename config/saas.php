<?php

/*
|--------------------------------------------------------------------------
| SaaS / multi-tenancy configuration
|--------------------------------------------------------------------------
| Single database, shared schema: every business row carries `tenant_id`
| and App\Models\Concerns\BelongsToTenant scopes queries to the current
| tenant (resolved by App\Http\Middleware\ResolveTenant).
|
| Tenant resolution order:
|   1. Subdomain of SAAS_BASE_DOMAIN   (acme.example.com → tenant "acme")
|   2. X-Tenant-Slug header            (local dev / API clients / tests)
|   3. Session `tenant_slug`           (local dev switching)
|   4. SAAS_DEFAULT_TENANT slug        (so a fresh local install just works)
*/

return [
    'base_domain' => env('SAAS_BASE_DOMAIN'),           // e.g. example.com; null = no subdomain routing yet
    'default_tenant' => env('SAAS_DEFAULT_TENANT', 'upc'),
    'tenant_header' => env('SAAS_TENANT_HEADER', 'X-Tenant-Slug'),
    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    // Subscription billing (gateway-agnostic; no real provider integrated yet).
    'billing' => [
        'due_days' => (int) env('SAAS_BILLING_DUE_DAYS', 7),     // invoice due after issue
        'grace_days' => (int) env('SAAS_BILLING_GRACE_DAYS', 7), // ERP usable while past due
        'gateway' => env('PAYMENT_GATEWAY', 'manual'),            // manual = bank transfer/cash
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),        // HMAC secret for /billing/webhook
        // Placeholder keys for a future provider (names only, no credentials):
        'gateway_key' => env('PAYMENT_GATEWAY_KEY'),
        'gateway_secret' => env('PAYMENT_GATEWAY_SECRET'),
    ],
];
