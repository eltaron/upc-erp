<?php

namespace App\Http\Controllers;

use App\Models\BillingEvent;
use App\Models\BillingInvoice;
use App\Saas\BillingService;
use App\Saas\Payments\ManualGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Signed payment webhook stub (gateway-agnostic). Verifies HMAC-SHA256
 * against PAYMENT_WEBHOOK_SECRET when configured, stores every event
 * idempotently (provider + event_id), and applies verified
 * `payment.succeeded` events ({invoice_number, amount, reference})
 * as gateway payments. No real provider is integrated yet.
 */
class BillingWebhookController extends Controller
{
    public function __invoke(Request $request, ManualGateway $gateway): JsonResponse
    {
        $payload = $request->getContent();
        $data = json_decode($payload, true) ?: [];
        $signature = $request->header('X-Billing-Signature') ?: $request->header('X-Signature');
        $valid = $gateway->verifyWebhook($payload, $signature);

        $eventId = $data['id'] ?? $data['event_id'] ?? null;
        $event = BillingEvent::firstOrCreate(
            ['provider' => $gateway->name(), 'event_id' => $eventId],
            ['type' => $data['type'] ?? null, 'payload' => $data, 'signature_valid' => $valid],
        );
        if (! $event->wasRecentlyCreated && $event->processed_at) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }
        if (! $valid) {
            return response()->json(['ok' => false, 'error' => 'invalid signature'], 401);
        }

        if (($data['type'] ?? null) === 'payment.succeeded' && ! empty($data['invoice_number'])) {
            $invoice = BillingInvoice::where('number', $data['invoice_number'])
                ->when(! empty($data['tenant_id']), fn ($q) => $q->where('tenant_id', $data['tenant_id']))
                ->first();
            if ($invoice && $invoice->balance() > 0) {
                $amount = min((float) ($data['amount'] ?? $invoice->balance()), $invoice->balance());
                if ($amount > 0) {
                    BillingService::recordPayment($invoice, $amount, 'gateway', $data['reference'] ?? $eventId);
                }
            }
        }
        $event->update(['processed_at' => now(), 'signature_valid' => true]);

        return response()->json(['ok' => true]);
    }
}
