/* UPC Platform — Service Worker
 * Served by Laravel at /sw.js (App\Http\Controllers\PwaController) which injects:
 *   VERSION  hash of every precached file's mtime → any deploy that changes an asset ships a new SW
 *   BASE     app base path ("/" or "/sub/")
 *   PRECACHE app-shell URLs
 *
 * Strategies
 *   app shell (css/js/fonts/vendor, offline page)   precache on install, cache-first (query-insensitive)
 *   other static css/js/fonts                       stale-while-revalidate
 *   images (site assets + PUBLIC CMS uploads)       cache-first, LRU-trimmed
 *   public website pages                            network-first → cached copy → offline page
 *   ERP / portal / APIs / auth / POST               NEVER cached (network only; offline page on navigation failure)
 */
const VERSION = '__VERSION__';
const BASE = '__BASE__';
const OFFLINE_URL = BASE + 'offline';
const PRECACHE_URLS = __PRECACHE__;

const CACHE = {
  shell: 'upc-shell-' + VERSION,
  static: 'upc-static-' + VERSION,
  pages: 'upc-pages-' + VERSION,
  images: 'upc-images-v1'          // content-addressed enough; trimmed, survives deploys
};
const LIMITS = { pages: 40, images: 250 };

// Paths (relative to BASE) that must never touch a cache
const PRIVATE = [/^erp(\/|$)/, /^portal(\/|$)/, /^lang\//, /^site-api\//, /^sw\.js$/, /^up$/, /^login/, /^logout/];
// Only public CMS upload folders may be cached (documents, receipts, drawings… are private)
const PUBLIC_UPLOADS = /^storage\/uploads\/(projects|services|partners|certificates|media|categories|equipment|records)\//;

self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE.shell);
    // `reload` bypasses the HTTP cache so a new SW never precaches stale files
    await Promise.all(PRECACHE_URLS.map(url => cache.add(new Request(url, { cache: 'reload' })).catch(() => null)));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const keep = new Set(Object.values(CACHE));
    for (const key of await caches.keys()) {
      if (key.startsWith('upc-') && !keep.has(key)) await caches.delete(key);
    }
    if (self.registration.navigationPreload) await self.registration.navigationPreload.enable();
    await self.clients.claim();
  })());
});

self.addEventListener('message', event => {
  if (event.data === 'SKIP_WAITING') self.skipWaiting();
  if (event.data === 'CLEAR_PAGES') caches.delete(CACHE.pages);
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return;                       // POST/PUT/DELETE → network
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;         // third-party → browser default
  if (!url.pathname.startsWith(BASE)) return;
  const path = url.pathname.slice(BASE.length);

  if (PRIVATE.some(re => re.test(path)) || req.headers.get('accept') === 'application/json') {
    // Never cached. Navigations still get the offline page instead of the browser error.
    if (req.mode === 'navigate') event.respondWith(fetch(req).catch(() => offline()));
    return;
  }

  if (req.mode === 'navigate') return event.respondWith(networkFirstPage(event));
  if (/^storage\//.test(path) && !PUBLIC_UPLOADS.test(path)) return;
  if (/\.(png|jpe?g|webp|gif|svg|ico|avif)$/i.test(path)) return event.respondWith(cacheFirstImage(req));
  if (/^(assets\/(css|js|fonts)|vendor)\//.test(path) || /\.(css|js|woff2?|ttf)$/i.test(path)) return event.respondWith(staticAsset(req));
  if (/^manifest\.webmanifest$/.test(path)) return event.respondWith(fetch(req).catch(() => caches.match(req, { ignoreSearch: true })));
});

async function offline() {
  return (await caches.match(OFFLINE_URL)) || new Response('<h1>Offline</h1>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

async function networkFirstPage(event) {
  const req = event.request;
  try {
    const res = (await event.preloadResponse) || await fetch(req);
    // cache only clean, public, successful HTML pages (no redirects to login, no errors)
    if (res.ok && !res.redirected && res.type === 'basic' && (res.headers.get('content-type') || '').includes('text/html')
        && !/no-store/.test(res.headers.get('cache-control') || '')) {
      const copy = res.clone();
      caches.open(CACHE.pages).then(c => c.put(stripLang(req.url), copy)).then(() => trim(CACHE.pages, LIMITS.pages));
    }
    return res;
  } catch (e) {
    const cached = await caches.match(stripLang(req.url), { cacheName: CACHE.pages });
    return cached || offline();
  }
}

async function staticAsset(req) {
  // `?v=<mtime>` URLs (asset_v) must match exactly so a changed file is never served stale
  const versioned = new URL(req.url).searchParams.has('v');
  const cached = await caches.match(req, { ignoreSearch: !versioned });
  if (cached) {
    // precached shell is version-locked; anything else is refreshed in the background
    const inShell = await (await caches.open(CACHE.shell)).match(req, { ignoreSearch: true });
    if (!inShell) refresh(req, CACHE.static);
    return cached;
  }
  return refresh(req, CACHE.static).then(r => r || fetch(req));
}

async function cacheFirstImage(req) {
  const cached = await caches.match(req, { ignoreSearch: true });
  if (cached) return cached;
  try {
    const res = await fetch(req);
    if (res.ok && res.type === 'basic') {
      const copy = res.clone();
      caches.open(CACHE.images).then(c => c.put(req, copy)).then(() => trim(CACHE.images, LIMITS.images));
    }
    return res;
  } catch (e) {
    return new Response('', { status: 504 });
  }
}

async function refresh(req, cacheName) {
  try {
    const res = await fetch(req);
    if (res.ok && res.type === 'basic') {
      const copy = res.clone();
      (await caches.open(cacheName)).put(req, copy);
    }
    return res;
  } catch (e) {
    return null;
  }
}

function stripLang(href) {
  const u = new URL(href);
  u.searchParams.delete('lang');
  return u.toString();
}

async function trim(cacheName, max) {
  const cache = await caches.open(cacheName);
  const keys = await cache.keys();
  for (let i = 0; i < keys.length - max; i++) await cache.delete(keys[i]);
}

// Sprint 10: Background Sync — ask open clients to flush the offline queue
self.addEventListener('sync', event => {
  if (event.tag === 'upc-offline-sync') {
    event.waitUntil(self.clients.matchAll({ type: 'window' }).then(clients =>
      clients.forEach(c => c.postMessage({ type: 'UPC_FLUSH_OFFLINE' }))));
  }
});
