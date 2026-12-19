/* ERP — Dashboard (role-aware overview) */
UPC.app.boot({ title: { ar: 'لوحة التحكم', en: 'Dashboard' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const root = ctx.el, can = A.can;
  const today = new Date().toISOString().slice(0, 10);
  const sum = (a, f) => a.reduce((s, x) => s + (+f(x) || 0), 0);

  const jobs = S.all('jobs'), active = jobs.filter(j => j.status === 'active');
  const invoices = S.all('invoices'), open = invoices.filter(i => !['paid', 'cancelled', 'draft'].includes(i.status));
  const reqs = S.all('clientRequests').filter(r => r.status === 'open' || r.status === 'in_progress');
  const deals = S.all('deals'), openDeals = deals.filter(d => !['won', 'lost'].includes(d.stage));
  const emps = S.all('employees').filter(x => x.status !== 'inactive');
  const att = S.all('attendance');
  const lastDay = att.map(a => a.date).sort().pop() || today;
  const present = att.filter(a => a.date === lastDay && (a.status === 'present' || a.status === 'late')).length;

  const hour = new Date().getHours();
  const greet = hour < 12 ? tr('صباح الخير', 'Good morning') : tr('مساء الخير', 'Good evening');
  const dateStr = new Date().toLocaleDateString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

  const qa = [
    can('invoices') && `<a class="bt gh sm" href="invoices"><i class="fa-solid fa-file-invoice-dollar"></i>${tr('فاتورة جديدة', 'New invoice')}</a>`,
    can('crm-leads') && `<a class="bt gh sm" href="crm-leads"><i class="fa-solid fa-bullseye"></i>${tr('عميل محتمل', 'New lead')}</a>`,
    can('tasks') && `<a class="bt gh sm" href="tasks"><i class="fa-solid fa-list-check"></i>${tr('مهمة جديدة', 'New task')}</a>`,
    can('cms-home') && `<a class="bt gh sm" href="cms-home"><i class="fa-solid fa-sliders"></i>${tr('تحرير الموقع', 'Edit website')}</a>`,
    `<a class="bt or sm" href="../" target="_blank"><i class="fa-solid fa-globe"></i>${tr('فتح الموقع', 'Open website')}</a>`
  ].filter(Boolean).join('');

  const kpis = [
    can('projects') && { icon: 'fa-solid fa-diagram-project', label: { ar: 'مشاريع قيد التنفيذ', en: 'Active projects' }, value: active.length, sub: `${jobs.filter(j => j.status === 'completed').length} ${tr('منجز', 'completed')}` },
    can('projects') && { icon: 'fa-solid fa-file-contract', label: { ar: 'قيمة العقود النشطة', en: 'Active contract value' }, value: U.fmt.money(sum(active, j => j.value)), dark: true },
    can('invoices') && { icon: 'fa-solid fa-hourglass-half', label: { ar: 'مستحقات العملاء', en: 'Receivables' }, value: U.fmt.money(sum(open, i => i.total - i.paid)), sub: `<span class="down">${invoices.filter(i => i.status === 'overdue').length} ${tr('متأخرة', 'overdue')}</span>` },
    can('client-requests') && { icon: 'fa-solid fa-headset', label: { ar: 'طلبات عملاء مفتوحة', en: 'Open client requests' }, value: reqs.length },
    can('crm-pipeline') && { icon: 'fa-solid fa-diagram-next', label: { ar: 'قيمة الصفقات المفتوحة', en: 'Open pipeline' }, value: U.fmt.money(sum(openDeals, d => d.value)), sub: `${openDeals.length} ${tr('صفقة', 'deals')}` },
    can('attendance') && { icon: 'fa-solid fa-user-clock', label: { ar: 'الحضور (آخر يوم)', en: 'Present (latest day)' }, value: `${present}<small>/ ${emps.length}</small>` }
  ].filter(Boolean);

  const panel = (cls, icon, title, body, link) => `<div class="${cls}"><div class="pn h-100"><div class="pn-h"><h3><i class="${icon}"></i>${title}</h3>${link ? `<a href="${link}" class="muted" style="font-size:.8rem">${tr('عرض الكل', 'View all')} <i class="fa-solid fa-arrow-left"></i></a>` : ''}</div><div class="pn-b">${body}</div></div></div>`;
  const li = (ic, b, s, end = '') => `<li><span class="li-ic"><i class="${ic}"></i></span><div class="li-b"><b>${b}</b><small>${s}</small></div>${end}</li>`;
  const blocks = [];

  if (can('invoices') || can('payments')) blocks.push(panel('c8', 'fa-solid fa-chart-column', tr('التحصيل الشهري', 'Monthly collections'), '<div class="chart-box"><canvas id="cRev"></canvas></div>', 'payments'));
  if (can('crm-pipeline')) blocks.push(panel('c4', 'fa-solid fa-chart-pie', tr('الصفقات حسب المرحلة', 'Deals by stage'), '<div class="chart-box"><canvas id="cDeals"></canvas></div>', 'crm-pipeline'));
  if (can('projects')) {
    blocks.push(panel('c6', 'fa-solid fa-diagram-project', tr('المشاريع النشطة', 'Active projects'), active.length ? `<ul class="list-x">${active.map(j => `<li><span class="li-ic"><i class="fa-solid fa-helmet-safety"></i></span><div class="li-b"><a href="project?id=${e(j.id)}"><b>${e(t(j.title))}</b></a><small>${e(j.code)} · ${e(t(j.location))} · ${tr('التسليم', 'Due')} ${U.fmt.date(j.end)}</small><div class="mt-1">${A.progress(j.progress)}</div></div></li>`).join('')}</ul>` : A.empty(), 'projects'));
    blocks.push(panel('c6', 'fa-solid fa-bars-progress', tr('نسب الإنجاز', 'Progress by project'), '<div class="chart-box"><canvas id="cProg"></canvas></div>'));
  }
  if (can('tasks')) {
    const tasks = S.all('tasks').filter(x => x.status !== 'done').sort((a, b) => String(a.due).localeCompare(String(b.due))).slice(0, 6);
    blocks.push(panel('c4', 'fa-solid fa-list-check', tr('المهام القادمة', 'Upcoming tasks'), tasks.length ? `<ul class="list-x">${tasks.map(x => li(x.due < today ? 'fa-solid fa-triangle-exclamation' : 'fa-regular fa-circle', e(x.title), `${A.userName(x.assignee)} · ${U.fmt.date(x.due)}`, A.badge(A.OPT.priority, x.priority))).join('')}</ul>` : A.empty(tr('لا مهام مفتوحة', 'No open tasks')), 'tasks'));
  }
  if (can('inquiries')) {
    const inq = S.all('inquiries').slice(0, 5);
    blocks.push(panel('c4', 'fa-solid fa-inbox', tr('أحدث رسائل الموقع', 'Latest website inquiries'), inq.length ? `<ul class="list-x">${inq.map(x => li('fa-regular fa-envelope', e(x.name || '—'), `${e(x.service || x.subject || x.type || '')} · ${U.fmt.ago(x.date || x.createdAt)}`, A.badge(A.OPT.inquiry, x.status))).join('')}</ul>` : A.empty(tr('لا رسائل بعد — ستظهر هنا رسائل نموذج التواصل', 'No messages yet — contact form submissions appear here'), 'fa-regular fa-envelope'), 'inquiries'));
  }
  if (can('client-requests')) {
    blocks.push(panel('c4', 'fa-solid fa-headset', tr('طلبات العملاء', 'Client requests'), reqs.length ? `<ul class="list-x">${reqs.slice(0, 5).map(r => li('fa-solid fa-headset', e(r.subject), `${e(r.number)} · ${e(A.clientName(r.clientId))}`, A.badge(A.OPT.request, r.status))).join('')}</ul>` : A.empty(tr('لا طلبات مفتوحة', 'No open requests')), 'client-requests'));
  }
  if (can('inventory')) {
    const low = S.all('inventory').filter(i => +i.qty < +i.min);
    blocks.push(panel('c4', 'fa-solid fa-boxes-stacked', tr('مخزون منخفض', 'Low stock'), low.length ? `<ul class="list-x">${low.map(i => li('fa-solid fa-box-open', e(i.name), `${e(i.sku)} · ${e(i.warehouse)}`, `<span class="bd bad">${U.fmt.num(i.qty)} / ${U.fmt.num(i.min)}</span>`)).join('')}</ul>` : A.empty(tr('المخزون جيد', 'Stock levels OK')), 'inventory'));
  }
  if (can('employees')) {
    const lim = new Date(Date.now() + 60 * 864e5).toISOString().slice(0, 10);
    const exp = S.all('employees').filter(x => x.iqamaExpiry && x.iqamaExpiry <= lim).sort((a, b) => a.iqamaExpiry.localeCompare(b.iqamaExpiry));
    blocks.push(panel('c4', 'fa-solid fa-id-card', tr('إقامات تنتهي خلال 60 يوماً', 'Iqamas expiring in 60 days'), exp.length ? `<ul class="list-x">${exp.map(x => li('fa-solid fa-id-card', e(A.empName(x.id)), `${e(x.code)} · ${e(x.position)}`, `<span class="bd ${x.iqamaExpiry < today ? 'bad' : 'warn'}">${U.fmt.date(x.iqamaExpiry)}</span>`)).join('')}</ul>` : A.empty(tr('لا توجد إقامات قريبة الانتهاء', 'None expiring soon')), 'employees'));
  }
  if (can('cms')) {
    const projs = S.all('projects');
    blocks.push(panel('c4', 'fa-solid fa-globe', tr('محتوى الموقع', 'Website content'), `<ul class="list-x">
      ${li('fa-solid fa-city', `${projs.length} ${tr('مشروع منشور', 'projects')}`, `${projs.filter(p => p.featured).length} ${tr('مميز في الرئيسية', 'featured on home')}`, '<a class="ia" href="cms-projects"><i class="fa-solid fa-pen"></i></a>')}
      ${li('fa-solid fa-gears', `${S.all('services').length} ${tr('خدمة', 'services')}`, tr('صفحة الخدمات', 'Services page'), '<a class="ia" href="cms-services"><i class="fa-solid fa-pen"></i></a>')}
      ${li('fa-solid fa-handshake', `${S.all('partners').length} ${tr('شريك', 'partners')}`, tr('شعارات العملاء', 'Client logos'), '<a class="ia" href="cms-partners"><i class="fa-solid fa-pen"></i></a>')}
      ${li('fa-solid fa-certificate', `${S.all('certificates').length} ${tr('شهادة', 'certificates')}`, 'ISO · CR · VAT', '<a class="ia" href="cms-certificates"><i class="fa-solid fa-pen"></i></a>')}</ul>`, 'cms-settings'));
  }

  if (can('audit')) {
    const log = S.all('auditLog').slice(0, 8);
    const act = { create: tr('أضاف', 'created'), update: tr('عدّل', 'updated'), delete: tr('حذف', 'deleted') };
    blocks.push(panel('c12', 'fa-solid fa-clock-rotate-left', tr('آخر النشاطات', 'Recent activity'), log.length ? `<ul class="list-x">${log.map(l => li('fa-solid fa-pen-to-square', `${e(l.user)} ${act[l.action] || l.action}`, `${e(l.coll)} · ${e(String(l.label || '').slice(0, 40))} · ${U.fmt.ago(l.at)}`)).join('')}</ul>` : A.empty(tr('لا نشاط بعد', 'No activity yet'), 'fa-solid fa-clock-rotate-left'), 'audit'));
  }
  // Server KPI widgets (Sprint 6): permission/plan-filtered by /erp/api/dashboard/kpis
  let serverKpis = [];
  const kr = U.api('GET', 'erp/api/dashboard/kpis');
  if (kr.ok && kr.data) {
    const k = kr.data.kpis || {}, M = v => U.fmt.money(v);
    if (k.receivables) serverKpis.push(
      { icon: 'fa-solid fa-triangle-exclamation', label: { ar: 'مستحقات متأخرة', en: 'Overdue receivables' }, value: M(k.receivables.overdue), sub: `${k.receivables.overdueCount} ${tr('فاتورة', 'invoices')}` },
      { icon: 'fa-solid fa-money-check-dollar', label: { ar: 'تحصيلات الشهر', en: 'Collections this month' }, value: M(k.receivables.collectionsThisMonth) });
    if (k.pipeline) serverKpis.push({ icon: 'fa-solid fa-scale-balanced', label: { ar: 'مسار مرجّح', en: 'Weighted pipeline' }, value: M(k.pipeline.weightedValue), sub: `${tr('مكسوب هذا الشهر', 'Won this month')}: ${M(k.pipeline.wonThisMonth)}` });
    if (k.realEstate) serverKpis.push(
      { icon: 'fa-solid fa-door-open', label: { ar: 'وحدات متاحة', en: 'Units available' }, value: `${k.realEstate.unitsAvailable}<small>/ ${k.realEstate.unitsTotal}</small>` },
      { icon: 'fa-solid fa-key', label: { ar: 'إيجارات تنتهي (60 يوم)', en: 'Leases expiring (60d)' }, value: k.realEstate.leasesExpiringSoon, sub: `${tr('أقساط متأخرة', 'Overdue installments')}: ${M(k.realEstate.installmentsOverdue)}` });
    if (k.hr) serverKpis.push({ icon: 'fa-solid fa-id-card', label: { ar: 'تنبيهات مستندات HR', en: 'HR document alerts' }, value: k.hr.expiryAlerts, sub: `<a href="hr-insights">${tr('عرض التحليلات', 'HR insights')}</a>` });
    if (k.activities) serverKpis.push({ icon: 'fa-solid fa-calendar-check', label: { ar: 'أنشطة متأخرة / اليوم', en: 'Activities overdue / today' }, value: `${k.activities.overdue}<small>/ ${k.activities.today}</small>` });
    if (k.contracts) serverKpis.push({ icon: 'fa-solid fa-file-contract', label: { ar: 'عقود تنتهي (60 يوم)', en: 'Contracts expiring (60d)' }, value: k.contracts.expiringSoon });
  }
  const u = A.user() || {};
  root.innerHTML = `
    <div class="pn navy dash-hello"><div><h1>${greet}${tr('، ', ', ')}${e(u.name || '')}</h1><p>${e(dateStr)} · ${e(t((A.role() || {}).name))}</p></div><div class="qa">${qa}</div></div>
    ${kpis.length ? A.kpis(kpis) : ''}
    ${serverKpis.length ? A.kpis(serverKpis) : ''}
    <div class="dash-grid">${blocks.join('')}</div>`;

  /* charts */
  const ns = [];
  const cRev = U.qs('#cRev');
  if (cRev) {
    const months = []; const d0 = new Date(); d0.setDate(1);
    for (let i = 5; i >= 0; i--) { const d = new Date(d0.getFullYear(), d0.getMonth() - i, 1); months.push(d.toISOString().slice(0, 7)); }
    const pays = S.all('payments');
    const inv = S.all('invoices');
    A.chart(cRev, { type: 'bar', data: { labels: months.map(m => new Date(m + '-01').toLocaleDateString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { month: 'short', year: '2-digit' })), datasets: [
      { label: tr('المحصّل', 'Collected'), data: months.map(m => sum(pays.filter(p => String(p.date).startsWith(m)), p => p.amount)), backgroundColor: '#0B1736', borderRadius: 6, maxBarThickness: 34 },
      { label: tr('المفوتر', 'Invoiced'), data: months.map(m => sum(inv.filter(p => String(p.issueDate).startsWith(m)), p => p.total)), backgroundColor: '#F7941D', borderRadius: 6, maxBarThickness: 34 }
    ] }, options: { scales: { y: { position: U.isAr() ? 'right' : 'left', ticks: { callback: v => U.fmt.num(v / 1000) + 'k' } }, x: { reverse: U.isAr(), grid: { display: false } } } } });
  }
  const cDeals = U.qs('#cDeals');
  if (cDeals) {
    const st = A.OPT.stage;
    A.chart(cDeals, { type: 'doughnut', data: { labels: st.map(s => t(s.l)), datasets: [{ data: st.map(s => deals.filter(d => d.stage === s.v).length), backgroundColor: ['#A9B3C7', '#5B6B8C', '#F7941D', '#FFC680', '#0B1736', '#B91C1C'], borderWidth: 2, borderColor: '#fff' }] }, options: { cutout: '68%' } });
  }
  const cProg = U.qs('#cProg');
  if (cProg) {
    A.chart(cProg, { type: 'bar', data: { labels: active.map(j => t(j.title).slice(0, 26)), datasets: [{ label: tr('الإنجاز %', 'Progress %'), data: active.map(j => j.progress), backgroundColor: active.map(j => j.progress >= 80 ? '#F7941D' : '#0B1736'), borderRadius: 6, maxBarThickness: 18 }] }, options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { min: 0, max: 100, reverse: U.isAr(), ticks: { callback: v => v + '%' } }, y: { position: U.isAr() ? 'right' : 'left', grid: { display: false } } } } });
  }
}));
