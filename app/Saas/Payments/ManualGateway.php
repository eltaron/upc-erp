<?php

namespace App\Saas\Payments;

use App\Models\BillingInvoice;

/**
 * Manual/bank-transfer gateway: no hosted checkout (tenant pays by transfer
 * and platform/tenant admin records the payment). Webhooks are verified with
 * an HMAC-SHA256 shared secret when one is configured, so a future provider
 * (or an internal integration) can post signed events to the same endpoint.
 */
class ManualGateway implements PaymentGateway
{
    public function name(): string
    {
        return (string) config('saas.billing.gateway', 'manual');
    }

    public function checkoutUrl(BillingInvoice $invoice): ?string
    {
        return null; // pay by bank transfer / cash; recorded manually
    }

    public function verifyWebhook(string $payload, ?string $signature): bool
    {
        $secret = (string) config('saas.billing.webhook_secret', '');
        if ($secret === '') {
            return false; // no secret configured = webhooks not accepted as verified
        }
        if (! $signature) {
            return false;
        }
        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }
}
