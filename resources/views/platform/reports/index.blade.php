@extends('platform.layout')
@section('title', tr('تقارير المنصة', 'Platform Reports'))
@section('content')
@php $money = fn ($amount, $currency) => number_format((float) $amount, 2).' '.$currency; @endphp
<h2 style="font-size:1.3rem">{{ tr('تقارير المنصة', 'Platform reports') }}
  <small class="muted">{{ tr('من بيانات حقيقية: مدفوعات الفوترة والحسابات والاشتراكات الحالية', 'From real data: billing payments, tenants and current subscriptions') }}</small></h2>

<div class="stat-grid">
  @forelse ($revenueCollectedByCurrency as $currency => $collected)
    <div class="stat-card"><b>{{ $money($collected, $currency) }}</b><span>{{ tr('إجمالي الإيراد المحصّل', 'Total revenue collected') }}</span></div>
  @empty
    <div class="stat-card"><b>0</b><span>{{ tr('إجمالي الإيراد المحصّل', 'Total revenue collected') }}</span></div>
  @endforelse
  <div class="stat-card"><b>{{ collect($tenantGrowth)->last()['total'] ?? 0 }}</b><span>{{ tr('إجمالي الحسابات', 'Total tenants') }}</span></div>
  <div class="stat-card"><b>{{ $packageDistribution->sum('tenants') }}</b><span>{{ tr('حساب له اشتراك', 'Tenants with a subscription') }}</span></div>
  <div class="stat-card"><b>{{ $tenantsWithoutSubscription }}</b><span>{{ tr('حساب بدون اشتراك', 'Tenants without a subscription') }}</span></div>
</div>

<div class="row g-3">
  {{-- Revenue by month + currency (market currency of each payment) --}}
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('الإيراد المحصّل حسب الشهر والعملة', 'Revenue collected by month & currency') }}</h3>
    <a class="bt gh sm" href="{{ route('platform.billing.index') }}">{{ tr('الفوترة', 'Billing') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr>
      <th>{{ tr('الشهر', 'Month') }}</th><th>{{ tr('المحصّل', 'Collected') }}</th></tr></thead><tbody>
    @forelse ($revenueByMonth as $month => $currencies)
      <tr><td dir="ltr">{{ $month }}</td>
      <td>@foreach ($currencies as $currency => $amount)<span class="badge-soft badge-ok">{{ $money($amount, $currency) }}</span> @endforeach</td></tr>
    @empty<tr><td colspan="2" class="muted">{{ tr('لا مدفوعات مسجلة بعد.', 'No payments recorded yet.') }}</td></tr>@endforelse
    </tbody></table></div>
    <p class="p-3 pt-2 muted mb-0">{{ tr('آخر 12 شهراً فيها مدفوعات؛ العملة هي عملة سوق الحساب (ر.س للسعودية، ج.م لمصر).', 'Last 12 months with payments; currency is each tenant market currency (SAR for Saudi Arabia, EGP for Egypt).') }}</p>
  </div></div>

  {{-- Tenant growth by month --}}
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('نمو الحسابات حسب الشهر', 'Tenant growth by month') }}</h3>
    <a class="bt gh sm" href="{{ route('platform.tenants.index') }}">{{ tr('الحسابات', 'Tenants') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr>
      <th>{{ tr('الشهر', 'Month') }}</th><th>{{ tr('حسابات جديدة', 'New tenants') }}</th><th>{{ tr('الإجمالي التراكمي', 'Cumulative total') }}</th></tr></thead><tbody>
    @forelse ($tenantGrowth as $row)
      <tr><td dir="ltr">{{ $row['month'] }}</td><td>+{{ $row['new'] }}</td><td><b>{{ $row['total'] }}</b></td></tr>
    @empty<tr><td colspan="3" class="muted">{{ tr('لا حسابات بعد.', 'No tenants yet.') }}</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>

{{-- Package distribution --}}
<div class="pn mt-3"><div class="pn-h"><h3>{{ tr('توزيع الباقات', 'Package distribution') }}</h3>
  <a class="bt gh sm" href="{{ route('platform.plans.index') }}">{{ tr('الخطط والباقات', 'Plans & packages') }}</a></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr>
    <th>{{ tr('الباقة', 'Package') }}</th><th>{{ tr('نوع الحساب', 'Account type') }}</th>
    <th>{{ tr('حسابات', 'Tenants') }}</th><th>{{ tr('نشط', 'Active') }}</th>
    <th>{{ tr('تجريبي', 'Trial') }}</th><th>MRR</th><th></th></tr></thead><tbody>
  @forelse ($packageDistribution as $row)
    <tr><td><strong>{{ $row['plan']->displayName() }}</strong> <small class="muted" dir="ltr">{{ $row['plan']->slug }}</small></td>
    <td>{{ $row['plan']->account_type
        ? tr(\App\Models\Plan::ACCOUNT_TYPE_LABELS[$row['plan']->account_type]['ar'] ?? $row['plan']->account_type,
             \App\Models\Plan::ACCOUNT_TYPE_LABELS[$row['plan']->account_type]['en'] ?? $row['plan']->account_type)
        : tr('خطة قديمة', 'Legacy tier') }}</td>
    <td><b>{{ $row['tenants'] }}</b></td><td>{{ $row['active'] }}</td><td>{{ $row['trial'] }}</td>
    <td>@forelse ($row['mrr'] as $currency => $amount)<span class="badge-soft">{{ $money($amount, $currency) }}</span> @empty — @endforelse</td>
    <td><a class="bt gh sm" href="{{ route('platform.tenants.index', ['plan_id' => $row['plan']->id]) }}">{{ tr('الحسابات', 'Tenants') }}</a></td></tr>
  @empty<tr><td colspan="7" class="muted">{{ tr('لا اشتراكات بعد.', 'No subscriptions yet.') }}</td></tr>@endforelse
  </tbody></table></div>
  <p class="p-3 pt-2 muted mb-0">{{ tr('حسب أحدث اشتراك لكل حساب؛ MRR للاشتراكات النشطة فقط بسعر سوق كل حساب.', 'By each tenant latest subscription; MRR counts active subscriptions only, at each tenant market price.') }}</p>
</div>
@endsection
