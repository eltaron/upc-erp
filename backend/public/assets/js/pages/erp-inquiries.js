/* ERP — Website inquiries (contact form submissions, store 'inquiries') */
UPC.app.boot({ title: { ar: 'رسائل الموقع', en: 'Website inquiries' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const dateOf = x => x.date || x.createdAt;

  const r = A.resource({
    coll: 'inquiries', icon: 'fa-solid fa-inbox', create: false,
    title: L('رسائل الموقع', 'Website inquiries'), sub: L('كل ما يُرسل من نموذج "تواصل معنا" وطلبات عروض الأسعار على الموقع. حوّل الرسالة إلى فرصة CRM بضغطة.', 'Everything sent from the website contact / quote form. Convert a message into a CRM lead in one click.'),
    sort: { k: 'date', dir: 'desc' },
    search: ['name', 'company', 'email', 'phone', 'message', 'service'],
    fields: [
      { k: 'name', l: L('الاسم', 'Name'), req: true, render: x => `<div class="cell-main"><span class="av sm ${x.status === 'new' ? '' : 'navy'}">${e(U.fmt.initials(x.name))}</span><div><b>${e(x.name)}</b><small>${e(x.company || '')}</small></div></div>` },
      { k: 'company', l: L('الشركة', 'Company'), hideInList: true },
      { k: 'phone', l: L('الهاتف', 'Phone'), type: 'tel' },
      { k: 'email', l: L('البريد', 'Email'), type: 'email' },
      { k: 'service', l: L('الخدمة / الموضوع', 'Service / subject'), render: x => e(t(x.service) || x.subject || x.type || '—') },
      { k: 'type', l: L('نوع الطلب', 'Request type'), hideInList: true },
      { k: 'message', l: L('الرسالة', 'Message'), type: 'textarea', rows: 6, render: x => `<span class="d-inline-block text-truncate" style="max-width:280px" title="${e(x.message)}">${e(x.message)}</span>` },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', sortBy: x => dateOf(x) || '', render: x => `<span class="text-nowrap">${U.fmt.dateTime(dateOf(x))}</span>` },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.inquiry, req: true }
    ],
    filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.inquiry }],
    kpis: rows => [
      { icon: 'fa-solid fa-inbox', label: L('إجمالي الرسائل', 'Total'), value: rows.length, dark: true },
      { icon: 'fa-solid fa-envelope', label: L('جديدة', 'New'), value: rows.filter(x => x.status === 'new').length },
      { icon: 'fa-solid fa-arrow-right-arrow-left', label: L('تحولت لفرص', 'Converted to leads'), value: rows.filter(x => x.status === 'converted').length },
      { icon: 'fa-solid fa-calendar-week', label: L('آخر 7 أيام', 'Last 7 days'), value: rows.filter(x => Date.now() - new Date(dateOf(x)) < 7 * 864e5).length }
    ],
    actions: [
      { icon: 'fa-regular fa-eye', title: L('عرض', 'View'), run: x => view(x) },
      { icon: 'fa-solid fa-envelope-open', title: L('تعيين كمقروءة', 'Mark read'), show: x => x.status === 'new', run: x => { S.update('inquiries', x.id, { status: 'read' }); } },
      { icon: 'fa-solid fa-bullseye', title: L('تحويل إلى فرصة CRM', 'Convert to CRM lead'), show: x => x.status !== 'converted', run: x => convert(x) },
      { icon: 'fa-brands fa-whatsapp', title: L('رد عبر واتساب', 'Reply on WhatsApp'), show: x => !!x.phone, run: x => window.open('https://wa.me/' + String(x.phone).replace(/\D/g, '').replace(/^0/, '966'), '_blank') },
      { icon: 'fa-solid fa-reply', title: L('رد بالبريد', 'Reply by email'), show: x => !!x.email, run: x => { location.href = `mailto:${x.email}?subject=${encodeURIComponent('Re: ' + (t(x.service) || x.subject || 'UPC'))}`; } }
    ]
  });

  function convert(x) {
    const lead = S.insert('crmLeads', { name: x.company || x.name, contact: x.name, category: t(x.service) || x.type || '', phone: x.phone || '', email: x.email || '', notes: x.message || '', list: tr('نموذج الموقع', 'Website form'), status: 'new', source: 'Website form', owner: (A.user() || {}).id || '' });
    S.update('inquiries', x.id, { status: 'converted', leadId: lead.id });
    if (window.Swal) Swal.fire({ toast: true, position: U.isAr() ? 'top-start' : 'top-end', icon: 'success', title: tr('تم إنشاء فرصة في CRM', 'CRM lead created'), html: `<a href="crm-leads?q=${encodeURIComponent(lead.name)}" style="color:var(--orange-ink);font-weight:600">${tr('فتح العملاء المحتملين', 'Open leads')} <i class="fa-solid fa-arrow-left"></i></a>`, showConfirmButton: false, timer: 4500 });
  }

  function view(x) {
    if (x.status === 'new') S.update('inquiries', x.id, { status: 'read' });
    const row = (l, v) => v ? `<dt>${l}</dt><dd>${v}</dd>` : '';
    Swal.fire({
      title: e(x.name), width: 640, showCancelButton: x.status !== 'converted', reverseButtons: U.isAr(),
      confirmButtonText: tr('إغلاق', 'Close'), cancelButtonText: `<i class="fa-solid fa-bullseye"></i> ${tr('تحويل لفرصة CRM', 'Convert to lead')}`,
      html: `<dl class="dl text-start" style="text-align:start">${row(tr('الشركة', 'Company'), e(x.company))}${row(tr('الهاتف', 'Phone'), x.phone ? `<a class="ltr" href="tel:${e(x.phone)}">${e(x.phone)}</a>` : '')}${row(tr('البريد', 'Email'), x.email ? `<a href="mailto:${e(x.email)}">${e(x.email)}</a>` : '')}${row(tr('الخدمة', 'Service'), e(t(x.service) || x.subject || ''))}${row(tr('النوع', 'Type'), e(x.type))}${row(tr('التاريخ', 'Date'), U.fmt.dateTime(dateOf(x)))}</dl><div class="mt-3 p-3 text-start" style="background:var(--sand);border-radius:8px;white-space:pre-wrap;font-size:.92rem">${e(x.message || '')}</div>`
    }).then(res => { if (res.dismiss === Swal.DismissReason.cancel) convert(x); r.draw(); });
  }
}));
