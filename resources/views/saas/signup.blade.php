@extends('saas.layout')

@section('title', 'إنشاء حساب UPC-SaaS — سجّل شركتك أو حسابك كمهندس')
@section('description', 'سجّل طلب إنشاء حساب في UPC-SaaS: مهندس، شركة مقاولات، شركة عقارات، أو الاثنان معاً. تتم مراجعة الطلب واعتماده من فريق المنصة.')

@section('content')
<section class="hero" style="padding:52px 0 44px">
  <div class="wrap">
    <h1>إنشاء حساب في UPC-SaaS</h1>
    <p>املأ بياناتك وسيراجع فريق المنصة طلبك ويعتمده، ثم تسجّل الدخول مباشرة بلوحتك وبروفايلك العام.</p>
    <p class="en" dir="ltr" style="text-align:start">Tell us about your company or yourself as an engineer. Our team reviews and approves
       your request, then you sign in straight to your panel and public profile.</p>
  </div>
</section>

<section class="block">
  <div class="wrap" style="max-width:860px">
    @if($errors->any())
      <div class="alert bad">
        <strong>{{ tr('راجع الحقول التالية:', 'Please review the following:') }}</strong>
        <ul style="margin:8px 0 0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif

    <form method="post" action="{{ route('saas.signup.store') }}" class="card" id="signup-form">
      @csrf

      <div class="field">
        <label class="fl" for="plan">نوع الحساب / الباقة <small>· Account type / package</small></label>
        <select name="plan" id="plan" required>
          <option value="">— اختر الباقة · Choose a package —</option>
          @foreach($plans as $plan)
            @php $sa = $plan->resolvedPrice('SA'); $eg = $plan->resolvedPrice('EG'); @endphp
            <option value="{{ $plan->slug }}" data-account-type="{{ $plan->account_type }}"
              @selected(old('plan', $selected?->slug) === $plan->slug)>
              {{ $plan->name_ar ?: $plan->name }} — {{ $plan->name }}
              ({{ number_format($sa['amount']) }} {{ $sa['currency'] }} / {{ number_format($eg['amount']) }} {{ $eg['currency'] }} شهرياً)
            </option>
          @endforeach
        </select>
        @error('plan')<div class="err">{{ $message }}</div>@enderror
      </div>

      <div class="grid c2">
        <div class="field">
          <label class="fl" for="name">اسم الشركة أو المهندس <small>· Company / engineer name</small></label>
          <input name="name" id="name" value="{{ old('name') }}" required maxlength="160">
          @error('name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="slug">الرابط الخاص المطلوب <small>· Desired slug</small></label>
          <input name="slug" id="slug" value="{{ old('slug') }}" required maxlength="63"
                 pattern="[a-z0-9]+(?:-[a-z0-9]+)*" dir="ltr" placeholder="my-company">
          <div class="hint">حروف إنجليزية صغيرة وأرقام وشرطات — سيكون رابط بروفايلك العام: <span dir="ltr">/profile/&lt;slug&gt;</span></div>
          @error('slug')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="contact_name">اسم المسؤول <small>· Contact name</small></label>
          <input name="contact_name" id="contact_name" value="{{ old('contact_name') }}" required maxlength="160">
          @error('contact_name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="contact_email">البريد الإلكتروني (للدخول) <small>· Email (sign-in)</small></label>
          <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email') }}" required maxlength="160" dir="ltr">
          @error('contact_email')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="contact_phone">رقم الجوال / واتساب <small>· Phone / WhatsApp</small></label>
          <input name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}" required maxlength="40" dir="ltr">
          @error('contact_phone')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="market">السوق <small>· Market</small></label>
          <select name="market" id="market" required>
            @foreach($markets as $code => $market)
              <option value="{{ $code }}" @selected(old('market', 'SA') === $code)>
                {{ $market['name_ar'] ?? $market['name'] }} — {{ $market['name'] }} ({{ $market['currency'] }})
              </option>
            @endforeach
          </select>
          @error('market')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="password">كلمة المرور <small>· Password</small></label>
          <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password">
          <div class="hint">8 أحرف على الأقل — تُحفظ مشفّرة ولا تظهر لأحد.</div>
          @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label class="fl" for="password_confirmation">تأكيد كلمة المرور <small>· Confirm password</small></label>
          <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password">
        </div>
      </div>

      <div id="company-fields">
        <div class="field">
          <label class="fl" for="company_type">نوع الشركة <small>· Company type</small></label>
          <select name="company_type" id="company_type">
            <option value="">— اختر نوع الشركة · Choose company type —</option>
            @foreach($companyTypes as $value => $label)
              <option value="{{ $value }}" @selected(old('company_type') === $value)>{{ $label['ar'] }} — {{ $label['en'] }}</option>
            @endforeach
          </select>
          @error('company_type')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label class="fl">التخصصات <small>· Specializations</small></label>
          <div class="checks">
            @foreach($specializations as $spec)
              <label><input type="checkbox" name="specializations[]" value="{{ $spec }}"
                @checked(in_array($spec, old('specializations', []), true))> {{ $spec }}</label>
            @endforeach
          </div>
          <input name="specializations_other" value="{{ old('specializations_other') }}" maxlength="200"
                 placeholder="تخصص آخر · Other specialization" style="margin-top:10px">
        </div>

        <div class="field">
          <label class="fl">عدد المستخدمين لكل دور <small>· Users per role type</small></label>
          <div class="seats">
            @foreach($roleLabels as $role => $label)
              <div>
                <label class="fl" for="seat-{{ $role }}" style="font-size:.9rem">{{ $label['ar'] }} <small>· {{ $label['en'] }}</small></label>
                <input type="number" name="role_seats[{{ $role }}]" id="seat-{{ $role }}" min="0" max="1000"
                       value="{{ old('role_seats.'.$role, $role === 'admin' ? 1 : 0) }}">
              </div>
            @endforeach
          </div>
          <div class="hint">يساعدنا على تجهيز أدوار فريقك من أول يوم — يمكنك تعديلها لاحقاً من لوحتك.</div>
          @error('role_seats')<div class="err">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="field">
        <label class="fl" for="notes">ملاحظات (اختياري) <small>· Notes (optional)</small></label>
        <textarea name="notes" id="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea>
      </div>

      <button class="btn" type="submit" style="width:100%">إرسال طلب إنشاء الحساب — Submit signup request</button>
      <p class="hint" style="text-align:center;margin-top:12px">
        بإرسال الطلب أنت توافق على مراجعة بياناتك من فريق المنصة قبل تفعيل الحساب.<br>
        <span dir="ltr">By submitting, you agree that our team reviews your details before activating the account.</span>
      </p>
    </form>
  </div>
</section>

@push('scripts')
<script>
(function () {
  var plan = document.getElementById('plan');
  var company = document.getElementById('company-fields');
  function sync() {
    var opt = plan.options[plan.selectedIndex];
    var isEngineer = opt && opt.dataset.accountType === 'engineer';
    company.style.display = isEngineer ? 'none' : '';
  }
  plan.addEventListener('change', sync);
  sync();
})();
</script>
@endpush
@endsection
