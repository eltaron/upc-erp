@extends('layouts.app')

@section('title', 'الأنشطة والمتابعات | UPC ERP')
@section('body')data-scope="erp" data-page="crm-activities"@endsection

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
  UPC.app.boot({ title: { ar: 'الأنشطة والمتابعات', en: 'Activities' } }).then(() => {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc;
    let when = U.param('when') || 'open';
    const today = () => new Date().toISOString().slice(0, 10);
    const TESTS = {
      open: a => !a.done, today: a => !a.done && a.date === today(), overdue: a => !a.done && a.date < today(),
      upcoming: a => !a.done && a.date > today(), done: a => !!a.done, all: () => true
    };
    const SEG = [['open', 'المعلقة', 'Pending'], ['today', 'اليوم', 'Today'], ['overdue', 'متأخرة', 'Overdue'], ['upcoming', 'القادمة', 'Upcoming'], ['done', 'المنجزة', 'Done'], ['all', 'الكل', 'All']];

    A.render(() => {
      const all = U.store.all('activities');
      const r = A.resource({
        coll: 'activities', icon: 'fa-solid fa-calendar-check',
        title: { ar: 'الأنشطة والمتابعات', en: 'Activities & follow-ups' }, sub: { ar: 'المكالمات والاجتماعات والزيارات المرتبطة بالصفقات والعملاء المحتملين.', en: 'Calls, meetings and visits linked to deals and leads.' },
        addText: { ar: 'نشاط جديد', en: 'New activity' }, sort: { k: 'date', dir: 'asc' },
        search: ['subject', 'notes'],
        scopeFilter: TESTS[when] || TESTS.open,
        before: `<div class="seg mb-3" id="whenSeg">${SEG.map(([k, ar, en]) => `<button class="${k === when ? 'on' : ''}" data-when="${k}">${tr(ar, en)}<span class="c">${all.filter(TESTS[k]).length}</span></button>`).join('')}</div>`,
        defaults: () => ({ type: 'call', owner: (A.user() || {}).id, date: today(), done: false }),
        fields: C.activityFields().map(f => {
          if (f.k === 'subject') return Object.assign({}, f, { render: x => `<div class="act-cell"><span class="act-ic ${x.done ? 'done' : ''}"><i class="${C.actIcon(x.type)}"></i></span><span class="s ${x.done ? 'done' : ''}">${e(x.subject)}</span></div>` });
          if (f.k === 'date') return Object.assign({}, f, { render: x => { const t = today(); const cls = !x.done && x.date < t ? 'over' : !x.done && x.date === t ? 'today' : ''; return `<span class="when text-nowrap ${cls}">${U.fmt.date(x.date)}${cls === 'over' ? ' · ' + tr('متأخر', 'overdue') : cls === 'today' ? ' · ' + tr('اليوم', 'today') : ''}</span>`; } });
          if (f.k === 'owner') return Object.assign({}, f, { render: x => C.avatar(x.owner) });
          if (f.k === 'related') return Object.assign({}, f, { render: x => { const d = x.related && U.store.find('deals', x.related); return d ? `<a href="crm-pipeline">${e(d.title)}</a>` : '—'; } });
          return f;
        }).sort((a, b) => (a.k === 'subject' ? -1 : b.k === 'subject' ? 1 : 0)),
        filters: [{ k: 'type', l: { ar: 'النوع', en: 'Type' }, options: C.ACT_TYPES }, { k: 'owner', l: { ar: 'المسؤول', en: 'Owner' }, options: C.users }],
        kpis: () => { const rows = U.store.all('activities'); return [
          { icon: 'fa-solid fa-hourglass-half', label: { ar: 'معلقة', en: 'Pending' }, value: rows.filter(TESTS.open).length, dark: true },
          { icon: 'fa-solid fa-calendar-day', label: { ar: 'اليوم', en: 'Today' }, value: rows.filter(TESTS.today).length },
          { icon: 'fa-solid fa-triangle-exclamation', label: { ar: 'متأخرة', en: 'Overdue' }, value: rows.filter(TESTS.overdue).length, sub: rows.filter(TESTS.overdue).length ? `<span class="down">${tr('تحتاج متابعة', 'needs follow-up')}</span>` : '' },
          { icon: 'fa-solid fa-circle-check', label: { ar: 'منجزة', en: 'Done' }, value: rows.filter(TESTS.done).length }
        ]; },
        actions: [
          { icon: 'fa-solid fa-check', title: { ar: 'تم الإنجاز', en: 'Mark done' }, run: x => { if (x.done) return U.toast(tr('غير متاح لهذا السجل', 'Not applicable for this record'), 'info'); const rr = U.api('POST', 'erp/api/crm/activities/' + x.id + '/complete'); if (!rr.ok) return U.apiFail(rr); U.store.reload('activities'); U.toast(tr('تم إنجاز النشاط', 'Activity completed')); A._render(); } },
          { icon: 'fa-solid fa-rotate-left', title: { ar: 'إعادة فتح', en: 'Reopen' }, run: x => { if (!x.done || x.system) return U.toast(tr('غير متاح لهذا السجل', 'Not applicable for this record'), 'info'); U.store.update('activities', x.id, { done: false }); A._render(); } }
        ],
        onSave: () => A._render()
      });
      U.qsa('[data-when]').forEach(b => b.addEventListener('click', () => { when = b.dataset.when; history.replaceState(null, '', '?when=' + when); A._render(); }));
      return r;
    });
  });
  @endverbatim
</script>
@endpush
