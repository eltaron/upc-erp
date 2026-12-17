/* =========================================================================
   UPC Website — layout + interaction layer ("Arch Luxe" motion system)
   Usage in a page:
     <body data-page="home" data-root="">   (data-root="../" inside subfolders)
     UPC.page(() => { ...render from UPC.store... });   // re-runs on language change
   ========================================================================= */
(function (U) {
  'use strict';
  const S = () => U.store.get('settings') || {};
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const touch = window.matchMedia('(hover: none), (pointer: coarse)').matches;
  const hasGsap = () => !!(window.gsap && window.ScrollTrigger);
  if (reduced) document.documentElement.classList.add('reduced');

  /* ---------------------------------------------------------------- nav */
  const NAV = [
    { id: 'home', href: './', ar: 'الرئيسية', en: 'Home' },
    { id: 'about', href: 'about', ar: 'من نحن', en: 'About' },
    { id: 'services', href: 'services', ar: 'خدماتنا', en: 'Services' },
    { id: 'mep', href: 'mep', ar: 'أعمال MEP', en: 'MEP' },
    { id: 'projects', href: 'projects', ar: 'مشاريعنا', en: 'Projects' },
    { id: 'credentials', href: 'credentials', ar: 'الاعتمادات', en: 'Credentials' },
    { id: 'clients', href: 'clients', ar: 'عملاؤنا', en: 'Clients' },
    { id: 'contact', href: 'contact', ar: 'تواصل معنا', en: 'Contact' }
  ];
  U.NAV = NAV;
  const L = o => (U.isAr() ? o.ar : o.en);
  const arrow = () => 'fa-arrow-left'; // flipped by CSS in LTR
  U.arrow = arrow;

  /* ------------------------------------------------------------- layout */
  function header(active) {
    const s = S();
    const links = NAV.map(n => `<li><a href="${U.url(n.href)}" class="${String(n.id) === String(active) ? 'active' : ''}">${L(n)}</a></li>`).join('');
    const badges = (s.badges || []).map(b => `<span class="pb"><i class="${U.esc(b.icon)}"></i>${U.esc(b.text)}</span>`).join('');
    return `
    <a href="#main" class="visually-hidden-focusable">${U.tr('تخطَّ إلى المحتوى', 'Skip to content')}</a>
    <header class="hdr" id="hdr"><div class="container"><div class="hdr-bar">
      <a href="${U.url('')}" class="hdr-logo" aria-label="UPC">
        <img src="${U.url('assets/img/brand/logo-dark.png')}" alt="UPC" width="62" height="50">
        <span class="ln"><b>${U.esc(U.t(s.name))}</b><small>Ultra Progress Contracting</small></span>
      </a>
      <nav class="hdr-nav" aria-label="${U.tr('القائمة الرئيسية', 'Main')}"><ul>${links}<li class="nav-indicator" aria-hidden="true"></li></ul></nav>
      <div class="hdr-partners">${badges}</div>
      <div class="hdr-actions">
        <button class="hdr-icon" data-lang-toggle aria-label="Language"><span data-lang-label>${U.isAr() ? 'EN' : 'ع'}</span></button>
        <a href="${U.url('contact')}" class="btn-x orange sm hide-md" data-magnetic=".2"><span>${U.tr('اطلب عرض سعر', 'Get a quote')}</span><span class="ic"><i class="fa-solid ${arrow()}"></i></span></a>
        <button class="burger" id="burger" aria-label="${U.tr('القائمة', 'Menu')}" aria-expanded="false" aria-controls="mmenu"><span></span><span></span><span></span></button>
      </div>
    </div></div></header>
    <div class="mmenu" id="mmenu" aria-hidden="true"><div class="mmenu-inner">
      <ol>${NAV.map(n => `<li><a href="${U.url(n.href)}" class="${String(n.id) === String(active) ? 'active' : ''}">${L(n)}</a></li>`).join('')}</ol>
      <div class="d-grid gap-2 mb-4">
        <a href="${U.url('portal/login')}" class="btn-x orange block"><span>${U.tr('بوابة العملاء', 'Client Portal')}</span><span class="ic"><i class="fa-solid fa-user-tie"></i></span></a>
        <a href="${U.url('erp/login')}" class="btn-x light block"><span>${U.tr('نظام ERP للموظفين', 'Staff ERP')}</span><span class="ic"><i class="fa-solid fa-gauge-high"></i></span></a>
      </div>
      <div class="m-foot">
        <a href="tel:${U.esc((s.phone || '').replace(/\s/g, ''))}" class="ltr">${U.esc(s.phone)}</a>
        <a href="mailto:${U.esc(s.email)}">${U.esc(s.email)}</a>
        <button class="btn-x light sm" data-lang-toggle style="justify-self:start"><span>${U.isAr() ? 'English' : 'العربية'}</span><span class="ic"><i class="fa-solid fa-globe"></i></span></button>
      </div>
    </div></div>`;
  }

  function footer() {
    const s = S(); const so = s.social || {};
    const soc = [['linkedin', 'fa-linkedin-in'], ['x', 'fa-x-twitter'], ['instagram', 'fa-instagram'], ['facebook', 'fa-facebook-f'], ['youtube', 'fa-youtube']]
      .filter(([k]) => so[k]).map(([k, ic]) => `<a href="${U.esc(so[k])}" target="_blank" rel="noopener" aria-label="${k}"><i class="fa-brands ${ic}"></i></a>`).join('');
    const doc = (lbl, v) => `<div><small>${lbl}</small><b><span>${U.esc(v)}</span><button class="copy-btn" data-copy="${U.esc(v)}" aria-label="${U.tr('نسخ', 'Copy')}"><i class="fa-regular fa-copy"></i></button></b></div>`;
    return `
    <footer class="ftr"><span class="ftr-arch" aria-hidden="true"></span><div class="container">
      <a href="${U.url('')}" class="ftr-logo d-inline-block"><img src="${U.url('assets/img/brand/logo-light.png')}" alt="UPC"></a>
      <p class="ftr-desc">${U.esc(U.t(s.tagline))} — ${U.esc(U.t(s.address))}</p>
      <ul class="ftr-nav">${NAV.map(n => `<li><a href="${U.url(n.href)}">${L(n)}</a></li>`).join('')}<li><a href="${U.url('portal/login')}">${U.tr('بوابة العملاء', 'Client Portal')}</a></li></ul>
      <div class="ftr-docs">${doc(U.tr('الرقم الوطني الموحد', 'Unified No. (CR)'), s.crNumber)}${doc(U.tr('عضوية الغرفة', 'Chamber Membership'), s.chamberNo)}${doc(U.tr('العنوان المختصر', 'Short Address'), s.shortAddress)}</div>
      <div class="ftr-social">${soc}<a href="https://wa.me/${U.esc(s.whatsapp)}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a></div>
      <div class="ftr-copy"><span>© ${new Date().getFullYear()} ${U.esc(U.t(s.name))}. ${U.tr('جميع الحقوق محفوظة', 'All rights reserved')}.</span>
        <span><a href="tel:${U.esc((s.phone || '').replace(/\s/g, ''))}" class="ltr">${U.esc(s.phone)}</a> · <a href="mailto:${U.esc(s.email)}">${U.esc(s.email)}</a></span></div>
    </div></footer>
    <a class="fab-wa" href="https://wa.me/${U.esc(s.whatsapp)}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
    <button class="to-top" id="toTop" aria-label="${U.tr('للأعلى', 'Back to top')}"><svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="23"/></svg><i class="fa-solid fa-arrow-up"></i></button>`;
  }

  // <body data-layout="standalone">: a page outside the company site (e.g. a personal profile) that
  // renders its OWN header/footer markup (#hdr, #mmenu, #toTop…) but reuses the whole motion system.
  const standalone = () => document.body.dataset.layout === 'standalone';
  function mountLayout() {
    if (standalone()) {
      if (!U.qs('.scroll-progress')) document.body.insertAdjacentHTML('afterbegin', '<div class="scroll-progress" aria-hidden="true"></div>');
      return;   // header/footer come from the page renderer → bound in runRenderers()
    }
    const page = document.body.dataset.page || '';
    let h = U.qs('#site-header'); if (!h) { h = document.createElement('div'); h.id = 'site-header'; document.body.prepend(h); }
    let f = U.qs('#site-footer'); if (!f) { f = document.createElement('div'); f.id = 'site-footer'; document.body.append(f); }
    h.innerHTML = header(page);
    f.innerHTML = footer();
    if (!U.qs('.scroll-progress')) document.body.insertAdjacentHTML('afterbegin', '<div class="scroll-progress" aria-hidden="true"></div>');
    bindHeader(); bindBurger(); bindPortalDd(); bindToTop();
  }

  /* ---------------------------------------------------------------- page renderers */
  const renderers = U._pages;
  function runRenderers() {
    renderers.forEach(fn => { try { fn(); } catch (e) { console.error(e); } });
    if (standalone()) { bindHeader(); bindBurger(); bindToTop(); }
  }

  /* ---------------------------------------------------------------- curtain */
  function curtain() {
    const first = !sessionStorage.getItem('upc.visited');
    let c = U.qs('.curtain');
    if (!c) {
      c = document.createElement('div'); c.className = 'curtain'; c.setAttribute('aria-hidden', 'true');
      const mark = document.body.dataset.curtain   // standalone pages: text monogram instead of the company logo
        ? `<b class="c-mono">${U.esc(document.body.dataset.curtain)}</b>`
        : `<img src="${U.url('assets/img/brand/logo-light.png')}" alt="">`;
      c.innerHTML = `<div class="c-inner">${mark}<div class="c-bar"><span></span></div></div>`;
      document.body.appendChild(c);
    }
    if (!hasGsap() || reduced) { c.classList.add('is-hidden'); return Promise.resolve(); }
    sessionStorage.setItem('upc.visited', '1');
    return new Promise(res => {
      const tl = gsap.timeline({ onComplete: () => { c.classList.add('is-hidden'); res(); } });
      if (first) {
        tl.from(c.querySelector('img, .c-mono'), { y: 20, opacity: 0, duration: .8, ease: 'power3.out' })
          .to(c.querySelector('.c-bar span'), { width: '100%', duration: 1, ease: 'power2.inOut' }, '-=.3');
      } else { gsap.set(c.querySelector('.c-inner'), { opacity: 0 }); }
      tl.to(c, { clipPath: 'inset(0 0 100% 0)', duration: first ? 1.1 : .8, ease: 'expo.inOut' }, first ? '+=.1' : 0);
      setTimeout(res, 3500); // safety
    });
  }
  function curtainLinks() {
    document.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download') || a.dataset.glightbox !== undefined || a.classList.contains('glightbox')) return;
      const href = a.getAttribute('href');
      if (!href || href.startsWith('#') || /^(mailto:|tel:|https?:|javascript:)/.test(href)) return;
      if (!hasGsap() || reduced) return;
      e.preventDefault();
      const c = U.qs('.curtain'); c.classList.remove('is-hidden');
      gsap.set(c.querySelector('.c-inner'), { opacity: 0 });
      gsap.fromTo(c, { clipPath: 'inset(100% 0 0 0)' }, { clipPath: 'inset(0% 0 0 0)', duration: .6, ease: 'expo.inOut', onComplete: () => (location.href = href) });
    });
    window.addEventListener('pageshow', e => { if (e.persisted) { const c = U.qs('.curtain'); c && c.classList.add('is-hidden'); } });
  }

  /* ---------------------------------------------------------------- smooth scroll */
  let lenis = null;
  function smooth() {
    if (!window.Lenis || reduced || touch) return;
    lenis = new Lenis({ duration: 1.15, easing: t => Math.min(1, 1.001 - Math.pow(2, -10 * t)) });
    U.lenis = lenis;
    if (hasGsap()) { lenis.on('scroll', ScrollTrigger.update); gsap.ticker.add(t => lenis.raf(t * 1000)); gsap.ticker.lagSmoothing(0); }
    else { const raf = t => { lenis.raf(t); requestAnimationFrame(raf); }; requestAnimationFrame(raf); }
    document.addEventListener('click', e => { const a = e.target.closest('a[href^="#"]'); if (!a) return; const id = a.getAttribute('href'); if (id.length > 1 && U.qs(id)) { e.preventDefault(); lenis.scrollTo(id, { offset: -90 }); } });
  }
  U.scrollTo = y => (lenis ? lenis.scrollTo(y) : window.scrollTo({ top: typeof y === 'number' ? y : 0, behavior: 'smooth' }));

  /* ---------------------------------------------------------------- header behaviours */
  function bindHeader() {
    const hdr = U.qs('#hdr'); if (!hdr) return;
    let last = 0;
    const onScroll = () => {
      const y = window.scrollY;
      hdr.classList.toggle('is-stuck', y > 30);
      const menuOpen = U.qs('#mmenu')?.classList.contains('is-open');
      hdr.classList.toggle('is-hidden', y > 400 && y > last && !menuOpen && !U.qs('#portalDd.open'));
      last = y;
      const p = U.qs('.scroll-progress'); const h = document.documentElement.scrollHeight - innerHeight;
      if (p) p.style.transform = `scaleX(${h > 0 ? y / h : 0})`;
      const tt = U.qs('#toTop'); if (tt) { tt.classList.toggle('show', y > 600); const c = tt.querySelector('circle'); if (c) c.style.strokeDashoffset = 145 - 145 * (h > 0 ? y / h : 0); }
    };
    window.removeEventListener('scroll', U._onScroll || (() => {}));
    U._onScroll = onScroll; window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
    // nav indicator
    const ul = hdr.querySelector('.hdr-nav ul'); const ind = ul && ul.querySelector('.nav-indicator');
    if (ul && ind) {
      const place = a => { if (!a) { ind.style.opacity = 0; return; } const r = a.getBoundingClientRect(), pr = ul.getBoundingClientRect(); ind.style.left = (r.left - pr.left + 14) + 'px'; ind.style.width = (r.width - 28) + 'px'; ind.style.opacity = 1; };
      const act = ul.querySelector('a.active');
      ul.querySelectorAll('a').forEach(a => a.addEventListener('mouseenter', () => place(a)));
      ul.addEventListener('mouseleave', () => place(act)); setTimeout(() => place(act), 50);
    }
  }
  function bindBurger() {
    const b = U.qs('#burger'), m = U.qs('#mmenu'); if (!b || !m) return;
    const set = open => {
      b.classList.toggle('is-open', open); m.classList.toggle('is-open', open); b.setAttribute('aria-expanded', open); m.setAttribute('aria-hidden', !open);
      document.documentElement.style.overflow = open ? 'hidden' : ''; if (lenis) open ? lenis.stop() : lenis.start();
      if (open && hasGsap() && !reduced) gsap.from(m.querySelectorAll('li a'), { yPercent: 100, opacity: 0, duration: .9, stagger: .06, ease: 'expo.out', delay: .25 });
    };
    b.addEventListener('click', () => set(!b.classList.contains('is-open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && m.classList.contains('is-open')) set(false); });
  }
  function bindPortalDd() {
    const dd = U.qs('#portalDd'); if (!dd) return;
    const btn = dd.querySelector('button');
    btn.addEventListener('click', e => { e.stopPropagation(); const o = !dd.classList.contains('open'); dd.classList.toggle('open', o); btn.setAttribute('aria-expanded', o); });
    document.addEventListener('click', e => { if (!dd.contains(e.target)) { dd.classList.remove('open'); btn.setAttribute('aria-expanded', false); } });
  }
  function bindToTop() { const t = U.qs('#toTop'); t && t.addEventListener('click', () => U.scrollTo(0)); }

  /* ---------------------------------------------------------------- cursor */
  function cursor() {
    if (touch || reduced || !hasGsap() || U.qs('.cursor-dot')) return;
    const dot = document.createElement('div'); dot.className = 'cursor-dot';
    const ring = document.createElement('div'); ring.className = 'cursor-ring'; ring.innerHTML = '<span></span>';
    document.body.append(dot, ring);
    const dx = gsap.quickTo(dot, 'x', { duration: .1 }), dy = gsap.quickTo(dot, 'y', { duration: .1 });
    const rx = gsap.quickTo(ring, 'x', { duration: .45, ease: 'power3' }), ry = gsap.quickTo(ring, 'y', { duration: .45, ease: 'power3' });
    window.addEventListener('mousemove', e => { dx(e.clientX); dy(e.clientY); rx(e.clientX); ry(e.clientY); });
    document.addEventListener('mouseover', e => {
      const t = e.target;
      const lbl = t.closest('[data-cursor]');
      ring.classList.toggle('is-label', !!lbl); ring.querySelector('span').textContent = lbl ? lbl.dataset.cursor : '';
      ring.classList.toggle('is-link', !lbl && !!t.closest('a, button, [role=button], label, .svc-row'));
      document.body.classList.toggle('cursor-hide', !!t.closest('input, textarea, select, [contenteditable]'));
      ring.classList.toggle('on-dark', !!t.closest('.section-navy, .ftr, .cta-x, .marquee, .contact-aside, .mmenu'));
    });
    document.addEventListener('mouseleave', () => document.body.classList.add('cursor-hide'));
    document.addEventListener('mouseenter', () => document.body.classList.remove('cursor-hide'));
  }

  /* ---------------------------------------------------------------- FX (data attributes) */
  // per-feature binding registry (an element can carry several fx attributes)
  const reg = new WeakMap();
  const isBound = (el, k) => (reg.get(el) || new Set()).has(k);
  const bind = (el, k) => { const s = reg.get(el) || new Set(); s.add(k); reg.set(el, s); };
  function fx(root = document, instant = false) {
    let key = '';
    const els = sel => { key = sel; return U.qsa(sel, root).filter(el => !isBound(el, sel)); };
    const mark = el => bind(el, key);
    const g = hasGsap() && !reduced;

    // counters
    els('[data-count]').forEach(el => {
      mark(el); const end = parseFloat(el.dataset.count) || 0; const dec = (el.dataset.count.split('.')[1] || '').length;
      const fmt = v => U.fmt.num(v, dec);
      if (!g || instant) { el.textContent = fmt(end); return; }
      const o = { v: 0 }; el.textContent = fmt(0);
      ScrollTrigger.create({ trigger: el, start: 'top 90%', once: true, onEnter: () => gsap.to(o, { v: end, duration: 2, ease: 'power2.out', onUpdate: () => (el.textContent = fmt(o.v)) }) });
    });
    // reveal
    els('[data-reveal]').forEach(el => {
      mark(el); if (!g || instant) { if (window.gsap) gsap.set(el, { opacity: 1, y: 0 }); el.style.opacity = 1; return; }
      gsap.fromTo(el, { y: parseFloat(el.dataset.reveal) || 50, opacity: 0 }, { y: 0, opacity: 1, duration: 1.2, delay: parseFloat(el.dataset.delay) || 0, ease: 'expo.out', scrollTrigger: { trigger: el, start: 'top 88%', once: true } });
    });
    els('[data-stagger]').forEach(el => {
      mark(el); const kids = Array.from(el.children); if (!g || instant) { kids.forEach(k => (k.style.opacity = 1)); return; }
      gsap.fromTo(kids, { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: 1.1, ease: 'expo.out', stagger: parseFloat(el.dataset.stagger) || .1, scrollTrigger: { trigger: el, start: 'top 88%', once: true } });
    });
    els('[data-lines]').forEach(el => {
      mark(el); const spans = U.qsa('.reveal-line > span', el); if (!g || instant || el.closest('[data-hero]')) return;
      gsap.from(spans, { yPercent: 110, duration: 1.3, ease: 'expo.out', stagger: .1, scrollTrigger: { trigger: el, start: 'top 88%', once: true } });
    });
    els('[data-img-reveal]').forEach(el => {
      mark(el); if (!g || instant) return;
      const img = el.querySelector('img, video');
      gsap.fromTo(el, { clipPath: 'inset(100% 0 0 0)' }, { clipPath: 'inset(0% 0 0 0)', duration: 1.4, ease: 'expo.inOut', scrollTrigger: { trigger: el, start: 'top 85%', once: true } });
      img && gsap.fromTo(img, { scale: 1.3 }, { scale: 1, duration: 1.8, ease: 'expo.out', scrollTrigger: { trigger: el, start: 'top 85%', once: true } });
    });
    els('[data-parallax]').forEach(el => {
      mark(el); if (!g) return; const img = el.querySelector('img'); if (!img) return; const a = parseFloat(el.dataset.parallax) || 6;
      gsap.fromTo(img, { yPercent: -a }, { yPercent: a, ease: 'none', scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: true } });
    });
    els('[data-speed]').forEach(el => {
      mark(el); if (!g || touch) return; const sp = parseFloat(el.dataset.speed) || .2;
      gsap.to(el, { y: () => -sp * 300, ease: 'none', scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: true, invalidateOnRefresh: true } });
    });
    els('[data-magnetic]').forEach(el => {
      mark(el); if (!g || touch) return; const k = parseFloat(el.dataset.magnetic) || .3;
      const xT = gsap.quickTo(el, 'x', { duration: .6, ease: 'elastic.out(1,.4)' }), yT = gsap.quickTo(el, 'y', { duration: .6, ease: 'elastic.out(1,.4)' });
      el.addEventListener('mousemove', e => { const r = el.getBoundingClientRect(); xT((e.clientX - r.left - r.width / 2) * k); yT((e.clientY - r.top - r.height / 2) * k); });
      el.addEventListener('mouseleave', () => { xT(0); yT(0); });
    });
    // scrub words
    els('.scrub-words').forEach(el => {
      mark(el);
      if (!el.dataset.split) { el.dataset.split = 1; el.innerHTML = el.textContent.trim().split(/\s+/).map(w => `<span class="w">${U.esc(w)}</span>`).join(' '); }
      const ws = U.qsa('.w', el); if (!g) { ws.forEach(w => (w.style.opacity = 1)); return; }
      gsap.to(ws, { opacity: 1, stagger: .1, ease: 'none', scrollTrigger: { trigger: el, start: 'top 80%', end: 'bottom 45%', scrub: true } });
    });
    // timeline line
    els('.tl').forEach(el => {
      mark(el); const line = el.querySelector('.tl-line span'); if (!line) return; if (!g) { line.style.height = '100%'; return; }
      gsap.to(line, { height: '100%', ease: 'none', scrollTrigger: { trigger: el, start: 'top 70%', end: 'bottom 60%', scrub: true } });
    });
    // before / after
    els('.ba-slider').forEach(el => { mark(el); const inp = el.querySelector('input'); inp && inp.addEventListener('input', () => el.style.setProperty('--pos', inp.value + '%')); });
    // floating labels for selects
    els('.field select').forEach(s => { mark(s); const f = () => s.classList.toggle('filled', !!s.value); s.addEventListener('change', f); f(); });
    // quote tabs
    els('.quote-wrap').forEach(el => { mark(el); quotes(el); });
    // services hover image
    els('.svc-list').forEach(el => { mark(el); svcFloat(el); });
    // rail
    els('.rail-section').forEach(el => { mark(el); rail(el); });
    // honors swiper
    els('.honors-swiper').forEach(el => { mark(el); honors(el); });
    if (window.GLightbox) { U._lb && U._lb.destroy(); U._lb = GLightbox({ selector: '.glightbox', touchNavigation: true, loop: true }); }
    if (hasGsap()) ScrollTrigger.refresh();
  }
  U.fx = fx;

  function quotes(wrap) {
    const panes = U.qsa('.quote-pane', wrap), tabs = U.qsa('.quote-tab', wrap); if (!panes.length) return;
    let i = 0, timer;
    const show = n => {
      i = n; panes.forEach((p, k) => p.classList.toggle('active', k === n));
      const sec = wrap.closest('section') || wrap;
      U.qsa('[data-quote-img]', sec).forEach((im, k) => im.classList.toggle('on', k === n));
      U.qsa('[data-quote-tag]', sec).forEach(el => (el.innerHTML = (tabs[n] && tabs[n].dataset.tag) || '')); tabs.forEach((t, k) => { t.classList.toggle('active', k === n); t.setAttribute('aria-selected', k === n); });
      const bar = tabs[n] && tabs[n].querySelector('.qt-prog');
      U.qsa('.qt-prog', wrap).forEach(b => { if (window.gsap) gsap.killTweensOf(b); b.style.width = 0; });
      clearTimeout(timer);
      if (reduced) return;
      if (bar && window.gsap) gsap.fromTo(bar, { width: 0 }, { width: '100%', duration: 7, ease: 'none' });
      timer = setTimeout(() => show((i + 1) % panes.length), 7000);
    };
    tabs.forEach((t, k) => t.addEventListener('click', () => show(k)));
    show(0);
  }

  function svcFloat(list) {
    if (touch) return;
    let fl = U.qs('.svc-float'); if (!fl) { fl = document.createElement('div'); fl.className = 'svc-float'; document.body.appendChild(fl); }
    fl.innerHTML = U.qsa('.svc-row', list).map(r => `<img src="${U.esc(r.dataset.img || '')}" alt="">`).join('');
    const imgs = U.qsa('img', fl); if (!hasGsap()) return;
    const xT = gsap.quickTo(fl, 'x', { duration: .6, ease: 'power3' }), yT = gsap.quickTo(fl, 'y', { duration: .6, ease: 'power3' });
    list.addEventListener('mousemove', e => { xT(e.clientX - 130); yT(e.clientY - 160); });
    U.qsa('.svc-row', list).forEach((r, k) => r.addEventListener('mouseenter', () => { imgs.forEach((im, j) => im.classList.toggle('on', j === k)); }));
    list.addEventListener('mouseenter', () => gsap.to(fl, { opacity: 1, scale: 1, duration: .5, ease: 'power3.out' }));
    list.addEventListener('mouseleave', () => gsap.to(fl, { opacity: 0, scale: .6, duration: .4 }));
  }

  function rail(sec) {
    const track = sec.querySelector('.rail'); if (!track || !hasGsap() || reduced) return;
    const mm = gsap.matchMedia();
    mm.add('(min-width: 992px)', () => {
      const dist = () => Math.max(0, track.scrollWidth - window.innerWidth);
      const tw = gsap.to(track, { x: () => (U.isAr() ? dist() : -dist()), ease: 'none', scrollTrigger: { trigger: sec, start: 'top top', end: () => '+=' + dist(), pin: true, scrub: 1, invalidateOnRefresh: true, anticipatePin: 1 } });
      return () => { tw.scrollTrigger && tw.scrollTrigger.kill(); tw.kill(); gsap.set(track, { x: 0 }); };
    });
  }

  function honors(el) {
    if (!window.Swiper) return;
    const wrap = el.closest('section') || document;
    el.swiper && el.swiper.destroy(true, true);
    new Swiper(el, {
      slidesPerView: 1.2, spaceBetween: 18, speed: 900, grabCursor: true,
      breakpoints: { 576: { slidesPerView: 2.2 }, 992: { slidesPerView: 3.2 }, 1200: { slidesPerView: 4 } },
      pagination: { el: wrap.querySelector('.sw-bar'), type: 'progressbar' },
      navigation: { nextEl: wrap.querySelector('.sw-next'), prevEl: wrap.querySelector('.sw-prev') }
    });
  }

  /* ---------------------------------------------------------------- hero intro */
  function heroIntro() {
    const hero = U.qs('[data-hero]'); if (!hero) return;
    if (!hasGsap() || reduced) return;
    const tl = gsap.timeline({ defaults: { ease: 'expo.out' } });
    tl.from(U.qsa('.reveal-line > span', hero), { yPercent: 110, duration: 1.4, stagger: .12 })
      .from(U.qsa('[data-hero-fade]', hero), { y: 30, opacity: 0, duration: 1.2, stagger: .1 }, '-=1.1')
      .from(U.qsa('[data-hero-img]', hero), { clipPath: 'inset(100% 0 0 0)', duration: 1.6, ease: 'expo.inOut', stagger: .15 }, 0)
      .from(U.qsa('[data-hero-img] img', hero), { scale: 1.35, duration: 2.2 }, 0)
      .from(U.qsa('[data-hero-pop]', hero), { scale: .6, opacity: 0, duration: 1, stagger: .12, ease: 'back.out(1.6)' }, '-=1.2');
  }

  /* ---------------------------------------------------------------- forms */
  U.validate = form => {
    let ok = true;
    U.qsa('.field', form).forEach(f => {
      const i = f.querySelector('input, textarea, select'); if (!i) return;
      const bad = (i.required && !i.value.trim()) || (i.type === 'email' && i.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(i.value)) || (i.type === 'tel' && i.value && !/^[+\d\s()-]{7,}$/.test(i.value));
      f.classList.toggle('invalid', bad); if (bad) ok = false;
    });
    if (!ok) { const f = U.qs('.field.invalid input, .field.invalid textarea, .field.invalid select', form); f && f.focus(); }
    return ok;
  };

  /* ---------------------------------------------------------------- boot */
  function boot() {
    if (window.gsap && window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
    mountLayout();
    runRenderers();
    U.applyLang(U.lang(), { silent: true });
    smooth(); cursor(); curtainLinks();
    curtain().then(() => { heroIntro(); });
    fx(document);
    if (window.Swal) Swal.mixin({ confirmButtonColor: '#0B1736' });
  }
  document.addEventListener('DOMContentLoaded', boot);

  // Language change → rebuild layout and re-render data-driven sections
  U.onLang(() => {
    if (hasGsap()) ScrollTrigger.getAll().forEach(t => t.kill());
    mountLayout(); runRenderers(); U.applyLang(U.lang(), { silent: true });
    fx(document, true);
  });
  // CMS edits from another tab → refresh content live
  U.store.on('*', k => { if (['settings', 'projects', 'services', 'partners', 'certificates', 'equipment', 'records', 'values', 'timeline', 'solar', 'whyUs', 'gallery'].includes(k)) { mountLayout(); runRenderers(); U.applyLang(U.lang(), { silent: true }); fx(document, true); } });
})(window.UPC);
