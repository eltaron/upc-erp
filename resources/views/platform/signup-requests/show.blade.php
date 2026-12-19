@extends('platform.layout')

@section('title', tr('طلب تسجيل', 'Signup request').' — '.$request->name)

@section('content')
@php
  $price = $request->plan?->resolvedPrice($request->market);
  $statusLabel = ['pending' => tr('قيد المراجعة', 'Pending'), 'approved' => tr('معتمد', 'Approved'), 'rejected' => tr('مرفوض', 'Rejected')][$request->status] ?? $request->status;
@endphp
<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
  <h2 style="font-size:1.3rem;margin:0">{{ $request->name }}</h2>
  <span class="badge-soft {{ ['pending' => 'badge-warn', 'approved' => 'badge-ok', 'rejected' => 'badge-bad'][$request->status] ?? '' }}">{{ $statusLabel }}</span>
  <a class="bt gh sm" href="{{ route('platform.signup-requests.index') }}">{{ tr('كل الطلبات', 'All requests') }}</a>
</div>

<div class="stat-card mb-3">
  <table class="table mb-0">
    <tr><th style="width:240px">{{ tr('الباقة / نوع الحساب', 'Package / account type') }}</th>
        <td>{{ $request->plan?->name_ar ?: $request->plan?->name }} ({{ $request->account_type }})
            @if($price) — {{ number_format($price['amount']) }} {{ $price['currency'] }} / {{ tr('شهرياً', 'month') }} @endif</td></tr>
    <tr><th>{{ tr('الرابط المطلوب', 'Desired slug') }}</th><td dir="ltr">{{ $request->slug }} · /profile/{{ $request->slug }}</td></tr>
    <tr><th>{{ tr('المسؤول', 'Contact') }}</th>
        <td>{{ $request->contact_name }} · <span dir="ltr">{{ $request->contact_email }}</span>
            @if($request->contact_phone) · <span dir="ltr">{{ $request->contact_phone }}</span>@endif</td></tr>
    <tr><th>{{ tr('السوق', 'Market') }}</th><td>{{ $request->market }}</td></tr>
    @if($request->company_type)
      <tr><th>{{ tr('نوع الشركة', 'Company type') }}</th>
          <td>{{ \App\Models\SignupRequest::COMPANY_TYPES[$request->company_type]['ar'] ?? $request->company_type }}
              ({{ \App\Models\SignupRequest::COMPANY_TYPES[$request->company_type]['en'] ?? '' }})</td></tr>
    @endif
    @if($request->specializations)
      <tr><th>{{ tr('التخصصات', 'Specializations') }}</th><td>{{ implode('، ', $request->specializations) }}</td></tr>
    @endif
    <tr><th>{{ tr('مقاعد الأدوار', 'Role seats') }}</th>
        <td>
          @forelse($request->role_seats ?? [] as $role => $count)
            <span class="badge-soft">{{ \App\Models\SignupRequest::ROLE_LABELS[$role]['ar'] ?? $role }}: {{ $count }}</span>
          @empty — @endforelse
          <small class="muted">({{ tr('الإجمالي', 'total') }}: {{ $request->totalSeats() }})</small>
        </td></tr>
    @if($request->notes)
      <tr><th>{{ tr('ملاحظات', 'Notes') }}</th><td>{{ $request->notes }}</td></tr>
    @endif
    <tr><th>{{ tr('تاريخ الطلب', 'Requested') }}</th><td>{{ $request->created_at?->format('Y-m-d H:i') }}</td></tr>
    @if($request->reviewed_at)
      <tr><th>{{ tr('المراجعة', 'Reviewed') }}</th>
          <td>{{ $request->reviewer?->email }} · {{ $request->reviewed_at->format('Y-m-d H:i') }}
            @if($request->rejection_reason)<br><span class="err">{{ tr('سبب الرفض', 'Rejection reason') }}: {{ $request->rejection_reason }}</span>@endif
          </td></tr>
    @endif
    @if($request->tenant)
      <tr><th>{{ tr('الشركة المنشأة', 'Provisioned tenant') }}</th>
          <td><a href="{{ route('platform.tenants.show', $request->tenant) }}">{{ $request->tenant->name }} ({{ $request->tenant->slug }})</a>
              · <a href="{{ url('/profile/'.$request->tenant->slug) }}" target="_blank" rel="noopener">{{ tr('البروفايل العام', 'Public profile') }}</a></td></tr>
    @endif
  </table>
</div>

@if($request->isPending())
  <div class="d-flex flex-wrap gap-3 align-items-start">
    <form method="post" action="{{ route('platform.signup-requests.approve', $request) }}"
          onsubmit="return confirm('{{ tr('اعتماد الطلب وإنشاء حساب الشركة وبروفايلها العام؟', 'Approve and create the tenant account and public profile?') }}')">
      @csrf
      <button class="bt" type="submit"><i class="fa-solid fa-check"></i>
        {{ tr('اعتماد وإنشاء الحساب', 'Approve & provision') }}</button>
    </form>

    <form method="post" action="{{ route('platform.signup-requests.reject', $request) }}" class="flex-grow-1" style="max-width:520px">
      @csrf
      <label class="fl" for="rejection_reason">{{ tr('سبب الرفض', 'Rejection reason') }}</label>
      <textarea class="fc" name="rejection_reason" id="rejection_reason" rows="2" maxlength="500" required
                placeholder="{{ tr('مثال: بيانات غير مكتملة، تواصل معنا…', 'e.g. incomplete details, please contact us…') }}">{{ old('rejection_reason') }}</textarea>
      <button class="bt gh sm mt-2" type="submit" style="color:var(--bad)">
        <i class="fa-solid fa-xmark"></i> {{ tr('رفض الطلب', 'Reject request') }}</button>
    </form>
  </div>
  <p class="muted mt-3">{{ tr('عند الاعتماد يُنشأ حساب الشركة على الباقة والسوق المختارين، ويستطيع المسؤول الدخول مباشرة بالبريد وكلمة المرور التي سجّل بها.',
    'On approval the tenant is created on the chosen plan/market and the contact can sign in immediately with the email and password from signup.') }}</p>
@endif
@endsection
