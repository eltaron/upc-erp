<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ tr('لوحة موقعي', 'My site panel') }} | {{ $tenant->branding()['name'] }}</title>
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap'.(is_rtl() ? '.rtl' : '').'.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
  <script>window.UPC_BOOT = @json(\App\Support\Boot::erp());</script>
  <style>
    .wrap{max-width:1180px;margin:0 auto;padding:28px 20px 60px}
    .fc{width:100%;height:40px;border:1px solid var(--line-n);border-radius:var(--r);padding:0 12px;background:#fff;font-family:inherit}
    textarea.fc{height:auto;padding:10px 12px}
    label.fl{display:block;font-weight:700;color:var(--navy);margin-bottom:6px;font-size:.88rem}
    .theme-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
    .theme-card{border:2px solid var(--line);border-radius:var(--r-lg);padding:16px;cursor:pointer;background:#fff}
    .theme-card:has(input:checked){border-color:var(--navy);box-shadow:0 0 0 3px rgba(11,23,54,.12)}
    .swatches{display:flex;gap:6px;margin:10px 0}.swatches i{width:34px;height:34px;border-radius:9px;border:1px solid rgba(0,0,0,.12)}
    .url-box{display:flex;gap:8px;flex-wrap:wrap;align-items:center;background:var(--sand);border-radius:var(--r);padding:12px 14px}
    .url-box code{flex:1;min-width:220px;word-break:break-all}
  </style>
</head>
<body class="app"><div class="wrap">
  <header class="d-flex flex-wrap align-items-center gap-3 mb-4">
    @if ($tenant->logo_path)<img src="{{ $tenant->logo_path }}" alt="" style="height:44px">@endif
    <div class="flex-grow-1"><h1 style="font-size:1.5rem;margin:0">{{ tr('لوحة موقعي العام', 'My public site panel') }}</h1>
    <small class="muted">{{ $tenant->branding()['name'] }} · <span dir="ltr">{{ $tenant->slug }}</span>
      @if($plan)· {{ $plan->displayName() }}@endif</small></div>
    <a class="bt gh sm" href="{{ route('erp.dashboard') }}">{{ tr('العودة للـ ERP', 'Back to ERP') }}</a>
    <a class="bt gh sm" href="{{ route('erp.billing') }}">{{ tr('الاشتراك والباقة', 'Subscription & package') }}</a>
    <form method="post" action="{{ route('erp.logout') }}">@csrf<button class="bt sm" type="submit">{{ tr('تسجيل الخروج', 'Sign out') }}</button></form>
  </header>

  @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('رابطك العام', 'Your public URL') }}</h3></div><div class="p-3">
    <div class="url-box">
      <code dir="ltr" id="publicUrl">{{ $tenant->siteUrl() }}</code>
      <button type="button" class="bt sm" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('publicUrl').textContent.trim());this.textContent='{{ tr('تم النسخ ✓', 'Copied ✓') }}'">{{ tr('نسخ الرابط', 'Copy URL') }}</button>
      <a class="bt gh sm" target="_blank" rel="noopener" href="{{ $tenant->siteUrl() }}">{{ tr('معاينة الموقع', 'Preview site') }}</a>
      <a class="bt gh sm" target="_blank" rel="noopener" href="{{ $profile->publicUrl() }}">{{ tr('معاينة البروفايل', 'Preview profile') }}</a>
      @if($tenant->isEngineerAccount())<a class="bt gh sm" target="_blank" rel="noopener" href="{{ route('profiles.cv', $profile->slug) }}">{{ tr('معاينة CV', 'Preview CV') }}</a>@endif
    </div>
    <p class="muted mt-2 mb-0">{{ $tenant->isSitePublished()
      ? tr('موقعك منشور الآن — أي تعديل هنا يظهر فوراً على الصفحة العامة.', 'Your site is published — every change here appears immediately on the public page.')
      : tr('موقعك غير منشور حالياً (أو الحساب موقوف) — الصفحة العامة ترجع 404.', 'Your site is currently unpublished (or the account is suspended) — the public page returns 404.') }}</p>
  </div></div>

  <form method="post" action="{{ route('erp.site-panel.update') }}" enctype="multipart/form-data">
    @csrf
    <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('الثيم والمظهر', 'Theme & appearance') }}</h3></div><div class="p-3">
      <div class="theme-grid">
        @foreach($themes as $slug => $t)
        <label class="theme-card">
          <input type="radio" name="theme" value="{{ $slug }}" @checked($theme === $slug)>
          <strong>{{ tr($t['name_ar'], $t['name_en']) }}</strong>
          <span class="swatches">
            <i style="background:{{ $t['vars']['--site-primary'] }}"></i>
            <i style="background:{{ $t['vars']['--site-accent'] }}"></i>
            <i style="background:{{ $t['vars']['--site-bg'] }}"></i>
          </span>
          <small class="muted">{{ tr($t['desc_ar'], $t['desc_en']) }}</small>
        </label>
        @endforeach
      </div>
      <div class="row g-3 mt-1">
        <div class="col-md-4"><label class="fl">{{ tr('اللون الأساسي (اختياري)', 'Primary colour (optional)') }}</label>
          <input class="fc" name="primary_color" dir="ltr" placeholder="#0B1736" value="{{ $tenant->primary_color }}">
          <small class="muted">{{ tr('اتركه فارغاً لاستخدام لون الثيم الافتراضي.', 'Leave empty to use the theme default colour.') }}</small></div>
        <div class="col-md-4"><label class="fl">{{ tr('رابط الشعار', 'Logo URL / path') }}</label>
          <input class="fc" name="logo_path" dir="ltr" value="{{ $tenant->logo_path }}" placeholder="/assets/img/logo.png"></div>
        <div class="col-md-4"><label class="fl">{{ tr('أو ارفع شعاراً', 'Or upload a logo') }}</label>
          <input class="fc" type="file" name="logo" accept="image/*"></div>
        <div class="col-md-6"><label class="fl">{{ tr('اسم العرض', 'Display name') }}</label>
          <input class="fc" name="display_name" value="{{ $tenant->display_name ?: $tenant->name }}"></div>
        <div class="col-md-6"><label class="fl">{{ tr('العنوان الرئيسي / المسمى', 'Headline') }}</label>
          <input class="fc" name="headline" value="{{ $profile->headline }}"></div>
        <div class="col-12"><label class="fl">{{ tr('نبذة تعريفية', 'Bio / about') }}</label>
          <textarea class="fc" name="bio" rows="4">{{ $profile->bio }}</textarea></div>
        <div class="col-12">
          <input type="hidden" name="site_published" value="0">
          <label><input type="checkbox" name="site_published" value="1" @checked($tenant->site_published ?? true)>
            {{ tr('نشر الموقع العام', 'Publish the public site') }}</label>
        </div>
      </div>
    </div></div>

    <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('بيانات التواصل والسوشيال', 'Contact & socials') }}</h3></div><div class="p-3">
      <div class="row g-3">
        <div class="col-md-4"><label class="fl">{{ tr('الموقع / المدينة', 'Location') }}</label>
          <input class="fc" name="location" value="{{ $profile->location }}"></div>
        <div class="col-md-4"><label class="fl">{{ tr('البريد', 'Email') }}</label>
          <input class="fc" name="email" dir="ltr" value="{{ $profile->email }}"></div>
        <div class="col-md-4"><label class="fl">{{ tr('الهاتف', 'Phone') }}</label>
          <input class="fc" name="phone" dir="ltr" value="{{ $profile->phone }}"></div>
        @foreach(['linkedin'=>'LinkedIn','website'=>tr('الموقع','Website'),'whatsapp'=>'WhatsApp','x'=>'X','instagram'=>'Instagram'] as $net => $label)
        <div class="col-md-4"><label class="fl">{{ $label }}</label>
          <input class="fc" name="socials[{{ $net }}]" dir="ltr" placeholder="https://…" value="{{ $profile->socials[$net] ?? '' }}"></div>
        @endforeach
      </div>
      <button class="bt mt-3" type="submit">{{ tr('حفظ المظهر والبيانات', 'Save appearance & details') }}</button>
    </div></div>
  </form>

  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('وحدات الـ ERP في باقتك', 'ERP modules in your package') }}</h3></div><div class="p-3">
    @php($modules = $plan?->modules ?? ['*'])
    @if(in_array('*', (array) $modules, true))
      <p class="mb-2">{{ tr('باقتك تشمل كل الوحدات.', 'Your package includes every module.') }}</p>
    @else
      <p class="mb-2">@foreach((array) $modules as $m)<span class="badge-soft" style="display:inline-block;padding:2px 10px;border-radius:999px;background:var(--sand);margin:2px">{{ $m }}</span>@endforeach</p>
    @endif
    <a class="bt gh sm" href="{{ route('erp.dashboard') }}">{{ tr('فتح لوحة ERP', 'Open ERP dashboard') }}</a>
    <a class="bt gh sm" href="{{ route('erp.billing') }}">{{ tr('تفاصيل الباقة والمقاعد', 'Package & seats details') }}</a>
  </div></div>

  @if($canServices)
  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('خدماتي', 'My services') }}</h3></div><div class="p-3">
    @foreach($services as $service)
    <form method="post" action="{{ route('erp.site-panel.services.update', $service->id) }}" class="row g-2 align-items-end mb-3">
      @csrf @method('PUT')
      <div class="col-md-3"><label class="fl">{{ tr('الخدمة', 'Service') }}</label>
        <input class="fc" name="title" required value="{{ $service->getTranslation('title', 'ar', false) }}"></div>
      <div class="col-md-3"><label class="fl">{{ tr('الوصف', 'Description') }}</label>
        <input class="fc" name="text" value="{{ $service->getTranslation('text', 'ar', false) }}"></div>
      <div class="col-md-2"><label class="fl">{{ tr('السعر', 'Price') }}</label>
        <input class="fc" name="price" type="number" step="0.01" min="0"
          value="{{ $packages->firstWhere('service_id', $service->id)?->price }}"></div>
      <div class="col-md-2">
        <input type="hidden" name="published" value="0">
        <label><input type="checkbox" name="published" value="1" @checked($service->published)> {{ tr('منشورة', 'Published') }}</label></div>
      <div class="col-md-2"><button class="bt sm" type="submit">{{ tr('حفظ', 'Save') }}</button></div>
    </form>
    @endforeach
    <form method="post" action="{{ route('erp.site-panel.services.store') }}" class="row g-2 align-items-end">
      @csrf
      <div class="col-md-3"><label class="fl">{{ tr('خدمة جديدة', 'New service') }}</label>
        <input class="fc" name="title" required placeholder="{{ tr('مثال: مقاولات عامة', 'e.g. General contracting') }}"></div>
      <div class="col-md-3"><label class="fl">{{ tr('الوصف', 'Description') }}</label><input class="fc" name="text"></div>
      <div class="col-md-2"><label class="fl">{{ tr('السعر', 'Price') }}</label>
        <input class="fc" name="price" type="number" step="0.01" min="0"></div>
      <div class="col-md-2"><input type="hidden" name="published" value="1">
        <span class="muted">{{ $tenant->currency }}</span></div>
      <div class="col-md-2"><button class="bt sm" type="submit">{{ tr('إضافة خدمة', 'Add service') }}</button></div>
    </form>
  </div></div>

  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('باقات خدماتي', 'My service packages') }}</h3></div><div class="p-3">
    @foreach($packages as $package)
    <form method="post" action="{{ route('erp.site-panel.packages.update', $package->id) }}" class="row g-2 align-items-end mb-3">
      @csrf @method('PUT')
      <div class="col-md-3"><label class="fl">{{ tr('الباقة', 'Package') }}</label>
        <input class="fc" name="name" required value="{{ $package->name }}">
        <input class="fc mt-1" name="name_ar" value="{{ $package->name_ar }}" placeholder="{{ tr('الاسم بالعربي', 'Arabic name') }}"></div>
      <div class="col-md-3"><label class="fl">{{ tr('الوصف', 'Description') }}</label>
        <input class="fc" name="description" value="{{ $package->description }}"></div>
      <div class="col-md-2"><label class="fl">{{ tr('السعر', 'Price') }}</label>
        <input class="fc" name="price" type="number" step="0.01" min="0" required value="{{ $package->price }}"></div>
      <div class="col-md-2">
        <input type="hidden" name="published" value="0">
        <label><input type="checkbox" name="published" value="1" @checked($package->published)> {{ tr('منشورة', 'Published') }}</label>
        <div class="muted">{{ $package->currency }} / {{ $package->billing_period }}</div></div>
      <div class="col-md-2"><button class="bt sm" type="submit">{{ tr('حفظ', 'Save') }}</button></div>
    </form>
    @endforeach
    <form method="post" action="{{ route('erp.site-panel.packages.store') }}" class="row g-2 align-items-end">
      @csrf
      <div class="col-md-3"><label class="fl">{{ tr('باقة جديدة', 'New package') }}</label>
        <input class="fc" name="name" required>
        <input class="fc mt-1" name="name_ar" placeholder="{{ tr('الاسم بالعربي', 'Arabic name') }}"></div>
      <div class="col-md-3"><label class="fl">{{ tr('الوصف', 'Description') }}</label><input class="fc" name="description"></div>
      <div class="col-md-2"><label class="fl">{{ tr('السعر', 'Price') }}</label>
        <input class="fc" name="price" type="number" step="0.01" min="0" required></div>
      <div class="col-md-2"><input type="hidden" name="published" value="1"><span class="muted">{{ $tenant->currency }}</span></div>
      <div class="col-md-2"><button class="bt sm" type="submit">{{ tr('إضافة باقة', 'Add package') }}</button></div>
    </form>
  </div></div>
  @else
  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('الخدمات والباقات', 'Services & packages') }}</h3></div><div class="p-3">
    <p class="muted mb-0">{{ tr('إدارة الخدمات والباقات المدفوعة غير مشمولة في باقتك الحالية — رقِّ باقتك لتفعيلها.',
      'Paid services & packages management is not included in your current package — upgrade to enable it.') }}</p>
  </div></div>
  @endif
</div></body></html>
