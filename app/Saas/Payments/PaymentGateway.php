<?php

namespace App\Saas\Payments;

use App\Models\BillingInvoice;

/**
 * Gateway-agnostic payment contract. No real provider is integrated yet
 * (Ahmed has not chosen one); ManualGateway is the shipped implementation
 * and a real provider only needs to implement this interface + webhook
 * verification. Config placeholders live in config/saas.php (env names only).
 */
interface PaymentGateway
{
    public function name(): string;

    /** Start a hosted checkout for an invoice; returns redirect URL or null for manual. */
    public function checkoutUrl(BillingInvoice $invoice): ?string;

    /** Verify a webhook signature against the raw payload. */
    public function verifyWebhook(string $payload, ?string $signature): bool;
}
