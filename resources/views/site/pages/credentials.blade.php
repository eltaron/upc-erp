@extends('layouts.site')

@section('title', tr('الاعتمادات والشهادات والمعدات | الترا بروجرس للمقاولات', 'Credentials, Certificates & Equipment | Ultra Progress Contracting'))
@section('description', tr('السجل التجاري وشهادات الأيزو والتسجيل الضريبي وأسطول المعدات لشركة الترا بروجرس للمقاولات.', 'Commercial registration, ISO certificates, tax registration and equipment fleet of Ultra Progress Contracting.'))
@section('body')data-page="credentials" data-title-en="Credentials, Certificates & Equipment | Ultra Progress Contracting"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <!-- CERTIFICATES -->
    <section class="section" id="certificates" style="padding-top:calc(var(--section-y) * .5)">
      <div class="container">
        <div class="creds-grid">
          <div class="creds-intro" data-reveal>
            <div class="kicker"><span class="k-num">01</span><span data-en="Certificates">الشهادات</span></div>
            <h2 class="title-lg" data-en="Quality, environment & <span class='accent-word'>safety</span>">الجودة والبيئة <span class="accent-word">والسلامة</span></h2>
            <p class="lead-2 mb-0" data-en="Integrated management systems certified by IBC, plus valid government registrations. Click any certificate to view it.">أنظمة إدارة متكاملة معتمدة من IBC، مع تسجيلات حكومية سارية. اضغط على أي شهادة لعرضها.</p>
            <div class="iso-row" id="isoRow"></div>
          </div>
          <div class="cert-list" id="certs" data-stagger=".05"></div>
        </div>
      </div>
    </section>

    <!-- TRACK RECORD -->
    <section class="section section-sand pattern-bg" id="track-record">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">02</span><span data-en="Track record">سجل الإنجازات</span></div>
            <h2 class="title-lg mb-0" data-en="Delivered, in progress & <span class='accent-word'>leadership</span> record">منجزة، جارية <span class="accent-word">وخبرة قيادية</span></h2>
          </div>
          <div class="seg" id="recSeg" data-reveal></div>
        </div>
        <p class="muted mb-4" id="recNote"></p>
        <div class="table-wrap" id="recTable" data-reveal style="background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:8px 14px"></div>
      </div>
    </section>

    <!-- FLEET -->
    <section class="section" id="fleet">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">03</span><span data-en="Equipment fleet">أسطول المعدات</span></div>
            <h2 class="title-lg mb-0" data-en="Reliable equipment, <span class='accent-word'>powerful</span> performance">معدات موثوقة <span class="accent-word">وأداء قوي</span></h2>
          </div>
          <p class="lead-2 mb-0" style="max-width:420px" data-reveal data-en="Owned and leased equipment delivered on every project.">معدات مملوكة ومستأجرة جاهزة لكل مشروع.</p>
        </div>
        <div class="eq-grid" id="eq" data-stagger=".03"></div>
      </div>
    </section>

    <!-- GALLERY -->
    <section class="section section-sand pattern-bg">
      <div class="container">
        <div class="sec-head" data-reveal>
          <div class="kicker"><span class="k-num">04</span><span data-en="On site">من مواقع العمل</span></div>
          <h2 class="title-lg mb-0" data-en="Our teams <span class='accent-word'>at work</span>">فرقنا <span class="accent-word">في الميدان</span></h2>
        </div>
        <div class="masonry pd-gal" id="gallery" data-stagger=".04"></div>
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

    U.qs('#hero').innerHTML = ui.pageHero({
      num: '04', kicker: U.tr('الاعتمادات', 'Credentials'),
      title: U.tr('اعتمادات تثبت\n*التزامنا* بالجودة', 'Credentials that prove\nour *commitment*'),
      text: U.tr('شهادات ISO الدولية، التسجيلات الحكومية، سجل إنجازات موثّق وأسطول معدات جاهز للتنفيذ.', 'International ISO certificates, government registrations, a documented track record and a ready equipment fleet.'),
      image: 'assets/img/projects/chevron/10.jpg', crumbs: [{ label: U.tr('الاعتمادات', 'Credentials') }], index: ['04', '06']
    });

    U.qs('#isoRow').innerHTML = ui.isoSeals();
    U.qs('#certs').innerHTML = ui.certCards(U.store.all('certificates').filter(c => !/^ISO/.test(c.code)));

    const tabs = [['completed', 'مشاريع منجزة', 'Completed'], ['progress', 'أعمال جارية', 'In progress'], ['leadership', 'خبرة الفريق القيادي', 'Leadership record']];
    const notes = { completed: U.tr('مشاريع سُلّمت تحت الاسم الحالي للشركة.', 'Projects delivered under our current company name.'), progress: U.tr('مشاريع جارية تعكس ثقة العملاء واستقرارنا المالي والفني.', 'Ongoing projects reflecting client trust and our financial & technical stability.'), leadership: U.tr('مشاريع كبرى نفّذها وأدارها فريقنا القيادي قبل تأسيس الشركة الحالية.', 'Major projects executed and managed by our leadership team prior to the current establishment.') };
    const recs = U.store.all('records');
    let cur = (U.qs('#recSeg').dataset.cur) || 'completed';
    const drawRec = () => {
      U.qs('#recSeg').dataset.cur = cur;
      U.qs('#recSeg').innerHTML = tabs.map(([k, a, b]) => `<button type="button" data-k="${k}" class="${k === cur ? 'active' : ''}">${U.tr(a, b)}<span class="cnt">${recs.filter(r => r.type === k).length}</span></button>`).join('');
      U.qs('#recNote').textContent = notes[cur];
      U.qs('#recTable').innerHTML = ui.recordsTable(cur);
    };
    drawRec();
    U.qs('#recSeg').onclick = ev => { const b = ev.target.closest('[data-k]'); if (!b) return; cur = b.dataset.k; drawRec(); };

    U.qs('#eq').innerHTML = U.store.all('equipment').map(x => {
      const numeric = /^\d/.test(x.qty);
      const q = numeric ? x.qty.replace(/\bSets?\b/i, U.tr('مجموعة', 'sets')).replace(/\bm$/, U.tr('م', 'm')) : U.tr('حسب الحاجة', 'As required');
      return `<div class="pill-x"><span class="px-ic"><i class="${e(x.icon)}"></i></span><span><b>${e(t(x.name))}</b><small class="en">${e(U.isAr() ? x.name.en : x.name.ar)}</small></span><span class="px-q ${numeric ? '' : 'txt'}">${e(q)}</span></div>`;
    }).join('');

    U.qs('#gallery').innerHTML = U.store.all('gallery').map((s, k) => `<a class="glightbox" href="${e(ui.img(s))}" data-gallery="site" data-cursor="${U.tr('تكبير', 'Zoom')}"><img src="${e(ui.img(s))}" alt="${U.tr('من مواقع العمل', 'On site')} ${k + 1}" loading="lazy"></a>`).join('');

    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
