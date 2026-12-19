@extends('platform.layout')
@section('title', tr('شركة جديدة', 'New Tenant'))
@section('content')
<div class="pn"><div class="pn-h"><h3>{{ tr('إنشاء شركة عميل جديدة', 'Provision a new tenant') }}</h3></div>
<form method="post" action="{{ route('platform.tenants.store') }}" class="p-3">@csrf
  <div class="row g-3">
    <div class="col-md-6"><label class="fl">{{ tr('اسم الشركة', 'Company name') }} *</label><input class="fc" name="name" value="{{ old('name') }}" required></div>
    <div class="col-md-6"><label class="fl">Slug *</label><input class="fc" name="slug" dir="ltr" value="{{ old('slug') }}" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required><small class="muted">{{ tr('يُستخدم في الـ subdomain', 'Used as the subdomain') }}</small></div>
    <div class="col-md-6"><label class="fl">{{ tr('الخطة', 'Plan') }} *</label>
      <select class="fc" name="plan_id" required>@foreach ($plans as $plan)<option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} — @foreach ($plan->prices as $price){{ number_format($price->price_monthly, 0) }} {{ $price->currency }} ({{ $price->market }}){{ ! $loop->last ? ' · ' : '' }}@endforeach/{{ tr('شهر', 'mo') }} ({{ tr('تجربة', 'trial') }} {{ $plan->trial_days ?? 14 }} {{ tr('يوم', 'days') }})</option>@endforeach</select></div>
    <div class="col-md-6"><label class="fl">{{ tr('السوق / التسعير', 'Market / pricing') }}</label>
      <select class="fc" name="market">@foreach ($markets as $code => $m)<option value="{{ $code }}" @selected(old('market', config('saas.default_market')) === $code)>{{ tr($m['name_ar'], $m['name']) }} — {{ $m['currency'] }} · {{ tr('ضريبة', 'VAT') }} {{ $m['vat_rate'] }}%</option>@endforeach</select></div>
    <div class="col-md-6"><label class="fl">{{ tr('بريد مدير الشركة', 'Tenant admin email') }} *</label><input class="fc" type="email" name="admin_email" dir="ltr" value="{{ old('admin_email') }}" required></div>
    <div class="col-md-6"><label class="fl">{{ tr('اسم المدير', 'Admin name') }}</label><input class="fc" name="admin_name" value="{{ old('admin_name') }}"></div>
    <div class="col-md-6"><label class="fl">{{ tr('كلمة مرور المدير (اختياري)', 'Admin password (optional)') }}</label><input class="fc" type="password" name="admin_password" dir="ltr" autocomplete="new-password"><small class="muted">{{ tr('اتركها فارغة لتوليد واحدة تظهر مرة واحدة', 'Leave empty to generate one shown once') }}</small></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="bt" type="submit">{{ tr('إنشاء الشركة', 'Create tenant') }}</button><a class="bt gh" href="{{ route('platform.tenants.index') }}">{{ tr('إلغاء', 'Cancel') }}</a></div>
</form></div>
@endsection
