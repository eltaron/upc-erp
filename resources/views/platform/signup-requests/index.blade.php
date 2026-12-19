@extends('platform.layout')

@section('title', tr('طلبات التسجيل', 'Signup requests'))

@section('content')
<h2 style="font-size:1.3rem">{{ tr('طلبات إنشاء الحسابات', 'Signup requests') }}
  @if($pendingCount)<span class="badge-soft badge-warn">{{ $pendingCount }} {{ tr('قيد المراجعة', 'pending') }}</span>@endif
</h2>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="badge-soft {{ !request('status') ? 'badge-info' : '' }}" href="{{ route('platform.signup-requests.index', array_filter(request()->only('account_type', 'market', 'q'))) }}">{{ tr('الكل', 'All') }}: {{ $statusCounts->sum() }}</a>
  @foreach(['pending' => ['badge-warn', tr('قيد المراجعة', 'Pending')], 'approved' => ['badge-ok', tr('معتمد', 'Approved')], 'rejected' => ['badge-bad', tr('مرفوض', 'Rejected')]] as $value => [$cls, $label])
    <a class="badge-soft {{ $cls }}" href="{{ route('platform.signup-requests.index', array_merge(array_filter(request()->only('account_type', 'market', 'q')), ['status' => $value])) }}">{{ $label }}: {{ $statusCounts[$value] ?? 0 }}</a>
  @endforeach
  <span class="muted">|</span>
  @foreach(\App\Models\Plan::ACCOUNT_TYPES as $type)
    <a class="badge-soft {{ request('account_type') === $type ? 'badge-info' : '' }}" href="{{ route('platform.signup-requests.index', array_merge(array_filter(request()->only('status', 'market', 'q')), ['account_type' => $type])) }}">{{ tr(\App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['ar'], \App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['en']) }}: {{ $accountTypeCounts[$type] ?? 0 }}</a>
  @endforeach
</div>

<form method="get" class="d-flex gap-2 flex-wrap mb-3">
  <input class="fc" style="max-width:300px" name="q" value="{{ request('q') }}"
         placeholder="{{ tr('بحث بالاسم أو الرابط أو البريد', 'Search name, slug or email') }}">
  <select class="fc" style="max-width:200px" name="status">
    <option value="">{{ tr('كل الحالات', 'All statuses') }}</option>
    @foreach(['pending' => tr('قيد المراجعة', 'Pending'), 'approved' => tr('معتمد', 'Approved'), 'rejected' => tr('مرفوض', 'Rejected')] as $value => $label)
      <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
    @endforeach
  </select>
  <select class="fc" style="max-width:220px" name="account_type">
    <option value="">{{ tr('كل أنواع الحسابات', 'All account types') }}</option>
    @foreach(\App\Models\Plan::ACCOUNT_TYPES as $type)
      <option value="{{ $type }}" @selected(request('account_type') === $type)>{{ tr(\App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['ar'], \App\Models\Plan::ACCOUNT_TYPE_LABELS[$type]['en']) }}</option>
    @endforeach
  </select>
  <select class="fc" style="max-width:180px" name="market">
    <option value="">{{ tr('كل الأسواق', 'All markets') }}</option>
    @foreach(config('saas.markets', []) as $code => $market)
      <option value="{{ $code }}" @selected(request('market') === $code)>{{ tr($market['name_ar'] ?? $code, $market['name'] ?? $code) }}</option>
    @endforeach
  </select>
  <button class="bt sm" type="submit">{{ tr('تصفية', 'Filter') }}</button>
</form>

<div class="stat-card" style="padding:0;overflow:auto">
  <table class="table mb-0">
    <thead><tr>
      <th>{{ tr('الاسم', 'Name') }}</th><th>{{ tr('الباقة', 'Package') }}</th>
      <th>{{ tr('الرابط', 'Slug') }}</th><th>{{ tr('التواصل', 'Contact') }}</th>
      <th>{{ tr('السوق', 'Market') }}</th><th>{{ tr('المقاعد', 'Seats') }}</th>
      <th>{{ tr('الحالة', 'Status') }}</th><th>{{ tr('التاريخ', 'Date') }}</th><th></th>
    </tr></thead>
    <tbody>
    @forelse($requests as $r)
      <tr>
        <td><strong>{{ $r->name }}</strong></td>
        <td>{{ $r->plan?->name_ar ?: $r->plan?->name }} <small class="muted">({{ $r->account_type }})</small></td>
        <td dir="ltr">{{ $r->slug }}</td>
        <td>{{ $r->contact_name }}<br><small class="muted" dir="ltr">{{ $r->contact_email }}</small></td>
        <td>{{ $r->market }}</td>
        <td>{{ $r->totalSeats() }}</td>
        <td>
          <span class="badge-soft {{ ['pending' => 'badge-warn', 'approved' => 'badge-ok', 'rejected' => 'badge-bad'][$r->status] ?? '' }}">
            {{ ['pending' => tr('قيد المراجعة', 'Pending'), 'approved' => tr('معتمد', 'Approved'), 'rejected' => tr('مرفوض', 'Rejected')][$r->status] ?? $r->status }}
          </span>
        </td>
        <td>{{ $r->created_at?->format('Y-m-d') }}</td>
        <td><a class="bt gh sm" href="{{ route('platform.signup-requests.show', $r) }}">{{ tr('مراجعة', 'Review') }}</a></td>
      </tr>
    @empty
      <tr><td colspan="9" class="text-center muted">{{ tr('لا توجد طلبات بعد.', 'No requests yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div class="mt-3">{{ $requests->links() }}</div>
@endsection
