@extends('platform.layout')
@section('title', tr('تعديل اشتراك', 'Edit Subscription'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ $subscription->tenant?->name }} — {{ $subscription->plan?->name }}</h3></div>
<form method="post" action="{{ route('platform.subscriptions.update', $subscription) }}" class="p-3">@csrf @method('PUT')
  <p class="muted">{{ tr('تغيير الخطة ينشئ سجل اشتراك جديدًا ويحتفظ بالسابق في السجل. تعديل الحالة أو التواريخ فقط يحدّث السجل الحالي.', 'Changing the plan creates a new subscription row and keeps the previous one in history. Status/date-only edits update the current row.') }}</p>
  <div class="row g-3">
    <div class="col-md-6"><label class="fl">{{ tr('الخطة', 'Plan') }} *</label>
      <select class="fc" name="plan_id" required>@foreach ($plans as $plan)
        <option value="{{ $plan->id }}" @selected(old('plan_id', $subscription->plan_id) == $plan->id)>{{ $plan->name }} — {{ number_format($plan->price_monthly, 0) }} {{ $plan->currency }}{{ $plan->is_active ? '' : ' ('.tr('موقوفة', 'inactive').')' }}</option>
      @endforeach</select></div>
    <div class="col-md-6"><label class="fl">{{ tr('الحالة', 'Status') }} *</label>
      <select class="fc" name="status" required>@foreach ($statuses as $s)<option value="{{ $s }}" @selected(old('status', $subscription->status) === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="fl">{{ tr('نهاية التجربة', 'Trial ends') }}</label>
      <input class="fc" type="date" name="trial_ends_at" value="{{ old('trial_ends_at', $subscription->trial_ends_at?->format('Y-m-d')) }}"></div>
    <div class="col-md-4"><label class="fl">{{ tr('بداية الفترة', 'Period start') }}</label>
      <input class="fc" type="date" name="current_period_start" value="{{ old('current_period_start', $subscription->current_period_start?->format('Y-m-d')) }}"></div>
    <div class="col-md-4"><label class="fl">{{ tr('نهاية الفترة', 'Period end') }}</label>
      <input class="fc" type="date" name="current_period_end" value="{{ old('current_period_end', $subscription->current_period_end?->format('Y-m-d')) }}"></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="bt" type="submit">{{ tr('حفظ', 'Save') }}</button><a class="bt gh" href="{{ route('platform.subscriptions.index') }}">{{ tr('إلغاء', 'Cancel') }}</a></div>
</form></div>
@endsection
