/* ERP — CMS: media library (site images + uploaded 'media') */
UPC.app.boot({ title: { ar: 'مكتبة الوسائط', en: 'Media library' } }).then(ctx => UPC.app.render(() => {
  const U = UPC, A = U.app, e = U.esc, tr = U.tr, S = U.store;
  const L = (ar, en) => ({ ar, en });
  const st = A._mediaState = A._mediaState || { tab: 'all', q: '' };

  function draw() {
    const uploads = S.all('media');
    const site = A.knownImages().filter(s => !s.startsWith('data:'));
    const up = ((U.api('GET', 'erp/system/stats') || {}).data || {}).uploads || { files: 0, bytes: 0 };
    const q = st.q.toLowerCase();
    const items = (st.tab === 'uploads' ? [] : site.map(s => ({ src: s, name: s.split('/').slice(-2).join('/'), site: true })))
      .concat(st.tab === 'site' ? [] : uploads.map(m => ({ src: m.src, name: m.name, size: m.size, id: m.id })))
      .filter(m => !q || String(m.name).toLowerCase().includes(q));

    ctx.el.innerHTML = A.head({ icon: 'fa-solid fa-photo-film', title: L('مكتبة الوسائط', 'Media library'), sub: L('كل صور الموقع والصور المرفوعة. انسخ المسار لاستخدامه في أي حقل صورة.', 'All website images and uploads. Copy a path to use it in any image field.'),
      actions: `<label class="bt or"><i class="fa-solid fa-upload"></i><span>${tr('رفع صور', 'Upload images')}</span><input type="file" accept="image/*" multiple hidden id="upl"></label>` }) + `
      ${A.kpis([
        { icon: 'fa-regular fa-images', label: L('صور الموقع', 'Website images'), value: U.fmt.num(site.length), dark: true },
        { icon: 'fa-solid fa-cloud-arrow-up', label: L('صور مرفوعة', 'Uploaded'), value: U.fmt.num(uploads.length) },
        { icon: 'fa-solid fa-database', label: L('الملفات المرفوعة على الخادم', 'Files uploaded to the server'), value: `${U.fmt.num(up.files)}<small>${(up.bytes / 1048576).toFixed(1)} MB</small>` }
      ])}
      <div class="pn"><div class="tlb">
        <div class="seg">${[['all', tr('الكل', 'All')], ['site', tr('صور الموقع', 'Website')], ['uploads', tr('المرفوعة', 'Uploads')]].map(([k, l]) => `<button class="${st.tab === k ? 'on' : ''}" data-tab="${k}">${l}</button>`).join('')}</div>
        <div class="srch"><i class="fa-solid fa-magnifying-glass"></i><input class="fc" id="mq" type="search" value="${e(st.q)}" placeholder="${tr('بحث بالاسم…', 'Search by name…')}"></div>
        <span class="spacer"></span><span class="muted" style="font-size:.8rem">${U.fmt.num(items.length)} ${tr('صورة', 'images')}</span>
      </div><div class="pn-b">
        <p class="cms-hint mb-3">${tr('الصور المرفوعة تُضغط ثم تُحفظ على الخادم (storage/uploads) ويمكن استخدامها في أي محتوى بالموقع.', 'Uploads are compressed and stored on the server (storage/uploads) and can be used anywhere in the website content.')}</p>
        ${items.length ? `<div class="media-grid">${items.slice(0, 600).map(m => `<div class="media-item">
          <a class="mi-img" href="${e(U.url(m.src))}" target="_blank" style="background-image:url('${e(U.url(m.src))}')" title="${e(m.name)}"></a>
          <div class="mi-f"><span>${e(m.name)}</span>
            ${m.site ? `<button class="ia" data-cp="${e(m.src)}" title="${tr('نسخ المسار', 'Copy path')}"><i class="fa-regular fa-copy"></i></button>` : `<small>${e(m.size || '')}</small><button class="ia del" data-rm="${e(m.id)}" title="${tr('حذف', 'Delete')}"><i class="fa-regular fa-trash-can"></i></button>`}
          </div></div>`).join('')}</div>` : A.empty(tr('لا توجد صور', 'No images'), 'fa-regular fa-image')}
      </div></div>`;

    U.qsa('[data-tab]').forEach(b => b.addEventListener('click', () => { st.tab = b.dataset.tab; draw(); }));
    let tm; U.qs('#mq').addEventListener('input', ev => { clearTimeout(tm); tm = setTimeout(() => { st.q = ev.target.value; draw(); const i = U.qs('#mq'); i.focus(); i.setSelectionRange(i.value.length, i.value.length); }, 250); });
    U.qsa('[data-cp]').forEach(b => b.addEventListener('click', () => U.copy(b.dataset.cp)));
    U.qsa('[data-rm]').forEach(b => b.addEventListener('click', async () => {
      if (!(await U.confirm(tr('حذف الصورة؟', 'Delete image?'), tr('إذا كانت مستخدمة في محتوى الموقع ستختفي من هناك أيضاً.', 'If it is used in website content it will disappear there too.')))) return;
      S.remove('media', b.dataset.rm); U.toast(tr('تم الحذف', 'Deleted')); draw();
    }));
    U.qs('#upl').addEventListener('change', async ev => {
      let n = 0;
      for (const f of ev.target.files) {
        try { const src = await A.compressImage(f); S.insert('media', { name: f.name, src, size: Math.round(src.length * 0.75 / 1024) + ' KB' }); n++; }
        catch (x) { U.toast(tr('تعذر رفع ', 'Could not upload ') + f.name, 'error'); }
      }
      if (n) U.toast(tr('تم رفع ', 'Uploaded ') + n);
      st.tab = 'uploads'; draw();
    });
  }
  draw();
}));
