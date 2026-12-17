@extends('layouts.app')

@section('title', 'مسار الصفقات | UPC ERP')
@section('body')data-scope="erp" data-page="crm-pipeline"@endsection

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
  UPC.app.boot({ title: { ar: 'مسار الصفقات', en: 'Deals pipeline' } }).then(() => {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc, t = U.t;
    let view = U.param('view') === 'table' ? 'table' : 'board';
    let ownerF = '';

    A.render(function draw() {
      if (view === 'table') return table();
      const deals = U.store.all('deals').filter(d => !ownerF || d.owner === ownerF);
      const open = deals.filter(d => !['won', 'lost'].includes(d.stage));
      U.qs('#appContent').innerHTML = A.head({ icon: 'fa-solid fa-diagram-next', title: { ar: 'مسار الصفقات', en: 'Deals pipeline' }, sub: { ar: 'اسحب البطاقة بين المراحل لتحديث حالة الصفقة — يُسجَّل كل نقل في سجل الأنشطة.', en: 'Drag cards between stages to update a deal — every move is logged in activities.' },
        actions: toggles() + `<button class="bt or" id="addDeal"><i class="fa-solid fa-plus"></i><span>${tr('صفقة جديدة', 'New deal')}</span></button>` }) +
        A.kpis([
          { icon: 'fa-solid fa-sack-dollar', label: { ar: 'المفتوح', en: 'Open value' }, value: U.fmt.money(C.sum(open, 'value')), sub: open.length + ' ' + tr('صفقة', 'deals'), dark: true },
          { icon: 'fa-solid fa-scale-balanced', label: { ar: 'المرجّح', en: 'Weighted' }, value: U.fmt.money(open.reduce((s, d) => s + (+d.value || 0) * (+d.probability || 0) / 100, 0)) },
          { icon: 'fa-solid fa-trophy', label: { ar: 'مكسوبة', en: 'Won' }, value: U.fmt.money(C.sum(deals.filter(d => d.stage === 'won'), 'value')), sub: deals.filter(d => d.stage === 'won').length + ' ' + tr('صفقة', 'deals') },
          { icon: 'fa-solid fa-percent', label: { ar: 'معدل الفوز', en: 'Win rate' }, value: (() => { const w = deals.filter(d => d.stage === 'won').length, l = deals.filter(d => d.stage === 'lost').length; return (w + l ? Math.round(w / (w + l) * 100) : 0) + '%'; })() }
        ]) +
        `<div class="kb" id="board">${C.STAGES.map(s => { const ds = deals.filter(d => d.stage === s); return `
          <div class="kb-col" data-stage="${s}" style="--c:${C.STAGE_COLOR[s]}">
            <div class="kb-col-h"><b>${e(t(A.OPT.stage.find(o => o.v === s).l))} <small class="num">(${ds.length})</small></b><div class="kb-sum"><span>${U.fmt.money(C.sum(ds, 'value'))}</span></div></div>
            <div class="kb-list" data-stage="${s}">${ds.length ? ds.map(card).join('') : ''}</div>
          </div>`; }).join('')}</div>`;

      U.qsa('.kb-list').forEach(list => {
        if (!list.children.length) list.insertAdjacentHTML('beforeend', `<div class="kb-empty" data-ph>${tr('اسحب صفقة هنا', 'Drop a deal here')}</div>`);
        Sortable.create(list, { group: 'deals', animation: 180, draggable: '.kb-card', ghostClass: 'sortable-ghost',
          onAdd: ev => { const d = C.moveDeal(ev.item.dataset.id, ev.to.dataset.stage); U.toast(tr('تم نقل الصفقة إلى ', 'Moved to ') + t(A.OPT.stage.find(o => o.v === ev.to.dataset.stage).l)); setTimeout(draw, 250); } });
      });
      U.qsa('.kb-card').forEach(c => c.addEventListener('click', async () => { if (await C.editDeal(U.store.find('deals', c.dataset.id))) draw(); }));
      U.qs('#addDeal').addEventListener('click', async () => { if (await C.editDeal(null)) draw(); });
      bindToggles(draw);
    });

    function card(d) {
      return `<div class="kb-card" data-id="${e(d.id)}" tabindex="0">
        <div class="kc-top"><b>${e(d.title)}</b></div>
        <div class="kc-co"><i class="fa-solid fa-building"></i>${e(d.company || '—')}</div>
        <div class="kc-f"><span class="kc-v">${U.fmt.money(d.value)}</span>${C.avatar(d.owner)}</div>
        <div class="kc-f"><span><i class="fa-regular fa-calendar"></i> ${U.fmt.date(d.close)}</span><span class="num">${+d.probability || 0}%</span></div>
        <div class="kc-prob"><span style="width:${+d.probability || 0}%"></span></div>
      </div>`;
    }
    function toggles() {
      return `<select class="fc" id="ownerF" style="width:auto">${[{ v: '', l: tr('كل المسؤولين', 'All owners') }].concat(C.users().map(u => ({ v: u.v, l: u.l }))).map(o => `<option value="${e(o.v)}" ${o.v === ownerF ? 'selected' : ''}>${e(o.l)}</option>`).join('')}</select>
        <div class="seg view-toggle"><button class="${view === 'board' ? 'on' : ''}" data-view="board"><i class="fa-solid fa-table-columns"></i> ${tr('لوحة', 'Board')}</button><button class="${view === 'table' ? 'on' : ''}" data-view="table"><i class="fa-solid fa-table-list"></i> ${tr('جدول', 'Table')}</button></div>`;
    }
    function bindToggles(draw) {
      U.qsa('[data-view]').forEach(b => b.addEventListener('click', () => { view = b.dataset.view; history.replaceState(null, '', '?view=' + view); A._render(); }));
      const o = U.qs('#ownerF'); o && o.addEventListener('change', () => { ownerF = o.value; A._render(); });
    }
    function table() {
      const r = A.resource({
        coll: 'deals', icon: 'fa-solid fa-diagram-next', title: { ar: 'مسار الصفقات', en: 'Deals pipeline' }, addText: { ar: 'صفقة جديدة', en: 'New deal' },
        headActions: toggles(), sort: { k: 'value', dir: 'desc' }, search: ['title', 'company', 'notes'],
        scopeFilter: d => !ownerF || d.owner === ownerF,
        fields: C.dealFields().map(f => f.k === 'value' ? f : f.k === 'probability' ? Object.assign({}, f, { render: x => `<span class="num">${+x.probability || 0}%</span>` }) : f.k === 'owner' ? Object.assign({}, f, { render: x => C.avatar(x.owner) }) : f),
        filters: [{ k: 'stage', l: { ar: 'المرحلة', en: 'Stage' }, options: A.OPT.stage }, { k: 'source', l: { ar: 'المصدر', en: 'Source' }, options: C.SOURCES }],
        defaults: () => ({ stage: 'lead', probability: C.PROB.lead, owner: (A.user() || {}).id }),
        onSave: (rec, isNew) => { if (isNew && (rec.probability === '' || rec.probability == null)) U.store.update('deals', rec.id, { probability: C.PROB[rec.stage] }); },
        actions: [
          { icon: 'fa-solid fa-calendar-plus', title: { ar: 'نشاط', en: 'Activity' }, run: d => C.addActivity({ related: d.id, subject: d.title }) },
          { icon: 'fa-solid fa-clock-rotate-left', title: { ar: 'سجل المراحل', en: 'Stage history' }, run: d => C.dealHistory(d) },
          { icon: 'fa-solid fa-file-signature', title: { ar: 'عرض سعر من الصفقة', en: 'Quotation from deal' }, run: async d => { if (await C.dealQuotation(d)) A._render(); } }
        ]
      });
      // datalist on company field whenever the edit modal opens
      document.addEventListener('shown.bs.modal', C.companyDatalist);
      bindToggles();
      return r;
    }
  });
  @endverbatim
</script>
@endpush
