{{-- PWA: manifest + platform meta (shared by layouts/site and layouts/app) --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}" data-base="{{ rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/') }}/">
<link rel="apple-touch-icon" href="{{ asset('assets/img/pwa/apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="UPC">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="application-name" content="UPC">
