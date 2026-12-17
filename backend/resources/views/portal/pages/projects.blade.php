@extends('layouts.app')

@section('title', 'مشاريعي | بوابة العملاء')
@section('body')data-scope="portal" data-page="projects"@endsection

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
  // projects?id=… is an alias of the detail page
  if (UPC.param('id')) location.replace('project?id=' + encodeURIComponent(UPC.param('id')));
  UPC.app.boot({ title: { ar: 'مشاريعي', en: 'My projects' } }).then(ctx => {
    let filter = 'all';
    UPC.app.render(() => {
      const U = UPC, A = U.app, P = U.portal, tr = U.tr;
      const jobs = P.jobs();
      const count = st => jobs.filter(j => st === 'all' || j.status === st).length;
      const list = jobs.filter(j => filter === 'all' || j.status === filter).sort((a, b) => (a.status === 'active' ? -1 : 1) - (b.status === 'active' ? -1 : 1) || String(b.start).localeCompare(String(a.start)));
      const tabs = [['all', tr('الكل', 'All')], ['active', tr('قيد التنفيذ', 'In progress')], ['completed', tr('منجزة', 'Completed')]];
      ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-diagram-project', title: { ar: 'مشاريعي', en: 'My projects' }, sub: { ar: 'جميع مشاريعك مع UPC — الإنجاز والمراحل وتحديثات الموقع.', en: 'All your projects with UPC — progress, milestones and site updates.' },
          actions: `<button class="bt or" id="newReq"><i class="fa-solid fa-plus"></i>${tr('طلب جديد', 'New request')}</button>` }) +
        `<div class="mb-3"><div class="seg">${tabs.map(([k, l]) => `<button data-f="${k}" class="${k === filter ? 'on' : ''}">${l}<span class="c">${count(k)}</span></button>`).join('')}</div></div>` +
        (list.length ? `<div class="jcards">${list.map(P.jobCard).join('')}</div>` : `<div class="pn">${A.empty(tr('لا توجد مشاريع في هذا التصنيف', 'No projects in this view'), 'fa-solid fa-diagram-project')}</div>`);
      U.qsa('[data-f]').forEach(b => b.addEventListener('click', () => { filter = b.dataset.f; A._render(); }));
      U.qs('#newReq').addEventListener('click', () => P.newRequest());
    });
  });
  @endverbatim
</script>
@endpush
