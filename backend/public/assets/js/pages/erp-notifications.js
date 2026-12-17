/* ERP — Notifications (store 'notifications') */
UPC.app.boot({ title: { ar: 'الإشعارات', en: 'Notifications' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const READ = [{ v: 'unread', l: L('غير مقروء', 'Unread'), c: 'or' }, { v: 'read', l: L('مقروء', 'Read'), c: 'mut' }];
  const r = A.resource({
    coll: 'notifications', icon: 'fa-solid fa-bell', create: false,
    title: L('الإشعارات', 'Notifications'), sub: L('تنبيهات النظام: فواتير متأخرة، طلبات عملاء، مخزون منخفض، إقامات…', 'System alerts: overdue invoices, client requests, low stock, iqamas…'),
    sort: { k: 'date', dir: 'desc' },
    headActions: `<button class="bt gh" id="allRead"><i class="fa-solid fa-check-double"></i><span>${tr('تعيين الكل كمقروء', 'Mark all read')}</span></button>`,
    search: ['title', 'link'],
    fields: [
      { k: 'title', l: L('الإشعار', 'Notification'), type: 'bi', req: true, render: n => `<div class="cell-main"><span class="av sm ${n.read ? 'navy' : ''}"><i class="${e(n.icon || 'fa-solid fa-bell')}"></i></span><div>${n.link ? `<a href="${e(n.link)}" data-open="${e(n.id)}"><b>${e(t(n.title))}</b></a>` : `<b>${e(t(n.title))}</b>`}<small>${U.fmt.ago(n.date)}</small></div></div>` },
      { k: 'icon', l: L('الأيقونة', 'Icon'), type: 'icon', hideInList: true },
      { k: 'link', l: L('الرابط', 'Link'), ltr: true, hideInList: true },
      { k: 'to', l: L('موجّه إلى', 'For role'), render: n => n.to ? e(t((S.find('roles', n.to) || {}).name) || n.to) : tr('الجميع', 'Everyone') },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date' },
      { k: 'read', l: L('الحالة', 'Status'), type: 'bool', render: n => A.badge(READ, n.read ? 'read' : 'unread'), sortBy: n => (n.read ? 1 : 0) }
    ],
    filters: [{ k: 'read', l: L('الحالة', 'Status'), options: READ, test: (n, v) => (v === 'read') === !!n.read }],
    actions: [{ icon: 'fa-solid fa-envelope-open', title: L('تعيين كمقروء', 'Mark read'), show: n => !n.read, run: n => { S.update('notifications', n.id, { read: true }); } }]
  });
  U.qs('#allRead').addEventListener('click', () => { S.set('notifications', S.all('notifications').map(n => Object.assign({}, n, { read: true }))); U.toast(tr('تم', 'Done')); A._render(); });
  U.qs('#appContent').addEventListener('click', ev => { const a = ev.target.closest('[data-open]'); if (a) S.update('notifications', a.dataset.open, { read: true }); });
}));
