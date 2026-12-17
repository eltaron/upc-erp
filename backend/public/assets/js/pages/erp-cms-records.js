/* ERP — CMS: track record tables (store 'records') */
UPC.app.boot({ title: { ar: 'سجل الإنجازات', en: 'Track record' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr;
  const L = (ar, en) => ({ ar, en });
  const TYPES = [{ v: 'completed', l: L('مشاريع منجزة', 'Completed'), c: 'ok' }, { v: 'progress', l: L('أعمال قيد التنفيذ', 'In progress'), c: 'or' }, { v: 'leadership', l: L('خبرة الفريق القيادي', 'Leadership record'), c: 'nv' }];
  A.resource({
    coll: 'records', icon: 'fa-solid fa-table-list',
    title: L('سجل الإنجازات', 'Track record'), sub: L('جداول المشاريع المنجزة والجارية وخبرة الفريق القيادي في صفحة الاعتمادات.', 'Completed, in-progress and leadership tables on the credentials page.'),
    addText: L('سطر جديد', 'New row'),
    search: ['project', 'client', 'location', 'scope'],
    defaults: () => ({ type: 'completed', year: String(new Date().getFullYear()) }),
    fields: [
      { k: 'project', l: L('المشروع', 'Project'), type: 'bi', req: true },
      { k: 'type', l: L('الجدول', 'Table'), type: 'status', options: TYPES, req: true },
      { k: 'client', l: L('العميل', 'Client'), req: true, render: x => `<span class="en">${e(t(x.client))}</span>` },
      { k: 'location', l: L('الموقع', 'Location'), type: 'bi' },
      { k: 'scope', l: L('نطاق العمل', 'Scope of work'), type: 'bi', col: 12, render: x => `<span class="d-inline-block" style="max-width:360px">${e(t(x.scope))}</span>` },
      { k: 'year', l: L('السنة (للمنجزة)', 'Year (completed)'), ltr: true },
      { k: 'progress', l: L('نسبة الإنجاز (للجارية)', 'Progress (in progress)'), type: 'progress', render: x => (x.type === 'progress' ? A.progress(x.progress) : '—') }
    ],
    filters: [{ k: 'type', l: L('الجدول', 'Table'), options: TYPES }],
    kpis: rows => TYPES.map((x, i) => ({ icon: ['fa-solid fa-circle-check', 'fa-solid fa-person-digging', 'fa-solid fa-user-tie'][i], label: x.l, value: rows.filter(r => r.type === x.v).length, dark: i === 0 })),
    onSave: () => C.savedLater('credentials')
  });
}));
