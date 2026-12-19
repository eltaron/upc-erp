@extends('platform.layout')
@section('title', tr('الاشتراكات', 'Subscriptions'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ tr('الاشتراكات', 'Subscriptions') }}</h3></div>
<div class="p-3">
<form method="get" class="row g-2 mb-3">
  <div class="col-md-5"><input class="fc" name="q" value="{{ request('q') }}" placeholder="{{ tr('بحث بالشركة', 'Search tenant') }}"></div>
  <div class="col-md-3"><select class="fc" name="status"><option value="">{{ tr('كل الحالات', 'All statuses') }}</option>
    @foreach (['trial','active','past_due','cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
  <div class="col-md-2"><button class="bt gh w-100" type="submit">{{ tr('تصفية', 'Filter') }}</button></div>
</form>
<div class="table-responsive"><table class="table"><thead><tr>
<th>{{ tr('الشركة', 'Tenant') }}</th><th>{{ tr('الخطة', 'Plan') }}</th><th>{{ tr('الحالة', 'Status') }}</th>
<th>{{ tr('نهاية التجربة', 'Trial ends') }}</th><th>{{ tr('نهاية الفترة', 'Period end') }}</th><th></th></tr></thead><tbody>
@forelse ($subscriptions as $sub)
<tr><td><a href="{{ route('platform.tenants.show', $sub->tenant) }}">{{ $sub->tenant?->name }}</a></td>
<td>{{ $sub->plan?->name }}<br><small class="muted">@if ($sub->plan){{ number_format($sub->plan->priceForTenant($sub->tenant)['amount'], 0) }} {{ $sub->plan->priceForTenant($sub->tenant)['currency'] }}@endif</small></td>
<td><span class="badge-soft {{ $sub->status === 'active' ? 'badge-ok' : ($sub->status === 'trial' ? 'badge-info' : 'badge-warn') }}">{{ $sub->status }}</span></td>
<td>{{ $sub->trial_ends_at?->format('Y-m-d') ?? '—' }}</td><td>{{ $sub->current_period_end?->format('Y-m-d') ?? '—' }}</td>
<td><a class="bt gh sm" href="{{ route('platform.subscriptions.edit', $sub) }}">{{ tr('تعديل', 'Edit') }}</a></td></tr>
@empty<tr><td colspan="6" class="muted">{{ tr('لا اشتراكات مطابقة', 'No matching subscriptions') }}</td></tr>@endforelse
</tbody></table></div>
{{ $subscriptions->links() }}
</div></div>
@endsection
