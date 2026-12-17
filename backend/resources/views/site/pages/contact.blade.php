@extends('layouts.site')

@section('title', tr('تواصل معنا — اطلب عرض سعر | الترا بروجرس للمقاولات', 'Contact Us — Request a Quote | Ultra Progress Contracting'))
@section('description', tr('تواصل مع الترا بروجرس للمقاولات في الخبر: هاتف وواتساب 966551261510+، البريد info@ultra-progress.com، أو اطلب عرض سعر عبر النموذج.', 'Contact Ultra Progress Contracting in Al Khobar: phone & WhatsApp +966 55 126 1510, email info@ultra-progress.com, or request a quote through the form.'))
@section('body')data-page="contact" data-title-en="Contact Us — Request a Quote | Ultra Progress Contracting"@endsection

@section('content')
  <div id="site-header"></div>

  <main id="main">
    <div id="hero"></div>

    <section class="section" style="padding-top:calc(var(--section-y) * .5)">
      <div class="container">
        <div class="contact-shell" data-reveal>
          <aside class="contact-aside" id="aside"></aside>
          <div class="contact-form">
            <form id="cForm" novalidate>
              <h3 class="title-md mb-1" data-en="Request a quote">اطلب عرض سعر</h3>
              <p class="muted mb-4" data-en="Tell us about your project — our team replies within one working day.">أخبرنا عن مشروعك — يرد فريقنا خلال يوم عمل واحد.</p>
              <div class="row gx-4">
                <div class="col-md-6"><div class="field"><input id="cName" name="name" placeholder=" " required autocomplete="name"><label for="cName" data-en="Full name *">الاسم الكامل *</label><i class="f-ic fa-regular fa-user"></i><span class="bar"></span><div class="f-err" data-en="Please enter your name">يرجى إدخال الاسم</div></div></div>
                <div class="col-md-6"><div class="field"><input id="cCompany" name="company" placeholder=" " autocomplete="organization"><label for="cCompany" data-en="Company">الشركة / الجهة</label><i class="f-ic fa-regular fa-building"></i><span class="bar"></span></div></div>
                <div class="col-md-6"><div class="field"><input id="cPhone" name="phone" type="tel" dir="ltr" placeholder=" " required autocomplete="tel"><label for="cPhone" data-en="Mobile *">رقم الجوال *</label><i class="f-ic fa-solid fa-phone"></i><span class="bar"></span><div class="f-err" data-en="Please enter a valid phone">يرجى إدخال رقم صحيح</div></div></div>
                <div class="col-md-6"><div class="field"><input id="cEmail" name="email" type="email" dir="ltr" placeholder=" " autocomplete="email"><label for="cEmail" data-en="Email">البريد الإلكتروني</label><i class="f-ic fa-regular fa-envelope"></i><span class="bar"></span><div class="f-err" data-en="Invalid email">بريد غير صحيح</div></div></div>
                <div class="col-12"><div class="field"><select id="cService" name="service" required></select><label for="cService" data-en="Required service *">الخدمة المطلوبة *</label><i class="f-ic fa-solid fa-gears"></i><span class="bar"></span><div class="f-err" data-en="Please choose a service">يرجى اختيار الخدمة</div></div></div>
              </div>
              <span class="choice-title" data-en="Project type">نوع المشروع</span>
              <div class="choice-row" id="cTypes"></div>
              <div class="field"><textarea id="cMsg" name="message" placeholder=" " required></textarea><label for="cMsg" data-en="Project details *">تفاصيل المشروع *</label><i class="f-ic fa-regular fa-message"></i><span class="bar"></span><div class="f-err" data-en="Please describe your project">يرجى كتابة تفاصيل المشروع</div></div>
              <button type="submit" class="btn-x orange" data-magnetic=".15"><span data-en="Send request">إرسال الطلب</span><span class="ic"><i class="fa-solid fa-paper-plane"></i></span></button>
            </form>
          </div>
        </div>
      </div>
    </section>

    <section class="section section-sand pattern-bg" style="padding-top:calc(var(--section-y) * .6)">
      <div class="container">
        <div class="sec-head split">
          <div data-reveal>
            <div class="kicker"><span class="k-num">◇</span><span data-en="Visit us">زورونا</span></div>
            <h2 class="title-lg mb-0" data-en="Al Khobar, <span class='accent-word'>Eastern Province</span>">الخبر، <span class="accent-word">المنطقة الشرقية</span></h2>
          </div>
          <a class="btn-x ghost" id="mapLink" target="_blank" rel="noopener" data-reveal><span data-en="Open in Google Maps">فتح في خرائط Google</span><span class="ic"><i class="fa-solid fa-map-location-dot"></i></span></a>
        </div>
        <div class="map-wrap" data-reveal id="map"></div>
      </div>
    </section>
  </main>

  <div id="site-footer"></div>

  
  
  
  
  
  
  
  
  
@endsection

@push('scripts')
<script>
@verbatim
  UPC.page(function () {
    const U = UPC, ui = U.ui, t = U.t, e = U.esc, s = U.store.get('settings');
    const tel = (s.phone || '').replace(/\s/g, '');

    U.qs('#hero').innerHTML = ui.pageHero({
      num: '06', kicker: U.tr('تواصل معنا', 'Contact'),
      title: U.tr('لنبنِ *معاً*\nمشروعك القادم', "Let's *build*\nyour next project"),
      text: U.tr('جاهزون لتحويل رؤيتك إلى واقع. تواصل معنا هاتفياً أو عبر واتساب أو أرسل تفاصيل مشروعك.', 'Ready to turn your vision into reality. Call, WhatsApp or send us your project details.'),
      crumbs: [{ label: U.tr('تواصل معنا', 'Contact') }]
    });

    U.qs('#aside').innerHTML = `
      <div class="kicker"><span class="k-num">UPC</span><span>${U.tr('معلومات التواصل', 'Contact details')}</span></div>
      <h3 class="title-md">${e(t(s.name))}</h3>
      <p>${e(t(s.tagline))}</p>
      <div class="ca-item"><span class="ca-ic"><i class="fa-solid fa-phone"></i></span><div><small>${U.tr('الهاتف', 'Phone')}</small><a href="tel:${e(tel)}" class="ltr">${e(s.phone)}</a></div></div>
      <div class="ca-item"><span class="ca-ic"><i class="fa-brands fa-whatsapp"></i></span><div><small>${U.tr('واتساب', 'WhatsApp')}</small><a href="https://wa.me/${e(s.whatsapp)}" target="_blank" rel="noopener" class="ltr">+${e(s.whatsapp)}</a></div></div>
      <div class="ca-item"><span class="ca-ic"><i class="fa-regular fa-envelope"></i></span><div><small>${U.tr('البريد الإلكتروني', 'Email')}</small><a href="mailto:${e(s.email)}">${e(s.email)}</a>${s.email2 ? `<br><a href="mailto:${e(s.email2)}" style="font-size:.85rem;opacity:.8">${e(s.email2)}</a>` : ''}</div></div>
      <div class="ca-item"><span class="ca-ic"><i class="fa-solid fa-location-dot"></i></span><div><small>${U.tr('العنوان', 'Address')}</small><span>${e(t(s.address))}</span></div></div>
      <div class="ca-item" style="border-bottom:0"><span class="ca-ic"><i class="fa-solid fa-globe"></i></span><div><small>${U.tr('الموقع الإلكتروني', 'Website')}</small><a href="https://${e(s.website)}" target="_blank" rel="noopener" class="en">${e(s.website)}</a></div></div>
      <div class="ca-docs">
        <div><small>${U.tr('الرقم الوطني الموحد', 'Unified No.')}</small><b>${e(s.crNumber)}</b></div>
        <div><small>${U.tr('العنوان المختصر', 'Short address')}</small><b>${e(s.shortAddress)}</b></div>
      </div>`;

    const sel = U.qs('#cService');
    sel.innerHTML = `<option value="" disabled selected hidden></option>` + U.store.all('services').map(v => `<option value="${e(v.id)}">${e(t(v.title))}</option>`).join('') + `<option value="other">${U.tr('أخرى', 'Other')}</option>`;
    const pre = U.param('service'); if (pre && sel.querySelector(`option[value="${CSS.escape(pre)}"]`)) sel.value = pre;
    sel.classList.toggle('filled', !!sel.value);

    const types = [['residential', 'سكني', 'Residential'], ['commercial', 'تجاري', 'Commercial'], ['industrial', 'صناعي', 'Industrial'], ['government', 'حكومي', 'Government'], ['maintenance', 'صيانة', 'Maintenance']];
    U.qs('#cTypes').innerHTML = types.map(([v, a, b], i) => `<input type="radio" name="type" id="ty${i}" value="${v}" ${i === 0 ? 'checked' : ''}><label for="ty${i}">${U.tr(a, b)}</label>`).join('');

    const mapQ = encodeURIComponent('Al Jisr, Al Khobar 34714, Saudi Arabia');
    U.qs('#mapLink').href = 'https://www.google.com/maps/search/?api=1&query=' + mapQ;
    U.qs('#map').innerHTML = `<iframe class="map-frame" src="${e(s.mapEmbed || ('https://www.google.com/maps?q=' + mapQ + '&output=embed'))}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="${U.tr('موقع الشركة على الخريطة', 'Company location map')}" allowfullscreen></iframe>`;

    const form = U.qs('#cForm');
    form.onsubmit = ev => {
      ev.preventDefault();
      if (!U.validate(form)) return;
      const fd = new FormData(form), v = Object.fromEntries(fd.entries());
      const svc = U.store.all('services').find(x => String(x.id) === String(v.service));
      U.store.insert('inquiries', {
        name: v.name.trim(), company: (v.company || '').trim(), phone: v.phone.trim(), email: (v.email || '').trim(),
        service: v.service, serviceLabel: svc ? t(svc.title) : v.service, type: v.type, message: v.message.trim(),
        status: 'new', source: 'website', lang: U.lang(), date: new Date().toISOString()
      });
      // NOTE: no write to 'notifications'/'crmLeads' here — the website does not load seed-erp/seed-crm,
      // so writing those collections from here would replace the ERP seed. The ERP badges new inquiries itself.
      const done = () => { form.reset(); sel.classList.remove('filled'); U.qsa('.field.invalid', form).forEach(f => f.classList.remove('invalid')); };
      if (window.Swal) Swal.fire({ icon: 'success', title: U.tr('تم إرسال طلبك بنجاح', 'Your request has been sent'), text: U.tr('شكراً لتواصلك مع UPC، سيتواصل معك فريقنا قريباً.', 'Thank you for contacting UPC — our team will get back to you shortly.'), confirmButtonText: U.tr('حسناً', 'OK') }).then(done);
      else done();
    };
    U.qsa('.field input, .field textarea, .field select', form).forEach(i => i.addEventListener('input', () => i.closest('.field').classList.remove('invalid')));
  });
  @endverbatim
</script>
@endpush
