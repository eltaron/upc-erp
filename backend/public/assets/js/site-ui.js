/* =========================================================================
   UPC Website — reusable render helpers (data → design-system markup)
   ========================================================================= */
(function (U) {
  'use strict';
  const e = U.esc, t = U.t;
  const ui = (U.ui = {});

  ui.cat = id => { const c = U.store.all('categories').find(x => String(x.id) === String(id)); return c ? t(c.label) : id; };
  ui.status = st => ({ ongoing: U.tr('قيد التنفيذ', 'In progress'), completed: U.tr('منجز', 'Completed') }[st] || '');
  ui.projects = () => U.store.all('projects').filter(p => p.published !== false);
  ui.img = p => U.url(p);

  ui.projectCard = (p, i) => `
    <a href="${U.url('projects/' + encodeURIComponent(p.id))}" class="p-card" data-cursor="${U.tr('عرض', 'View')}">
      <div class="p-media">
        ${p.status ? `<span class="p-badge ${p.status === 'ongoing' ? 'ongoing' : ''}">${ui.status(p.status)}</span>` : ''}
        <img src="${e(ui.img(p.cover || (p.images || [])[0]))}" alt="${e(t(p.title))}" loading="lazy">
        <span class="p-tag">${U.tr('عرض', 'View')}</span>
      </div>
      <div class="p-meta">
        <div><h3>${e(t(p.title))}</h3><div class="p-loc"><i class="fa-solid fa-location-dot"></i>${e(t(p.location))} · ${e(ui.cat(p.category))}</div></div>
        ${i != null ? `<span class="p-idx">${String(i + 1).padStart(2, '0')}</span>` : ''}
      </div>
    </a>`;

  ui.kicker = (num, text, center) => `<div class="kicker ${center ? 'center' : ''}"><span class="k-num">${e(num)}</span><span>${text}</span></div>`;

  ui.btn = (href, text, icon, cls = '') => `<a href="${e(U.url(href))}" class="btn-x ${cls}" data-magnetic=".2"><span>${text}</span><span class="ic"><i class="${icon || 'fa-solid ' + U.arrow()}"></i></span></a>`;

  ui.statSup = s => `<span data-count="${e(s.value)}">${U.fmt.num(s.value)}</span><sup>${e(s.suffix || '')}</sup>`;

  ui.partnerMarquee = () => {
    const ps = U.store.all('partners');
    const one = ps.map(p => `<div class="lm"><img src="${e(ui.img(p.logo))}" alt="${e(p.name)}" loading="lazy"></div>`).join('');
    return `<div class="logo-marquee"><div class="marquee-track">${one}${one}</div></div>`;
  };

  ui.certSlides = () => U.store.all('certificates').map(c => `
    <div class="swiper-slide"><div class="honor">
      <a class="h-img glightbox" href="${e(ui.img(c.image))}" data-gallery="certs" data-cursor="${U.tr('تكبير', 'Zoom')}"><img src="${e(ui.img(c.image))}" alt="${e(t(c.title))}" loading="lazy"></a>
      <div class="h-body"><h4>${e(t(c.title))}</h4><small>${e(c.code)} · ${e(t(c.issuer))}</small></div>
    </div></div>`).join('');

  /** Compact credentials: certificate cards (open in lightbox) + ISO seals */
  ui.certCards = list => (list || U.store.all('certificates')).map(c => `
    <a class="cert-card glightbox" href="${e(ui.img(c.image))}" data-gallery="certs" data-title="${e(t(c.title))}" data-cursor="${U.tr('تكبير', 'Zoom')}">
      <span class="cc-th"><img src="${e(ui.img(c.image))}" alt="" loading="lazy"></span>
      <span class="cc-b"><b>${e(t(c.title))}</b><span>${e(c.code)}</span><small>${e(t(c.issuer))}</small></span>
      <span class="cc-z"><i class="fa-solid fa-magnifying-glass-plus"></i></span>
    </a>`).join('');
  ui.isoSeals = () => U.store.all('certificates').filter(c => /^ISO/.test(c.code)).map(c => {
    const m = c.code.match(/ISO\s*(\d+):?(\d+)?/) || [];
    return `<a class="iso-seal glightbox" href="${e(ui.img(c.image))}" data-gallery="iso" title="${e(t(c.title))}"><span><b>ISO</b><span>${e(m[1] || '')}</span><small>${e(m[2] || '')}</small></span></a>`;
  }).join('');

  ui.ctaBlock = () => `
    <section class="cta-x">
      <div class="big-marquee" aria-hidden="true"><div class="marquee-track"><span>LET'S BUILD TOGETHER · LET'S BUILD TOGETHER ·</span><span>LET'S BUILD TOGETHER · LET'S BUILD TOGETHER ·</span></div></div>
      <div class="container"><div class="cta-row">
        <div data-reveal>
          ${ui.kicker('∞', U.tr('لنبنِ معاً', "Let's build together"))}
          <h2 class="title-lg mb-3">${U.tr('جاهزون لتحويل <span class="accent-word">رؤيتك</span> إلى واقع', 'Ready to turn your <span class="accent-word">vision</span> into reality')}</h2>
          <p class="lead-2 mb-0" style="max-width:560px">${U.tr('تواصل معنا اليوم لمناقشة مشروعك القادم واحصل على عرض فني ومالي متكامل.', 'Get in touch today to discuss your next project and receive a complete technical and commercial offer.')}</p>
        </div>
        <a href="${U.url('contact')}" class="cta-orb" data-magnetic=".35" data-reveal><span><i class="fa-solid ${U.arrow()}"></i>${U.tr('ابدأ مشروعك', 'Start your project')}</span></a>
      </div></div>
    </section>`;

  /**
   * Inner-page hero: text + an arcade of three staggered arches (same language as the home hero).
   * `images` = up to 3 paths (middle = tallest); with a single `image`, two companions are taken
   * from the featured projects so every page gets a full arcade.
   */
  ui.pageHero = ({ num, kicker, title, text, image, images, crumbs, index }) => {
    let pics = (images || (image ? [image] : [])).filter(Boolean);
    if (pics.length && pics.length < 3) {
      const extra = ui.projects().filter(p => p.featured).map(p => p.cover).filter(c => c && !pics.includes(c));
      const seed = (title || '').length % Math.max(1, extra.length - 1);
      pics = [extra[seed], pics[0], extra[seed + 1] || extra[0]].filter(Boolean);
    }
    const arcade = pics.length ? `
        <div class="hero-arcade phero-arcade">
          ${pics.slice(0, 3).map((src, k) => `<div class="ha ha-${k + 1}" data-hero-img><img src="${e(ui.img(src))}" alt="" ${k === 1 ? 'fetchpriority="high"' : 'loading="lazy"'}></div>`).join('')}
          ${index ? `<div class="phero-index" data-hero-pop><b>${e(index[0])}</b> / ${e(index[1])}</div>` : ''}
        </div>` : '';
    return `
    <section class="phero pattern-bg" data-hero>
      <div class="ghost-word" style="top:90px;inset-inline-end:-2%" aria-hidden="true">UPC</div>
      <div class="container"><div class="phero-grid">
        <div>
          <ol class="crumbs" data-hero-fade><li><a href="${U.url('')}">${U.tr('الرئيسية', 'Home')}</a></li>${(crumbs || []).map(c => `<li>${c.href ? `<a href="${e(U.url(c.href))}">${c.label}</a>` : c.label}</li>`).join('')}</ol>
          <div data-hero-fade>${ui.kicker(num, kicker)}</div>
          <h1 data-lines>${U.titleLines(title)}</h1>
          ${text ? `<p class="lead-2 mb-0" data-hero-fade style="max-width:620px">${text}</p>` : ''}
        </div>
        ${arcade}
      </div></div>
    </section>`;
  };

  /** Records table (completed / progress / leadership) */
  ui.recordsTable = type => {
    const rows = U.store.all('records').filter(r => r.type === type);
    const last = type === 'completed' ? U.tr('السنة', 'Year') : type === 'progress' ? U.tr('نسبة الإنجاز', 'Progress') : '';
    return `<div class="table-scroll"><table class="table-x"><thead><tr><th>#</th><th>${U.tr('المشروع', 'Project')}</th><th>${U.tr('العميل', 'Client')}</th><th>${U.tr('الموقع', 'Location')}</th><th>${U.tr('نطاق العمل', 'Scope of work')}</th>${last ? `<th>${last}</th>` : ''}</tr></thead><tbody>
      ${rows.map((r, i) => `<tr><td>${String(i + 1).padStart(2, '0')}</td><td><b>${e(t(r.project))}</b></td><td><span class="en">${e(t(r.client))}</span></td><td>${e(t(r.location))}</td><td>${e(t(r.scope))}</td>
        ${type === 'completed' ? `<td class="num">${e(r.year)}</td>` : ''}${type === 'progress' ? `<td><div class="d-flex align-items-center gap-2"><div class="prog flex-grow-1"><span style="width:${+r.progress || 0}%"></span></div><b class="num">${+r.progress || 0}%</b></div></td>` : ''}</tr>`).join('')}
    </tbody></table></div>`;
  };
})(window.UPC);
