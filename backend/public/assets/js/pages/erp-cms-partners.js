/* ERP — CMS: clients & partners logos (store 'partners') */
UPC.app.boot({ title: { ar: 'العملاء والشركاء', en: 'Clients & partners' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const img = p => p.logo; img.contain = true;
  const r = A.resource({
    coll: 'partners', icon: 'fa-solid fa-handshake',
    title: L('العملاء والشركاء', 'Clients & partners'), sub: L('شعارات العملاء في شريط الرئيسية وصفحة العملاء. يُفضّل شعار PNG بخلفية شفافة أو بيضاء.', 'Client logos in the homepage strip and clients page. Prefer PNG logos on transparent or white backgrounds.'),
    addText: L('شريك جديد', 'New partner'),
    headActions: `<button class="bt gh" id="ordBtn"><i class="fa-solid fa-arrow-down-short-wide"></i><span>${tr('الترتيب', 'Order')}</span></button>`,
    search: ['name'], pageSize: 50,
    fields: [
      { k: 'name', l: L('الاسم', 'Name'), req: true, render: p => `<div class="cell-main"><span style="width:90px;height:48px;border:1px solid var(--line-n);border-radius:6px;background:#fff url('${e(U.url(p.logo))}') center/contain no-repeat;flex-shrink:0"></span><b>${e(p.name)}</b></div>` },
      { k: 'logo', l: L('الشعار', 'Logo'), type: 'image', req: true, hideInList: true },
      { k: 'url', l: L('الموقع الإلكتروني (اختياري)', 'Website (optional)'), type: 'url' }
    ],
    after: `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-eye"></i>${tr('معاينة كما تظهر على الموقع', 'Preview as on the website')}</h3></div><div class="pn-b"><div class="logo-grid" id="logoGrid"></div></div></div>`,
    afterRender: () => { U.qs('#logoGrid').innerHTML = S.all('partners').map(p => `<div><img src="${e(U.url(p.logo))}" alt="" loading="lazy"><small>${e(p.name)}</small></div>`).join(''); },
    onSave: () => C.savedLater('clients')
  });
  U.qs('#ordBtn').addEventListener('click', () => C.orderModal('partners', p => p.name, img, () => r.draw()));
}));
