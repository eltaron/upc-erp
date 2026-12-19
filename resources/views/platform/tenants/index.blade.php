@extends('platform.layout')
@section('title', tr('الحسابات / الشركات', 'Tenants'))
@section('content')
@php
  $accountTypeLabel = fn ($type) => ! $type || $type === 'legacy'
    ? tr('قديم / بدون باقة حساب', 'Legacy / no account package')
    : tr(\App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['ar'] ?? $type,
         \App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['en'] ?? $type);
@endphp
<div class="pn"><div class="pn-h"><h3>{{ tr('الحسابات / الشركات', 'Tenants') }} <small class="muted">({{ $tenants->total() }})</small></h3>
  <a class="bt sm" href="{{ route('platform.tenants.create') }}"><i class="fa-solid fa-plus"></i>{{ tr('حساب جديد', 'New tenant') }}</a></div>
<div class="p-3">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3"><input class="fc" name="q" value="{{ request('q') }}" placeholder="{{ tr('بحث بالاسم أو الـ slug', 'Search name or slug') }}"></div>
    <div class="col-md-2"><select class="fc" name="account_type">
      <option value="">{{ tr('كل أنواع الحسابات', 'All account types') }}</option>
      @foreach (array_merge(\App\Models\Plan::ACCOUNT_TYPES, ['legacy']) as $type)
        <option value="{{ $type }}" @selected(request('account_type') === $type)>{{ $accountTypeLabel($type) }}</option>
      @endforeach</select></div>
    <div class="col-md-2"><select class="fc" name="market">
      <option value="">{{ tr('كل الأسواق', 'All markets') }}</option>
      @foreach ($markets as $code => $market)
        <option value="{{ $code }}" @selected(request('market') === $code)>{{ tr($market['name_ar'] ?? $code, $market['name'] ?? $code) }} ({{ $market['currency'] }})</option>
      @endforeach</select></div>
    <div class="col-md-2"><select class="fc" name="plan_id">
      <option value="">{{ tr('كل الباقات', 'All packages') }}</option>
      @foreach ($plans as $plan)
        <option value="{{ $plan->id }}" @selected((string) request('plan_id') === (string) $plan->id)>{{ $plan->displayName() }}</option>
      @endforeach</select></div>
    <div class="col-md-2"><select class="fc" name="status"><option value="">{{ tr('كل الحالات', 'All statuses') }}</option>
      @foreach (['active','suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-md-1"><button class="bt gh w-100" type="submit">{{ tr('تصفية', 'Filter') }}</button></div>
  </form>
  <div class="table-responsive"><table class="table"><thead><tr>
    <th>{{ tr('الحساب', 'Tenant') }}</th><th>{{ tr('نوع الحساب / السوق', 'Account type / market') }}</th>
    <th>{{ tr('الباقة', 'Package') }}</th><th>{{ tr('الاشتراك', 'Subscription') }}</th>
    <th>{{ tr('المقاعد', 'Seats') }}</th><th>MRR</th><th>{{ tr('الحالة', 'Status') }}</th><th></th></tr></thead><tbody>
  @forelse ($tenants as $tenant)
    @php $seats = $seatsByTenant[$tenant->id]; $mrr = $mrrByTenant[$tenant->id]; @endphp
    <tr><td><a href="{{ route('platform.tenants.show', $tenant) }}"><b>{{ $tenant->name }}</b></a><br>
      <small class="muted" dir="ltr">{{ $tenant->slug }}</small><br>
      <a href="{{ $tenant->siteUrl() }}" target="_blank" rel="noopener"><small dir="ltr">/site/{{ $tenant->slug }}</small></a>
      @unless($tenant->isSitePublished())<span class="badge-soft badge-warn">{{ tr('الموقع غير منشور', 'site unpublished') }}</span>@endunless</td>
    <td>{{ $accountTypeLabel($tenant->account_type) }}<br>
      <small class="muted">{{ tr($tenant->marketConfig()['name_ar'] ?? $tenant->marketCode(), $tenant->marketConfig()['name'] ?? $tenant->marketCode()) }} ({{ $tenant->marketCode() }})</small></td>
    <td>{{ $tenant->subscription?->plan?->displayName() ?? '—' }}</td>
    <td><span class="badge-soft {{ ['active' => 'badge-ok', 'trial' => 'badge-info', 'past_due' => 'badge-warn', 'cancelled' => 'badge-bad'][$tenant->subscription?->status] ?? '' }}">{{ $tenant->subscription?->status ?? '—' }}</span><br>
      <small class="muted">{{ ($tenant->subscription?->current_period_end ?? $tenant->subscription?->trial_ends_at)?->format('Y-m-d') }}</small></td>
    <td>{{ $seats['total_used'] }} / {{ $seats['total_allowed'] ?? '∞' }}<br>
      <small class="muted">{{ $userCounts[$tenant->id] ?? 0 }} {{ tr('مستخدم', 'users') }}</small></td>
    <td>@if($mrr)<b>{{ number_format($mrr['amount'], 0) }} {{ $mrr['currency'] }}</b>@else — @endif</td>
    <td><span class="badge-soft {{ $tenant->status === 'active' ? 'badge-ok' : 'badge-bad' }}">{{ $tenant->status }}</span></td>
    <td class="text-nowrap">
      <a class="bt gh sm" href="{{ route('platform.tenants.show', $tenant) }}">{{ tr('التفاصيل', 'Detail') }}</a>
      <a class="bt gh sm" href="{{ route('platform.tenants.edit', $tenant) }}">{{ tr('تعديل', 'Edit') }}</a>
      @if ($tenant->status === 'active')
        <form method="post" action="{{ route('platform.tenants.suspend', $tenant) }}" class="d-inline">@csrf<button class="bt dg sm" type="submit">{{ tr('إيقاف', 'Suspend') }}</button></form>
      @else
        <form method="post" action="{{ route('platform.tenants.activate', $tenant) }}" class="d-inline">@csrf<button class="bt sm" type="submit">{{ tr('تفعيل', 'Activate') }}</button></form>
      @endif
    </td></tr>
  @empty<tr><td colspan="8" class="muted">{{ tr('لا توجد حسابات مطابقة', 'No matching tenants') }}</td></tr>@endforelse
  </tbody></table></div>
  {{ $tenants->links() }}
</div></div>
@endsection
