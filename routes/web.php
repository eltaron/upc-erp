<?php

use App\Http\Controllers\BillingWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Area routes live in their own files (registered in bootstrap/app.php):
|   routes/site.php    → public website        (/, /about, /projects/{slug} …)
|   routes/portal.php  → client portal          (/portal/…, guard: client)
|   routes/erp.php     → staff ERP / CRM / CMS  (/erp/…,    guard: web)
| This file only holds cross-area utilities.
*/

// Switch language for any page: /lang/en?back=/projects
Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, config('upc.locales')), 404);
    session(['locale' => $locale]);

    if (request()->wantsJson()) {
        return response()->noContent()->withCookie(cookie()->forever('upc_lang', $locale));
    }

    return redirect()->to(request('back', url()->previous('/')))->withCookie(cookie()->forever('upc_lang', $locale));
})->name('lang.switch');

// Signed payment-gateway webhook (gateway-agnostic stub; HMAC verified)
Route::post('/billing/webhook', BillingWebhookController::class)->name('billing.webhook');
