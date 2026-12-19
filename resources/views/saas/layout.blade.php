<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'UPC-SaaS — نظام إدارة شركات المقاولات والعقارات والمهندسين')</title>
<meta name="description" content="@yield('description', 'UPC-SaaS: منصة سحابية عربية لإدارة شركات المقاولات والعقارات وحسابات المهندسين — ERP وCRM ومحاسبة وفوترة إلكترونية وحجز وحدات. Cloud ERP/CRM for contracting & real-estate companies and engineers in Saudi Arabia and Egypt.')">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:title" content="@yield('title', 'UPC-SaaS')">
<meta property="og:description" content="@yield('description', 'UPC-SaaS — Cloud ERP/CRM for contracting & real-estate companies and engineers.')">
<meta property="og:url" content="{{ url()->current() }}">
<meta name="twitter:card" content="summary">
<link rel="icon" href="{{ asset('assets/img/brand/favicon.ico') }}">
@yield('jsonld')
<style>
:root{--navy:#0B1736;--navy2:#16305e;--orange:#F7941D;--sand:#F9F8F6;--line:#e5e0d8;--muted:#5b6577;--ok:#1a936f;--bad:#c0392b}
*{box-sizing:border-box}body{font-family:system-ui,'Segoe UI',Tahoma,sans-serif;background:var(--sand);color:var(--navy);margin:0;line-height:1.7}
a{color:inherit}.wrap{max-width:1180px;margin-inline:auto;padding:0 20px}
header.site{background:var(--navy);color:#fff;position:sticky;top:0;z-index:10}
header.site .wrap{display:flex;align-items:center;gap:22px;padding-top:12px;padding-bottom:12px;flex-wrap:wrap}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none;font-weight:900;font-size:1.35rem;letter-spacing:.5px}
.logo small{display:block;font-size:.62rem;font-weight:600;color:#f5c98a;letter-spacing:1.5px}
nav.main{display:flex;gap:18px;flex-wrap:wrap;margin-inline-start:auto;align-items:center}
nav.main a{text-decoration:none;font-weight:700;font-size:.95rem;opacity:.92}nav.main a:hover{opacity:1;color:var(--orange)}
.btn{display:inline-block;background:var(--orange);color:var(--navy);font-weight:800;border-radius:999px;padding:11px 26px;text-decoration:none;border:0;cursor:pointer;font-size:1rem}
.btn:hover{filter:brightness(1.06)}.btn.ghost{background:transparent;color:#fff;border:2px solid rgba(255,255,255,.55)}
.btn.dark{background:var(--navy);color:#fff}.btn.small{padding:7px 18px;font-size:.9rem}
.hero{background:linear-gradient(135deg,var(--navy),var(--navy2));color:#fff;padding:72px 0 64px}
.hero h1{font-size:2.5rem;line-height:1.35;margin:0 0 14px;max-width:820px}
.hero .en{color:#c9d4ea;font-size:1.05rem;max-width:760px}
.hero .cta{margin-top:28px;display:flex;gap:14px;flex-wrap:wrap}
.chips{display:flex;gap:10px;flex-wrap:wrap;margin-top:30px}
.chip{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.25);border-radius:999px;padding:4px 16px;font-size:.88rem;font-weight:700}
section.block{padding:58px 0}section.block.alt{background:#fff;border-block:1px solid var(--line)}
h2.sec{font-size:1.9rem;margin:0 0 6px}.sec-en{color:var(--muted);margin:0 0 30px}
.grid{display:grid;gap:18px}.grid.c4{grid-template-columns:repeat(auto-fit,minmax(250px,1fr))}
.grid.c3{grid-template-columns:repeat(auto-fit,minmax(290px,1fr))}.grid.c2{grid-template-columns:repeat(auto-fit,minmax(340px,1fr))}
.card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:24px}
.card h3{margin:0 0 8px;font-size:1.2rem}.card p{margin:0;color:var(--muted)}
.card .en{font-size:.9rem}
.plan{position:relative;display:flex;flex-direction:column}
.plan.featured{border:2px solid var(--orange);box-shadow:0 14px 34px rgba(11,23,54,.12)}
.plan .tag{position:absolute;top:-14px;inset-inline-start:20px;background:var(--orange);color:var(--navy);font-weight:800;font-size:.78rem;border-radius:999px;padding:2px 14px}
.plan .price{font-size:1.9rem;font-weight:900;margin:12px 0 0}.plan .price small{font-size:.9rem;color:var(--muted);font-weight:600}
.plan .price2{color:var(--muted);font-weight:700;margin-bottom:12px}
.plan ul{margin:10px 0 20px;padding-inline-start:20px;color:#333d52}.plan ul li{margin-bottom:6px}
.plan .foot{margin-top:auto;display:flex;gap:10px;flex-wrap:wrap}
.steps{counter-reset:step}.step{background:#fff;border:1px solid var(--line);border-radius:18px;padding:24px}
.step b.num{display:inline-flex;width:42px;height:42px;border-radius:50%;background:var(--navy);color:#fff;align-items:center;justify-content:center;font-size:1.15rem;margin-bottom:12px}
details.faq{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px 20px;margin-bottom:12px}
details.faq summary{font-weight:800;cursor:pointer}details.faq p{color:var(--muted);margin:10px 0 0}
footer.site{background:var(--navy);color:#c9d4ea;padding:44px 0 30px;margin-top:0}
footer.site a{color:#fff;text-decoration:none;font-weight:700}footer.site .cols{display:flex;gap:40px;flex-wrap:wrap}
footer.site h4{color:#fff;margin:0 0 10px}footer.site ul{list-style:none;margin:0;padding:0}footer.site li{margin-bottom:8px}
form .field{margin-bottom:16px}label.fl{display:block;font-weight:800;margin-bottom:6px}
label.fl small{color:var(--muted);font-weight:600}
input,select,textarea{width:100%;padding:11px 14px;border:1px solid #cbd2de;border-radius:10px;font:inherit;background:#fff}
input[type=checkbox]{width:auto}.err{color:var(--bad);font-size:.88rem;margin-top:4px;font-weight:700}
.hint{color:var(--muted);font-size:.88rem}.checks{display:flex;flex-wrap:wrap;gap:8px 18px}
.checks label{display:flex;gap:7px;align-items:center;font-weight:600}
.seats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
table.tbl{width:100%;border-collapse:collapse;background:#fff}table.tbl th,table.tbl td{border:1px solid var(--line);padding:10px 14px;text-align:start}
table.tbl th{background:var(--sand)}
.alert{border-radius:14px;padding:16px 20px;margin-bottom:18px;font-weight:700}
.alert.ok{background:#e6f4ea;border:1px solid var(--ok)}.alert.bad{background:#fdecea;border:1px solid var(--bad)}
@media(max-width:640px){.hero h1{font-size:1.8rem}h2.sec{font-size:1.5rem}}
</style>
</head>
<body>
<header class="site">
  <div class="wrap">
    <a class="logo" href="{{ url('/') }}" aria-label="UPC-SaaS">
      <svg width="42" height="42" viewBox="0 0 48 48" role="img" aria-hidden="true"><rect x="2" y="2" width="44" height="44" rx="11" fill="#F7941D"/><path d="M13 10v15a7 7 0 0 0 14 0V10h6v15a13 13 0 0 1-26 0V10z" fill="#0B1736"/><circle cx="37" cy="36" r="4" fill="#0B1736"/></svg>
      <span>UPC-SaaS<small>CONTRACTING · REAL ESTATE · ENGINEERS</small></span>
    </a>
    <nav class="main">
      <a href="{{ url('/#modules') }}">{{ tr('الوحدات', 'Modules') }}</a>
      <a href="{{ route('saas.packages.index') }}">{{ tr('الباقات', 'Packages') }}</a>
      <a href="{{ url('/#how') }}">{{ tr('كيف يعمل؟', 'How it works') }}</a>
      <a href="{{ url('/#faq') }}">{{ tr('الأسئلة الشائعة', 'FAQ') }}</a>
      <a href="{{ route('site.company') }}">{{ tr('شركة UPC', 'UPC Company') }}</a>
      <a href="{{ route('erp.login') }}">{{ tr('تسجيل الدخول', 'Sign in') }}</a>
      <a class="btn small" href="{{ route('saas.signup') }}">{{ tr('إنشاء حساب', 'Create account') }}</a>
    </nav>
  </div>
</header>

@yield('content')

<footer class="site">
  <div class="wrap">
    <div class="cols">
      <div style="max-width:340px">
        <h4>UPC-SaaS</h4>
        <p>منصة سحابية عربية لإدارة شركات المقاولات والعقارات وحسابات المهندسين في السعودية ومصر.<br>
        <span dir="ltr">Arabic-first cloud ERP/CRM for contracting &amp; real-estate companies and engineers in Saudi Arabia and Egypt.</span></p>
      </div>
      <div>
        <h4>{{ tr('المنتج', 'Product') }}</h4>
        <ul>
          <li><a href="{{ route('saas.packages.index') }}">{{ tr('الباقات والأسعار', 'Packages & pricing') }}</a></li>
          <li><a href="{{ route('saas.signup') }}">{{ tr('إنشاء حساب', 'Create account') }}</a></li>
          <li><a href="{{ route('erp.login') }}">{{ tr('دخول لوحة التحكم', 'Sign in to your panel') }}</a></li>
        </ul>
      </div>
      <div>
        <h4>{{ tr('شركة UPC', 'UPC Company') }}</h4>
        <ul>
          <li><a href="{{ route('site.company') }}">{{ tr('الصفحة الرئيسية للشركة', 'Company home') }}</a></li>
          <li><a href="{{ route('site.about') }}">{{ tr('من نحن', 'About') }}</a></li>
          <li><a href="{{ route('site.services') }}">{{ tr('خدماتنا', 'Services') }}</a></li>
          <li><a href="{{ route('site.projects') }}">{{ tr('مشاريعنا', 'Projects') }}</a></li>
          <li><a href="{{ url('/profile/upc') }}">{{ tr('بروفايل الشركة', 'Company profile') }}</a></li>
          <li><a href="{{ route('site.contact') }}">{{ tr('تواصل معنا', 'Contact') }}</a></li>
        </ul>
      </div>
    </div>
    <p style="margin-top:30px;font-size:.88rem">© {{ date('Y') }} UPC-SaaS · {{ tr('الأسعار شهرية قبل ضريبة القيمة المضافة', 'Prices are monthly, before VAT') }}</p>
  </div>
</footer>
@stack('scripts')
</body>
</html>
