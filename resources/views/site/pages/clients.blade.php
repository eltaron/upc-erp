@extends('layouts.site')

@section('title', tr('عملاؤنا وشركاؤنا | الترا بروجرس للمقاولات', 'Clients & Partners | Ultra Progress Contracting'))
@section('description', tr('مطوّرون وجهات حكومية وشركات كبرى وثقت بنا: أجدان، ريتال، جبين، الهيئة الملكية، نوبو، الشبيلي وغيرهم.', 'Developers, government bodies and major companies that trust us: Ajdan, Retal, Jabeen, Royal Commission, Nobu, Shubaily and more.'))
@section('body')data-page="clients" data-title-en="Clients & Partners | Ultra Progress Contracting"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <!-- LOGO WALL -->
    <section class="section" style="padding-top:calc(var(--section-y) * .5)">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">01</span><span data-en="Trusted by">ثقة عملائنا</span></div>
            <h2 class="title-lg mb-0" data-en="Key partners & <span class='accent-word'>valued clients</span>">شركاء رئيسيون <span class="accent-word">وعملاء نعتز بهم</span></h2>
          </div>
          <p class="lead-2 mb-0" style="max-width:440px" data-reveal data-en="Leading developers, energy majors, hospitality brands and government entities who trust UPC’s capabilities.">كبار المطورين وشركات الطاقة والعلامات الفندقية والجهات الحكومية التي تثق في قدرات UPC.</p>
        </div>
        <div class="logo-wall" id="wall" data-stagger=".03"></div>
      </div>
    </section>

    <!-- STATS -->
    <section class="section section-navy pattern-bg" style="padding-top:calc(var(--section-y) * .7);padding-bottom:calc(var(--section-y) * .7)">
      <div class="container"><div class="row g-4" id="stats" data-stagger=".08"></div></div>
    </section>

    <!-- CLIENT LIST -->
    <section class="section">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">02</span><span data-en="Clients served">عملاء خدمناهم</span></div>
            <h2 class="title-lg mb-0" data-en="From our <span class='accent-word'>track record</span>">من <span class="accent-word">سجل إنجازاتنا</span></h2>
          </div>
          <a href="{{ url('credentials') }}#track-record" class="link-arrow" data-reveal><span data-en="Full track record">سجل الإنجازات الكامل</span><i class="fa-solid fa-arrow-left"></i></a>
        </div>
        <div class="client-list" id="clientList" data-stagger=".03"></div>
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
    const partners = U.store.all('partners'), recs = U.store.all('records');

    U.qs('#hero').innerHTML = ui.pageHero({
      num: '05', kicker: U.tr('عملاؤنا', 'Clients'),
      title: U.tr('شركاء *النجاح*\nفي كل مشروع', 'Partners of *success*\nin every project'),
      text: U.tr('نفخر بثقة كبرى الجهات والمطورين في المملكة العربية السعودية.', 'We are proud of the trust of leading entities and developers across Saudi Arabia.'),
      image: 'assets/img/brochure/ajdan-island.jpg', crumbs: [{ label: U.tr('عملاؤنا', 'Clients') }], index: ['05', '06']
    });

    U.qs('#wall').innerHTML = partners.map(p => `<div><img src="${e(ui.img(p.logo))}" alt="${e(p.name)}" loading="lazy"><span class="en">${e(p.name)}</span></div>`).join('');

    // unique clients from track record
    const map = new Map();
    recs.forEach(r => { const k = t(r.client, 'en'); if (!k) return; const m = map.get(k) || { name: k, n: 0, loc: t(r.location), types: new Set() }; m.n++; m.types.add(r.type); map.set(k, m); });
    const typeLbl = { completed: U.tr('منجز', 'Completed'), progress: U.tr('جارٍ', 'In progress'), leadership: U.tr('خبرة قيادية', 'Leadership') };
    const list = Array.from(map.values());
    U.qs('#clientList').innerHTML = list.map((c, i) => `<div><span class="cl-n">${String(i + 1).padStart(2, '0')}</span><span><b><bdi>${e(c.name)}</bdi></b><small>${e(c.loc)} · ${Array.from(c.types).map(x => typeLbl[x]).join(' / ')}${c.n > 1 ? ` · <span class="num">${c.n}</span> ${U.tr('مشاريع', 'projects')}` : ''}</small></span></div>`).join('');

    const st = s.stats || [];
    const cards = [
      { v: partners.length, suf: '', l: U.tr('شريك وعلامة', 'Partner brands') },
      { v: list.length, suf: '', l: U.tr('عميل في سجل الإنجازات', 'Clients in track record') },
      ...st.filter(x => x.key === 'clients' || x.key === 'projects').map(x => ({ v: x.value, suf: x.suffix, l: t(x.label) }))
    ];
    U.qs('#stats').innerHTML = cards.map(c => `<div class="col-6 col-lg-3"><div class="stat-line"><b><span data-count="${e(c.v)}">${U.fmt.num(c.v)}</span><sup>${e(c.suf)}</sup></b></div><small style="color:rgba(255,255,255,.6)">${e(c.l)}</small></div>`).join('');

    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
