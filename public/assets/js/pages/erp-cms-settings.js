/* ERP — CMS: website identity & settings (writes to store 'settings') */
UPC.app.boot({ title: { ar: 'الهوية والإعدادات', en: 'Identity & settings' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr;
  const L = (ar, en) => ({ ar, en });
  const tabs = [
    { id: 'identity', icon: 'fa-solid fa-id-card', l: L('الهوية', 'Identity'), fields: [
      { k: 'name', l: L('اسم الشركة', 'Company name'), type: 'bi', req: true, col: 12 },
      { k: 'short', l: L('الاسم المختصر', 'Short name'), ltr: true },
      { k: 'founded', l: L('سنة التأسيس', 'Founded'), ltr: true },
      { k: 'tagline', l: L('الشعار التعريفي', 'Tagline'), type: 'bi', col: 12 },
      { k: 'about', l: L('نبذة عن الشركة', 'About text'), type: 'bitext', rows: 5 },
      { k: 'vision', l: L('الرؤية', 'Vision'), type: 'bi', col: 12 },
      { k: 'mission', l: L('الرسالة', 'Mission'), type: 'bi', col: 12 }
    ] },
    { id: 'contact', icon: 'fa-solid fa-address-card', l: L('بيانات التواصل', 'Contact'), fields: [
      { k: 'phone', l: L('الهاتف', 'Phone'), type: 'tel', req: true },
      { k: 'whatsapp', l: L('واتساب (أرقام فقط مع رمز الدولة)', 'WhatsApp (digits with country code)'), ltr: true },
      { k: 'email', l: L('البريد الرئيسي', 'Main email'), type: 'email', req: true },
      { k: 'email2', l: L('بريد إضافي', 'Secondary email'), type: 'email' },
      { k: 'website', l: L('الموقع', 'Website'), ltr: true },
      { k: 'shortAddress', l: L('العنوان المختصر', 'Short address'), ltr: true },
      { k: 'address', l: L('العنوان', 'Address'), type: 'bi', col: 12 },
      { k: 'crNumber', l: L('الرقم الوطني الموحد / السجل', 'Unified No. / CR'), ltr: true },
      { k: 'chamberNo', l: L('رقم عضوية الغرفة', 'Chamber membership No.'), ltr: true },
      { k: 'license', l: L('رقم الرخصة', 'License No.'), ltr: true },
      { k: 'mapEmbed', l: L('رابط خريطة Google (embed)', 'Google Maps embed URL'), type: 'url', col: 12 }
    ] },
    { id: 'social', icon: 'fa-solid fa-share-nodes', l: L('التواصل الاجتماعي', 'Social'), fields: [
      { k: 'social.linkedin', l: L('لينكدإن', 'LinkedIn'), type: 'url' },
      { k: 'social.x', l: L('إكس (تويتر)', 'X (Twitter)'), type: 'url' },
      { k: 'social.instagram', l: L('إنستغرام', 'Instagram'), type: 'url' },
      { k: 'social.facebook', l: L('فيسبوك', 'Facebook'), type: 'url' },
      { k: 'social.youtube', l: L('يوتيوب', 'YouTube'), type: 'url', help: L('اترك الحقل فارغاً لإخفاء الأيقونة من الموقع', 'Leave empty to hide the icon on the website') }
    ] },
    { id: 'seo', icon: 'fa-solid fa-magnifying-glass-chart', l: L('محركات البحث SEO', 'SEO'), fields: [
      { k: 'seo.title', l: L('عنوان الصفحة', 'Page title'), type: 'bi', col: 12 },
      { k: 'seo.description', l: L('الوصف', 'Meta description'), type: 'bitext', rows: 3 }
    ] }
  ];
  const cur = (A._cmsTab = A._cmsTab || 'identity');
  const s = U.store.get('settings') || {};

  ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-sliders', title: L('الهوية والإعدادات', 'Identity & settings'), sub: L('بيانات الشركة التي تظهر في رأس وتذييل كل صفحات الموقع ونماذج التواصل.', 'Company data shown in the header, footer and contact sections of every website page.'),
    actions: `<a class="bt gh" href="../" target="_blank"><i class="fa-solid fa-globe"></i>${tr('معاينة الموقع', 'Preview website')}</a><button class="bt or" id="saveAll"><i class="fa-solid fa-check"></i>${tr('حفظ كل التغييرات', 'Save all changes')}</button>` }) + `
    <div class="tabs-line" role="tablist">${tabs.map(x => `<button class="${String(x.id) === String(cur) ? 'on' : ''}" data-tab="${x.id}" role="tab"><i class="${x.icon} me-1"></i> ${e(t(x.l))}</button>`).join('')}<button class="${cur === 'badges' ? 'on' : ''}" data-tab="badges"><i class="fa-solid fa-award me-1"></i> ${tr('شارات الرأس', 'Header badges')}</button><button class="${cur === 'danger' ? 'on' : ''}" data-tab="danger"><i class="fa-solid fa-rotate-left me-1"></i> ${tr('استعادة الافتراضي', 'Restore defaults')}</button></div>
    <form id="setForm" novalidate>${tabs.map(x => `<div class="pn mb-3" data-pane="${x.id}" ${String(x.id) === String(cur) ? '' : 'hidden'}><div class="pn-b"><div class="row gx-3">${x.fields.map(f => A.fieldHTML(f, f.k.split('.').reduce((o, k) => (o == null ? o : o[k]), s))).join('')}</div></div></div>`).join('')}</form>
    <div data-pane="badges" ${cur === 'badges' ? '' : 'hidden'}><div id="badges"></div><p class="cms-hint mt-3">${tr('تظهر الشارات في رأس الموقع على الشاشات الكبيرة (≥ 1680px) وفي بطاقة الرؤية بالصفحة الرئيسية.', 'Badges appear in the website header on large screens (≥ 1680px) and in the home vision card.')}</p></div>
    <div data-pane="danger" ${cur === 'danger' ? '' : 'hidden'}><div class="pn"><div class="pn-b">
      <h3 style="font-size:1.05rem"><i class="fa-solid fa-triangle-exclamation" style="color:var(--bad)"></i> ${tr('استعادة محتوى الموقع الافتراضي', 'Restore default website content')}</h3>
      <p class="muted">${tr('سيتم حذف كل تعديلات المحتوى (الإعدادات، المشاريع، الخدمات، الشركاء، الشهادات، السجل، المعدات، محتوى الرئيسية) والعودة لمحتوى البروشور الأصلي. لا يؤثر ذلك على بيانات ERP و CRM.', 'All content edits (settings, projects, services, partners, certificates, records, equipment, homepage content) will be removed and the original brochure content restored. ERP and CRM data are not affected.')}</p>
      <button class="bt dg" id="resetSite"><i class="fa-solid fa-rotate-left"></i>${tr('استعادة الافتراضي', 'Restore defaults')}</button></div></div></div>`;

  U.qsa('[data-tab]').forEach(b => b.addEventListener('click', () => {
    A._cmsTab = b.dataset.tab;
    U.qsa('[data-tab]').forEach(x => x.classList.toggle('on', x === b));
    U.qsa('[data-pane]').forEach(p => (p.hidden = p.dataset.pane !== b.dataset.tab));
  }));
  A.bindFormWidgets(ctx.el);

  U.qs('#saveAll').addEventListener('click', () => {
    const form = U.qs('#setForm'); const all = tabs.flatMap(x => x.fields);
    const v = A.readForm(form, all, {});
    if (!v) {
      const bad = U.qs('.fg.invalid', form); const pane = bad && bad.closest('[data-pane]');
      if (pane) U.qs(`[data-tab="${pane.dataset.pane}"]`).click();
      U.toast(tr('أكمل الحقول المطلوبة', 'Complete the required fields'), 'error'); return;
    }
    C.saveSettings(v); C.saved('./');
  });

  C.listEditor(U.qs('#badges'), {
    title: L('شارات الرأس', 'Header badges'), icon: 'fa-solid fa-award', href: './',
    get: () => (U.store.get('settings') || {}).badges || [],
    set: items => C.saveSettings({ badges: items }),
    defaults: () => ({ icon: 'fa-solid fa-certificate', text: '' }),
    fields: [{ k: 'icon', l: L('الأيقونة', 'Icon'), type: 'icon', help: C.ICON_HELP }, { k: 'text', l: L('النص', 'Text'), req: true }],
    summary: it => `<b><i class="${e(it.icon)}" style="color:var(--orange)"></i> ${e(it.text)}</b>`
  });

  U.qs('#resetSite').addEventListener('click', async () => {
    if (!(await U.confirm(tr('استعادة المحتوى الافتراضي؟', 'Restore default content?'), tr('لا يمكن التراجع عن هذا الإجراء.', 'This cannot be undone.'), { confirmButtonText: tr('نعم، استعادة', 'Yes, restore') }))) return;
    const creds = U.reauth('RESET'); if (!creds) return; const r = U.api('POST', 'erp/system/reset-site', creds); if (!r.ok) return U.apiFail(r);
    C.SITE_KEYS.forEach(k => U.store.reload(k));
    U.toast(tr('تمت استعادة المحتوى الافتراضي', 'Default content restored'));
    A._render();
  });
}));
