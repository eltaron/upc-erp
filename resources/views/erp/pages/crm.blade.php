@extends('layouts.app')

@section('title', 'لوحة CRM | UPC ERP')
@section('body')data-scope="erp" data-page="crm"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-crm.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  
  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset_v('assets/js/crm.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'لوحة CRM', en: 'CRM overview' } }).then(() => UPC.app.render(function draw() {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc, t = U.t;
    const deals = U.store.all('deals'), leads = U.store.all('crmLeads'), acts = U.store.all('activities');
    const open = deals.filter(d => !['won', 'lost'].includes(d.stage));
    const year = String(new Date().getFullYear());
    const won = deals.filter(d => d.stage === 'won' && String(d.closedAt || d.close || '').startsWith(year));
    const weighted = open.reduce((s, d) => s + (+d.value || 0) * (+d.probability || 0) / 100, 0);
    const ls = k => leads.filter(l => l.status === k).length;
    const today = new Date().toISOString().slice(0, 10);

    U.qs('#appContent').innerHTML = A.head({ icon: 'fa-solid fa-chart-pie', title: { ar: 'لوحة إدارة العملاء CRM', en: 'CRM overview' }, sub: { ar: 'الفرص البيعية ومسار الصفقات والمتابعات — مبنية على قوائم العملاء الفعلية للشركة.', en: 'Leads, deals pipeline and follow-ups — built on the company\'s real customer lists.' },
      actions: `<div class="crm-quick">
        <button class="bt gh" id="qLead"><i class="fa-solid fa-bullseye"></i><span>${tr('فرصة جديدة', 'New lead')}</span></button>
        <button class="bt gh" id="qAct"><i class="fa-solid fa-calendar-plus"></i><span>${tr('نشاط', 'Activity')}</span></button>
        <button class="bt or" id="qDeal"><i class="fa-solid fa-plus"></i><span>${tr('صفقة جديدة', 'New deal')}</span></button></div>` }) +
      A.kpis([
        { icon: 'fa-solid fa-sack-dollar', label: { ar: 'قيمة الصفقات المفتوحة', en: 'Open pipeline' }, value: C.moneyShort(C.sum(open, 'value')), sub: open.length + ' ' + tr('صفقة مفتوحة', 'open deals'), dark: true },
        { icon: 'fa-solid fa-scale-balanced', label: { ar: 'التوقع المرجّح', en: 'Weighted forecast' }, value: C.moneyShort(weighted), sub: tr('القيمة × الاحتمالية', 'value × probability') },
        { icon: 'fa-solid fa-trophy', label: { ar: 'مكسوبة هذا العام', en: 'Won this year' }, value: C.moneyShort(C.sum(won, 'value')), sub: `<span class="up">${won.length} ${tr('صفقة', 'deals')}</span>` },
        { icon: 'fa-solid fa-bullseye', label: { ar: 'العملاء المحتملون', en: 'Leads' }, value: U.fmt.num(leads.length), sub: `${tr('جديد', 'New')} ${ls('new')} · ${tr('تم التواصل', 'Contacted')} ${ls('contacted')} · ${tr('تفاعل', 'Responded')} ${ls('responded')}` },
        { icon: 'fa-solid fa-address-book', label: { ar: 'جهات الاتصال', en: 'Contacts' }, value: U.fmt.num(U.store.all('crmContacts').length), sub: U.fmt.num(U.store.all('crmCompanies').length) + ' ' + tr('شركة', 'companies') }
      ]) + `
      <div class="grid-2 mb-4">
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-diagram-next"></i>${tr('مسار الصفقات حسب المرحلة', 'Pipeline by stage')}</h3><a class="bt sm gh" href="crm-pipeline">${tr('فتح المسار', 'Open board')} <i class="fa-solid fa-arrow-left"></i></a></div>
          <div class="pn-b"><div class="funnel" id="funnel"></div><div class="chart-box mt-4" style="height:200px"><canvas id="chStage"></canvas></div></div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-chart-pie"></i>${tr('العملاء المحتملون حسب التصنيف', 'Leads by category')}</h3></div>
          <div class="pn-b"><div class="chart-box" style="height:250px"><canvas id="chCat"></canvas></div><div class="chart-box mt-3" style="height:150px"><canvas id="chStatus"></canvas></div></div></div>
      </div>
      <div class="grid-3">
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-calendar-check"></i>${tr('المتابعات القادمة', 'Upcoming activities')}</h3><a href="crm-activities" class="muted" style="font-size:.8rem">${tr('الكل', 'All')}</a></div><div class="pn-b py-1"><ul class="list-x" id="upAct"></ul></div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-ranking-star"></i>${tr('أكبر الصفقات', 'Top deals')}</h3><a href="crm-pipeline" class="muted" style="font-size:.8rem">${tr('الكل', 'All')}</a></div><div class="pn-b py-1"><ul class="list-x" id="topDeals"></ul></div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-bullseye"></i>${tr('أحدث الفرص', 'Recent leads')}</h3><a href="crm-leads" class="muted" style="font-size:.8rem">${tr('الكل', 'All')}</a></div><div class="pn-b py-1"><ul class="list-x" id="recLeads"></ul></div></div>
      </div>`;

    // funnel
    const maxV = Math.max(1, ...C.STAGES.map(s => C.sum(deals.filter(d => d.stage === s), 'value')));
    U.qs('#funnel').innerHTML = C.STAGES.map(s => { const ds = deals.filter(d => d.stage === s), v = C.sum(ds, 'value'); return `<div class="fr"><span>${e(t(A.OPT.stage.find(o => o.v === s).l))}</span><div class="fb"><span style="width:${Math.max(4, v / maxV * 100)}%;background:${C.STAGE_COLOR[s]}">${ds.length}</span></div><b>${U.fmt.money(v)}</b></div>`; }).join('');
    A.chart(U.qs('#chStage'), { type: 'bar', data: { labels: C.STAGES.map(s => t(A.OPT.stage.find(o => o.v === s).l)), datasets: [{ label: tr('عدد الصفقات', 'Deals'), data: C.STAGES.map(s => deals.filter(d => d.stage === s).length), backgroundColor: C.STAGES.map(s => C.STAGE_COLOR[s]), borderRadius: 6, maxBarThickness: 36 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } } });
    const cats = C.distinct('crmLeads', 'category', 8);
    A.chart(U.qs('#chCat'), { type: 'doughnut', data: { labels: cats.map(c => c.v), datasets: [{ data: cats.map(c => leads.filter(l => l.category === c.v).length), backgroundColor: A.PALETTE.concat(['#E9E5DC']), borderWidth: 2, borderColor: '#fff' }] }, options: { cutout: '62%', plugins: { legend: { position: U.isAr() ? 'left' : 'right' } } } });
    const sts = A.OPT.lead.filter(o => leads.some(l => l.status === o.v));
    A.chart(U.qs('#chStatus'), { type: 'bar', data: { labels: sts.map(o => t(o.l)), datasets: [{ data: sts.map(o => ls(o.v)), backgroundColor: ['#1D4ED8', '#F7941D', '#15803D', '#0B1736', '#A9B3C7'], borderRadius: 5, maxBarThickness: 18 }] }, options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } } });

    const up = acts.filter(a => !a.done).sort((a, b) => String(a.date).localeCompare(String(b.date))).slice(0, 6);
    U.qs('#upAct').innerHTML = up.length ? up.map(a => `<li><span class="li-ic"><i class="${C.actIcon(a.type)}"></i></span><div class="li-b"><b>${e(a.subject)}</b><small class="when ${a.date < today ? 'over' : a.date === today ? 'today' : ''}">${a.date < today ? tr('متأخر · ', 'Overdue · ') : a.date === today ? tr('اليوم · ', 'Today · ') : ''}${U.fmt.date(a.date)} · ${e(A.userName(a.owner))}</small></div><button class="ia" data-done="${e(a.id)}" title="${tr('تم', 'Done')}"><i class="fa-solid fa-check"></i></button></li>`).join('') : A.empty(tr('لا توجد متابعات معلقة', 'No pending activities'), 'fa-solid fa-calendar-check');
    U.qs('#topDeals').innerHTML = open.slice().sort((a, b) => b.value - a.value).slice(0, 6).map(d => `<li><span class="li-ic"><i class="fa-solid fa-diagram-next"></i></span><div class="li-b"><b>${e(d.title)}</b><small>${e(d.company)} · ${A.badge(A.OPT.stage, d.stage)}</small></div><b class="num text-nowrap" style="color:var(--navy)">${U.fmt.money(d.value)}</b></li>`).join('') || A.empty();
    U.qs('#recLeads').innerHTML = leads.slice(0, 6).map(l => `<li><span class="li-ic"><i class="fa-solid fa-bullseye"></i></span><div class="li-b"><b>${e(l.name)}</b><small>${e(l.category || '—')} · <span class="ltr">${e(l.phone || '')}</span></small></div>${A.badge(A.OPT.lead, l.status)}</li>`).join('') || A.empty();

    U.qsa('[data-done]').forEach(b => b.addEventListener('click', () => { U.store.update('activities', b.dataset.done, { done: true }); U.toast(tr('تم إنجاز النشاط', 'Activity completed')); draw(); }));
    U.qs('#qDeal').addEventListener('click', async () => { if (await C.editDeal(null)) draw(); });
    U.qs('#qAct').addEventListener('click', async () => { if (await C.addActivity()) draw(); });
    U.qs('#qLead').addEventListener('click', () => (location.href = 'crm-leads?new=1'));
  }));
  @endverbatim
</script>
@endpush
