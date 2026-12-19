/* =========================================================================
   UPC App — shell + resource engine for ERP and Client Portal
   Page usage:
     <body class="app" data-root="../" data-scope="erp" data-page="invoices">
     UPC.app.boot({ title:{ar,en}, icon }).then(ctx => { UPC.app.resource({...}) })
   ========================================================================= */
(function (U) {
  'use strict';
  const e = U.esc, t = U.t, tr = U.tr;
  const A = (U.app = {});

  /* ======================================================== NAVIGATION */
  A.NAV = {
    erp: [
      { sec: { ar: 'الرئيسية', en: 'Main' }, items: [
        ['dashboard', 'fa-solid fa-gauge-high', 'لوحة التحكم', 'Dashboard'],
        ['notifications', 'fa-solid fa-bell', 'الإشعارات', 'Notifications', () => U.store.all('notifications').filter(n => !n.read).length]
      ] },
      { sec: { ar: 'إدارة الموقع (CMS)', en: 'Website (CMS)' }, items: [
        ['cms-settings', 'fa-solid fa-sliders', 'الهوية والإعدادات', 'Identity & settings'],
        ['cms-home', 'fa-solid fa-house', 'محتوى الصفحة الرئيسية', 'Homepage content'],
        ['cms-projects', 'fa-solid fa-city', 'مشاريع الموقع', 'Website projects'],
        ['cms-services', 'fa-solid fa-gears', 'الخدمات', 'Services'],
        ['cms-partners', 'fa-solid fa-handshake', 'العملاء والشركاء', 'Clients & partners'],
        ['cms-certificates', 'fa-solid fa-certificate', 'الشهادات', 'Certificates'],
        ['cms-records', 'fa-solid fa-table-list', 'سجل الإنجازات', 'Track record'],
        ['cms-equipment', 'fa-solid fa-truck-monster', 'أسطول المعدات (عرض)', 'Equipment (public)'],
        ['cms-media', 'fa-solid fa-photo-film', 'مكتبة الوسائط', 'Media library'],
        ['inquiries', 'fa-solid fa-inbox', 'رسائل الموقع', 'Website inquiries', () => U.store.all('inquiries').filter(x => x.status === 'new').length]
      ] },
      { sec: { ar: 'إدارة العملاء CRM', en: 'CRM' }, items: [
        ['crm', 'fa-solid fa-chart-pie', 'لوحة CRM', 'CRM overview'],
        ['crm-pipeline', 'fa-solid fa-diagram-next', 'مسار الصفقات', 'Deals pipeline'],
        ['crm-leads', 'fa-solid fa-bullseye', 'العملاء المحتملون', 'Leads'],
        ['crm-contacts', 'fa-solid fa-address-book', 'جهات الاتصال', 'Contacts'],
        ['crm-companies', 'fa-solid fa-building', 'الشركات', 'Companies'],
        ['crm-activities', 'fa-solid fa-calendar-check', 'الأنشطة والمتابعات', 'Activities'],
        ['quotations', 'fa-solid fa-file-signature', 'عروض الأسعار', 'Quotations'],
        ['line-items', 'fa-solid fa-list-check', 'محرر البنود', 'Line-item editor'],
        ['client-360', 'fa-solid fa-address-card', 'ملف العميل 360', 'Client 360']
      ] },
      { sec: { ar: 'المشاريع والموقع', en: 'Projects & site' }, items: [
        ['projects', 'fa-solid fa-diagram-project', 'المشاريع', 'Projects'],
        ['tasks', 'fa-solid fa-list-check', 'المهام', 'Tasks'],
        ['daily-reports', 'fa-solid fa-clipboard', 'التقارير اليومية', 'Daily reports'],
        ['rfi', 'fa-solid fa-circle-question', 'طلبات المعلومات RFI', 'RFIs'],
        ['submittals', 'fa-solid fa-file-arrow-up', 'العروض الفنية', 'Submittals'],
        ['drawings', 'fa-solid fa-compass-drafting', 'المخططات', 'Drawings'],
        ['qaqc', 'fa-solid fa-clipboard-check', 'الجودة QA/QC', 'QA/QC'],
        ['safety', 'fa-solid fa-helmet-safety', 'السلامة HSE', 'HSE'],
        ['meetings', 'fa-solid fa-people-group', 'الاجتماعات', 'Meetings'],
        ['documents', 'fa-solid fa-folder-open', 'المستندات', 'Documents'],
        ['boq', 'fa-solid fa-list-ol', 'جدول الكميات BOQ', 'Bill of quantities'],
        ['variation-orders', 'fa-solid fa-file-pen', 'أوامر التغيير', 'Variation orders'],
        ['subcontractors', 'fa-solid fa-helmet-safety', 'مقاولو الباطن', 'Subcontractors'],
        ['subcontract-agreements', 'fa-solid fa-file-contract', 'اتفاقيات الباطن', 'Subcontract agreements'],
        ['progress-certificates', 'fa-solid fa-file-invoice', 'مستخلصات الأعمال', 'Progress certificates']
      ] },
      { sec: { ar: 'العملاء والبوابة', en: 'Clients & portal' }, items: [
        ['clients', 'fa-solid fa-user-tie', 'العملاء', 'Clients'],
        ['client-requests', 'fa-solid fa-headset', 'طلبات العملاء', 'Client requests', () => U.store.all('clientRequests').filter(x => x.status === 'open').length]
      ] },
      { sec: { ar: 'المالية', en: 'Finance' }, items: [
        ['finance', 'fa-solid fa-chart-line', 'نظرة مالية', 'Finance overview'],
        ['invoices', 'fa-solid fa-file-invoice-dollar', 'الفواتير', 'Invoices'],
        ['payments', 'fa-solid fa-money-check-dollar', 'المقبوضات', 'Payments'],
        ['expenses', 'fa-solid fa-receipt', 'المصروفات', 'Expenses'],
        ['contracts', 'fa-solid fa-file-contract', 'العقود', 'Contracts'],
        ['finance-reports', 'fa-solid fa-chart-pie', 'تقارير مالية', 'Finance reports'],
        ['supplier-payments', 'fa-solid fa-money-bill-transfer', 'مدفوعات الموردين', 'Supplier payments'],
        ['billing', 'fa-solid fa-credit-card', 'اشتراك المنصة', 'Platform billing'],
        ['site-panel', 'fa-solid fa-globe', 'لوحة موقعي', 'My site panel']
      ] },
      { sec: { ar: 'المشتريات والأصول', en: 'Procurement & assets' }, items: [
        ['suppliers', 'fa-solid fa-truck-field', 'الموردون', 'Suppliers'],
        ['purchase-orders', 'fa-solid fa-cart-shopping', 'أوامر الشراء', 'Purchase orders'],
        ['inventory', 'fa-solid fa-boxes-stacked', 'المخزون', 'Inventory'],
        ['warehouses', 'fa-solid fa-warehouse', 'المستودعات', 'Warehouses'],
        ['fleet', 'fa-solid fa-truck-monster', 'المعدات والمركبات', 'Fleet & equipment']
      ] },
      { sec: { ar: 'العقارات', en: 'Real estate' }, items: [
        ['developments', 'fa-solid fa-building', 'المشاريع العقارية', 'Developments'],
        ['units', 'fa-solid fa-door-open', 'الوحدات', 'Units'],
        ['reservations', 'fa-solid fa-calendar-check', 'الحجوزات', 'Reservations'],
        ['sale-contracts', 'fa-solid fa-file-signature', 'عقود البيع والأقساط', 'Sale contracts'],
        ['brokers', 'fa-solid fa-user-tie', 'الوسطاء', 'Brokers'],
        ['commissions', 'fa-solid fa-percent', 'العمولات', 'Commissions'],
        ['leases', 'fa-solid fa-key', 'عقود الإيجار', 'Leases'],
        ['rent-ledger', 'fa-solid fa-book', 'دفتر الإيجارات', 'Rent ledger'],
        ['late-fees', 'fa-solid fa-triangle-exclamation', 'رسوم التأخير', 'Late fees'],
        ['real-estate-reports', 'fa-solid fa-chart-pie', 'تقارير عقارية', 'Real-estate reports']
      ] },
      { sec: { ar: 'الموارد البشرية', en: 'HR' }, items: [
        ['employees', 'fa-solid fa-id-badge', 'الموظفون', 'Employees'],
        ['attendance', 'fa-solid fa-user-clock', 'الحضور والانصراف', 'Attendance'],
        ['leaves', 'fa-solid fa-plane-departure', 'الإجازات', 'Leave requests'],
        ['payroll', 'fa-solid fa-money-bill-wave', 'الرواتب', 'Payroll'],
        ['timesheets', 'fa-solid fa-business-time', 'ساعات العمل', 'Timesheets'],
        ['hr-insights', 'fa-solid fa-chart-simple', 'تحليلات الموارد البشرية', 'HR insights']
      ] },
      { sec: { ar: 'النظام', en: 'System' }, items: [
        ['reports', 'fa-solid fa-chart-column', 'التقارير', 'Reports'],
        ['users', 'fa-solid fa-users-gear', 'المستخدمون', 'Users'],
        ['roles', 'fa-solid fa-user-shield', 'الأدوار والصلاحيات', 'Roles & permissions'],
        ['settings', 'fa-solid fa-gear', 'إعدادات النظام', 'System settings'],
        ['audit', 'fa-solid fa-clock-rotate-left', 'سجل النشاط', 'Activity log']
      ] }
    ],
    portal: [
      { sec: { ar: 'بوابة العميل', en: 'Client portal' }, items: [
        ['dashboard', 'fa-solid fa-house', 'نظرة عامة', 'Overview'],
        ['projects', 'fa-solid fa-diagram-project', 'مشاريعي', 'My projects'],
        ['invoices', 'fa-solid fa-file-invoice-dollar', 'الفواتير والمدفوعات', 'Invoices & payments'],
        ['documents', 'fa-solid fa-folder-open', 'المستندات', 'Documents'],
        ['requests', 'fa-solid fa-headset', 'الطلبات والدعم', 'Requests & support'],
        ['units', 'fa-solid fa-door-open', 'وحداتي وأقساطي', 'My units & installments'],
        ['notifications', 'fa-solid fa-bell', 'الإشعارات', 'Notifications'],
        ['profile', 'fa-solid fa-user', 'الملف الشخصي', 'Profile']
      ] },
      { sec: { ar: 'الشركة', en: 'Company' }, items: [
        ['../projects', 'fa-solid fa-city', 'أعمال الشركة', 'Our portfolio'],
        ['../credentials', 'fa-solid fa-certificate', 'الاعتمادات', 'Credentials'],
        ['../contact', 'fa-solid fa-phone', 'تواصل معنا', 'Contact us']
      ] }
    ]
  };

  /* ======================================================== PERMISSIONS */
  A.user = () => U.session.get(document.body.dataset.scope || 'erp');
  A.role = () => { const u = A.user(); return u && U.store.find('roles', u.role); };
  // Pages whose permission module differs from the page slug (mirrors PageController).
  A.PAGE_MODULE = {
    'line-items': 'quotations', 'client-360': 'clients', 'supplier-payments': 'payments',
    'rent-ledger': 'real-estate-leases', 'late-fees': 'real-estate-installments',
    'hr-insights': 'employees', 'payslip': 'payroll', 'billing': 'dashboard', 'site-panel': 'settings',
    'boq': 'contracting-boq', 'variation-orders': 'contracting-variations',
    'subcontractors': 'contracting-subcontractors', 'subcontract-agreements': 'contracting-subcontractors',
    'progress-certificates': 'contracting-certificates', 'warehouses': 'inventory',
    'finance-reports': 'finance', 'developments': 'real-estate-units', 'units': 'real-estate-units',
    'reservations': 'real-estate-reservations', 'sale-contracts': 'real-estate-sales',
    'brokers': 'real-estate-brokers', 'commissions': 'real-estate-brokers', 'leases': 'real-estate-leases',
    'real-estate-reports': 'real-estate-units'
  };
  // Sprint 22: package entitlements from boot data (null = unrestricted).
  A.planAllows = page => {
    const plan = (window.UPC_BOOT || {}).plan;
    if (!plan || !Array.isArray(plan.modules)) return true;
    const mod = page === 'ai-assistant' ? 'ai-assistant' : (A.PAGE_MODULE[page] || page);
    return plan.modules.includes(mod) || plan.modules.includes(page)
      || plan.modules.some(x => mod.startsWith(x + '-') || page.startsWith(x + '-'));
  };
  A.can = page => {
    if (document.body.dataset.scope === 'portal') return true;
    const r = A.role(); if (!r) return false;
    if (!A.planAllows(page)) return false;
    const m = r.modules || [];
    const mod = A.PAGE_MODULE[page] || page;
    // exact module, wildcard, or a group prefix ('crm' grants 'crm-leads', 'cms' grants 'cms-media'…)
    return m.includes('*') || m.includes(mod) || m.includes(page)
      || m.some(x => mod.startsWith(x + '-') || page.startsWith(x + '-'))
      || (mod.includes('-') && m.includes(mod.split('-')[0]));
  };

  /* ======================================================== SHELL */
  const label = it => tr(it[2], it[3]);
  /** Absolute nav URL: 'invoices' → /erp/invoices, '../projects' (website) → /projects */
  const navHref = (scope, id) => (id.startsWith('../') ? U.url(id.slice(3)) : U.url(scope + '/' + id));
  function sidebar(scope, page) {
    const u = A.user() || {};
    const secState = (() => { try { return JSON.parse(localStorage.getItem('upc.sb.' + scope) || '{}'); } catch (x) { return {}; } })();
    const nav = A.NAV[scope].map((s, si) => {
      const items = s.items.filter(it => scope === 'portal' || it[0] === '../platform' || A.can(it[0]));
      if (!items.length) return '';
      return `<div class="sb-sec ${secState[si] ? 'closed' : ''}" data-si="${si}"><button type="button">${e(t(s.sec))}<i class="fa-solid fa-chevron-down"></i></button><div class="sb-links">
        ${items.map(it => { const n = it[4] ? it[4]() : 0; return `<a href="${navHref(scope, it[0])}" class="${it[0] === page || (page === 'index' && it[0] === 'dashboard') ? 'active' : ''}" title="${e(label(it))}"><i class="${it[1]}"></i><span>${e(label(it))}</span>${n ? `<em class="nb">${n}</em>` : ''}</a>`; }).join('')}
      </div></div>`;
    }).join('');
    const platformNav = (scope === 'erp' && u.isPlatformAdmin)
      ? `<div class="sb-sec"><button type="button">${tr('المنصة', 'Platform')}<i class="fa-solid fa-chevron-down"></i></button><div class="sb-links"><a href="${navHref(scope, '../platform')}" title="${tr('إدارة المنصة', 'Platform Admin')}"><i class="fa-solid fa-server"></i><span>${tr('إدارة المنصة', 'Platform Admin')}</span></a></div></div>`
      : '';
    const sub = scope === 'portal' ? tr('بوابة العملاء', 'Client Portal') : 'ERP · CRM · CMS';
    const roleName = scope === 'portal' ? tr('عميل', 'Client') : t((A.role() || {}).name);
    return `
      <div class="sb-brand"><img src="${U.url('assets/img/brand/logo-light.png')}" alt="UPC"><div><b>UPC</b><small>${sub}</small></div></div>
      <nav class="sb-nav">${nav}${platformNav}</nav>
      <div class="sb-foot"><span class="av">${e(U.fmt.initials(u.name))}</span><div class="who"><b>${e(u.name || '')}</b><small>${e(roleName)}</small></div>
        <button class="out" id="logoutBtn" title="${tr('تسجيل الخروج', 'Sign out')}"><i class="fa-solid fa-right-from-bracket"></i></button></div>`;
  }
  function topbar(scope) {
    const u = A.user() || {};
    const nCount = scope === 'erp' ? U.store.all('notifications').filter(n => !n.read).length : 0;
    return `
      <button class="tb-btn" id="sbToggle" aria-label="Menu"><i class="fa-solid fa-bars-staggered"></i></button>
      ${scope === 'erp' ? `<div class="tb-search"><i class="fa-solid fa-magnifying-glass"></i><input id="gSearch" type="search" placeholder="${tr('بحث شامل: مشاريع، عملاء، فواتير، جهات اتصال…', 'Search projects, clients, invoices, contacts…')}" autocomplete="off"><kbd>Ctrl K</kbd><div class="tb-results" id="gResults"></div></div>` : `<div class="flex-grow-1"></div>`}
      <div class="tb-end">
        <a class="tb-btn" href="${U.url('')}" target="_blank" title="${tr('عرض الموقع', 'View website')}"><i class="fa-solid fa-globe"></i></a>
        <button class="tb-btn" data-lang-toggle title="Language"><span data-lang-label>${U.isAr() ? 'EN' : 'ع'}</span></button>
        ${scope === 'erp' ? `<div class="dd" id="notifDd"><button class="tb-btn" aria-label="${tr('الإشعارات', 'Notifications')}"><i class="fa-regular fa-bell"></i>${nCount ? '<span class="dot"></span>' : ''}</button><div class="dd-menu" id="notifMenu"></div></div>` : ''}
        <div class="dd" id="userDd"><div class="tb-user" role="button" tabindex="0"><span class="av sm">${e(U.fmt.initials(u.name))}</span><span class="who"><b>${e(u.name || '')}</b><small>${e(u.email || '')}</small></span></div>
          <div class="dd-menu" style="min-width:220px">
            <a class="dd-link" href="${scope === 'portal' ? 'profile' : 'settings'}"><i class="fa-solid fa-user"></i>${tr('الحساب', 'Account')}</a>
            <a class="dd-link" href="${U.url('')}"><i class="fa-solid fa-globe"></i>${tr('الموقع العام', 'Public website')}</a>
            ${scope === 'erp' && u.isPlatformAdmin ? `<a class="dd-link" href="${U.url('platform')}"><i class="fa-solid fa-server"></i>${tr('إدارة المنصة', 'Platform Admin')}</a>` : ''}
            <a class="dd-link" href="#" data-logout><i class="fa-solid fa-right-from-bracket"></i>${tr('تسجيل الخروج', 'Sign out')}</a>
          </div></div>
      </div>`;
  }
  function notifMenu() {
    const ns = U.store.all('notifications').slice(0, 12);
    return `<div class="dd-head"><b>${tr('الإشعارات', 'Notifications')}</b><button class="bt sm gh" id="markAll">${tr('تعيين الكل كمقروء', 'Mark all read')}</button></div>
      <div class="dd-list">${ns.length ? ns.map(n => `<a class="dd-item ${n.read ? '' : 'unread'}" href="${e(n.link || '#')}" data-nid="${e(n.id)}"><i class="${e(n.icon || 'fa-solid fa-bell')}"></i><div><b>${e(t(n.title))}</b><small>${U.fmt.ago(n.date)}</small></div></a>`).join('') : `<div class="empty"><b>${tr('لا توجد إشعارات', 'No notifications')}</b></div>`}</div>
      <a class="dd-link justify-content-center" href="notifications">${tr('عرض الكل', 'View all')}</a>`;
  }

  A.notify = (title, link, icon = 'fa-solid fa-bell', to = '') => U.store.insert('notifications', { icon, title, link, date: new Date().toISOString(), read: false, to });

  function bindShell(scope) {
    const body = document.body;
    try { if (localStorage.getItem('upc.sbc') === '1' && innerWidth >= 1200) body.classList.add('sb-collapsed'); } catch (x) {}
    U.qs('#sbToggle').addEventListener('click', () => {
      if (innerWidth < 1200) body.classList.toggle('sb-open');
      else { body.classList.toggle('sb-collapsed'); try { localStorage.setItem('upc.sbc', body.classList.contains('sb-collapsed') ? '1' : '0'); } catch (x) {} }
    });
    U.qs('.sb-overlay').addEventListener('click', () => body.classList.remove('sb-open'));
    U.qsa('.sb-sec > button').forEach(b => b.addEventListener('click', () => {
      const s = b.parentElement; s.classList.toggle('closed');
      const st = {}; U.qsa('.sb-sec').forEach(x => { if (x.classList.contains('closed')) st[x.dataset.si] = 1; });
      try { localStorage.setItem('upc.sb.' + scope, JSON.stringify(st)); } catch (x) {}
    }));
    const act = U.qs('.sb-links a.active'); act && act.scrollIntoView({ block: 'center' });
    const logout = ev => { ev && ev.preventDefault(); U.session.clear(scope); location.href = 'login'; };
    U.qs('#logoutBtn').addEventListener('click', logout);
    U.qsa('[data-logout]').forEach(a => a.addEventListener('click', logout));
    // dropdowns
    U.qsa('.dd').forEach(dd => {
      const trg = dd.firstElementChild;
      trg.addEventListener('click', ev => { ev.stopPropagation(); U.qsa('.dd.open').forEach(o => o !== dd && o.classList.remove('open')); dd.classList.toggle('open'); if (dd.id === 'notifDd') renderNotif(); });
    });
    if (!A._docBound) { A._docBound = true; document.addEventListener('click', ev => { if (!ev.target.closest('.dd')) U.qsa('.dd.open').forEach(o => o.classList.remove('open')); }); }
    function renderNotif() {
      const m = U.qs('#notifMenu'); if (!m) return; m.innerHTML = notifMenu();
      U.qs('#markAll', m).addEventListener('click', ev => { ev.stopPropagation(); U.api('POST', 'erp/api/notifications-center/read-all'); U.store.reload('notifications'); renderNotif(); const d = U.qs('#notifDd .dot'); d && d.remove(); });
      U.qsa('[data-nid]', m).forEach(a => a.addEventListener('click', () => U.api('POST', 'erp/api/notifications-center/' + a.dataset.nid + '/read')));
    }
    if (scope === 'erp') globalSearch();
  }

  /* ---- global search (Ctrl+K) */
  function globalSearch() {
    const inp = U.qs('#gSearch'), res = U.qs('#gResults'); if (!inp) return;
    if (!A._gsBound) { A._gsBound = true; document.addEventListener('keydown', ev => { const i = U.qs('#gSearch'); if (i && (ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); i.focus(); i.select(); } }); document.addEventListener('click', ev => { const r = U.qs('#gResults'); if (r && !ev.target.closest('.tb-search')) r.classList.remove('show'); }); }
    const sources = [
      ['jobs', 'fa-solid fa-diagram-project', r => t(r.title), r => r.code, r => 'project?id=' + r.id, 'projects'],
      ['clients', 'fa-solid fa-user-tie', r => r.name, r => r.nameAr, r => 'clients?q=' + encodeURIComponent(r.name), 'clients'],
      ['invoices', 'fa-solid fa-file-invoice-dollar', r => r.number, r => U.fmt.money(r.total), r => 'invoices?q=' + r.number, 'invoices'],
      ['crmContacts', 'fa-solid fa-address-book', r => r.name, r => r.company, r => 'crm-contacts?q=' + encodeURIComponent(r.name), 'crm-contacts'],
      ['crmCompanies', 'fa-solid fa-building', r => r.name, r => r.contacts + ' ' + tr('جهة', 'contacts'), r => 'crm-companies?q=' + encodeURIComponent(r.name), 'crm-companies'],
      ['crmLeads', 'fa-solid fa-bullseye', r => r.name, r => r.category, r => 'crm-leads?q=' + encodeURIComponent(r.name), 'crm-leads'],
      ['deals', 'fa-solid fa-diagram-next', r => r.title, r => r.company, r => 'crm-pipeline', 'crm-pipeline'],
      ['employees', 'fa-solid fa-id-badge', r => r.name, r => r.position, r => 'employees?q=' + encodeURIComponent(r.name), 'employees'],
      ['projects', 'fa-solid fa-city', r => t(r.title), r => tr('مشروع على الموقع', 'Website project'), r => 'cms-projects?q=' + encodeURIComponent(t(r.title)), 'cms-projects']
    ];
    let idx = -1;
    const run = () => {
      const q = inp.value.trim(); idx = -1;
      if (q.length < 2) { res.classList.remove('show'); return; }
      // Server search first: tenant-scoped + permission-filtered (clients, contacts,
      // projects, units, invoices, deals, employees). Local scan is the fallback.
      const r = U.api('GET', 'erp/api/search?q=' + encodeURIComponent(q));
      if (r.ok && r.data && Array.isArray(r.data.results)) {
        res.innerHTML = r.data.results.length
          ? r.data.results.map(x => `<a href="${e(x.href)}"><i class="${e(x.icon)}"></i><span>${e(x.title)}</span><small>${e(x.subtitle || '')}</small></a>`).join('')
          : `<div class="empty py-4"><b>${tr('لا نتائج', 'No results')}</b></div>`;
        res.classList.add('show');
        return;
      }
      const ql = q.toLowerCase();
      const out = [];
      sources.forEach(([c, ic, a, b, href, page]) => { if (!A.can(page)) return; U.store.all(c).forEach(r2 => { if (out.length > 40) return; const s = (a(r2) + ' ' + (b(r2) || '')).toLowerCase(); if (s.includes(ql)) out.push(`<a href="${e(href(r2))}"><i class="${ic}"></i><span>${e(a(r2))}</span><small>${e(b(r2) || '')}</small></a>`); }); });
      res.innerHTML = out.length ? out.slice(0, 30).join('') : `<div class="empty py-4"><b>${tr('لا نتائج', 'No results')}</b></div>`;
      res.classList.add('show');
    };
    let tm; inp.addEventListener('input', () => { clearTimeout(tm); tm = setTimeout(run, 150); });
    inp.addEventListener('keydown', ev => {
      const links = U.qsa('a', res); if (!links.length) return;
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); idx = (idx + (ev.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length; links.forEach((l, i) => l.classList.toggle('focus', i === idx)); links[idx].scrollIntoView({ block: 'nearest' }); }
      if (ev.key === 'Enter' && idx >= 0) { ev.preventDefault(); location.href = links[idx].href; }
      if (ev.key === 'Escape') res.classList.remove('show');
    });
  }

  /**
   * Boot an app page. Returns a promise resolving with { user, scope, content }.
   */
  A.boot = function (opts = {}) {
    const body = document.body, scope = body.dataset.scope || 'erp', page = body.dataset.page || '';
    const user = U.session.require(scope, 'login'); if (!user) return new Promise(() => {});
    A.opts = opts;
    if (window.Swal) window.Swal = Swal.mixin({ confirmButtonColor: '#0B1736', cancelButtonColor: '#737A8A' });
    const build = () => {
      const main = U.qs('#appContent');
      let shell = U.qs('.app-shell');
      if (!shell) {
        const html = main ? main.outerHTML : '<div id="appContent"></div>';
        main && main.remove();
        body.insertAdjacentHTML('afterbegin', `<div class="app-shell"><aside class="sb" id="sb"></aside><div class="sb-overlay"></div><div class="main"><header class="tb" id="tb"></header><main class="content" id="contentWrap">${html}</main><footer class="app-foot"><span>© ${new Date().getFullYear()} Ultra Progress Contracting</span><span class="en">UPC Platform · v1.0</span></footer></div></div>`);
        shell = U.qs('.app-shell');
      }
      U.qs('#sb').innerHTML = sidebar(scope, page);
      U.qs('#tb').innerHTML = topbar(scope);
      bindShell(scope);
      U.applyLang(U.lang(), { silent: true });
      if (opts.title) document.title = t(opts.title) + ' | UPC ' + (scope === 'portal' ? tr('بوابة العملاء', 'Client Portal') : 'ERP');
    };
    build();
    // permission gate
    if (scope === 'erp' && page && !A.can(page)) {
      U.qs('#appContent').innerHTML = `<div class="pn"><div class="empty"><div class="e-ic"><i class="fa-solid fa-lock"></i></div><b>${tr('لا تملك صلاحية الوصول لهذه الصفحة', 'You do not have access to this page')}</b><p class="mt-2">${tr('تواصل مع مدير النظام لتعديل صلاحيات دورك.', 'Ask the system admin to update your role permissions.')}</p><a class="bt mt-2" href="dashboard">${tr('العودة للوحة التحكم', 'Back to dashboard')}</a></div></div>`;
      return new Promise(() => {});
    }
    const ctx = { user, scope, page, el: U.qs('#appContent') };
    U.onLang(() => { build(); A._render && A._render(); });
    return Promise.resolve(ctx);
  };
  /** Register the page renderer (re-runs on language change) */
  A.render = fn => { A._render = fn; fn(); };

  /* ======================================================== PAGE HEAD */
  A.head = ({ icon, title, sub, actions = '', crumbs }) => `
    <div class="ph"><div>
      ${crumbs ? `<ol class="crumbs">${crumbs.map(c => `<li>${c.href ? `<a href="${e(c.href)}">${e(c.label)}</a>` : e(c.label)}</li>`).join('')}</ol>` : ''}
      <h1><span class="ph-ic"><i class="${e(icon || 'fa-solid fa-circle')}"></i></span>${e(t(title))}</h1>${sub ? `<p>${e(t(sub))}</p>` : ''}
    </div><div class="ph-actions">${actions}</div></div>`;
  A.kpis = list => `<div class="kpis">${list.map(k => `<div class="kpi ${k.dark ? 'dark' : ''}"><span class="k-ic"><i class="${e(k.icon)}"></i></span><div><div class="k-lbl">${e(t(k.label))}</div><div class="k-val">${k.value}</div>${k.sub ? `<div class="k-sub">${k.sub}</div>` : ''}</div></div>`).join('')}</div>`;
  A.empty = (txt, icon = 'fa-regular fa-folder-open') => `<div class="empty"><div class="e-ic"><i class="${icon}"></i></div><b>${e(txt || tr('لا توجد بيانات', 'No data yet'))}</b></div>`;
  A.badge = (opt, val) => { const o = (opt || []).find(x => String(x.v) === String(val)); return o ? `<span class="bd ${o.c || 'mut'}">${e(t(o.l))}</span>` : (val ? `<span class="bd mut">${e(val)}</span>` : '—'); };
  A.progress = p => `<div class="pg-row"><div class="pg-bar flex-grow-1"><span style="width:${Math.max(0, Math.min(100, +p || 0))}%"></span></div><b>${Math.round(+p || 0)}%</b></div>`;
  A.ring = (p, size = 120) => `<div class="ring" style="--p:${+p || 0};--s:${size}px"><span>${Math.round(+p || 0)}%</span></div>`;

  /* ======================================================== COMMON OPTIONS */
  const O = (v, ar, en, c) => ({ v, l: { ar, en }, c });
  A.OPT = {
    invoice: [O('paid', 'مدفوعة', 'Paid', 'ok'), O('partial', 'مدفوعة جزئياً', 'Partially paid', 'info'), O('unpaid', 'غير مدفوعة', 'Unpaid', 'warn'), O('overdue', 'متأخرة', 'Overdue', 'bad'), O('draft', 'مسودة', 'Draft', 'mut'), O('cancelled', 'ملغاة', 'Cancelled', 'mut')],
    job: [O('active', 'قيد التنفيذ', 'In progress', 'or'), O('completed', 'منجز', 'Completed', 'ok'), O('on_hold', 'متوقف', 'On hold', 'warn'), O('planning', 'تخطيط', 'Planning', 'info'), O('cancelled', 'ملغى', 'Cancelled', 'mut')],
    task: [O('todo', 'للتنفيذ', 'To do', 'mut'), O('in_progress', 'قيد العمل', 'In progress', 'or'), O('review', 'مراجعة', 'Review', 'info'), O('done', 'منجزة', 'Done', 'ok')],
    priority: [O('low', 'منخفضة', 'Low', 'mut'), O('medium', 'متوسطة', 'Medium', 'info'), O('high', 'عالية', 'High', 'bad')],
    approval: [O('pending', 'قيد الانتظار', 'Pending', 'warn'), O('approved', 'معتمد', 'Approved', 'ok'), O('rejected', 'مرفوض', 'Rejected', 'bad')],
    request: [O('open', 'جديد', 'Open', 'bad'), O('in_progress', 'قيد المعالجة', 'In progress', 'or'), O('waiting', 'بانتظار العميل', 'Waiting client', 'info'), O('closed', 'مغلق', 'Closed', 'ok')],
    requestType: [O('change', 'طلب تعديل', 'Change request', 'info'), O('maintenance', 'صيانة', 'Maintenance', 'warn'), O('inquiry', 'استفسار', 'Inquiry', 'mut'), O('complaint', 'شكوى', 'Complaint', 'bad'), O('quote', 'طلب عرض سعر', 'Quote request', 'or')],
    active: [O('active', 'نشط', 'Active', 'ok'), O('inactive', 'غير نشط', 'Inactive', 'mut')],
    lead: [O('new', 'جديد', 'New', 'info'), O('contacted', 'تم التواصل', 'Contacted', 'or'), O('responded', 'تفاعل', 'Responded', 'ok'), O('qualified', 'مؤهل', 'Qualified', 'nv'), O('unqualified', 'غير مؤهل', 'Unqualified', 'mut')],
    stage: [O('lead', 'فرصة', 'Lead', 'mut'), O('qualified', 'مؤهلة', 'Qualified', 'info'), O('proposal', 'عرض سعر', 'Proposal', 'or'), O('negotiation', 'تفاوض', 'Negotiation', 'warn'), O('won', 'مكسوبة', 'Won', 'ok'), O('lost', 'خاسرة', 'Lost', 'bad')],
    quote: [O('draft', 'مسودة', 'Draft', 'mut'), O('sent', 'مُرسل', 'Sent', 'info'), O('negotiation', 'تفاوض', 'Negotiation', 'warn'), O('accepted', 'مقبول', 'Accepted', 'ok'), O('rejected', 'مرفوض', 'Rejected', 'bad'), O('expired', 'منتهي', 'Expired', 'mut')],
    po: [O('pending', 'بانتظار الاعتماد', 'Pending', 'warn'), O('approved', 'معتمد', 'Approved', 'info'), O('ordered', 'تم الطلب', 'Ordered', 'or'), O('partial', 'استلام جزئي', 'Partially received', 'warn'), O('received', 'مُستلم', 'Received', 'ok'), O('cancelled', 'ملغى', 'Cancelled', 'mut')],
    attend: [O('present', 'حاضر', 'Present', 'ok'), O('late', 'متأخر', 'Late', 'warn'), O('absent', 'غائب', 'Absent', 'bad'), O('leave', 'إجازة', 'On leave', 'info')],
    inquiry: [O('new', 'جديدة', 'New', 'bad'), O('read', 'مقروءة', 'Read', 'mut'), O('converted', 'تحولت لفرصة', 'Converted', 'ok'), O('archived', 'مؤرشفة', 'Archived', 'mut')],
    contract: [O('active', 'ساري', 'Active', 'ok'), O('draft', 'مسودة', 'Draft', 'mut'), O('closed', 'مغلق', 'Closed', 'info'), O('terminated', 'منتهي', 'Terminated', 'bad')],
    payroll: [O('draft', 'مسودة', 'Draft', 'mut'), O('approved', 'معتمد', 'Approved', 'info'), O('paid', 'مصروف', 'Paid', 'ok')],
    fleet: [O('available', 'متاح', 'Available', 'ok'), O('in_use', 'في الموقع', 'On site', 'or'), O('maintenance', 'صيانة', 'Maintenance', 'warn'), O('out', 'خارج الخدمة', 'Out of service', 'bad')],
    review: [O('under_review', 'قيد المراجعة', 'Under review', 'warn'), O('approved', 'معتمد', 'Approved', 'ok'), O('approved_as_noted', 'معتمد بملاحظات', 'Approved as noted', 'info'), O('rejected', 'مرفوض', 'Rejected', 'bad')],
    rfi: [O('open', 'مفتوح', 'Open', 'warn'), O('answered', 'تم الرد', 'Answered', 'ok'), O('closed', 'مغلق', 'Closed', 'mut')],
    qc: [O('pass', 'مقبول', 'Pass', 'ok'), O('fail', 'مرفوض', 'Fail', 'bad'), O('open', 'مفتوح', 'Open', 'warn'), O('closed', 'مغلق', 'Closed', 'info')],
    severity: [O('low', 'منخفضة', 'Low', 'info'), O('medium', 'متوسطة', 'Medium', 'warn'), O('high', 'عالية', 'High', 'bad')],
    meeting: [O('scheduled', 'مجدول', 'Scheduled', 'info'), O('done', 'تم', 'Done', 'ok'), O('cancelled', 'ملغى', 'Cancelled', 'mut')],
    dept: [O('management', 'الإدارة', 'Management'), O('projects', 'المشاريع', 'Projects'), O('site', 'الموقع', 'Site'), O('sales', 'المبيعات', 'Sales'), O('finance', 'المالية', 'Finance'), O('hr', 'الموارد البشرية', 'HR'), O('marketing', 'التسويق', 'Marketing'), O('fleet', 'المعدات', 'Fleet')],
    docCat: [O('contract', 'عقد', 'Contract', 'nv'), O('drawing', 'مخطط', 'Drawing', 'info'), O('submittal', 'عرض فني', 'Submittal', 'or'), O('report', 'تقرير', 'Report', 'mut'), O('certificate', 'شهادة', 'Certificate', 'ok'), O('invoice', 'فاتورة', 'Invoice', 'warn'), O('other', 'أخرى', 'Other', 'mut')]
  };
  A.rel = (coll, fn) => () => U.store.all(coll).map(r => ({ v: r.id, l: fn ? fn(r) : (t(r.title) || r.name || r.number || r.id) }));
  A.relLabel = (coll, id, fn) => { if (!id) return '—'; const r = U.store.find(coll, id); return r ? (fn ? fn(r) : (t(r.title) || r.name || r.number)) : id; };
  A.clientName = id => { const c = U.store.find('clients', id); return c ? (U.isAr() && c.nameAr ? c.nameAr : c.name) : ''; };
  A.userName = id => { const u = U.store.find('users', id); return u ? u.name : (id || '—'); };
  A.empName = id => { const x = U.store.find('employees', id); return x ? (U.isAr() ? x.name : x.nameEn || x.name) : (id || '—'); };

  /* ======================================================== IMAGES */
  A.compressImage = (file, max = 1400, q = .82) => new Promise((res, rej) => {
    if (!/^image\//.test(file.type)) {   // PDFs and other documents: no compression, size-limited
      if (file.size > 15 * 1024 * 1024) return rej(new Error('too large'));
      const r = new FileReader(); r.onload = () => res(r.result); r.onerror = rej; return r.readAsDataURL(file);
    }
    const rd = new FileReader();
    rd.onload = () => { const img = new Image(); img.onload = () => { const k = Math.min(1, max / Math.max(img.width, img.height)); const c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); ctx.drawImage(img, 0, 0, c.width, c.height); res(c.toDataURL(file.type === 'image/png' && file.size < 300000 ? 'image/png' : 'image/jpeg', q)); }; img.onerror = rej; img.src = rd.result; };
    rd.onerror = rej; rd.readAsDataURL(file);
  });
  /** Known images (seed content + media library) for the picker */
  A.knownImages = () => {
    const set = new Set();
    const walk = v => { if (!v) return; if (typeof v === 'string') { if (/\.(jpe?g|png|webp|svg)$/i.test(v) || v.startsWith('data:image')) set.add(v); } else if (Array.isArray(v)) v.forEach(walk); else if (typeof v === 'object') Object.values(v).forEach(walk); };
    ['projects', 'services', 'partners', 'certificates', 'settings', 'solar', 'gallery', 'jobs'].forEach(k => walk(U.store.get(k)));
    U.store.all('media').forEach(m => set.add(m.src));
    return Array.from(set);
  };
  A.pickImage = (multi = false) => new Promise(resolve => {
    const imgs = A.knownImages();
    const id = 'pk' + Date.now();
    const html = `<div class="modal fade" id="${id}" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-photo-film"></i>${tr('مكتبة الوسائط', 'Media library')}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><div class="d-flex gap-2 mb-3 flex-wrap"><input class="fc" style="max-width:280px" placeholder="${tr('تصفية بالاسم…', 'Filter by name…')}" id="${id}f"><label class="bt or sm"><i class="fa-solid fa-upload"></i>${tr('رفع صور', 'Upload images')}<input type="file" accept="image/*" multiple hidden id="${id}u"></label></div>
      <div class="gal-field" id="${id}g" style="grid-template-columns:repeat(auto-fill,minmax(120px,1fr))"></div></div>
      <div class="modal-footer"><span class="muted me-auto" id="${id}c"></span><button class="bt gh" data-bs-dismiss="modal">${tr('إلغاء', 'Cancel')}</button><button class="bt" id="${id}ok">${tr('اختيار', 'Select')}</button></div></div></div></div>`;
    document.body.insertAdjacentHTML('beforeend', html);
    const el = U.qs('#' + id), g = U.qs('#' + id + 'g'); const chosen = new Set();
    const draw = (f = '') => { g.innerHTML = imgs.filter(s => !f || s.toLowerCase().includes(f)).slice(0, 400).map(s => `<div class="gi ${chosen.has(s) ? 'cover' : ''}" style="background-image:url('${e(U.url(s))}');cursor:pointer;outline:${chosen.has(s) ? '3px solid var(--orange)' : 'none'}" data-s="${e(s)}" title="${e(s.startsWith('data:') ? 'upload' : s)}"></div>`).join(''); U.qs('#' + id + 'c').textContent = chosen.size ? chosen.size + ' ' + tr('محدد', 'selected') : ''; };
    draw();
    U.qs('#' + id + 'f').addEventListener('input', ev => draw(ev.target.value.toLowerCase()));
    g.addEventListener('click', ev => { const d = ev.target.closest('[data-s]'); if (!d) return; const s = d.dataset.s; if (!multi) chosen.clear(); chosen.has(s) ? chosen.delete(s) : chosen.add(s); draw(U.qs('#' + id + 'f').value.toLowerCase()); });
    U.qs('#' + id + 'u').addEventListener('change', async ev => { for (const f of ev.target.files) { try { const src = await A.compressImage(f); U.store.insert('media', { name: f.name, src, size: Math.round(src.length * .75 / 1024) + ' KB' }); imgs.unshift(src); if (!multi) chosen.clear(); chosen.add(src); } catch (x) {} } draw(); });
    const m = new bootstrap.Modal(el); let done = false;
    U.qs('#' + id + 'ok').addEventListener('click', () => { done = true; m.hide(); resolve(multi ? Array.from(chosen) : Array.from(chosen)[0] || null); });
    el.addEventListener('hidden.bs.modal', () => { el.remove(); if (!done) resolve(null); });
    m.show();
  });

  /* ======================================================== FORM BUILDER */
  const fieldLabel = f => t(f.l) + (f.req ? ' <span class="req">*</span>' : '');
  const opts = f => (typeof f.options === 'function' ? f.options() : f.options || []);
  A.fieldHTML = (f, val) => {
    const id = 'f_' + f.k.replace(/\W/g, '_');
    const v = val === undefined || val === null ? (f.def !== undefined ? (typeof f.def === 'function' ? f.def() : f.def) : '') : val;
    const col = f.col || (['textarea', 'bitext', 'gallery', 'list', 'image', 'bi'].includes(f.type) ? 12 : 6);
    let inp = '';
    switch (f.type) {
      case 'textarea': inp = `<textarea class="fc" id="${id}" name="${f.k}" rows="${f.rows || 3}">${e(v)}</textarea>`; break;
      case 'bi': inp = `<div class="bi"><div class="lng" data-l="AR"><input class="fc" name="${f.k}.ar" value="${e((v || {}).ar)}" dir="rtl"></div><div class="lng" data-l="EN"><input class="fc" name="${f.k}.en" value="${e((v || {}).en)}" dir="ltr"></div></div>`; break;
      case 'bitext': inp = `<div class="bi"><div class="lng" data-l="AR"><textarea class="fc" name="${f.k}.ar" dir="rtl" rows="${f.rows || 4}">${e((v || {}).ar)}</textarea></div><div class="lng" data-l="EN"><textarea class="fc" name="${f.k}.en" dir="ltr" rows="${f.rows || 4}">${e((v || {}).en)}</textarea></div></div>`; break;
      case 'select': case 'status': case 'relation': inp = `<select class="fc" id="${id}" name="${f.k}">${f.req ? '' : `<option value="">—</option>`}${opts(f).map(o => `<option value="${e(o.v)}" ${String(o.v) === String(v) ? 'selected' : ''}>${e(t(o.l))}</option>`).join('')}</select>`; break;
      case 'bool': inp = `<label class="sw"><input type="checkbox" name="${f.k}" ${v === true || v === 'true' || (v === '' && f.def) ? 'checked' : ''}><span class="tr"></span><span>${e(t(f.hint || f.l))}</span></label>`; break;
      case 'money': case 'number': inp = `<input class="fc" type="number" step="${f.step || 'any'}" id="${id}" name="${f.k}" value="${e(v)}" dir="ltr">`; break;
      case 'progress': inp = `<div class="d-flex align-items-center gap-3"><input type="range" class="form-range" min="0" max="100" name="${f.k}" value="${+v || 0}" oninput="this.nextElementSibling.textContent=this.value+'%'"><b class="num" style="min-width:44px">${+v || 0}%</b></div>`; break;
      case 'file':
      case 'image': inp = `<div class="img-field"><div class="prev" style="background-image:url('${e(U.url(v))}')"></div><div class="flex-grow-1"><input class="fc mb-2" name="${f.k}" value="${e(String(v).startsWith('data:') ? '' : v)}" data-data="${String(v).startsWith('data:') ? e(v) : ''}" placeholder="assets/img/…" dir="ltr"><div class="d-flex gap-2"><button type="button" class="bt sm gh" data-pick="${f.k}"><i class="fa-solid fa-photo-film"></i>${tr('من المكتبة', 'Library')}</button><label class="bt sm gh"><i class="fa-solid fa-upload"></i>${tr('رفع', 'Upload')}<input type="file" accept="${f.type === 'file' ? 'image/*,application/pdf,.doc,.docx,.xls,.xlsx,.dwg' : 'image/*'}" hidden data-up="${f.k}"></label></div></div></div>`; break;
      case 'gallery': inp = `<div class="gal-field" data-gal="${f.k}">${(v || []).map((s, i) => `<div class="gi ${i === 0 ? 'cover' : ''}" style="background-image:url('${e(U.url(s))}')" data-s="${e(s)}"><button type="button" data-rm><i class="fa-solid fa-xmark"></i></button></div>`).join('')}<div class="add" data-gadd="${f.k}" role="button" tabindex="0"><i class="fa-solid fa-plus"></i></div></div><div class="fh">${tr('أول صورة هي الغلاف. اسحب للترتيب.', 'First image is the cover. Drag to reorder.')}</div>`; break;
      case 'list': inp = `<textarea class="fc" name="${f.k}" rows="${f.rows || 4}" placeholder="${tr('عنصر في كل سطر', 'One item per line')}">${e((v || []).join('\n'))}</textarea>`; break;
      case 'bilist': inp = `<div class="bi"><div class="lng" data-l="AR"><textarea class="fc" name="${f.k}.ar" dir="rtl" rows="5">${e(((v || {}).ar || []).join('\n'))}</textarea></div><div class="lng" data-l="EN"><textarea class="fc" name="${f.k}.en" dir="ltr" rows="5">${e(((v || {}).en || []).join('\n'))}</textarea></div></div><div class="fh">${tr('عنصر في كل سطر', 'One item per line')}</div>`; break;
      case 'icon': inp = `<div class="d-flex gap-2 align-items-center"><span class="av navy" style="width:40px;height:44px"><i class="${e(v)}" data-icprev></i></span><input class="fc" name="${f.k}" value="${e(v)}" dir="ltr" placeholder="fa-solid fa-building" oninput="this.previousElementSibling.firstElementChild.className=this.value"></div>`; break;
      default: inp = `<input class="fc" type="${f.type === 'email' || f.type === 'date' || f.type === 'time' || f.type === 'tel' || f.type === 'url' || f.type === 'password' || f.type === 'color' || f.type === 'month' ? f.type : 'text'}" id="${id}" name="${f.k}" value="${e(v)}" ${['email', 'tel', 'url', 'password'].includes(f.type) || f.ltr ? 'dir="ltr"' : ''} ${f.readonly ? 'readonly' : ''}>`;
    }
    return `<div class="col-md-${col}"><div class="fg" data-k="${f.k}">${f.type === 'bool' ? '' : `<label class="fl" for="${id}">${fieldLabel(f)}</label>`}${inp}${f.help ? `<div class="fh">${e(t(f.help))}</div>` : ''}<div class="err">${tr('هذا الحقل مطلوب', 'This field is required')}</div></div></div>`;
  };
  A.bindFormWidgets = root => {
    U.qsa('[data-pick]', root).forEach(b => b.addEventListener('click', async () => { const s = await A.pickImage(false); if (!s) return; const inp = U.qs(`input[name="${b.dataset.pick}"]`, root); setImg(inp, s); }));
    U.qsa('[data-up]', root).forEach(i => i.addEventListener('change', async () => { const f = i.files[0]; if (!f) return; try { const s = await A.compressImage(f); U.store.insert('media', { name: f.name, src: s, size: Math.round(s.length * .75 / 1024) + ' KB' }); setImg(U.qs(`input[name="${i.dataset.up}"]`, root), s); } catch (x) { U.toast(tr('ملف غير صالح', 'Invalid file'), 'error'); } }));
    U.qsa('.img-field input.fc', root).forEach(inp => inp.addEventListener('input', () => { inp.dataset.data = ''; inp.closest('.img-field').querySelector('.prev').style.backgroundImage = `url('${U.url(inp.value)}')`; }));
    function setImg(inp, s) { if (s.startsWith('data:')) { inp.dataset.data = s; inp.value = ''; inp.placeholder = tr('صورة مرفوعة ✓', 'Uploaded image ✓'); } else { inp.dataset.data = ''; inp.value = s; } inp.closest('.img-field').querySelector('.prev').style.backgroundImage = `url('${U.url(s)}')`; }
    U.qsa('[data-gal]', root).forEach(g => {
      const refresh = () => U.qsa('.gi', g).forEach((x, i) => x.classList.toggle('cover', i === 0));
      g.addEventListener('click', async ev => {
        if (ev.target.closest('[data-rm]')) { ev.target.closest('.gi').remove(); refresh(); return; }
        if (ev.target.closest('[data-gadd]')) { const list = await A.pickImage(true); (list || []).forEach(s => g.querySelector('.add').insertAdjacentHTML('beforebegin', `<div class="gi" style="background-image:url('${e(U.url(s))}')" data-s="${e(s)}"><button type="button" data-rm><i class="fa-solid fa-xmark"></i></button></div>`)); refresh(); }
      });
      if (window.Sortable) Sortable.create(g, { draggable: '.gi', animation: 200, onEnd: refresh });
    });
  };
  /** Read values back from a form for a field list */
  A.readForm = (root, fields, base = {}) => {
    const out = Object.assign({}, base); let ok = true;
    fields.forEach(f => {
      if (f.virtual || f.readonly && f.type !== 'text') return;
      const g = U.qs(`.fg[data-k="${f.k}"]`, root); if (!g) return;
      let v;
      switch (f.type) {
        case 'bi': case 'bitext': v = { ar: U.qs(`[name="${f.k}.ar"]`, g).value.trim(), en: U.qs(`[name="${f.k}.en"]`, g).value.trim() }; break;
        case 'bilist': v = { ar: U.qs(`[name="${f.k}.ar"]`, g).value.split('\n').map(s => s.trim()).filter(Boolean), en: U.qs(`[name="${f.k}.en"]`, g).value.split('\n').map(s => s.trim()).filter(Boolean) }; break;
        case 'bool': v = U.qs('input', g).checked; break;
        case 'number': case 'money': case 'progress': { const raw = U.qs('input', g).value; v = raw === '' ? '' : +raw; break; }
        case 'file':
        case 'image': { const i = U.qs('input.fc', g); v = i.dataset.data || i.value.trim(); break; }
        case 'gallery': v = U.qsa('.gi', g).map(x => x.dataset.s); break;
        case 'list': v = U.qs('textarea', g).value.split('\n').map(s => s.trim()).filter(Boolean); break;
        default: { const i = U.qs('[name]', g); v = i ? i.value.trim() : ''; }
      }
      const empty = v === '' || v == null || (typeof v === 'object' && !Array.isArray(v) && !v.ar && !v.en) || (Array.isArray(v) && !v.length);
      g.classList.toggle('invalid', !!(f.req && empty)); if (f.req && empty) ok = false;
      // nested key support "a.b"
      if (f.k.includes('.')) { const ks = f.k.split('.'); let o = out; ks.slice(0, -1).forEach(k => { o[k] = Object.assign({}, o[k]); o = o[k]; }); o[ks[ks.length - 1]] = v; } else out[f.k] = v;
    });
    return ok ? out : null;
  };
  const getK = (r, k) => k.split('.').reduce((o, s) => (o == null ? o : o[s]), r);

  /** Generic modal form. Resolves with the saved values or null. */
  A.formModal = ({ title, icon, fields, record = {}, size = 'lg', saveText }) => new Promise(resolve => {
    const id = 'fm' + Date.now();
    document.body.insertAdjacentHTML('beforeend', `<div class="modal fade" id="${id}" tabindex="-1" data-bs-backdrop="static"><div class="modal-dialog modal-${size} modal-dialog-scrollable modal-dialog-centered"><form class="modal-content" novalidate>
      <div class="modal-header"><h5 class="modal-title"><i class="${e(icon || 'fa-solid fa-pen')}"></i>${e(title)}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="close"></button></div>
      <div class="modal-body"><div class="row g-0 gx-3">${fields.filter(f => !f.hideInForm).map(f => A.fieldHTML(f, getK(record, f.k))).join('')}</div></div>
      <div class="modal-footer"><button type="button" class="bt gh" data-bs-dismiss="modal">${tr('إلغاء', 'Cancel')}</button><button type="submit" class="bt or"><i class="fa-solid fa-check"></i>${e(saveText || tr('حفظ', 'Save'))}</button></div>
    </form></div></div>`);
    const el = U.qs('#' + id), m = new bootstrap.Modal(el); let result = null;
    A.bindFormWidgets(el);
    el.querySelector('form').addEventListener('submit', ev => { ev.preventDefault(); const v = A.readForm(el, fields.filter(f => !f.hideInForm), record); if (!v) { const f = U.qs('.fg.invalid .fc', el); f && f.focus(); return; } result = v; m.hide(); });
    el.addEventListener('shown.bs.modal', () => { const f = U.qs('.fc', el); f && f.focus(); });
    el.addEventListener('hidden.bs.modal', () => { el.remove(); resolve(result); });
    m.show();
  });

  /* ======================================================== CELL FORMAT */
  A.cell = (f, r) => {
    const v = getK(r, f.k);
    if (f.render) return f.render(r, v);
    switch (f.type) {
      case 'money': return v === '' || v == null ? '—' : `<span class="num text-nowrap">${U.fmt.money(v)}</span>`;
      case 'number': return v === '' || v == null ? '—' : `<span class="num">${U.fmt.num(v)}</span>`;
      case 'date': return `<span class="text-nowrap">${U.fmt.date(v)}</span>`;
      case 'status': case 'select': return f.badge === false ? e(t((opts(f).find(o => String(o.v) === String(v)) || {}).l) || v || '—') : A.badge(opts(f), v);
      case 'relation': { const o = opts(f).find(x => String(x.v) === String(v)); return o ? e(t(o.l)) : '—'; }
      case 'bool': return v ? `<span class="bd ok plain"><i class="fa-solid fa-check"></i></span>` : `<span class="bd mut plain">—</span>`;
      case 'progress': return A.progress(v);
      case 'file': return v ? `<a href="${e(U.url(v))}" target="_blank" rel="noopener" class="bd or plain"><i class="fa-solid ${/\.pdf$/i.test(v) ? 'fa-file-pdf' : 'fa-paperclip'}"></i> ${tr('فتح', 'Open')}</a>` : '—';
      case 'image': return v ? `<img class="thumb" src="${e(U.url(v))}" alt="" loading="lazy">` : '';
      case 'gallery': return `<span class="num">${(v || []).length}</span> <i class="fa-regular fa-image muted"></i>`;
      case 'bi': case 'bitext': return e(t(v));
      case 'email': return v ? `<a href="mailto:${e(v)}" class="en">${e(v)}</a>` : '—';
      case 'tel': return v ? `<a href="tel:${e(String(v).replace(/\s/g, ''))}" class="ltr">${e(v)}</a>` : '—';
      case 'url': return v ? `<a href="${e(/^https?:/.test(v) ? v : 'https://' + v)}" target="_blank" rel="noopener" class="en">${e(String(v).replace(/^https?:\/\//, '').slice(0, 30))}</a>` : '—';
      case 'icon': return `<i class="${e(v)}" style="color:var(--orange)"></i>`;
      case 'list': return (v || []).slice(0, 3).map(x => `<span class="tag">${e(x)}</span>`).join('');
      default: return v === '' || v == null ? '—' : e(v);
    }
  };
  const sortVal = (f, r) => { const v = getK(r, f.k); if (f.sortBy) return f.sortBy(r); if (typeof v === 'object' && v) return t(v); return v ?? ''; };

  /* ======================================================== CSV */
  A.csv = (name, fields, rows) => {
    const esc = s => `"${String(s ?? '').replace(/"/g, '""')}"`;
    const head = fields.map(f => esc(t(f.l))).join(',');
    const body = rows.map(r => fields.map(f => { const v = getK(r, f.k); return esc(f.csv ? f.csv(r) : typeof v === 'object' && v && !Array.isArray(v) ? t(v) : Array.isArray(v) ? v.join(' | ') : (f.type === 'status' || f.type === 'select' || f.type === 'relation') ? t((opts(f).find(o => String(o.v) === String(v)) || {}).l) || v : v); }).join(',')).join('\n');
    const blob = new Blob(['﻿' + head + '\n' + body], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name + '-' + new Date().toISOString().slice(0, 10) + '.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  };
  /** Import CSV (simple, comma separated, first row = headers matching field labels or keys) */
  A.parseCSV = text => {
    const rows = []; let row = [], cur = '', q = false;
    for (let i = 0; i < text.length; i++) { const c = text[i]; if (q) { if (c === '"' && text[i + 1] === '"') { cur += '"'; i++; } else if (c === '"') q = false; else cur += c; } else if (c === '"') q = true; else if (c === ',') { row.push(cur); cur = ''; } else if (c === '\n' || c === '\r') { if (c === '\r' && text[i + 1] === '\n') i++; row.push(cur); rows.push(row); row = []; cur = ''; } else cur += c; }
    if (cur || row.length) { row.push(cur); rows.push(row); }
    return rows.filter(r => r.some(x => x.trim()));
  };

  /* ======================================================== RESOURCE ENGINE */
  /**
   * cfg: { coll, title, icon, sub, fields[], filters[], search[], kpis(rows), defaults(), sort:{k,dir},
   *        rowLink(r), actions[{icon,title,run(r),show(r)}], toolbar(html), create:false, edit:false, del:false,
   *        scopeFilter(r) (pre-filter, e.g. per client), onSave(rec,isNew), afterRender(), pageSize, modalSize,
   *        headActions(html), importable }
   */
  A.resource = function (cfg) {
    const root = U.qs('#appContent');
    const st = { q: U.param('q') || '', f: {}, sort: cfg.sort || null, page: 1, per: cfg.pageSize || 25, sel: new Set() };
    const can = { create: cfg.create !== false, edit: cfg.edit !== false, del: cfg.del !== false };
    const listFields = cfg.fields.filter(f => f.list !== false && !f.hideInList);
    const all = () => U.store.all(cfg.coll).filter(cfg.scopeFilter || (() => true));

    function filtered() {
      let rows = all();
      const q = st.q.trim().toLowerCase();
      if (q) { const keys = cfg.search || listFields.map(f => f.k); rows = rows.filter(r => keys.some(k => { const v = getK(r, k); return String(typeof v === 'object' && v ? (v.ar || '') + ' ' + (v.en || '') : v ?? '').toLowerCase().includes(q); })); }
      Object.entries(st.f).forEach(([k, v]) => { if (v === '' || v == null) return; const fl = (cfg.filters || []).find(x => x.k === k); rows = rows.filter(r => (fl && fl.test ? fl.test(r, v) : String(getK(r, k)) === String(v))); });
      if (st.sort) { const f = cfg.fields.find(x => x.k === st.sort.k) || { k: st.sort.k }; const dir = st.sort.dir === 'asc' ? 1 : -1; rows = rows.slice().sort((a, b) => { const x = sortVal(f, a), y = sortVal(f, b); return (typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), U.lang(), { numeric: true })) * dir; }); }
      return rows;
    }

    function frame() {
      root.innerHTML = A.head({ icon: cfg.icon, title: cfg.title, sub: cfg.sub, actions: `${cfg.headActions || ''}
          ${cfg.importable ? `<label class="bt gh"><i class="fa-solid fa-file-import"></i><span>${tr('استيراد CSV', 'Import CSV')}</span><input type="file" accept=".csv" hidden id="rsImport"></label>` : ''}
          <button class="bt gh" id="rsExport"><i class="fa-solid fa-file-csv"></i><span>${tr('تصدير', 'Export')}</span></button>
          ${can.create ? `<button class="bt or" id="rsAdd"><i class="fa-solid fa-plus"></i><span>${e(t(cfg.addText) || tr('إضافة', 'Add new'))}</span></button>` : ''}` }) +
        `<div id="rsKpis"></div>${cfg.before || ''}
        <div class="pn"><div class="tlb">
          <div class="srch"><i class="fa-solid fa-magnifying-glass"></i><input class="fc" id="rsQ" type="search" value="${e(st.q)}" placeholder="${tr('بحث…', 'Search…')}"></div>
          ${(cfg.filters || []).map(fl => `<select class="fc sel" data-fl="${fl.k}"><option value="">${e(t(fl.l))}: ${tr('الكل', 'All')}</option>${(typeof fl.options === 'function' ? fl.options() : fl.options).map(o => `<option value="${e(o.v)}">${e(t(o.l))}</option>`).join('')}</select>`).join('')}
          ${cfg.toolbar || ''}<span class="spacer"></span>
          <div class="bulk" id="rsBulk"><span id="rsSelN"></span>${can.del ? `<button class="bt sm dg" id="rsBulkDel"><i class="fa-solid fa-trash"></i>${tr('حذف', 'Delete')}</button>` : ''}<button class="bt sm gh" id="rsBulkCsv"><i class="fa-solid fa-file-csv"></i></button></div>
          <span class="muted" id="rsCount" style="font-size:.8rem"></span>
        </div><div class="tw" id="rsTable"></div><div class="pager" id="rsPager"></div></div>${cfg.after || ''}`;
      U.qs('#rsQ').addEventListener('input', ev => { st.q = ev.target.value; st.page = 1; draw(); });
      U.qsa('[data-fl]').forEach(s => { if (st.f[s.dataset.fl]) s.value = st.f[s.dataset.fl]; s.addEventListener('change', () => { st.f[s.dataset.fl] = s.value; st.page = 1; draw(); }); });
      U.qs('#rsExport').addEventListener('click', () => A.csv(cfg.coll, cfg.fields.filter(f => !['gallery', 'image', 'file', 'password'].includes(f.type)), filtered()));
      can.create && U.qs('#rsAdd').addEventListener('click', () => edit(null));
      const imp = U.qs('#rsImport'); imp && imp.addEventListener('change', importCsv);
      const bd = U.qs('#rsBulkDel'); bd && bd.addEventListener('click', async () => { if (!(await U.confirm(tr('حذف العناصر المحددة؟', 'Delete selected items?'), st.sel.size + ' ' + tr('عنصر', 'items')))) return; const ids = new Set(st.sel); U.store.set(cfg.coll, U.store.all(cfg.coll).filter(r => !ids.has(String(r.id)))); st.sel.clear(); U.toast(tr('تم الحذف', 'Deleted')); draw(); });
      U.qs('#rsBulkCsv').addEventListener('click', () => A.csv(cfg.coll, cfg.fields, filtered().filter(r => st.sel.has(String(r.id)))));
      draw();
    }

    function draw() {
      const rows = filtered();
      if (cfg.kpis) U.qs('#rsKpis').innerHTML = A.kpis(cfg.kpis(all(), rows));
      const pages = Math.max(1, Math.ceil(rows.length / st.per)); st.page = Math.min(st.page, pages);
      const slice = rows.slice((st.page - 1) * st.per, st.page * st.per);
      U.qs('#rsCount').textContent = `${U.fmt.num(rows.length)} ${tr('سجل', 'records')}`;
      const anyAct = can.edit || can.del || (cfg.actions || []).length;
      U.qs('#rsTable').innerHTML = !rows.length ? A.empty(st.q || Object.values(st.f).some(Boolean) ? tr('لا نتائج مطابقة', 'No matching results') : tr('لا توجد سجلات بعد', 'No records yet'), cfg.icon) : `
        <table class="tbl"><thead><tr>${can.del ? `<th class="ck"><input type="checkbox" class="cbx" id="rsAll" aria-label="select all"></th>` : ''}
          ${listFields.map(f => `<th class="${f.sortable === false ? '' : 'sortable'} ${st.sort && st.sort.k === f.k ? 'sorted' : ''} ${f.type === 'money' || f.type === 'number' ? 'n' : ''}" data-sort="${f.k}">${e(t(f.l))}${f.sortable === false ? '' : `<i class="fa-solid ${st.sort && st.sort.k === f.k ? (st.sort.dir === 'asc' ? 'fa-arrow-up-short-wide' : 'fa-arrow-down-wide-short') : 'fa-sort'} si"></i>`}</th>`).join('')}
          ${anyAct ? '<th class="act"></th>' : ''}</tr></thead>
        <tbody>${slice.map(r => `<tr data-id="${e(r.id)}" class="${st.sel.has(String(r.id)) ? 'sel' : ''}">${can.del ? `<td class="ck"><input type="checkbox" class="cbx" data-ck="${e(r.id)}" ${st.sel.has(String(r.id)) ? 'checked' : ''} aria-label="select"></td>` : ''}
          ${listFields.map((f, i) => `<td class="${f.type === 'money' || f.type === 'number' ? 'n' : ''}">${i === 0 && (cfg.rowLink || can.edit) && !f.render ? `<a href="${cfg.rowLink ? e(cfg.rowLink(r)) : '#'}" class="tt" ${cfg.rowLink ? '' : `data-edit="${e(r.id)}"`}>${A.cell(f, r)}</a>` : A.cell(f, r)}</td>`).join('')}
          ${anyAct ? `<td class="act">${(cfg.actions || []).filter(a => !a.show || a.show(r)).map(a => `<button class="ia" data-act="${cfg.actions.indexOf(a)}" data-id="${e(r.id)}" title="${e(t(a.title))}"><i class="${e(a.icon)}"></i></button>`).join('')}
            ${can.edit ? `<button class="ia" data-edit="${e(r.id)}" title="${tr('تعديل', 'Edit')}"><i class="fa-solid fa-pen"></i></button>` : ''}
            ${can.del ? `<button class="ia del" data-del="${e(r.id)}" title="${tr('حذف', 'Delete')}"><i class="fa-regular fa-trash-can"></i></button>` : ''}</td>` : ''}</tr>`).join('')}</tbody></table>`;
      // pager
      const pg = []; for (let i = 1; i <= pages; i++) if (i === 1 || i === pages || Math.abs(i - st.page) <= 1) pg.push(i); else if (pg[pg.length - 1] !== '…') pg.push('…');
      U.qs('#rsPager').innerHTML = rows.length > st.per ? `<span>${tr('عرض', 'Showing')} ${U.fmt.num((st.page - 1) * st.per + 1)}–${U.fmt.num(Math.min(rows.length, st.page * st.per))} ${tr('من', 'of')} ${U.fmt.num(rows.length)}</span>
        <div class="pg"><button data-pg="${st.page - 1}" ${st.page === 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-right"></i></button>${pg.map(p => p === '…' ? '<button disabled>…</button>' : `<button data-pg="${p}" class="${p === st.page ? 'on' : ''}">${p}</button>`).join('')}<button data-pg="${st.page + 1}" ${st.page === pages ? 'disabled' : ''}><i class="fa-solid fa-chevron-left"></i></button></div>
        <select class="fc" style="width:auto;height:32px" id="rsPer">${[10, 25, 50, 100].map(n => `<option ${n === st.per ? 'selected' : ''}>${n}</option>`).join('')}</select>` : '';
      bindTable();
      updBulk();
      cfg.afterRender && cfg.afterRender(rows);
    }

    function updBulk() { const b = U.qs('#rsBulk'); if (!b) return; b.classList.toggle('show', st.sel.size > 0); U.qs('#rsSelN').textContent = st.sel.size + ' ' + tr('محدد', 'selected'); }
    function bindTable() {
      U.qsa('#rsTable [data-sort]').forEach(th => th.addEventListener('click', () => { const k = th.dataset.sort; const f = cfg.fields.find(x => x.k === k); if (f && f.sortable === false) return; st.sort = st.sort && st.sort.k === k ? { k, dir: st.sort.dir === 'asc' ? 'desc' : 'asc' } : { k, dir: 'asc' }; draw(); }));
      U.qsa('#rsTable [data-edit]').forEach(b => b.addEventListener('click', ev => { ev.preventDefault(); edit(U.store.find(cfg.coll, b.dataset.edit)); }));
      U.qsa('#rsTable [data-del]').forEach(b => b.addEventListener('click', async () => { const r = U.store.find(cfg.coll, b.dataset.del); if (!(await U.confirm(tr('تأكيد الحذف', 'Confirm delete'), tr('لا يمكن التراجع عن هذا الإجراء.', 'This cannot be undone.')))) return; U.store.remove(cfg.coll, r.id); cfg.onDelete && cfg.onDelete(r); U.toast(tr('تم الحذف', 'Deleted')); draw(); }));
      U.qsa('#rsTable [data-act]').forEach(b => b.addEventListener('click', () => { const a = cfg.actions[+b.dataset.act]; const r = U.store.find(cfg.coll, b.dataset.id); Promise.resolve(a.run(r)).then(() => draw()); }));
      U.qsa('#rsTable [data-ck]').forEach(c => c.addEventListener('change', () => { c.checked ? st.sel.add(c.dataset.ck) : st.sel.delete(c.dataset.ck); c.closest('tr').classList.toggle('sel', c.checked); updBulk(); }));
      const all = U.qs('#rsAll'); all && all.addEventListener('change', () => { U.qsa('#rsTable [data-ck]').forEach(c => { c.checked = all.checked; all.checked ? st.sel.add(c.dataset.ck) : st.sel.delete(c.dataset.ck); c.closest('tr').classList.toggle('sel', all.checked); }); updBulk(); });
      U.qsa('#rsPager [data-pg]').forEach(b => b.addEventListener('click', () => { st.page = +b.dataset.pg; draw(); U.qs('#rsTable').scrollIntoView({ block: 'nearest' }); }));
      const per = U.qs('#rsPer'); per && per.addEventListener('change', () => { st.per = +per.value; st.page = 1; draw(); });
    }

    async function edit(rec) {
      const isNew = !rec;
      const base = isNew ? (cfg.defaults ? cfg.defaults() : {}) : rec;
      const v = await A.formModal({ title: isNew ? (t(cfg.addText) || tr('إضافة', 'Add')) + ' — ' + t(cfg.title) : tr('تعديل', 'Edit') + ' — ' + (t(base.title) || base.name || base.number || ''), icon: cfg.icon, fields: cfg.fields.filter(f => !f.computed), record: base, size: cfg.modalSize || 'lg' });
      if (!v) return;
      const saved = isNew ? U.store.insert(cfg.coll, v) : U.store.update(cfg.coll, rec.id, v);
      if (!saved) return;   // the server rejected it (message already shown) — keep the page intact
      cfg.onSave && cfg.onSave(saved, isNew);
      U.toast(isNew ? tr('تمت الإضافة', 'Created') : tr('تم الحفظ', 'Saved'));
      draw();
    }
    A.editRecord = edit;

    function importCsv(ev) {
      const file = ev.target.files[0]; if (!file) return;
      const rd = new FileReader();
      rd.onload = () => {
        const rows = A.parseCSV(String(rd.result).replace(/^﻿/, '')); if (rows.length < 2) return U.toast(tr('الملف فارغ', 'Empty file'), 'error');
        const head = rows[0].map(h => h.trim());
        const map = head.map(h => cfg.fields.find(f => f.k === h || t(f.l, 'ar') === h || t(f.l, 'en') === h));
        const recs = rows.slice(1).map(r => { const o = cfg.defaults ? cfg.defaults() : {}; map.forEach((f, i) => { if (!f) return; let v = r[i]; if (f.type === 'number' || f.type === 'money') v = +v || 0; if (f.type === 'bi' || f.type === 'bitext') v = { ar: v, en: v }; if ((f.type === 'status' || f.type === 'select') && v) { const o2 = opts(f).find(x => x.v === v || t(x.l, 'ar') === v || t(x.l, 'en') === v); v = o2 ? o2.v : v; } o[f.k] = v; }); return o; });
        const cur = U.store.all(cfg.coll); recs.forEach(r => cur.unshift(Object.assign({ id: U.uid(), createdAt: new Date().toISOString() }, r))); U.store.set(cfg.coll, cur);
        U.toast(tr('تم استيراد ', 'Imported ') + recs.length); draw(); ev.target.value = '';
      };
      rd.readAsText(file, 'utf-8');
    }

    frame();
    return { draw, edit, state: st };
  };

  /* ======================================================== CHARTS */
  A.chart = (canvas, cfg) => {
    if (!window.Chart || !canvas) return null;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#737A8A';
    Chart.defaults.borderColor = 'rgba(11,23,54,.07)';
    const prev = Chart.getChart(canvas); prev && prev.destroy();
    cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', rtl: U.isAr(), labels: { usePointStyle: true, boxWidth: 8, padding: 16 } }, tooltip: { rtl: U.isAr(), backgroundColor: '#0B1736', padding: 10, cornerRadius: 6, titleFont: { weight: '700' } } } }, cfg.options || {});
    return new Chart(canvas, cfg);
  };
  A.PALETTE = ['#0B1736', '#F7941D', '#5B6B8C', '#FFC680', '#1C2E5C', '#B9650A', '#A9B3C7'];

  /* ======================================================== LOGIN helper */
  A.login = ({ scope, coll, next }) => {
    const form = U.qs('#loginForm');
    U.qsa('[data-demo]').forEach(b => b.addEventListener('click', () => { U.qs('#lEmail').value = b.dataset.demo; U.qs('#lPass').value = b.dataset.pass; }));
    const eye0 = U.qs('#lEye'); eye0 && eye0.addEventListener('click', () => { const p = U.qs('#lPass'); p.type = p.type === 'password' ? 'text' : 'password'; eye0.firstElementChild.className = p.type === 'password' ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash'; });
    // credentials are verified by Laravel (form POST + @csrf); nothing to do client-side
  };
})(window.UPC);
