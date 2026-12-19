@extends('layouts.app')

@section('title', 'الطلبات والدعم | بوابة العملاء')
@section('body')data-scope="portal" data-page="requests"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/portal.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>

  <div class="offcanvas offcanvas-end" tabindex="-1" id="reqPanel" style="width:min(520px,100vw)">
    <div class="offcanvas-header"><h5 class="offcanvas-title modal-title" id="rpTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="close"></button></div>
    <div class="offcanvas-body d-flex flex-column" id="rpBody"></div>
  </div>

  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/portal.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'الطلبات والدعم', en: 'Requests & support' } }).then(ctx => {
    const U = UPC, A = U.app, P = U.portal, e = U.esc, t = U.t, tr = U.tr;
    const st = { status: '' };
    let panel, openId = U.param('id');

    function showReq(id) {
      const r = U.store.find('clientRequests', id);
      if (!r || String(r.clientId) !== String(P.me())) return;
      openId = id;
      const j = U.store.find('jobs', r.jobId);
      const name = (U.session.get('portal') || {}).name;
      U.qs('#rpTitle').innerHTML = `<i class="fa-solid fa-headset"></i><span class="en">${e(r.number)}</span>`;
      const msgs = [{ by: 'client', name, text: r.body, date: r.date }].concat(r.replies || []);
      U.qs('#rpBody').innerHTML = `
        <div class="d-flex gap-2 flex-wrap mb-2">${A.badge(A.OPT.request, r.status)}${A.badge(A.OPT.requestType, r.type)}${A.badge(A.OPT.priority, r.priority)}</div>
        <h4 style="font-size:1.1rem">${e(r.subject)}</h4>
        <small class="muted mb-3 d-block">${j ? e(t(j.title)) + ' · ' : ''}${U.fmt.date(r.date)}</small>
        ${r.attachment ? `<a href="${e(r.attachment)}" target="_blank" class="mb-3 d-inline-block"><img src="${e(r.attachment)}" style="max-height:120px;border-radius:6px;border:1px solid var(--line)" alt=""></a>` : ''}
        <div id="rpTimeline" class="mb-3"></div>
        <div class="chat flex-grow-1 mb-3">${msgs.map(m => `<div class="msg ${m.by === 'client' ? 'client' : 'staff'}"><b>${e(m.by === 'client' ? tr('أنت', 'You') : (m.name || 'UPC'))}</b>${e(m.text)}<small>${U.fmt.date(m.date)}</small></div>`).join('')}</div>
        ${r.status !== 'closed' ? `<form id="rpForm" class="mt-auto"><textarea class="fc mb-2" id="rpText" rows="3" placeholder="${tr('اكتب ردك…', 'Write a reply…')}" required></textarea>
          <div class="d-flex gap-2"><button class="bt or flex-grow-1" type="submit"><i class="fa-solid fa-paper-plane"></i>${tr('إرسال', 'Send')}</button><button class="bt gh" type="button" id="rpClose"><i class="fa-solid fa-circle-check"></i>${tr('إغلاق الطلب', 'Close request')}</button></div></form>`
          : `<div class="mt-auto"><div class="muted mb-2" style="font-size:.85rem"><i class="fa-solid fa-lock"></i> ${tr('هذا الطلب مغلق.', 'This request is closed.')}</div><button class="bt gh w-100" id="rpReopen"><i class="fa-solid fa-rotate-left"></i>${tr('إعادة فتح الطلب', 'Reopen request')}</button></div>`}`;
      const f = U.qs('#rpForm');
      f && f.addEventListener('submit', ev => {
        ev.preventDefault(); const txt = U.qs('#rpText').value.trim(); if (!txt) return;
        const cur = U.store.find('clientRequests', id);
        U.store.update('clientRequests', id, { replies: (cur.replies || []).concat([{ by: 'client', name, text: txt, date: new Date().toISOString() }]), status: cur.status === 'waiting' ? 'in_progress' : cur.status });
        A.notify({ ar: 'رد جديد من العميل على ' + cur.number, en: 'New client reply on ' + cur.number }, 'client-requests', 'fa-regular fa-comments', 'manager');
        showReq(id); list();
      });
      const c = U.qs('#rpClose'); c && c.addEventListener('click', async () => { if (!(await U.confirm(tr('إغلاق الطلب؟', 'Close this request?'), tr('يمكنك إعادة فتحه لاحقاً.', 'You can reopen it later.')))) return; U.store.update('clientRequests', id, { status: 'closed' }); U.toast(tr('تم إغلاق الطلب', 'Request closed')); showReq(id); list(); });
      const ro = U.qs('#rpReopen'); ro && ro.addEventListener('click', () => { U.store.update('clientRequests', id, { status: 'open' }); A.notify({ ar: 'أعاد العميل فتح ' + r.number, en: 'Client reopened ' + r.number }, 'client-requests', 'fa-solid fa-rotate-left', 'manager'); showReq(id); list(); });
      const tl = U.api('GET', 'portal/api/requests/' + id + '/timeline');
      const tlEl = U.qs('#rpTimeline');
      if (tlEl && tl.ok && tl.data) {
        tlEl.innerHTML = `<b style="font-size:.85rem"><i class="fa-solid fa-timeline"></i> ${tr('الخط الزمني للحالة', 'Status timeline')}</b><ul class="list-x mt-1">${tl.data.timeline.map(ev => `<li><span class="li-ic"><i class="fa-solid ${ev.type === 'created' ? 'fa-plus' : ev.type === 'reply' ? 'fa-comment' : 'fa-flag'}"></i></span><div class="li-b"><b>${e(t(ev.label))}${ev.status ? ' · ' + e(ev.status) : ''}</b><small>${U.fmt.date(ev.at)}</small></div></li>`).join('')}</ul>`;
      }
      panel = panel || new bootstrap.Offcanvas(U.qs('#reqPanel'));
      panel.show();
      const chat = U.qs('#rpBody .chat'); chat && setTimeout(() => (chat.lastElementChild || chat).scrollIntoView({ block: 'end' }), 300);
    }

    function list() {
      const reqs = P.requests().slice().sort((a, b) => String(b.date).localeCompare(String(a.date)) || String(b.number).localeCompare(String(a.number)));
      const rows = reqs.filter(r => !st.status || (st.status === 'active' ? r.status !== 'closed' : r.status === st.status));
      const cnt = s => reqs.filter(r => !s || (s === 'active' ? r.status !== 'closed' : r.status === s)).length;
      U.qs('#rqSeg').innerHTML = [['', tr('الكل', 'All')], ['active', tr('المفتوحة', 'Active')], ['closed', tr('المغلقة', 'Closed')]].map(([k, l]) => `<button data-s="${k}" class="${k === st.status ? 'on' : ''}">${l}<span class="c">${cnt(k)}</span></button>`).join('');
      U.qsa('#rqSeg [data-s]').forEach(b => b.addEventListener('click', () => { st.status = b.dataset.s; list(); }));
      U.qs('#rqList').innerHTML = !rows.length ? A.empty(tr('لا توجد طلبات — نحن هنا لمساعدتك', 'No requests — we are here to help'), 'fa-regular fa-comments') : `
        <div class="tw"><table class="tbl"><thead><tr><th>${tr('الرقم', 'Number')}</th><th>${tr('الموضوع', 'Subject')}</th><th>${tr('النوع', 'Type')}</th><th>${tr('المشروع', 'Project')}</th><th>${tr('الأولوية', 'Priority')}</th><th>${tr('التاريخ', 'Date')}</th><th>${tr('الحالة', 'Status')}</th><th class="act"></th></tr></thead><tbody>
        ${rows.map(r => { const j = U.store.find('jobs', r.jobId); const n = (r.replies || []).length; return `<tr class="req-row" data-open="${e(r.id)}"><td><b class="en">${e(r.number)}</b></td><td><b>${e(r.subject)}</b>${n ? ` <span class="bd mut plain"><i class="fa-regular fa-comment"></i> ${n}</span>` : ''}</td><td>${A.badge(A.OPT.requestType, r.type)}</td><td>${j ? e(t(j.title)) : '—'}</td><td>${A.badge(A.OPT.priority, r.priority)}</td><td><span class="text-nowrap">${U.fmt.date(r.date)}</span></td><td>${A.badge(A.OPT.request, r.status)}</td><td class="act"><button class="ia" title="${tr('عرض', 'View')}"><i class="fa-solid fa-arrow-left"></i></button></td></tr>`; }).join('')}
        </tbody></table></div>`;
      U.qsa('#rqList [data-open]').forEach(tr_ => tr_.addEventListener('click', () => showReq(tr_.dataset.open)));
    }

    A.render(() => {
      const reqs = P.requests();
      ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-headset', title: { ar: 'الطلبات والدعم', en: 'Requests & support' }, sub: { ar: 'طلبات التعديل والصيانة والاستفسارات — تتابعها مع فريق المشروع مباشرة.', en: 'Change requests, maintenance and inquiries — handled directly with your project team.' },
          actions: `<button class="bt or" id="rqNew"><i class="fa-solid fa-plus"></i>${tr('طلب جديد', 'New request')}</button>` }) +
        A.kpis([
          { icon: 'fa-solid fa-inbox', label: { ar: 'إجمالي الطلبات', en: 'Total requests' }, value: reqs.length },
          { icon: 'fa-solid fa-spinner', label: { ar: 'قيد المعالجة', en: 'In progress' }, value: reqs.filter(r => r.status !== 'closed').length, dark: true },
          { icon: 'fa-solid fa-circle-check', label: { ar: 'مغلقة', en: 'Closed' }, value: reqs.filter(r => r.status === 'closed').length }
        ]) +
        `<div class="pn"><div class="tlb"><div class="seg" id="rqSeg"></div></div><div id="rqList"></div></div>`;
      U.qs('#rqNew').addEventListener('click', () => P.newRequest().then(r => { if (r) { list(); showReq(r.id); } }));
      list();
    });
    if (openId) setTimeout(() => showReq(openId), 250);
  });
  @endverbatim
</script>
@endpush
