@extends('layouts.app')

@section('title', 'جهات الاتصال | UPC ERP')
@section('body')data-scope="erp" data-page="crm-contacts"@endsection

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
  UPC.app.boot({ title: { ar: 'جهات الاتصال', en: 'Contacts' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc;
    // company id → name map (fast rendering for 1,371 rows)
    const coName = () => { const m = {}; U.store.all('crmCompanies').forEach(c => (m[c.id] = c.name)); return m; };
    let names = coName();
    A.resource({
      coll: 'crmContacts', icon: 'fa-solid fa-address-book', importable: true, pageSize: 25,
      title: { ar: 'جهات الاتصال', en: 'Contacts' },
      sub: { ar: 'مدراء مشاريع ومشتريات ومهندسون في شركات المقاولات — من ملف Customer List.', en: 'Project, procurement and engineering managers at contracting companies — from the Customer List file.' },
      addText: { ar: 'جهة اتصال', en: 'New contact' },
      search: ['name', 'company', 'title', 'email', 'phone'],
      sort: { k: 'company', dir: 'asc' },
      defaults: () => ({ location: 'Saudi Arabia' }),
      fields: [
        { k: 'name', l: { ar: 'الاسم', en: 'Name' }, req: true, render: x => `<div class="cell-main"><span class="av sm navy">${e(U.fmt.initials(x.name))}</span><span><b class="en">${e(x.name)}</b><small>${e(x.title || '')}</small></span></div>` },
        { k: 'companyId', l: { ar: 'الشركة', en: 'Company' }, type: 'relation', req: true, options: A.rel('crmCompanies', c => c.name), render: x => `<a href="crm-companies?q=${encodeURIComponent(names[x.companyId] || x.company || '')}" class="en">${e(names[x.companyId] || x.company || '—')}</a>`, sortBy: x => names[x.companyId] || x.company || '' },
        { k: 'title', l: { ar: 'المسمى الوظيفي', en: 'Job title' }, hideInList: true },
        { k: 'phone', l: { ar: 'الهاتف', en: 'Phone' }, type: 'tel' },
        { k: 'email', l: { ar: 'البريد', en: 'Email' }, type: 'email' },
        { k: 'location', l: { ar: 'الموقع', en: 'Location' } },
        { k: 'website', l: { ar: 'الموقع الإلكتروني', en: 'Website' }, type: 'url' }
      ],
      filters: [
        { k: 'companyId', l: { ar: 'الشركة', en: 'Company' }, options: A.rel('crmCompanies', c => c.name) },
        { k: 'title', l: { ar: 'المسمى', en: 'Title' }, options: () => C.distinct('crmContacts', 'title', 15) }
      ],
      kpis: all => [
        { icon: 'fa-solid fa-address-book', label: { ar: 'جهات الاتصال', en: 'Contacts' }, value: U.fmt.num(all.length), dark: true },
        { icon: 'fa-solid fa-building', label: { ar: 'الشركات', en: 'Companies' }, value: U.fmt.num(new Set(all.map(x => x.companyId)).size) },
        { icon: 'fa-solid fa-phone', label: { ar: 'لديهم هاتف', en: 'With phone' }, value: U.fmt.num(all.filter(x => x.phone).length) },
        { icon: 'fa-solid fa-envelope', label: { ar: 'لديهم بريد', en: 'With email' }, value: U.fmt.num(all.filter(x => x.email).length) }
      ],
      onSave: rec => { names = coName(); if (rec.companyId) U.store.update('crmContacts', rec.id, { company: names[rec.companyId] || rec.company }); },
      actions: [
        { icon: 'fa-solid fa-envelope', title: { ar: 'بريد', en: 'Email' }, run: x => { if (!x.email) return U.toast(tr('غير متاح لهذا السجل', 'Not applicable for this record'), 'info'); location.href = 'mailto:' + x.email; } },
        { icon: 'fa-solid fa-phone', title: { ar: 'اتصال', en: 'Call' }, run: x => C.call(x.phone) },
        { icon: 'fa-brands fa-whatsapp', title: { ar: 'واتساب', en: 'WhatsApp' }, run: x => C.wa(x.phone) },
        { icon: 'fa-solid fa-calendar-plus', title: { ar: 'نشاط', en: 'Activity' }, run: x => C.addActivity({ subject: x.name + ' — ' + (names[x.companyId] || x.company || ''), type: 'call' }) }
      ]
    });
  }));
  @endverbatim
</script>
@endpush
