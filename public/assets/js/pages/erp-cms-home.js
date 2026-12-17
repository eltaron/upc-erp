/* ERP — CMS: homepage content (hero, stats, values, timeline, why-us, solar, gallery, featured order) */
UPC.app.boot({ title: { ar: 'محتوى الصفحة الرئيسية', en: 'Homepage content' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const sec = (id, ic, title) => `<a href="#${id}" class="bt sm gh"><i class="${ic}"></i>${title}</a>`;

  ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-house', title: L('محتوى الصفحة الرئيسية', 'Homepage content'), sub: L('كل أقسام الصفحة الرئيسية للموقع — التغييرات تظهر فوراً بعد الحفظ.', 'Every section of the website homepage — changes go live as soon as you save.'),
    actions: `<a class="bt or" href="../" target="_blank"><i class="fa-solid fa-globe"></i>${tr('معاينة الرئيسية', 'Preview homepage')}</a>` }) + `
    <div class="d-flex gap-2 flex-wrap mb-4">${sec('s-hero', 'fa-solid fa-heading', tr('الواجهة', 'Hero'))}${sec('s-featured', 'fa-solid fa-star', tr('المشاريع المميزة', 'Featured projects'))}${sec('s-stats', 'fa-solid fa-hashtag', tr('الأرقام', 'Stats'))}${sec('s-values', 'fa-solid fa-gem', tr('القيم', 'Values'))}${sec('s-timeline', 'fa-solid fa-timeline', tr('المسيرة', 'Timeline'))}${sec('s-why', 'fa-solid fa-check-double', tr('لماذا نحن', 'Why us'))}${sec('s-solar', 'fa-solid fa-solar-panel', tr('الطاقة الشمسية', 'Solar'))}${sec('s-gallery', 'fa-regular fa-images', tr('المعرض', 'Gallery'))}</div>
    <div class="gap-y">
      <div id="s-hero"></div>
      <div id="s-featured"></div>
      <div class="grid-2e"><div id="s-stats"></div><div id="s-why"></div></div>
      <div id="s-values"></div>
      <div id="s-timeline"></div>
      <div class="grid-2e"><div id="s-solar-stats"></div><div id="s-solar-proj"></div></div>
      <div id="s-solar"></div>
      <div id="s-gallery"></div>
    </div>`;

  /* HERO */
  const set = S.get('settings') || {};
  C.formPanel(U.qs('#s-hero'), {
    title: L('الواجهة الرئيسية (Hero)', 'Hero'), icon: 'fa-solid fa-heading', href: './', record: set,
    note: tr('العنوان: كل سطر جديد يظهر كسطر متحرك مستقل، والكلمة بين نجمتين مثل <code>*التميز*</code> تظهر باللون البرتقالي. صور الواجهة هي أول 3 مشاريع مميزة (رتّبها من القسم التالي).', 'Title: each new line animates as its own line, and a word between asterisks like <code>*Excellence*</code> is shown in orange. Hero images are the first 3 featured projects (order them in the next section).'),
    fields: [
      { k: 'hero.title', l: L('العنوان', 'Title'), type: 'bitext', rows: 3, req: true },
      { k: 'hero.text', l: L('النص التعريفي', 'Intro text'), type: 'bitext', rows: 3 },
      { k: 'hero.eyebrow', l: L('السطر العلوي (اختياري)', 'Eyebrow (optional)'), type: 'bi', col: 12 }
    ],
    onSave: v => C.saveSettings(v)
  });

  /* FEATURED ORDER */
  const drawFeatured = () => {
    const ps = S.all('projects');
    U.qs('#s-featured').innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-star"></i>${tr('المشاريع المميزة وترتيبها', 'Featured projects & order')}</h3><div class="d-flex gap-2"><a class="bt sm gh" href="cms-projects"><i class="fa-solid fa-city"></i>${tr('إدارة المشاريع', 'Manage projects')}</a><button class="bt sm or" id="saveFeat"><i class="fa-solid fa-check"></i>${tr('حفظ الترتيب', 'Save order')}</button></div></div>
      <div class="pn-b p-0"><p class="cms-hint m-3">${tr('اسحب لتغيير الترتيب. المشاريع المميزة تظهر في شريط "مشاريع مختارة"، وأول 3 منها في صور الواجهة (الأطول في المنتصف هو الأول).', 'Drag to reorder. Featured projects appear in the "Featured projects" rail; the first 3 are the hero images (the tallest middle arch is the first).')}</p>
      <ul class="cms-list" id="featList">${ps.map(p => `<li data-id="${e(p.id)}"><span class="cl-drag"><i class="fa-solid fa-grip-vertical"></i></span><span class="cl-th" style="background-image:url('${e(U.url(p.cover || (p.images || [])[0] || ''))}')"></span><span class="cl-b"><b>${e(t(p.title))}</b><small>${e(t(p.location))}${p.published === false ? ' · ' + tr('مخفي', 'hidden') : ''}</small></span><label class="sw"><input type="checkbox" ${p.featured ? 'checked' : ''} data-feat><span class="tr"></span><span>${tr('مميز', 'Featured')}</span></label></li>`).join('')}</ul></div></div>`;
    if (window.Sortable) Sortable.create(U.qs('#featList'), { handle: '.cl-drag', animation: 200 });
    U.qs('#saveFeat').addEventListener('click', () => {
      const cur = S.all('projects');
      const next = U.qsa('#featList li').map(li => { const p = cur.find(x => String(x.id) === li.dataset.id); return p && Object.assign({}, p, { featured: U.qs('[data-feat]', li).checked }); }).filter(Boolean);
      S.set('projects', next); C.saved('./#projects', tr('تم حفظ المشاريع المميزة', 'Featured projects saved'));
    });
  };
  drawFeatured();

  /* STATS */
  C.listEditor(U.qs('#s-stats'), {
    title: L('الأرقام والإحصائيات', 'Stats'), icon: 'fa-solid fa-hashtag', href: './',
    get: () => (S.get('settings') || {}).stats || [], set: items => C.saveSettings({ stats: items }),
    defaults: () => ({ key: '', value: 0, suffix: '+', label: { ar: '', en: '' } }),
    fields: [{ k: 'key', l: L('المفتاح', 'Key'), ltr: true, help: L('years / projects / clients تُستخدم في بطاقات "من نحن"', 'years / projects / clients feed the About cards') }, { k: 'value', l: L('القيمة', 'Value'), type: 'number', req: true }, { k: 'suffix', l: L('اللاحقة', 'Suffix'), ltr: true }, { k: 'label', l: L('الوصف', 'Label'), type: 'bi', req: true }],
    summary: it => `<b class="num">${U.fmt.num(it.value)}${e(it.suffix || '')}</b><small>${e(t(it.label))} · <span class="en">${e(it.key || '')}</span></small>`
  });

  /* WHY US */
  C.listEditor(U.qs('#s-why'), {
    title: L('لماذا تختارنا', 'Why choose us'), icon: 'fa-solid fa-check-double', href: 'about',
    get: () => S.all('whyUs'), set: items => S.set('whyUs', items),
    defaults: () => ({ ar: '', en: '' }),
    fields: [{ k: 'ar', l: L('بالعربية', 'Arabic'), req: true }, { k: 'en', l: L('بالإنجليزية', 'English'), ltr: true }],
    summary: it => `<b>${e(t(it))}</b>`
  });

  /* VALUES */
  C.listEditor(U.qs('#s-values'), {
    title: L('القيم', 'Values'), icon: 'fa-solid fa-gem', href: 'about',
    get: () => S.all('values'), set: items => S.set('values', items),
    defaults: () => ({ icon: 'fa-solid fa-star', title: { ar: '', en: '' }, text: { ar: '', en: '' } }),
    fields: [{ k: 'icon', l: L('الأيقونة', 'Icon'), type: 'icon', help: C.ICON_HELP }, { k: 'title', l: L('العنوان', 'Title'), type: 'bi', req: true }, { k: 'text', l: L('الوصف', 'Text'), type: 'bitext', rows: 3 }],
    summary: it => `<b><i class="${e(it.icon)}" style="color:var(--orange)"></i> ${e(t(it.title))}</b><small>${e(t(it.text))}</small>`
  });

  /* TIMELINE */
  C.listEditor(U.qs('#s-timeline'), {
    title: L('مسيرة الشركة', 'Company timeline'), icon: 'fa-solid fa-timeline', href: 'about',
    get: () => S.all('timeline'), set: items => S.set('timeline', items),
    defaults: () => ({ year: String(new Date().getFullYear()), title: { ar: '', en: '' }, text: { ar: '', en: '' } }),
    fields: [{ k: 'year', l: L('السنة', 'Year'), req: true, ltr: true }, { k: 'title', l: L('العنوان', 'Title'), type: 'bi', req: true }, { k: 'text', l: L('الوصف', 'Text'), type: 'bitext', rows: 3 }],
    summary: it => `<b><span class="num" style="color:var(--orange-ink)">${e(it.year)}</span> — ${e(t(it.title))}</b><small>${e(t(it.text)).slice(0, 140)}</small>`
  });

  /* SOLAR */
  const solar = () => S.get('solar') || { stats: [], projects: [], solutions: [], locations: [] };
  const setSolar = patch => S.set('solar', Object.assign({}, solar(), patch));
  C.listEditor(U.qs('#s-solar-stats'), {
    title: L('أرقام الطاقة الشمسية', 'Solar stats'), icon: 'fa-solid fa-bolt', href: './#solar',
    get: () => solar().stats, set: items => setSolar({ stats: items }),
    defaults: () => ({ value: 0, suffix: '+', label: { ar: '', en: '' } }),
    fields: [{ k: 'value', l: L('القيمة', 'Value'), type: 'number', req: true }, { k: 'suffix', l: L('اللاحقة', 'Suffix'), ltr: true }, { k: 'label', l: L('الوصف', 'Label'), type: 'bi', req: true }],
    summary: it => `<b class="num">${U.fmt.num(it.value)}${e(it.suffix || '')}</b><small>${e(t(it.label))}</small>`
  });
  C.listEditor(U.qs('#s-solar-proj'), {
    title: L('مشاريع الطاقة الشمسية', 'Solar projects'), icon: 'fa-solid fa-solar-panel', href: './#solar',
    get: () => solar().projects, set: items => setSolar({ projects: items }),
    defaults: () => ({ title: { ar: '', en: '' }, use: { ar: '', en: '' }, mw: 1, image: '' }),
    fields: [{ k: 'title', l: L('اسم المشروع', 'Project'), type: 'bi', req: true }, { k: 'use', l: L('الاستخدام', 'Use'), type: 'bi' }, { k: 'mw', l: L('القدرة (ميجاواط)', 'Capacity (MW)'), type: 'number', step: '0.1', req: true }, { k: 'image', l: L('الصورة', 'Image'), type: 'image' }],
    thumb: it => it.image, summary: it => `<b>${e(t(it.title))}</b><small>${e(t(it.use))} · <span class="num">${U.fmt.num(it.mw, 1)} MW</span></small>`
  });
  C.listEditor(U.qs('#s-solar'), {
    title: L('حلول الطاقة الشمسية', 'Solar solutions'), icon: 'fa-solid fa-sun', href: 'services#solar',
    get: () => solar().solutions || [], set: items => setSolar({ solutions: items }),
    defaults: () => ({ icon: 'fa-solid fa-solar-panel', title: { ar: '', en: '' }, text: { ar: '', en: '' } }),
    fields: [{ k: 'icon', l: L('الأيقونة', 'Icon'), type: 'icon', help: C.ICON_HELP }, { k: 'title', l: L('العنوان', 'Title'), type: 'bi', req: true }, { k: 'text', l: L('الوصف', 'Text'), type: 'bi' }],
    summary: it => `<b><i class="${e(it.icon)}" style="color:var(--orange)"></i> ${e(t(it.title))}</b><small>${e(t(it.text))}</small>`
  });

  /* GALLERY */
  C.formPanel(U.qs('#s-gallery'), {
    title: L('معرض صور الموقع', 'Website gallery'), icon: 'fa-regular fa-images', href: 'about', record: { gallery: S.all('gallery') },
    fields: [{ k: 'gallery', l: L('الصور', 'Images'), type: 'gallery' }],
    onSave: v => S.set('gallery', v.gallery || [])
  });
}));
