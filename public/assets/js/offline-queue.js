/* UPC worker PWA — offline operation queue (Sprint 10).
 * Operations (attendance punch with GPS, task complete/create, daily
 * report) are stored in IndexedDB with a client UUID and posted to
 * /erp/api/pwa/sync when connectivity returns. The server is idempotent
 * per UUID, so retries and Background Sync replays are safe.
 * Usage: UPC.offline.punch('in'), UPC.offline.completeTask(id, notes),
 *        UPC.offline.dailyReport({...}), UPC.offline.pending()
 */
(function () {
  'use strict';
  const DB = 'upc-offline', STORE = 'ops';
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const uuid = () => (crypto.randomUUID ? crypto.randomUUID()
    : 'op-' + Date.now() + '-' + Math.random().toString(16).slice(2));

  function db() {
    return new Promise((res, rej) => {
      const r = indexedDB.open(DB, 1);
      r.onupgradeneeded = () => r.result.createObjectStore(STORE, { keyPath: 'clientOpId' });
      r.onsuccess = () => res(r.result);
      r.onerror = () => rej(r.error);
    });
  }
  async function tx(mode, fn) {
    const d = await db();
    return new Promise((res, rej) => {
      const t = d.transaction(STORE, mode), s = t.objectStore(STORE);
      const out = fn(s);
      t.oncomplete = () => res(out && out.result !== undefined ? out.result : out);
      t.onerror = () => rej(t.error);
    });
  }
  const all = () => tx('readonly', s => s.getAll());
  const put = op => tx('readwrite', s => s.put(op));
  const del = id => tx('readwrite', s => s.delete(id));

  function gps() {
    return new Promise(res => {
      if (!navigator.geolocation) return res({});
      navigator.geolocation.getCurrentPosition(
        p => res({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy) }),
        () => res({}), { timeout: 8000, maximumAge: 60000 });
    });
  }

  async function enqueue(type, payload) {
    const op = { clientOpId: uuid(), type, payload, occurredAt: new Date().toISOString() };
    await put(op);
    registerSync();
    flush(); // no-op while offline; immediate when online
    return op;
  }

  function registerSync() {
    if ('serviceWorker' in navigator && 'SyncManager' in window) {
      navigator.serviceWorker.ready.then(r => r.sync.register('upc-offline-sync')).catch(() => {});
    }
  }

  let flushing = false;
  async function flush() {
    if (flushing || !navigator.onLine) return { sent: 0 };
    const ops = await all();
    if (!ops.length) return { sent: 0 };
    flushing = true;
    try {
      const r = await fetch('/erp/api/pwa/sync', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
        body: JSON.stringify({ operations: ops }),
      });
      if (!r.ok) return { sent: 0, status: r.status };
      const data = await r.json();
      // applied + duplicate + rejected are all final: drop from the queue
      for (const res of data.results || []) await del(res.clientOpId);
      window.dispatchEvent(new CustomEvent('upc:offline-synced', { detail: data }));
      return { sent: (data.results || []).length };
    } catch (e) {
      return { sent: 0, error: String(e) };
    } finally { flushing = false; }
  }

  window.addEventListener('online', flush);
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', e => {
      if (e.data && e.data.type === 'UPC_FLUSH_OFFLINE') flush();
    });
  }

  window.UPC = window.UPC || {};
  UPC.offline = {
    enqueue, flush,
    pending: async () => (await all()).length,
    punch: async dir => enqueue(dir === 'in' ? 'attendance.check_in' : 'attendance.check_out', await gps()),
    completeTask: (taskId, notes) => enqueue('task.complete', { taskId, notes }),
    createTask: payload => enqueue('task.create', payload),
    dailyReport: payload => enqueue('daily_report.create', payload),
  };
  flush();
})();
