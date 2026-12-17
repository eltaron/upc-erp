@extends('platform.layout')
@section('title', tr('الشركات', 'Tenants'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ tr('الشركات', 'Tenants') }}</h3><a class="bt sm" href="{{ route('platform.tenants.create') }}"><i class="fa-solid fa-plus"></i>{{ tr('شركة جديدة', 'New tenant') }}</a></div>
<div class="p-3">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-5"><input class="fc" name="q" value="{{ request('q') }}" placeholder="{{ tr('بحث بالاسم أو الـ slug', 'Search name or slug') }}"></div>
    <div class="col-md-3"><select class="fc" name="status"><option value="">{{ tr('كل الحالات', 'All statuses') }}</option>
      @foreach (['active','suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="bt gh w-100" type="submit">{{ tr('تصفية', 'Filter') }}</button></div>
  </form>
  <div class="table-responsive"><table class="table"><thead><tr>
    <th>{{ tr('الشركة', 'Tenant') }}</th><th>{{ tr('الخطة', 'Plan') }}</th><th>{{ tr('الاشتراك', 'Subscription') }}</th>
    <th>{{ tr('المستخدمون', 'Users') }}</th><th>{{ tr('الحالة', 'Status') }}</th><th></th></tr></thead><tbody>
  @forelse ($tenants as $tenant)
    <tr><td><a href="{{ route('platform.tenants.show', $tenant) }}"><b>{{ $tenant->name }}</b></a><br><small class="muted" dir="ltr">{{ $tenant->slug }}</small></td>
    <td>{{ $tenant->subscription?->plan?->name ?? '—' }}</td>
    <td>{{ $tenant->subscription?->status ?? '—' }}<br><small class="muted">{{ ($tenant->subscription?->current_period_end ?? $tenant->subscription?->trial_ends_at)?->format('Y-m-d') }}</small></td>
    <td>{{ $userCounts[$tenant->id] ?? 0 }}</td>
    <td><span class="badge-soft {{ $tenant->status === 'active' ? 'badge-ok' : 'badge-bad' }}">{{ $tenant->status }}</span></td>
    <td class="text-nowrap">
      <a class="bt gh sm" href="{{ route('platform.tenants.edit', $tenant) }}">{{ tr('تعديل', 'Edit') }}</a>
      @if ($tenant->status === 'active')
        <form method="post" action="{{ route('platform.tenants.suspend', $tenant) }}" class="d-inline">@csrf<button class="bt dg sm" type="submit">{{ tr('إيقاف', 'Suspend') }}</button></form>
      @else
        <form method="post" action="{{ route('platform.tenants.activate', $tenant) }}" class="d-inline">@csrf<button class="bt sm" type="submit">{{ tr('تفعيل', 'Activate') }}</button></form>
      @endif
    </td></tr>
  @empty<tr><td colspan="6" class="muted">{{ tr('لا توجد شركات مطابقة', 'No matching tenants') }}</td></tr>@endforelse
  </tbody></table></div>
  {{ $tenants->links() }}
</div></div>
@endsection
