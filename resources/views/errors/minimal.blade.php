{{-- Branded template for every HTTP error page (Laravel's errors::404, 403, 419, 500, 503 extend errors::minimal) --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#0B1736">
  <title>@yield('code') · @yield('title') | UPC</title>
  <link rel="icon" href="{{ asset('assets/img/brand/favicon.ico') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <style>
    :root { --navy: #0B1736; --orange: #F7941D; --line: rgba(247,148,29,.24); }
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #F9F8F6 url({{ asset('assets/img/brand/pattern.svg') }}); background-size: 120px; font-family: 'IBM Plex Sans Arabic', 'Inter', sans-serif; color: #161A22; text-align: center; }
    main { max-width: 560px; }
    .arch { width: 150px; height: 170px; margin: 0 auto 28px; border-radius: 999px 999px 10px 10px; background: var(--navy); color: #fff; display: grid; place-items: center; position: relative; font-family: 'Playfair Display', Georgia, serif; font-size: 3rem; font-weight: 600; font-variant-numeric: lining-nums; }
    .arch::after { content: ""; position: absolute; inset: -10px; border: 1px solid var(--line); border-radius: 999px 999px 14px 14px; }
    .arch span { color: var(--orange); }
    h1 { font-family: 'Tajawal', sans-serif; color: var(--navy); font-size: 1.8rem; margin: 0 0 10px; }
    p { color: #4A5060; line-height: 1.9; margin: 0 0 26px; }
    a { display: inline-flex; gap: 10px; align-items: center; background: var(--navy); color: #fff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: 600; }
    a:hover { background: var(--orange); color: var(--navy); }
  </style>
</head>
<body>
  <main>
    <div class="arch">@php($code = trim($__env->yieldContent('code'))){{ substr($code, 0, 1) }}<span>{{ substr($code, 1) }}</span></div>
    <h1>@yield('message')</h1>
    <p>{{ tr('عذراً، حدث ما يمنع عرض هذه الصفحة. يمكنك العودة للصفحة الرئيسية والمتابعة من هناك.', 'Sorry — this page cannot be displayed. You can go back to the home page and continue from there.') }}</p>
    <a href="{{ url('/') }}">{{ tr('العودة للرئيسية', 'Back to home') }}</a>
  </main>
</body>
</html>
