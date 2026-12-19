@extends('platform.layout')
@section('title', tr('فوترة الاشتراكات', 'Subscription billing'))
@section('content')
<div class="stat-grid">
  <div class="stat-card"><b>{{ number_format((float) $totals['open'], 2) }}</b><span>{{ tr('مبالغ مفتوحة', 'Open balance') }}</span></div>
  <div class="stat-card"><b>{{ $totals['past_due'] }}</b><span>{{ tr('فواتير متأخرة', 'Past-due invoices') }}</span></div>
  <div class="stat-card"><b>{{ number_format((float) $totals['paid'], 2) }}</b><span>{{ tr('إجمالي المحصّل', 'Total collected') }}</span></div>
</div>
<div class="pn"><div class="pn-h"><h3>{{ tr('فواتير الاشتراكات', 'Subscription invoices') }}</h3></div>
<form method="get" class="p-3 d-flex flex-wrap gap-2">
  <input class="fc" style="max-width:280px" name="q" value="{{ request('q') }}" placeholder="{{ tr('بحث برقم الفاتورة أو الشركة', 'Search invoice or tenant') }}">
  <select class="fc" style="max-width:180px" name="status"><option value="">{{ tr('كل الحالات', 'All statuses') }}</option>
    @foreach (['draft','issued','paid','past_due','void'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
  <button class="bt gh" type="submit">{{ tr('تصفية', 'Filter') }}</button>
</form>
<div class="table-responsive"><table class="table mb-0"><thead><tr>
<th>{{ tr('الرقم', 'Number') }}</th><th>{{ tr('الشركة', 'Tenant') }}</th><th>{{ tr('الخطة', 'Plan') }}</th>
<th>{{ tr('الإجمالي', 'Total') }}</th><th>{{ tr('المتبقي', 'Balance') }}</th><th>{{ tr('الاستحقاق', 'Due') }}</th><th>{{ tr('الحالة', 'Status') }}</th><th></th>
</tr></thead><tbody>
@forelse ($invoices as $inv)
<tr><td dir="ltr">{{ $inv->number }}</td><td>{{ $inv->tenant?->name }} <small class="muted" dir="ltr">{{ $inv->tenant?->slug }}</small></td>
<td>{{ $inv->plan?->name ?? '—' }}</td><td>{{ number_format((float) $inv->total, 2) }} {{ $inv->currency }}</td>
<td>{{ number_format($inv->balance(), 2) }}</td><td>{{ $inv->due_date?->format('Y-m-d') ?? '—' }}</td>
<td><span class="badge-soft {{ $inv->status === 'paid' ? 'badge-ok' : ($inv->status === 'past_due' ? 'badge-bad' : 'badge-warn') }}">{{ $inv->status }}</span></td>
<td><a class="bt gh sm" href="{{ route('platform.billing.show', $inv) }}">{{ tr('فتح', 'Open') }}</a></td></tr>
@empty<tr><td colspan="8" class="muted">{{ tr('لا فواتير', 'No invoices') }}</td></tr>@endforelse
</tbody></table></div>
<div class="p-3">{{ $invoices->links() }}</div></div>
@endsection
