@extends('layouts.app')

@section('title', 'الفواتير | UPC ERP')
@section('body')data-scope="erp" data-page="invoices"@endsection

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
@endsection

@push('scripts')
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'الفواتير', en: 'Invoices' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, tr = U.tr;
    const vat = (U.store.get('company') || {}).vatRate || 15;
    const r = A.resource({
      coll: 'invoices', icon: 'fa-solid fa-file-invoice-dollar',
      title: { ar: 'الفواتير', en: 'Invoices' }, sub: { ar: 'فواتير العملاء والمستخلصات — تظهر الفواتير تلقائياً للعميل في بوابة العملاء.', en: 'Client invoices & progress claims — automatically visible to the client in the portal.' },
      addText: { ar: 'فاتورة جديدة', en: 'New invoice' },
      sort: { k: 'issueDate', dir: 'desc' },
      search: ['number', 'desc', 'clientId'],
      defaults: () => ({ number: 'INV-' + new Date().getFullYear() + '-' + String(U.store.all('invoices').length + 1).padStart(3, '0'), issueDate: new Date().toISOString().slice(0, 10), dueDate: new Date(Date.now() + 30 * 864e5).toISOString().slice(0, 10), status: 'unpaid', paid: 0 }),
      fields: [
        { k: 'number', l: { ar: 'رقم الفاتورة', en: 'Number' }, req: true, ltr: true, render: x => `<b class="en">${U.esc(x.number)}</b>` },
        { k: 'clientId', l: { ar: 'العميل', en: 'Client' }, type: 'relation', req: true, options: A.rel('clients', c => U.isAr() && c.nameAr ? c.nameAr : c.name) },
        { k: 'jobId', l: { ar: 'المشروع', en: 'Project' }, type: 'relation', options: A.rel('jobs', j => U.t(j.title)) },
        { k: 'desc', l: { ar: 'البيان', en: 'Description' }, type: 'bi', hideInList: true },
        { k: 'amount', l: { ar: 'المبلغ قبل الضريبة', en: 'Amount (excl. VAT)' }, type: 'money', req: true, hideInList: true },
        { k: 'total', l: { ar: 'الإجمالي شامل الضريبة', en: 'Total incl. VAT' }, type: 'money', hideInForm: true },
        { k: 'paid', l: { ar: 'المدفوع', en: 'Paid' }, type: 'money' },
        { k: 'issueDate', l: { ar: 'تاريخ الإصدار', en: 'Issue date' }, type: 'date', req: true },
        { k: 'dueDate', l: { ar: 'تاريخ الاستحقاق', en: 'Due date' }, type: 'date', req: true },
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, type: 'status', options: A.OPT.invoice, req: true }
      ],
      filters: [
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, options: A.OPT.invoice },
        { k: 'clientId', l: { ar: 'العميل', en: 'Client' }, options: A.rel('clients', c => U.isAr() && c.nameAr ? c.nameAr : c.name) }
      ],
      kpis: rows => {
        const sum = (a, k) => a.reduce((s, x) => s + (+x[k] || 0), 0);
        const out = rows.filter(x => !['paid', 'cancelled', 'draft'].includes(x.status));
        return [
          { icon: 'fa-solid fa-file-invoice', label: { ar: 'إجمالي الفواتير', en: 'Total invoiced' }, value: U.fmt.money(sum(rows, 'total')), dark: true },
          { icon: 'fa-solid fa-circle-check', label: { ar: 'المحصّل', en: 'Collected' }, value: U.fmt.money(sum(rows, 'paid')) },
          { icon: 'fa-solid fa-hourglass-half', label: { ar: 'المستحق', en: 'Outstanding' }, value: U.fmt.money(sum(out, 'total') - sum(out, 'paid')), sub: out.length + ' ' + tr('فاتورة مفتوحة', 'open invoices') },
          { icon: 'fa-solid fa-triangle-exclamation', label: { ar: 'متأخرة', en: 'Overdue' }, value: rows.filter(x => x.status === 'overdue').length, sub: `<span class="down">${tr('تحتاج متابعة', 'needs follow-up')}</span>` }
        ];
      },
      actions: [
        { icon: 'fa-solid fa-print', title: { ar: 'طباعة', en: 'Print' }, run: x => printInvoice(x) },
        { icon: 'fa-solid fa-money-bill-transfer', title: { ar: 'تسجيل دفعة', en: 'Record payment' }, show: x => x.status !== 'paid', run: x => recordPayment(x) }
      ],
      onSave: (rec) => {
        // compute VAT + total and derive status from payments
        const amount = +rec.amount || 0, total = Math.round(amount * (1 + vat / 100));
        const patch = { vat: total - amount, total };
        if (rec.status !== 'cancelled' && rec.status !== 'draft') patch.status = (+rec.paid >= total) ? 'paid' : (+rec.paid > 0 ? 'partial' : (rec.dueDate < new Date().toISOString().slice(0, 10) ? 'overdue' : 'unpaid'));
        U.store.update('invoices', rec.id, patch);
      }
    });

    async function recordPayment(inv) {
      const left = (inv.total || 0) - (inv.paid || 0);
      const v = await A.formModal({ title: tr('تسجيل دفعة', 'Record payment') + ' — ' + inv.number, icon: 'fa-solid fa-money-bill-transfer', size: 'md', record: { amount: left, date: new Date().toISOString().slice(0, 10), method: 'transfer' },
        fields: [
          { k: 'amount', l: { ar: 'المبلغ', en: 'Amount' }, type: 'money', req: true },
          { k: 'date', l: { ar: 'التاريخ', en: 'Date' }, type: 'date', req: true },
          { k: 'method', l: { ar: 'طريقة الدفع', en: 'Method' }, type: 'select', options: [{ v: 'transfer', l: { ar: 'تحويل بنكي', en: 'Bank transfer' } }, { v: 'cheque', l: { ar: 'شيك', en: 'Cheque' } }, { v: 'cash', l: { ar: 'نقداً', en: 'Cash' } }] }
        ] });
      if (!v) return;
      const paid = (inv.paid || 0) + (+v.amount || 0);
      U.store.update('invoices', inv.id, { paid, status: paid >= inv.total ? 'paid' : 'partial' });
      U.store.insert('payments', { number: 'RCPT-' + String(U.store.all('payments').length + 1).padStart(4, '0'), invoiceId: inv.id, clientId: inv.clientId, amount: +v.amount, method: v.method, date: v.date });
      U.toast(tr('تم تسجيل الدفعة', 'Payment recorded'));
      r.draw();
    }

    function printInvoice(inv) {
      const s = U.store.get('settings'), c = U.store.find('clients', inv.clientId) || {}, j = U.store.find('jobs', inv.jobId);
      const w = window.open('', '_blank');
      w.document.write(`<!doctype html><html dir="${U.isAr() ? 'rtl' : 'ltr'}"><head><meta charset="utf-8"><title>${inv.number}</title><link rel="stylesheet" href="${location.origin + location.pathname.replace(/erp\/[^/]*$/, '')}assets/css/fonts.css"><style>
        body{font-family:'IBM Plex Sans Arabic','Inter',sans-serif;color:#161A22;margin:40px;font-size:14px} h1{font-family:Tajawal;color:#0B1736;margin:0} .top{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #F7941D;padding-bottom:18px}
        table{width:100%;border-collapse:collapse;margin-top:24px} th,td{padding:10px;border-bottom:1px solid #eee;text-align:start} th{color:#737A8A;font-size:12px} .tot td{font-weight:700;color:#0B1736} .num{font-family:'Playfair Display';font-variant-numeric:lining-nums}
        .meta{display:flex;justify-content:space-between;margin-top:24px} small{color:#737A8A}</style></head><body>
        <div class="top"><div><h1>${U.tr('فاتورة ضريبية', 'Tax invoice')}</h1><small>${inv.number}</small></div><img src="${location.origin + location.pathname.replace(/erp\/[^/]*$/, '')}assets/img/brand/logo-dark.png" style="height:70px"></div>
        <div class="meta"><div><b>${U.t(s.name)}</b><br><small>${U.t(s.address)}<br>CR ${s.crNumber} · ${s.phone}</small></div><div><b>${U.app.clientName(inv.clientId)}</b><br><small>${c.city || ''}<br>${U.tr('تاريخ الإصدار', 'Issued')}: ${inv.issueDate} · ${U.tr('الاستحقاق', 'Due')}: ${inv.dueDate}</small></div></div>
        <table><thead><tr><th>${U.tr('البيان', 'Description')}</th><th>${U.tr('المشروع', 'Project')}</th><th>${U.tr('المبلغ', 'Amount')}</th></tr></thead><tbody>
        <tr><td>${U.t(inv.desc)}</td><td>${j ? U.t(j.title) : '—'}</td><td class="num">${U.fmt.money(inv.amount)}</td></tr>
        <tr><td colspan="2">${U.tr('ضريبة القيمة المضافة', 'VAT')} ${vat}%</td><td class="num">${U.fmt.money(inv.vat)}</td></tr>
        <tr class="tot"><td colspan="2">${U.tr('الإجمالي', 'Total')}</td><td class="num">${U.fmt.money(inv.total)}</td></tr>
        <tr><td colspan="2">${U.tr('المدفوع', 'Paid')}</td><td class="num">${U.fmt.money(inv.paid)}</td></tr>
        <tr class="tot"><td colspan="2">${U.tr('المتبقي', 'Balance due')}</td><td class="num">${U.fmt.money(inv.total - inv.paid)}</td></tr></tbody></table>
        <p style="margin-top:40px"><small>${U.tr('شكراً لتعاملكم مع', 'Thank you for choosing')} UPC — ${s.email}</small></p><script>onload=()=>print()<\/script></body></html>`);
      w.document.close();
    }
  }));
  @endverbatim
</script>
@endpush
