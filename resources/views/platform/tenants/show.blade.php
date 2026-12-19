@extends('platform.layout')
@section('title', $tenant->name)
@section('content')
<div class="pn mb-3"><div class="pn-h"><h3>{{ $tenant->name }} <small class="muted" dir="ltr">{{ $tenant->slug }}</small></h3>
  <span class="badge-soft {{ $tenant->status === 'active' ? 'badge-ok' : 'badge-bad' }}">{{ $tenant->status }}</span></div>
<div class="p-3">
  <div class="stat-grid">
    <div class="stat-card"><b>{{ $tenant->subscription?->plan?->name ?? '—' }}</b><span>{{ tr('الخطة الحالية', 'Current plan') }}</span></div>
    <div class="stat-card"><b>{{ $tenant->subscription?->status ?? '—' }}</b><span>{{ tr('حالة الاشتراك', 'Subscription status') }}</span></div>
    <div class="stat-card"><b>{{ $userCount }}</b><span>{{ tr('مستخدم', 'Users') }}</span></div>
    <div class="stat-card"><b>{{ $clientCount }}</b><span>{{ tr('عميل بوابة', 'Portal clients') }}</span></div>
    <div class="stat-card"><b>{{ ($tenant->subscription?->current_period_end ?? $tenant->subscription?->trial_ends_at)?->format('Y-m-d') ?? '—' }}</b><span>{{ tr('نهاية الفترة / التجربة', 'Period / trial end') }}</span></div>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-end">
    <a class="bt gh sm" href="{{ route('platform.tenants.edit', $tenant) }}">{{ tr('تعديل', 'Edit') }}</a>
    @if ($tenant->subscription)<a class="bt gh sm" href="{{ route('platform.subscriptions.edit', $tenant->subscription) }}">{{ tr('تغيير الخطة / الاشتراك', 'Change plan / subscription') }}</a>@endif
    @if ($tenant->status === 'active')
      <form method="post" action="{{ route('platform.tenants.suspend', $tenant) }}">@csrf<button class="bt dg sm" type="submit">{{ tr('إيقاف الشركة', 'Suspend tenant') }}</button></form>
    @else
      <form method="post" action="{{ route('platform.tenants.activate', $tenant) }}">@csrf<button class="bt sm" type="submit">{{ tr('تفعيل الشركة', 'Activate tenant') }}</button></form>
    @endif
    @if ($tenant->subscription)
    <form method="post" action="{{ route('platform.tenants.extend-trial', $tenant) }}" class="d-flex gap-2 align-items-end">@csrf
      <div><label class="fl">{{ tr('تمديد التجربة (أيام)', 'Extend trial (days)') }}</label><input class="fc" type="number" name="days" value="14" min="1" max="365" style="width:110px"></div>
      <button class="bt gh sm" type="submit">{{ tr('تمديد', 'Extend') }}</button></form>
    @endif
  </div>

  @unless ($tenant->subscription)
  <form method="post" action="{{ route('platform.tenants.subscription.store', $tenant) }}" class="row g-2 mt-3">@csrf
    <div class="col-md-4"><label class="fl">{{ tr('إسناد خطة', 'Assign plan') }}</label>
      <select class="fc" name="plan_id">@foreach ($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="fl">{{ tr('الحالة', 'Status') }}</label>
      <select class="fc" name="status">@foreach (['trial','active','past_due','cancelled'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="fl">{{ tr('نهاية الفترة', 'Period end') }}</label><input class="fc" type="date" name="current_period_end"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="bt w-100" type="submit">{{ tr('إسناد', 'Assign') }}</button></div>
  </form>
  @endunless
</div></div>

<div class="row g-3">
  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('مستخدمو الشركة', 'Tenant users') }}</h3>
    <a class="bt gh sm" href="{{ route('platform.users.index', ['tenant_id' => $tenant->id]) }}">{{ tr('إدارة', 'Manage') }}</a></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('الاسم', 'Name') }}</th><th>{{ tr('البريد', 'Email') }}</th><th>{{ tr('الدور', 'Role') }}</th></tr></thead><tbody>
    @forelse ($users as $u)<tr><td>{{ $u->name }} @if($u->is_platform_admin)<span class="badge-soft badge-info">platform</span>@endif</td><td dir="ltr">{{ $u->email }}</td><td>{{ $u->role?->slug ?? '—' }}</td></tr>
    @empty<tr><td colspan="3" class="muted">{{ tr('لا مستخدمين', 'No users') }}</td></tr>@endforelse
    </tbody></table></div></div></div>

  <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('سجل الاشتراكات', 'Subscription history') }}</h3></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('الخطة', 'Plan') }}</th><th>{{ tr('الحالة', 'Status') }}</th><th>{{ tr('من', 'From') }}</th><th>{{ tr('إلى', 'To') }}</th></tr></thead><tbody>
    @forelse ($tenant->subscriptions->sortByDesc('id') as $sub)
      <tr><td>{{ $sub->plan?->name }}</td><td><span class="badge-soft">{{ $sub->status }}</span></td>
      <td>{{ $sub->current_period_start?->format('Y-m-d') ?? '—' }}</td><td>{{ ($sub->current_period_end ?? $sub->trial_ends_at)?->format('Y-m-d') ?? '—' }}</td></tr>
    @empty<tr><td colspan="4" class="muted">{{ tr('لا اشتراكات', 'No subscriptions') }}</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>

<div class="pn mt-3"><div class="pn-h"><h3>{{ tr('الاستخدام مقابل حدود الخطة', 'Usage vs plan limits') }}</h3>
  <form method="post" action="{{ route('platform.tenants.billing-invoice', $tenant) }}">@csrf<button class="bt gh sm" type="submit">{{ tr('فاتورة الفترة الحالية', 'Current-period invoice') }}</button></form></div>
<div class="p-3"><div class="stat-grid">
  @foreach ($usage as $key => $row)
    <div class="stat-card"><b>{{ $row['usage'] }} / {{ $row['unlimited'] ? '∞' : $row['limit'] }}</b><span dir="ltr">{{ $key }}</span></div>
  @endforeach
</div>
<p class="muted mb-1">{{ tr('الهوية', 'Branding') }}: {{ $tenant->branding()['name'] }} · {{ $tenant->currency }} · VAT {{ $tenant->vat_rate }}% · {{ $tenant->timezone }} · {{ $tenant->locale }}@if($tenant->primary_color) · <span dir="ltr">{{ $tenant->primary_color }}</span>@endif</p>
<p class="muted mb-0">{{ tr('الترقيم', 'Numbering') }}:
  @foreach ($numbering as $type => $seq)<span class="badge-soft" dir="ltr">{{ $type }}: {{ $seq->prefix }}{{ str_pad($seq->next_number, $seq->padding, '0', STR_PAD_LEFT) }}</span> @endforeach</p>
</div></div>

<div class="pn mt-3"><div class="pn-h"><h3>{{ tr('أحدث فواتير الاشتراك', 'Recent billing invoices') }}</h3>
  <a class="bt gh sm" href="{{ route('platform.billing.index', ['q' => $tenant->slug]) }}">{{ tr('كل الفواتير', 'All invoices') }}</a></div>
<div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('الرقم', 'Number') }}</th><th>{{ tr('الإجمالي', 'Total') }}</th><th>{{ tr('المتبقي', 'Balance') }}</th><th>{{ tr('الحالة', 'Status') }}</th><th></th></tr></thead><tbody>
@forelse ($billingInvoices as $inv)
  <tr><td dir="ltr">{{ $inv->number }}</td><td>{{ number_format((float) $inv->total, 2) }} {{ $inv->currency }}</td>
  <td>{{ number_format($inv->balance(), 2) }}</td><td><span class="badge-soft">{{ $inv->status }}</span></td>
  <td><a class="bt gh sm" href="{{ route('platform.billing.show', $inv) }}">{{ tr('فتح', 'Open') }}</a></td></tr>
@empty<tr><td colspan="5" class="muted">{{ tr('لا فواتير', 'No invoices') }}</td></tr>@endforelse
</tbody></table></div></div>
@endsection
