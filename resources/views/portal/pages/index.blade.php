@extends('layouts.app')

@section('title', 'نظرة عامة | بوابة العملاء')
@section('body')data-scope="portal" data-page="index"@endsection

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
  UPC.app.boot({ title: { ar: 'نظرة عامة', en: 'Overview' } }).then(ctx => UPC.app.render(() => {
    const U = UPC, A = U.app, P = U.portal, e = U.esc, t = U.t, tr = U.tr;
    const c = P.client(), jobs = P.jobs(), active = jobs.filter(j => j.status === 'active');
    const main = active.slice().sort((a, b) => (+b.value || 0) - (+a.value || 0))[0] || jobs[0];
    const avg = active.length ? Math.round(active.reduce((s, j) => s + (+j.progress || 0), 0) / active.length) : (jobs.length ? 100 : 0);
    const invs = P.invoices(), open = invs.filter(i => !['paid', 'cancelled', 'draft'].includes(i.status));
    const reqs = P.requests(), openReq = reqs.filter(r => r.status !== 'closed');
    const docs = P.docs();
    const pm = main ? P.user(main.manager) : {};
    const name = U.isAr() && c.nameAr ? c.nameAr : c.name;
    const hour = new Date().getHours();
    const greet = hour < 12 ? tr('صباح الخير', 'Good morning') : tr('مساء الخير', 'Good evening');

    const updates = [];
    jobs.forEach(j => (j.updates || []).forEach(u => updates.push({ u, j })));
    updates.sort((a, b) => String(b.u.date).localeCompare(String(a.u.date)));

    const due = open.slice().sort((a, b) => String(a.dueDate).localeCompare(String(b.dueDate))).slice(0, 4);
    const today = new Date().toISOString().slice(0, 10);

    ctx.el.innerHTML = `
      <div class="pn navy welcome">
        <div>
          <div class="kick">${greet}</div>
          <h2>${e(name || '')}</h2>
          <p>${main ? tr('مشروعك ', 'Your project ') + `<b style="color:#fff">${e(t(main.title))}</b>` + tr(' يتقدم وفق الخطة. هنا تجد كل ما يخص مشاريعك مع UPC.', ' is progressing on plan. Everything about your projects with UPC is here.') : tr('مرحباً بك في بوابة عملاء UPC.', 'Welcome to the UPC client portal.')}</p>
          <div class="w-actions">
            <button class="bt or" id="qNew"><i class="fa-solid fa-plus"></i>${tr('طلب جديد', 'New request')}</button>
            ${main ? `<a class="bt gh" href="project?id=${encodeURIComponent(main.id)}"><i class="fa-solid fa-diagram-project"></i>${tr('تفاصيل المشروع', 'Project details')}</a>` : ''}
          </div>
        </div>
        <div class="w-ring">${A.ring(avg, 132)}<small>${tr('متوسط الإنجاز', 'Average progress')}</small></div>
        ${main ? `<div class="w-arch"><img src="${e(U.url(main.cover))}" alt=""></div>` : ''}
      </div>

      ${A.kpis([
        { icon: 'fa-solid fa-diagram-project', label: { ar: 'مشاريع قيد التنفيذ', en: 'Active projects' }, value: active.length, sub: jobs.length + ' ' + tr('إجمالي المشاريع', 'total projects') },
        { icon: 'fa-solid fa-wallet', label: { ar: 'الرصيد المستحق', en: 'Outstanding balance' }, value: U.fmt.money(P.outstanding()), sub: open.length + ' ' + tr('فاتورة مفتوحة', 'open invoices'), dark: true },
        { icon: 'fa-solid fa-headset', label: { ar: 'طلبات مفتوحة', en: 'Open requests' }, value: openReq.length, sub: reqs.length + ' ' + tr('إجمالي الطلبات', 'total requests') },
        { icon: 'fa-solid fa-folder-open', label: { ar: 'مستندات مشتركة', en: 'Shared documents' }, value: docs.length }
      ])}

      <div class="grid-2">
        <div class="gap-y">
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-diagram-project"></i>${tr('مشاريعي', 'My projects')}</h3><a href="projects" class="bt sm gh">${tr('الكل', 'All')}<i class="fa-solid fa-arrow-left"></i></a></div>
            <div class="pn-b">${jobs.length ? `<div class="jcards">${(active.length ? active : jobs).slice(0, 4).map(P.jobCard).join('')}</div>` : A.empty(tr('لا توجد مشاريع مرتبطة بحسابك بعد', 'No projects linked to your account yet'), 'fa-solid fa-diagram-project')}</div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-camera"></i>${tr('آخر تحديثات الموقع', 'Latest site updates')}</h3></div>
            <div class="pn-b">${updates.length ? `<ul class="feed">${updates.slice(0, 5).map(x => P.feedItem(x.u, jobs.length > 1 ? x.j : null)).join('')}</ul>` : A.empty(tr('لا توجد تحديثات بعد', 'No updates yet'), 'fa-solid fa-camera')}</div></div>
        </div>
        <div class="gap-y">
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-bolt"></i>${tr('إجراءات سريعة', 'Quick actions')}</h3></div>
            <div class="pn-b"><div class="qa">
              <button id="qNew2"><i class="fa-solid fa-plus"></i>${tr('طلب تعديل أو صيانة', 'Change / maintenance request')}</button>
              <a href="documents"><i class="fa-solid fa-folder-open"></i>${tr('المستندات', 'Documents')}</a>
              <a href="invoices"><i class="fa-solid fa-file-invoice-dollar"></i>${tr('الفواتير والدفع', 'Invoices & payment')}</a>
              <a href="requests"><i class="fa-solid fa-comments"></i>${tr('متابعة طلباتي', 'Track my requests')}</a>
            </div></div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-file-invoice-dollar"></i>${tr('فواتير مستحقة', 'Invoices due')}</h3><a href="invoices" class="bt sm gh">${tr('الكل', 'All')}</a></div>
            <div class="pn-b py-1">${due.length ? `<ul class="list-x">${due.map(i => `<li><span class="li-ic"><i class="fa-solid fa-receipt"></i></span><div class="li-b"><b class="en">${e(i.number)}</b><small>${tr('الاستحقاق', 'Due')} ${U.fmt.date(i.dueDate)} ${i.dueDate < today ? `· <span style="color:var(--bad)">${tr('متأخرة', 'overdue')}</span>` : ''}</small></div><b class="num text-nowrap" style="color:var(--navy)">${U.fmt.money(P.balance(i))}</b></li>`).join('')}</ul>` : A.empty(tr('لا توجد مستحقات — شكراً لك', 'Nothing due — thank you'), 'fa-solid fa-circle-check')}</div></div>
          ${main && pm.name ? `<div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-user-tie"></i>${tr('مدير مشروعك', 'Your project manager')}</h3></div>
            <div class="pn-b"><div class="hl-row mb-3"><span class="av navy">${e(U.fmt.initials(pm.name))}</span><div><b style="color:var(--navy)">${e(pm.name)}</b><br><small class="muted">${e(t(main.title))}</small></div></div>
            <div class="contact-card">
              <a href="https://wa.me/${e(String(pm.phone || '').replace(/\D/g, ''))}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i>${tr('واتساب', 'WhatsApp')}</a>
              <a href="tel:${e(String(pm.phone || '').replace(/\s/g, ''))}"><i class="fa-solid fa-phone"></i><span class="ltr">${e(pm.phone || '')}</span></a>
              <a href="mailto:${e(pm.email || '')}"><i class="fa-regular fa-envelope"></i><span class="en">${e(pm.email || '')}</span></a>
            </div></div></div>` : ''}
        </div>
      </div>`;
    const go = () => P.newRequest(main && main.id).then(r => r && (location.href = 'requests?id=' + r.id));
    U.qs('#qNew').addEventListener('click', go);
    U.qs('#qNew2').addEventListener('click', go);
  }));
  @endverbatim
</script>
@endpush
