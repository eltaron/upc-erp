<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Latest subscription per tenant (history rows stay untouched).
        $latestIds = Subscription::query()
            ->selectRaw('MAX(id) as id')->groupBy('tenant_id')->pluck('id');
        $latest = Subscription::with(['tenant', 'plan'])->whereIn('id', $latestIds)->get();

        $mrrByCurrency = $latest->where('status', 'active')
            ->groupBy(fn ($s) => $s->plan?->priceForTenant($s->tenant)['currency'] ?? 'SAR')
            ->map(fn ($rows) => $rows->sum(fn ($s) => $s->plan?->priceForTenant($s->tenant)['amount'] ?? 0));

        return view('platform.dashboard', [
            'tenantCounts' => Tenant::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'tenantTotal' => Tenant::count(),
            'subscriptionCounts' => $latest->countBy('status'),
            'expiredCount' => $latest->filter(fn ($s) => in_array($s->status, ['trial', 'active'], true) && ! $s->isUsable())->count(),
            'userTotal' => User::withoutTenantScope()->count(),
            'platformAdmins' => User::withoutTenantScope()->where('is_platform_admin', true)->count(),
            'mrrByCurrency' => $mrrByCurrency,
            'recentTenants' => Tenant::with('subscription.plan')->latest()->limit(8)->get(),
            'recentSubscriptions' => Subscription::with(['tenant', 'plan'])->latest()->limit(8)->get(),
        ]);
    }
}
