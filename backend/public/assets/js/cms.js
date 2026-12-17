/* =========================================================================
   UPC ERP — CMS helpers (website content editing)
   Everything here writes to the same UPC.store keys the public site reads.
   ========================================================================= */
(function (U) {
  'use strict';
  const e = U.esc, t = U.t, tr = U.tr;
  const C = (U.cms = {});
  const A = () => U.app;
  const getK = (r, k) => k.split('.').reduce((o, s) => (o == null ? o : o[s]), r);

  /** Keys that make up the public website content */
  C.SITE_KEYS = ['settings', 'projects', 'services', 'partners', 'certificates', 'records', 'equipment', 'values', 'timeline', 'whyUs', 'solar', 'gallery', 'categories'];

  /** Toast with a "view on website" link */
  C.saved = (href = './', msg) => {
    const link = `<a href="${e(U.url(href))}" target="_blank" style="color:var(--orange-ink);font-weight:600">${tr('عرض على الموقع', 'View on website')} <i class="fa-solid fa-arrow-up-right-from-square"></i></a>`;
    if (!window.Swal) return;
    Swal.fire({ toast: true, position: U.isAr() ? 'top-start' : 'top-end', icon: 'success', title: msg || tr('تم الحفظ — التغييرات ظاهرة على الموقع', 'Saved — changes are live on the website'), html: link, showConfirmButton: false, timer: 4200, timerProgressBar: true });
  };

  /** Use inside A.resource onSave: the engine shows its own toast right after onSave, so ours goes second */
  C.savedLater = (href, msg) => setTimeout(() => C.saved(href, msg), 80);

  /** Form panel (fields → A.fieldHTML) bound to a record; returns {el, read()} */
  C.formPanel = (el, { title, icon, fields, record, onSave, saveText, href, note }) => {
    el.innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="${e(icon || 'fa-solid fa-pen')}"></i>${e(t(title))}</h3>
      <button class="bt or sm" data-save><i class="fa-solid fa-check"></i>${e(saveText || tr('حفظ', 'Save'))}</button></div>
      <div class="pn-b">${note ? `<p class="muted mb-3" style="font-size:.85rem">${note}</p>` : ''}<div class="row gx-3">${fields.map(f => A().fieldHTML(f, getK(record || {}, f.k))).join('')}</div></div></div>`;
    A().bindFormWidgets(el);
    U.qs('[data-save]', el).addEventListener('click', () => {
      const v = A().readForm(el, fields, {});
      if (!v) { U.toast(tr('أكمل الحقول المطلوبة', 'Complete the required fields'), 'error'); return; }
      onSave(v); C.saved(href);
    });
  };

  /** Deep merge (objects only; arrays replaced) */
  C.merge = (a, b) => { const o = Object.assign({}, a); Object.keys(b || {}).forEach(k => { o[k] = b[k] && typeof b[k] === 'object' && !Array.isArray(b[k]) && a && a[k] && typeof a[k] === 'object' && !Array.isArray(a[k]) && !('ar' in b[k] || 'en' in b[k]) ? C.merge(a[k], b[k]) : b[k]; }); return o; };
  C.saveSettings = patch => U.store.set('settings', C.merge(U.store.get('settings') || {}, patch));

  /**
   * Editable, sortable list of objects (stats, values, timeline, badges…)
   * opts: { title, icon, get(), set(items), fields, summary(it,i), thumb(it), defaults(), href }
   */
  C.listEditor = (el, o) => {
    const draw = () => {
      const items = o.get() || [];
      el.innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="${e(o.icon || 'fa-solid fa-list')}"></i>${e(t(o.title))} <span class="bd mut plain num">${items.length}</span></h3>
        <button class="bt sm gh" data-add><i class="fa-solid fa-plus"></i>${tr('إضافة', 'Add')}</button></div>
        <div class="pn-b p-0">${items.length ? `<ul class="cms-list" data-list>${items.map((it, i) => `<li data-i="${i}">
          <span class="cl-drag" title="${tr('اسحب للترتيب', 'Drag to reorder')}"><i class="fa-solid fa-grip-vertical"></i></span>
          ${o.thumb ? `<span class="cl-th" style="background-image:url('${e(U.url(o.thumb(it) || ''))}')"></span>` : ''}
          <span class="cl-b">${o.summary(it, i)}</span>
          <button class="ia" data-ed="${i}" title="${tr('تعديل', 'Edit')}"><i class="fa-solid fa-pen"></i></button>
          <button class="ia del" data-rm="${i}" title="${tr('حذف', 'Delete')}"><i class="fa-regular fa-trash-can"></i></button></li>`).join('')}</ul>` : A().empty(tr('لا توجد عناصر', 'No items yet'))}</div></div>`;
      U.qs('[data-add]', el).addEventListener('click', () => edit(-1));
      U.qsa('[data-ed]', el).forEach(b => b.addEventListener('click', () => edit(+b.dataset.ed)));
      U.qsa('[data-rm]', el).forEach(b => b.addEventListener('click', async () => {
        if (!(await U.confirm(tr('حذف العنصر؟', 'Delete item?'), ''))) return;
        const a = (o.get() || []).slice(); a.splice(+b.dataset.rm, 1); o.set(a); C.saved(o.href); draw();
      }));
      const list = U.qs('[data-list]', el);
      if (list && window.Sortable) Sortable.create(list, { handle: '.cl-drag', animation: 200, onEnd: () => {
        const cur = o.get() || []; const order = U.qsa('li', list).map(li => cur[+li.dataset.i]); o.set(order); C.saved(o.href, tr('تم حفظ الترتيب', 'Order saved')); draw();
      } });
    };
    const edit = async i => {
      const items = (o.get() || []).slice();
      const rec = i < 0 ? (o.defaults ? o.defaults() : {}) : items[i];
      const v = await A().formModal({ title: (i < 0 ? tr('إضافة', 'Add') : tr('تعديل', 'Edit')) + ' — ' + t(o.title), icon: o.icon, fields: o.fields, record: rec, size: o.size || 'lg' });
      if (!v) return;
      if (i < 0) items.push(v); else items[i] = v;
      o.set(items); C.saved(o.href); draw();
    };
    draw();
    return { draw };
  };

  /** Modal with a list editor (e.g. project categories) */
  C.listModal = o => {
    const id = 'lm' + Date.now();
    document.body.insertAdjacentHTML('beforeend', `<div class="modal fade" id="${id}" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="${e(o.icon || 'fa-solid fa-list')}"></i>${e(t(o.title))}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" data-host></div><div class="modal-footer"><button class="bt gh" data-bs-dismiss="modal">${tr('إغلاق', 'Close')}</button></div></div></div></div>`);
    const el = U.qs('#' + id); C.listEditor(U.qs('[data-host]', el), o);
    const m = new bootstrap.Modal(el); el.addEventListener('hidden.bs.modal', () => { el.remove(); o.onClose && o.onClose(); }); m.show();
  };

  /** Drag-to-reorder modal for a collection (services, partners…) */
  C.orderModal = (coll, label, img, onDone) => {
    const id = 'om' + Date.now(); const rows = U.store.all(coll);
    document.body.insertAdjacentHTML('beforeend', `<div class="modal fade" id="${id}" tabindex="-1"><div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-arrow-down-short-wide"></i>${tr('ترتيب العرض على الموقع', 'Display order on website')}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body p-0"><ul class="cms-list" data-list>${rows.map(r => `<li data-id="${e(r.id)}"><span class="cl-drag"><i class="fa-solid fa-grip-vertical"></i></span>${img ? `<span class="cl-th ${img.contain ? 'contain' : ''}" style="background-image:url('${e(U.url(img(r) || ''))}')"></span>` : ''}<span class="cl-b"><b>${e(label(r))}</b></span></li>`).join('')}</ul></div>
      <div class="modal-footer"><button class="bt gh" data-bs-dismiss="modal">${tr('إلغاء', 'Cancel')}</button><button class="bt or" data-ok><i class="fa-solid fa-check"></i>${tr('حفظ الترتيب', 'Save order')}</button></div></div></div></div>`);
    const el = U.qs('#' + id), list = U.qs('[data-list]', el); const m = new bootstrap.Modal(el);
    if (window.Sortable) Sortable.create(list, { handle: '.cl-drag', animation: 200 });
    U.qs('[data-ok]', el).addEventListener('click', () => {
      const cur = U.store.all(coll); const by = id2 => cur.find(r => String(r.id) === id2);
      U.store.set(coll, U.qsa('li', list).map(li => by(li.dataset.id)).filter(Boolean)); m.hide(); C.saved(); onDone && onDone();
    });
    el.addEventListener('hidden.bs.modal', () => el.remove()); m.show();
  };

  C.ICON_HELP = { ar: 'أيقونة Font Awesome مثل: fa-solid fa-building', en: 'Font Awesome class, e.g. fa-solid fa-building' };
})(window.UPC);
