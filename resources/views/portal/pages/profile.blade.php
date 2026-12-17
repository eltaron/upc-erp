@extends('layouts.app')

@section('title', 'الملف الشخصي | بوابة العملاء')
@section('body')data-scope="portal" data-page="profile"@endsection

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
  UPC.app.boot({ title: { ar: 'الملف الشخصي', en: 'Profile' } }).then(ctx => UPC.app.render(() => {
    const U = UPC, A = U.app, P = U.portal, e = U.esc, t = U.t, tr = U.tr;
    const c = P.client(), s = U.store.get('settings') || {};
    const fields = [
      { k: 'name', l: { ar: 'الاسم (إنجليزي)', en: 'Name (English)' }, req: true, ltr: true },
      { k: 'nameAr', l: { ar: 'الاسم (عربي)', en: 'Name (Arabic)' } },
      { k: 'contact', l: { ar: 'الشخص المسؤول', en: 'Contact person' } },
      { k: 'phone', l: { ar: 'الجوال', en: 'Mobile' }, type: 'tel', req: true },
      { k: 'email', l: { ar: 'البريد الإلكتروني', en: 'Email' }, type: 'email', req: true, help: { ar: 'يُستخدم لتسجيل الدخول', en: 'Used to sign in' } },
      { k: 'city', l: { ar: 'المدينة', en: 'City' } }
    ];
    const pw = [
      { k: 'cur', l: { ar: 'كلمة المرور الحالية', en: 'Current password' }, type: 'password', req: true, col: 12 },
      { k: 'next', l: { ar: 'كلمة المرور الجديدة', en: 'New password' }, type: 'password', req: true, help: { ar: '8 أحرف على الأقل', en: 'At least 8 characters' } },
      { k: 'confirm', l: { ar: 'تأكيد كلمة المرور', en: 'Confirm password' }, type: 'password', req: true }
    ];
    const name = U.isAr() && c.nameAr ? c.nameAr : c.name;
    ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-user', title: { ar: 'الملف الشخصي', en: 'Profile' }, sub: { ar: 'بيانات حسابك في بوابة العملاء.', en: 'Your client portal account details.' } }) + `
      <div class="grid-2">
        <div class="gap-y">
          <form class="pn" id="pfForm" novalidate><div class="pn-h"><h3><i class="fa-solid fa-id-card"></i>${tr('بيانات الحساب', 'Account details')}</h3></div>
            <div class="pn-b"><div class="row gx-3">${fields.map(f => A.fieldHTML(f, c[f.k])).join('')}</div></div>
            <div class="pn-f d-flex justify-content-end"><button class="bt or" type="submit"><i class="fa-solid fa-check"></i>${tr('حفظ التغييرات', 'Save changes')}</button></div></form>
          <form class="pn" id="pwForm" novalidate><div class="pn-h"><h3><i class="fa-solid fa-key"></i>${tr('تغيير كلمة المرور', 'Change password')}</h3></div>
            <div class="pn-b"><div class="row gx-3">${pw.map(f => A.fieldHTML(f, '')).join('')}</div><div id="pwErr" class="d-none" style="color:var(--bad);font-size:.85rem"></div></div>
            <div class="pn-f d-flex justify-content-end"><button class="bt" type="submit"><i class="fa-solid fa-lock"></i>${tr('تحديث كلمة المرور', 'Update password')}</button></div></form>
        </div>
        <div class="gap-y">
          <div class="pn navy"><div class="pn-b text-center py-4">
            <span class="av mx-auto mb-3" style="width:72px;height:82px;font-size:1.3rem">${e(U.fmt.initials(c.name))}</span>
            <h3 style="font-size:1.2rem;margin:0">${e(name || '')}</h3>
            <small style="color:rgba(255,255,255,.6)" class="en">${e(c.email || '')}</small>
            <div class="d-flex justify-content-center gap-4 mt-3">
              <div class="stat-mini"><b style="color:#fff">${P.jobs().length}</b><small style="color:rgba(255,255,255,.6)">${tr('مشاريع', 'Projects')}</small></div>
              <div class="stat-mini"><b style="color:#fff">${P.requests().length}</b><small style="color:rgba(255,255,255,.6)">${tr('طلبات', 'Requests')}</small></div>
            </div></div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-globe"></i>${tr('اللغة', 'Language')}</h3></div>
            <div class="pn-b"><div class="seg"><button data-l="ar" class="${U.isAr() ? 'on' : ''}">العربية</button><button data-l="en" class="${U.isAr() ? '' : 'on'}">English</button></div></div></div>
          <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-building"></i>${tr('تواصل مع UPC', 'Contact UPC')}</h3></div>
            <div class="pn-b contact-card">
              <a href="tel:${e(String(s.phone || '').replace(/\s/g, ''))}"><i class="fa-solid fa-phone"></i><span class="ltr">${e(s.phone || '')}</span></a>
              <a href="https://wa.me/${e(s.whatsapp || '')}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i>${tr('واتساب', 'WhatsApp')}</a>
              <a href="mailto:${e(s.email || '')}"><i class="fa-regular fa-envelope"></i><span class="en">${e(s.email || '')}</span></a>
              <a href="../"><i class="fa-solid fa-earth-asia"></i>${tr('الموقع الإلكتروني', 'Website')}</a>
              <p class="muted mb-0 mt-1" style="font-size:.82rem"><i class="fa-solid fa-location-dot" style="color:var(--orange)"></i> ${e(t(s.address))}</p>
            </div></div>
        </div>
      </div>`;
    U.qs('#pfForm').addEventListener('submit', ev => {
      ev.preventDefault();
      const v = A.readForm(ev.target, fields); if (!v) return;
      // the server validates (unique email…) and returns the saved record
      const saved = U.store.update('clients', c.id, v); if (!saved) return;
      Object.assign(UPC_BOOT.user, { name: U.isAr() && saved.nameAr ? saved.nameAr : saved.name, email: saved.email });
      U.toast(tr('تم حفظ البيانات', 'Details saved')); document.dispatchEvent(new CustomEvent('upc:lang')); // rebuild shell (name in sidebar/topbar) + page
    });
    U.qs('#pwForm').addEventListener('submit', ev => {
      ev.preventDefault();
      const v = A.readForm(ev.target, pw); const err = U.qs('#pwErr'); if (!v) return;
      let msg = '';
      if (v.next.length < 8) msg = tr('كلمة المرور الجديدة قصيرة (8 أحرف على الأقل)', 'New password is too short (min 8 characters)');
      else if (v.next !== v.confirm) msg = tr('كلمتا المرور غير متطابقتين', 'Passwords do not match');
      if (!msg) {   // the current password is verified on the server
        const r = U.api('PUT', 'portal/api/clients/' + c.id, { password: v.next, currentPassword: v.cur });
        if (!r.ok) msg = (r.data && r.data.errors && Object.values(r.data.errors).flat()[0]) || (r.data && r.data.message) || tr('تعذّر تحديث كلمة المرور', 'Could not update the password');
      }
      err.textContent = msg; err.classList.toggle('d-none', !msg);
      if (msg) return;
      ev.target.reset(); U.toast(tr('تم تحديث كلمة المرور', 'Password updated'));
    });
    U.qsa('[data-l]').forEach(b => b.addEventListener('click', () => U.setLang(b.dataset.l)));
  }));
  @endverbatim
</script>
@endpush
