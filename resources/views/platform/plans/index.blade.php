@extends('platform.layout')
@section('title', tr('الخطط', 'Plans'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ tr('خطط الاشتراك', 'Subscription plans') }}</h3><a class="bt sm" href="{{ route('platform.plans.create') }}"><i class="fa-solid fa-plus"></i>{{ tr('خطة جديدة', 'New plan') }}</a></div>
<div class="table-responsive"><table class="table mb-0"><thead><tr>
<th>{{ tr('الخطة', 'Plan') }}</th><th>{{ tr('السعر', 'Price') }}</th><th>{{ tr('التجربة', 'Trial') }}</th><th>{{ tr('الموديولات', 'Modules') }}</th><th>{{ tr('الاشتراكات', 'Subscriptions') }}</th><th>{{ tr('الحالة', 'Status') }}</th><th></th></tr></thead><tbody>
@forelse ($plans as $plan)
<tr><td><b>{{ $plan->name }}</b><br><small class="muted" dir="ltr">{{ $plan->slug }}</small></td>
<td>@forelse ($plan->prices as $price)<div>{{ number_format($price->price_monthly, 2) }} {{ $price->currency }} <small class="muted">({{ $price->market }})</small></div>@empty{{ number_format($plan->price_monthly, 2) }} {{ $plan->currency }}@endforelse</td>
<td>{{ $plan->trial_days ?? 14 }} {{ tr('يوم', 'days') }}</td>
<td>{{ in_array('*', $plan->modules ?? [], true) ? tr('الكل', 'All') : count($plan->modules ?? []) }}</td>
<td>{{ $plan->subscriptions_count }}</td>
<td><span class="badge-soft {{ $plan->is_active ? 'badge-ok' : 'badge-bad' }}">{{ $plan->is_active ? tr('مفعّلة', 'Active') : tr('موقوفة', 'Inactive') }}</span></td>
<td class="text-nowrap"><a class="bt gh sm" href="{{ route('platform.plans.edit', $plan) }}">{{ tr('تعديل', 'Edit') }}</a>
<form method="post" action="{{ route('platform.plans.toggle-active', $plan) }}" class="d-inline">@csrf
<button class="bt {{ $plan->is_active ? 'dg' : '' }} sm" type="submit">{{ $plan->is_active ? tr('إيقاف', 'Deactivate') : tr('تفعيل', 'Activate') }}</button></form></td></tr>
@empty<tr><td colspan="7" class="muted">{{ tr('لا خطط بعد', 'No plans yet') }}</td></tr>@endforelse
</tbody></table></div>
<div class="p-3">{{ $plans->links() }}</div></div>
@endsection
