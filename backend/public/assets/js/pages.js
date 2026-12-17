/* UPC Website — inner-page helpers (loaded after main.js) */
(function (U) {
  'use strict';
  // Content is rendered by JS, so the browser cannot jump to #hash on load by itself.
  window.addEventListener('load', () => {
    if (!location.hash || location.hash.length < 2) return;
    setTimeout(() => {
      let el = null; try { el = document.querySelector(decodeURIComponent(location.hash)); } catch (e) { return; }
      if (!el) return;
      if (U.lenis) U.lenis.scrollTo(el, { offset: -90, immediate: true });
      else window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY - 90 });
      if (window.ScrollTrigger) ScrollTrigger.refresh();
    }, 350);
  });
})(window.UPC);
