/* =========================================================================
   UPC PWA client: registers the service worker, announces updates and
   offers "Install app" (Android / desktop Chrome & Edge). iOS uses the
   apple-touch meta tags (Share → Add to Home Screen).
   ========================================================================= */
(function () {
  'use strict';
  if (!('serviceWorker' in navigator) || !window.isSecureContext) return;
  const base = (document.querySelector('link[rel="manifest"]') || {}).dataset?.base || '/';
  const ar = (document.documentElement.lang || 'ar') === 'ar';
  const tr = (a, e) => (ar ? a : e);
  const toast = (title, icon = 'info', extra = {}) => (window.Swal
    ? Swal.fire(Object.assign({ toast: true, position: ar ? 'bottom-start' : 'bottom-end', icon, title, showConfirmButton: false, timer: 6000, timerProgressBar: true }, extra))
    : Promise.resolve({}));

  window.addEventListener('load', async () => {
    let reg;
    try { reg = await navigator.serviceWorker.register(base + 'sw.js', { scope: base, updateViaCache: 'none' }); }
    catch (e) { console.warn('SW registration failed', e); return; }

    // a new version was installed and took control → offer a reload (never force it: forms may be open)
    const hadController = !!navigator.serviceWorker.controller;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      if (!hadController) return;
      toast(tr('تم تحديث التطبيق إلى نسخة جديدة', 'A new version is available'), 'success', {
        showConfirmButton: true, confirmButtonText: tr('تحديث الآن', 'Reload'), timer: 15000
      }).then(r => { if (r && r.isConfirmed) location.reload(); });
    });

    // check for updates on focus and every hour (long-lived tabs / installed app)
    const check = () => reg.update().catch(() => {});
    setInterval(check, 60 * 60 * 1000);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') check(); });
  });

  // ---------------------------------------------------------- install prompt
  let deferred = null;
  const KEY = 'upc.pwa.dismissed';
  const dismissedRecently = () => { try { return Date.now() - (+localStorage.getItem(KEY) || 0) < 1000 * 60 * 60 * 24 * 14; } catch (e) { return false; } };

  window.addEventListener('beforeinstallprompt', e => {
    e.preventDefault();
    deferred = e;
    document.querySelectorAll('[data-pwa-install]').forEach(b => (b.hidden = false));
    if (dismissedRecently() || document.getElementById('pwaInstall')) return;
    const bar = document.createElement('div');
    bar.id = 'pwaInstall';
    bar.setAttribute('role', 'dialog');
    bar.style.cssText = 'position:fixed;bottom:24px;inset-inline-start:24px;z-index:1200;display:flex;gap:10px;align-items:center;background:#0B1736;color:#fff;padding:10px 10px 10px 16px;padding-inline-start:16px;border-radius:999px;box-shadow:0 20px 40px -12px rgba(11,23,54,.5);font-size:.88rem;max-width:calc(100vw - 120px)';
    bar.innerHTML = `<i class="fa-solid fa-mobile-screen" style="color:#F7941D"></i><span>${tr('ثبّت تطبيق UPC', 'Install the UPC app')}</span>
      <button type="button" data-act="install" style="border:0;border-radius:999px;background:#F7941D;color:#0B1736;font-weight:700;padding:6px 14px;cursor:pointer;font:inherit">${tr('تثبيت', 'Install')}</button>
      <button type="button" data-act="close" aria-label="${tr('إغلاق', 'Close')}" style="border:0;background:none;color:rgba(255,255,255,.6);cursor:pointer;font-size:1rem">&times;</button>`;
    bar.addEventListener('click', async ev => {
      const act = ev.target.closest('[data-act]')?.dataset.act;
      if (act === 'close') { try { localStorage.setItem(KEY, Date.now()); } catch (x) {} bar.remove(); }
      if (act === 'install') install();
    });
    document.body.appendChild(bar);
  });

  async function install() {
    if (!deferred) return;
    deferred.prompt();
    const { outcome } = await deferred.userChoice;
    deferred = null;
    document.getElementById('pwaInstall')?.remove();
    if (outcome === 'accepted') toast(tr('تم تثبيت التطبيق', 'App installed'), 'success');
  }
  document.addEventListener('click', e => { if (e.target.closest('[data-pwa-install]')) { e.preventDefault(); install(); } });
  window.addEventListener('appinstalled', () => document.getElementById('pwaInstall')?.remove());
})();
