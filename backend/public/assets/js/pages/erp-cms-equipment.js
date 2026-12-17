/* ERP — CMS: public equipment fleet list (store 'equipment') */
UPC.app.boot({ title: { ar: 'أسطول المعدات (عرض)', en: 'Equipment (public)' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr;
  const L = (ar, en) => ({ ar, en });
  const r = A.resource({
    coll: 'equipment', icon: 'fa-solid fa-truck-monster',
    title: L('أسطول المعدات (عرض الموقع)', 'Equipment fleet (website)'), sub: L('قائمة المعدات المعروضة للعملاء في صفحة الاعتمادات. لإدارة الحالة والصيانة الفعلية استخدم صفحة "المعدات والمركبات".', 'Equipment list shown to clients on the credentials page. For real status & maintenance use "Fleet & equipment".'),
    addText: L('معدة جديدة', 'New item'), pageSize: 50,
    headActions: `<a class="bt gh" href="fleet"><i class="fa-solid fa-truck-field"></i><span>${tr('إدارة الأسطول', 'Fleet management')}</span></a><button class="bt gh" id="ordBtn"><i class="fa-solid fa-arrow-down-short-wide"></i><span>${tr('الترتيب', 'Order')}</span></button>`,
    search: ['name', 'qty'],
    defaults: () => ({ icon: 'fa-solid fa-truck', qty: '1' }),
    fields: [
      { k: 'name', l: L('المعدة', 'Equipment'), type: 'bi', req: true, render: x => `<div class="cell-main"><span class="av navy" style="width:36px;height:40px"><i class="${e(x.icon)}"></i></span><b>${e(t(x.name))}</b></div>` },
      { k: 'qty', l: L('الكمية (مملوكة / مستأجرة)', 'Qty (owned / leased)'), req: true, ltr: true, help: L('رقم، أو نص مثل "As required"', 'A number, or text like "As required"') },
      { k: 'icon', l: L('الأيقونة', 'Icon'), type: 'icon', help: C.ICON_HELP }
    ],
    onSave: () => C.savedLater('credentials')
  });
  U.qs('#ordBtn').addEventListener('click', () => C.orderModal('equipment', x => t(x.name) + ' — ' + x.qty, null, () => r.draw()));
}));
