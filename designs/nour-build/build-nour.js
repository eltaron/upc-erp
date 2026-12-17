/* Eng. Nour El-Den Ghanem Yousef — personal portfolio deck, UPC "Arch Luxe" identity.
 * Projects come from projects.json (exported from the CMS: all published Ultra Progress projects).
 * Run: node build-nour.js  → ../eng-nour-portfolio-2026.pptx  (+ copy into backend/public/assets/files)
 */
const NM = 'D:/xamp/htdocs/erb/upc/بورتفليو/brochure-build/node_modules/';
const fs = require('fs');
const path = require('path');
const sharp = require(NM + 'sharp');
const React = require(NM + 'react');
const RDS = require(NM + 'react-dom/server');
const fa = require(NM + 'react-icons/fa6');
const pptxgen = require(NM + 'pptxgenjs');

const ROOT = 'D:/xamp/htdocs/erb/upc';
const PUB = ROOT + '/backend/public/';
const IMG = PUB + 'assets/img/';
const OUT = path.resolve(__dirname, '..', 'eng-nour-portfolio-2026.pptx');
const CACHE = __dirname + '/cache/';
fs.mkdirSync(CACHE, { recursive: true });
const DATA = JSON.parse(fs.readFileSync(__dirname + '/projects.json', 'utf8'));
const CATS = DATA.categories;
const PROJECTS = DATA.projects.slice().sort((a, b) => (a.status === 'ongoing' ? 0 : 1) - (b.status === 'ongoing' ? 0 : 1));   // ongoing first (stable)

/* ------------------------------------------------------------------ brand */
const C = { navy: '0B1736', navy2: '132247', deep: '070F24', orange: 'F7941D', orange2: 'FFAB4D', ink: 'B9650A', ala: 'F9F8F6', sand: 'F3F1EC', sand2: 'E9E5DC', char: '161A22', para: '4A5060', grey: '7D8494', white: 'FFFFFF', line: 'F3D9B8', lineDark: '2A3557', soft: 'FCEBD5', muted: 'C9CDD6' };
const NUM = 'Georgia', HEAD = 'Arial', BODY = 'Calibri';
const W = 13.333, H = 7.5, M = 0.6, PX = 150;

const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE';
pres.title = 'Eng. Nour El-Den Ghanem Yousef — Portfolio 2026';
pres.author = 'Eng. Nour El-Den Ghanem Yousef';
pres.company = 'Ultra Progress General Contracting';
pres.theme = { headFontFace: HEAD, bodyFontFace: BODY };

/* ------------------------------------------------------------------ image helpers */
const px = v => Math.round(v * PX);
const svgArch = (w, h) => Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><path d="M0 ${h} V${w / 2} A${w / 2} ${w / 2} 0 0 1 ${w} ${w / 2} V${h} Z" fill="#fff"/></svg>`);
const svgRound = (w, h, r) => Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="${w}" height="${h}" rx="${r}" ry="${r}" fill="#fff"/></svg>`);
const svgArchTop = (w, h, r) => Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><path d="M0 ${h} V${w / 2} A${w / 2} ${w / 2} 0 0 1 ${w} ${w / 2} V${h} Z" fill="#fff"/></svg>`);
let seq = 0;
async function shaped(src, wIn, hIn, { shape = 'rect', pos = 'centre', radius = 0.12 } = {}) {
  const w = px(wIn), h = px(hIn);
  const buf = await sharp(src).rotate().resize(w, h, { fit: 'cover', position: pos }).toBuffer();
  if (shape !== 'rect') {
    const mask = shape === 'arch' ? svgArch(w, h) : svgRound(w, h, px(radius));
    const file = CACHE + `img${++seq}.png`;
    await sharp(buf).ensureAlpha().composite([{ input: mask, blend: 'dest-in' }]).png({ compressionLevel: 9 }).toFile(file);
    return file;
  }
  const file = CACHE + `img${++seq}.jpg`;
  await sharp(buf).jpeg({ quality: 82, mozjpeg: true }).toFile(file);
  return file;
}
async function archOutline(wIn, hIn, color = C.orange) {
  const w = px(wIn), h = px(hIn), s = 3;
  const file = CACHE + `outline${++seq}.png`;
  await sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><path d="M${s} ${h} V${w / 2} A${w / 2 - s} ${w / 2 - s} 0 0 1 ${w - s} ${w / 2} V${h}" fill="none" stroke="#${color}" stroke-width="${s}" stroke-opacity=".85"/></svg>`)).png().toFile(file);
  return file;
}
const ICONS = {};
async function badge(name, variant = 'navy') {
  const key = name + variant;
  if (ICONS[key]) return ICONS[key];
  const V = { navy: [C.navy, C.orange], soft: [C.soft, C.ink], orange: [C.orange, C.navy], ghost: ['1E2A4D', C.orange2] }[variant];
  const svg = RDS.renderToStaticMarkup(React.createElement(fa[name], { size: 120, color: '#' + V[1] }));
  const inner = svg.replace(/^<svg[^>]*?(viewBox="[^"]+")[^>]*>/, '<svg x="65" y="102" width="120" height="120" $1 fill="#' + V[1] + '">');
  const file = CACHE + `badge-${key}.png`;
  await sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="250" height="290"><path d="M0 290 V125 A125 125 0 0 1 250 125 V290 Z" fill="#${V[0]}"/>${inner}</svg>`)).png().toFile(file);
  return (ICONS[key] = file);
}
async function monogram() {   // "N" inside a navy arch, for slide corners
  const file = CACHE + 'mono.png';
  await sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="230" height="270"><path d="M0 270 V115 A115 115 0 0 1 230 115 V270 Z" fill="#${C.navy}"/><text x="115" y="200" font-family="Georgia" font-style="italic" font-weight="700" font-size="120" fill="#${C.orange}" text-anchor="middle">N</text></svg>`)).png().toFile(file);
  return file;
}

/* ------------------------------------------------------------------ text helpers */
const T = (s, text, o) => s.addText(text, Object.assign({ isTextBox: true, margin: 0, fontFace: BODY, fontSize: 14, color: C.para, valign: 'top' }, o));
function kicker(s, num, label, x, y, dark = false) {
  T(s, num, { x, y, w: 0.5, h: 0.32, fontFace: NUM, italic: true, fontSize: 15, color: dark ? C.orange2 : C.orange });
  T(s, label.toUpperCase(), { x: x + 0.48, y: y + 0.04, w: 7, h: 0.28, fontSize: 11, bold: true, charSpacing: 2, color: dark ? C.orange2 : C.ink });
}
const headline = (s, parts, x, y, w, h, dark = false, size = 32) => T(s, parts.map(p => ({ text: p[0], options: { color: p[1] ? C.orange : (dark ? C.white : C.navy) } })), { x, y, w, h, fontFace: HEAD, bold: true, fontSize: size, valign: 'top' });
function card(s, x, y, w, h, fill = C.white, line = C.line) {
  s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h, rectRadius: 0.1, fill: { color: fill }, line: { color: line, width: 0.75 }, shadow: { type: 'outer', color: C.navy, opacity: 0.07, blur: 12, offset: 3, angle: 90 } });
}
const ticks = (s, items, x, y, w, h, o = {}) => T(s, items.map((t, i) => ({ text: t, options: { bullet: { code: '25C6' }, breakLine: i < items.length - 1, paraSpaceAfter: 6 } })), Object.assign({ x, y, w, h, fontSize: 13 }, o));
const NAME = 'Eng. Nour El-Den Ghanem Yousef';
let MONO;
function frame(s, dark, page) {
  s.background = { color: dark ? C.navy : C.ala };
  s.addImage({ path: MONO, x: W - M - 0.42, y: 0.42, w: 0.42, h: 0.49 });
  T(s, NAME + '  ·  Portfolio 2026', { x: M, y: H - 0.5, w: 7, h: 0.3, fontSize: 9, color: dark ? '8C93A6' : C.grey });
  T(s, String(page).padStart(2, '0'), { x: W - M - 0.8, y: H - 0.54, w: 0.8, h: 0.32, fontFace: NUM, italic: true, fontSize: 12, color: dark ? C.orange2 : C.ink, align: 'right' });
}
const pt = o => (o && typeof o === 'object' ? (o.en || o.ar) : (o || ''));
const catLabel = id => pt((CATS.find(c => c.id === id) || {}).label);
const pub = p => PUB + String(p || '').replace(/^\/+/, '');

/* ================================================================== CONTENT */
const arb = [
  ['FaScaleBalanced', 'Arbitration of engineering disputes', 'Neutral, independent arbitration of construction-contract disputes between owners, contractors and consultants.'],
  ['FaFileSignature', 'Expert-witness reports', 'Reasoned engineering expert reports for courts, arbitral tribunals and judicial bodies.'],
  ['FaHourglassHalf', 'Delay & claims analysis', 'Schedule and delay analysis; assessing extension-of-time and compensation claims.'],
  ['FaCalculator', 'Quantities & valuations', 'Measuring executed works; valuing payment certificates, variations and price differences.'],
  ['FaMagnifyingGlass', 'Defects investigation', 'Site inspections and investigation of construction and MEP defects, establishing liability.'],
  ['FaFileContract', 'Contract review', 'Review of construction contracts (incl. FIDIC forms), obligations and contractual risk.']
];
const steps = [['Case review', 'Contracts, correspondence & records'], ['Site inspection', 'Verify and document on site'], ['Engineering analysis', 'Quantities, time, cost & liability'], ['Reasoned report', 'Clear, defensible technical opinion']];
const career = [
  ['2026 — Present', 'General Manager', 'Ultra Progress General Contracting (UPC) — Al Khobar', 'Leads general contracting, MEP and solar works; every company project delivered under his management.', true],
  ['2020 — 09/2026', 'Project Manager — PMO', 'Nesaj Management Co. / Retal for Urban Development · 6 years', 'Governance, unified reporting and KPI control across a major real-estate portfolio of 10+ mega projects.'],
  ['2017 — 2020', 'Senior Electrical Engineer — Consultant', "Ta'aziz Real Estate Development / Al-Zahrani Holding", "Consultant & supervision engineer for Ta'azeez Tower."],
  ['2014 — 2017', 'Project Manager', 'Al Zahrani Trading & Contracting Co.', 'Government residential & education projects — Border Guard housing, Dammam University.'],
  ['2012 — 2014', 'Supervision Engineer', 'Consultancy Group Professionals — KSA', 'Supervising Ministry of Education projects.'],
  ['2007 — 2012', 'Electrical Engineer', 'North Delta Electricity Distribution Co. — Egypt', 'MV/LV design & coordination, ISO 9001 internal auditor, network upgrades.']
];
const earlier = ['JABEEN — Royal Commission Jubail & Yanbu', 'Nobu Hotel', 'Retal Rise', 'Ewan Tharwa — 386 villas', 'Al Remal — 52 villas', 'Nesaj Town Al-Khobar — 118 villas', 'Nesaj Town 2 — 1,653 villas', 'Nesaj Mosque', 'Al Fozan Mosque', 'Arsan Beach Club', 'Salasel Farm', 'Nice Jeddah', "Ta'azeez Tower", 'Border Guard Officers Housing — Azizia', 'Dammam University — Central Library', 'Dammam University — Warehouses & Workshops'];
const education = [
  ['FaGraduationCap', '2017', 'MSc Electrical Engineering', 'Al-Azhar University — Egypt'],
  ['FaBolt', '2010', 'Diploma, Electrical Power Engineering', 'Al-Azhar University'],
  ['FaBuildingColumns', '2006', 'BSc Electrical Engineering', 'Cairo University'],
  ['FaDiagramProject', '2021', 'Project Management Professional — PMP', 'PMI — USA'],
  ['FaShieldHalved', '2021', 'Risk Management Professional — RMP', 'PMI — USA']
];
const members = [['Saudi Council of Engineers — Consultant', '157117'], ['Federation of Arab Engineers', '16/16407'], ['Egyptian Syndicate of Engineers', '62/07346'], ['Project Management Institute (PMI)', '6764251']];
const certs = [['sce-consultant', 'SCE Consultant Classification'], ['sce-card', 'SCE Professional Card'], ['masters', "Master's — Al-Azhar"], ['bsc-cairo', 'BSc — Cairo University'], ['moe-appreciation', 'Appreciation — Ministry of Education'], ['arab-engineers', 'Federation of Arab Engineers']];

(async () => {
  MONO = await monogram();
  const logoLight = IMG + 'brand/logo-light.png', logoDark = IMG + 'brand/logo-dark.png';
  const LAR = 555 / 600;
  let page = 0;

  /* ---------- 01 · Cover */
  {
    const s = pres.addSlide(); page++;
    s.background = { color: C.navy };
    s.addShape(pres.shapes.RECTANGLE, { x: 0, y: H - 0.08, w: W, h: 0.08, fill: { color: C.orange }, line: { color: C.orange, width: 0 } });
    const aw = 4.3, ah = 5.9, ax = W - M - aw - 0.2, ay = 0.95;
    s.addImage({ path: await archOutline(aw, ah), x: ax + 0.25, y: ay + 0.25, w: aw, h: ah });
    s.addImage({ path: await shaped(IMG + 'nour/portrait.jpg', aw, ah, { shape: 'arch', pos: 'top' }), x: ax, y: ay, w: aw, h: ah });
    T(s, 'PORTFOLIO 2026', { x: M, y: 0.8, w: 5, h: 0.3, fontSize: 12, bold: true, charSpacing: 4, color: C.orange2 });
    T(s, [{ text: 'Eng. Nour El-Den\n', options: { color: C.white } }, { text: 'Ghanem ', options: { color: C.orange } }, { text: 'Yousef', options: { color: C.white } }], { x: M, y: 1.45, w: 7.3, h: 2.0, fontFace: HEAD, bold: true, fontSize: 48 });
    T(s, 'م. نور الدين غانم يوسف', { x: M, y: 3.45, w: 7.3, h: 0.5, fontFace: HEAD, bold: true, fontSize: 22, color: C.muted, rtlMode: true, align: 'left' });
    const roles = [['FaDiagramProject', 'Project Manager', 'PMP · RMP · 20 years'], ['FaScaleBalanced', 'Arbitrator & Engineering Expert', 'Construction disputes'], ['FaBuilding', 'General Manager', 'Ultra Progress General Contracting']];
    for (let i = 0; i < 3; i++) {
      const y = 4.25 + i * 0.72;
      s.addImage({ path: await badge(roles[i][0], 'ghost'), x: M, y, w: 0.46, h: 0.53 });
      T(s, roles[i][1], { x: M + 0.65, y: y + 0.02, w: 6.5, h: 0.3, fontSize: 16, bold: true, color: C.white });
      T(s, roles[i][2], { x: M + 0.65, y: y + 0.3, w: 6.5, h: 0.26, fontSize: 11.5, color: '8C93A6' });
    }
    s.addImage({ path: logoLight, x: M, y: H - 0.95, w: 0.62 * LAR, h: 0.62 });
    T(s, 'Ultra Progress General Contracting · Al Khobar, KSA', { x: M + 0.75, y: H - 0.77, w: 6, h: 0.3, fontSize: 10.5, color: '8C93A6' });
  }

  /* ---------- 02 · Profile */
  {
    const s = pres.addSlide(); frame(s, false, ++page);
    kicker(s, '01', 'Profile', M, 0.55);
    headline(s, [['From ', 0], ['managing projects', 1], [' to resolving their disputes', 0]], M, 0.95, 7.2, 1.3);
    T(s, 'A PMP and RMP certified engineer and project manager, a Consultant at the Saudi Council of Engineers and a member of the Federation of Arab Engineers. Twenty years running major construction portfolios in Saudi Arabia — from planning and contracting to handover — give him the practical, precise view he brings to arbitration and engineering expert reports. Today he leads Ultra Progress General Contracting as General Manager.', { x: M, y: 2.35, w: 7.1, h: 1.6, fontSize: 14.5, lineSpacingMultiple: 1.15 });
    const facts = [['Current role', 'GM — Ultra Progress'], ['Arbitration', 'Arbitrator & engineering expert'], ['Previously', 'Project Manager, PMO — Nesaj - Retal (6 yrs)'], ['Certifications', 'PMP · RMP (PMI)'], ['Geography', 'Saudi Arabia · Egypt'], ['Languages', 'Arabic · English']];
    facts.forEach((f, i) => {
      const x = M + (i % 2) * 3.6, y = 4.15 + Math.floor(i / 2) * 0.72;
      s.addShape(pres.shapes.LINE, { x, y: y + 0.66, w: 3.4, h: 0, line: { color: C.line, width: 0.75 } });
      T(s, f[0].toUpperCase(), { x, y: y + 0.06, w: 3.4, h: 0.22, fontSize: 9, bold: true, charSpacing: 1.5, color: C.grey });
      T(s, f[1], { x, y: y + 0.29, w: 3.4, h: 0.3, fontSize: 13.5, bold: true, color: C.navy });
    });
    const stats = [['20+', 'Years in construction'], [String(PROJECTS.length), 'Ultra Progress projects he led'], ['6', 'Years in the Nesaj - Retal PMO']];
    for (let i = 0; i < 3; i++) {
      const x = 8.35, y = 1.0 + i * 1.95, w = W - M - 8.35;
      card(s, x, y, w, 1.7, i === 1 ? C.navy : C.white, i === 1 ? C.navy : C.line);
      T(s, stats[i][0], { x: x + 0.35, y: y + 0.22, w: w - 0.7, h: 0.8, fontFace: NUM, bold: true, fontSize: 44, color: i === 1 ? C.orange : C.navy });
      T(s, stats[i][1], { x: x + 0.35, y: y + 1.08, w: w - 0.7, h: 0.35, fontSize: 13, bold: true, color: i === 1 ? C.white : C.para });
    }
  }

  /* ---------- 03 · Arbitration & expert witness */
  {
    const s = pres.addSlide(); frame(s, true, ++page);
    kicker(s, '02', 'Arbitration & expert witness', M, 0.55, true);
    headline(s, [['Arbitrator and engineering expert in ', 0], ['construction disputes', 1]], M, 0.95, 9.5, 1.0, true, 30);
    const cw = (W - 2 * M - 0.5) / 3, ch = 1.85;
    for (let i = 0; i < 6; i++) {
      const x = M + (i % 3) * (cw + 0.25), y = 2.05 + Math.floor(i / 3) * (ch + 0.2);
      card(s, x, y, cw, ch, C.navy2, C.lineDark);
      s.addImage({ path: await badge(arb[i][0], 'orange'), x: x + 0.28, y: y + 0.28, w: 0.48, h: 0.56 });
      T(s, '0' + (i + 1), { x: x + cw - 0.8, y: y + 0.22, w: 0.55, h: 0.4, fontFace: NUM, italic: true, fontSize: 20, color: '3A4670', align: 'right' });
      T(s, arb[i][1], { x: x + 0.28, y: y + 0.95, w: cw - 0.5, h: 0.32, fontSize: 14.5, bold: true, color: C.white });
      T(s, arb[i][2], { x: x + 0.28, y: y + 1.28, w: cw - 0.5, h: 0.5, fontSize: 10.5, color: C.muted });
    }
    const sw = (W - 2 * M) / 4, sy = 6.18;
    steps.forEach((st, i) => {
      const x = M + i * sw;
      T(s, '0' + (i + 1), { x, y: sy, w: 0.5, h: 0.4, fontFace: NUM, italic: true, fontSize: 18, color: C.orange2 });
      T(s, st[0], { x: x + 0.5, y: sy + 0.02, w: sw - 0.6, h: 0.26, fontSize: 12.5, bold: true, color: C.white });
      T(s, st[1], { x: x + 0.5, y: sy + 0.29, w: sw - 0.6, h: 0.26, fontSize: 10, color: '8C93A6' });
      if (i < 3) s.addShape(pres.shapes.LINE, { x: x + sw - 0.12, y: sy + 0.05, w: 0, h: 0.5, line: { color: C.lineDark, width: 0.75 } });
    });
  }

  /* ---------- 04 · Career */
  {
    const s = pres.addSlide(); frame(s, false, ++page);
    kicker(s, '03', 'Career', M, 0.55);
    headline(s, [['20 years of ', 0], ['delivery', 1], [' and leadership', 0]], M, 0.95, 9, 0.7);
    const top = 1.85, rh = 0.84, lx = M + 2.05;
    s.addShape(pres.shapes.LINE, { x: lx, y: top + 0.1, w: 0, h: rh * career.length - 0.3, line: { color: C.line, width: 1.5 } });
    career.forEach((c, i) => {
      const y = top + i * rh;
      T(s, c[0], { x: M, y: y + 0.02, w: 1.8, h: 0.3, fontFace: NUM, italic: true, fontSize: 13, color: C.ink, align: 'right' });
      s.addShape(pres.shapes.OVAL, { x: lx - 0.09, y: y + 0.07, w: 0.18, h: 0.18, fill: { color: c[4] ? C.orange : C.white }, line: { color: C.orange, width: 1.5 } });
      T(s, [{ text: c[1], options: { bold: true, color: C.navy, fontSize: 15 } }, { text: '   ' + c[2], options: { color: c[4] ? C.ink : C.grey, fontSize: 11.5, bold: !!c[4] } }], { x: lx + 0.3, y, w: W - M - lx - 0.3, h: 0.32 });
      T(s, c[3], { x: lx + 0.3, y: y + 0.34, w: W - M - lx - 0.3, h: 0.4, fontSize: 11.5 });
    });
  }

  /* ---------- 05 · Ultra Progress */
  {
    const s = pres.addSlide(); frame(s, true, ++page);
    kicker(s, '04', 'Current role', M, 0.55, true);
    s.addImage({ path: logoLight, x: M, y: 1.05, w: 1.0 * LAR, h: 1.0 });
    headline(s, [['General Manager of\n', 0], ['Ultra Progress', 1], [' General Contracting', 0]], M, 2.25, 6.5, 1.4, true, 28);
    T(s, 'Every company project has been delivered under his direct management — with a PMO mindset: clear governance, precise planning and close control of cost and quality, from general contracting to MEP and solar works.', { x: M, y: 3.8, w: 6.0, h: 1.3, fontSize: 14, color: C.muted, lineSpacingMultiple: 1.15 });
    const done = PROJECTS.filter(p => p.status === 'completed').length;
    const x0 = 7.3, wA = W - M - x0;
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: x0, y: 1.05, w: wA, h: 1.75, rectRadius: 0.1, fill: { color: C.orange }, line: { color: C.orange, width: 0 } });
    T(s, String(PROJECTS.length), { x: x0 + 0.35, y: 1.2, w: 2.2, h: 1.1, fontFace: NUM, bold: true, fontSize: 64, color: C.navy });
    T(s, 'Company projects delivered\nunder his management', { x: x0 + 2.3, y: 1.55, w: wA - 2.5, h: 0.8, fontSize: 15, bold: true, color: C.navy });
    [[done, 'Completed'], [PROJECTS.length - done, 'Ongoing']].forEach((v, i) => {
      const w = (wA - 0.2) / 2, x = x0 + i * (w + 0.2);
      card(s, x, 3.0, w, 1.3, C.navy2, C.lineDark);
      T(s, String(v[0]), { x: x + 0.3, y: 3.12, w: w - 0.6, h: 0.7, fontFace: NUM, bold: true, fontSize: 36, color: C.white });
      T(s, v[1], { x: x + 0.3, y: 3.82, w: w - 0.6, h: 0.3, fontSize: 12.5, color: C.muted });
    });
    const byCat = CATS.map(c => [pt(c.label), PROJECTS.filter(p => p.category === c.id).length]).filter(x => x[1]);
    const cw = (wA - 0.2 * 2) / 3;
    byCat.forEach((b, i) => {
      const x = x0 + (i % 3) * (cw + 0.2), y = 4.5 + Math.floor(i / 3) * 1.0;
      card(s, x, y, cw, 0.85, C.navy2, C.lineDark);
      T(s, String(b[1]), { x: x + 0.15, y: y + 0.12, w: 0.4, h: 0.6, fontFace: NUM, bold: true, fontSize: 22, color: C.orange2, valign: 'middle' });
      T(s, b[0], { x: x + 0.55, y: y + 0.1, w: cw - 0.62, h: 0.65, fontSize: 10.5, bold: true, color: C.white, valign: 'middle', fit: 'shrink' });
    });
  }

  /* ---------- 06 · Featured projects (first two, large) */
  const featured = PROJECTS.filter(p => p.featured).slice(0, 2);
  const feat = featured.length === 2 ? featured : PROJECTS.slice(0, 2);
  {
    const s = pres.addSlide(); frame(s, false, ++page);
    kicker(s, '05', 'Ultra Progress projects — featured', M, 0.55);
    headline(s, [['Landmark projects ', 0], ['under his leadership', 1]], M, 0.95, 9, 0.7);
    const w = (W - 2 * M - 0.4) / 2, h = 3.35;
    for (let i = 0; i < 2; i++) {
      const p = feat[i], x = M + i * (w + 0.4), y = 1.9;
      s.addImage({ path: await shaped(pub(p.cover || p.images[0]), w, h, { shape: 'round', radius: 0.14 }), x, y, w, h });
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: x + 0.25, y: y + 0.25, w: 1.35, h: 0.34, rectRadius: 0.17, fill: { color: p.status === 'completed' ? C.navy : C.orange }, line: { width: 0, color: C.navy } });
      T(s, p.status === 'completed' ? 'COMPLETED' : 'ONGOING', { x: x + 0.25, y: y + 0.29, w: 1.35, h: 0.26, fontSize: 9, bold: true, charSpacing: 1.5, align: 'center', color: p.status === 'completed' ? C.white : C.navy });
      T(s, catLabel(p.category).toUpperCase() + '  ·  ' + pt(p.location), { x, y: y + h + 0.18, w, h: 0.26, fontSize: 10, bold: true, charSpacing: 1.5, color: C.ink });
      T(s, pt(p.title), { x, y: y + h + 0.45, w, h: 0.4, fontFace: HEAD, fontSize: 20, bold: true, color: C.navy });
      T(s, pt(p.desc), { x, y: y + h + 0.88, w, h: 0.62, fontSize: 11, fit: 'shrink' });
    }
  }

  /* ---------- 07+ · All projects, 6 per slide */
  const rest = PROJECTS.filter(p => !feat.includes(p));
  const per = 6, pages = Math.ceil(rest.length / per);
  for (let pg = 0; pg < pages; pg++) {
    const s = pres.addSlide(); frame(s, pg % 2 === 1, ++page);
    const dark = pg % 2 === 1;
    kicker(s, '05', `All company projects · ${pg + 1}/${pages}`, M, 0.55, dark);
    headline(s, pg === 0 ? [['Every project, ', 0], ['one standard', 1]] : [['Ultra Progress ', 0], ['portfolio', 1]], M, 0.95, 9, 0.7, dark, 28);
    const chunk = rest.slice(pg * per, pg * per + per);
    const cw = (W - 2 * M - 0.5) / 3, ih = 1.42, ch = 2.4;
    for (let i = 0; i < chunk.length; i++) {
      const p = chunk[i], x = M + (i % 3) * (cw + 0.25), y = 1.7 + Math.floor(i / 3) * (ch + 0.13);
      card(s, x, y, cw, ch, dark ? C.navy2 : C.white, dark ? C.lineDark : C.line);
      s.addImage({ path: await shaped(pub(p.cover || p.images[0]), cw - 0.2, ih, { shape: 'round', radius: 0.1, pos: /rcjy-villas\/cover/.test(p.cover || '') ? 'top' : 'centre' }), x: x + 0.1, y: y + 0.1, w: cw - 0.2, h: ih });
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: x + 0.22, y: y + ih - 0.3, w: 1.15, h: 0.28, rectRadius: 0.14, fill: { color: p.status === 'completed' ? C.navy : C.orange }, line: { width: 0, color: C.navy } });
      T(s, p.status === 'completed' ? 'COMPLETED' : 'ONGOING', { x: x + 0.22, y: y + ih - 0.27, w: 1.15, h: 0.22, fontSize: 8, bold: true, charSpacing: 1, align: 'center', color: p.status === 'completed' ? C.white : C.navy });
      T(s, catLabel(p.category).toUpperCase(), { x: x + 0.25, y: y + ih + 0.18, w: cw - 0.5, h: 0.22, fontSize: 8.5, bold: true, charSpacing: 1.5, color: dark ? C.orange2 : C.ink });
      T(s, pt(p.title), { x: x + 0.25, y: y + ih + 0.4, w: cw - 0.5, h: 0.3, fontSize: 13.5, bold: true, color: dark ? C.white : C.navy, fit: 'shrink' });
      T(s, '◉  ' + pt(p.location) + (p.year ? '  ·  ' + p.year : ''), { x: x + 0.25, y: y + ih + 0.7, w: cw - 0.5, h: 0.2, fontSize: 9.5, color: dark ? '8C93A6' : C.grey });
    }
  }

  /* ---------- Earlier projects */
  {
    const s = pres.addSlide(); frame(s, false, ++page);
    kicker(s, '06', 'Before Ultra Progress', M, 0.55);
    headline(s, [['Mega projects managed at ', 0], ['Nesaj, Retal & Al-Zahrani', 1]], M, 0.95, 11, 0.7, false, 28);
    T(s, 'Over 2,200 villas plus hospitality, commercial and government projects across the Eastern Province, Jeddah and Jubail.', { x: M, y: 1.75, w: 9, h: 0.4, fontSize: 14 });
    let x = M, y = 2.5;
    const gap = 0.14, ph = 0.48;
    for (const t of earlier) {
      const w = Math.min(0.32 + t.length * 0.085, 5.5);
      if (x + w > W - M) { x = M; y += ph + gap; }
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h: ph, rectRadius: 0.24, fill: { color: C.white }, line: { color: C.line, width: 0.75 } });
      T(s, '✓ ' + t, { x: x + 0.15, y: y + 0.11, w: w - 0.2, h: 0.28, fontSize: 11.5, bold: true, color: C.navy });
      x += w + gap;
    }
    const tiles = [['brochure/towers-b.jpg', 'Nobu Hotel'], ['projects/taaziz-tower/01.jpg', "Ta'azeez Tower"], ['projects/nesaj-tower/01.jpg', 'Nesaj Town'], ['brochure/border-aerial.jpg', 'Border Guard Housing']];
    const tw = (W - 2 * M - 0.6) / 4, th = 1.75, ty = H - 0.75 - th;
    for (let i = 0; i < 4; i++) {
      const tx = M + i * (tw + 0.2);
      s.addImage({ path: await shaped(IMG + tiles[i][0], tw, th, { shape: 'round', radius: 0.1 }), x: tx, y: ty, w: tw, h: th });
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: tx + 0.15, y: ty + th - 0.5, w: tw - 0.3, h: 0.36, rectRadius: 0.18, fill: { color: C.navy, transparency: 15 }, line: { width: 0, color: C.navy } });
      T(s, tiles[i][1], { x: tx + 0.15, y: ty + th - 0.45, w: tw - 0.3, h: 0.26, fontSize: 11, bold: true, color: C.white, align: 'center' });
    }
  }

  /* ---------- Qualifications */
  {
    const s = pres.addSlide(); frame(s, false, ++page);
    kicker(s, '07', 'Qualifications', M, 0.55);
    headline(s, [['Academic education & ', 0], ['international credentials', 1]], M, 0.95, 11, 0.7, false, 28);
    const cw = (W - 2 * M - 0.8) / 5;
    for (let i = 0; i < 5; i++) {
      const e = education[i], x = M + i * (cw + 0.2), y = 1.9;
      card(s, x, y, cw, 2.35);
      s.addImage({ path: await badge(e[0], 'navy'), x: x + 0.25, y: y + 0.25, w: 0.5, h: 0.58 });
      T(s, e[1], { x: x + cw - 1.05, y: y + 0.25, w: 0.8, h: 0.4, fontFace: NUM, italic: true, fontSize: 18, color: C.sand2, align: 'right' });
      T(s, e[2], { x: x + 0.25, y: y + 1.0, w: cw - 0.45, h: 0.75, fontSize: 13, bold: true, color: C.navy, fit: 'shrink' });
      T(s, e[3], { x: x + 0.25, y: y + 1.8, w: cw - 0.45, h: 0.4, fontSize: 10.5, color: C.grey });
    }
    T(s, 'PROFESSIONAL MEMBERSHIPS', { x: M, y: 4.55, w: 6, h: 0.3, fontSize: 11, bold: true, charSpacing: 2, color: C.ink });
    const mw = (W - 2 * M - 0.6) / 4;
    members.forEach((m, i) => {
      const x = M + i * (mw + 0.2), y = 4.95;
      card(s, x, y, mw, 1.4);
      T(s, m[0], { x: x + 0.25, y: y + 0.2, w: mw - 0.5, h: 0.5, fontSize: 11.5, bold: true, color: C.para });
      T(s, m[1], { x: x + 0.25, y: y + 0.78, w: mw - 0.5, h: 0.45, fontFace: NUM, bold: true, fontSize: 22, color: C.navy });
    });
  }

  /* ---------- Certificates */
  {
    const s = pres.addSlide(); frame(s, true, ++page);
    kicker(s, '08', 'Certificates', M, 0.55, true);
    headline(s, [['Verified ', 1], ['documents', 0]], M, 0.95, 9, 0.7, true, 28);
    const cw = (W - 2 * M - 0.5) / 3, ih = 1.85, ch = 2.35;
    for (let i = 0; i < 6; i++) {
      const x = M + (i % 3) * (cw + 0.25), y = 1.75 + Math.floor(i / 3) * (ch + 0.2), file = IMG + 'nour/certs/' + certs[i][0] + '.jpg';
      const mt = await sharp(file).metadata(), ar = mt.width / mt.height;
      card(s, x, y, cw, ch, C.navy2, C.lineDark);
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: x + 0.12, y: y + 0.12, w: cw - 0.24, h: ih, rectRadius: 0.08, fill: { color: C.white }, line: { width: 0, color: C.white } });
      let h = ih - 0.16, w = h * ar; if (w > cw - 0.4) { w = cw - 0.4; h = w / ar; }
      s.addImage({ path: file, x: x + (cw - w) / 2, y: y + 0.12 + (ih - h) / 2, w, h });
      T(s, certs[i][1], { x: x + 0.2, y: y + ih + 0.2, w: cw - 0.4, h: 0.28, fontSize: 12, bold: true, color: C.white, align: 'center' });
    }
    T(s, '+ 18 more academic, professional and training certificates on the profile page.', { x: M, y: 6.72, w: 9, h: 0.25, fontSize: 10, color: '8C93A6' });
  }

  /* ---------- Contact */
  {
    const s = pres.addSlide(); page++;
    s.background = { color: C.navy };
    const aw = 3.6, ah = 4.9, ax = W - M - aw - 0.2, ay = 1.2;
    s.addImage({ path: await archOutline(aw, ah), x: ax + 0.22, y: ay + 0.22, w: aw, h: ah });
    s.addImage({ path: await shaped(IMG + 'nour/portrait.jpg', aw, ah, { shape: 'arch', pos: 'top' }), x: ax, y: ay, w: aw, h: ah });
    T(s, [{ text: "LET'S ", options: { color: C.white } }, { text: 'TALK', options: { color: C.orange } }], { x: M, y: 1.0, w: 7, h: 1.0, fontFace: HEAD, bold: true, fontSize: 54 });
    T(s, 'Available for arbitration and engineering expert reports — and for project management and delivery through Ultra Progress General Contracting.', { x: M, y: 2.1, w: 7.2, h: 0.9, fontSize: 16, color: C.muted });
    const ct = [['FaPhone', 'Mobile', '+966 55 126 1510'], ['FaWhatsapp', 'WhatsApp', '+966 55 126 1510'], ['FaEnvelope', 'Email', 'eng_nour2006@yahoo.com'], ['FaBuilding', 'Company', 'Ultra Progress General Contracting']];
    for (let i = 0; i < 4; i++) {
      const x = M + (i % 2) * 3.65, y = 3.35 + Math.floor(i / 2) * 1.3, w = 3.5;
      card(s, x, y, w, 1.12, C.navy2, C.lineDark);
      s.addImage({ path: await badge(ct[i][0], 'orange'), x: x + 0.22, y: y + 0.27, w: 0.5, h: 0.58 });
      T(s, ct[i][1].toUpperCase(), { x: x + 0.9, y: y + 0.22, w: w - 1.0, h: 0.26, fontSize: 9.5, bold: true, charSpacing: 2, color: C.orange2 });
      T(s, ct[i][2], { x: x + 0.9, y: y + 0.5, w: w - 1.05, h: 0.45, fontSize: 13, bold: true, color: C.white, fit: 'shrink' });
    }
    s.addImage({ path: logoLight, x: M, y: H - 0.95, w: 0.55 * LAR, h: 0.55 });
    T(s, '© 2026 ' + NAME + ' · Project Manager · Engineering Arbitrator & Expert', { x: M + 0.7, y: H - 0.78, w: 9, h: 0.3, fontSize: 10, color: '8C93A6' });
  }

  await pres.writeFile({ fileName: OUT });
  console.log('written', OUT, 'slides:', page);
})();
