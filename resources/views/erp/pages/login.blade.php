@extends('layouts.app')

@section('title', 'تسجيل الدخول | UPC ERP')
@section('body')data-scope="erp" data-title-en="Sign in | UPC ERP"@endsection

@push('styles')
<style>@verbatim.shake { animation: shake .4s; } @keyframes shake { 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }@endverbatim</style>
@endpush

@section('content')
  <div class="auth">
    <div class="auth-art">
      <a href="{{ url('/') }}"><img src="{{ asset('assets/img/brand/logo-light.png') }}" alt="UPC" style="height:64px"></a>
      <div>
        <h1 data-en="One platform to run <span style='color:var(--orange)'>UPC</span>">منصة واحدة لإدارة <span style="color:var(--orange)">UPC</span> بالكامل</h1>
        <p data-en="Projects, finance, HR, procurement, CRM and full control over the company website — in one place.">المشاريع، المالية، الموارد البشرية، المشتريات، إدارة العملاء CRM والتحكم الكامل في الموقع الإلكتروني — في مكان واحد.</p>
        <ul class="feats">
          <li><i class="fa-solid fa-diagram-project"></i><span data-en="Projects, site reports, RFIs & QA/QC">المشاريع والتقارير اليومية وRFI والجودة</span></li>
          <li><i class="fa-solid fa-bullseye"></i><span data-en="CRM: leads, pipeline, contacts & quotations">CRM: الفرص ومسار الصفقات وجهات الاتصال والعروض</span></li>
          <li><i class="fa-solid fa-sliders"></i><span data-en="Website CMS: projects, services, certificates & content">إدارة محتوى الموقع: المشاريع والخدمات والشهادات</span></li>
          <li><i class="fa-solid fa-user-shield"></i><span data-en="Role-based permissions & activity log">صلاحيات حسب الدور وسجل نشاط كامل</span></li>
        </ul>
      </div>
      <small style="color:rgba(255,255,255,.4)">© 2026 Ultra Progress Contracting</small>
      <div class="aa-outline"></div>
      <div class="aa-arch"><img src="{{ asset('assets/img/brochure/vision.jpg') }}" alt=""></div>
    </div>
    <div class="auth-form">
      <div class="auth-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <a href="{{ url('/') }}" class="muted" style="font-size:.85rem"><i class="fa-solid fa-arrow-right"></i> <span data-en="Website">الموقع</span></a>
          <button class="tb-btn" data-lang-toggle><span data-lang-label>EN</span></button>
        </div>
        <div class="kick" data-en="Staff ERP">نظام ERP للموظفين</div>
        <h2 data-en="Welcome back">مرحباً بعودتك</h2>
        <p class="muted mb-4" data-en="Sign in with your company account.">سجّل الدخول بحساب الشركة.</p>
        <form id="loginForm" method="POST" action="{{ route('erp.login') }}" novalidate>
          @csrf
          <div class="fg"><label class="fl" for="lEmail" data-en="Email">البريد الإلكتروني</label><input class="fc" id="lEmail" name="email" value="{{ old('email') }}" type="email" dir="ltr" autocomplete="username" required></div>
          <div class="fg"><label class="fl" for="lPass" data-en="Password">كلمة المرور</label>
            <div class="position-relative"><input class="fc" id="lPass" name="password" type="password" dir="ltr" autocomplete="current-password" required><button type="button" id="lEye" class="ia position-absolute" style="top:9px;inset-inline-end:8px" aria-label="show"><i class="fa-regular fa-eye"></i></button></div></div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <label class="sw"><input type="checkbox" id="lRemember" name="remember" value="1" checked><span class="tr"></span><span data-en="Remember me">تذكرني</span></label>
            <a href="#" onclick="UPC.alert(UPC.tr('استعادة كلمة المرور','Password reset'),UPC.tr('تواصل مع مدير النظام لإعادة تعيين كلمة المرور.','Contact the system admin to reset your password.'));return false" style="font-size:.85rem" data-en="Forgot password?">نسيت كلمة المرور؟</a>
          </div>
          <div id="lErr" class="{{ $errors->any() ? '' : 'd-none' }} mb-3" style="color:var(--bad);font-size:.85rem"><i class="fa-solid fa-circle-exclamation"></i> <span data-en="Invalid email or password">البريد أو كلمة المرور غير صحيحة</span></div>
          <button class="bt or" type="submit"><i class="fa-solid fa-right-to-bracket"></i><span data-en="Sign in">تسجيل الدخول</span></button>
        </form>
        @unless (app()->isProduction())
        <div class="auth-demo">
          <b style="color:var(--navy)" data-en="Demo accounts:">حسابات تجريبية:</b><br>
          <button data-demo="admin@ultra-progress.com" data-pass="admin123" data-en="Admin">مدير النظام</button>
          <button data-demo="pm@ultra-progress.com" data-pass="pm123" data-en="Project manager">مدير مشاريع</button>
          <button data-demo="sales@ultra-progress.com" data-pass="sales123" data-en="Sales / CRM">مبيعات CRM</button>
          <button data-demo="finance@ultra-progress.com" data-pass="fin123" data-en="Accountant">محاسب</button>
          <button data-demo="hr@ultra-progress.com" data-pass="hr123" data-en="HR">موارد بشرية</button>
          <button data-demo="web@ultra-progress.com" data-pass="web123" data-en="Website editor">محرر الموقع</button>
          <button data-demo="site@ultra-progress.com" data-pass="site123" data-en="Site engineer">مهندس موقع</button>
          <button data-demo="worker@ultra-progress.com" data-pass="worker123" data-en="Site worker">عامل / فني</button>
        </div>
        @endunless
      </div>
    </div>
  </div>
  
  
  
@endsection

@push('scripts')
<script>
@verbatimUPC.app.login({ scope: 'erp', coll: 'users', next: 'dashboard' });@endverbatim
</script>
@endpush
