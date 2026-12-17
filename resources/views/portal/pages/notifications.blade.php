@extends('layouts.app')

@section('title', 'الإشعارات | بوابة العملاء')
@section('body')data-scope="portal" data-page="notifications"@endsection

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
  UPC.app.boot({ title: { ar: 'الإشعارات', en: 'Notifications' } }).then(ctx => {
    const U = UPC, A = U.app, e = U.esc, t = U.t, tr = U.tr;
    A.render(() => {
      const r = U.api('GET', 'portal/api/notifications-center');
      const rows = r.ok && r.data ? r.data.data : [];
      const unread = r.ok && r.data ? r.data.unread : 0;
      ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-bell', title: { ar: 'الإشعارات', en: 'Notifications' },
          sub: { ar: 'تحديثات الطلبات والفواتير والأقساط الخاصة بك.', en: 'Updates on your requests, invoices and installments.' },
          actions: unread ? `<button class="bt gh" id="ntAll"><i class="fa-solid fa-check-double"></i>${tr('تعيين الكل كمقروء', 'Mark all read')}</button>` : '' }) +
        A.kpis([
          { icon: 'fa-solid fa-bell', label: { ar: 'غير مقروءة', en: 'Unread' }, value: unread, dark: true },
          { icon: 'fa-solid fa-inbox', label: { ar: 'الإجمالي', en: 'Total' }, value: rows.length }
        ]) +
        `<div class="pn"><div class="pn-b">${rows.length ? `<ul class="list-x">${rows.map(n => `
          <li><span class="li-ic"><i class="${e(n.icon || 'fa-solid fa-bell')}"></i></span>
            <div class="li-b"><b>${e(t(n.title))}</b><small>${U.fmt.ago(n.date)}</small></div>
            ${n.read ? `<span class="bd mut">${tr('مقروء', 'Read')}</span>` : `<button class="bt sm gh" data-read="${e(n.id)}">${tr('تعيين كمقروء', 'Mark read')}</button>`}
            ${n.link ? `<a class="bt sm gh" href="${e(n.link)}">${tr('فتح', 'Open')}</a>` : ''}
          </li>`).join('')}</ul>` : A.empty(tr('لا توجد إشعارات بعد', 'No notifications yet'), 'fa-regular fa-bell')}</div></div>`;
      const all = U.qs('#ntAll');
      all && all.addEventListener('click', () => { U.api('POST', 'portal/api/notifications-center/read-all'); A._render(); });
      U.qsa('[data-read]').forEach(b => b.addEventListener('click', () => { U.api('POST', 'portal/api/notifications-center/' + b.dataset.read + '/read'); A._render(); }));
    });
  });
@endverbatim
</script>
@endpush
