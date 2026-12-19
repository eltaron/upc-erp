@extends('saas.layout')

@section('title', 'UPC-SaaS — نظام إدارة شركات المقاولات والعقارات والمهندسين')
@section('description', 'UPC-SaaS منصة سحابية عربية: ERP وCRM للمهندسين وشركات المقاولات والعقارات — مشاريع، عمالة، حجز وحدات، محاسبة قيد مزدوج، فوترة إلكترونية ZATCA وETA، مساعد ذكاء اصطناعي بالعربية. باقات للسعودية ومصر.')

@section('jsonld')
@php
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'UPC-SaaS',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'inLanguage' => ['ar', 'en'],
        'description' => 'Arabic-first cloud ERP/CRM for contracting and real-estate companies and individual engineers in Saudi Arabia and Egypt.',
        'offers' => $plans->map(fn ($p) => [
            '@type' => 'Offer',
            'name' => $p->name,
            'price' => $p->resolvedPrice('SA')['amount'],
            'priceCurrency' => 'SAR',
            'url' => route('saas.packages.show', $p->slug),
        ])->values()->all(),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@section('content')
<section class="hero">
  <div class="wrap">
    <h1>UPC-SaaS — نظام واحد يدير شركتك من المشروع حتى التحصيل</h1>
    <p>منصة سحابية بالعربية لشركات المقاولات وشركات العقارات والمهندسين: مشاريع وعمالة ومعدات،
       وحدات وحجز أونلاين، عملاء وصفقات، محاسبة وفوترة إلكترونية — في لوحة تحكم واحدة،
       وبروفايل عام احترافي لشركتك أو لاسمك كمهندس.</p>
    <p class="en" dir="ltr" style="text-align:start">One Arabic-first cloud system for contracting companies, real-estate companies and engineers —
       projects, workforce, units &amp; online booking, CRM, accounting and e-invoicing in a single panel,
       with a professional public profile for your company or your name as an engineer.</p>
    <div class="cta">
      <a class="btn" href="{{ route('saas.signup') }}">إنشاء حساب — Create account</a>
      <a class="btn ghost" href="{{ route('saas.packages.index') }}">استعرض الباقات — View packages</a>
    </div>
    <div class="chips">
      <span class="chip">حساب مهندس · Engineer</span>
      <span class="chip">شركة مقاولات · Contracting</span>
      <span class="chip">شركة عقارات · Real estate</span>
      <span class="chip">مقاولات وعقارات معاً · Combined</span>
      <span class="chip">السعودية SAR · مصر EGP</span>
    </div>
  </div>
</section>

<section class="block" id="modules">
  <div class="wrap">
    <h2 class="sec">كل وحدات شغلك في مكان واحد</h2>
    <p class="sec-en" dir="ltr" style="text-align:start">Every module your business needs, in one place</p>
    <div class="grid c3">
      @foreach([
        ['إدارة المشاريع والمقاولات (ERP)', 'Projects & contracting ERP', 'مشاريع ومراحل، مقايسات BOQ، مستخلصات، مقاولو باطن، طلبات RFI واعتمادات، رسومات وجودة وسلامة.', 'Projects & milestones, BOQ, progress certificates, subcontractors, RFIs, submittals, drawings, QA/QC and safety.'],
        ['إدارة العملاء والمبيعات (CRM)', 'CRM & sales', 'عملاء محتملون وصفقات ومراحل بيع، عروض أسعار وعقود، وسطاء وعمولات، ومتابعة كاملة لفريق المبيعات.', 'Leads, deals and pipelines, quotations and contracts, brokers and commissions, full sales-team follow-up.'],
        ['العمالة والتطبيق الميداني (PWA)', 'Workforce & field PWA', 'موظفون وحضور وإجازات ورواتب وفرق عمل، وتطبيق يعمل بدون إنترنت للتقارير اليومية والمهام في الموقع.', 'Employees, attendance, leaves, payroll and crews — plus an offline PWA for daily reports and site tasks.'],
        ['العقارات وحجز الوحدات', 'Real estate & unit booking', 'مشروعات ووحدات وحجز أونلاين بعربون، عقود بيع وأقساط وغرامات تأخير، إيجارات، وصيانة ما بعد البيع.', 'Developments and units, online booking with deposits, sale contracts, installments, leases and after-sales maintenance.'],
        ['المحاسبة والمالية', 'Accounting & finance', 'محاسبة قيد مزدوج وشجرة حسابات وقيود يومية، فواتير ومدفوعات ومصروفات، وتقارير مالية لحظية.', 'Double-entry accounting with chart of accounts and journals, invoices, payments, expenses and live financial reports.'],
        ['الفوترة الإلكترونية ZATCA / ETA', 'E-invoicing ZATCA / ETA', 'فواتير إلكترونية متوافقة مع هيئة الزكاة والضريبة والجمارك السعودية (ZATCA) ومصلحة الضرائب المصرية (ETA).', 'E-invoices aligned with Saudi ZATCA and Egyptian ETA requirements.'],
        ['مساعد ذكاء اصطناعي بالعربية', 'Arabic AI assistant', 'اسأل بالعربية عن مشاريعك وفواتيرك ومهامك واحصل على إجابات فورية من بيانات شركتك.', 'Ask in Arabic about your projects, invoices and tasks and get instant answers from your own data.'],
        ['واتساب وتيليجرام', 'WhatsApp & Telegram', 'تذكيرات الأقساط والتنبيهات لعملائك وفريقك عبر واتساب وتيليجرام تلقائياً.', 'Automatic installment reminders and alerts to clients and staff via WhatsApp and Telegram.'],
        ['بروفايل عام وCV وباقات خدمات', 'Public profile, CV & service packages', 'صفحة عامة لشركتك أو سيرتك الذاتية كمهندس برابط خاص، وباقات خدمات مسعّرة يطلبها عملاؤك أونلاين.', 'A public page for your company or your engineer CV with its own link, plus priced service packages clients can order online.'],
      ] as [$ar, $en, $arText, $enText])
        <article class="card">
          <h3>{{ $ar }}</h3>
          <p class="en" dir="ltr" style="text-align:start"><strong>{{ $en }}</strong></p>
          <p>{{ $arText }}</p>
          <p class="en" dir="ltr" style="text-align:start">{{ $enText }}</p>
        </article>
      @endforeach
    </div>
  </div>
</section>

<section class="block alt" id="packages">
  <div class="wrap">
    <h2 class="sec">أربع باقات حسب نوع حسابك</h2>
    <p class="sec-en" dir="ltr" style="text-align:start">Four account packages — monthly prices for Saudi Arabia (SAR) and Egypt (EGP), before VAT, with a free trial</p>
    <div class="grid c4">
      @foreach($plans as $plan)
        @include('saas.partials.plan-card', ['plan' => $plan])
      @endforeach
    </div>
  </div>
</section>

<section class="block" id="how">
  <div class="wrap">
    <h2 class="sec">كيف يعمل؟ أربع خطوات وتبدأ</h2>
    <p class="sec-en" dir="ltr" style="text-align:start">How it works — four steps and you are in</p>
    <div class="grid c4 steps">
      <div class="step"><b class="num">1</b><h3>اختر الباقة</h3><p>مهندس، شركة مقاولات، شركة عقارات، أو الاثنان معاً — حسب طبيعة شغلك.</p><p class="hint" dir="ltr" style="text-align:start">Choose your package: engineer, contracting, real estate, or both.</p></div>
      <div class="step"><b class="num">2</b><h3>سجّل بياناتك</h3><p>اسم الشركة أو المهندس، الرابط الخاص، بيانات التواصل، تخصصاتك وعدد مستخدمي كل دور.</p><p class="hint" dir="ltr" style="text-align:start">Register your name, slug, contact details, specializations and seats per role.</p></div>
      <div class="step"><b class="num">3</b><h3>اعتماد الطلب</h3><p>يراجع فريق المنصة طلبك ويعتمده، فيُنشأ حساب شركتك وبروفايلك العام تلقائياً.</p><p class="hint" dir="ltr" style="text-align:start">Our team reviews and approves your request; your workspace and public profile are created automatically.</p></div>
      <div class="step"><b class="num">4</b><h3>لوحتك جاهزة</h3><p>سجّل الدخول ببريدك وكلمة المرور التي اخترتها وابدأ إدارة مشاريعك وعملائك فوراً.</p><p class="hint" dir="ltr" style="text-align:start">Sign in with the email and password you chose and start managing right away.</p></div>
    </div>
  </div>
</section>

<section class="block alt" id="faq">
  <div class="wrap">
    <h2 class="sec">الأسئلة الشائعة</h2>
    <p class="sec-en" dir="ltr" style="text-align:start">Frequently asked questions</p>
    @foreach([
      ['هل توجد فترة تجريبية؟', 'Is there a free trial?', 'نعم، كل باقة تبدأ بفترة تجريبية مجانية بعد اعتماد الطلب، وتُحتسب الفوترة بعدها حسب سوقك (السعودية بالريال أو مصر بالجنيه).', 'Yes — every package starts with a free trial after approval; billing then follows your market (SAR for Saudi Arabia, EGP for Egypt).'],
      ['ما الفرق بين حساب المهندس وحساب الشركة؟', 'Engineer vs company account?', 'حساب المهندس فردي: متابعة عملك ومهامك ومستنداتك وبروفايل وCV قوي يجلب لك المشاريع. حسابات الشركات تضيف فرق العمل والأدوار والمالية والوحدات الكاملة.', 'The engineer account is individual: track your work, tasks and documents with a strong profile/CV. Company accounts add teams, roles, finance and the full module set.'],
      ['هل بيانات شركتي معزولة عن باقي الشركات؟', 'Is my company data isolated?', 'تماماً. كل شركة تعمل في مساحة معزولة (tenant) ببياناتها ومستخدميها وأدوارها، ولا يرى أي عميل بيانات عميل آخر.', 'Completely. Each company works in an isolated tenant workspace with its own data, users and roles.'],
      ['هل يدعم النظام الفوترة الإلكترونية في السعودية ومصر؟', 'ZATCA / ETA e-invoicing?', 'نعم، وحدة الفوترة الإلكترونية مهيأة لمتطلبات ZATCA في السعودية وETA في مصر، مع محاسبة قيد مزدوج كاملة.', 'Yes — the e-invoicing module is built for Saudi ZATCA and Egyptian ETA, with full double-entry accounting.'],
      ['كم يستغرق اعتماد طلب التسجيل؟', 'How long does approval take?', 'نراجع الطلبات يدوياً للتأكد من بيانات الشركة، وبمجرد الاعتماد يصبح حسابك وبروفايلك العام جاهزين وتسجّل الدخول مباشرة.', 'Requests are reviewed manually; once approved, your account and public profile are ready and you can sign in immediately.'],
    ] as [$arQ, $enQ, $arA, $enA])
      <details class="faq">
        <summary>{{ $arQ }} <span class="hint" dir="ltr">{{ $enQ }}</span></summary>
        <p>{{ $arA }}</p>
        <p dir="ltr" style="text-align:start">{{ $enA }}</p>
      </details>
    @endforeach
    <div style="text-align:center;margin-top:36px">
      <a class="btn" href="{{ route('saas.signup') }}">ابدأ الآن — Get started</a>
    </div>
  </div>
</section>
@endsection
