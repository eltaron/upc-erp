@extends('layouts.app')

@section('title', 'الفواتير | بوابة العملاء')
@section('body')data-scope="portal" data-page="invoices"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/portal.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/portal.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'الفواتير والمدفوعات', en: 'Invoices & payments' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, P = U.portal, e = U.esc, t = U.t, tr = U.tr;
    const me = P.me();
    const pays = P.payments().slice().sort((a, b) => String(b.date).localeCompare(String(a.date)));
    const method = m => ({ transfer: tr('تحويل بنكي', 'Bank transfer'), cheque: tr('شيك', 'Cheque'), cash: tr('نقداً', 'Cash') }[m] || m || '—');
    A.resource({
      coll: 'invoices', icon: 'fa-solid fa-file-invoice-dollar',
      title: { ar: 'الفواتير والمدفوعات', en: 'Invoices & payments' }, sub: { ar: 'جميع فواتيرك ومستخلصاتك مع إمكانية الطباعة والدفع بالتحويل البنكي.', en: 'All your invoices and progress claims — print them or pay by bank transfer.' },
      create: false, edit: false, del: false,
      scopeFilter: r => String(r.clientId) === String(me) && r.status !== 'draft',
      sort: { k: 'issueDate', dir: 'desc' },
      search: ['number', 'desc'],
      fields: [
        { k: 'number', l: { ar: 'رقم الفاتورة', en: 'Number' }, render: x => `<b class="en">${e(x.number)}</b>` },
        { k: 'desc', l: { ar: 'البيان', en: 'Description' }, type: 'bi' },
        { k: 'jobId', l: { ar: 'المشروع', en: 'Project' }, type: 'relation', options: () => P.jobs().map(j => ({ v: j.id, l: j.title })) },
        { k: 'total', l: { ar: 'الإجمالي', en: 'Total' }, type: 'money' },
        { k: 'paid', l: { ar: 'المدفوع', en: 'Paid' }, type: 'money' },
        { k: 'balance', l: { ar: 'المتبقي', en: 'Balance' }, type: 'money', sortBy: r => P.balance(r), csv: r => P.balance(r), render: r => `<b class="num text-nowrap">${U.fmt.money(P.balance(r))}</b>` },
        { k: 'dueDate', l: { ar: 'الاستحقاق', en: 'Due date' }, type: 'date' },
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, type: 'status', options: A.OPT.invoice }
      ],
      filters: [{ k: 'status', l: { ar: 'الحالة', en: 'Status' }, options: A.OPT.invoice.filter(o => o.v !== 'draft') }],
      kpis: rows => {
        const sum = k => rows.reduce((s, x) => s + (+x[k] || 0), 0);
        return [
          { icon: 'fa-solid fa-file-invoice', label: { ar: 'إجمالي الفواتير', en: 'Total invoiced' }, value: U.fmt.money(sum('total')) },
          { icon: 'fa-solid fa-circle-check', label: { ar: 'المدفوع', en: 'Paid' }, value: U.fmt.money(sum('paid')) },
          { icon: 'fa-solid fa-wallet', label: { ar: 'الرصيد المستحق', en: 'Balance due' }, value: U.fmt.money(P.outstanding()), dark: true, sub: rows.filter(x => x.status === 'overdue').length ? `<span class="down">${rows.filter(x => x.status === 'overdue').length} ${tr('متأخرة', 'overdue')}</span>` : '' }
        ];
      },
      actions: [
        { icon: 'fa-solid fa-print', title: { ar: 'عرض / طباعة', en: 'View / print' }, run: x => P.printInvoice(x) },
        { icon: 'fa-solid fa-building-columns', title: { ar: 'ادفع الآن', en: 'Pay now' }, show: x => P.balance(x) > 0 && x.status !== 'cancelled', run: x => P.payNow(x) }
      ],
      after: `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-money-check-dollar"></i>${tr('سجل المدفوعات', 'Payment history')}</h3></div>
        ${pays.length ? `<div class="tw"><table class="tbl"><thead><tr><th>${tr('رقم الإيصال', 'Receipt')}</th><th>${tr('الفاتورة', 'Invoice')}</th><th>${tr('طريقة الدفع', 'Method')}</th><th>${tr('التاريخ', 'Date')}</th><th class="n">${tr('المبلغ', 'Amount')}</th></tr></thead><tbody>
          ${pays.map(p => { const inv = U.store.find('invoices', p.invoiceId); return `<tr><td><b class="en">${e(p.number)}</b></td><td class="en">${e(inv ? inv.number : '—')}</td><td>${method(p.method)}</td><td><span class="text-nowrap">${U.fmt.date(p.date)}</span></td><td class="n"><span class="num text-nowrap">${U.fmt.money(p.amount)}</span></td></tr>`; }).join('')}
        </tbody></table></div>` : A.empty(tr('لا توجد مدفوعات مسجلة', 'No payments recorded'), 'fa-solid fa-money-check-dollar')}</div>`
    });
  }));
  @endverbatim
</script>
@endpush
