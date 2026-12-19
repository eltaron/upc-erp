@extends('saas.layout')

@section('title', 'باقات UPC-SaaS — مهندس، مقاولات، عقارات، أو الاثنان معاً')
@section('description', 'باقات UPC-SaaS الأربع بأسعار شهرية للسعودية (SAR) ومصر (EGP): حساب مهندس، شركة مقاولات، شركة عقارات، مقاولات وعقارات معاً.')

@section('content')
<section class="hero" style="padding:52px 0 44px">
  <div class="wrap">
    <h1>باقات UPC-SaaS</h1>
    <p>اختر نوع الحساب المناسب لشغلك. الأسعار شهرية قبل ضريبة القيمة المضافة،
       مع فترة تجريبية مجانية بعد اعتماد طلبك.</p>
    <p class="en" dir="ltr" style="text-align:start">Pick the account type that fits your work. Monthly prices before VAT,
       with a free trial after your request is approved.</p>
  </div>
</section>

<section class="block">
  <div class="wrap">
    <div class="grid c4">
      @foreach($plans as $plan)
        @include('saas.partials.plan-card', ['plan' => $plan])
      @endforeach
    </div>
    <p class="hint" style="margin-top:24px">تبحث عن باقات خدمات شركة UPC نفسها (تنفيذ ومقاولات)؟
      <a href="{{ route('site.packages.index') }}">باقات خدمات UPC</a> ·
      <span dir="ltr">Looking for UPC's own contracting service packages? See <a href="{{ route('site.packages.index') }}">UPC service packages</a>.</span></p>
  </div>
</section>
@endsection
