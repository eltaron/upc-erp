@extends('platform.layout')
@section('title', tr('لوحة المنصة', 'Platform Dashboard'))
@section('content')
@php
  $accountTypeLabel = fn ($type) => $type === 'legacy'
    ? tr('قديم / بدون باقة حساب', 'Legacy / no account package')
    : tr(\App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['ar'] ?? $type,
         \App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['en'] ?? $type);
  $money = fn ($amount, $currency) => number_format((float) $amount, 0).' '.$currency;
@endphp

{{-- Quick links to every platform section --}}
<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="bt gh sm" href="{{ route('platform.signup-requests.index', ['status' => 'pending']) }}"><i class="fa-solid fa-user-plus"></i> {{ tr('طلبات التسجيل', 'Signup requests') }}@if($pendingSignups) <span class="badge-soft badge-warn">{{ $pendingSignups }}</span>@endif</a>
  <a class="bt gh sm" href="{{ route('platform.tenants.index') }}"><i class="fa-solid fa-building"></i> {{ tr('الشركات', 'Tenants') }}</a>
  <a class="bt gh sm" href="{{ route('platform.plans.index') }}"><i class="fa-solid fa-layer-group"></i> {{ tr('الخطط والباقات', 'Plans & packages') }}</a>
  <a class="bt gh sm" href="{{ route('platform.subscriptions.index') }}"><i class="fa-solid fa-credit-card"></i> {{ tr('الاشتراكات', 'Subscriptions') }}</a>
  <a class="bt gh sm" href="{{ route('platform.billing.index') }}"><i class="fa-solid fa-file-invoice-dollar"></i> {{ tr('الفوترة', 'Billing') }}</a>
  <a class="bt gh sm" href="{{ route('platform.users.index') }}"><i class="fa-solid fa-users-gear"></i> {{ tr('المستخدمون', 'Users') }}</a>
  <a class="bt gh sm" href="{{ route('platform.reports.index') }}"><i class="fa-solid fa-chart-line"></i> {{ tr('التقارير', 'Reports') }}</a>
  <a class="bt sm" href="{{ route('platform.tenants.create') }}"><i class="fa-solid fa-plus"></i> {{ tr('شركة جديدة', 'New tenant') }}</a>
</div>

<div class="stat-grid">
  <div class="stat-card"><b>{{ $tenantTotal }}</b><span>{{ tr('حساب / شركة', 'Tenants') }} ({{ $tenantCounts['active'] ?? 0 }} {{ tr('نشطة', 'active') }} · {{ $tenantCounts['suspended'] ?? 0 }} {{ tr('موقوفة', 'suspended') }})</span></div>
  <div class="stat-card"><b>{{ $pendingSignups }}</b><span>{{ tr('طلب تسجيل قيد المراجعة', 'Pending signup requests') }}</span></div>
  <div class="stat-card"><b>{{ $subscriptionCounts['active'] ?? 0 }}</b><span>{{ tr('اشتراك نشط', 'Active subscriptions') }}</span></div>
  <div class="stat-card"><b>{{ $subscriptionCounts['trial'] ?? 0 }}</b><span>{{ tr('فترة تجريبية', 'On trial') }} ({{ $trialsEndingSoon->count() }} {{ tr('تنتهي خلال 7 أيام', 'ending within 7 days') }})</span></div>
  <div class="stat-card"><b>{{ $subscriptionCounts['past_due'] ?? 0 }}</b><span>{{ tr('اشتراك متأخر السداد', 'Past-due subscriptions') }}</span></div>
  <div class="stat-card"><b>{{ $expiredCount }}</b><span>{{ tr('منتهي الصلاحية', 'Expired') }}</span></div>
  <div class="stat-card"><b>{{ $userTotal }}</b><span>{{ tr('مستخدم', 'Users') }} ({{ $platformAdmins }} {{ tr('مدير منصة', 'platform admins') }})</span></div>
  @forelse ($mrrByCurrency as $currency => $mrr)
    <div class="stat-card"><b>{{ $money($mrr, $currency) }}</b><span>{{ tr('إيراد شهري متكرر MRR', 'MRR') }}</span></div>
  @empty
    <div class="stat-card"><b>0</b><span>{{ tr('إيراد شهري متكرر MRR', 'MRR') }}</span></div>
  @endforelse
  @forelse ($revenueCollectedByCurrency as $currency => $collected)
    <div class="stat-card"><b>{{ $money($collected, $currency) }}</b><span>{{ tr('إجمالي الإيراد المحصّل', 'Total revenue collected') }}</span></div>
  @empty
    <div class="stat-card"><b>0</b><span>{{ tr('إجمالي الإيراد المحصّل', 'Total revenue collected') }}</span></div>
  @endforelse
  <div class="stat-card"><b>{{ $outstandingCount }}</b><span>{{ tr('فاتورة مفتوحة', 'Open invoices') }}@foreach ($outstandingByCurrency as $currency => $amount) · {{ $money($amount, $currency) }}@endforeach</span></div>
  <div class="stat-card"><b>{{ $pastDueCount }}</b><span>{{ tr('فاتورة متأخرة', 'Past-due invoices') }}@foreach ($pastDueByCurrency as $currency => $amount) · {{ $money($amount, $currency) }}@endforeach</span></div>
</div>

{{-- Pending signup queue with direct approve / reject --}}
<div class="pn mb-3"><div class="pn-h"><h3>{{ tr('طلبات التسجيل قيد المراجعة', 'Pending signup requests') }}
  @if($pendingSignups)<span class="badge-soft badge-warn">{{ $pendingSignups }}</span>@endif</h3>
  <a class="bt gh sm" href="{{ route('platform.signup-requests.index', ['status' => 'pending']) }}">{{ tr('عرض الكل', 'View all') }}</a></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr>
    <th>{{ tr('الاسم', 'Name') }}</th><th>{{ tr('نوع الحساب', 'Account type') }}</th><th>{{ tr('السوق', 'Market') }}</th>
    <th>{{ tr('التواصل', 'Contact') }}</th><th>{{ tr('التاريخ', 'Date') }}</th><th></th></tr></thead><tbody>
  @forelse ($pendingQueue as $r)
    <tr><td><strong>{{ $r->name }}</strong><br><small class="muted" dir="ltr">{{ $r->slug }}</small></td>
    <td>{{ $accountTypeLabel($r->account_type) }}<br><small class="muted">{{ $r->plan?->displayName() }}</small></td>
    <td>{{ $r->market }}</td>
    <td>{{ $r->contact_name }}<br><small class="muted" dir="ltr">{{ $r->contact_email }}</small></td>
    <td>{{ $r->created_at?->format('Y-m-d') }}</td>
    <td class="text-nowrap">
      <form method="post" action="{{ route('platform.signup-requests.approve', $r) }}" class="d-inline"
            onsubmit="return confirm('{{ tr('اعتماد الطلب وإنشاء الحساب؟', 'Approve and create the account?') }}')">@csrf
        <button class="bt sm" type="submit"><i class="fa-solid fa-check"></i> {{ tr('اعتماد', 'Approve') }}</button></form>
      <a class="bt dg sm" href="{{ route('platform.signup-requests.show', $r) }}#rejection_reason"><i class="fa-solid fa-xmark"></i> {{ tr('رفض', 'Reject') }}</a>
      <a class="bt gh sm" href="{{ route('platform.signup-requests.show', $r) }}">{{ tr('مراجعة', 'Review') }}</a>
    </td></tr>
  @empty<tr><td colspan="6" class="muted">{{ tr('لا طلبات قيد المراجعة — الكل تمت مراجعته.', 'No pending requests — queue is clear.') }}</td></tr>@endforelse
  </tbody></table></div></div>

<div class="row g-3">
  {{-- Tenants by account type / status, subscriptions by status --}}
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('الحسابات حسب نوع الحساب', 'Tenants by account type') }}</h3></div>
    <div class="table-responsive"><table class="table mb-0"><tbody>
    @foreach ($tenantsByAccountType as $type => $count)
      <tr><td><a href="{{ route('platform.tenants.index', ['account_type' => $type]) }}">{{ $accountTypeLabel($type) }}</a></td>
      <td class="text-end"><b>{{ $count }}</b></td></tr>
    @endforeach
    </tbody></table></div>
    <div class="p-3 pt-2">
      <span class="muted">{{ tr('حالة الحسابات', 'Tenant status') }}:</span>
      @foreach (['active', 'suspended'] as $status)
        <a class="badge-soft {{ $status === 'active' ? 'badge-ok' : 'badge-bad' }}"
           href="{{ route('platform.tenants.index', ['status' => $status]) }}">{{ $status }}: {{ $tenantCounts[$status] ?? 0 }}</a>
      @endforeach
      <br><span class="muted">{{ tr('حالة الاشتراكات', 'Subscription status') }}:</span>
      @foreach (['trial', 'active', 'past_due', 'cancelled'] as $status)
        <a class="badge-soft" href="{{ route('platform.subscriptions.index', ['status' => $status]) }}">{{ $status }}: {{ $subscriptionCounts[$status] ?? 0 }}</a>
      @endforeach
    </div></div></div>

  {{-- MRR by market --}}
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('الإيراد الشهري MRR حسب السوق', 'MRR by market') }}</h3>
    <a class="bt gh sm" href="{{ route('platform.reports.index') }}">{{ tr('التقارير', 'Reports') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr>
      <th>{{ tr('السوق', 'Market') }}</th><th>{{ tr('حسابات نشطة', 'Active tenants') }}</th><th>MRR</th></tr></thead><tbody>
    @forelse ($mrrByMarket as $market => $row)
      <tr><td>{{ tr(config("saas.markets.$market.name_ar", $market), config("saas.markets.$market.name", $market)) }} ({{ $market }})</td>
      <td>{{ $row['tenants'] }}</td><td><b>{{ $money($row['amount'], $row['currency']) }}</b></td></tr>
    @empty<tr><td colspan="3" class="muted">{{ tr('لا اشتراكات نشطة بعد.', 'No active subscriptions yet.') }}</td></tr>@endforelse
    </tbody></table></div>
    <p class="p-3 pt-2 muted mb-0">{{ tr('MRR = سعر الباقة الشهري بسوق كل حساب، للاشتراكات النشطة فقط (التجريبي لا يُحسب إيراداً).', 'MRR = monthly package price in each tenant market, active subscriptions only (trials are not revenue yet).') }}</p>
  </div></div>

  {{-- Trials ending soon --}}
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('فترات تجريبية تنتهي خلال 7 أيام', 'Trials ending within 7 days') }}</h3></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr>
      <th>{{ tr('الحساب', 'Tenant') }}</th><th>{{ tr('الباقة', 'Package') }}</th><th>{{ tr('تنتهي', 'Ends') }}</th><th></th></tr></thead><tbody>
    @forelse ($trialsEndingSoon as $sub)
      <tr><td><a href="{{ route('platform.tenants.show', $sub->tenant) }}">{{ $sub->tenant?->name }}</a></td>
      <td>{{ $sub->plan?->displayName() }}</td>
      <td>{{ $sub->trial_ends_at?->format('Y-m-d') }} <small class="muted">({{ $sub->trial_ends_at?->diffForHumans() }})</small></td>
      <td><a class="bt gh sm" href="{{ route('platform.tenants.show', $sub->tenant) }}">{{ tr('تمديد / ترقية', 'Extend / upgrade') }}</a></td></tr>
    @empty<tr><td colspan="4" class="muted">{{ tr('لا فترات تجريبية تنتهي قريباً.', 'No trials ending soon.') }}</td></tr>@endforelse
    </tbody></table></div></div></div>

  {{-- Usage totals --}}
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('إجمالي الاستخدام على المنصة', 'Platform usage totals') }}</h3></div>
    <div class="p-3"><div class="stat-grid mb-0">
      <div class="stat-card"><b>{{ $usageTotals['users'] }}</b><span>{{ tr('مستخدم', 'Users') }}</span></div>
      <div class="stat-card"><b>{{ $usageTotals['projects'] }}</b><span>{{ tr('مشروع', 'Projects') }}</span></div>
      <div class="stat-card"><b>{{ $usageTotals['units'] }}</b><span>{{ tr('وحدة عقارية', 'Units') }}</span></div>
      <div class="stat-card"><b>{{ $usageTotals['clients'] }}</b><span>{{ tr('عميل بوابة', 'Portal clients') }}</span></div>
      <div class="stat-card"><b>{{ number_format($usageTotals['storage_mb'], 1) }} MB</b><span>{{ tr('تخزين الوسائط', 'Media storage') }}</span></div>
    </div></div></div></div>

  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('أحدث الحسابات', 'Recent tenants') }}</h3><a class="bt sm" href="{{ route('platform.tenants.create') }}">{{ tr('حساب جديد', 'New tenant') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('الحساب', 'Tenant') }}</th><th>{{ tr('الباقة', 'Package') }}</th><th>{{ tr('الحالة', 'Status') }}</th></tr></thead><tbody>
    @forelse ($recentTenants as $tenant)
      <tr><td><a href="{{ route('platform.tenants.show', $tenant) }}">{{ $tenant->name }}</a><br><small class="muted" dir="ltr">{{ $tenant->slug }}</small></td>
      <td>{{ $tenant->subscription?->plan?->displayName() ?? '—' }}</td>
      <td><span class="badge-soft {{ $tenant->status === 'active' ? 'badge-ok' : 'badge-bad' }}">{{ $tenant->status }}</span></td></tr>
    @empty<tr><td colspan="3" class="muted">{{ tr('لا توجد حسابات بعد', 'No tenants yet') }}</td></tr>@endforelse
    </tbody></table></div></div></div>

  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('أحدث النشاط / سجل التدقيق', 'Recent activity / audit log') }}</h3></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr>
      <th>{{ tr('الإجراء', 'Action') }}</th><th>{{ tr('المستخدم', 'User') }}</th><th>{{ tr('الوقت', 'When') }}</th></tr></thead><tbody>
    @forelse ($recentActivity as $entry)
      <tr><td><span class="badge-soft" dir="ltr">{{ $entry->action }}</span>
        @if($entry->label)<small class="muted" dir="ltr">{{ $entry->label }}</small>@endif</td>
      <td>{{ $entry->user?->name ?? '—' }}<br><small class="muted" dir="ltr">{{ $entry->user?->email }}</small></td>
      <td>{{ $entry->created_at?->format('Y-m-d H:i') }}</td></tr>
    @empty<tr><td colspan="3" class="muted">{{ tr('لا نشاط مسجل بعد.', 'No activity recorded yet.') }}</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@endsection
