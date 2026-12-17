@extends('layouts.app')

@section('title', 'الشركات | UPC ERP')
@section('body')data-scope="erp" data-page="crm-companies"@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/erp-crm.css') }}">
@endpush

@section('content')
  <div id="appContent"></div>
  <div class="offcanvas offcanvas-start co-drawer" tabindex="-1" id="coDrawer" style="width:min(520px,100vw)">
    <div class="offcanvas-header"><h5 class="modal-title" id="coTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="close"></button></div>
    <div class="offcanvas-body" id="coBody"></div>
  </div>

  
  
  
  
  
  
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/crm.js') }}"></script>
<script>
@verbatim
  UPC.app.boot({ title: { ar: 'الشركات', en: 'Companies' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc;
    // live contact counts
    const counts = () => { const m = {}; U.store.all('crmContacts').forEach(c => (m[c.companyId] = (m[c.companyId] || 0) + 1)); return m; };
    let cnt = counts();
    const deals = name => U.store.all('deals').filter(d => (d.company || '').toLowerCase() === String(name).toLowerCase());
    A.resource({
      coll: 'crmCompanies', icon: 'fa-solid fa-building', importable: true,
      title: { ar: 'الشركات', en: 'Companies' }, sub: { ar: 'حسابات الشركات في CRM مع جهات الاتصال والصفقات المرتبطة بها.', en: 'CRM company accounts with their linked contacts and deals.' },
      addText: { ar: 'شركة جديدة', en: 'New company' }, sort: { k: 'contacts', dir: 'desc' },
      search: ['name', 'website', 'city', 'industry'],
      defaults: () => ({ status: 'prospect', industry: 'Contracting', city: 'Saudi Arabia', source: 'manual' }),
      fields: [
        { k: 'name', l: { ar: 'اسم الشركة', en: 'Company name' }, req: true, col: 12, render: x => `<div class="cell-main"><span class="av sm">${e(U.fmt.initials(x.name))}</span><span><a href="#" class="tt en" data-co="${e(x.id)}">${e(x.name)}</a><small>${e(x.industry || '')}</small></span></div>` },
        { k: 'website', l: { ar: 'الموقع الإلكتروني', en: 'Website' }, type: 'url' },
        { k: 'industry', l: { ar: 'القطاع', en: 'Industry' }, hideInList: true },
        { k: 'city', l: { ar: 'المدينة', en: 'City' }, render: x => `<span class="en text-nowrap">${e(x.city || '—')}</span>` },
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, type: 'status', options: C.COMPANY_STATUS, req: true },
        { k: 'contacts', l: { ar: 'جهات الاتصال', en: 'Contacts' }, type: 'number', hideInForm: true, render: x => `<span class="num">${cnt[x.id] || 0}</span>`, sortBy: x => cnt[x.id] || 0 },
        { k: 'deals', l: { ar: 'الصفقات', en: 'Deals' }, virtual: true, hideInForm: true, sortable: false, render: x => { const d = deals(x.name); return d.length ? `<span class="bd or plain">${d.length}</span>` : '—'; } },
        { k: 'notes', l: { ar: 'ملاحظات', en: 'Notes' }, type: 'textarea', hideInList: true }
      ],
      filters: [{ k: 'status', l: { ar: 'الحالة', en: 'Status' }, options: C.COMPANY_STATUS }],
      kpis: all => [
        { icon: 'fa-solid fa-building', label: { ar: 'الشركات', en: 'Companies' }, value: U.fmt.num(all.length), dark: true },
        { icon: 'fa-solid fa-handshake', label: { ar: 'عملاء', en: 'Customers' }, value: all.filter(c => c.status === 'customer').length },
        { icon: 'fa-solid fa-address-book', label: { ar: 'جهات الاتصال', en: 'Contacts' }, value: U.fmt.num(U.store.all('crmContacts').length) }
      ],
      actions: [
        { icon: 'fa-solid fa-eye', title: { ar: 'تفاصيل', en: 'Details' }, run: x => drawer(x) },
        { icon: 'fa-solid fa-users', title: { ar: 'عرض جهات الاتصال', en: 'View contacts' }, run: x => { location.href = 'crm-contacts?q=' + encodeURIComponent(x.name); } }
      ],
      afterRender: () => U.qsa('[data-co]').forEach(a => a.addEventListener('click', ev => { ev.preventDefault(); drawer(U.store.find('crmCompanies', a.dataset.co)); })),
      onSave: () => { cnt = counts(); }
    });

    function drawer(co) {
      const people = U.store.all('crmContacts').filter(c => String(c.companyId) === String(co.id));
      const ds = deals(co.name);
      U.qs('#coTitle').innerHTML = `<i class="fa-solid fa-building"></i><span class="en">${e(co.name)}</span>`;
      U.qs('#coBody').innerHTML = `
        <dl class="dl mb-4"><dt>${tr('الحالة', 'Status')}</dt><dd>${A.badge(C.COMPANY_STATUS, co.status)}</dd>
          <dt>${tr('الموقع', 'Website')}</dt><dd>${co.website ? `<a class="en" target="_blank" rel="noopener" href="${e(/^https?:/.test(co.website) ? co.website : 'https://' + co.website)}">${e(co.website)}</a>` : '—'}</dd>
          <dt>${tr('المدينة', 'City')}</dt><dd>${e(co.city || '—')}</dd><dt>${tr('المصدر', 'Source')}</dt><dd>${e(co.source || '—')}</dd></dl>
        <div class="d-flex gap-2 mb-4"><button class="bt sm or" id="coDeal"><i class="fa-solid fa-plus"></i>${tr('صفقة لهذه الشركة', 'Deal for this company')}</button><a class="bt sm gh" href="crm-contacts?q=${encodeURIComponent(co.name)}"><i class="fa-solid fa-users"></i>${tr('جهات الاتصال', 'Contacts')}</a></div>
        <h6 class="mb-2">${tr('الصفقات', 'Deals')} <span class="muted num">(${ds.length})</span></h6>
        <ul class="list-x mb-4">${ds.length ? ds.map(d => `<li><span class="li-ic"><i class="fa-solid fa-diagram-next"></i></span><div class="li-b"><b>${e(d.title)}</b><small>${U.fmt.money(d.value)}</small></div>${A.badge(A.OPT.stage, d.stage)}</li>`).join('') : `<li class="muted">${tr('لا توجد صفقات', 'No deals yet')}</li>`}</ul>
        <h6 class="mb-2">${tr('جهات الاتصال', 'Contacts')} <span class="muted num">(${people.length})</span></h6>
        <ul class="list-x">${people.slice(0, 60).map(p => `<li><span class="av sm navy">${e(U.fmt.initials(p.name))}</span><div class="li-b"><b class="en">${e(p.name)}</b><small>${e(p.title || '')}${p.phone ? ' · <span class="ltr">' + e(p.phone) + '</span>' : ''}</small></div>
          ${p.phone ? `<button class="ia" data-wa="${e(p.phone)}" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></button>` : ''}${p.email ? `<a class="ia" href="mailto:${e(p.email)}" title="Email"><i class="fa-solid fa-envelope"></i></a>` : ''}</li>`).join('')}</ul>`;
      U.qsa('#coBody [data-wa]').forEach(b => b.addEventListener('click', () => C.wa(b.dataset.wa)));
      U.qs('#coDeal').addEventListener('click', async () => { bootstrap.Offcanvas.getOrCreateInstance('#coDrawer').hide(); const d = await A.formModal({ title: tr('صفقة جديدة', 'New deal'), icon: 'fa-solid fa-diagram-next', fields: C.dealFields(), record: { company: co.name, stage: 'lead', probability: 10, owner: (A.user() || {}).id, title: co.name + ' — ' } }); if (d) { U.store.insert('deals', d); U.toast(tr('تمت إضافة الصفقة', 'Deal created')); } });
      bootstrap.Offcanvas.getOrCreateInstance('#coDrawer').show();
    }
  }));
  @endverbatim
</script>
@endpush
