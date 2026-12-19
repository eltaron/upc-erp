<?php

namespace App\Saas;

use App\Models\ActivityLog;
use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Client;
use App\Models\Media;
use App\Models\Plan;
use App\Models\Project;
use App\Models\SignupRequest;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Sprint 24 — platform control-center aggregates. Every number here is
 * computed from real rows (no placeholders): latest subscription per
 * tenant drives MRR/package/status figures, billing payments drive
 * collected revenue, open billing invoices drive outstanding balances.
 *
 * MRR definition: monthly plan price (tenant's market) of tenants whose
 * latest subscription is `active`. Trials are not revenue yet, so they
 * contribute 0 — same definition the dashboard used before Sprint 24.
 */
class PlatformInsights
{
    /** Latest subscription per tenant, with tenant + plan (+prices). */
    public static function latestSubscriptions(): Collection
    {
        $latestIds = Subscription::query()
            ->selectRaw('MAX(id) as id')->groupBy('tenant_id')->pluck('id');

        return Subscription::with(['tenant', 'plan.prices'])
            ->whereIn('id', $latestIds)->get();
    }

    /**
     * One tenant's MRR contribution.
     *
     * @return array{amount: float, currency: string, market: string}|null
     *         null when the subscription is not active (trial/past-due/…)
     */
    public static function mrrFor(?Subscription $subscription): ?array
    {
        if (! $subscription || $subscription->status !== 'active' || ! $subscription->plan) {
            return null;
        }
        $price = $subscription->plan->priceForTenant($subscription->tenant);

        return [
            'amount' => (float) $price['amount'],
            'currency' => $price['currency'],
            'market' => $subscription->tenant?->marketCode() ?? $price['market'],
        ];
    }

    /** Everything the /platform dashboard renders. */
    public static function dashboard(): array
    {
        $latest = self::latestSubscriptions();

        // MRR grouped by market (each market bills in its own currency)
        // and, for the headline cards, by currency.
        $mrrByMarket = [];
        $mrrByCurrency = [];
        foreach ($latest as $sub) {
            $mrr = self::mrrFor($sub);
            if (! $mrr) {
                continue;
            }
            $mrrByMarket[$mrr['market']] ??= ['currency' => $mrr['currency'], 'amount' => 0.0, 'tenants' => 0];
            $mrrByMarket[$mrr['market']]['amount'] += $mrr['amount'];
            $mrrByMarket[$mrr['market']]['tenants']++;
            $mrrByCurrency[$mrr['currency']] = ($mrrByCurrency[$mrr['currency']] ?? 0) + $mrr['amount'];
        }
        ksort($mrrByMarket);
        ksort($mrrByCurrency);

        // Tenants by account type; anything outside the 4 packages
        // (null / legacy tiers like UPC itself) counts as "legacy".
        $byAccountType = array_fill_keys([...Plan::ACCOUNT_TYPES, 'legacy'], 0);
        foreach (Tenant::query()->selectRaw('account_type, COUNT(*) as c')->groupBy('account_type')->get() as $row) {
            $key = in_array($row->account_type, Plan::ACCOUNT_TYPES, true) ? $row->account_type : 'legacy';
            $byAccountType[$key] += (int) $row->c;
        }

        $openInvoices = BillingInvoice::query()->whereIn('status', ['issued', 'past_due'])->get();
        $outstandingByCurrency = [];
        $pastDueByCurrency = [];
        foreach ($openInvoices as $invoice) {
            $outstandingByCurrency[$invoice->currency] =
                ($outstandingByCurrency[$invoice->currency] ?? 0) + $invoice->balance();
            if ($invoice->status === 'past_due') {
                $pastDueByCurrency[$invoice->currency] =
                    ($pastDueByCurrency[$invoice->currency] ?? 0) + $invoice->balance();
            }
        }
        ksort($outstandingByCurrency);
        ksort($pastDueByCurrency);

        return [
            'tenantTotal' => Tenant::count(),
            'tenantCounts' => Tenant::query()->selectRaw('status, COUNT(*) as c')
                ->groupBy('status')->pluck('c', 'status'),
            'tenantsByAccountType' => $byAccountType,
            'subscriptionCounts' => $latest->countBy('status'),
            'expiredCount' => $latest->filter(
                fn ($s) => in_array($s->status, ['trial', 'active'], true) && ! $s->isUsable())->count(),
            'userTotal' => User::withoutTenantScope()->count(),
            'platformAdmins' => User::withoutTenantScope()->where('is_platform_admin', true)->count(),
            'mrrByMarket' => $mrrByMarket,
            'mrrByCurrency' => collect($mrrByCurrency),
            'revenueCollectedByCurrency' => self::collectedByCurrency(),
            'outstandingByCurrency' => $outstandingByCurrency,
            'outstandingCount' => $openInvoices->count(),
            'pastDueByCurrency' => $pastDueByCurrency,
            'pastDueCount' => $openInvoices->where('status', 'past_due')->count(),
            'pendingSignups' => SignupRequest::pending()->count(),
            'pendingQueue' => SignupRequest::pending()->with('plan')->latest()->limit(5)->get(),
            'trialsEndingSoon' => $latest
                ->filter(fn ($s) => $s->status === 'trial' && $s->trial_ends_at
                    && $s->trial_ends_at->between(now(), now()->addDays(7)))
                ->sortBy('trial_ends_at')->values(),
            'usageTotals' => [
                'users' => User::withoutTenantScope()->count(),
                'projects' => Project::withoutTenantScope()->count(),
                'units' => Unit::withoutTenantScope()->count(),
                'clients' => Client::withoutTenantScope()->count(),
                'storage_mb' => round((float) Media::withoutTenantScope()->sum('size') / 1048576, 2),
            ],
            'recentTenants' => Tenant::with('subscription.plan')->latest()->limit(8)->get(),
            'recentSubscriptions' => Subscription::with(['tenant', 'plan'])->latest()->limit(8)->get(),
            'recentActivity' => ActivityLog::withoutTenantScope()->with('user')
                ->orderByDesc('id')->limit(10)->get(),
        ];
    }

    /** Total collected revenue (billing payments) per currency. */
    public static function collectedByCurrency(): array
    {
        $rows = BillingPayment::query()
            ->selectRaw('currency, SUM(amount) as total')->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($v) => round((float) $v, 2))->all();
        ksort($rows);

        return $rows;
    }

    /** Per-tenant billing totals for the tenant detail page. */
    public static function tenantBillingTotals(Tenant $tenant): array
    {
        $collected = BillingPayment::query()->where('tenant_id', $tenant->id)
            ->selectRaw('currency, SUM(amount) as total')->groupBy('currency')
            ->pluck('total', 'currency')->map(fn ($v) => round((float) $v, 2))->all();

        $outstanding = [];
        foreach (BillingInvoice::query()->where('tenant_id', $tenant->id)
            ->whereIn('status', ['issued', 'past_due'])->get() as $invoice) {
            $outstanding[$invoice->currency] =
                ($outstanding[$invoice->currency] ?? 0) + $invoice->balance();
        }

        return ['collected' => $collected, 'outstanding' => $outstanding];
    }

    /**
     * Reports page data — real rows only, grouped in PHP so the same
     * code runs on SQLite (tests) and MySQL (production).
     */
    public static function reports(): array
    {
        // Revenue by month + currency (payment date; created_at fallback).
        $revenueByMonth = [];
        foreach (BillingPayment::query()->orderBy('id')->get(['amount', 'currency', 'paid_at', 'created_at']) as $payment) {
            $month = ($payment->paid_at ?? $payment->created_at)?->format('Y-m');
            if (! $month) {
                continue;
            }
            $revenueByMonth[$month][$payment->currency] =
                ($revenueByMonth[$month][$payment->currency] ?? 0) + (float) $payment->amount;
        }
        ksort($revenueByMonth);
        $revenueByMonth = array_slice($revenueByMonth, -12, null, true);
        foreach ($revenueByMonth as $month => $currencies) {
            ksort($currencies);
            $revenueByMonth[$month] = array_map(fn ($v) => round($v, 2), $currencies);
        }

        // Tenant growth by signup month, with running total.
        $growth = [];
        foreach (Tenant::query()->orderBy('created_at')->pluck('created_at') as $createdAt) {
            $month = $createdAt?->format('Y-m');
            if ($month) {
                $growth[$month] = ($growth[$month] ?? 0) + 1;
            }
        }
        ksort($growth);
        $cumulative = 0;
        $tenantGrowth = [];
        foreach ($growth as $month => $count) {
            $cumulative += $count;
            $tenantGrowth[] = ['month' => $month, 'new' => $count, 'total' => $cumulative];
        }

        // Package distribution from each tenant's latest subscription.
        $latest = self::latestSubscriptions();
        $packages = [];
        foreach ($latest as $sub) {
            if (! $sub->plan) {
                continue;
            }
            $id = $sub->plan->id;
            $packages[$id] ??= [
                'plan' => $sub->plan, 'tenants' => 0, 'active' => 0, 'trial' => 0, 'mrr' => [],
            ];
            $packages[$id]['tenants']++;
            if ($sub->status === 'active') {
                $packages[$id]['active']++;
            } elseif ($sub->status === 'trial') {
                $packages[$id]['trial']++;
            }
            if ($mrr = self::mrrFor($sub)) {
                $packages[$id]['mrr'][$mrr['currency']] =
                    ($packages[$id]['mrr'][$mrr['currency']] ?? 0) + $mrr['amount'];
            }
        }
        $packages = collect($packages)
            ->sortByDesc('tenants')->values()
            ->map(function ($row) {
                ksort($row['mrr']);

                return $row;
            });

        return [
            'revenueByMonth' => $revenueByMonth,
            'revenueCollectedByCurrency' => self::collectedByCurrency(),
            'tenantGrowth' => $tenantGrowth,
            'packageDistribution' => $packages,
            'tenantsWithoutSubscription' => Tenant::count() - $latest->count(),
        ];
    }
}
