/* =========================================================================
   UPC — Client portal helpers (scoping, cards, request form, invoice print)
   Every read is filtered by the signed-in client: a client never sees
   another client's records.
   ========================================================================= */
(function (U) {
  'use strict';
  const e = U.esc, t = U.t, tr = U.tr;
  const P = (U.portal = {});

  P.me = () => (U.session.get('portal') || {}).clientId;
  P.client = () => U.store.find('clients', P.me()) || {};
  P.jobs = () => U.store.all('jobs').filter(j => j.clientId && String(j.clientId) === String(P.me()));
  P.job = id => { const j = U.store.find('jobs', id); return j && String(j.clientId) === String(P.me()) ? j : null; };
  P.invoices = () => U.store.all('invoices').filter(i => String(i.clientId) === String(P.me()));
  P.payments = () => U.store.all('payments').filter(p => String(p.clientId) === String(P.me()));
  P.requests = () => U.store.all('clientRequests').filter(r => String(r.clientId) === String(P.me()));
  // Real estate (server-scoped to the signed-in buyer/tenant)
  P.units = () => U.store.all('units');
  P.sales = () => U.store.all('saleContracts').filter(s => String(s.clientId) === String(P.me()));
  P.leases = () => U.store.all('leases').filter(l => String(l.clientId) === String(P.me()));
  P.schedule = saleId => U.store.all('installmentSchedules').filter(r => String(r.saleContractId) === String(saleId))
    .slice().sort((a, b) => String(a.dueDate).localeCompare(String(b.dueDate)));
  P.docs = () => U.store.all('documents').filter(d => d.shared && (String(d.clientId) === String(P.me()) || (!d.clientId && !d.jobId)));
  P.nextReqNo = () => 'REQ-' + (Math.max(1000, ...U.store.all('clientRequests').map(r => parseInt(String(r.number).replace(/\D/g, ''), 10) || 0)) + 1);
  P.balance = inv => Math.max(0, (+inv.total || 0) - (+inv.paid || 0));
  P.outstanding = () => P.invoices().filter(i => !['paid', 'cancelled', 'draft'].includes(i.status)).reduce((s, i) => s + P.balance(i), 0);
  P.nextMilestone = j => (j.milestones || []).find(m => !m.done);
  P.user = id => U.store.find('users', id) || {};

  P.jobCard = j => {
    const nx = P.nextMilestone(j);
    return `<a class="jcard" href="project?id=${encodeURIComponent(j.id)}">
      <div class="jc-img"><img src="${e(U.url(j.cover))}" alt="" loading="lazy">${U.app.badge(U.app.OPT.job, j.status)}<span class="code">${e(j.code)}</span></div>
      <div class="jc-b"><h3>${e(t(j.title))}</h3>
        <div class="jc-meta"><span><i class="fa-solid fa-location-dot"></i>${e(t(j.location))}</span><span><i class="fa-regular fa-calendar"></i>${U.fmt.date(j.end)}</span></div>
        ${U.app.progress(j.progress)}
        <div class="jc-next"><i class="fa-solid fa-flag-checkered"></i>${nx ? `<span><span class="muted">${tr('المرحلة التالية:', 'Next milestone:')}</span> <b>${e(nx.title)}</b> · ${U.fmt.date(nx.date)}</span>` : `<span>${tr('تم إنجاز جميع المراحل', 'All milestones completed')}</span>`}</div>
      </div></a>`;
  };

  P.feedItem = (u, j) => {
    const d = new Date(u.date);
    return `<li><span class="f-date"><b>${d.getDate()}</b><small>${d.toLocaleDateString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { month: 'short' })}</small></span>
      <div class="f-txt">${j ? `<b>${e(t(j.title))}</b>` : ''}${e(t(u.text))}
      ${(u.images || []).length ? `<div class="thumbs">${u.images.map(s => `<a href="${e(U.url(s))}" target="_blank" rel="noopener"><img src="${e(U.url(s))}" alt="" loading="lazy"></a>`).join('')}</div>` : ''}</div></li>`;
  };

  /** New request form → clientRequests + staff notification */
  P.newRequest = async (jobId, preset = {}) => {
    const v = await U.app.formModal({
      title: tr('طلب جديد', 'New request'), icon: 'fa-solid fa-headset', size: 'lg',
      record: Object.assign({ type: 'inquiry', priority: 'medium', jobId: jobId || '' }, preset),
      fields: [
        { k: 'type', l: { ar: 'نوع الطلب', en: 'Request type' }, type: 'select', req: true, options: U.app.OPT.requestType },
        { k: 'jobId', l: { ar: 'المشروع', en: 'Project' }, type: 'select', options: () => P.jobs().map(j => ({ v: j.id, l: j.title })) },
        { k: 'priority', l: { ar: 'الأولوية', en: 'Priority' }, type: 'select', req: true, options: U.app.OPT.priority },
        { k: 'subject', l: { ar: 'الموضوع', en: 'Subject' }, req: true },
        { k: 'body', l: { ar: 'التفاصيل', en: 'Details' }, type: 'textarea', req: true, col: 12, rows: 5 }
      ],
      saveText: tr('إرسال الطلب', 'Submit request')
    });
    if (!v) return null;
    const rec = U.store.insert('clientRequests', { number: P.nextReqNo(), clientId: P.me(), jobId: v.jobId, type: v.type, subject: v.subject, body: v.body, priority: v.priority, status: 'open', date: new Date().toISOString().slice(0, 10), replies: [] });
    U.app.notify({ ar: 'طلب عميل جديد ' + rec.number + ' — ' + (P.client().nameAr || P.client().name), en: 'New client request ' + rec.number + ' — ' + P.client().name }, 'client-requests', 'fa-solid fa-headset', 'manager');
    U.toast(tr('تم إرسال طلبك، سيتواصل معك فريقنا قريباً', 'Request sent — our team will get back to you shortly'));
    return rec;
  };

  /** Printable invoice (same layout as ERP) */
  P.printInvoice = inv => {
    const s = U.store.get('settings'), c = P.client(), j = U.store.find('jobs', inv.jobId);
    const vat = (U.store.get('company') || {}).vatRate || 15;
    const base = location.origin + location.pathname.replace(/portal\/[^/]*$/, '');
    const w = window.open('', '_blank'); if (!w) return U.toast(tr('اسمح بالنوافذ المنبثقة للطباعة', 'Allow pop-ups to print'), 'warning');
    w.document.write(`<!doctype html><html dir="${U.isAr() ? 'rtl' : 'ltr'}"><head><meta charset="utf-8"><title>${e(inv.number)}</title><link rel="stylesheet" href="${base}assets/css/fonts.css"><style>
      body{font-family:'IBM Plex Sans Arabic','Inter',sans-serif;color:#161A22;margin:40px;font-size:14px} h1{font-family:Tajawal;color:#0B1736;margin:0} .top{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #F7941D;padding-bottom:18px}
      table{width:100%;border-collapse:collapse;margin-top:24px} th,td{padding:10px;border-bottom:1px solid #eee;text-align:start} th{color:#737A8A;font-size:12px} .tot td{font-weight:700;color:#0B1736} .num{font-family:'Playfair Display';font-variant-numeric:lining-nums}
      .meta{display:flex;justify-content:space-between;margin-top:24px} small{color:#737A8A}</style></head><body>
      <div class="top"><div><h1>${tr('فاتورة ضريبية', 'Tax invoice')}</h1><small>${e(inv.number)}</small></div><img src="${base}assets/img/brand/logo-dark.png" style="height:70px"></div>
      <div class="meta"><div><b>${e(t(s.name))}</b><br><small>${e(t(s.address))}<br>CR ${e(s.crNumber)} · ${e(s.phone)}</small></div><div><b>${e(U.isAr() && c.nameAr ? c.nameAr : c.name)}</b><br><small>${e(c.city || '')}<br>${tr('تاريخ الإصدار', 'Issued')}: ${e(inv.issueDate)} · ${tr('الاستحقاق', 'Due')}: ${e(inv.dueDate)}</small></div></div>
      <table><thead><tr><th>${tr('البيان', 'Description')}</th><th>${tr('المشروع', 'Project')}</th><th>${tr('المبلغ', 'Amount')}</th></tr></thead><tbody>
      <tr><td>${e(t(inv.desc))}</td><td>${j ? e(t(j.title)) : '—'}</td><td class="num">${U.fmt.money(inv.amount)}</td></tr>
      <tr><td colspan="2">${tr('ضريبة القيمة المضافة', 'VAT')} ${vat}%</td><td class="num">${U.fmt.money(inv.vat)}</td></tr>
      <tr class="tot"><td colspan="2">${tr('الإجمالي', 'Total')}</td><td class="num">${U.fmt.money(inv.total)}</td></tr>
      <tr><td colspan="2">${tr('المدفوع', 'Paid')}</td><td class="num">${U.fmt.money(inv.paid)}</td></tr>
      <tr class="tot"><td colspan="2">${tr('المتبقي', 'Balance due')}</td><td class="num">${U.fmt.money(P.balance(inv))}</td></tr></tbody></table>
      <p style="margin-top:40px"><small>${tr('شكراً لتعاملكم مع', 'Thank you for choosing')} UPC — ${e(s.email)}</small></p><script>onload=()=>print()<\/script></body></html>`);
    w.document.close();
  };

  /** Pay-now: bank details + transfer notice → request + notification */
  P.payNow = async inv => {
    const co = U.store.get('company') || {}, s = U.store.get('settings') || {};
    const html = `<div style="text-align:start;font-size:.92rem;line-height:2">
      <div>${tr('المبلغ المستحق', 'Amount due')}: <b class="num">${U.fmt.money(P.balance(inv))}</b></div>
      <div>${tr('البنك', 'Bank')}: <b>${e(co.bank || '—')}</b></div>
      <div>IBAN: <b class="en" dir="ltr">${e(co.iban || '—')}</b> <button type="button" class="ia" data-copy="${e(co.iban || '')}"><i class="fa-regular fa-copy"></i></button></div>
      <div>${tr('اسم المستفيد', 'Beneficiary')}: <b>${e(t(s.name))}</b></div>
      <div>${tr('المرجع', 'Reference')}: <b class="en">${e(inv.number)}</b></div>
      <hr><label class="fl">${tr('رقم/مرجع التحويل (اختياري)', 'Transfer reference (optional)')}</label><input id="trRef" class="fc" dir="ltr">
      <label class="fl mt-2">${tr('إيصال التحويل (اختياري)', 'Transfer receipt (optional)')}</label><input id="trFile" type="file" accept="image/*,application/pdf" class="fc" style="padding:6px">
    </div>`;
    const r = await Swal.fire({ title: tr('الدفع بالتحويل البنكي', 'Pay by bank transfer'), html, showCancelButton: true, confirmButtonText: tr('أبلغنا بالتحويل', 'Notify transfer'), cancelButtonText: tr('إغلاق', 'Close'), reverseButtons: U.isAr(),
      preConfirm: async () => { const f = document.getElementById('trFile').files[0]; let att = ''; if (f && /^image\//.test(f.type)) { try { att = await U.app.compressImage(f, 1200, .7); } catch (x) {} } return { ref: document.getElementById('trRef').value.trim(), att, fname: f ? f.name : '' }; } });
    if (!r.isConfirmed) return;
    const rec = U.store.insert('clientRequests', { number: P.nextReqNo(), clientId: P.me(), jobId: inv.jobId, type: 'inquiry', subject: tr('إشعار تحويل بنكي', 'Payment transfer notice') + ' — ' + inv.number, body: tr('تم تحويل مبلغ ', 'Transferred ') + U.fmt.money(P.balance(inv)) + (r.value.ref ? ' · Ref: ' + r.value.ref : '') + (r.value.fname ? ' · ' + r.value.fname : ''), attachment: r.value.att, invoiceId: inv.id, priority: 'medium', status: 'open', date: new Date().toISOString().slice(0, 10), replies: [] });
    U.app.notify({ ar: 'إشعار تحويل من العميل ' + (P.client().nameAr || P.client().name) + ' — ' + inv.number, en: 'Transfer notice from ' + P.client().name + ' — ' + inv.number }, 'client-requests', 'fa-solid fa-money-bill-transfer', 'accountant');
    U.toast(tr('تم إبلاغ فريق المالية — ' + rec.number, 'Finance team notified — ' + rec.number));
  };
})(window.UPC);
