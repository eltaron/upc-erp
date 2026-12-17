@extends('layouts.app')

@section('title', 'المستندات | بوابة العملاء')
@section('body')data-scope="portal" data-page="documents"@endsection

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
  UPC.app.boot({ title: { ar: 'المستندات', en: 'Documents' } }).then(ctx => {
    const st = { cat: '', job: '', q: '', view: 'grid' };
    try { st.view = localStorage.getItem('upc.portal.docview') || 'grid'; } catch (x) {}
    UPC.app.render(() => {
      const U = UPC, A = U.app, P = U.portal, e = U.esc, t = U.t, tr = U.tr;
      const jobs = P.jobs();
      const all = P.docs().slice().sort((a, b) => String(b.date).localeCompare(String(a.date)));
      const isImg = f => /\.(jpe?g|png|webp|gif)$/i.test(f || '') || String(f || '').startsWith('data:image');
      const icon = c => ({ contract: 'fa-file-signature', drawing: 'fa-compass-drafting', submittal: 'fa-file-arrow-up', report: 'fa-file-lines', certificate: 'fa-certificate', invoice: 'fa-file-invoice' }[c] || 'fa-file');
      ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-folder-open', title: { ar: 'المستندات', en: 'Documents' }, sub: { ar: 'العقود والمخططات والعروض الفنية والتقارير المشتركة معك.', en: 'Contracts, drawings, submittals and reports shared with you.' },
          actions: `<div class="seg"><button data-v="grid" class="${st.view === 'grid' ? 'on' : ''}" title="${tr('شبكة', 'Grid')}"><i class="fa-solid fa-grip"></i></button><button data-v="list" class="${st.view === 'list' ? 'on' : ''}" title="${tr('قائمة', 'List')}"><i class="fa-solid fa-list"></i></button></div>` }) + `
        <div class="pn mb-4"><div class="tlb" style="border:0">
          <div class="srch"><i class="fa-solid fa-magnifying-glass"></i><input class="fc" id="dq" type="search" value="${e(st.q)}" placeholder="${tr('بحث في المستندات…', 'Search documents…')}"></div>
          <select class="fc sel" id="dcat"><option value="">${tr('التصنيف: الكل', 'Category: All')}</option>${A.OPT.docCat.map(o => `<option value="${o.v}" ${o.v === st.cat ? 'selected' : ''}>${e(t(o.l))}</option>`).join('')}</select>
          ${jobs.length > 1 ? `<select class="fc sel" id="djob"><option value="">${tr('المشروع: الكل', 'Project: All')}</option>${jobs.map(j => `<option value="${e(j.id)}" ${String(j.id) === String(st.job) ? 'selected' : ''}>${e(t(j.title))}</option>`).join('')}</select>` : ''}
          <span class="spacer"></span><span class="muted" id="dcount" style="font-size:.8rem"></span>
        </div></div>
        <div id="dlist"></div>`;
      const draw = () => {
        const q = st.q.trim().toLowerCase();
        const rows = all.filter(d => (!st.cat || d.category === st.cat) && (!st.job || String(d.jobId) === String(st.job)) && (!q || String(d.title).toLowerCase().includes(q)));
        U.qs('#dcount').textContent = rows.length + ' ' + tr('مستند', 'documents');
        const jobName = d => { const j = U.store.find('jobs', d.jobId); return j ? t(j.title) : tr('مستند عام', 'General'); };
        const open = d => d.file ? `<a class="bt sm gh" href="${e(U.url(d.file))}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i>${tr('فتح', 'Open')}</a><a class="bt sm gh ic" href="documents/${e(d.id)}/download" title="${tr('تنزيل', 'Download')}"><i class="fa-solid fa-download"></i></a>` : `<span class="muted" style="font-size:.78rem">${tr('الملف غير متاح', 'File unavailable')}</span>`;
        U.qs('#dlist').innerHTML = !rows.length ? `<div class="pn">${A.empty(tr('لا توجد مستندات مطابقة', 'No matching documents'))}</div>` : st.view === 'grid'
          ? `<div class="docs">${rows.map(d => `<div class="doc"><div class="d-prev" style="${isImg(d.file) ? `background-image:url('${e(U.url(d.file))}')` : ''}">${A.badge(A.OPT.docCat, d.category)}${isImg(d.file) ? '' : `<i class="fa-solid ${icon(d.category)}"></i>`}</div>
              <div class="d-b"><b>${e(d.title)}</b><small>${e(jobName(d))}</small><small>${U.fmt.date(d.date)} · ${e(d.size || '')}</small></div><div class="d-f">${open(d)}</div></div>`).join('')}</div>`
          : `<div class="pn"><div class="tw"><table class="tbl"><thead><tr><th>${tr('المستند', 'Document')}</th><th>${tr('التصنيف', 'Category')}</th><th>${tr('المشروع', 'Project')}</th><th>${tr('التاريخ', 'Date')}</th><th>${tr('الحجم', 'Size')}</th><th class="act"></th></tr></thead><tbody>
              ${rows.map(d => `<tr><td><div class="cell-main"><span class="li-ic" style="width:34px;height:38px;border-radius:999px 999px 4px 4px;background:var(--orange-soft);color:var(--orange-ink);display:grid;place-items:center"><i class="fa-solid ${icon(d.category)}"></i></span><b>${e(d.title)}</b></div></td><td>${A.badge(A.OPT.docCat, d.category)}</td><td>${e(jobName(d))}</td><td><span class="text-nowrap">${U.fmt.date(d.date)}</span></td><td class="en">${e(d.size || '')}</td><td class="act"><div class="d-flex gap-1">${open(d)}</div></td></tr>`).join('')}
            </tbody></table></div></div>`;
      };
      draw();
      U.qs('#dq').addEventListener('input', ev => { st.q = ev.target.value; draw(); });
      U.qs('#dcat').addEventListener('change', ev => { st.cat = ev.target.value; draw(); });
      const dj = U.qs('#djob'); dj && dj.addEventListener('change', ev => { st.job = ev.target.value; draw(); });
      U.qsa('[data-v]').forEach(b => b.addEventListener('click', () => { st.view = b.dataset.v; try { localStorage.setItem('upc.portal.docview', st.view); } catch (x) {} A._render(); }));
    });
  });
  @endverbatim
</script>
@endpush
