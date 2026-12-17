@extends('layouts.app')

@section('title', 'عروض الأسعار | UPC ERP')
@section('body')data-scope="erp" data-page="quotations"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-crm.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/crm.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'عروض الأسعار', en: 'Quotations' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc;
    const vat = (U.store.get('company') || {}).vatRate || 15;
    const today = () => new Date().toISOString().slice(0, 10);
    const nextNo = () => { const y = new Date().getFullYear(); const n = U.store.all('quotations').map(q => +(String(q.number).match(/QT-\d{4}-(\d+)/) || [])[1] || 0); return `QT-${y}-${String(Math.max(0, ...n) + 1).padStart(3, '0')}`; };
    let r = null;
    r = A.resource({
      coll: 'quotations', icon: 'fa-solid fa-file-signature',
      title: { ar: 'عروض الأسعار', en: 'Quotations' }, sub: { ar: 'عروض فنية ومالية للعملاء — يمكن تحويل العرض المقبول إلى فاتورة مباشرة.', en: 'Technical & commercial offers — accepted quotes convert straight into invoices.' },
      addText: { ar: 'عرض سعر جديد', en: 'New quotation' }, sort: { k: 'date', dir: 'desc' },
      search: ['number', 'client', 'subject'],
      defaults: () => ({ number: nextNo(), date: today(), validUntil: new Date(Date.now() + 30 * 864e5).toISOString().slice(0, 10), status: 'draft' }),
      fields: [
        { k: 'number', l: { ar: 'الرقم', en: 'Number' }, req: true, ltr: true, render: x => `<b class="en">${e(x.number)}</b>` },
        { k: 'client', l: { ar: 'العميل', en: 'Client' }, req: true },
        { k: 'subject', l: { ar: 'الموضوع / نطاق العمل', en: 'Subject / scope' }, req: true, col: 12 },
        { k: 'amount', l: { ar: 'القيمة قبل الضريبة', en: 'Amount (excl. VAT)' }, type: 'money', req: true },
        { k: 'date', l: { ar: 'التاريخ', en: 'Date' }, type: 'date', req: true },
        { k: 'validUntil', l: { ar: 'صالح حتى', en: 'Valid until' }, type: 'date', render: x => `<span class="when text-nowrap ${x.validUntil < today() && !['accepted', 'rejected'].includes(x.status) ? 'over' : ''}">${U.fmt.date(x.validUntil)}</span>` },
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, type: 'status', options: A.OPT.quote, req: true },
        { k: 'items', l: { ar: 'البنود', en: 'Line items' }, type: 'list', hideInList: true, help: { ar: 'بند في كل سطر — مثال: توريد وتركيب وحدة VRF 12HP × 2', en: 'One line per item — e.g. Supply & install VRF ODU 12HP × 2' } },
        { k: 'terms', l: { ar: 'الشروط والملاحظات', en: 'Terms & notes' }, type: 'textarea', hideInList: true }
      ],
      filters: [{ k: 'status', l: { ar: 'الحالة', en: 'Status' }, options: A.OPT.quote }],
      kpis: rows => {
        const s = (a) => a.reduce((x, q) => x + (+q.amount || 0), 0);
        const acc = rows.filter(q => q.status === 'accepted'), dec = rows.filter(q => ['accepted', 'rejected', 'expired'].includes(q.status));
        return [
          { icon: 'fa-solid fa-file-signature', label: { ar: 'إجمالي العروض', en: 'Total quoted' }, value: U.fmt.money(s(rows)), sub: rows.length + ' ' + tr('عرض', 'quotes'), dark: true },
          { icon: 'fa-solid fa-paper-plane', label: { ar: 'قيد المتابعة', en: 'In play' }, value: U.fmt.money(s(rows.filter(q => ['sent', 'negotiation'].includes(q.status)))) },
          { icon: 'fa-solid fa-circle-check', label: { ar: 'المقبولة', en: 'Accepted' }, value: U.fmt.money(s(acc)) },
          { icon: 'fa-solid fa-percent', label: { ar: 'نسبة القبول', en: 'Acceptance rate' }, value: (dec.length ? Math.round(acc.length / dec.length * 100) : 0) + '%' }
        ];
      },
      actions: [
        { icon: 'fa-solid fa-print', title: { ar: 'طباعة', en: 'Print' }, run: q => printQuote(q) },
        { icon: 'fa-solid fa-paper-plane', title: { ar: 'تعيين كمُرسل', en: 'Mark sent' }, run: q => { if (q.status !== 'draft') return U.toast(tr('غير متاح لهذا السجل', 'Not applicable for this record'), 'info'); U.store.update('quotations', q.id, { status: 'sent', sentAt: today() }); U.toast(tr('تم التحديث', 'Updated')); } },
        { icon: 'fa-solid fa-file-invoice-dollar', title: { ar: 'تحويل إلى فاتورة', en: 'Convert to invoice' }, run: q => q.invoiceId ? U.toast(tr('تم تحويله إلى فاتورة مسبقاً', 'Already invoiced'), 'info') : q.status !== 'accepted' ? U.toast(tr('يجب أن يكون العرض مقبولاً أولاً', 'The quote must be accepted first'), 'warning') : toInvoice(q) }
      ]
    });

    async function toInvoice(q) {
      const match = U.store.all('clients').find(c => c.name.toLowerCase() === String(q.client).toLowerCase());
      const v = await A.formModal({ title: tr('تحويل إلى فاتورة', 'Convert to invoice') + ' — ' + q.number, icon: 'fa-solid fa-file-invoice-dollar', size: 'md',
        record: { clientId: match ? match.id : '', amount: q.amount, dueDate: new Date(Date.now() + 30 * 864e5).toISOString().slice(0, 10) },
        fields: [
          { k: 'clientId', l: { ar: 'العميل (حساب البوابة)', en: 'Client (portal account)' }, type: 'relation', req: true, col: 12, options: A.rel('clients', c => U.isAr() && c.nameAr ? c.nameAr : c.name) },
          { k: 'jobId', l: { ar: 'المشروع', en: 'Project' }, type: 'relation', col: 12, options: A.rel('jobs', j => U.t(j.title)) },
          { k: 'amount', l: { ar: 'المبلغ قبل الضريبة', en: 'Amount (excl. VAT)' }, type: 'money', req: true },
          { k: 'dueDate', l: { ar: 'تاريخ الاستحقاق', en: 'Due date' }, type: 'date', req: true }
        ] });
      if (!v) return;
      const n = U.store.all('invoices').map(i => +(String(i.number).match(/-(\d+)$/) || [])[1] || 0);
      const amount = +v.amount || 0, total = Math.round(amount * (1 + vat / 100));
      const inv = U.store.insert('invoices', { number: `INV-${new Date().getFullYear()}-${String(Math.max(0, ...n) + 1).padStart(3, '0')}`, clientId: v.clientId, jobId: v.jobId, desc: { ar: q.subject, en: q.subject }, amount, vat: total - amount, total, paid: 0, issueDate: today(), dueDate: v.dueDate, status: 'unpaid', quotationId: q.id });
      U.store.update('quotations', q.id, { invoiceId: inv.id });
      Swal.fire({ icon: 'success', title: tr('تم إنشاء الفاتورة', 'Invoice created'), html: `<b class="en">${e(inv.number)}</b> — ${U.fmt.money(total)}<br><a href="invoices?q=${encodeURIComponent(inv.number)}" class="bt or mt-3">${tr('فتح الفواتير', 'Open invoices')}</a>`, showConfirmButton: false });
      r.draw();
    }

    function printQuote(q) {
      const s = U.store.get('settings'), base = location.origin + location.pathname.replace(/erp\/[^/]*$/, '');
      const amount = +q.amount || 0, tax = Math.round(amount * vat / 100);
      const items = (q.items && q.items.length ? q.items : [q.subject]);
      const w = window.open('', '_blank');
      w.document.write(`<!doctype html><html dir="${U.isAr() ? 'rtl' : 'ltr'}"><head><meta charset="utf-8"><title>${e(q.number)}</title><link rel="stylesheet" href="${base}assets/css/fonts.css"><style>
        body{font-family:'IBM Plex Sans Arabic','Inter',sans-serif;color:#161A22;margin:40px;font-size:14px} h1{font-family:Tajawal;color:#0B1736;margin:0} .top{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #F7941D;padding-bottom:18px}
        table{width:100%;border-collapse:collapse;margin-top:24px} th,td{padding:10px;border-bottom:1px solid #eee;text-align:start} th{color:#737A8A;font-size:12px} .tot td{font-weight:700;color:#0B1736} .num{font-family:'Playfair Display';font-variant-numeric:lining-nums}
        .meta{display:flex;justify-content:space-between;margin-top:24px} small{color:#737A8A} .terms{margin-top:28px;padding:14px;border:1px dashed #F7941D;border-radius:8px;white-space:pre-line}</style></head><body>
        <div class="top"><div><h1>${U.tr('عرض سعر', 'Quotation')}</h1><small>${e(q.number)}</small></div><img src="${base}assets/img/brand/logo-dark.png" style="height:70px"></div>
        <div class="meta"><div><b>${e(U.t(s.name))}</b><br><small>${e(U.t(s.address))}<br>CR ${e(s.crNumber)} · ${e(s.phone)}</small></div><div><b>${e(q.client)}</b><br><small>${U.tr('التاريخ', 'Date')}: ${e(q.date)}<br>${U.tr('صالح حتى', 'Valid until')}: ${e(q.validUntil || '—')}</small></div></div>
        <table><thead><tr><th>#</th><th>${U.tr('البند / نطاق العمل', 'Item / scope')}</th></tr></thead><tbody>
        ${items.map((it, i) => `<tr><td class="num">${i + 1}</td><td>${e(it)}</td></tr>`).join('')}</tbody></table>
        <table><tbody><tr><td>${U.tr('الإجمالي قبل الضريبة', 'Subtotal')}</td><td class="num">${U.fmt.money(amount)}</td></tr>
        <tr><td>${U.tr('ضريبة القيمة المضافة', 'VAT')} ${vat}%</td><td class="num">${U.fmt.money(tax)}</td></tr>
        <tr class="tot"><td>${U.tr('الإجمالي شامل الضريبة', 'Total incl. VAT')}</td><td class="num">${U.fmt.money(amount + tax)}</td></tr></tbody></table>
        ${q.terms ? `<div class="terms">${e(q.terms)}</div>` : ''}
        <p style="margin-top:40px"><small>${U.tr('نتطلع للعمل معكم', 'We look forward to working with you')} — ${e(s.email)} · ${e(s.website)}</small></p><script>onload=()=>print()<\/script></body></html>`);
      w.document.close();
    }
  }));
  @endverbatim
</script>
@endpush
