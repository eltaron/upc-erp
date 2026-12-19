<?php

namespace App\Saas;

use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Subscription billing (gateway-agnostic).
 *
 * Invoicing policy (documented choice): full-period invoicing, no proration.
 *  - Trial subscription  → draft invoice for the plan price, due at trial end.
 *  - Active subscription → issued invoice, due after config due_days.
 *  - Plan change         → new subscription + full-period invoice for new plan.
 *  - Renewal (command)   → next-period invoice + period extended by a month.
 * Past-due: issued invoices past due_date become past_due and the
 * subscription follows, with a grace window (config grace_days) during
 * which the ERP stays usable; after grace, entitlement checks block.
 * Paying the last open past-due invoice restores the subscription.
 */
class BillingService
{
    public static function dueDays(): int
    {
        return (int) config('saas.billing.due_days', 7);
    }

    public static function graceDays(): int
    {
        return (int) config('saas.billing.grace_days', 7);
    }

    /** Invoice for a subscription's current period (idempotent per period+plan). */
    public static function invoiceForSubscription(Subscription $subscription, string $reason = 'subscription'): ?BillingInvoice
    {
        $plan = $subscription->plan;
        $tenant = $subscription->tenant;
        if (! $plan || ! $tenant) {
            return null;
        }

        $periodStart = $subscription->current_period_start?->toDateString() ?? now()->toDateString();
        $existing = BillingInvoice::where('subscription_id', $subscription->id)
            ->where('plan_id', $plan->id)
            ->whereDate('period_start', $periodStart)
            ->where('status', '!=', 'void')
            ->first();
        if ($existing) {
            return $existing;
        }

        return self::createInvoice($tenant, $subscription, $reason);
    }

    public static function createInvoice(Tenant $tenant, Subscription $subscription, string $reason = 'subscription', ?Carbon $periodStart = null, ?Carbon $periodEnd = null): BillingInvoice
    {
        $plan = $subscription->plan;
        // Dual-market pricing: bill the tenant's market price/currency
        // (SA→SAR, EG→EGP), falling back per Plan::resolvedPrice().
        $price = $plan->priceForTenant($tenant);
        $amount = $price['amount'];
        $taxRate = (float) ($tenant->vat_rate ?? config('upc.vat_rate', 15));
        $tax = round($amount * $taxRate / 100, 2);
        $isTrial = $subscription->status === 'trial';
        $periodStart ??= $subscription->current_period_start ?? now();
        $periodEnd ??= $subscription->current_period_end ?? $periodStart->copy()->addMonth();
        $due = $isTrial && $subscription->trial_ends_at
            ? $subscription->trial_ends_at->copy()
            : now()->addDays(self::dueDays());

        return BillingInvoice::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'number' => DocumentNumbering::next($tenant, 'billing_invoice'),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'amount' => $amount,
            'tax_rate' => $taxRate,
            'tax_amount' => $tax,
            'total' => round($amount + $tax, 2),
            'amount_paid' => 0,
            'currency' => $price['currency'],
            'status' => $isTrial ? 'draft' : 'issued',
            'due_date' => $due->toDateString(),
            'issued_at' => $isTrial ? null : now(),
            'meta' => ['reason' => $reason, 'proration' => 'none-full-period',
                'market' => $tenant->marketCode(), 'price_market' => $price['market'],
                'price_fallback' => $price['fallback']],
        ]);
    }

    /**
     * Record a (possibly partial) payment; transitions issued/past_due → paid
     * when the balance reaches zero and restores a past-due subscription.
     */
    public static function recordPayment(BillingInvoice $invoice, float $amount, string $method = 'manual', ?string $reference = null, ?User $recordedBy = null): BillingPayment
    {
        if ($invoice->status === 'void') {
            throw new InvalidArgumentException('Cannot pay a void invoice.');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }
        if ($amount > $invoice->balance() + 0.001) {
            throw new InvalidArgumentException('Payment exceeds the invoice balance.');
        }

        return DB::transaction(function () use ($invoice, $amount, $method, $reference, $recordedBy) {
            $payment = BillingPayment::create([
                'billing_invoice_id' => $invoice->id,
                'tenant_id' => $invoice->tenant_id,
                'amount' => round($amount, 2),
                'currency' => $invoice->currency,
                'method' => in_array($method, BillingPayment::METHODS, true) ? $method : 'manual',
                'reference' => $reference,
                'recorded_by' => $recordedBy?->id,
                'paid_at' => now(),
            ]);

            $invoice->amount_paid = round((float) $invoice->amount_paid + $amount, 2);
            if ($invoice->balance() <= 0.001) {
                $invoice->status = 'paid';
                $invoice->paid_at = now();
                $invoice->issued_at ??= now();
            } elseif ($invoice->status === 'draft') {
                $invoice->status = 'issued';
                $invoice->issued_at = now();
            }
            $invoice->save();

            if ($invoice->status === 'paid') {
                self::restoreSubscriptionIfClear($invoice->tenant_id);
            }

            return $payment;
        });
    }

    public static function voidInvoice(BillingInvoice $invoice): BillingInvoice
    {
        if ($invoice->status === 'paid') {
            throw new InvalidArgumentException('Cannot void a paid invoice.');
        }
        $invoice->update(['status' => 'void']);
        self::restoreSubscriptionIfClear($invoice->tenant_id);

        return $invoice;
    }

    /** If no open past-due invoices remain, a past-due subscription goes active again. */
    public static function restoreSubscriptionIfClear(int $tenantId): void
    {
        $tenant = Tenant::find($tenantId);
        $subscription = $tenant?->subscription;
        if (! $subscription || $subscription->status !== 'past_due') {
            return;
        }
        $stillPastDue = BillingInvoice::where('tenant_id', $tenantId)->where('status', 'past_due')->exists();
        if ($stillPastDue) {
            return;
        }
        $meta = $subscription->meta ?? [];
        unset($meta['grace_until']);
        $updates = ['status' => 'active', 'meta' => $meta];
        if ($subscription->current_period_end && $subscription->current_period_end->isPast()) {
            $updates['current_period_start'] = now();
            $updates['current_period_end'] = now()->addMonth();
        }
        $subscription->update($updates);
    }

    /**
     * Daily billing cycle (artisan saas:billing-cycle):
     *  1. trial ended → issue the draft invoice, subscription past_due + grace
     *  2. active period ended → renewal invoice + extend period a month
     *  3. issued invoices past due → past_due (+ subscription past_due + grace)
     * Returns counts for console/reporting.
     */
    public static function runCycle(): array
    {
        $counts = ['trials_converted' => 0, 'renewals' => 0, 'past_due' => 0];

        // 1) Trials that ended: issue draft invoice, start grace.
        Subscription::with(['tenant', 'plan'])->where('status', 'trial')
            ->whereNotNull('trial_ends_at')->where('trial_ends_at', '<=', now())
            ->each(function (Subscription $sub) use (&$counts) {
                $invoice = self::invoiceForSubscription($sub, 'trial-conversion');
                if ($invoice && $invoice->status === 'draft') {
                    $invoice->update(['status' => 'issued', 'issued_at' => now(),
                        'due_date' => now()->addDays(self::dueDays())->toDateString()]);
                }
                self::markSubscriptionPastDue($sub, now()->addDays(self::dueDays() + self::graceDays()));
                $counts['trials_converted']++;
            });

        // 2) Active subscriptions whose period ended: renew.
        Subscription::with(['tenant', 'plan'])->where('status', 'active')
            ->whereNotNull('current_period_end')->where('current_period_end', '<=', now())
            ->each(function (Subscription $sub) use (&$counts) {
                // Only renew the tenant's latest subscription.
                if ($sub->tenant?->subscription?->id !== $sub->id) {
                    return;
                }
                $start = $sub->current_period_end->copy();
                $end = $start->copy()->addMonth();
                $sub->update(['current_period_start' => $start, 'current_period_end' => $end]);
                self::createInvoice($sub->tenant, $sub->fresh(), 'renewal', $start, $end);
                $counts['renewals']++;
            });

        // 3) Overdue issued invoices.
        BillingInvoice::where('status', 'issued')->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->each(function (BillingInvoice $invoice) use (&$counts) {
                $invoice->update(['status' => 'past_due']);
                $sub = $invoice->tenant?->subscription;
                if ($sub && $sub->status !== 'cancelled') {
                    self::markSubscriptionPastDue($sub, $invoice->due_date->copy()->addDays(self::graceDays()));
                }
                $counts['past_due']++;
            });

        return $counts;
    }

    private static function markSubscriptionPastDue(Subscription $subscription, Carbon $graceUntil): void
    {
        $meta = $subscription->meta ?? [];
        $existing = isset($meta['grace_until']) ? Carbon::parse($meta['grace_until']) : null;
        if (! $existing || $graceUntil->gt($existing)) {
            $meta['grace_until'] = $graceUntil->toDateTimeString();
        }
        $subscription->update(['status' => 'past_due', 'meta' => $meta]);
    }
}
