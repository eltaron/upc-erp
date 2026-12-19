@extends('platform.layout')
@section('title', tr('لوحة المنصة', 'Platform Dashboard'))
@section('content')
<div class="stat-grid">
  <div class="stat-card"><b>{{ $tenantTotal }}</b><span>{{ tr('شركة', 'Tenants') }} ({{ $tenantCounts['active'] ?? 0 }} {{ tr('نشطة', 'active') }} · {{ $tenantCounts['suspended'] ?? 0 }} {{ tr('موقوفة', 'suspended') }})</span></div>
  <div class="stat-card"><b>{{ $subscriptionCounts['active'] ?? 0 }}</b><span>{{ tr('اشتراك نشط', 'Active subscriptions') }}</span></div>
  <div class="stat-card"><b>{{ $subscriptionCounts['trial'] ?? 0 }}</b><span>{{ tr('فترة تجريبية', 'On trial') }}</span></div>
  <div class="stat-card"><b>{{ $expiredCount }}</b><span>{{ tr('منتهي الصلاحية', 'Expired') }}</span></div>
  <div class="stat-card"><b>{{ $userTotal }}</b><span>{{ tr('مستخدم', 'Users') }} ({{ $platformAdmins }} {{ tr('مدير منصة', 'platform admins') }})</span></div>
  @forelse ($mrrByCurrency as $currency => $mrr)
    <div class="stat-card"><b>{{ number_format($mrr, 0) }} {{ $currency }}</b><span>MRR</span></div>
  @empty
    <div class="stat-card"><b>0</b><span>MRR</span></div>
  @endforelse
</div>

<div class="row g-3">
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('أحدث الشركات', 'Recent tenants') }}</h3><a class="bt sm" href="{{ route('platform.tenants.create') }}">{{ tr('شركة جديدة', 'New tenant') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('الشركة', 'Tenant') }}</th><th>{{ tr('الخطة', 'Plan') }}</th><th>{{ tr('الحالة', 'Status') }}</th></tr></thead><tbody>
    @forelse ($recentTenants as $tenant)
      <tr><td><a href="{{ route('platform.tenants.show', $tenant) }}">{{ $tenant->name }}</a><br><small class="muted" dir="ltr">{{ $tenant->slug }}</small></td>
      <td>{{ $tenant->subscription?->plan?->name ?? '—' }}</td>
      <td><span class="badge-soft {{ $tenant->status === 'active' ? 'badge-ok' : 'badge-bad' }}">{{ $tenant->status }}</span></td></tr>
    @empty<tr><td colspan="3" class="muted">{{ tr('لا توجد شركات بعد', 'No tenants yet') }}</td></tr>@endforelse
    </tbody></table></div></div></div>

  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('أحدث الاشتراكات', 'Recent subscriptions') }}</h3><a class="bt gh sm" href="{{ route('platform.subscriptions.index') }}">{{ tr('عرض الكل', 'View all') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('الشركة', 'Tenant') }}</th><th>{{ tr('الخطة', 'Plan') }}</th><th>{{ tr('الحالة', 'Status') }}</th><th>{{ tr('ينتهي', 'Ends') }}</th></tr></thead><tbody>
    @forelse ($recentSubscriptions as $sub)
      <tr><td>{{ $sub->tenant?->name }}</td><td>{{ $sub->plan?->name }}</td><td><span class="badge-soft">{{ $sub->status }}</span></td>
      <td>{{ ($sub->current_period_end ?? $sub->trial_ends_at)?->format('Y-m-d') ?? '—' }}</td></tr>
    @empty<tr><td colspan="4" class="muted">{{ tr('لا توجد اشتراكات بعد', 'No subscriptions yet') }}</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@endsection
