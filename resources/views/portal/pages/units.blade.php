@extends('layouts.app')

@section('title', 'وحداتي والأقساط | بوابة العملاء')
@section('body')data-scope="portal" data-page="units"@endsection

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
  UPC.app.boot({ title: { ar: 'وحداتي والأقساط', en: 'My units & installments' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, P = U.portal, e = U.esc, tr = U.tr;
    const root = U.qs('#appContent');
    const sales = P.sales(), leases = P.leases(), units = P.units();
    const unitOf = id => units.find(u => String(u.id) === String(id)) || {};
    const statusL = s => ({ available: tr('متاحة', 'Available'), reserved: tr('محجوزة', 'Reserved'), sold: tr('مباعة', 'Sold'), rented: tr('مؤجرة', 'Rented'), blocked: tr('محظورة', 'Blocked') }[s] || s);
    const instStatus = s => ({ pending: tr('قادم', 'Pending'), partial: tr('جزئي', 'Partial'), paid: tr('مدفوع', 'Paid'), overdue: tr('متأخر', 'Overdue') }[s] || s);

    if (!sales.length && !leases.length && !units.length) {
      root.innerHTML = A.head({ icon: 'fa-solid fa-door-open', title: { ar: 'وحداتي والأقساط', en: 'My units & installments' } })
        + `<div class="pn"><div class="pn-b">${A.empty(tr('لا توجد وحدات مرتبطة بحسابك بعد', 'No units linked to your account yet'), 'fa-solid fa-door-open')}</div></div>`;
      return;
    }

    root.innerHTML = A.head({ icon: 'fa-solid fa-door-open', title: { ar: 'وحداتي والأقساط', en: 'My units & installments' },
        sub: { ar: 'وحداتك وعقودك وكشف أقساطك — المدفوع والمتبقي والاستحقاق القادم.', en: 'Your units, contracts and installment statement — paid, remaining and next due.' } })
      + sales.map(s => {
          const u = unitOf(s.unitId);
          const rows = P.schedule(s.id);
          return `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-file-signature"></i>${tr('عقد بيع', 'Sale contract')} <span class="en">${e(s.number || '')}</span> · ${tr('وحدة', 'Unit')} <span class="en">${e(u.code || s.unitCode || '')}</span></h3></div>
          <div class="pn-b">
            <p>${tr('إجمالي السعر', 'Total price')}: <b>${U.fmt.money(s.totalPrice)}</b> · ${tr('الدفعة الأولى', 'Down payment')}: <b>${U.fmt.money(s.downPayment)}</b> ·
            ${tr('المدفوع', 'Paid')}: <b>${U.fmt.money(s.paidTotal)}</b> · ${tr('المتبقي', 'Remaining')}: <b>${U.fmt.money(s.remaining)}</b>
            ${s.nextDueDate ? `· ${tr('الاستحقاق القادم', 'Next due')}: <b>${U.fmt.date(s.nextDueDate)}</b>` : ''}
            ${+s.overdueTotal > 0 ? `· <span class="down">${tr('متأخر', 'Overdue')}: <b>${U.fmt.money(s.overdueTotal)}</b></span>` : ''}</p>
            ${rows.length ? `<div class="tw"><table class="tbl"><thead><tr><th>#</th><th>${tr('الاستحقاق', 'Due')}</th><th class="n">${tr('المبلغ', 'Amount')}</th><th class="n">${tr('المدفوع', 'Paid')}</th><th class="n">${tr('المتبقي', 'Remaining')}</th><th>${tr('الحالة', 'Status')}</th></tr></thead>
            <tbody>${rows.map(r => `<tr><td>${r.sequence}</td><td>${U.fmt.date(r.dueDate)}</td><td class="n">${U.fmt.money(r.amount)}</td><td class="n">${U.fmt.money(r.paidAmount)}</td><td class="n"><b>${U.fmt.money(r.remaining)}</b></td><td>${instStatus(r.displayStatus)}</td></tr>`).join('')}</tbody></table></div>` : ''}
          </div></div>`;
        }).join('')
      + (leases.length ? `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-key"></i>${tr('عقود الإيجار', 'Leases')}</h3></div>
          <div class="tw"><table class="tbl"><thead><tr><th>${tr('الوحدة', 'Unit')}</th><th>${tr('من', 'From')}</th><th>${tr('إلى', 'To')}</th><th class="n">${tr('الإيجار', 'Rent')}</th><th>${tr('الاستحقاق القادم', 'Next due')}</th><th>${tr('الحالة', 'Status')}</th></tr></thead>
          <tbody>${leases.map(l => `<tr><td class="en">${e(unitOf(l.unitId).code || l.unitCode || '')}</td><td>${l.start ? U.fmt.date(l.start) : '—'}</td><td>${l.end ? U.fmt.date(l.end) : '—'}</td><td class="n">${U.fmt.money(l.rent)}</td><td>${l.nextDueDate ? U.fmt.date(l.nextDueDate) : '—'}</td><td>${e(l.status)}</td></tr>`).join('')}</tbody></table></div></div>` : '')
      + (units.length ? `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-door-open"></i>${tr('وحداتي', 'My units')}</h3></div>
          <div class="tw"><table class="tbl"><thead><tr><th>${tr('الكود', 'Code')}</th><th>${tr('المشروع', 'Development')}</th><th>${tr('النوع', 'Type')}</th><th>${tr('المساحة', 'Area')}</th><th>${tr('الحالة', 'Status')}</th></tr></thead>
          <tbody>${units.map(u => `<tr><td class="en"><b>${e(u.code)}</b></td><td>${e(u.development || '—')}</td><td>${e(u.type)}</td><td>${u.area ? e(u.area) + ' m²' : '—'}</td><td>${statusL(u.status)}</td></tr>`).join('')}</tbody></table></div></div>` : '');
  }));
  @endverbatim
</script>
@endpush
