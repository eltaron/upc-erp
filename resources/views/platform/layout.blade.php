<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', tr('إدارة المنصة', 'Platform Admin')) | UPC</title>
  <link rel="icon" href="{{ asset('assets/img/brand/favicon.ico') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap'.(is_rtl() ? '.rtl' : '').'.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
  <style>
    .platform-wrap{max-width:1240px;margin:0 auto;padding:28px 20px 60px}
    .platform-nav{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:18px 0 24px}
    .platform-nav a{padding:8px 14px;border:1px solid var(--line);border-radius:var(--r);background:#fff;font-weight:600}
    .platform-nav a.active{background:var(--navy);color:#fff}
    .stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:20px}
    .stat-card{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:18px}
    .stat-card b{font-size:1.7rem;color:var(--navy);display:block;line-height:1.2}
    .stat-card span{color:var(--grey);font-size:.85rem}
    .badge-soft{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.78rem;font-weight:700;background:var(--sand)}
    .badge-ok{background:var(--ok-bg);color:var(--ok)} .badge-warn{background:var(--warn-bg);color:var(--warn)}
    .badge-bad{background:var(--bad-bg);color:var(--bad)} .badge-info{background:var(--info-bg);color:var(--info)}
    .fc{width:100%;height:40px;border:1px solid var(--line-n);border-radius:var(--r);padding:0 12px;background:#fff;font-family:inherit}
    textarea.fc{height:auto;padding:10px 12px} label.fl{display:block;font-weight:700;color:var(--navy);margin-bottom:6px;font-size:.88rem}
    .err{color:var(--bad);font-size:.82rem;margin-top:4px}
    .mod-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px}
    .mod-grid label{display:flex;gap:8px;align-items:center;background:var(--alabaster);border:1px solid var(--line-n);border-radius:var(--r);padding:8px 10px;font-size:.86rem}
  </style>
</head>
<body class="app">
<div class="platform-wrap">
  <header class="d-flex flex-wrap align-items-center gap-3">
    <img src="{{ asset('assets/img/brand/logo-light.png') }}" alt="UPC" style="height:44px;background:var(--navy);border-radius:8px;padding:4px">
    <div class="flex-grow-1">
      <h1 style="font-size:1.5rem;margin:0">{{ tr('إدارة المنصة', 'Platform Admin') }}</h1>
      <small class="muted">{{ tr('الشركات والخطط والاشتراكات', 'Tenants, plans and subscriptions') }} · {{ auth('web')->user()?->email }}</small>
    </div>
    <a class="bt gh sm" href="{{ route('erp.dashboard') }}"><i class="fa-solid fa-gauge-high"></i>{{ tr('العودة للـ ERP', 'Back to ERP') }}</a>
    <a class="bt gh sm" href="{{ route('lang.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}?back={{ urlencode(url()->current()) }}">{{ app()->getLocale() === 'ar' ? 'EN' : 'عربي' }}</a>
    <form method="post" action="{{ route('erp.logout') }}">@csrf<button class="bt sm" type="submit">{{ tr('تسجيل الخروج', 'Sign out') }}</button></form>
  </header>

  <nav class="platform-nav">
    <a href="{{ route('platform.dashboard') }}" class="{{ request()->routeIs('platform.dashboard') ? 'active' : '' }}"><i class="fa-solid fa-chart-pie"></i> {{ tr('لوحة المنصة', 'Dashboard') }}</a>
    <a href="{{ route('platform.tenants.index') }}" class="{{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}"><i class="fa-solid fa-building"></i> {{ tr('الشركات', 'Tenants') }}</a>
    <a href="{{ route('platform.plans.index') }}" class="{{ request()->routeIs('platform.plans.*') ? 'active' : '' }}"><i class="fa-solid fa-layer-group"></i> {{ tr('الخطط', 'Plans') }}</a>
    <a href="{{ route('platform.subscriptions.index') }}" class="{{ request()->routeIs('platform.subscriptions.*') ? 'active' : '' }}"><i class="fa-solid fa-credit-card"></i> {{ tr('الاشتراكات', 'Subscriptions') }}</a>
    <a href="{{ route('platform.billing.index') }}" class="{{ request()->routeIs('platform.billing.*') ? 'active' : '' }}"><i class="fa-solid fa-file-invoice-dollar"></i> {{ tr('الفوترة', 'Billing') }}</a>
    <a href="{{ route('platform.users.index') }}" class="{{ request()->routeIs('platform.users.*') ? 'active' : '' }}"><i class="fa-solid fa-users-gear"></i> {{ tr('المستخدمون', 'Users') }}</a>
    <a href="{{ route('platform.reports.index') }}" class="{{ request()->routeIs('platform.reports.*') ? 'active' : '' }}"><i class="fa-solid fa-chart-line"></i> {{ tr('التقارير', 'Reports') }}</a>
    <a href="{{ route('platform.signup-requests.index') }}" class="{{ request()->routeIs('platform.signup-requests.*') ? 'active' : '' }}"><i class="fa-solid fa-user-plus"></i> {{ tr('طلبات التسجيل', 'Signup requests') }}@php $pendingSignups = \Illuminate\Support\Facades\Schema::hasTable('signup_requests') ? \App\Models\SignupRequest::pending()->count() : 0; @endphp @if($pendingSignups) <span class="badge-soft badge-warn">{{ $pendingSignups }}</span>@endif</a>
  </nav>

  @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if (session('generated_password'))
    <div class="alert alert-warning">
      {{ tr('كلمة مرور مدير الشركة (تظهر مرة واحدة فقط)', 'Tenant admin password (shown once only)') }}:
      <code dir="ltr">{{ session('generated_password') }}</code>
      @if (session('admin_email')) · {{ session('admin_email') }} @endif
    </div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  @yield('content')
</div>
</body>
</html>
