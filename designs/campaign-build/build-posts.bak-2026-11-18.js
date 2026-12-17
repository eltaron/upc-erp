/* UPC social campaign — 14 posts (one month, 3 a week + extras), 1080x1350 (Instagram / Facebook / LinkedIn portrait).
 * Run from this folder:  node build-posts.js        → ../campaign-2026/NN-<name>.jpg  (+ _preview.jpg contact sheet)
 * Template: post.html (same identity as the profiles & share images). Images come from backend/public/assets/img.
 */
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');
const sharp = require('../brochure-build/node_modules/sharp');

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const OUT = path.resolve(__dirname, '../campaign-2026');
const TPL = 'file:///' + path.resolve(__dirname, 'post.html').replace(/\\/g, '/');
const sleep = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(OUT, { recursive: true });

const P = 'assets/img/projects/', B = 'assets/img/brochure/', L = 'assets/img/partners/';
const posts = [
  ['01-intro', { type: 'intro', kicker: 'الترا بروجرس للمقاولات · الخبر',
    title: 'نبني المشاريع الكبرى<br>في <em>المنطقة الشرقية</em>',
    sub: 'مقاولات عامة، أعمال MEP متكاملة وطاقة شمسية — من التصميم حتى التسليم.',
    stats: [['180+', 'مشروع منجز'], ['60+', 'عميل وشريك'], ['10+', 'سنوات خبرة قيادية'], ['20+', 'ميجاواط طاقة شمسية']],
    imgs: [B + 'ajdan-island.jpg', B + 'towers-b.jpg', B + 'shubaily-sea.jpg', P + 'infinity-corniche/18.jpg'] }],

  ['02-bayfront', { type: 'project', status: 'ongoing', kicker: 'إنارة الواجهة البحرية · أجدان', title: 'باي فرونت — كورنيش الخبر', loc: 'كورنيش الخبر',
    chips: ['أعمدة الإنارة', 'كشافات الحدائق والممرات', 'الكابلات والتوصيل', 'الاختبار والتشغيل'],
    imgs: [P + 'bayfront/06.jpg', P + 'bayfront/01.jpg', P + 'bayfront/03.jpg'] }],

  ['03-hvac', { type: 'service', num: '01', icon: 'fa-solid fa-fan', title: 'التكييف والتهوية HVAC',
    sub: 'أنظمة تكييف لكل أنواع المباني — توريد وتركيب وتشغيل وصيانة.',
    items: ['أنظمة VRF / VRV', 'تكييف DX', 'أنظمة المياه المبرّدة', 'التكييف المخفي (دكت)', 'مجاري الهواء', 'التهوية واتزان الهواء'],
    imgs: [P + 'conciled-hvac/02.jpg', P + 'imi-industrial/15.jpg', P + 'conciled-hvac/05.jpg'] }],

  ['04-jabeen', { type: 'project', status: 'ongoing', kicker: 'مجمع سكني · الهيئة الملكية', title: 'مشروع جبين بالجبيل — 200 فيلا', loc: 'مدينة الجبيل الصناعية',
    chips: ['أعمال الكهرباء', 'أعمال السباكة', 'لصالح ريتال'],
    imgs: [P + 'rcjy-villas/01.jpg', P + 'rcjy-villas/site-01.jpg', P + 'rcjy-villas/02.jpg'] }],

  ['05-electrical', { type: 'service', num: '02', icon: 'fa-solid fa-bolt', title: 'الكهرباء وتوزيع الطاقة',
    sub: 'من المواسير داخل الخرسانة حتى اللوحات الرئيسية — كهربة كاملة للمبنى.',
    items: ['لوحات MDB / SMDB', 'المحولات والكابلات', 'حوامل الكابلات', 'الإنارة الداخلية والخارجية', 'التيار الخفيف وإنذار الحريق', 'الاختبار والتشغيل'],
    imgs: [P + 'infinity-corniche/11.jpg', P + 'shubaily-mall/03.jpg', P + 'imi-industrial/01.jpg'] }],

  ['06-nobu', { type: 'project', status: 'ongoing', kicker: 'برج فندقي فاخر · ريتال', title: 'فندق نوبو — الخبر', loc: 'الخبر',
    chips: ['أعمال MEP', 'أبراج', 'ضيافة'],
    imgs: [P + 'nobu-hotel/01.jpg', P + 'nobu-hotel/02.jpg', B + 'towers-b.jpg'] }],

  ['07-fire-plumbing', { type: 'service', num: '03', icon: 'fa-solid fa-fire-extinguisher', title: 'مكافحة الحريق والسباكة',
    sub: 'شبكات حماية ومياه وصرف منفّذة بدقة ومختبرة قبل التسليم.',
    items: ['شبكات الرشاشات', 'مضخات الحريق', 'الحنفيات وأنظمة الإطفاء', 'شبكات المياه', 'الصرف الصحي', 'التمديدات الصحية'],
    imgs: [P + 'qimam-villas/01.jpg', B + 'ishraqah-site.jpg', P + 'qimam-villas/11.jpg'] }],

  ['08-infinity', { type: 'project', status: 'completed', kicker: 'أعمال كهرباء · أجدان', title: 'إنفينيتي أجدان الكورنيش', loc: 'كورنيش الخبر',
    chips: ['المواسير الداخلية', 'الأنابيب المعدنية', 'لوحات التوزيع', 'تنظيم الكابلات'],
    imgs: [P + 'infinity-corniche/18.jpg', P + 'infinity-corniche/09.jpg', P + 'infinity-corniche/14.jpg'] }],

  ['09-solar', { type: 'service', num: '04', icon: 'fa-solid fa-solar-panel', title: 'الطاقة الشمسية',
    sub: 'أكثر من 20 ميجاواط منفّذة — حلول للأسطح والمصانع والمشاريع التجارية.',
    items: ['أنظمة الأسطح', 'المحطات الأرضية', 'المظلات الشمسية', 'المصانع والمنشآت', 'التخزين بالبطاريات', 'الربط بالشبكة'],
    imgs: [B + 'solar-roof.jpg', B + 'solar-field.jpg', B + 'solar-canopy.jpg'] }],

  ['10-shubaily', { type: 'project', status: 'completed', kicker: 'معلم على الواجهة البحرية', title: 'الشبيلي جراند مول', loc: 'الخبر',
    chips: ['اللوحات الرئيسية', 'الصواعد', 'حوامل الكابلات', 'التوزيع النهائي'],
    imgs: [P + 'shubaily-mall/01.jpg', P + 'shubaily-mall/03.jpg', P + 'shubaily-mall/25.jpg'] }],

  ['11-contracting', { type: 'service', num: '05', icon: 'fa-solid fa-helmet-safety', title: 'المقاولات العامة',
    sub: 'من الهيكل الخرساني حتى التشطيبات — فلل، أبراج، مدارس ومراكز تجارية.',
    items: ['الأعمال الخرسانية', 'المباني والبلوك', 'التشطيبات', 'الفلل والمجمعات السكنية', 'المباني التجارية', 'المشاريع الحكومية'],
    imgs: [P + 'taaziz-tower/01.jpg', B + 'towers-a.jpg', B + 'villa.jpg'] }],

  ['12-imi', { type: 'project', status: 'completed', kicker: 'مجمع صناعي · رأس الخير', title: 'مجمع IMI الصناعي', loc: 'رأس الخير',
    chips: ['توزيع طاقة للأحمال الثقيلة', 'لوحات تحكم صناعية', 'الاختبار والتشغيل'],
    imgs: [P + 'imi-industrial/19.jpg', P + 'imi-industrial/25.jpg', P + 'imi-industrial/21.jpg'] }],

  ['14-talal-qamra', { type: 'project', status: 'ongoing', kicker: 'تشطيبات معمارية · بالشراكة مع ريتال', title: 'تلال قمرة — صفوى', loc: 'صفوى',
    chips: ['اللياسة الداخلية والخارجية', 'السيراميك والنعلات', 'الدهانات', 'الجبس بورد', 'أعمال الرخام'],
    imgs: [P + 'talal-qamra/02.jpg', P + 'talal-qamra/03.jpg', P + 'talal-qamra/01.jpg'], pos: '35% 50%' }],

  ['13-clients', { type: 'clients', kicker: 'شركاء النجاح', title: 'ثقة <em>كبار المطورين</em><br>في المملكة',
    sub: 'فخورون بالعمل مع نخبة من الجهات والمطورين في المنطقة الشرقية.',
    logos: ['ajdan', 'retal', 'royal_commission', 'nobu-hotels', 'saudia_electric_company', 'public_invest', 'aramco', 'roshin', 'magrabi', 'khrafy', 'grand_mall', 'sky_hotel'].map(n => L + n + '.png' + (['nobu-hotels', 'grand_mall'].includes(n) ? '#dark' : '')) }]   // white logos → navy card
];

(async () => {
  const only = process.argv[2];   // optional: build one post, e.g. node build-posts.js 04
  const ch = spawn(CHROME, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--allow-file-access-from-files', '--remote-debugging-port=9338', '--user-data-dir=' + path.resolve(__dirname, '../og-build/chrome-profile'), 'about:blank']);
  let tabs; for (let i = 0; i < 40; i++) { try { tabs = await (await fetch('http://127.0.0.1:9338/json')).json(); break; } catch { await sleep(300); } }
  const ws = new WebSocket(tabs.find(t => t.type === 'page').webSocketDebuggerUrl); let id = 0; const pend = {};
  ws.onmessage = m => { const x = JSON.parse(m.data); if (pend[x.id]) { pend[x.id](x.result); delete pend[x.id]; } };
  await new Promise(r => (ws.onopen = r));
  const send = (method, params = {}) => new Promise(r => { pend[++id] = r; ws.send(JSON.stringify({ id, method, params })); });
  await send('Emulation.setDeviceMetricsOverride', { width: 1080, height: 1350, deviceScaleFactor: 1, mobile: false });
  await send('Page.enable');
  for (const [name, params] of posts) {
    if (only && !name.startsWith(only)) continue;
    await send('Page.navigate', { url: 'about:blank' });
    await send('Page.navigate', { url: TPL + '#' + encodeURIComponent(JSON.stringify(params)) });
    await sleep(1000);
    await send('Runtime.evaluate', { expression: 'Promise.all([document.fonts.ready, ...[...document.images].map(i => i.complete ? 1 : new Promise(r => { i.onload = i.onerror = r; }))])', awaitPromise: true });
    const s = await send('Page.captureScreenshot', { format: 'png', clip: { x: 0, y: 0, width: 1080, height: 1350, scale: 1 } });
    await sharp(Buffer.from(s.data, 'base64')).jpeg({ quality: 92, mozjpeg: true }).toFile(OUT + '/' + name + '.jpg');
    console.log('post', name);
  }
  ws.close(); ch.kill();

  // contact sheet for a quick review
  const files = posts.map(p => OUT + '/' + p[0] + '.jpg').filter(f => fs.existsSync(f));
  const tw = 270, th = 338, cols = 5, comps = [];
  for (let i = 0; i < files.length; i++) comps.push({ input: await sharp(files[i]).resize(tw, th).toBuffer(), left: (i % cols) * (tw + 10), top: Math.floor(i / cols) * (th + 10) });
  await sharp({ create: { width: cols * (tw + 10), height: Math.ceil(files.length / cols) * (th + 10), channels: 3, background: '#ffffff' } }).composite(comps).jpeg({ quality: 80 }).toFile(OUT + '/_preview.jpg');
})();
