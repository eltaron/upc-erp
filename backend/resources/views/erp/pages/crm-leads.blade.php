@extends('layouts.app')

@section('title', 'العملاء المحتملون | UPC ERP')
@section('body')data-scope="erp" data-page="crm-leads"@endsection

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
  UPC.app.boot({ title: { ar: 'العملاء المحتملون', en: 'Leads' } }).then(() => UPC.app.render(() => {
    const U = UPC, A = U.app, C = U.crm, tr = U.tr, e = U.esc;
    const me = A.user() || {};
    let r = null;
    r = A.resource({
      coll: 'crmLeads', icon: 'fa-solid fa-bullseye', importable: true, pageSize: 25,
      title: { ar: 'العملاء المحتملون', en: 'Leads' },
      sub: { ar: 'قائمة العملاء المتوقعة (مقاولون، مكاتب هندسية، مطورون…) مستوردة من ملف Excel الخاص بالشركة.', en: 'Prospect list (contractors, engineering offices, developers…) imported from the company Excel file.' },
      addText: { ar: 'فرصة جديدة', en: 'New lead' },
      search: ['name', 'phone', 'notes', 'category'],
      defaults: () => ({ status: 'new', source: 'manual', owner: me.id, list: tr('يدوي', 'Manual') }),
      fields: [
        { k: 'name', l: { ar: 'الاسم / الجهة', en: 'Name / organisation' }, req: true, col: 12 },
        { k: 'category', l: { ar: 'التصنيف', en: 'Category' } },
        { k: 'phone', l: { ar: 'الجوال', en: 'Mobile' }, type: 'tel' },
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, type: 'status', options: A.OPT.lead, req: true },
        { k: 'list', l: { ar: 'القائمة', en: 'List' }, render: x => x.list ? `<span class="tag">${e(x.list)}</span>` : '—' },
        { k: 'owner', l: { ar: 'المسؤول', en: 'Owner' }, type: 'relation', options: C.users, render: x => C.avatar(x.owner) },
        { k: 'source', l: { ar: 'المصدر', en: 'Source' }, hideInList: true },
        { k: 'notes', l: { ar: 'ملاحظات', en: 'Notes' }, type: 'textarea', hideInList: true }
      ],
      filters: [
        { k: 'status', l: { ar: 'الحالة', en: 'Status' }, options: A.OPT.lead },
        { k: 'category', l: { ar: 'التصنيف', en: 'Category' }, options: () => C.distinct('crmLeads', 'category', 30) },
        { k: 'list', l: { ar: 'القائمة', en: 'List' }, options: () => C.distinct('crmLeads', 'list') }
      ],
      toolbar: `<select class="fc sel" id="bulkStatus" style="display:none"><option value="">${tr('تغيير حالة المحدد…', 'Set status for selected…')}</option>${A.OPT.lead.map(o => `<option value="${o.v}">${e(U.t(o.l))}</option>`).join('')}</select>`,
      kpis: all => {
        const c = k => all.filter(l => l.status === k).length;
        return [
          { icon: 'fa-solid fa-bullseye', label: { ar: 'إجمالي الفرص', en: 'Total leads' }, value: U.fmt.num(all.length), dark: true },
          { icon: 'fa-solid fa-star', label: { ar: 'جديد', en: 'New' }, value: U.fmt.num(c('new')) },
          { icon: 'fa-brands fa-whatsapp', label: { ar: 'تم التواصل', en: 'Contacted' }, value: U.fmt.num(c('contacted')), sub: Math.round(c('contacted') / Math.max(1, all.length) * 100) + '%' },
          { icon: 'fa-solid fa-reply', label: { ar: 'تفاعل / مؤهل', en: 'Responded / qualified' }, value: U.fmt.num(c('responded') + c('qualified')) }
        ];
      },
      actions: [
        { icon: 'fa-brands fa-whatsapp', title: { ar: 'واتساب', en: 'WhatsApp' }, run: x => {
          if (!x.phone) return U.toast(tr('غير متاح لهذا السجل', 'Not applicable for this record'), 'info');
          C.wa(x.phone, tr('السلام عليكم، معكم شركة الترا بروجرس للمقاولات (UPC) — نود تعريفكم بخدماتنا في المقاولات العامة وأعمال MEP والطاقة الشمسية.', 'Hello, this is Ultra Progress Contracting (UPC) — we would like to introduce our general contracting, MEP and solar services.'));
          if (x.status === 'new') U.store.update('crmLeads', x.id, { status: 'contacted' });
          U.store.insert('activities', { type: 'whatsapp', subject: tr('واتساب: ', 'WhatsApp: ') + x.name, related: '', owner: me.id, date: new Date().toISOString().slice(0, 10), done: true });
        } },
        { icon: 'fa-solid fa-phone-volume', title: { ar: 'تعيين: تم التواصل', en: 'Mark contacted' }, run: x => { if (x.status !== 'new') return U.toast(tr('غير متاح لهذا السجل', 'Not applicable for this record'), 'info'); U.store.update('crmLeads', x.id, { status: 'contacted' }); U.toast(tr('تم التحديث', 'Updated')); } },
        { icon: 'fa-solid fa-arrow-right-arrow-left', title: { ar: 'تحويل إلى صفقة', en: 'Convert to deal' }, run: async x => {
          if (x.status === 'qualified') return U.toast(tr('تم تحويلها مسبقاً إلى صفقة', 'Already converted to a deal'), 'info');
          if (!(await U.confirm(tr('تحويل إلى صفقة؟', 'Convert to deal?'), x.name))) return;
          const d = U.store.insert('deals', { title: x.name + ' — ' + tr('فرصة جديدة', 'New opportunity'), company: x.name, value: 0, stage: 'qualified', probability: C.PROB.qualified, owner: x.owner || me.id, close: new Date(Date.now() + 45 * 864e5).toISOString().slice(0, 10), source: 'excel-list', notes: [x.category, x.phone, x.notes].filter(Boolean).join(' · '), leadId: x.id });
          U.store.update('crmLeads', x.id, { status: 'qualified', dealId: d.id });
          Swal.fire({ icon: 'success', title: tr('تم إنشاء الصفقة', 'Deal created'), html: `<a href="crm-pipeline" class="bt or mt-2">${tr('فتح مسار الصفقات', 'Open pipeline')}</a>`, showConfirmButton: false, timer: 4000 });
        } },
        { icon: 'fa-solid fa-calendar-plus', title: { ar: 'تسجيل نشاط', en: 'Log activity' }, run: x => C.addActivity({ subject: x.name, type: 'call' }) }
      ],
      afterRender: () => {
        const bs = U.qs('#bulkStatus'); if (!bs) return;
        bs.style.display = r && r.state.sel.size ? '' : 'none';
      }
    });
    // bulk status
    const bs = U.qs('#bulkStatus');
    document.addEventListener('change', ev => { if (ev.target.matches('#rsTable .cbx')) bs.style.display = r.state.sel.size ? '' : 'none'; });
    bs.addEventListener('change', () => {
      if (!bs.value) return; const ids = r.state.sel;
      U.store.set('crmLeads', U.store.all('crmLeads').map(l => ids.has(String(l.id)) ? Object.assign(l, { status: bs.value }) : l));
      U.toast(tr('تم تحديث ', 'Updated ') + ids.size); ids.clear(); bs.value = ''; r.draw();
    });
    if (U.param('new')) { history.replaceState(null, '', 'crm-leads'); r.edit(null); }
  }));
  @endverbatim
</script>
@endpush
