@extends('layouts.site')

@section('title', tr('أعمال MEP الكهروميكانيكية في الخبر والمنطقة الشرقية | الترا بروجرس للمقاولات', 'MEP Contracting in Al Khobar & the Eastern Province | Ultra Progress Contracting'))
@section('description', tr('مقاول MEP في الخبر: تكييف وتهوية HVAC، كهرباء وتوزيع طاقة، سباكة، مكافحة حريق، تيار خفيف، إنارة خارجية وطاقة شمسية — تصميم وتوريد وتركيب واختبار وتشغيل للمشاريع السكنية والتجارية والصناعية.', 'MEP contractor in Al Khobar: HVAC, electrical & power distribution, plumbing, firefighting, low current, external lighting and solar — design, supply, installation, testing and commissioning for residential, commercial and industrial projects.'))
@section('og_image', asset('assets/img/og/mep.jpg'))
@section('body')data-page="mep" data-title-en="MEP Contracting in Al Khobar & the Eastern Province | Ultra Progress Contracting"@endsection

@php
  /* Questions answered on the page AND exposed as FAQPage structured data (AEO). [ar question, ar answer, en question, en answer] */
  $faq = [
    ['ما هي أعمال MEP التي تنفّذها الترا بروجرس؟', 'ننفّذ الأعمال الميكانيكية والكهربائية والسباكة بالكامل: التكييف والتهوية HVAC (VRF وDX والمياه المبرّدة)، وتوزيع الطاقة واللوحات والمحولات، والسباكة والصرف، ومكافحة الحريق، والتيار الخفيف، والإنارة الخارجية، والطاقة الشمسية، والمنازل الذكية.',
     'Which MEP works does Ultra Progress deliver?', 'We deliver the full mechanical, electrical and plumbing scope: HVAC (VRF, DX and chilled water), power distribution, panels and transformers, plumbing and drainage, firefighting, low current, external lighting, solar energy and smart-home systems.'],
    ['أين تعمل الشركة؟', 'مقرّنا في الخبر، وننفّذ المشاريع في المنطقة الشرقية والمملكة العربية السعودية — منها الخبر والدمام والظهران والجبيل الصناعية ورأس الخير.',
     'Where does the company work?', 'We are based in Al Khobar and deliver projects across the Eastern Province and Saudi Arabia — including Al Khobar, Dammam, Dhahran, Jubail Industrial City and Ras Al Khair.'],
    ['هل تتولّون التصميم والتوريد والتركيب معاً؟', 'نعم. نقدّم الخدمة كاملة: مراجعة التصميم وإعداد المخططات التنفيذية، وتوريد المعدات، والتركيب، والاختبار والتشغيل، ثم الصيانة الدورية بعد التسليم.',
     'Do you handle design, supply and installation together?', 'Yes. We offer the full cycle: design review and shop drawings, equipment supply, installation, testing and commissioning, then periodic maintenance after handover.'],
    ['ما أنواع المشاريع التي نفّذتموها؟', 'فلل ومجمعات سكنية (مثل 200 فيلا في مشروع جبين بالجبيل)، وفنادق وأبراج (فندق نوبو)، ومراكز تجارية (الشبيلي جراند مول)، ومنشآت صناعية (مجمع IMI)، وإنارة الواجهات البحرية (باي فرونت على كورنيش الخبر).',
     'What kinds of projects have you delivered?', 'Villas and residential communities (such as 200 villas in the Jabeen Jubail project), hotels and towers (Nobu Hotel), malls (Shubaily Grand Mall), industrial facilities (IMI complex) and waterfront lighting (Bayfront on the Al Khobar Corniche).'],
    ['كيف أطلب عرض سعر لأعمال MEP؟', 'تواصل معنا عبر نموذج الموقع أو واتساب على 966551261510+ مع المخططات أو وصف المشروع، وسيرد فريقنا الفني بعرض مفصّل.',
     'How do I request an MEP quotation?', 'Contact us through the website form or WhatsApp on +966 55 126 1510 with your drawings or a project description, and our technical team will reply with a detailed offer.'],
  ];
@endphp

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
  '@context' => 'https://schema.org',
  '@graph' => [
    [
      '@type' => 'Service',
      '@id' => route('site.mep').'#service',
      'name' => tr('أعمال MEP الكهروميكانيكية', 'MEP contracting'),
      'serviceType' => 'Mechanical, Electrical & Plumbing (MEP) contracting',
      'provider' => ['@id' => url('/').'#organization'],
      'areaServed' => [['@type' => 'City', 'name' => 'Al Khobar'], ['@type' => 'AdministrativeArea', 'name' => 'Eastern Province, Saudi Arabia']],
      'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => 'MEP disciplines', 'itemListElement' => collect(['HVAC', 'Firefighting', 'Plumbing', 'Mechanical works', 'Electrical works', 'Power distribution', 'Low current systems', 'Solar PV', 'Smart home'])->map(fn ($n) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $n]])->all()],
    ],
    [
      '@type' => 'FAQPage',
      'mainEntity' => collect($faq)->map(fn ($q) => ['@type' => 'Question', 'name' => tr($q[0], $q[2]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => tr($q[1], $q[3])]])->all(),
    ],
    [
      '@type' => 'BreadcrumbList',
      'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => tr('الرئيسية', 'Home'), 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => tr('أعمال MEP', 'MEP'), 'item' => route('site.mep')],
      ],
    ],
  ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <!-- INTRO + KEY FACTS -->
    <section class="section">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-6" data-reveal>
            <div class="kicker"><span class="k-num">01</span><span data-en="What is MEP at UPC?">ما هي أعمال MEP لدينا؟</span></div>
            <h2 class="title-lg" data-en="One team for every <span class='accent-word'>system</span> in your building">فريق واحد لكل <span class="accent-word">نظام</span> في مبناك</h2>
            <p class="lead-2" data-en="Ultra Progress Contracting delivers the complete mechanical, electrical and plumbing scope — from design review and shop drawings to supply, installation, testing, commissioning and maintenance. We work on villas, towers, malls, hotels, factories and utilities across the Eastern Province.">تنفّذ الترا بروجرس للمقاولات نطاق الأعمال الميكانيكية والكهربائية والسباكة كاملاً — من مراجعة التصميم والمخططات التنفيذية إلى التوريد والتركيب والاختبار والتشغيل والصيانة. نعمل على الفلل والأبراج والمراكز التجارية والفنادق والمصانع والمرافق في المنطقة الشرقية.</p>
          </div>
          <div class="col-lg-6"><div class="mep-facts" id="mepFacts" data-stagger=".08"></div></div>
        </div>
      </div>
    </section>

    <!-- 9 DISCIPLINES -->
    <section class="section section-sand pattern-bg" id="disciplines">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">02</span><span data-en="Our disciplines">تخصصاتنا</span></div>
            <h2 class="title-lg mb-0" data-en="Nine disciplines. <span class='accent-word'>One team.</span>">تسعة تخصصات. <span class="accent-word">فريق واحد.</span></h2>
          </div>
          <p class="lead-2 mb-0" style="max-width:460px" data-reveal data-en="Mechanical, electrical and smart systems under one contract — fewer interfaces, faster delivery.">الأنظمة الميكانيكية والكهربائية والذكية في عقد واحد — تنسيق أقل، وتسليم أسرع.</p>
        </div>
        <div class="row g-4" id="mepDisciplines" data-stagger=".06"></div>
      </div>
    </section>

    <!-- HOW WE WORK -->
    <section class="section section-navy pattern-bg">
      <div class="ghost-word" style="top:30px;inset-inline-end:-2%" aria-hidden="true">MEP</div>
      <div class="container position-relative">
        <div data-reveal>
          <div class="kicker"><span class="k-num">03</span><span data-en="How we work">آلية العمل</span></div>
          <h2 class="title-lg" data-en="From drawings to <span class='accent-word'>handover</span>">من المخططات حتى <span class="accent-word">التسليم</span></h2>
        </div>
        <div class="mep-steps" id="mepSteps" data-stagger=".08"></div>
      </div>
    </section>

    <!-- MEP PROJECTS -->
    <section class="section" id="mep-projects">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">04</span><span data-en="MEP projects">مشاريع MEP</span></div>
            <h2 class="title-lg mb-0" data-en="Selected <span class='accent-word'>MEP</span> projects">مشاريع <span class="accent-word">MEP</span> مختارة</h2>
          </div>
          <div data-reveal><a href="{{ route('site.projects') }}" class="btn-x ghost sm"><span data-en="All projects">كل المشاريع</span><span class="ic"><i class="fa-solid fa-arrow-left"></i></span></a></div>
        </div>
        <div class="row g-4" id="mepProjects" data-stagger=".08"></div>
      </div>
    </section>

    <!-- LEADERSHIP TRACK RECORD -->
    <section class="section section-sand pattern-bg">
      <div class="container">
        <div data-reveal class="mb-4">
          <div class="kicker"><span class="k-num">05</span><span data-en="Foundational expertise">خبرة تأسيسية</span></div>
          <h2 class="title-lg mb-2" data-en="Leadership <span class='accent-word'>track record</span>">سجل <span class="accent-word">القيادة</span> في أعمال MEP</h2>
          <p class="lead-2 mb-0" data-en="Major MEP projects executed and managed by our leadership team.">مشاريع MEP كبرى نفّذها وأدارها فريقنا القيادي.</p>
        </div>
        <div data-reveal id="mepRecords"></div>
      </div>
    </section>

    <!-- CLIENTS -->
    <section class="section" style="padding-bottom:calc(var(--section-y) * .5)">
      <div class="container" data-reveal>
        <div class="kicker center"><span class="k-num">06</span><span data-en="Trusted by">يثق بنا</span></div>
      </div>
      <div id="mepClients"></div>
    </section>

    <!-- FAQ (server-rendered so search & answer engines can read it) -->
    <section class="section section-sand pattern-bg" id="faq">
      <div class="container" style="max-width:960px">
        <div data-reveal class="mb-4">
          <div class="kicker"><span class="k-num">07</span><span data-en="FAQ">أسئلة شائعة</span></div>
          <h2 class="title-lg mb-0" data-en="MEP — <span class='accent-word'>common questions</span>">أعمال MEP — <span class="accent-word">أسئلة شائعة</span></h2>
        </div>
        <div class="faq" data-reveal>
          @foreach ($faq as $i => $q)
            <details class="faq-item" @if ($i === 0) open @endif>
              <summary><span class="faq-n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><span data-en="{{ $q[2] }}">{{ $q[0] }}</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
              <p data-en="{{ $q[3] }}">{{ $q[1] }}</p>
            </details>
          @endforeach
        </div>
      </div>
    </section>

    <div id="cta"></div>
  </main>

  <div id="site-footer"></div>
@endsection

@push('scripts')
<script>
@verbatim
  UPC.page(function () {
    const U = UPC, ui = U.ui, t = U.t, e = U.esc;
    const all = ui.projects();

    /* MEP project list — shared with the MEP profile (meta.mep, see `php artisan mep:export`):
       ongoing first, then mep.order; MEP title / brief / images override the general project fields */
    const pick = all.filter(p => p.mep)
      .sort((a, b) => ((a.status === 'ongoing' ? 0 : 1) - (b.status === 'ongoing' ? 0 : 1)) || ((a.mep.order || 99) - (b.mep.order || 99)))
      .map(p => Object.assign({}, p, { title: p.mep.title || p.title, cover: (p.mep.images || [])[0] || p.cover, about: p.mep.about }));

    U.qs('#hero').innerHTML = ui.pageHero({
      num: 'MEP', kicker: U.tr('الأعمال الكهروميكانيكية', 'Mechanical · Electrical · Plumbing'),
      title: U.tr('أعمال *MEP*\nمتكاملة بدقة', 'Complete *MEP*\nworks, precisely'),
      text: U.tr('تكييف وتهوية، كهرباء وتوزيع طاقة، سباكة، مكافحة حريق، تيار خفيف وطاقة شمسية — تصميم وتوريد وتركيب وتشغيل لمشاريع المنطقة الشرقية.', 'HVAC, electrical & power, plumbing, firefighting, low current and solar — design, supply, installation and commissioning across the Eastern Province.'),
      images: ['assets/img/projects/infinity-corniche/18.jpg', 'assets/img/projects/bayfront/01.jpg', 'assets/img/projects/imi-industrial/06.jpg'],
      crumbs: [{ label: U.tr('أعمال MEP', 'MEP') }], index: [String(pick.length).padStart(2, '0'), U.tr('مشروع', 'projects')]
    });

    const facts = [
      ['fa-solid fa-calendar-check', U.tr('سنة التأسيس', 'Founded'), '2022', U.tr('في المملكة العربية السعودية', 'in Saudi Arabia')],
      ['fa-solid fa-location-dot', U.tr('المقر', 'Based in'), U.tr('الخبر', 'Al Khobar'), U.tr('المنطقة الشرقية', 'Eastern Province')],
      ['fa-solid fa-layer-group', U.tr('التخصصات', 'Disciplines'), '9', U.tr('ميكانيكية · كهربائية · ذكية', 'Mechanical · electrical · smart')],
      ['fa-solid fa-helmet-safety', U.tr('مشاريع MEP', 'MEP projects'), String(pick.length), U.tr('سكنية · تجارية · صناعية', 'Residential · commercial · industrial')]
    ];
    U.qs('#mepFacts').innerHTML = facts.map((f, i) => `<div class="mf ${i === 0 ? 'navy' : ''}"><span class="mf-ic"><i class="${f[0]}"></i></span><small>${e(f[1])}</small><b>${e(f[2])}</b><span>${e(f[3])}</span></div>`).join('');

    const disc = [
      ['fa-solid fa-fan', U.tr('التكييف والتهوية HVAC', 'HVAC'), U.tr('ميكانيكا', 'Mechanical'), U.tr('أنظمة VRF / VRV وDX والمياه المبرّدة، مجاري الهواء، التهوية واتزان الهواء.', 'VRF / VRV, DX & chilled-water systems, ducting, ventilation and air balancing.')],
      ['fa-solid fa-fire-extinguisher', U.tr('مكافحة الحريق', 'Firefighting'), U.tr('ميكانيكا', 'Mechanical'), U.tr('شبكات الرشاشات، مضخات الحريق، الحنفيات وأنظمة الإطفاء.', 'Sprinkler networks, fire pumps, hydrants and suppression systems.')],
      ['fa-solid fa-faucet-drip', U.tr('السباكة', 'Plumbing'), U.tr('ميكانيكا', 'Mechanical'), U.tr('شبكات المياه والصرف والتمديدات الصحية لجميع أنواع المباني.', 'Water supply, drainage and sanitary networks for every building type.')],
      ['fa-solid fa-gears', U.tr('الأعمال الميكانيكية', 'Mechanical works'), U.tr('ميكانيكا', 'Mechanical'), U.tr('التركيبات الميكانيكية والمضخات وغرف المعدات.', 'Mechanical installations, pumps and plant-room works.')],
      ['fa-solid fa-bolt', U.tr('الأعمال الكهربائية', 'Electrical works'), U.tr('كهرباء', 'Electrical'), U.tr('المواسير وحوامل الكابلات والتمديدات والإنارة وكهربة المباني بالكامل.', 'Conduits, cable trays, wiring, lighting and complete building electrification.')],
      ['fa-solid fa-plug-circle-bolt', U.tr('توزيع الطاقة', 'Power distribution'), U.tr('كهرباء', 'Electrical'), U.tr('لوحات MDB / SMDB والمحولات والكابلات.', 'MDB / SMDB panels, transformers and cabling.')],
      ['fa-solid fa-network-wired', U.tr('التيار الخفيف', 'Low current'), U.tr('كهرباء', 'Electrical'), U.tr('الشبكات والكاميرات وإنذار الحريق والتحكم في الدخول والاتصالات.', 'Data, CCTV, fire alarm, access control and communication networks.')],
      ['fa-solid fa-solar-panel', U.tr('الطاقة الشمسية', 'Solar PV'), U.tr('كهرباء', 'Electrical'), U.tr('أنظمة الأسطح والأرضية، التخزين والربط بالشبكة.', 'Rooftop & ground-mounted PV, storage and grid connection.')],
      ['fa-solid fa-house-signal', U.tr('المنازل الذكية', 'Smart home'), U.tr('أنظمة ذكية', 'Smart systems'), U.tr('أتمتة الإنارة والتكييف والأمن والتحكم الذكي.', 'Automation of lighting, climate and security with smart control.')]
    ];
    U.qs('#mepDisciplines').innerHTML = disc.map((d, i) => `<div class="col-md-6 col-lg-4"><div class="card-x"><span class="cx-num">0${i + 1}</span><span class="cx-icon"><i class="${d[0]}"></i></span><small class="mep-tag">${e(d[2])}</small><h3>${e(d[1])}</h3><p>${e(d[3])}</p></div></div>`).join('');

    const steps = [
      [U.tr('مراجعة التصميم', 'Design review'), U.tr('المخططات التنفيذية وتنسيق الأنظمة', 'Shop drawings & coordination')],
      [U.tr('التوريد', 'Supply'), U.tr('معدات معتمدة من موردين موثوقين', 'Approved equipment, trusted suppliers')],
      [U.tr('التركيب', 'Installation'), U.tr('فرق ميدانية بإشراف هندسي', 'Site teams under engineering supervision')],
      [U.tr('الاختبار والتشغيل', 'Testing & commissioning'), U.tr('فحص كل نظام قبل التسليم', 'Every system verified before handover')],
      [U.tr('الصيانة', 'Maintenance'), U.tr('عقود دورية ووقائية بعد التسليم', 'Periodic & preventive contracts')]
    ];
    U.qs('#mepSteps').innerHTML = steps.map((s, i) => `<div class="ms"><span class="ms-n">0${i + 1}</span><b>${e(s[0])}</b><small>${e(s[1])}</small></div>`).join('');

    U.qs('#mepProjects').innerHTML = pick.map((p, i) => `<div class="col-md-6 col-lg-4">${ui.projectCard(p, i)}${p.about ? `<p class="mep-about">${e(t(p.about))}</p>` : ''}</div>`).join('');
    U.qs('#mepRecords').innerHTML = ui.recordsTable('leadership');
    U.qs('#mepClients').innerHTML = ui.partnerMarquee();
    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
@endverbatim
</script>
@endpush
