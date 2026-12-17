@extends('layouts.site')

@section('title', tr('الترا بروجرس للمقاولات | مقاولات عامة وأعمال MEP وطاقة شمسية في الخبر', 'Ultra Progress Contracting | General Contracting, MEP & Solar in Al Khobar'))
@section('description', tr('شركة سعودية للمقاولات العامة وأعمال MEP الكهروميكانيكية والطاقة الشمسية في الخبر والمنطقة الشرقية — فنادق ومراكز تجارية وفلل ومنشآت صناعية.', 'Saudi general contracting, MEP and solar energy company in Al Khobar and the Eastern Province — hotels, malls, villas and industrial facilities.'))
@section('body')data-page="home" data-title-en="Ultra Progress Contracting | General Contracting, MEP & Solar in Al Khobar"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <!-- HERO -->
    <section class="hero pattern-bg" data-hero id="hero"></section>

    <!-- ABOUT + BENTO -->
    <section class="section" id="about">
      <div class="container">
        <div class="row g-5 align-items-end sec-head">
          <div class="col-lg-7" data-reveal>
            <div class="kicker"><span class="k-num">01</span><span>من نحن</span></div>
            <h2 class="title-lg mb-0" data-lines><span class="reveal-line"><span>شريك موثوق في تحويل</span></span><span class="reveal-line"><span>الرؤى الطموحة إلى <span class="accent-word">واقع</span></span></span></h2>
          </div>
          <div class="col-lg-5" data-reveal data-delay=".1">
            <p class="lead-2" id="aboutText"></p>
            <a href="{{ url('about') }}" class="link-arrow"><span data-en="Discover UPC">تعرّف على الشركة</span><i class="fa-solid fa-arrow-left"></i></a>
          </div>
        </div>
        <div class="bento" id="bento" data-stagger=".08"></div>
      </div>
    </section>

    <!-- SERVICES -->
    <section class="section section-sand pattern-bg" id="services">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">02</span><span data-en="What we offer">ماذا نقدم</span></div>
            <h2 class="title-lg mb-0" data-en="Comprehensive solutions for <span class='accent-word'>every phase</span> of your project">حلول متكاملة تغطي <span class="accent-word">كل مرحلة</span> من مشروعك</h2>
          </div>
          <div data-reveal data-delay=".1"><a href="{{ url('services') }}" class="btn-x ghost"><span data-en="All services">كل الخدمات</span><span class="ic"><i class="fa-solid fa-arrow-left"></i></span></a></div>
        </div>
        <div class="svc-list" id="svcList"></div>
      </div>
    </section>

    <!-- STATEMENT -->
    <section class="section">
      <div class="container" style="max-width:1100px">
        <div class="kicker center justify-content-center d-flex"><span class="k-num">03</span><span data-en="Our mission">رسالتنا</span></div>
        <p class="statement scrub-words text-center" id="statement"></p>
      </div>
    </section>

    <!-- PROJECTS RAIL -->
    <section class="section rail-section section-sand" id="projects" style="padding-bottom:var(--section-y)">
      <div class="container">
        <div class="rail-head">
          <div data-reveal>
            <div class="kicker"><span class="k-num">04</span><span data-en="Featured projects">مشاريع مختارة</span></div>
            <h2 class="title-lg mb-0" data-en="Landmarks we are <span class='accent-word'>proud</span> of">معالم نفخر <span class="accent-word">بالمشاركة</span> فيها</h2>
          </div>
          <a href="{{ url('projects') }}" class="btn-x" data-reveal><span data-en="All projects">كل المشاريع</span><span class="ic"><i class="fa-solid fa-arrow-left"></i></span></a>
        </div>
      </div>
      <div class="rail-wrap"><div class="rail" id="rail"></div></div>
    </section>

    <!-- SOLAR -->
    <section class="section section-navy pattern-bg" id="solar">
      <div class="ghost-word" style="bottom:20px;inset-inline-start:-2%" aria-hidden="true">SOLAR</div>
      <div class="container position-relative">
        <div class="row g-5 align-items-center">
          <div class="col-lg-6" data-reveal>
            <div class="kicker"><span class="k-num">05</span><span data-en="Energy · Efficiency · Impact">طاقة · كفاءة · أثر</span></div>
            <h2 class="title-lg" data-en="Powering a <span class='accent-word'>sustainable</span> future">نُشغّل مستقبلاً <span class="accent-word">مستداماً</span></h2>
            <p class="lead-2" data-en="We design, supply, install and maintain solar energy systems that reduce energy costs and carbon footprint while ensuring superior performance and reliability.">نصمم ونورد ونركّب ونصون أنظمة الطاقة الشمسية التي تخفض تكاليف الطاقة والبصمة الكربونية مع ضمان أداء وموثوقية عالية.</p>
            <div class="row g-4 mt-2" id="solarStats"></div>
            <div class="mt-5"><a href="{{ url('services') }}#solar" class="btn-x orange"><span data-en="Solar solutions">حلول الطاقة الشمسية</span><span class="ic"><i class="fa-solid fa-solar-panel"></i></span></a></div>
          </div>
          <div class="col-lg-6">
            <div class="arch-wrap" style="max-width:480px;margin-inline-start:auto">
              <div class="arch-outline"></div>
              <div class="arch" style="aspect-ratio:4/4.8" data-img-reveal data-parallax="6"><img src="{{ asset('assets/img/brochure/solar-sunset.jpg') }}" alt="" id="solarImg"></div>
            </div>
          </div>
        </div>
        <div class="row g-4 mt-5" id="solarProjects" data-stagger=".1"></div>
      </div>
    </section>

    <!-- QUOTE: Vision / Mission / Values -->
    <section class="section pattern-bg" id="direction">
      <div class="container">
        <div class="vm-grid">
          <div class="quote-wrap" id="quote"></div>
          <div class="vm-media" data-reveal>
            <div class="arch-wrap"><div class="arch-outline"></div>
              <div class="arch">
                <img src="{{ asset('assets/img/brochure/vision.jpg') }}" alt="" data-quote-img class="on">
                <img src="{{ asset('assets/img/brochure/mission.jpg') }}" alt="" data-quote-img loading="lazy">
                <img src="{{ asset('assets/img/brochure/values.jpg') }}" alt="" data-quote-img loading="lazy">
              </div>
            </div>
            <div class="vm-tag" data-quote-tag></div>
          </div>
        </div>
      </div>
    </section>

    <!-- PARTNERS -->
    <section class="section section-sand" style="padding-bottom:calc(var(--section-y) * .7)">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">06</span><span data-en="Trusted by">ثقة عملائنا</span></div>
            <h2 class="title-lg mb-0" data-en="Partners of <span class='accent-word'>success</span>">شركاء <span class="accent-word">النجاح</span></h2>
          </div>
          <a href="{{ url('clients') }}" class="link-arrow" data-reveal><span data-en="All clients">كل العملاء</span><i class="fa-solid fa-arrow-left"></i></a>
        </div>
      </div>
      <div id="partners" data-reveal></div>
    </section>

    <!-- CERTIFICATES -->
    <section class="section" id="credentials">
      <div class="container">
        <div class="creds-grid">
          <div class="creds-intro" data-reveal>
            <div class="kicker"><span class="k-num">07</span><span data-en="Credentials">الاعتمادات</span></div>
            <h2 class="title-lg" data-en="Certified to <span class='accent-word'>international</span> standards">معتمدون وفق المعايير <span class="accent-word">الدولية</span></h2>
            <p class="lead-2 mb-0" data-en="Integrated management systems for quality, environment and occupational health & safety — plus full, valid government registrations.">أنظمة إدارة متكاملة للجودة والبيئة والصحة والسلامة المهنية، مع تسجيلات حكومية سارية ومكتملة.</p>
            <div class="iso-row" id="isoRow"></div>
            <a href="{{ url('credentials') }}" class="btn-x ghost"><span data-en="Credentials & fleet">الاعتمادات والمعدات</span><span class="ic"><i class="fa-solid fa-arrow-left"></i></span></a>
          </div>
          <div class="cert-list" id="certs" data-stagger=".06"></div>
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
    const U = UPC, ui = U.ui, t = U.t, e = U.esc, s = U.store.get('settings');
    const arrow = U.arrow();

    /* HERO */
    const h = s.hero, st = s.stats || [];
    // hero arcade = first 3 featured projects (order/selection controlled from CMS); tallest arch in the middle
    const feat = ui.projects().filter(p => p.featured).slice(0, 3);
    const arcade = feat.length === 3 ? [feat[1], feat[0], feat[2]] : feat;
    U.qs('#hero').innerHTML = `
      <div class="hero-deco" aria-hidden="true"><span class="hd-arch" style="width:520px;height:640px;top:12%;inset-inline-end:-120px"></span><span class="hd-arch" style="width:380px;height:470px;bottom:-200px;inset-inline-start:8%"></span></div>
      <div class="container"><div class="hero-grid">
        <div>
          <h1>${U.titleLines(t(h.title))}</h1>
          <p class="lead-2" data-hero-fade style="max-width:600px">${e(t(h.text))}</p>
          <div class="hero-actions" data-hero-fade>
            ${ui.btn('projects', U.tr('استعرض مشاريعنا', 'Explore our projects'))}
            ${ui.btn('contact', U.tr('اطلب عرض سعر', 'Request a quote'), 'fa-solid fa-phone', 'ghost')}
          </div>
          <div class="hero-mini" data-hero-fade>
            ${st.slice(0, 3).map(x => `<div class="hm"><b>${ui.statSup(x)}</b><span>${e(t(x.label))}</span></div>`).join('')}
          </div>
        </div>
        <div class="hero-arcade">
          <div class="spin-badge" data-hero-pop aria-hidden="true">
            <svg viewBox="0 0 130 130"><defs><path id="circ" d="M65,65 m-52,0 a52,52 0 1,1 104,0 a52,52 0 1,1 -104,0"/></defs><text><textPath href="#circ">ULTRA PROGRESS · CONTRACTING · SINCE 2024 ·</textPath></text></svg>
            <span class="sb-core"><img src="${U.url('assets/img/brand/logo-light.png')}" alt=""></span>
          </div>
          ${arcade.map((p, k) => `<a class="ha ha-${k + 1}" href="${U.url('projects/' + encodeURIComponent(p.id))}" data-hero-img data-cursor="${U.tr('عرض', 'View')}"><img src="${e(ui.img(p.cover))}" alt="${e(t(p.title))}" ${k === 1 ? 'fetchpriority="high"' : 'loading="lazy"'}><span class="ha-cap"><b>${e(t(p.title))}</b><small><i class="fa-solid fa-location-dot"></i>${e(t(p.location))}</small></span></a>`).join('')}
          <div class="float-card glass" data-hero-pop><span class="fc-ic"><i class="fa-solid fa-certificate"></i></span><div><b>ISO</b><span>9001 · 14001 · 45001<br>${U.tr('معتمدون دولياً', 'Internationally certified')}</span></div></div>
        </div>
      </div></div>`;

    /* ABOUT + BENTO */
    U.qs('#aboutText').textContent = t(s.about);
    const by = k => st.find(x => x.key === k) || { value: 0, label: '' };
    U.qs('#bento').innerHTML = `
      <div class="b-years"><span class="b-ic"><i class="fa-solid fa-helmet-safety"></i></span><div><div class="b-num">${ui.statSup(by('years'))}</div><div class="b-lbl">${e(t(by('years').label))}</div></div></div>
      <div class="b-projects"><span class="b-ic"><i class="fa-solid fa-building"></i></span><div><div class="b-num">${ui.statSup(by('projects'))}</div><div class="b-lbl">${e(t(by('projects').label))}</div></div></div>
      <div class="b-partners"><span class="b-ic"><i class="fa-solid fa-handshake"></i></span><div><div class="b-num">${ui.statSup(by('clients'))}</div><div class="b-lbl">${e(t(by('clients').label))}</div></div></div>
      <div class="b-vision"><div class="kicker mb-2"><span class="k-num">∗</span><span>${U.tr('رؤيتنا', 'Our vision')}</span></div><p class="title-md mb-0" style="color:var(--navy);font-family:var(--ff-head);font-weight:700;line-height:1.5">${e(t(s.vision))}</p><div class="d-flex gap-2 flex-wrap mt-3">${(s.badges || []).map(b => `<span class="badge-soft"><i class="${e(b.icon)}"></i>${e(b.text)}</span>`).join('')}</div></div>
      <div class="b-solar b-img b-photo"><img src="${U.url('assets/img/projects/aldanah-khobar/01.jpg')}" alt="${U.tr('فريق الترا بروجرس في موقع مشروع الدانة بالخبر', 'Ultra Progress team on site at Al Danah, Al Khobar')}" loading="lazy">
        <div class="b-cap"><span class="b-cap-k"><i class="fa-solid fa-helmet-safety"></i>${U.tr('من الموقع', 'On site')}</span><b>${U.tr('فريقنا في مشروع الدانة', 'Our team at Al Danah')}</b><small><i class="fa-solid fa-location-dot"></i>${U.tr('الخبر · روشن', 'Al Khobar · ROSHN')}</small></div></div>`;

    /* SERVICES */
    U.qs('#svcList').innerHTML = U.store.all('services').map((v, i) => `
      <a class="svc-row" href="${U.url('services#' + v.id)}" data-img="${e(ui.img(v.image))}">
        <span class="s-num">${String(i + 1).padStart(2, '0')}</span>
        <span class="s-thumb"><img src="${e(ui.img(v.image))}" alt="" loading="lazy"></span>
        <h3>${e(t(v.title))}</h3><p>${e(t(v.text))}</p>
        <span class="s-go"><i class="fa-solid ${arrow}"></i></span>
      </a>`).join('');

    /* STATEMENT */
    const stmt = U.qs('#statement'); stmt.removeAttribute('data-split'); stmt.textContent = t(s.mission) + ' ' + U.tr('نلتزم بالجودة والابتكار المستمر ونترك بصمة مميزة في كل مشروع ننفذه.', 'We are committed to quality and continuous innovation, leaving a distinctive mark on every project we build.');

    /* RAIL */
    U.qs('#rail').innerHTML = ui.projects().filter(p => p.featured).map(ui.projectCard).join('');

    /* SOLAR */
    const so = U.store.get('solar');
    U.qs('#solarStats').innerHTML = so.stats.map(x => `<div class="col-6"><div class="stat-line"><b>${ui.statSup(x)}</b></div><small style="color:rgba(255,255,255,.6)">${e(t(x.label))}</small></div>`).join('');
    U.qs('#solarProjects').innerHTML = so.projects.map((p, i) => `<div class="col-md-4"><div class="card-x"><span class="cx-num">0${i + 1}</span><span class="cx-icon"><i class="fa-solid fa-solar-panel"></i></span><h4>${e(t(p.title))}</h4><p>${e(t(p.use))}</p><div class="stat-line mt-3"><b>${U.fmt.num(p.mw, 1)}</b><span style="color:var(--orange-2)">MW</span></div></div></div>`).join('');

    /* QUOTE */
    const vals = U.store.all('values');
    const panes = [
      { ic: 'fa-solid fa-eye', lbl: U.tr('الرؤية', 'Vision'), q: t(s.vision), tag: [U.tr('رؤية 2030', 'Vision 2030'), U.tr('ريادة قطاع المقاولات', 'Leading the contracting sector')] },
      { ic: 'fa-solid fa-bullseye', lbl: U.tr('الرسالة', 'Mission'), q: t(s.mission), tag: [U.tr('حلول مستدامة', 'Sustainable solutions'), U.tr('رضا العملاء أولاً', 'Client satisfaction first')] },
      { ic: 'fa-solid fa-gem', lbl: U.tr('قيمنا', 'Values'), q: vals.map(v => t(v.title)).join(' · '), tag: [U.tr('السلامة أولاً', 'Safety first'), 'ISO 45001 · 9001'] }
    ];
    U.qs('#quote').innerHTML = `<div class="kicker"><span class="k-num">∗</span><span>${U.tr('اتجاهنا', 'Our direction')}</span></div>
      <span class="quote-mark" aria-hidden="true">“</span>
      ${panes.map(p => `<div class="quote-pane"><blockquote>${e(p.q)}</blockquote></div>`).join('')}
      <div class="quote-tabs" role="tablist">${panes.map(p => `<button class="quote-tab" role="tab" data-tag="${e(`<i class='${p.ic}'></i><span><b>${p.tag[0]}</b><small>${p.tag[1]}</small></span>`)}"><span class="qt-ic"><i class="${p.ic}"></i></span><b>${p.lbl}</b><span class="qt-prog"></span></button>`).join('')}</div>`;

    /* PARTNERS / CERTS / CTA */
    U.qs('#partners').innerHTML = ui.partnerMarquee();
    U.qs('#certs').innerHTML = ui.certCards(U.store.all('certificates').filter(c => !/^ISO/.test(c.code)));
    U.qs('#isoRow').innerHTML = ui.isoSeals();
    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
