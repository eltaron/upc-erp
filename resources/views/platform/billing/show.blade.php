@extends('platform.layout')
@section('title', $invoice->number)
@section('content')
<div class="pn mb-3"><div class="pn-h"><h3 dir="ltr">{{ $invoice->number }}</h3>
<span class="badge-soft {{ $invoice->status === 'paid' ? 'badge-ok' : ($invoice->status === 'past_due' ? 'badge-bad' : 'badge-warn') }}">{{ $invoice->status }}</span></div>
<div class="p-3">
  <div class="stat-grid">
    <div class="stat-card"><b>{{ $invoice->tenant?->name }}</b><span>{{ tr('الشركة', 'Tenant') }} · {{ $invoice->plan?->name }}</span></div>
    <div class="stat-card"><b>{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</b><span>{{ tr('الإجمالي شامل الضريبة', 'Total incl. tax') }} ({{ number_format((float) $invoice->amount, 2) }} + {{ number_format((float) $invoice->tax_amount, 2) }})</span></div>
    <div class="stat-card"><b>{{ number_format((float) $invoice->amount_paid, 2) }}</b><span>{{ tr('المدفوع', 'Paid') }}</span></div>
    <div class="stat-card"><b>{{ number_format($invoice->balance(), 2) }}</b><span>{{ tr('المتبقي', 'Balance') }} · {{ tr('الاستحقاق', 'Due') }} {{ $invoice->due_date?->format('Y-m-d') ?? '—' }}</span></div>
  </div>
  <p class="muted">{{ tr('الفترة', 'Period') }}: {{ $invoice->period_start?->format('Y-m-d') }} → {{ $invoice->period_end?->format('Y-m-d') }}</p>
  @if ($invoice->isOpen() || $invoice->status === 'draft')
  <form method="post" action="{{ route('platform.billing.payments.store', $invoice) }}" class="row g-2 align-items-end">@csrf
    <div class="col-md-3"><label class="fl">{{ tr('مبلغ الدفعة', 'Payment amount') }}</label><input class="fc" type="number" step="0.01" min="0.01" name="amount" value="{{ $invoice->balance() }}" required></div>
    <div class="col-md-3"><label class="fl">{{ tr('الطريقة', 'Method') }}</label>
      <select class="fc" name="method">@foreach (['bank','cash','manual','gateway'] as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="fl">{{ tr('المرجع', 'Reference') }}</label><input class="fc" name="reference" dir="ltr"></div>
    <div class="col-md-3 d-flex gap-2"><button class="bt" type="submit">{{ tr('تسجيل دفعة', 'Record payment') }}</button></div>
  </form>
  <div class="d-flex gap-2 mt-3">
    <form method="post" action="{{ route('platform.billing.mark-paid', $invoice) }}">@csrf<button class="bt gh sm" type="submit">{{ tr('تعليم كمدفوعة بالكامل', 'Mark fully paid') }}</button></form>
    <form method="post" action="{{ route('platform.billing.void', $invoice) }}">@csrf<button class="bt dg sm" type="submit">{{ tr('إلغاء الفاتورة', 'Void invoice') }}</button></form>
  </div>
  @endif
</div></div>
<div class="pn"><div class="pn-h"><h3>{{ tr('الدفعات', 'Payments') }}</h3></div>
<div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ tr('المبلغ', 'Amount') }}</th><th>{{ tr('الطريقة', 'Method') }}</th><th>{{ tr('المرجع', 'Reference') }}</th><th>{{ tr('سجّلها', 'Recorded by') }}</th><th>{{ tr('التاريخ', 'Date') }}</th></tr></thead><tbody>
@forelse ($invoice->payments as $pay)
<tr><td>{{ number_format((float) $pay->amount, 2) }} {{ $pay->currency }}</td><td>{{ $pay->method }}</td>
<td dir="ltr">{{ $pay->reference ?? '—' }}</td><td>{{ $pay->recorder?->name ?? '—' }}</td><td>{{ $pay->paid_at?->format('Y-m-d H:i') }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ tr('لا دفعات', 'No payments') }}</td></tr>@endforelse
</tbody></table></div></div>
@endsection
