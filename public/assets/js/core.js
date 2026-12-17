/* =========================================================================
   UPC — Core (shared by Website, Client Portal and ERP)
   - UPC.store : collections served by the Laravel JSON API (window.UPC_BOOT)
   - UPC.i18n  : AR/EN switching (data-en / data-en-ph / data-en-title)
   - helpers   : t(), url(), esc(), fmt, toast, confirm, title_lines()
   ========================================================================= */
window.UPC = window.UPC || {};
(function (U) {
  'use strict';

  /* ------------------------------------------------------------- utils */
  U.esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  U.uid = (p = '') => p + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
  U.clone = o => (o === undefined ? o : JSON.parse(JSON.stringify(o)));
  U.qs = (s, r = document) => r.querySelector(s);
  U.qsa = (s, r = document) => Array.from(r.querySelectorAll(s));
  U.param = k => new URLSearchParams(location.search).get(k) ?? ((window.UPC_BOOT && UPC_BOOT.params && UPC_BOOT.params[k]) ?? null);
  U.root = () => (document.body && document.body.dataset.root) || '';
  /** Page renderers (website): registered inline, executed by main.js after layout mount and on language change */
  U._pages = U._pages || [];
  U.page = fn => U._pages.push(fn);
  U.url = p => (p === '' ? (U.root() || './') : !p || /^(https?:|data:|blob:|\/|#)/.test(p) ? p : U.root() + p);

  const listeners = {};

  /* =============================================================== DATA (Laravel)
     Every page is rendered by Laravel, which defines window.UPC_BOOT:
       { scope, locale, base, api, csrf, user, logout, data:{collection: rows}, lazy, sortable:[…] }
     UPC.store reads/writes MySQL through the JSON API (App\Erp\Registry). Writes are
     synchronous so callers get the saved record (with its real id) back immediately. */
  const B = window.UPC_BOOT || { scope: '', locale: document.documentElement.lang || 'ar', base: '/', api: '', csrf: '', user: null, data: {}, lazy: false };
  U.server = true;
  {
    const cache = Object.assign({}, B.data || {});
    const OBJECTS = ['settings', 'values', 'whyUs', 'timeline', 'solar', 'gallery', 'company'];
    const req = (method, url, body) => {
      const x = new XMLHttpRequest();
      x.open(method, url, false);
      x.setRequestHeader('Accept', 'application/json');
      x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      x.setRequestHeader('X-CSRF-TOKEN', B.csrf || '');
      if (body !== undefined) x.setRequestHeader('Content-Type', 'application/json');
      try { x.send(body === undefined ? null : JSON.stringify(body)); } catch (e) { return { ok: false, status: 0, data: null }; }
      let data = null; try { data = JSON.parse(x.responseText); } catch (e) {}
      return { ok: x.status >= 200 && x.status < 300, status: x.status, data };
    };
    /** Call any Laravel endpoint synchronously: U.api('POST', 'erp/system/reset-site') */
    U.api = (method, path, body) => req(method, /^https?:/.test(path) ? path : B.base + path, body);
    U.apiFail = r => fail(r);
    /** Platform system tools: password re-auth + typed confirmation, POST form. */
    U.reauth = (word) => {
      const password = prompt(U.isAr() ? 'أدخل كلمة المرور للتأكيد' : 'Enter your password to confirm');
      if (!password) return null;
      const confirm = prompt((U.isAr() ? 'اكتب كلمة التأكيد: ' : 'Type the confirmation word: ') + word);
      if (!confirm) return null;
      return { password, confirm };
    };
    U.reauthForm = (path, word, extra) => {
      const creds = U.reauth(word); if (!creds) return;
      const f = document.createElement('form');
      f.method = 'POST'; f.action = U.url(path); f.target = '_blank';
      const fields = Object.assign({ _token: B.csrf || '' }, creds, extra || {});
      Object.entries(fields).forEach(([k, v]) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i); });
      document.body.appendChild(f); f.submit(); f.remove();
    };
    const fail = r => {
      if (r.status === 419 || r.status === 401) { location.reload(); return; }
      const errs = r.data && r.data.errors ? Object.values(r.data.errors).flat().join(' — ') : '';
      U.toast && U.toast(errs || (r.data && r.data.message) || (U.isAr() ? 'تعذّر حفظ البيانات' : 'Could not save data'), 'error');
    };
    const emit = k => (listeners[k] || []).concat(listeners['*'] || []).forEach(fn => fn(k, cache[k]));
    const url = (k, tail = '') => B.api + '/' + k + tail;
    const load = k => {
      if (k in cache) return;
      if (!B.lazy || !B.api) { cache[k] = OBJECTS.includes(k) ? null : []; return; }
      const r = req('GET', url(k));
      cache[k] = r.ok ? r.data : (OBJECTS.includes(k) ? null : []);
    };
    const replace = (k, rec) => { const a = cache[k] || []; const i = a.findIndex(x => String(x.id) === String(rec.id)); if (i >= 0) a[i] = rec; else a.unshift(rec); cache[k] = a; };

    U.store = {
      get(k) { load(k); const v = cache[k]; return v === null || v === undefined ? null : U.clone(v); },
      all(k) { const v = this.get(k); return Array.isArray(v) ? v : []; },
      find(k, id) { load(k); const r = (cache[k] || []).find(x => String(x.id) === String(id)); return r ? U.clone(r) : null; },
      where(k, fn) { return this.all(k).filter(fn); },
      insert(k, rec) {
        load(k);
        const r = req('POST', url(k), rec);
        if (!r.ok) { fail(r); return null; }
        replace(k, r.data); emit(k); return U.clone(r.data);
      },
      update(k, id, patch) {
        load(k);
        const r = req('PUT', url(k, '/' + encodeURIComponent(id)), patch);
        if (!r.ok) { fail(r); return null; }
        replace(k, r.data); emit(k); return U.clone(r.data);
      },
      upsert(k, rec) { return rec.id != null && this.find(k, rec.id) ? this.update(k, rec.id, rec) : this.insert(k, rec); },
      remove(k, id) {
        const r = req('DELETE', url(k, '/' + encodeURIComponent(id)));
        if (!r.ok) { fail(r); return false; }
        cache[k] = (cache[k] || []).filter(x => String(x.id) !== String(id)); emit(k); return true;
      },
      /** Whole-collection write (bulk delete, reorder, imports…) → minimal set of API calls */
      set(k, v) {
        load(k);
        if (OBJECTS.includes(k) || !Array.isArray(v)) {
          const r = req('PUT', url(k, '/value'), { value: v });
          if (!r.ok) { fail(r); return v; }
          cache[k] = r.data; emit(k); return v;
        }
        const old = cache[k] || [];
        const prevById = new Map(old.map(x => [String(x.id), x]));
        const keep = new Set(v.filter(x => x && x.id != null).map(x => String(x.id)));
        const removed = old.filter(x => !keep.has(String(x.id))).map(x => x.id);
        if (removed.length) { const r = req('POST', url(k, '/bulk-delete'), { ids: removed }); if (!r.ok) fail(r); }
        const result = v.map(rec => {
          const prev = rec.id != null && prevById.get(String(rec.id));
          if (!prev) { const r = req('POST', url(k), rec); if (!r.ok) { fail(r); return null; } return r.data; }
          if (JSON.stringify(prev) === JSON.stringify(rec)) return prev;
          const r = req('PUT', url(k, '/' + encodeURIComponent(rec.id)), rec); if (!r.ok) { fail(r); return prev; } return r.data;
        }).filter(Boolean);
        const before = old.map(x => String(x.id)).filter(id => keep.has(id)).join();
        const after = result.map(x => String(x.id)).filter(id => prevById.has(id)).join();
        if ((B.sortable || []).includes(k) && before !== after) req('POST', url(k, '/order'), { ids: result.map(x => x.id) });
        cache[k] = result; emit(k); return v;
      },
      path(p, val) {
        const [k, ...rest] = p.split('.');
        const obj = this.get(k) || {};
        if (arguments.length === 1) return rest.reduce((o, s) => (o == null ? o : o[s]), obj);
        let o = obj; rest.slice(0, -1).forEach(s => { o[s] = o[s] && typeof o[s] === 'object' ? o[s] : {}; o = o[s]; });
        if (rest.length) o[rest[rest.length - 1]] = val; this.set(k, rest.length ? obj : val); return val;
      },
      /** Server data is reset with `php artisan migrate:fresh --seed`, not from the browser. */
      reset() { U.toast && U.toast(U.isAr() ? 'إعادة الضبط تتم من الخادم (artisan db:seed)' : 'Reset is done on the server (artisan db:seed)', 'info'); },
      reload(k) { delete cache[k]; emit(k); },
      on(k, fn) { (listeners[k] = listeners[k] || []).push(fn); },
      size() { return 0; }
    };

    // Auth is server-side: expose the signed-in user, logout through Laravel
    U.session = {
      get(scope) { return !scope || scope === B.scope ? (B.user || null) : null; },
      set() {},
      clear() { if (B.logout) req('POST', B.logout); },
      require() { return B.user || null; }
    };
    try { localStorage.setItem('upc.lang', B.locale); } catch (e) {}
  }

  /* ------------------------------------------------------------- i18n */
  const LKEY = 'upc.lang';
  U.lang = () => { try { return localStorage.getItem(LKEY) || 'ar'; } catch (e) { return 'ar'; } };
  U.isAr = () => U.lang() === 'ar';
  /** Translate a bilingual value {ar,en} | string */
  U.t = (v, l) => { l = l || U.lang(); if (v == null) return ''; if (typeof v !== 'object' || Array.isArray(v)) return v; return v[l] ?? v.ar ?? v.en ?? ''; };
  /** Inline dictionary helper: U.tr('عربي','English') */
  U.tr = (ar, en) => (U.isAr() ? ar : en);

  U.applyLang = function (l, opts = {}) {
    l = l || U.lang();
    const html = document.documentElement;
    html.lang = l; html.dir = l === 'ar' ? 'rtl' : 'ltr';
    // swap bootstrap css (rtl/ltr)
    U.qsa('link[data-bs]').forEach(lk => { const want = lk.dataset.bs.replace('{dir}', l === 'ar' ? '.rtl' : ''); if (lk.getAttribute('href') !== want) lk.setAttribute('href', want); });
    U.qsa('[data-en]').forEach(el => {
      if (el.dataset.ar === undefined) el.dataset.ar = el.innerHTML;
      el.innerHTML = l === 'ar' ? el.dataset.ar : el.dataset.en;
    });
    U.qsa('[data-en-ph]').forEach(el => { if (el.dataset.arPh === undefined) el.dataset.arPh = el.getAttribute('placeholder') || ''; el.setAttribute('placeholder', l === 'ar' ? el.dataset.arPh : el.dataset.enPh); });
    U.qsa('[data-en-title]').forEach(el => { if (el.dataset.arTitle === undefined) el.dataset.arTitle = el.getAttribute('title') || el.getAttribute('aria-label') || ''; const v = l === 'ar' ? el.dataset.arTitle : el.dataset.enTitle; el.setAttribute('title', v); el.setAttribute('aria-label', v); });
    U.qsa('[data-lang-label]').forEach(el => (el.textContent = l === 'ar' ? 'EN' : 'ع'));
    if (document.title && document.body && document.body.dataset.titleEn) {
      if (!document.body.dataset.titleAr) document.body.dataset.titleAr = document.title;
      document.title = l === 'ar' ? document.body.dataset.titleAr : document.body.dataset.titleEn;
    }
    if (!opts.silent) document.dispatchEvent(new CustomEvent('upc:lang', { detail: l }));
  };
  U.setLang = l => {
    try { localStorage.setItem(LKEY, l); } catch (e) {}
    // keep the Laravel session locale in sync (server-rendered titles, validation messages…)
    if (window.UPC_BOOT && window.fetch) fetch(window.UPC_BOOT.base + 'lang/' + l, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).catch(() => {});
    U.applyLang(l);
  };
  U.toggleLang = () => U.setLang(U.isAr() ? 'en' : 'ar');
  U.onLang = fn => document.addEventListener('upc:lang', fn);
  // set dir as early as possible (script is loaded in <head>)
  (function () {
    const l = U.lang(); document.documentElement.lang = l; document.documentElement.dir = l === 'ar' ? 'rtl' : 'ltr';
    document.documentElement.classList.remove('no-js'); document.documentElement.classList.add('js');
    // <link data-bs> placed before core.js → pick rtl/ltr bootstrap before first paint
    U.qsa('link[data-bs]').forEach(lk => { lk.href = lk.dataset.bs.replace('{dir}', l === 'ar' ? '.rtl' : ''); });
  })();

  /* ------------------------------------------------------------- formatting */
  U.fmt = {
    num: (n, d = 0) => new Intl.NumberFormat(U.isAr() ? 'ar-SA-u-nu-latn' : 'en-US', { maximumFractionDigits: d, minimumFractionDigits: 0 }).format(+n || 0),
    money: (n, cur = 'SAR') => new Intl.NumberFormat(U.isAr() ? 'ar-SA-u-nu-latn' : 'en-US', { style: 'currency', currency: cur, maximumFractionDigits: 0 }).format(+n || 0),
    date: d => { if (!d) return '—'; const x = new Date(d); return isNaN(x) ? d : x.toLocaleDateString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { year: 'numeric', month: 'short', day: 'numeric' }); },
    dateTime: d => { if (!d) return '—'; const x = new Date(d); return isNaN(x) ? d : x.toLocaleString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }); },
    ago: d => { const s = (Date.now() - new Date(d)) / 1000; const r = [[60, U.tr('ثانية', 'sec')], [3600, U.tr('دقيقة', 'min')], [86400, U.tr('ساعة', 'h')], [2592000, U.tr('يوم', 'd')], [Infinity, U.tr('شهر', 'mo')]]; const div = [1, 60, 3600, 86400, 2592000]; for (let i = 0; i < r.length; i++) if (s < r[i][0]) return U.tr('منذ ', '') + Math.max(1, Math.floor(s / div[i])) + ' ' + r[i][1] + U.tr('', ' ago'); },
    pct: n => (Math.round(+n || 0)) + '%',
    initials: n => String(n || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase()
  };

  /** "line1\nline2 *gold*" → reveal-line spans with accent word (mirrors Blade title_lines()) */
  U.titleLines = s => String(s || '').split('\n').map(line => `<span class="reveal-line"><span>${U.esc(line).replace(/\*(.+?)\*/g, '<span class="accent-word">$1</span>')}</span></span>`).join('');
  U.accent = s => U.esc(s).replace(/\*(.+?)\*/g, '<span class="accent-word">$1</span>');

  /* ------------------------------------------------------------- feedback (SweetAlert2 with fallbacks) */
  U.toast = (title, icon = 'success') => {
    if (window.Swal) return Swal.fire({ toast: true, position: U.isAr() ? 'top-start' : 'top-end', icon, title, showConfirmButton: false, timer: 2600, timerProgressBar: true });
    console.log('[toast]', title);
  };
  U.alert = (title, text, icon = 'info') => (window.Swal ? Swal.fire({ title, text, icon, confirmButtonText: U.tr('حسناً', 'OK') }) : (alert(title + '\n' + (text || '')), Promise.resolve()));
  U.confirm = (title, text, opts = {}) => {
    if (!window.Swal) return Promise.resolve(confirm(title));
    return Swal.fire(Object.assign({ title, text, icon: 'warning', showCancelButton: true, confirmButtonText: U.tr('نعم، متابعة', 'Yes, continue'), cancelButtonText: U.tr('إلغاء', 'Cancel'), reverseButtons: U.isAr() }, opts)).then(r => r.isConfirmed);
  };

  /** Copy to clipboard + toast */
  U.copy = val => {
    const done = () => U.toast(U.tr('تم النسخ', 'Copied') + ': ' + val);
    if (navigator.clipboard) navigator.clipboard.writeText(val).then(done, done);
    else { const t = document.createElement('textarea'); t.value = val; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove(); done(); }
  };
  document.addEventListener('click', e => { const b = e.target.closest('[data-copy]'); if (b) { e.preventDefault(); U.copy(b.dataset.copy); } });
  document.addEventListener('click', e => { const b = e.target.closest('[data-lang-toggle]'); if (b) { e.preventDefault(); U.toggleLang(); } });

  document.addEventListener('DOMContentLoaded', () => U.applyLang(U.lang(), { silent: true }));
})(window.UPC);
