@extends('layouts.site')

@section('title', tr('خدماتنا: مقاولات عامة، MEP، طاقة شمسية وصيانة | الترا بروجرس', 'Services: General Contracting, MEP, Solar & Maintenance | Ultra Progress'))
@section('description', tr('مقاولات عامة وأعمال إنشائية، أعمال MEP كهروميكانيكية، أنظمة طاقة شمسية، وصيانة وتشغيل — فريق واحد من التصميم حتى التسليم.', 'General contracting and structural works, MEP, solar energy systems, operation and maintenance — one team from design to handover.'))
@section('body')data-page="services" data-title-en="Services: General Contracting, MEP, Solar & Maintenance | Ultra Progress"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <!-- SERVICE INDEX -->
    <section class="section section-sand pattern-bg" style="padding-top:calc(var(--section-y) * .6);padding-bottom:calc(var(--section-y) * .6)">
      <div class="container">
        <div class="row g-3" id="svcIndex" data-stagger=".06"></div>
      </div>
    </section>

    <!-- DETAILED BLOCKS -->
    <section class="section" style="padding-top:calc(var(--section-y) * .5)">
      <div class="container" id="svcBlocks"></div>
    </section>

    <!-- MEP SCOPE -->
    <section class="section section-sand pattern-bg" id="mep-scope">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">MEP</span><span data-en="Scope of work">نطاق العمل</span></div>
            <h2 class="title-lg mb-0" data-en="Complete MEP solutions with <span class='accent-word'>precision</span>">حلول MEP متكاملة <span class="accent-word">بدقة</span> وموثوقية</h2>
          </div>
          <p class="lead-2 mb-0" style="max-width:460px" data-reveal data-en="Across all project types — residential, commercial, hospitality, industrial and government.">لجميع أنواع المشاريع — السكنية والتجارية والفندقية والصناعية والحكومية.</p>
        </div>
        <div class="row g-4" id="mepScope" data-stagger=".1"></div>
      </div>
    </section>

    <!-- SOLAR -->
    <section class="section section-navy pattern-bg" id="solar" style="scroll-margin-top:90px">
      <div class="ghost-word" style="top:40px;inset-inline-end:-2%" aria-hidden="true">SOLAR</div>
      <div class="container position-relative">
        <div class="row g-5 align-items-end mb-5">
          <div class="col-lg-7" data-reveal>
            <div class="kicker"><span class="k-num">☀</span><span data-en="Energy · Efficiency · Impact">طاقة · كفاءة · أثر</span></div>
            <h2 class="title-lg" data-en="Sustainable today, <span class='accent-word'>cleaner tomorrow</span>">مستدامة اليوم، <span class="accent-word">أنظف غداً</span></h2>
            <p class="lead-2 mb-0" data-en="We design, supply, install and maintain solar energy systems that help reduce energy costs and carbon footprint while ensuring superior performance and reliability.">نصمم ونورد ونركّب ونصون أنظمة الطاقة الشمسية التي تساعد على خفض تكاليف الطاقة والبصمة الكربونية مع ضمان أداء وموثوقية عالية.</p>
          </div>
          <div class="col-lg-5"><div class="row g-4" id="solarStats"></div></div>
        </div>
        <div class="row g-4" id="solarSolutions" data-stagger=".08"></div>
        <div class="mt-sec" data-reveal>
          <div class="kicker"><span class="k-num">MW</span><span data-en="Our solar energy projects">مشاريع الطاقة الشمسية</span></div>
        </div>
        <div class="row g-4 mt-1" id="solarProjects" data-stagger=".1"></div>
        <div class="mt-sec" data-reveal>
          <div class="kicker"><span class="k-num">◇</span><span data-en="Where we deliver">مواقع التنفيذ</span></div>
        </div>
        <div class="solar-tiles mt-2" id="solarTiles" data-stagger=".08"></div>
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
    const svcs = U.store.all('services'), so = U.store.get('solar') || { stats: [], solutions: [], projects: [], locations: [] };

    U.qs('#hero').innerHTML = ui.pageHero({
      num: '02', kicker: U.tr('خدماتنا', 'Services'),
      title: U.tr('حلول متكاملة\nلكل *مرحلة* من مشروعك', 'End-to-end solutions\nfor *every phase*'),
      text: U.tr('من المقاولات العامة وأعمال الكهروميكانيك إلى الطاقة الشمسية والصيانة — فريق واحد مسؤول عن مشروعك من البداية حتى التسليم.', 'From general contracting and MEP to solar energy and maintenance — one accountable team from start to handover.'),
      image: 'assets/img/projects/chevron/04.jpg', crumbs: [{ label: U.tr('خدماتنا', 'Services') }], index: ['02', '06']
    });

    U.qs('#svcIndex').innerHTML = svcs.map((v, i) => `<div class="col-6 col-md-4 col-xl"><a class="pill-x" href="#${e(v.id)}"><span class="px-ic"><i class="${e(v.icon)}"></i></span><span><b>${e(t(v.title))}</b><small class="num">${String(i + 1).padStart(2, '0')}</small></span></a></div>`).join('');

    U.qs('#svcBlocks').innerHTML = svcs.map((v, i) => `
      <article class="svc-block" id="${e(v.id)}">
        <div data-reveal>
          <span class="svc-ic"><i class="${e(v.icon)}"></i></span>
          <span class="svc-num">${String(i + 1).padStart(2, '0')} / ${String(svcs.length).padStart(2, '0')}</span>
          <h2 class="title-md mt-2">${e(t(v.title))}</h2>
          <p class="lead-2">${e(t(v.text))}</p>
          <ul class="ticks">${(t(v.items) || []).map(x => `<li>${e(x)}</li>`).join('')}</ul>
          <div class="mt-4">${v.id === 'solar' ? ui.btn('#solar', U.tr('تفاصيل الطاقة الشمسية', 'Solar details'), 'fa-solid fa-solar-panel', 'ghost sm') : ui.btn('contact', U.tr('اطلب هذه الخدمة', 'Request this service'), null, 'ghost sm')}</div>
        </div>
        <div class="svc-media"><div class="arch-wrap"><div class="arch-outline"></div><div class="arch" data-img-reveal data-parallax="5"><img src="${e(ui.img(v.image))}" alt="${e(t(v.title))}" loading="lazy"></div></div></div>
      </article>`).join('');

    const groups = [
      { ic: 'fa-solid fa-fan', title: U.tr('الأنظمة الميكانيكية', 'Mechanical systems'), items: [U.tr('التكييف والتهوية HVAC', 'HVAC (heating, ventilation & AC)'), U.tr('مكافحة الحريق وأنظمة الإطفاء', 'Fire fighting & suppression systems'), U.tr('السباكة وشبكات الصرف', 'Plumbing & drainage networks'), U.tr('أنظمة VRF / DX / المياه المبردة', 'VRF / DX / chilled-water systems')] },
      { ic: 'fa-solid fa-bolt', title: U.tr('الأنظمة الكهربائية والذكية', 'Electrical & smart systems'), items: [U.tr('توزيع الطاقة والمحولات', 'Power distribution & transformers'), U.tr('التيار الخفيف وشبكات الاتصالات', 'Low current & communication networks'), U.tr('الخلايا الشمسية والطاقة المتجددة', 'Solar cells & renewable energy'), U.tr('المنازل الذكية والأتمتة', 'Smart home & automation')] },
      { ic: 'fa-solid fa-screwdriver-wrench', title: U.tr('التشغيل والصيانة', 'Operation & maintenance'), items: [U.tr('صيانة وتشغيل التشلرات', 'Chiller operation & maintenance'), U.tr('عقود صيانة دورية ووقائية', 'Periodic & preventive contracts'), U.tr('الاختبار والتشغيل', 'Testing & commissioning'), U.tr('دعم ما بعد التسليم', 'After-handover support')] }
    ];
    U.qs('#mepScope').innerHTML = groups.map((g, i) => `<div class="col-lg-4"><div class="card-x"><span class="cx-num">0${i + 1}</span><span class="cx-icon"><i class="${g.ic}"></i></span><h3>${e(g.title)}</h3><ul class="ticks mt-3">${g.items.map(x => `<li>${e(x)}</li>`).join('')}</ul></div></div>`).join('');

    U.qs('#solarStats').innerHTML = so.stats.map(x => `<div class="col-6"><div class="stat-line"><b>${ui.statSup(x)}</b></div><small style="color:rgba(255,255,255,.6)">${e(t(x.label))}</small></div>`).join('');
    U.qs('#solarSolutions').innerHTML = so.solutions.map((x, i) => `<div class="col-md-6 col-lg-3"><div class="card-x"><span class="cx-num">0${i + 1}</span><span class="cx-icon"><i class="${e(x.icon)}"></i></span><h4>${e(t(x.title))}</h4><p>${e(t(x.text))}</p></div></div>`).join('');
    const maxMw = Math.max(1, ...so.projects.map(p => +p.mw || 0));
    U.qs('#solarProjects').innerHTML = so.projects.map(p => `<div class="col-md-4"><div class="mw-card"><div class="mw-img"><img src="${e(ui.img(p.image))}" alt="${e(t(p.title))}" loading="lazy"></div><div class="mw-bar"><span style="width:${Math.round((+p.mw || 0) / maxMw * 100)}%"></span></div><div class="mw-b"><div><h4>${e(t(p.title))}</h4><small>${e(t(p.use))}</small></div><div class="mw-v">${U.fmt.num(p.mw, 1)}<span>MW</span></div></div></div></div>`).join('');
    U.qs('#solarTiles').innerHTML = so.locations.map(l => { const parts = t(l).split('—'); return `<a class="tile arch-t glightbox" href="${e(ui.img(l.image))}" data-gallery="solar"><img src="${e(ui.img(l.image))}" alt="" loading="lazy"><div class="t-body"><h4>${e(parts[0].trim())}</h4><small>${e((parts[1] || '').trim())}</small></div></a>`; }).join('');

    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
