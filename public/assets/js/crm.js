/* =========================================================================
   UPC ERP — CRM helpers (shared by erp/crm*.html and quotations)
   ========================================================================= */
(function (U) {
  'use strict';
  const A = U.app, tr = U.tr, e = U.esc;
  const O = (v, ar, en, c, icon) => ({ v, l: { ar, en }, c, icon });
  const C = (U.crm = {});

  C.STAGES = ['lead', 'qualified', 'proposal', 'negotiation', 'won', 'lost'];
  C.PROB = { lead: 10, qualified: 25, proposal: 40, negotiation: 70, won: 100, lost: 0 };
  C.STAGE_COLOR = { lead: '#A9B3C7', qualified: '#1D4ED8', proposal: '#F7941D', negotiation: '#B45309', won: '#15803D', lost: '#B91C1C' };
  C.ACT_TYPES = [
    O('call', 'مكالمة', 'Call', 'info', 'fa-solid fa-phone'), O('meeting', 'اجتماع', 'Meeting', 'nv', 'fa-solid fa-people-group'),
    O('email', 'بريد', 'Email', 'mut', 'fa-solid fa-envelope'), O('whatsapp', 'واتساب', 'WhatsApp', 'ok', 'fa-brands fa-whatsapp'),
    O('visit', 'زيارة موقع', 'Site visit', 'or', 'fa-solid fa-location-dot'), O('task', 'مهمة', 'Task', 'warn', 'fa-solid fa-list-check')
  ];
  C.actIcon = t => (C.ACT_TYPES.find(x => x.v === t) || { icon: 'fa-solid fa-circle' }).icon;
  C.SOURCES = [O('website', 'الموقع الإلكتروني', 'Website'), O('referral', 'توصية', 'Referral'), O('existing', 'عميل حالي', 'Existing client'), O('linkedin', 'لينكدإن', 'LinkedIn'), O('excel-list', 'قوائم Excel', 'Excel lists'), O('exhibition', 'معرض', 'Exhibition'), O('cold-call', 'اتصال مباشر', 'Cold call')];
  C.COMPANY_STATUS = [O('prospect', 'محتمل', 'Prospect', 'info'), O('customer', 'عميل', 'Customer', 'ok'), O('partner', 'شريك', 'Partner', 'nv'), O('inactive', 'غير نشط', 'Inactive', 'mut')];
  C.users = () => U.store.all('users').map(u => ({ v: u.id, l: u.name }));

  /** Saudi phone → wa.me number (strip spaces/symbols, 0XX → 966XX) */
  C.waNumber = phone => {
    let p = String(phone || '').split(/[\n/,]/)[0].replace(/[^\d+]/g, '').replace(/^\+/, '').replace(/^00/, '');
    if (!p) return '';
    if (p.startsWith('0')) p = '966' + p.slice(1);
    else if (p.length === 9 && p.startsWith('5')) p = '966' + p;
    return p;
  };
  C.wa = (phone, text) => { const n = C.waNumber(phone); if (!n) return U.toast(tr('لا يوجد رقم هاتف', 'No phone number'), 'warning'); window.open('https://wa.me/' + n + (text ? '?text=' + encodeURIComponent(text) : ''), '_blank', 'noopener'); };
  C.call = phone => { const n = C.waNumber(phone); if (!n) return U.toast(tr('لا يوجد رقم هاتف', 'No phone number'), 'warning'); location.href = 'tel:+' + n; };

  /** Activity form (used across CRM pages) */
  C.activityFields = () => [
    { k: 'type', l: { ar: 'النوع', en: 'Type' }, type: 'select', options: C.ACT_TYPES, req: true, def: 'call' },
    { k: 'subject', l: { ar: 'الموضوع', en: 'Subject' }, req: true },
    { k: 'related', l: { ar: 'الصفقة المرتبطة', en: 'Related deal' }, type: 'relation', options: A.rel('deals', d => d.title) },
    { k: 'owner', l: { ar: 'المسؤول', en: 'Owner' }, type: 'relation', options: C.users },
    { k: 'date', l: { ar: 'التاريخ', en: 'Date' }, type: 'date', req: true, def: () => new Date().toISOString().slice(0, 10) },
    { k: 'done', l: { ar: 'منجز', en: 'Done' }, type: 'bool', hint: { ar: 'تم الإنجاز', en: 'Completed' } },
    { k: 'notes', l: { ar: 'ملاحظات', en: 'Notes' }, type: 'textarea', hideInList: true }
  ];
  C.addActivity = async (preset = {}) => {
    const me = A.user() || {};
    const v = await A.formModal({ title: tr('نشاط جديد', 'New activity'), icon: 'fa-solid fa-calendar-check', size: 'md', fields: C.activityFields(), record: Object.assign({ type: 'call', owner: me.id, date: new Date().toISOString().slice(0, 10), done: false }, preset) });
    if (!v) return null;
    const r = U.store.insert('activities', v); U.toast(tr('تمت إضافة النشاط', 'Activity added')); return r;
  };

  /** Deal form */
  C.dealFields = () => [
    { k: 'title', l: { ar: 'عنوان الصفقة', en: 'Deal title' }, req: true, col: 12 },
    { k: 'company', l: { ar: 'الشركة / العميل', en: 'Company / client' }, req: true, help: { ar: 'اختر من شركات CRM أو اكتب اسماً جديداً', en: 'Pick a CRM company or type a new name' } },
    { k: 'value', l: { ar: 'القيمة المتوقعة', en: 'Expected value' }, type: 'money' },
    { k: 'stage', l: { ar: 'المرحلة', en: 'Stage' }, type: 'status', options: A.OPT.stage, req: true, def: 'lead' },
    { k: 'probability', l: { ar: 'الاحتمالية %', en: 'Probability %' }, type: 'progress' },
    { k: 'owner', l: { ar: 'المسؤول', en: 'Owner' }, type: 'relation', options: C.users },
    { k: 'close', l: { ar: 'تاريخ الإغلاق المتوقع', en: 'Expected close' }, type: 'date' },
    { k: 'source', l: { ar: 'المصدر', en: 'Source' }, type: 'select', options: C.SOURCES },
    { k: 'notes', l: { ar: 'ملاحظات', en: 'Notes' }, type: 'textarea', hideInList: true }
  ];
  /** Attach a datalist of CRM company names to the "company" input of an open form modal */
  C.companyDatalist = () => {
    const inp = U.qs('.modal.show input[name="company"], .modal input[name="company"]'); if (!inp) return;
    let dl = U.qs('#crmCoList');
    if (!dl) { dl = document.createElement('datalist'); dl.id = 'crmCoList'; document.body.appendChild(dl); }
    const names = new Set(U.store.all('crmCompanies').map(c => c.name).concat(U.store.all('clients').map(c => c.name)));
    dl.innerHTML = Array.from(names).map(n => `<option value="${e(n)}">`).join('');
    inp.setAttribute('list', 'crmCoList'); inp.setAttribute('autocomplete', 'off');
  };
  C.editDeal = async (deal) => {
    const me = A.user() || {};
    const isNew = !deal;
    const rec = deal || { stage: 'lead', probability: C.PROB.lead, owner: me.id, source: 'website', close: new Date(Date.now() + 30 * 864e5).toISOString().slice(0, 10) };
    const p = A.formModal({ title: isNew ? tr('صفقة جديدة', 'New deal') : tr('تعديل الصفقة', 'Edit deal'), icon: 'fa-solid fa-diagram-next', fields: C.dealFields(), record: rec });
    setTimeout(C.companyDatalist, 50);
    const v = await p; if (!v) return null;
    if (!isNew && v.stage !== deal.stage) { C.logStage(deal, v.stage); }
    const saved = isNew ? U.store.insert('deals', v) : U.store.update('deals', deal.id, v);
    U.toast(isNew ? tr('تمت إضافة الصفقة', 'Deal created') : tr('تم الحفظ', 'Saved'));
    return saved;
  };
  /** Move a deal to a stage (probability default + activity log entry) */
  C.moveDeal = (id, stage) => {
    const d = U.store.find('deals', id); if (!d || d.stage === stage) return d;
    C.logStage(d, stage);
    const patch = { stage, probability: C.PROB[stage] };
    if (stage === 'won' || stage === 'lost') patch.closedAt = new Date().toISOString().slice(0, 10);
    return U.store.update('deals', id, patch);
  };
  C.logStage = (d, stage) => {
    const me = A.user() || {};
    const lbl = s => U.t((A.OPT.stage.find(o => o.v === s) || {}).l) || s;
    U.store.insert('activities', { type: 'task', subject: tr('نقل الصفقة', 'Deal moved') + `: ${d.title} — ${lbl(d.stage)} ← ${lbl(stage)}`.replace('←', U.isAr() ? '←' : '→'), related: d.id, owner: me.id, date: new Date().toISOString().slice(0, 10), done: true, system: true });
  };

  /* Sprint 6 server flows (validated + tenant-scoped endpoints) */
  C.convertLead = async (lead) => {
    const r = U.api('POST', 'erp/api/crm/leads/' + lead.id + '/convert', {});
    if (!r.ok) { U.apiFail(r); return null; }
    U.store.reload('deals'); U.store.reload('crmLeads');
    return r.data.deal;
  };
  C.dealHistory = async (deal) => {
    const r = U.api('GET', 'erp/api/crm/deals/' + deal.id + '/history');
    if (!r.ok) { U.apiFail(r); return; }
    const rows = (r.data.history || []).map(h => `<tr><td>${e(h.from || '—')} → ${e(h.to)}</td><td>${e(h.by || '')}</td><td>${e(h.at || '')}</td></tr>`).join('');
    Swal.fire({ title: tr('سجل مراحل الصفقة', 'Deal stage history'), html: rows ? `<table class="tbl"><tbody>${rows}</tbody></table>` : tr('لا سجل بعد', 'No history yet'), confirmButtonText: tr('إغلاق', 'Close') });
  };
  C.dealQuotation = async (deal) => {
    const r = U.api('POST', 'erp/api/crm/deals/' + deal.id + '/quotation', {});
    if (!r.ok) { U.apiFail(r); return null; }
    U.store.reload('quotations'); U.store.reload('deals');
    U.toast(tr('تم إنشاء عرض السعر', 'Quotation created') + ' ' + (r.data.number || ''));
    return r.data;
  };
  C.convertQuotation = async (q, clientId) => {
    const r = U.api('POST', 'erp/api/crm/quotations/' + q.id + '/convert-invoice', clientId ? { clientId } : {});
    if (!r.ok) { U.apiFail(r); return null; }
    U.store.reload('invoices'); U.store.reload('quotations');
    return r.data.invoice;
  };

  /** Compact currency for KPI tiles (SAR 5.25M / 5.25 مليون ر.س) */
  C.moneyShort = v => new Intl.NumberFormat(U.isAr() ? 'ar-SA-u-nu-latn' : 'en-US', { style: 'currency', currency: 'SAR', notation: 'compact', maximumFractionDigits: 2 }).format(+v || 0);
  C.sum = (arr, k) => arr.reduce((s, x) => s + (+x[k] || 0), 0);
  C.distinct = (coll, k, limit) => {
    const m = new Map(); U.store.all(coll).forEach(r => { const v = r[k]; if (v) m.set(v, (m.get(v) || 0) + 1); });
    return Array.from(m.entries()).sort((a, b) => b[1] - a[1]).slice(0, limit || 999).map(([v, n]) => ({ v, l: { ar: `${v} (${n})`, en: `${v} (${n})` } }));
  };
  C.avatar = id => { const u = U.store.find('users', id); return `<span class="av sm" title="${e(u ? u.name : '')}">${e(U.fmt.initials(u ? u.name : '?'))}</span>`; };
})(window.UPC);
