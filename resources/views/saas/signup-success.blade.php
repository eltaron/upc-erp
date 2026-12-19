@extends('saas.layout')

@section('title', 'تم استلام طلبك — UPC-SaaS')

@section('content')
<section class="block">
  <div class="wrap" style="max-width:720px;text-align:center">
    <div class="card" style="padding:44px 30px">
      <svg width="72" height="72" viewBox="0 0 48 48" role="img" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="#e6f4ea"/><path d="M14 25l7 7 13-15" fill="none" stroke="#1a936f" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <h1 style="margin:16px 0 8px">تم استلام طلبك بنجاح</h1>
      @if(session('signup_name'))
        <p>شكراً <strong>{{ session('signup_name') }}</strong> — طلبك قيد المراجعة الآن
           @if(session('signup_slug'))(الرابط المطلوب: <span dir="ltr">/profile/{{ session('signup_slug') }}</span>)@endif.</p>
      @else
        <p>طلبك قيد المراجعة الآن من فريق المنصة.</p>
      @endif
      <p>بمجرد اعتماد الطلب سيُفعَّل حسابك وبروفايلك العام، وتسجّل الدخول بالبريد وكلمة المرور
         التي اخترتها في نموذج التسجيل. سنراجع البيانات يدوياً للتأكد من جدية الطلبات.</p>
      <p class="hint" dir="ltr">Your request is pending review. Once approved, your account and public profile
         are activated and you sign in with the email and password you chose.</p>
      <div style="margin-top:26px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a class="btn" href="{{ url('/') }}">العودة للرئيسية — Home</a>
        <a class="btn dark" href="{{ route('erp.login') }}">تسجيل الدخول — Sign in</a>
      </div>
    </div>
  </div>
</section>
@endsection
