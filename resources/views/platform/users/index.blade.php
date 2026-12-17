@extends('platform.layout')
@section('title', tr('المستخدمون', 'Users'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ tr('مستخدمو الشركات', 'Tenant users') }}</h3></div>
<div class="p-3">
<form method="get" class="row g-2 mb-3">
  <div class="col-md-4"><input class="fc" name="q" value="{{ request('q') }}" placeholder="{{ tr('بحث بالاسم أو البريد', 'Search name or email') }}"></div>
  <div class="col-md-4"><select class="fc" name="tenant_id"><option value="">{{ tr('كل الشركات', 'All tenants') }}</option>
    @foreach ($tenants as $tenant)<option value="{{ $tenant->id }}" @selected(request('tenant_id') == $tenant->id)>{{ $tenant->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><button class="bt gh w-100" type="submit">{{ tr('تصفية', 'Filter') }}</button></div>
</form>
<div class="table-responsive"><table class="table"><thead><tr>
<th>{{ tr('المستخدم', 'User') }}</th><th>{{ tr('الشركة', 'Tenant') }}</th><th>{{ tr('الدور', 'Role') }}</th>
<th>{{ tr('الحالة', 'Status') }}</th><th>{{ tr('مدير منصة', 'Platform admin') }}</th><th></th></tr></thead><tbody>
@forelse ($users as $u)
<tr><td><b>{{ $u->name }}</b><br><small class="muted" dir="ltr">{{ $u->email }}</small></td>
<td>{{ $u->tenantRecord?->name ?? '—' }}</td><td>{{ $u->role?->slug ?? '—' }}</td><td>{{ $u->status }}</td>
<td>@if ($u->is_platform_admin)<span class="badge-soft badge-info">{{ tr('نعم', 'Yes') }}</span>@else<span class="muted">—</span>@endif</td>
<td><form method="post" action="{{ route('platform.users.toggle-platform-admin', $u->id) }}">@csrf
<button class="bt {{ $u->is_platform_admin ? 'dg' : 'gh' }} sm" type="submit">{{ $u->is_platform_admin ? tr('إزالة صلاحية المنصة', 'Remove platform access') : tr('ترقية لمدير منصة', 'Promote to platform admin') }}</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">{{ tr('لا مستخدمين مطابقين', 'No matching users') }}</td></tr>@endforelse
</tbody></table></div>
{{ $users->links() }}
</div></div>
@endsection
