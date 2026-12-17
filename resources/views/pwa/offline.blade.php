<!doctype html>
{{-- Precached by the service worker; shown when a page cannot be loaded. Contains no user data. --}}
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#0B1736">
  <title>غير متصل · Offline | UPC</title>
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <style>
    :root { --navy: #0B1736; --orange: #F7941D; --line: rgba(247,148,29,.24); }
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #F9F8F6 url({{ asset('assets/img/brand/pattern.svg') }}); background-size: 120px; font-family: 'IBM Plex Sans Arabic', 'Inter', sans-serif; color: #161A22; text-align: center; }
    .card { max-width: 520px; width: 100%; background: #fff; border: 1px solid var(--line); border-radius: 8px; padding: 44px 30px; box-shadow: 0 30px 70px -20px rgba(11,23,54,.25); }
    .arch { width: 84px; height: 96px; margin: 0 auto 24px; border-radius: 999px 999px 8px 8px; background: var(--navy); display: grid; place-items: center; position: relative; }
    .arch::after { content: ""; position: absolute; inset: -8px; border: 1px solid var(--line); border-radius: 999px 999px 12px 12px; }
    .arch img { width: 56px; }
    h1 { font-family: 'Tajawal', sans-serif; color: var(--navy); font-size: 1.7rem; margin: 0 0 6px; }
    h2 { font-family: 'Inter', sans-serif; color: var(--navy); font-size: 1.05rem; font-weight: 600; margin: 0 0 18px; direction: ltr; }
    p { color: #4A5060; line-height: 1.9; margin: 0 0 6px; }
    .en { direction: ltr; font-family: 'Inter', sans-serif; font-size: .9rem; color: #737A8A; }
    button { margin-top: 24px; display: inline-flex; gap: 10px; align-items: center; border: 0; border-radius: 6px; background: var(--navy); color: #fff; padding: 12px 22px; font: inherit; font-weight: 600; cursor: pointer; }
    button:hover { background: var(--orange); color: var(--navy); }
    ul { list-style: none; padding: 0; margin: 24px 0 0; display: grid; gap: 8px; }
    ul a { display: block; padding: 10px 14px; border: 1px solid var(--line); border-radius: 6px; color: var(--navy); text-decoration: none; font-size: .92rem; }
    ul a:hover { border-color: var(--orange); }
    small { display: block; margin-top: 18px; color: #737A8A; }
  </style>
</head>
<body>
  <main class="card">
    <div class="arch"><img src="{{ asset('assets/img/brand/logo-light.png') }}" alt="UPC"></div>
    <h1>أنت غير متصل بالإنترنت</h1>
    <h2>You are offline</h2>
    <p>تعذّر تحميل هذه الصفحة. تحقّق من الاتصال ثم أعد المحاولة.</p>
    <p class="en">This page could not be loaded. Check your connection and try again.</p>
    <button type="button" onclick="location.reload()"><i class="fa-solid fa-rotate-right"></i> إعادة المحاولة · Retry</button>
    <ul id="saved" hidden></ul>
    <small>بوابة العملاء ونظام ERP يتطلبان اتصالاً لحماية بياناتك · Portal &amp; ERP need a connection to keep your data safe.</small>
  </main>
  <script>
    // Public pages already saved for offline reading
    (async () => {
      if (!('caches' in window)) return;
      const names = (await caches.keys()).filter(n => n.startsWith('upc-pages-'));
      const urls = [];
      for (const n of names) (await (await caches.open(n)).keys()).forEach(r => urls.push(r.url));
      if (!urls.length) return;
      const ul = document.getElementById('saved');
      ul.innerHTML = '<li style="color:#737A8A;font-size:.85rem">صفحات متاحة دون اتصال · Available offline</li>' +
        [...new Set(urls)].slice(0, 12).map(u => { const p = new URL(u).pathname; return `<li><a href="${u}">${p === '/' ? 'الرئيسية · Home' : decodeURIComponent(p)}</a></li>`; }).join('');
      ul.hidden = false;
    })();
  </script>
</body>
</html>
