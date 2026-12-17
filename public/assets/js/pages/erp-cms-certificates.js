/* ERP — CMS: certificates (store 'certificates') */
UPC.app.boot({ title: { ar: 'الشهادات', en: 'Certificates' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr;
  const L = (ar, en) => ({ ar, en });
  const r = A.resource({
    coll: 'certificates', icon: 'fa-solid fa-certificate',
    title: L('الشهادات والاعتمادات', 'Certificates & accreditations'), sub: L('تظهر في قسم الاعتمادات بالرئيسية وصفحة الاعتمادات. الشهادات التي يبدأ رمزها بـ ISO تظهر كأختام دائرية.', 'Shown in the home credentials section and credentials page. Codes starting with ISO are shown as round seals.'),
    addText: L('شهادة جديدة', 'New certificate'),
    headActions: `<button class="bt gh" id="ordBtn"><i class="fa-solid fa-arrow-down-short-wide"></i><span>${tr('الترتيب', 'Order')}</span></button>`,
    search: ['title', 'code', 'issuer'],
    fields: [
      { k: 'title', l: L('اسم الشهادة', 'Title'), type: 'bi', req: true, render: c => `<div class="cell-main"><img class="thumb" src="${e(U.url(c.image))}" alt="" style="object-position:top"><div><b>${e(t(c.title))}</b><small class="en">${e(c.id)}</small></div></div>` },
      { k: 'id', l: L('المعرّف', 'Key'), ltr: true, hideInList: true },
      { k: 'code', l: L('الرقم / الرمز', 'Number / code'), req: true, ltr: true, render: c => `<b class="en">${e(c.code)}</b>` },
      { k: 'issuer', l: L('جهة الإصدار', 'Issuer'), type: 'bi' },
      { k: 'image', l: L('صورة الشهادة', 'Certificate image'), type: 'image', req: true, hideInList: true }
    ],
    actions: [{ icon: 'fa-solid fa-magnifying-glass-plus', title: L('عرض الصورة', 'View image'), run: c => window.open(U.url(c.image), '_blank') }],
    onSave: () => C.savedLater('credentials')
  });
  U.qs('#ordBtn').addEventListener('click', () => C.orderModal('certificates', c => t(c.title) + ' — ' + c.code, c => c.image, () => r.draw()));
}));
