@extends('layouts.site')

@section('title', tr('مشاريعنا في الخبر والمنطقة الشرقية | الترا بروجرس للمقاولات', 'Projects in Al Khobar & the Eastern Province | Ultra Progress Contracting'))
@section('description', tr('معرض مشاريع الترا بروجرس: فنادق وأبراج ومراكز تجارية ومجمعات سكنية ومنشآت صناعية وأعمال MEP وإنارة في الخبر والدمام والجبيل.', 'Ultra Progress project portfolio: hotels, towers, malls, residential communities, industrial facilities, MEP and lighting works in Al Khobar, Dammam and Jubail.'))
@section('body')data-page="projects" data-title-en="Projects in Al Khobar & the Eastern Province | Ultra Progress Contracting"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <section class="section" style="padding-top:calc(var(--section-y) * .5)">
      <div class="container">
        <div class="proj-filters" data-reveal>
          <div class="seg" id="catSeg" role="tablist"></div>
          <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="seg" id="stSeg"></div>
            <span class="proj-count" id="projCount"></span>
          </div>
        </div>
        <div class="proj-grid" id="grid"></div>
      </div>
    </section>

    <div id="cta"></div>
  </main>

  <div id="site-footer"></div>

  
  
  
  
  
  
  
  
  
@endsection

@push('scripts')
<script>
@verbatim
  UPC.page(function () {
    const U = UPC, ui = U.ui, t = U.t, e = U.esc;
    const all = ui.projects(), cats = U.store.all('categories');
    const params = new URLSearchParams(location.search);
    let cat = params.get('cat') || 'all', st = params.get('status') || 'all';
    if (cat !== 'all' && !cats.some(c => String(c.id) === String(cat))) cat = 'all';

    U.qs('#hero').innerHTML = ui.pageHero({
      num: '03', kicker: U.tr('مشاريعنا', 'Projects'),
      title: U.tr('أعمال تتحدث\nعن *جودتنا*', 'Work that speaks\nfor our *quality*'),
      text: U.tr('مختارات من مشاريعنا المنجزة والجارية في الخبر والدمام والظهران ورأس الخير وأنحاء المملكة.', 'A selection of completed and ongoing projects across Al Khobar, Dammam, Dhahran, Ras Al Khair and the Kingdom.'),
      image: 'assets/img/projects/hotel-khobar/06.jpg', crumbs: [{ label: U.tr('مشاريعنا', 'Projects') }], index: [String(all.length).padStart(2, '0'), U.tr('مشروع', 'projects')]
    });

    const count = (c, s) => all.filter(p => (c === 'all' || p.category === c) && (s === 'all' || p.status === s)).length;
    function drawFilters() {
      U.qs('#catSeg').innerHTML = [{ id: 'all', label: { ar: 'الكل', en: 'All' } }, ...cats].map(c => { const n = count(c.id, st); return `<button type="button" data-cat="${e(c.id)}" class="${String(c.id) === String(cat) ? 'active' : ''}" ${n || c.id === 'all' ? '' : 'disabled style="opacity:.4"'}>${e(t(c.label))}<span class="cnt">${n}</span></button>`; }).join('');
      U.qs('#stSeg').innerHTML = [['all', 'الكل', 'All'], ['ongoing', 'قيد التنفيذ', 'In progress'], ['completed', 'منجز', 'Completed']].map(([v, a, b]) => `<button type="button" data-st="${v}" class="${v === st ? 'active' : ''}">${U.tr(a, b)}</button>`).join('');
    }
    function drawGrid() {
      const rows = all.filter(p => (cat === 'all' || p.category === cat) && (st === 'all' || p.status === st));
      U.qs('#projCount').innerHTML = `<b>${rows.length}</b> ${U.tr('مشروع', 'projects')}`;
      U.qs('#grid').innerHTML = rows.length ? rows.map(ui.projectCard).join('') : `<div class="empty-x" style="grid-column:1/-1"><i class="fa-regular fa-folder-open"></i>${U.tr('لا توجد مشاريع مطابقة لهذا التصنيف حالياً.', 'No projects match this filter yet.')}</div>`;
      if (window.gsap && !document.documentElement.classList.contains('reduced')) gsap.fromTo('#grid > *', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: .8, stagger: .05, ease: 'expo.out' });
      if (window.ScrollTrigger) ScrollTrigger.refresh();
    }
    function sync() { const q = new URLSearchParams(); if (cat !== 'all') q.set('cat', cat); if (st !== 'all') q.set('status', st); history.replaceState(null, '', location.pathname + (q.toString() ? '?' + q : '')); }
    drawFilters(); drawGrid();
    U.qs('#catSeg').onclick = ev => { const b = ev.target.closest('[data-cat]'); if (!b || b.disabled) return; cat = b.dataset.cat; sync(); drawFilters(); drawGrid(); };
    U.qs('#stSeg').onclick = ev => { const b = ev.target.closest('[data-st]'); if (!b) return; st = b.dataset.st; if (cat !== 'all' && !count(cat, st)) cat = 'all'; sync(); drawFilters(); drawGrid(); };

    U.qs('#cta').innerHTML = ui.ctaBlock();
  });
  @endverbatim
</script>
@endpush
