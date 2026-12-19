{{-- Shared shell for the ERP and the client portal ($boot comes from App\Support\Boot) --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'UPC')</title>
  <meta name="theme-color" content="#0B1736">
  @include('partials.pwa-head')
  <link rel="icon" href="{{ asset('assets/img/brand/favicon.ico') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <link rel="stylesheet" data-bs="{{ asset('vendor/bootstrap/bootstrap') }}{dir}.min.css" href="{{ asset('vendor/bootstrap/bootstrap'.(is_rtl() ? '.rtl' : '').'.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
  @if (! empty($boot['tenant']['primaryColor']))<style>:root{--navy:{{ $boot['tenant']['primaryColor'] }}}</style>@endif
  @stack('styles')
  <script>window.UPC_BOOT = @json($boot);</script>
  <script src="{{ asset_v('assets/js/core.js') }}"></script>
</head>
<body class="app" @yield('body') data-root="{{ url('/') }}/">
  @yield('content')

  <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
  <script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
  <script src="{{ asset_v('assets/js/app.js') }}"></script>
  <script src="{{ asset_v('assets/js/pwa.js') }}" defer></script>
  @stack('scripts')
</body>
</html>
