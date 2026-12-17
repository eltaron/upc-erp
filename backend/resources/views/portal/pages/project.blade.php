@extends('layouts.app')

@section('title', 'تفاصيل المشروع | بوابة العملاء')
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
  UPC.app.boot({ title: { ar: 'تفاصيل المشروع', en: 'Project details' } }).then(ctx => UPC.app.render(() => {
    const U = UPC, A = U.app, P = U.portal, e = U.esc, t = U.t, tr = U.tr;
    const j = P.job(U.param('id'));
    const crumbs = [{ label: tr('مشاريعي', 'My projects'), href: 'projects' }];
    if (!j) {
      ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-diagram-project', title: { ar: 'المشروع غير متاح', en: 'Project unavailable' }, crumbs }) +
        `<div class="pn"><div class="empty"><div class="e-ic"><i class="fa-solid fa-lock"></i></div><b>${tr('هذا المشروع غير موجود أو غير مرتبط بحسابك', 'This project does not exist or is not linked to your account')}</b><a class="bt mt-3" href="projects">${tr('العودة لمشاريعي', 'Back to my projects')}</a></div></div>`;
      return;
    }
    document.title = t(j.title) + ' | ' + tr('بوابة العملاء', 'Client portal');
    const pm = P.user(j.manager), eng = P.user(j.engineer);
    const ms = j.milestones || [], doneN = ms.filter(m => m.done).length;
    const docs = P.docs().filter(d => String(d.jobId) === String(j.id));
    const invs = P.invoices().filter(i => String(i.jobId) === String(j.id));
    const reqs = P.requests().filter(r => String(r.jobId) === String(j.id));
    const today = new Date().toISOString().slice(0, 10);
    const daysLeft = Math.ceil((new Date(j.end) - new Date()) / 864e5);
    const invTotal = invs.reduce((s, i) => s + (+i.total || 0), 0), invPaid = invs.reduce((s, i) => s + (+i.paid || 0), 0);

    ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-diagram-project', title: j.title, crumbs: crumbs.concat([{ label: j.code }]),
        actions: `<button class="bt or" id="req"><i class="fa-solid fa-headset"></i>${tr('طلب بخصوص المشروع', 'Raise a request')}</button>` }) + `
      <div class="pn jhead mb-4">
        <div class="arch-img"><img src="${e(U.url(j.cover))}" alt=""></div>
        <div>
          <div class="d-flex gap-2 flex-wrap">${A.badge(A.OPT.job, j.status)}<span class="bd nv plain en">${e(j.code)}</span></div>
          <h1>${e(t(j.title))}</h1>
          <p class="muted mb-3">${e(t(j.scope))}</p>
          <dl class="dl">
            <dt><i class="fa-solid fa-location-dot" style="color:var(--orange)"></i> ${tr('الموقع', 'Location')}</dt><dd>${e(t(j.location))}</dd>
            <dt><i class="fa-regular fa-calendar" style="color:var(--orange)"></i> ${tr('المدة', 'Duration')}</dt><dd>${U.fmt.date(j.start)} — ${U.fmt.date(j.end)}${j.status === 'active' ? ` <span class="bd ${daysLeft < 0 ? 'bad' : 'or'} plain ms-1">${daysLeft >= 0 ? daysLeft + ' ' + tr('يوم متبقٍ', 'days left') : tr('متأخر', 'overdue')}</span>` : ''}</dd>
            <dt><i class="fa-solid fa-user-tie" style="color:var(--orange)"></i> ${tr('مدير المشروع', 'Project manager')}</dt><dd>${e(pm.name || '—')}</dd>
            <dt><i class="fa-solid fa-helmet-safety" style="color:var(--orange)"></i> ${tr('مهندس الموقع', 'Site engineer')}</dt><dd>${e(eng.name || '—')}</dd>
          </dl>
        </div>
        <div class="text-center">${A.ring(j.progress, 150)}<div class="muted mt-2" style="font-size:.82rem">${tr('نسبة الإنجاز', 'Completion')}</div>
          ${ms.length ? `<div class="mt-1" style="font-size:.8rem"><b class="num">${doneN}/${ms.length}</b> ${tr('مراحل', 'milestones')}</div>` : ''}</div>
      </div>

      <div class="grid-2">
        <div class="gap-y">
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-camera"></i>${tr('تحديثات الموقع', 'Site updates')}</h3></div>
            <div class="pn-b">${(j.updates || []).length ? `<ul class="feed">${j.updates.slice().sort((a, b) => String(b.date).localeCompare(String(a.date))).map(u => P.feedItem(u)).join('')}</ul>` : A.empty(tr('ستظهر هنا تحديثات وصور الموقع', 'Site updates and photos will appear here'), 'fa-solid fa-camera')}</div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-folder-open"></i>${tr('مستندات المشروع', 'Project documents')}</h3><a href="documents" class="bt sm gh">${tr('كل المستندات', 'All documents')}</a></div>
            <div class="pn-b py-1">${docs.length ? `<ul class="list-x">${docs.map(d => `<li><span class="li-ic"><i class="fa-regular fa-file-lines"></i></span><div class="li-b"><b>${e(d.title)}</b><small>${A.badge(A.OPT.docCat, d.category)} · ${U.fmt.date(d.date)} · ${e(d.size || '')}</small></div>${d.file ? `<a class="ia" href="${e(U.url(d.file))}" target="_blank" rel="noopener" title="${tr('فتح', 'Open')}"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>` : ''}</li>`).join('')}</ul>` : A.empty(tr('لا توجد مستندات مشتركة بعد', 'No shared documents yet'))}</div></div>
        </div>
        <div class="gap-y">
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-flag-checkered"></i>${tr('مراحل المشروع', 'Milestones')}</h3></div>
            <div class="pn-b">${ms.length ? `<ul class="tl-x">${ms.map(m => `<li class="${m.done ? 'done' : ''}"><b>${e(t(m.title))}</b><small>${U.fmt.date(m.date)} · ${m.done ? `<span style="color:var(--ok)">${tr('تم', 'Done')}</span>` : (m.date < today ? `<span style="color:var(--bad)">${tr('متأخرة', 'Late')}</span>` : tr('قادمة', 'Upcoming'))}</small></li>`).join('')}</ul>` : A.empty(tr('لم تُحدد مراحل', 'No milestones defined'), 'fa-solid fa-flag')}</div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-file-invoice-dollar"></i>${tr('الفواتير', 'Invoices')}</h3><a href="invoices" class="bt sm gh">${tr('الكل', 'All')}</a></div>
            <div class="pn-b py-1">${invs.length ? `<div class="d-flex gap-4 py-2 mb-1"><div class="stat-mini"><b>${U.fmt.money(invTotal)}</b><small>${tr('إجمالي الفواتير', 'Invoiced')}</small></div><div class="stat-mini"><b>${U.fmt.money(invPaid)}</b><small>${tr('المدفوع', 'Paid')}</small></div></div>
              <ul class="list-x">${invs.map(i => `<li><span class="li-ic"><i class="fa-solid fa-receipt"></i></span><div class="li-b"><b class="en">${e(i.number)}</b><small>${e(t(i.desc))}</small></div><div class="text-end"><b class="num text-nowrap d-block" style="color:var(--navy)">${U.fmt.money(i.total)}</b>${A.badge(A.OPT.invoice, i.status)}</div></li>`).join('')}</ul>` : A.empty(tr('لا توجد فواتير', 'No invoices'))}</div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-headset"></i>${tr('طلباتي على المشروع', 'My requests')}</h3></div>
            <div class="pn-b py-1">${reqs.length ? `<ul class="list-x">${reqs.map(r => `<li><span class="li-ic"><i class="fa-regular fa-comments"></i></span><div class="li-b"><a href="requests?id=${encodeURIComponent(r.id)}"><b>${e(r.subject)}</b></a><small class="en">${e(r.number)}</small></div>${A.badge(A.OPT.request, r.status)}</li>`).join('')}</ul>` : A.empty(tr('لا توجد طلبات', 'No requests'), 'fa-regular fa-comments')}</div></div>
        </div>
      </div>`;
    U.qs('#req').addEventListener('click', () => P.newRequest(j.id).then(r => r && A._render()));
  }));
  @endverbatim
</script>
@endpush
