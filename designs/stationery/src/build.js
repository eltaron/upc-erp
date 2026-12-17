/* UPC stationery generator — writes one HTML per item (src/*.html) then prints each to PDF (../*.pdf)
 * and a PNG preview (../previews). Run from this folder:  node build.js        (only HTML: node build.js --html)
 */
const fs = require('fs');
const path = require('path');

const SRC = __dirname, OUT = path.resolve(__dirname, '..'), PREV = path.join(OUT, 'previews');
const C = {
  ar: 'شركة الترا بروجرس للمقاولات', en: 'Ultra Progress Contracting', short: 'UPC',
  tag: 'مقاولات عامة · أعمال كهروميكانيكية · طاقة شمسية',
  cr: '7039320465', vat: '312772425200003',
  addrAr: 'حي الجسر، مبنى 7518، الخبر 34714، المنطقة الشرقية، المملكة العربية السعودية',
  addrEn: 'Al Jisr Dist., Bldg 7518, Al Khobar 34714, Eastern Province, KSA',
  phone: '+966 55 126 1510', email: 'info@ultra-progress.com', web: 'contracting.ultra-progress.com'
};

/* ------------------------------------------------------------ building blocks */
const wm = (w, h, x, y, n = 3, op = 0.07) => {           // concentric arches watermark
  let p = '';
  for (let i = 0; i < n; i++) { const s = i * (w / (n * 2.6)), r = w / 2 - s; p += `<path d="M${s} ${h} V${w / 2} A${r} ${r} 0 0 1 ${w - s} ${w / 2} V${h}" stroke-width="${i ? 1 : 1.6}"/>`; }
  return `<svg class="wm" style="left:${x}mm;bottom:${y}mm;width:${w}mm;height:${h}mm;opacity:${op}" viewBox="0 0 ${w} ${h}">${p}</svg>`;
};
const header = (ar, en, small) => `
  <header class="hd">
    <div class="brand"><img src="assets/logo-dark.png" alt="UPC">
      <div class="names"><b>${C.ar}</b><span>${C.en}</span>${small ? '' : `<small>${C.tag}</small>`}</div></div>
    <div class="doc-title">${ar ? `<span class="t-ar">${ar}</span><span class="t-en">${en}</span>` : ''}</div>
  </header><div class="rule"></div>`;
const footer = () => `
  <footer class="ft">
    <div class="c">
      <span><i></i>${C.addrAr}</span>
      <span class="num"><i></i>${C.phone}</span><span class="num"><i></i>${C.email}</span><span class="num"><i></i>${C.web}</span>
    </div>
    <div class="reg">C.R. <b>${C.cr}</b><br>VAT <b>${C.vat}</b></div>
  </footer>`;
const chip = (ar, en, cls = '') => `<div class="chip ${cls}"><span class="l">${ar}</span><span class="le">${en}</span><span class="v"></span></div>`;
const dateChip = () => `<div class="chip date"><span class="l">التاريخ</span><span class="le">Date</span><span class="num" style="color:#A69E8F">___/___/_____ هـ</span><span class="num" style="color:#A69E8F">___/___/_____ م</span></div>`;
const field = (ar, en, extra = '') => `<div class="f" ${extra}><span class="lab"><b>${ar}</b><small>${en}</small></span><span class="line"></span></div>`;
const sig = (ar, en) => `<div class="sig"><div class="sp"></div><b>${ar}</b><small>${en}</small></div>`;
const table = (cols, rows) => `<table class="items"><thead><tr>${cols.map(([ar, en, w]) => `<th${w ? ` style="width:${w}"` : ''}>${ar}<small>${en}</small></th>`).join('')}</tr></thead>
  <tbody>${Array.from({ length: rows }, (_, i) => `<tr>${cols.map((_, j) => j === 0 ? `<td class="n">${i + 1}</td>` : '<td></td>').join('')}</tr>`).join('')}</tbody></table>`;
const totals = rows => `<div class="totals">${rows.map(([ar, en, g]) => `<div class="${g ? 'grand' : ''}"><span><b>${ar}</b><small>${en}</small></span><span class="v"></span></div>`).join('')}</div>`;
const doc = (title, size, pages, css = '') => `<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>${title}</title>
<link rel="stylesheet" href="base.css"><style>@page { size: ${size}; margin: 0 } ${css}</style></head><body>${pages}</body></html>`;

/* ------------------------------------------------------------ items */
const A4 = '210mm 297mm';
const items = {};

// 1. Letterhead
items.letterhead = { size: A4, html: doc('UPC Letterhead', A4, `
  <section class="page a4">${wm(150, 190, -40, 20, 4, .06)}${header()}
    <div class="body" style="gap:3mm">
      <div class="meta" style="justify-content:flex-start">${chip('الرقم', 'Ref.', 'no')}${dateChip()}${chip('المرفقات', 'Encl.')}</div>
    </div>${footer()}</section>`) };

// 2 + 3. vouchers (A5 landscape) — single and 2-up on A4 (original + copy)
const voucher = kind => {
  const R = kind === 'receipt';
  const t = R ? ['سند قبض', 'Receipt Voucher'] : ['سند صرف', 'Payment Voucher'];
  const who = R ? ['استلمنا من السيد / السادة', 'Received from Mr. / M/s'] : ['يصرف للسيد / السادة', 'Paid to Mr. / M/s'];
  return copy => `
  <section class="page a5l">${wm(95, 120, -20, 8, 3, .06)}
    ${copy ? `<div class="copy-tag ${copy === 'copy' ? 'copy' : ''}">${copy === 'copy' ? 'نسخة' : 'أصل'}<small>${copy === 'copy' ? 'COPY' : 'ORIGINAL'}</small></div>` : ''}
    ${header(t[0], t[1], true)}
    <div class="body">
      <div class="meta">${chip('رقم السند', 'No.', 'no')}${dateChip()}
        <div class="amount grow" style="height:10mm"><div class="cur">ر.س<small>SAR</small></div><div class="cell"><span>ريال</span></div><div class="cell sm"><span>هللة</span></div></div></div>
      ${field(...who)}
      ${field('مبلغ وقدره (كتابةً)', 'The sum of (in words)')}
      <div class="f"><div class="checks"><span class="lab"><b>طريقة ${R ? 'الدفع' : 'الصرف'}</b><small>${R ? 'Payment' : 'Paid by'}</small></span>
        <span class="ck">نقداً <small>Cash</small></span><span class="ck">شيك <small>Cheque</small></span><span class="ck">تحويل بنكي <small>Transfer</small></span></div>
        <span class="lab" style="margin-right:4mm"><b>رقم الشيك / الحوالة</b><small>Cheque / Ref. No.</small></span><span class="line"></span>
        <span class="lab"><b>البنك</b><small>Bank</small></span><span class="line"></span></div>
      ${field('وذلك عن', 'Being')}
      <div class="row">${field(R ? 'المشروع' : 'المشروع / مركز التكلفة', R ? 'Project' : 'Project / Cost centre')}${field(R ? 'رقم الفاتورة / العقد' : 'رقم الفاتورة / أمر الشراء', R ? 'Invoice / Contract ref.' : 'Invoice / PO ref.')}</div>
      <div class="sigs">${R
        ? sig('المستلم', 'Received by') + sig('المحاسب', 'Accountant') + sig('المدير المالي', 'Finance Manager')
        : sig('المستلم', 'Recipient') + sig('المحاسب', 'Accountant') + sig('المعتمد', 'Approved by')}
        <div class="stamp" style="width:19mm;height:19mm;flex:none">الختم<small>STAMP</small></div></div>
    </div>${footer()}</section>`;
};
for (const k of ['receipt', 'payment']) {
  const v = voucher(k), name = k === 'receipt' ? 'receipt-voucher' : 'payment-voucher';
  items[name + '-a5'] = { size: '210mm 148mm', html: doc(name, '210mm 148mm', v(null)) };
  items[name + '-2up-a4'] = { size: A4, html: doc(name + ' 2-up', A4, `<div style="width:210mm;height:297mm;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden">${v('orig').replace('page a5l', 'a5l page" style="page-break-after:auto')}<div class="cutline"><span>✂ CUT</span></div>${v('copy').replace('page a5l', 'a5l page" style="page-break-after:auto')}</div>`) };
}

// 4. Delivery & receipt note
items['delivery-receipt-note'] = { size: A4, html: doc('Delivery & Receipt Note', A4, `
  <section class="page a4">${wm(140, 180, -40, 20, 4, .05)}${header('إيصال تسليم واستلام', 'Delivery & Receipt Note')}
    <div class="body">
      <div class="meta">${chip('الرقم', 'No.', 'no')}${dateChip()}${chip('أمر الشراء / المرجع', 'PO / Ref.')}</div>
      <div class="row">
        <div class="box tint"><h4>المُسلِّم <em>Delivered by</em></h4>${field('الجهة', 'Company')}${field('اسم المندوب', 'Name')}${field('الجوال', 'Mobile')}</div>
        <div class="box tint"><h4>المُستلِم <em>Received by</em></h4>${field('المشروع / الموقع', 'Project / Site')}${field('اسم المستلم', 'Name')}${field('الوظيفة', 'Position')}</div>
      </div>
      <div class="checks"><span class="f" style="min-height:0"><span class="lab"><b>نوع الاستلام</b><small>Type</small></span></span>
        <span class="ck">مواد <small>Materials</small></span><span class="ck">معدات <small>Equipment</small></span><span class="ck">مستندات <small>Documents</small></span><span class="ck">أخرى <small>Other</small></span></div>
      ${table([['م', '#'], ['البيان / الوصف', 'Description', '46%'], ['الوحدة', 'Unit', '11%'], ['الكمية', 'Qty', '11%'], ['الحالة', 'Condition', '12%'], ['ملاحظات', 'Remarks']], 13)}
      ${field('ملاحظات عامة', 'General remarks')}<div class="f"><span class="line"></span></div><div class="f"><span class="line"></span></div>
      <div class="sigs" style="margin-top:auto;align-items:flex-end">${sig('توقيع المُسلِّم', 'Delivered by — signature')}${sig('توقيع المُستلِم', 'Received by — signature')}${sig('أمين المستودع / مهندس الموقع', 'Storekeeper / Site engineer')}<div class="stamp">الختم<small>STAMP</small></div></div>
    </div>${footer()}</section>`) };

// 5. Tax invoice (ZATCA)
const party = (ar, en, seller) => `<div class="box ${seller ? 'tint' : ''}"><h4>${ar} <em>${en}</em></h4>${seller
  ? `<div style="font-family:var(--ar);font-weight:700;color:var(--navy);font-size:9.2pt">${C.ar}</div>
     <div class="en" style="font-size:7.6pt;color:var(--para);text-align:right">${C.en}</div>
     <div style="font-size:7.8pt;color:var(--para);margin-top:1.2mm;line-height:1.7">
       <div><b style="color:var(--navy)">الرقم الضريبي</b> <span class="num">VAT ${C.vat}</span></div>
       <div><b style="color:var(--navy)">السجل التجاري</b> <span class="num">C.R. ${C.cr}</span></div>
       <div style="font-family:var(--ar)">${C.addrAr}</div></div>`
  : field('الاسم', 'Name') + field('الرقم الضريبي', 'VAT No.') + field('السجل التجاري', 'C.R. No.') + field('العنوان', 'Address')}</div>`;
items['tax-invoice'] = { size: A4, html: doc('Tax Invoice', A4, `
  <section class="page a4">${wm(140, 180, -40, 20, 4, .05)}${header('فاتورة ضريبية', 'Tax Invoice')}
    <div class="body" style="gap:3.4mm">
      <div class="meta">${chip('رقم الفاتورة', 'Invoice No.', 'no')}${chip('تاريخ الإصدار', 'Issue date')}${chip('تاريخ التوريد', 'Supply date')}</div>
      <div class="row" style="align-items:stretch">${party('بيانات البائع', 'Seller', true)}${party('بيانات المشتري', 'Buyer')}
        <div class="box" style="flex:none;width:36mm;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.5mm">
          <div style="width:28mm;height:28mm;border:.35mm dashed #BFB6A6;border-radius:2mm;display:flex;align-items:center;justify-content:center;color:#A69E8F;font-family:Inter;font-size:7pt">QR</div>
          <small style="font-family:var(--ar);color:var(--grey);font-size:6.8pt;text-align:center">رمز الاستجابة السريعة<br><span class="en">ZATCA QR code</span></small></div></div>
      <div class="row">${field('المشروع', 'Project')}${field('رقم العقد / أمر الشراء', 'Contract / PO No.')}</div>
      ${table([['م', '#'], ['البيان', 'Description', '34%'], ['الكمية', 'Qty', '8%'], ['سعر الوحدة', 'Unit price', '11%'], ['المبلغ الخاضع للضريبة', 'Taxable amount', '13%'], ['نسبة الضريبة', 'VAT %', '8%'], ['مبلغ الضريبة', 'VAT amount', '11%'], ['الإجمالي شامل الضريبة', 'Total incl. VAT']], 10)}
      <div class="row" style="align-items:flex-start">
        <div style="display:flex;flex-direction:column;gap:2mm">${field('المبلغ كتابةً', 'Amount in words')}
          <div class="box tint" style="font-size:7.8pt"><h4>بيانات التحويل البنكي <em>Bank details</em></h4>${field('البنك', 'Bank')}${field('رقم الآيبان', 'IBAN')}</div></div>
        <div style="flex:none">${totals([['الإجمالي غير شامل الضريبة', 'Total excl. VAT'], ['الخصم', 'Discount'], ['ضريبة القيمة المضافة <span class="num">15%</span>', 'VAT 15%'], ['الإجمالي المستحق', 'Total amount due', 1]])}</div>
      </div>
      <div class="sigs" style="margin-top:auto;align-items:flex-end">${sig('أعدّها', 'Prepared by')}${sig('المحاسب', 'Accountant')}${sig('توقيع المستلم', 'Received by')}<div class="stamp">الختم<small>STAMP</small></div></div>
    </div>${footer()}</section>`) };

// 6. Quotation
items.quotation = { size: A4, html: doc('Quotation', A4, `
  <section class="page a4">${wm(140, 180, -40, 20, 4, .05)}${header('عرض سعر', 'Quotation')}
    <div class="body" style="gap:3.2mm">
      <div class="meta">${chip('رقم العرض', 'Quotation No.', 'no')}${dateChip()}${chip('صالح حتى', 'Valid until')}</div>
      <div class="row"><div class="box tint">${field('السادة', 'To M/s')}${field('عناية', 'Attention')}${field('الجوال / البريد', 'Mobile / Email')}</div>
        <div class="box tint">${field('المشروع', 'Project')}${field('الموقع', 'Location')}${field('مرجع الطلب', 'Enquiry ref.')}</div></div>
      ${field('الموضوع', 'Subject')}
      <p class="ar" style="color:var(--para);font-size:8.6pt">تحية طيبة وبعد، يسرّنا أن نقدّم لكم عرض السعر التالي وفقاً لطلبكم: <span class="en" style="color:var(--grey);font-size:7.4pt">— We are pleased to submit our quotation as follows:</span></p>
      ${table([['م', '#'], ['البيان', 'Description', '46%'], ['الوحدة', 'Unit', '9%'], ['الكمية', 'Qty', '9%'], ['سعر الوحدة', 'Unit price', '13%'], ['الإجمالي', 'Amount']], 10)}
      <div class="row" style="align-items:flex-start">
        <div class="terms"><h4 style="font-family:var(--ar);color:var(--navy);font-size:9pt;margin-bottom:1mm">الشروط والأحكام <em style="font-family:Playfair;color:var(--orange);font-weight:500;font-size:8.4pt">Terms &amp; conditions</em></h4>
          <ol><li>شروط الدفع: </li><li>مدة التنفيذ: </li><li>الأسعار بالريال السعودي وغير شاملة ضريبة القيمة المضافة ما لم يُذكر خلاف ذلك.</li><li>صلاحية العرض: ____ يوماً من تاريخه.</li><li></li></ol></div>
        <div style="flex:none">${totals([['الإجمالي', 'Subtotal'], ['الخصم', 'Discount'], ['ضريبة القيمة المضافة <span class="num">15%</span>', 'VAT 15%'], ['الإجمالي النهائي', 'Grand total', 1]])}</div>
      </div>
      <div class="sigs" style="margin-top:auto;align-items:flex-end">${sig('مقدّم العرض', 'Submitted by')}${sig('المدير العام', 'General Manager')}${sig('موافقة العميل', 'Client acceptance')}<div class="stamp">الختم<small>STAMP</small></div></div>
    </div>${footer()}</section>`) };

// 7. Purchase order
items['purchase-order'] = { size: A4, html: doc('Purchase Order', A4, `
  <section class="page a4">${wm(140, 180, -40, 20, 4, .05)}${header('أمر شراء', 'Purchase Order')}
    <div class="body" style="gap:3.2mm">
      <div class="meta">${chip('رقم أمر الشراء', 'PO No.', 'no')}${dateChip()}${chip('رقم عرض المورد', 'Supplier quote')}</div>
      <div class="row"><div class="box tint"><h4>المورد <em>Supplier</em></h4>${field('اسم المورد', 'Name')}${field('الرقم الضريبي', 'VAT No.')}${field('الشخص المسؤول / الجوال', 'Contact / Mobile')}</div>
        <div class="box tint"><h4>التسليم <em>Delivery</em></h4>${field('المشروع', 'Project')}${field('مكان التسليم', 'Deliver to')}${field('تاريخ التسليم المطلوب', 'Required date')}</div></div>
      ${table([['م', '#'], ['البيان / الصنف', 'Item / Description', '44%'], ['الوحدة', 'Unit', '9%'], ['الكمية', 'Qty', '9%'], ['سعر الوحدة', 'Unit price', '13%'], ['الإجمالي', 'Amount']], 11)}
      <div class="row" style="align-items:flex-start">
        <div class="terms"><h4 style="font-family:var(--ar);color:var(--navy);font-size:9pt;margin-bottom:1mm">الشروط <em style="font-family:Playfair;color:var(--orange);font-weight:500;font-size:8.4pt">Terms</em></h4>
          <ol><li>شروط الدفع: </li><li>يجب ذكر رقم أمر الشراء على الفاتورة ومذكرة التسليم.</li><li>تخضع المواد للفحص والقبول في الموقع.</li><li></li></ol></div>
        <div style="flex:none">${totals([['الإجمالي', 'Subtotal'], ['ضريبة القيمة المضافة <span class="num">15%</span>', 'VAT 15%'], ['الإجمالي النهائي', 'Grand total', 1]])}</div>
      </div>
      <div class="sigs" style="margin-top:auto;align-items:flex-end">${sig('طلبه', 'Requested by')}${sig('المشتريات', 'Procurement')}${sig('اعتمده', 'Approved by')}<div class="stamp">الختم<small>STAMP</small></div></div>
    </div>${footer()}</section>`) };

// 8a. DL envelope 220×110
items['envelope-dl'] = { size: '220mm 110mm', html: doc('DL Envelope', '220mm 110mm', `
  <section class="page" style="width:220mm;height:110mm">
    <svg class="wm" style="left:-22mm;bottom:-6mm;width:90mm;height:116mm;opacity:.09" viewBox="0 0 90 116"><path d="M0 116 V45 A45 45 0 0 1 90 45 V116" stroke-width="1.4"/><path d="M14 116 V45 A31 31 0 0 1 76 45 V116" stroke-width=".8"/></svg>
    <div style="position:absolute;top:0;right:0;width:7mm;height:100%;background:var(--navy)"></div>
    <div style="position:absolute;top:0;right:7mm;width:1.4mm;height:100%;background:var(--orange)"></div>
    <div style="position:absolute;top:9mm;right:16mm;display:flex;align-items:center;gap:3mm;direction:rtl">
      <img src="assets/logo-dark.png" style="height:15mm"><div class="brand"><div class="names"><b style="font-size:11pt">${C.ar}</b><span style="font-size:7.4pt">${C.en}</span></div></div></div>
    <div style="position:absolute;top:31mm;right:16mm;font-family:var(--ar);font-size:7.4pt;color:var(--para);direction:rtl;line-height:1.7">${C.addrAr}<br><span class="num">${C.phone} · ${C.web}</span></div>
    <div style="position:absolute;left:22mm;bottom:20mm;width:92mm;direction:rtl">${field('إلى السادة', 'To M/s')}${field('العنوان', 'Address')}<div class="f"><span class="line"></span></div></div>
  </section>`) };

// 8b. Compliment slip (DL 210×99)
items['compliment-slip'] = { size: '210mm 99mm', html: doc('Compliment slip', '210mm 99mm', `
  <section class="page" style="width:210mm;height:99mm">${wm(80, 99, -18, -2, 3, .07)}
    ${header('مع التحية', 'With Compliments', true)}
    <div class="body" style="padding-top:4mm;gap:1mm"><div class="f"><span class="line"></span></div><div class="f"><span class="line"></span></div><div class="f"><span class="line"></span></div></div>${footer()}</section>`) };

/* ------------------------------------------------------------ business cards (90×55 + 3mm bleed, 10mm slug with crop marks) */
const T = 3, S = 10, CW = 90, CH = 55, PW = CW + 2 * (T + S), PH = CH + 2 * (T + S);
const marks = () => {
  const o = T + S, L = 6, g = 1.5; let l = '';
  for (const x of [o, o + CW]) for (const y of [0, PH - (S - g)]) l += `<line x1="${x}" y1="${y}" x2="${x}" y2="${y + S - g}"/>`;
  for (const y of [o, o + CH]) for (const x of [0, PW - (S - g)]) l += `<line x1="${x}" y1="${y}" x2="${x + S - g}" y2="${y}"/>`;
  return `<svg style="position:absolute;inset:0;width:${PW}mm;height:${PH}mm;z-index:5" viewBox="0 0 ${PW} ${PH}" stroke="#000" stroke-width=".2">${l}</svg>`;
};
const card = (inner, bg) => `<section class="page" style="width:${PW}mm;height:${PH}mm;background:#fff">${marks()}
  <div style="position:absolute;left:${S}mm;top:${S}mm;width:${CW + 2 * T}mm;height:${CH + 2 * T}mm;background:${bg};overflow:hidden">
    <div style="position:absolute;left:${T}mm;top:${T}mm;width:${CW}mm;height:${CH}mm">${inner}</div></div></section>`;
const cardFront = () => card(`
  <svg style="position:absolute;left:-20mm;top:-6mm;width:72mm;height:70mm;opacity:.9" viewBox="0 0 72 70"><g fill="none" stroke="#F7941D"><path d="M4 70 V36 A32 32 0 0 1 68 36 V70" stroke-width=".5" stroke-opacity=".55"/><path d="M14 70 V36 A22 22 0 0 1 58 36 V70" stroke-width=".35" stroke-opacity=".3"/></g></svg>
  <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2mm">
    <img src="assets/logo-light.png" style="height:24mm">
    <div style="font-family:var(--ar);font-weight:800;color:#fff;font-size:9.6pt;line-height:1.1">${C.ar}</div>
    <div style="font-family:Inter;font-weight:600;color:var(--orange);font-size:6.2pt;letter-spacing:.22em">ULTRA PROGRESS CONTRACTING</div></div>
  <div style="position:absolute;left:0;right:0;bottom:4.5mm;text-align:center;font-family:Inter;color:#AEB6CC;font-size:5.6pt;letter-spacing:.14em">${C.web.toUpperCase()}</div>`, '#0B1736');
const line = (ico, txt, cls = 'num') => `<div style="display:flex;align-items:center;gap:1.6mm;direction:ltr;justify-content:flex-end"><span class="${cls}" style="font-size:6.4pt;color:#2B3040">${txt}</span><span style="width:4mm;height:4mm;border-radius:50%;background:#0B1736;display:inline-flex;align-items:center;justify-content:center">${ico}</span></div>`;
const ICO = {
  phone: '<svg viewBox="0 0 24 24" width="2.3mm" height="2.3mm"><path fill="#F7941D" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg>',
  mail: '<svg viewBox="0 0 24 24" width="2.3mm" height="2.3mm"><path fill="#F7941D" d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7.2L4.4 7H19.6zM4 9v8h16V9l-8 5.4z"/></svg>',
  web: '<svg viewBox="0 0 24 24" width="2.3mm" height="2.3mm"><path fill="#F7941D" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm6.9 6h-2.9a15.7 15.7 0 0 0-1.4-3.6A8 8 0 0 1 18.9 8zM12 4a14 14 0 0 1 1.9 4h-3.8A14 14 0 0 1 12 4zM4.3 14a8.2 8.2 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4zm.8 2h2.9a15.7 15.7 0 0 0 1.4 3.6A8 8 0 0 1 5.1 16zM8 8H5.1a8 8 0 0 1 4.3-3.6A15.7 15.7 0 0 0 8 8zm4 12a14 14 0 0 1-1.9-4h3.8A14 14 0 0 1 12 20zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.6a14.7 14.7 0 0 1 0 4zm.3 5.6a15.7 15.7 0 0 0 1.4-3.6h2.9a8 8 0 0 1-4.3 3.6zm1.7-5.6a16.5 16.5 0 0 0 0-4h3.4a8.2 8.2 0 0 1 0 4z"/></svg>',
  pin: '<svg viewBox="0 0 24 24" width="2.3mm" height="2.3mm"><path fill="#F7941D" d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>'
};
const cardBack = p => card(`
  <div style="position:absolute;top:-${T}mm;bottom:-${T}mm;left:-${T}mm;width:${30 + T}mm;background:#0B1736;overflow:hidden">
    <svg style="position:absolute;left:0;bottom:0;width:36mm;height:62mm" viewBox="0 0 36 62"><g fill="none" stroke="#F7941D"><path d="M3 62 V20 A15 15 0 0 1 33 20 V62" stroke-width=".55" stroke-opacity=".7"/><path d="M9 62 V21 A9 9 0 0 1 27 21 V62" stroke-width=".35" stroke-opacity=".35"/></g></svg>
    <img src="assets/logo-light.png" style="position:absolute;left:${5.5 + T}mm;top:${15 + T}mm;width:19mm"></div>
  <div style="position:absolute;top:-${T}mm;bottom:-${T}mm;left:30mm;width:1mm;background:#F7941D"></div>
  <div style="position:absolute;top:6mm;right:6mm;left:36mm;text-align:right;direction:rtl">
    <div style="font-family:var(--ar);font-weight:800;color:#0B1736;font-size:${p.arSize || 11}pt;line-height:1.15">${p.ar}</div>
    <div style="font-family:Inter;font-weight:600;color:#0B1736;font-size:7pt;direction:ltr;text-align:right;margin-top:.4mm">${p.en}</div>
    <div style="font-family:var(--ar);font-weight:500;color:#B9650A;font-size:7pt;margin-top:1.2mm;line-height:1.2">${p.roleAr}</div>
    <div style="font-family:Playfair;font-style:italic;color:#F7941D;font-size:6.6pt;direction:ltr;text-align:right">${p.roleEn}</div></div>
  <div style="position:absolute;right:6mm;left:36mm;bottom:5.5mm;display:flex;flex-direction:column;gap:1.1mm">${p.lines.map(l => line(...l)).join('')}</div>`, '#FFFFFF');

const nour = { ar: 'م. نور الدين غانم يوسف', en: 'Eng. Nour El-Den Ghanem Yousef', roleAr: 'مهندس كهربائي رئيسي', roleEn: 'Lead Electrical Engineer',
  lines: [[ICO.phone, C.phone], [ICO.mail, 'eng_nour2006@yahoo.com'], [ICO.web, C.web]] };
const company = { ar: C.ar, en: C.en, arSize: 10, roleAr: 'مقاولات عامة · كهروميكانيك · طاقة شمسية', roleEn: 'General Contracting · MEP · Solar Energy',
  lines: [[ICO.phone, C.phone], [ICO.mail, C.email], [ICO.web, C.web], [ICO.pin, 'Bldg 7518, Al Jisr, Al Khobar, KSA', 'en']] };
/* personal card — Eng. Nour (front: name & titles · back: contacts + QR to his profile page) */
const nourFront = () => card(`
  <svg style="position:absolute;right:-14mm;top:-8mm;width:62mm;height:72mm" viewBox="0 0 62 72"><g fill="none" stroke="#F7941D"><path d="M3 72 V31 A28 28 0 0 1 59 31 V72" stroke-width=".5" stroke-opacity=".55"/><path d="M12 72 V31 A19 19 0 0 1 50 31 V72" stroke-width=".35" stroke-opacity=".3"/></g></svg>
  <img src="assets/logo-light.png" style="position:absolute;left:6mm;top:6mm;height:9mm">
  <div style="position:absolute;right:6mm;left:6mm;top:14.5mm;text-align:right;direction:rtl">
    <div style="font-family:var(--ar);font-weight:800;color:#fff;font-size:13pt;line-height:1.15">م. نور الدين غانم يوسف</div>
    <div style="font-family:Inter;font-weight:600;color:#fff;font-size:7.4pt;direction:ltr;text-align:right;margin-top:.6mm">Eng. Nour El-Den Ghanem Yousef</div>
    <div style="width:12mm;height:.6mm;background:#F7941D;margin:2.4mm 0 2.2mm auto"></div>
    <div style="font-family:var(--ar);font-weight:700;color:#FFAB4D;font-size:7.6pt;line-height:1.25">المدير العام — الترا بروجرس للمقاولات العامة</div>
    <div style="font-family:Playfair;font-style:italic;color:#F7941D;font-size:6.8pt;direction:ltr;text-align:right">General Manager — Ultra Progress General Contracting</div>
    <div style="font-family:var(--ar);font-weight:500;color:#C9CDD6;font-size:6.6pt;margin-top:1.4mm;line-height:1.3">مدير مشاريع · محكّم وخبير هندسي في النزاعات الهندسية</div>
    <div style="font-family:Inter;font-weight:500;color:#AEB6CC;font-size:5.6pt;direction:ltr;text-align:right;letter-spacing:.04em">Project Manager · Engineering Arbitrator &amp; Expert</div></div>
  <div style="position:absolute;left:6mm;right:6mm;bottom:4.5mm;display:flex;gap:1.4mm;direction:ltr">${['PMP', 'RMP', 'SCE Consultant'].map(t => `<span style="font-family:Inter;font-weight:700;font-size:5.4pt;letter-spacing:.08em;color:#0B1736;background:#F7941D;border-radius:9mm;padding:.7mm 2.2mm">${t}</span>`).join('')}</div>`, '#0B1736');
const nourBack = () => card(`
  <div style="position:absolute;top:-${T}mm;bottom:-${T}mm;left:-${T}mm;width:${33 + T}mm;background:#0B1736;overflow:hidden">
    <svg style="position:absolute;left:0;bottom:0;width:39mm;height:62mm" viewBox="0 0 39 62"><g fill="none" stroke="#F7941D"><path d="M3 62 V20 A16.5 16.5 0 0 1 36 20 V62" stroke-width=".5" stroke-opacity=".55"/></g></svg>
    <div style="position:absolute;left:${4.5 + T}mm;top:${9 + T}mm;width:24mm;height:24mm;background:#fff;border-radius:2.4mm;padding:1.2mm;box-sizing:border-box"><img src="assets/qr/eng-nour.png" style="width:100%;height:100%;display:block"></div>
    <div style="position:absolute;left:${T}mm;width:33mm;top:${35.5 + T}mm;text-align:center;font-family:var(--ar);font-weight:700;color:#fff;font-size:6.6pt">امسح لزيارة ملفي</div>
    <div style="position:absolute;left:${T}mm;width:33mm;top:${39.5 + T}mm;text-align:center;font-family:Inter;font-weight:600;color:#FFAB4D;font-size:5pt;letter-spacing:.14em">SCAN FOR PROFILE</div></div>
  <div style="position:absolute;top:-${T}mm;bottom:-${T}mm;left:33mm;width:1mm;background:#F7941D"></div>
  <div style="position:absolute;top:6mm;right:6mm;left:39mm;text-align:right;direction:rtl">
    <div style="font-family:var(--ar);font-weight:800;color:#0B1736;font-size:10.5pt;line-height:1.15">م. نور الدين غانم يوسف</div>
    <div style="font-family:Inter;font-weight:600;color:#0B1736;font-size:6.6pt;direction:ltr;text-align:right;margin-top:.4mm">Eng. Nour El-Den Ghanem Yousef</div>
    <div style="font-family:var(--ar);font-weight:500;color:#B9650A;font-size:6.8pt;margin-top:1.2mm">المدير العام</div>
    <div style="font-family:Playfair;font-style:italic;color:#F7941D;font-size:6.4pt;direction:ltr;text-align:right">General Manager</div></div>
  <div style="position:absolute;right:6mm;left:39mm;bottom:5.5mm;display:flex;flex-direction:column;gap:1.1mm">${[[ICO.phone, C.phone], [ICO.mail, 'eng_nour2006@yahoo.com'], [ICO.web, C.web]].map(l => line(...l)).join('')}</div>`, '#FFFFFF');
items['business-card-eng-nour-personal'] = { size: `${PW}mm ${PH}mm`, html: doc('Personal card — Eng. Nour', `${PW}mm ${PH}mm`, nourFront() + nourBack()) };

/* QR codes sheet (A4) — website · MEP · profiles · Eng. Nour */
const qrs = [['website', 'الموقع الإلكتروني', 'Website', 'contracting.ultra-progress.com'], ['mep', 'أعمال MEP', 'MEP Works', 'contracting.ultra-progress.com/mep'],
  ['company-profile', 'ملف الشركة', 'Company Profile 2026', 'PDF'], ['mep-profile', 'ملف أعمال MEP', 'MEP Profile 2026', 'PDF'], ['eng-nour', 'م. نور الدين غانم يوسف', 'Eng. Nour — Profile', 'contracting.ultra-progress.com/eng-nour']];
items['qr-codes'] = { size: A4, html: doc('QR codes — UPC', A4, `<section class="page" style="width:210mm;height:297mm;background:#F9F8F6;padding:16mm 14mm;box-sizing:border-box">
  <div style="display:flex;align-items:center;justify-content:space-between;direction:rtl"><div><div style="font-family:var(--ar);font-weight:800;color:#0B1736;font-size:20pt">رموز QR</div><div style="font-family:Inter;font-weight:600;color:#B9650A;font-size:9pt;letter-spacing:.2em;direction:ltr;text-align:right">QR CODES · ULTRA PROGRESS CONTRACTING</div></div><img src="assets/logo-dark.png" style="height:16mm"></div>
  <div style="height:.7mm;background:#F7941D;margin:6mm 0 9mm;width:24mm;margin-right:0;margin-left:auto"></div>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:7mm;direction:rtl">${qrs.map(([f, ar, en, sub]) => `
    <div style="background:#fff;border:1px solid #F3D9B8;border-radius:5mm;padding:6mm 5mm 5mm;text-align:center">
      <img src="assets/qr/${f}.png" style="width:44mm;height:44mm;display:block;margin:0 auto">
      <div style="font-family:var(--ar);font-weight:800;color:#0B1736;font-size:11pt;margin-top:3.5mm">${ar}</div>
      <div style="font-family:Inter;font-weight:600;color:#B9650A;font-size:8pt;margin-top:.8mm">${en}</div>
      <div style="font-family:Inter;color:#7D8494;font-size:6.4pt;margin-top:1mm;direction:ltr">${sub}</div></div>`).join('')}</div></section>`) };

const cardSize = `${PW}mm ${PH}mm`;
items['business-card-eng-nour'] = { size: cardSize, html: doc('Business card — Eng. Nour', cardSize, cardFront() + cardBack(nour)) };
items['business-card-company'] = { size: cardSize, html: doc('Business card — UPC', cardSize, cardFront() + cardBack(company)) };

/* ------------------------------------------------------------ write + render */
for (const [name, it] of Object.entries(items)) fs.writeFileSync(path.join(SRC, name + '.html'), it.html);
module.exports = { items, C, nour, company };
if (require.main !== module || process.argv.includes('--html')) { if (require.main === module) console.log('html written:', Object.keys(items).length); return; }

(async () => {
  const puppeteer = require(process.env.PUPPETEER || 'C:/Users/intel/AppData/Local/Temp/claude/D--xamp-htdocs-erb-upc/95cf29c3-0422-4d49-a0bc-9290ad72e6b7/scratchpad/tools/node_modules/puppeteer-core');
  fs.mkdirSync(PREV, { recursive: true });
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', userDataDir: path.join(SRC, 'tmp', 'chrome'), args: ['--allow-file-access-from-files', '--disable-gpu'] });
  try {
    const page = await b.newPage();
    const only = process.argv.slice(2).filter(a => !a.startsWith('--'));
    for (const [name, it] of Object.entries(items)) {
      if (only.length && !only.includes(name)) continue;
      await page.goto('file:///' + path.join(SRC, name + '.html').replace(/\\/g, '/'), { waitUntil: 'networkidle0' });
      await page.evaluateHandle('document.fonts.ready');
      const [w, h] = it.size.split(' ');
      await page.pdf({ path: path.join(OUT, name + '.pdf'), width: w, height: h, printBackground: true, preferCSSPageSize: true });
      const mm = v => Math.round(parseFloat(v) * 96 / 25.4);
      await page.setViewport({ width: mm(w), height: mm(h), deviceScaleFactor: 2 });
      await page.screenshot({ path: path.join(PREV, name + '.png'), fullPage: true });
      if (it.parts) for (const [sel, file] of it.parts) { const el = await page.$(sel); await el.screenshot({ path: file }); }
      console.log('✓', name);
    }
  } finally { await b.close(); }
})();
