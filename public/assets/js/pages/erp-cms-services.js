/* ERP — CMS: services (store 'services') */
UPC.app.boot({ title: { ar: 'الخدمات', en: 'Services' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const r = A.resource({
    coll: 'services', icon: 'fa-solid fa-gears',
    title: L('الخدمات', 'Services'), sub: L('قائمة الخدمات في الصفحة الرئيسية وصفحة الخدمات — الترتيب هنا هو ترتيب العرض.', 'Services list on the homepage and services page — the order here is the display order.'),
    addText: L('خدمة جديدة', 'New service'),
    headActions: `<button class="bt gh" id="ordBtn"><i class="fa-solid fa-arrow-down-short-wide"></i><span>${tr('الترتيب', 'Order')}</span></button>`,
    search: ['id', 'title', 'text'],
    defaults: () => ({ icon: 'fa-solid fa-gears', items: { ar: [], en: [] } }),
    fields: [
      { k: 'title', l: L('اسم الخدمة', 'Service'), type: 'bi', req: true, render: v => `<div class="cell-main"><span class="av navy" style="width:40px;height:46px"><i class="${e(v.icon)}"></i></span><div><b>${e(t(v.title))}</b><small class="en">${e(v.id)}</small></div></div>` },
      { k: 'id', l: L('المعرّف (رابط القسم)', 'Anchor id'), req: true, ltr: true, hideInList: true, help: L('يُستخدم في الرابط services#id', 'Used in services#id') },
      { k: 'icon', l: L('الأيقونة', 'Icon'), type: 'icon', hideInList: true, help: C.ICON_HELP },
      { k: 'text', l: L('الوصف المختصر', 'Short description'), type: 'bitext', rows: 3, render: v => `<span class="d-inline-block" style="max-width:420px">${e(t(v.text))}</span>` },
      { k: 'image', l: L('الصورة', 'Image'), type: 'image' },
      { k: 'items', l: L('البنود التفصيلية', 'Detail items'), type: 'bilist', render: v => `<span class="num">${(U.t(v.items) || []).length}</span>` }
    ],
    actions: [{ icon: 'fa-solid fa-arrow-up-right-from-square', title: L('عرض على الموقع', 'View on website'), run: v => window.open('../services#' + encodeURIComponent(v.id), '_blank') }],
    onSave: v => C.savedLater('services#' + encodeURIComponent(v.id))
  });
  U.qs('#ordBtn').addEventListener('click', () => C.orderModal('services', v => t(v.title), v => v.image, () => r.draw()));
}));
