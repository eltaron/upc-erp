/* Renders the 1200x630 share images (Open Graph / Twitter / WhatsApp previews) with headless Chrome.
 * Run from this folder:  node build-og.js
 * → backend/public/assets/img/og/{company,mep,eng-nour}.jpg  and  og/projects/<slug>.jpg (one per published project)
 * Project data: ../nour-build/projects.json (export it first if projects changed — see the README line in build-nour.js).
 */
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');
const sharp = require('../brochure-build/node_modules/sharp');

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const OUT = path.resolve(__dirname, '../../backend/public/assets/img/og');
const TPL = 'file:///' + path.resolve(__dirname, 'og.html').replace(/\\/g, '/');
const sleep = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(OUT + '/projects', { recursive: true });

const data = JSON.parse(fs.readFileSync(path.resolve(__dirname, '../nour-build/projects.json'), 'utf8'));
const ar = o => (o && typeof o === 'object' ? (o.ar || o.en) : (o || ''));
const jobs = [
  ['company', { type: 'company', imgs: ['assets/img/brochure/ajdan-island.jpg', 'assets/img/brochure/towers-b.jpg', 'assets/img/brochure/shubaily-sea.jpg'] }],
  ['mep', { type: 'mep', imgs: ['assets/img/projects/infinity-corniche/18.jpg', 'assets/img/projects/bayfront/01.jpg', 'assets/img/projects/imi-industrial/06.jpg'] }],
  ['eng-nour', { type: 'nour', img: 'assets/img/nour/portrait.jpg' }],
  ...data.projects.map(p => ['projects/' + p.id, { type: 'project', title: ar(p.title), loc: ar(p.location), scope: ar(p.scope), kicker: p.status === 'completed' ? 'من أعمالنا · منجز' : 'من أعمالنا · قيد التنفيذ', img: p.cover || (p.images || [])[0] }])
];

(async () => {
  const ch = spawn(CHROME, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--allow-file-access-from-files', '--remote-debugging-port=9337', '--user-data-dir=' + path.resolve(__dirname, 'chrome-profile'), 'about:blank']);
  let tabs; for (let i = 0; i < 40; i++) { try { tabs = await (await fetch('http://127.0.0.1:9337/json')).json(); break; } catch { await sleep(300); } }
  const ws = new WebSocket(tabs.find(t => t.type === 'page').webSocketDebuggerUrl); let id = 0; const pend = {};
  ws.onmessage = m => { const d = JSON.parse(m.data); if (pend[d.id]) { pend[d.id](d.result); delete pend[d.id]; } };
  await new Promise(r => (ws.onopen = r));
  const send = (method, params = {}) => new Promise(r => { pend[++id] = r; ws.send(JSON.stringify({ id, method, params })); });
  await send('Emulation.setDeviceMetricsOverride', { width: 1200, height: 630, deviceScaleFactor: 1, mobile: false });
  await send('Page.enable');
  for (const [name, params] of jobs) {
    await send('Page.navigate', { url: 'about:blank' });
    await send('Page.navigate', { url: TPL + '#' + encodeURIComponent(JSON.stringify(params)) });
    await sleep(900);
    await send('Runtime.evaluate', { expression: 'Promise.all([document.fonts.ready, ...[...document.images].map(i => i.complete ? 1 : new Promise(r => { i.onload = i.onerror = r; }))])', awaitPromise: true });
    const s = await send('Page.captureScreenshot', { format: 'png', clip: { x: 0, y: 0, width: 1200, height: 630, scale: 1 } });
    await sharp(Buffer.from(s.data, 'base64')).jpeg({ quality: 84, mozjpeg: true }).toFile(OUT + '/' + name + '.jpg');
    console.log('og', name);
  }
  ws.close(); ch.kill();
})();
