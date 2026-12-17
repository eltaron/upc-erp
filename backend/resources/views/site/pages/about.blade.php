@extends('layouts.site')

@section('title', tr('من نحن — شركة مقاولات في الخبر | الترا بروجرس للمقاولات', 'About Us — Contracting Company in Al Khobar | Ultra Progress Contracting'))
@section('description', tr('تعرّف على الترا بروجرس للمقاولات: رؤيتنا ورسالتنا وقيمنا وفريقنا، وخبرتنا في المقاولات العامة وأعمال MEP والطاقة الشمسية في المملكة.', 'Meet Ultra Progress Contracting: our vision, mission, values and team, and our experience in general contracting, MEP and solar across Saudi Arabia.'))
@section('body')data-page="about" data-title-en="About Us — Contracting Company in Al Khobar | Ultra Progress Contracting"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <!-- STORY -->
    <section class="section">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-6" data-reveal>
            <div class="kicker"><span class="k-num">01</span><span data-en="Our story">قصتنا</span></div>
            <h2 class="title-lg" data-en="Deep expertise, a <span class='accent-word'>passion</span> for excellence">خبرة عميقة <span class="accent-word">وشغف</span> بالتميز</h2>
            <p class="lead-2" id="aboutText"></p>
            <p class="lead-2" data-en="Our leadership team brings years of hands-on delivery on landmark projects across the Kingdom — from NEOM and Retal villa communities to hotels, towers and Saudi Aramco schools.">يحمل فريقنا القيادي سنوات من التنفيذ الميداني في مشاريع بارزة بالمملكة — من نيوم ومجمعات فلل رتال إلى الفنادق والأبراج ومدارس أرامكو السعودية.</p>
            <div class="d-flex gap-3 flex-wrap mt-4" id="aboutBtns"></div>
          </div>
          <div class="col-lg-6">
            <div class="about-img arch-wrap" style="max-width:500px;margin-inline-start:auto">
              <div class="arch-outline"></div>
              <div class="arch" data-img-reveal data-parallax="5"><img src="{{ asset('assets/img/brochure/sadeeq-site.jpg') }}" alt="UPC team on site"></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- STATS -->
    <section class="section section-sand pattern-bg" style="padding-top:calc(var(--section-y) * .7);padding-bottom:calc(var(--section-y) * .7)">
      <div class="container"><div class="bento" id="bento" data-stagger=".08"></div></div>
    </section>

    <!-- VISION / MISSION -->
    <section class="section pattern-bg" id="direction">
      <div class="container">
        <div class="vm-grid">
          <div class="quote-wrap" id="quote"></div>
          <div class="vm-media" data-reveal>
            <div class="arch-wrap"><div class="arch-outline"></div>
              <div class="arch">
                <img src="{{ asset('assets/img/brochure/vision.jpg') }}" alt="" data-quote-img class="on">
                <img src="{{ asset('assets/img/brochure/mission.jpg') }}" alt="" data-quote-img loading="lazy">
              </div>
            </div>
            <div class="vm-tag" data-quote-tag></div>
          </div>
        </div>
      </div>
    </section>

    <!-- VALUES -->
    <section class="section section-navy pattern-bg">
      <div class="ghost-word" style="top:40px;inset-inline-end:-2%" aria-hidden="true">VALUES</div>
      <div class="container position-relative">
        <div class="sec-head" data-reveal>
          <div class="kicker"><span class="k-num">03</span><span data-en="Our values">قيمنا</span></div>
          <h2 class="title-lg mb-0" data-en="Principles we <span class='accent-word'>build</span> on">مبادئ <span class="accent-word">نبني</span> عليها</h2>
        </div>
        <div class="row g-4" id="values" data-stagger=".08"></div>
      </div>
    </section>

    <!-- TIMELINE + WHY -->
    <section class="section">
      <div class="container">
        <div class="row g-5">
          <div class="col-lg-6">
            <div data-reveal>
              <div class="kicker"><span class="k-num">04</span><span data-en="Our journey">مسيرتنا</span></div>
              <h2 class="title-lg" data-en="From experience <span class='accent-word'>to leadership</span>">من الخبرة <span class="accent-word">إلى الريادة</span></h2>
            </div>
            <div class="tl mt-5" id="timeline"><div class="tl-line"><span></span></div></div>
          </div>
          <div class="col-lg-6">
            <div class="why-box" data-reveal>
              <div class="kicker"><span class="k-num">05</span><span data-en="Why UPC">لماذا UPC</span></div>
              <h3 class="title-md" data-en="Why clients choose us">لماذا يختارنا عملاؤنا</h3>
              <ul class="ticks mt-4" id="whyUs"></ul>
            </div>
            <div class="mt-4" data-reveal>
              <div class="kicker"><span class="k-num">06</span><span data-en="Official data">البيانات الرسمية</span></div>
              <div class="docs-grid" id="docs" style="grid-template-columns:1fr 1fr"></div>
            </div>
          </div>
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
    const U = UPC, ui = U.ui, t = U.t, e = U.esc, s = U.store.get('settings'), st = s.stats || [];

    U.qs('#hero').innerHTML = ui.pageHero({
      num: '01', kicker: U.tr('من نحن', 'About us'),
      title: U.tr('شريكك الموثوق\nفي *البناء والتطوير*', 'Your trusted partner\nin *building*'),
      text: e(t(s.tagline)) + ' — ' + U.tr('تأسست عام ', 'Established in ') + e(s.founded) + U.tr(' في الخبر، المنطقة الشرقية.', ' in Al Khobar, Eastern Province.'),
      images: ['assets/img/brochure/ishraqah-site.jpg', 'assets/img/brochure/team-photo.jpg', 'assets/img/brochure/skyline.jpg'], crumbs: [{ label: U.tr('من نحن', 'About') }], index: ['01', '06']
    });

    U.qs('#aboutText').textContent = t(s.about);
    U.qs('#aboutBtns').innerHTML = ui.btn('projects', U.tr('أعمالنا', 'Our work')) + ui.btn('credentials', U.tr('الاعتمادات', 'Credentials'), 'fa-solid fa-certificate', 'ghost');

    const by = k => st.find(x => x.key === k) || { value: 0, label: '' };
    U.qs('#bento').innerHTML = `
      <div class="b-years"><span class="b-ic"><i class="fa-solid fa-helmet-safety"></i></span><div><div class="b-num">${ui.statSup(by('years'))}</div><div class="b-lbl">${e(t(by('years').label))}</div></div></div>
      <div class="b-projects"><span class="b-ic"><i class="fa-solid fa-building"></i></span><div><div class="b-num">${ui.statSup(by('projects'))}</div><div class="b-lbl">${e(t(by('projects').label))}</div></div></div>
      <div class="b-partners"><span class="b-ic"><i class="fa-solid fa-handshake"></i></span><div><div class="b-num">${ui.statSup(by('clients'))}</div><div class="b-lbl">${e(t(by('clients').label))}</div></div></div>
      <div class="b-vision"><span class="b-ic"><i class="fa-solid fa-solar-panel"></i></span><div><div class="b-num">${ui.statSup(by('mw'))}</div><div class="b-lbl">${e(t(by('mw').label))}</div></div></div>
      <div class="b-solar"><span class="b-ic"><i class="fa-solid fa-certificate"></i></span><div><div class="b-num" style="font-size:clamp(1.8rem,3vw,2.6rem)">ISO</div><div class="b-lbl">9001 · 14001 · 45001</div></div></div>`;

    const vals = U.store.all('values');
    const panes = [
      { ic: 'fa-solid fa-eye', lbl: U.tr('الرؤية', 'Vision'), q: t(s.vision), tag: [U.tr('رؤية 2030', 'Vision 2030'), U.tr('ريادة قطاع المقاولات', 'Leading the contracting sector')] },
      { ic: 'fa-solid fa-bullseye', lbl: U.tr('الرسالة', 'Mission'), q: t(s.mission), tag: [U.tr('حلول مستدامة', 'Sustainable solutions'), U.tr('رضا العملاء أولاً', 'Client satisfaction first')] }
    ];
    U.qs('#quote').innerHTML = `<div class="kicker"><span class="k-num">02</span><span>${U.tr('اتجاهنا', 'Our direction')}</span></div>
      <span class="quote-mark" aria-hidden="true">“</span>
      ${panes.map(p => `<div class="quote-pane"><blockquote>${e(p.q)}</blockquote></div>`).join('')}
      <div class="quote-tabs" role="tablist">${panes.map(p => `<button class="quote-tab" role="tab" data-tag="${e(`<i class='${p.ic}'></i><span><b>${p.tag[0]}</b><small>${p.tag[1]}</small></span>`)}"><span class="qt-ic"><i class="${p.ic}"></i></span><b>${p.lbl}</b><span class="qt-prog"></span></button>`).join('')}</div>`;

    U.qs('#values').innerHTML = vals.map((v, i) => `<div class="col-md-6 col-lg-4"><div class="card-x"><span class="cx-num">${String(i + 1).padStart(2, '0')}</span><span class="cx-icon"><i class="${e(v.icon)}"></i></span><h4>${e(t(v.title))}</h4><p>${e(t(v.text))}</p></div></div>`).join('');

    U.qs('#timeline').innerHTML = `<div class="tl-line"><span></span></div>` + U.store.all('timeline').map(x => `<div class="tl-item" data-reveal><span class="tl-year">${e(x.year)}</span><h4>${e(t(x.title))}</h4><p>${e(t(x.text))}</p></div>`).join('');

    U.qs('#whyUs').innerHTML = U.store.all('whyUs').map(w => `<li>${e(t(w))}</li>`).join('');

    const doc = (ic, lbl, v) => `<div class="doc-card"><div class="dc-top"><span class="dc-lbl"><i class="${ic}"></i>${lbl}</span><button class="copy-btn" data-copy="${e(v)}" aria-label="${U.tr('نسخ', 'Copy')}"><i class="fa-regular fa-copy"></i></button></div><div class="dc-val">${e(v)}</div></div>`;
    U.qs('#docs').innerHTML = doc('fa-solid fa-id-card', U.tr('الرقم الوطني الموحد', 'Unified number (CR)'), s.crNumber)
      + doc('fa-solid fa-building-columns', U.tr('عضوية غرفة الشرقية', 'Chamber membership'), s.chamberNo)
      + doc('fa-solid fa-file-contract', U.tr('الرخصة / السجل', 'License / CR'), s.license)
      + doc('fa-solid fa-location-dot', U.tr('العنوان الوطني المختصر', 'Short national address'), s.shortAddress);

    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
