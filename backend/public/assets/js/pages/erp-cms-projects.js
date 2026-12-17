/* ERP — CMS: website projects (store 'projects' + 'categories') */
UPC.app.boot({ title: { ar: 'مشاريع الموقع', en: 'Website projects' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, C = U.cms, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const cats = () => S.all('categories').map(c => ({ v: c.id, l: c.label }));
  const STATUS = [{ v: 'ongoing', l: L('قيد التنفيذ', 'In progress'), c: 'or' }, { v: 'completed', l: L('منجز', 'Completed'), c: 'ok' }];
  const slug = s => String(s || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

  const r = A.resource({
    coll: 'projects', icon: 'fa-solid fa-city',
    title: L('مشاريع الموقع', 'Website projects'), sub: L('معرض أعمال الشركة على الموقع — صفحة المشاريع وصفحة تفاصيل كل مشروع.', 'The company portfolio on the website — projects page and each project detail page.'),
    addText: L('مشروع جديد', 'New project'),
    headActions: `<button class="bt gh" id="catBtn"><i class="fa-solid fa-tags"></i><span>${tr('التصنيفات', 'Categories')}</span></button><button class="bt gh" id="ordBtn"><i class="fa-solid fa-arrow-down-short-wide"></i><span>${tr('الترتيب', 'Order')}</span></button>`,
    search: ['id', 'title', 'location', 'client', 'scope'],
    defaults: () => ({ published: true, featured: false, status: 'completed', images: [] }),
    fields: [
      { k: 'title', l: L('اسم المشروع', 'Project name'), type: 'bi', req: true, render: p => `<div class="cell-main"><img class="thumb" src="${e(U.url(p.cover || (p.images || [])[0] || ''))}" alt=""><div><b>${e(t(p.title))}</b><small class="en">${e(p.id)}</small></div></div>` },
      { k: 'id', l: L('المعرّف في الرابط (slug)', 'URL slug'), req: true, ltr: true, hideInList: true, help: L('أحرف إنجليزية صغيرة وشرطات، مثل: ajyal-mall', 'Lowercase latin letters and dashes, e.g. ajyal-mall') },
      { k: 'location', l: L('الموقع', 'Location'), type: 'bi' },
      { k: 'client', l: L('العميل', 'Client'), type: 'bi', hideInList: true },
      { k: 'category', l: L('التصنيف', 'Category'), type: 'relation', options: cats, req: true },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: STATUS },
      { k: 'year', l: L('السنة', 'Year'), type: 'number', step: 1, hideInList: true },
      { k: 'scope', l: L('نطاق العمل', 'Scope of work'), type: 'bi', hideInList: true },
      { k: 'desc', l: L('الوصف', 'Description'), type: 'bitext', rows: 5, hideInList: true },
      { k: 'cover', l: L('صورة الغلاف', 'Cover image'), type: 'image', hideInList: true },
      { k: 'images', l: L('معرض الصور', 'Gallery'), type: 'gallery' },
      { k: 'featured', l: L('مميز في الرئيسية', 'Featured on home'), type: 'bool', hint: L('إظهاره في الرئيسية', 'Show on homepage') },
      { k: 'published', l: L('منشور', 'Published'), type: 'bool', def: true, hint: L('منشور على الموقع', 'Published on website') }
    ],
    filters: [
      { k: 'category', l: L('التصنيف', 'Category'), options: cats },
      { k: 'status', l: L('الحالة', 'Status'), options: STATUS },
      { k: 'featured', l: L('مميز', 'Featured'), options: [{ v: 'yes', l: L('مميز', 'Featured') }, { v: 'no', l: L('غير مميز', 'Not featured') }], test: (p, v) => (v === 'yes') === !!p.featured }
    ],
    kpis: rows => [
      { icon: 'fa-solid fa-city', label: L('إجمالي المشاريع', 'Total projects'), value: rows.length, dark: true },
      { icon: 'fa-solid fa-star', label: L('مميزة في الرئيسية', 'Featured'), value: rows.filter(p => p.featured).length },
      { icon: 'fa-solid fa-person-digging', label: L('قيد التنفيذ', 'In progress'), value: rows.filter(p => p.status === 'ongoing').length },
      { icon: 'fa-regular fa-images', label: L('صور المعرض', 'Gallery images'), value: U.fmt.num(rows.reduce((s, p) => s + (p.images || []).length, 0)) }
    ],
    actions: [{ icon: 'fa-solid fa-arrow-up-right-from-square', title: L('عرض على الموقع', 'View on website'), run: p => window.open('../project?id=' + encodeURIComponent(p.id), '_blank') }],
    onSave: (p, isNew) => {
      const all = S.all('projects');
      const idx = isNew ? 0 : all.findIndex(x => String(x.id) === String(p.id));
      const patch = {};
      let nid = slug(p.id) || U.uid('p');
      if (all.some((x, i) => i !== idx && String(x.id) === String(nid))) nid += '-' + Math.random().toString(36).slice(2, 5);
      if (nid !== p.id) patch.id = nid;
      if (!p.cover && (p.images || []).length) patch.cover = p.images[0];
      if (idx > -1 && Object.keys(patch).length) { all[idx] = Object.assign({}, all[idx], patch); S.set('projects', all); }
      C.savedLater('project?id=' + encodeURIComponent(patch.id || p.id));
    }
  });

  U.qs('#catBtn').addEventListener('click', () => C.listModal({
    title: L('تصنيفات المشاريع', 'Project categories'), icon: 'fa-solid fa-tags', href: 'projects',
    get: () => S.all('categories'), set: items => S.set('categories', items),
    defaults: () => ({ id: '', label: { ar: '', en: '' } }),
    fields: [{ k: 'id', l: L('المعرّف', 'Key'), req: true, ltr: true }, { k: 'label', l: L('الاسم', 'Label'), type: 'bi', req: true }],
    summary: c => `<b>${e(t(c.label))}</b><small class="en">${e(c.id)} · ${S.all('projects').filter(p => p.category === c.id).length} ${tr('مشروع', 'projects')}</small>`,
    onClose: () => r.draw()
  }));
  U.qs('#ordBtn').addEventListener('click', () => C.orderModal('projects', p => t(p.title), p => p.cover, () => r.draw()));
}));
