@extends('layouts.app')

@section('title', 'دخول العملاء | UPC')
@section('body')data-scope="portal" data-title-en="Client sign in | UPC"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/portal.css') }}">
@endpush

@section('content')
  <div class="auth">
    <div class="auth-art">
      <a href="{{ url('/') }}"><img src="{{ asset('assets/img/brand/logo-light.png') }}" alt="UPC" style="height:64px"></a>
      <div>
        <h1 data-en="Your project, <span style='color:var(--orange)'>clear</span> at every step">مشروعك <span style="color:var(--orange)">واضح</span> في كل خطوة</h1>
        <p data-en="The UPC client portal gives you live visibility over your project — progress, site updates, invoices and documents — and a direct line to our team.">بوابة عملاء UPC تمنحك متابعة مباشرة لمشروعك — نسبة الإنجاز وتحديثات الموقع والفواتير والمستندات — وتواصلاً مباشراً مع فريقنا.</p>
        <ul class="feats">
          <li><i class="fa-solid fa-chart-line"></i><span data-en="Live progress, milestones & site photos">نسبة الإنجاز والمراحل وصور الموقع أولاً بأول</span></li>
          <li><i class="fa-solid fa-file-invoice-dollar"></i><span data-en="Invoices, payments & bank transfer notices">الفواتير والمدفوعات وإشعارات التحويل</span></li>
          <li><i class="fa-solid fa-folder-open"></i><span data-en="Contracts, drawings & approved submittals">العقود والمخططات والعروض الفنية المعتمدة</span></li>
          <li><i class="fa-solid fa-headset"></i><span data-en="Change requests, maintenance & support">طلبات التعديل والصيانة والدعم</span></li>
        </ul>
      </div>
      <small style="color:rgba(255,255,255,.4)">© 2026 Ultra Progress Contracting</small>
      <div class="aa-outline"></div>
      <div class="aa-arch"><img src="{{ asset('assets/img/brochure/mission.jpg') }}" alt=""></div>
    </div>
    <div class="auth-form">
      <div class="auth-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <a href="{{ url('/') }}" class="muted" style="font-size:.85rem"><i class="fa-solid fa-arrow-right"></i> <span data-en="Website">الموقع</span></a>
          <button class="tb-btn" data-lang-toggle><span data-lang-label>EN</span></button>
        </div>
        <div class="kick" data-en="Client portal">بوابة العملاء</div>
        <h2 data-en="Welcome">أهلاً بك</h2>
        <p class="muted mb-4" data-en="Sign in with the account provided by your project manager.">سجّل الدخول بالحساب المرسل إليك من مدير مشروعك.</p>
        <form id="loginForm" method="POST" action="{{ route('portal.login') }}" novalidate>
          @csrf
          <div class="fg"><label class="fl" for="lEmail" data-en="Email">البريد الإلكتروني</label><input class="fc" id="lEmail" name="email" value="{{ old('email') }}" type="email" dir="ltr" autocomplete="username" required></div>
          <div class="fg"><label class="fl" for="lPass" data-en="Password">كلمة المرور</label>
            <div class="position-relative"><input class="fc" id="lPass" name="password" type="password" dir="ltr" autocomplete="current-password" required><button type="button" id="lEye" class="ia position-absolute" style="top:9px;inset-inline-end:8px" aria-label="show"><i class="fa-regular fa-eye"></i></button></div></div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <label class="sw"><input type="checkbox" id="lRemember" name="remember" value="1" checked><span class="tr"></span><span data-en="Remember me">تذكرني</span></label>
            <a href="#" id="forgot" style="font-size:.85rem" data-en="Forgot password?">نسيت كلمة المرور؟</a>
          </div>
          <div id="lErr" class="{{ $errors->any() ? '' : 'd-none' }} mb-3" style="color:var(--bad);font-size:.85rem"><i class="fa-solid fa-circle-exclamation"></i> <span data-en="Invalid email or password, or portal access is not enabled">البريد أو كلمة المرور غير صحيحة، أو لم يتم تفعيل البوابة لحسابك</span></div>
          <button class="bt or" type="submit"><i class="fa-solid fa-right-to-bracket"></i><span data-en="Sign in">تسجيل الدخول</span></button>
        </form>
        <p class="mt-3 mb-0" style="font-size:.88rem"><span class="muted" data-en="Not a client yet?">لست عميلاً بعد؟</span> <a href="{{ url('contact') }}" style="font-weight:600;color:var(--orange-ink)" data-en="Request a quote">اطلب عرض سعر</a></p>
        @unless (app()->isProduction())
        <div class="auth-demo">
          <b style="color:var(--navy)" data-en="Demo client accounts (password client123):">حسابات عملاء تجريبية (كلمة المرور client123):</b><br>
          <button data-demo="client@bunat.sa" data-pass="client123" data-en="Bunat Al-Emarah">بنات الإمارة</button>
          <button data-demo="hamad@example.com" data-pass="client123" data-en="Hamad Al-Athath">حمد العثاث</button>
          <button data-demo="salman@example.com" data-pass="client123" data-en="Salman Al-Balawi">سلمان البلوي</button>
        </div>
        @endunless
      </div>
    </div>
  </div>
  
  
  
@endsection

@push('scripts')
<script>
@verbatim
    if (UPC.session.get('portal')) location.replace('./');
    UPC.app.login({ scope: 'portal', coll: 'clients', next: './' });
    document.getElementById('forgot').addEventListener('click', ev => { ev.preventDefault(); const s = UPC.store.get('settings'); UPC.alert(UPC.tr('استعادة كلمة المرور', 'Password reset'), UPC.tr('تواصل مع مدير مشروعك أو على ', 'Contact your project manager or call ') + s.phone); });
  @endverbatim
</script>
@endpush
