<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}" class="no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @include('partials.seo')
  <meta name="theme-color" content="#0B1736">
  @include('partials.pwa-head')
  <link rel="icon" href="{{ asset('assets/img/brand/favicon.ico') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <link rel="stylesheet" data-bs="{{ asset('vendor/bootstrap/bootstrap') }}{dir}.min.css" href="{{ asset('vendor/bootstrap/bootstrap'.(is_rtl() ? '.rtl' : '').'.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/lenis/lenis.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/glightbox/glightbox.min.css') }}">
  <link rel="stylesheet" href="{{ asset_v('assets/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset_v('assets/css/pages.css') }}">
  @stack('styles')
  <script>window.UPC_BOOT = @json($boot);</script>
  <script src="{{ asset_v('assets/js/core.js') }}"></script>
</head>
<body @yield('body') data-root="{{ url('/') }}/">
  @yield('content')

  <script src="{{ asset('vendor/gsap/gsap.min.js') }}" defer></script>
  <script src="{{ asset('vendor/gsap/ScrollTrigger.min.js') }}" defer></script>
  <script src="{{ asset('vendor/lenis/lenis.min.js') }}" defer></script>
  <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}" defer></script>
  <script src="{{ asset('vendor/glightbox/glightbox.min.js') }}" defer></script>
  <script src="{{ asset_v('assets/js/site-ui.js') }}" defer></script>
  <script src="{{ asset_v('assets/js/main.js') }}" defer></script>
  <script src="{{ asset_v('assets/js/pages.js') }}" defer></script>
  <script src="{{ asset_v('assets/js/pwa.js') }}" defer></script>
  @stack('scripts')
</body>
</html>
