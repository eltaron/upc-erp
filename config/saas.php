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

    // Dual-market pricing (approved 2026-12-19). Regional plan prices
    // live in plan_prices; a tenant's market decides which price +
    // currency its subscription invoices use. Prices are before VAT.
    'default_market' => env('SAAS_DEFAULT_MARKET', 'SA'),
    'markets' => [
        'SA' => ['name' => 'Saudi Arabia', 'name_ar' => 'السعودية', 'currency' => 'SAR',
            'vat_rate' => 15, 'timezone' => 'Asia/Riyadh'],
        'EG' => ['name' => 'Egypt', 'name_ar' => 'مصر', 'currency' => 'EGP',
            'vat_rate' => 14, 'timezone' => 'Africa/Cairo'],
    ],

    // WhatsApp + Telegram messaging (Sprint 18); empty credentials = stub
    'messaging' => [
        'whatsapp' => [
            'token' => env('WHATSAPP_TOKEN'),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'template_lang' => env('WHATSAPP_TEMPLATE_LANG', 'ar'),
            'webhook_verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
            // Approved template names per internal template key (optional)
            'templates' => [
                'installment_reminder' => env('WHATSAPP_TPL_INSTALLMENT_REMINDER'),
                'installment_overdue' => env('WHATSAPP_TPL_INSTALLMENT_OVERDUE'),
            ],
        ],
        'telegram' => [
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        ],
    ],

    // Arabic AI assistant (Sprint 17): rule-based offline by default;
    // set AI_API_KEY for an OpenAI-compatible LLM rephrasing layer.
    'ai' => [
        'api_key' => env('AI_API_KEY'),
        'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
    ],

    // E-invoicing seller identity (Sprint 15) — set per taxpayer before
    // real ZATCA/ETA submission; empty VAT/tax id = documents are drafts.
    'einvoice' => [
        'seller_name' => env('EINVOICE_SELLER_NAME'),
        'seller_vat' => env('EINVOICE_SELLER_VAT'),       // ZATCA VAT number
        'seller_tax_id' => env('EINVOICE_SELLER_TAX_ID'), // ETA registration number
        'seller_street' => env('EINVOICE_SELLER_STREET', ''),
        'seller_city' => env('EINVOICE_SELLER_CITY', ''),
        'seller_postal' => env('EINVOICE_SELLER_POSTAL', ''),
        'activity_code' => env('EINVOICE_ACTIVITY_CODE', '6201'),
        'vat_rate' => env('EINVOICE_VAT_RATE'),
        'gateway' => env('EINVOICE_GATEWAY', 'sandbox'),  // sandbox = simulated authority
    ],

    // OCR pipeline (Sprint 14): auto = tesseract when installed, else stub
    'ocr' => [
        'driver' => env('OCR_DRIVER', 'auto'),
        'tesseract_binary' => env('TESSERACT_BINARY'),
        'languages' => env('OCR_LANGUAGES', 'ara+eng'),
    ],

    // Equipment GPS device ingestion key (Sprint 13); empty = device endpoint disabled
    'equipment' => ['gps_key' => env('EQUIPMENT_GPS_KEY')],

    // After-sales maintenance SLA hours by priority (Sprint 12)
    'maintenance' => ['sla_hours' => ['urgent' => 4, 'high' => 24, 'normal' => 72, 'low' => 168]],

    // Online unit booking (Sprint 11)
    'booking' => [
        'hold_hours' => (int) env('BOOKING_HOLD_HOURS', 48),          // unpaid deposit hold
        'reservation_days' => (int) env('BOOKING_RESERVATION_DAYS', 14),
    ],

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
