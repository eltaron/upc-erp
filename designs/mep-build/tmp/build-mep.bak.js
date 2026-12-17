/* UPC MEP Profile 2026 — Arch Luxe identity. Content: "new profile mep.pdf" + projects/track record/documents of the main profile.
 * Run: node build-mep.js  → ../mep-profile-2026.pptx  (helpers shared with ../brochure-build/build.js) */
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const React = require('react');
const RDS = require('react-dom/server');
const fa = require('react-icons/fa6');
const pptxgen = require('pptxgenjs');
const { applyTheme } = require(process.env.PPTX_SKILL + '/scripts/apply_theme.js');

const ROOT = 'D:/xamp/htdocs/erb/upc';
const IMG = ROOT + '/backend/public/assets/img/';
const MEDIA = path.resolve(__dirname, '..', 'brochure-build', 'media') + '/';
const PAGES = path.resolve(__dirname, '..', 'brochure-build', 'pages') + '/';
const OUT = path.resolve(__dirname, '..', 'mep-profile-2026.pptx');
const CACHE = __dirname + '/cache/';
fs.mkdirSync(CACHE, { recursive: true });

/* ------------------------------------------------------------------ brand */
const HEX = { navy: '0B1736', navy2: '132247', deep: '070F24', orange: 'F7941D', orange2: 'FFAB4D', ink: 'B9650A', ala: 'F9F8F6', sand: 'F3F1EC', sand2: 'E9E5DC', char: '161A22', para: '4A5060', grey: '7D8494', white: 'FFFFFF', line: 'F3D9B8', lineDark: '3A3B3E', ghost: '2B2C33' };
const THEME = {
  name: 'UPC Arch Luxe', headFontFace: 'Arial', bodyFontFace: 'Calibri',
  colors: { dk1: HEX.char, lt1: HEX.white, dk2: HEX.navy, lt2: HEX.ala, accent1: HEX.orange, accent2: HEX.navy2, accent3: HEX.ink, accent4: HEX.grey, accent5: HEX.orange2, accent6: HEX.sand, hlink: HEX.orange, folHlink: HEX.ink }
};
const NUM = 'Georgia';                 // Playfair-style numerals / italic kickers
const W = 13.333, H = 7.5, M = 0.6, PX = 150;

const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE';
pres.title = 'Ultra Progress Contracting — MEP Profile 2026';
pres.author = 'Ultra Progress Contracting (UPC)';
pres.company = 'Ultra Progress Contracting';
pres.theme = { headFontFace: THEME.headFontFace, bodyFontFace: THEME.bodyFontFace };
const C = pres.SchemeColor;            // text1/text2/background1/background2/accent1..6
const COL = { navy: C.text2, char: C.text1, white: C.background1, ala: C.background2, orange: C.accent1, navy2: C.accent2, ink: C.accent3, grey: C.accent4, orange2: C.accent5, sand: C.accent6 };

/* ------------------------------------------------------------------ image helpers (sharp) */
const px = v => Math.round(v * PX);
const svgArch = (w, h) => Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><path d="M0 ${h} V${w / 2} A${w / 2} ${w / 2} 0 0 1 ${w} ${w / 2} V${h} Z" fill="#fff"/></svg>`);
const svgRound = (w, h, r) => Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="${w}" height="${h}" rx="${r}" ry="${r}" fill="#fff"/></svg>`);
let seq = 0;
async function shaped(src, wIn, hIn, { shape = 'rect', bg = HEX.ala, pos = 'centre', extract, radius = 0.08 } = {}) {
  const w = px(wIn), h = px(hIn);
  let img = sharp(src);
  if (extract) img = img.extract(extract);
  let buf = await img.rotate().resize(w, h, { fit: 'cover', position: pos }).toBuffer();
  if (shape !== 'rect') {
    // arch / rounded: keep the area outside the shape TRANSPARENT (PNG) so no colour/black shows around the curve
    const mask = shape === 'arch' ? svgArch(w, h) : svgRound(w, h, px(radius));
    const file = CACHE + `img${++seq}.png`;
    await sharp(buf).ensureAlpha().composite([{ input: mask, blend: 'dest-in' }]).png({ compressionLevel: 9, effort: 8 }).toFile(file);
    return file;
  }
  const file = CACHE + `img${++seq}.jpg`;
  await sharp(buf).jpeg({ quality: 82, mozjpeg: true }).toFile(file);
  return file;
}
async function crop(page, box, wIn, hIn, opts = {}) {             // box in 1920×1080 page px
  const [x1, y1, x2, y2] = box.map(Math.round);
  return shaped(PAGES + page, wIn, hIn, Object.assign({ extract: { left: x1, top: y1, width: x2 - x1, height: y2 - y1 } }, opts));
}
async function archOutline(wIn, hIn, color = HEX.orange) {
  const w = px(wIn), h = px(hIn), s = 3;
  const file = CACHE + `outline${++seq}.png`;
  await sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><path d="M${s} ${h} V${w / 2} A${w / 2 - s} ${w / 2 - s} 0 0 1 ${w - s} ${w / 2} V${h}" fill="none" stroke="#${color}" stroke-width="${s}" stroke-opacity=".8"/></svg>`)).png().toFile(file);
  return file;
}
const ICON_CACHE = {};
async function badge(name, variant = 'navy') {
  const key = name + variant;
  if (ICON_CACHE[key]) return ICON_CACHE[key];
  const V = { navy: [HEX.navy, HEX.orange], soft: ['FCEBD5', HEX.ink], orange: [HEX.orange, HEX.navy], ghost: [HEX.ghost, HEX.orange2], white: [HEX.white, HEX.ink] }[variant];
  const svg = RDS.renderToStaticMarkup(React.createElement(fa[name], { size: 120, color: '#' + V[1] }));
  const inner = svg.replace(/^<svg[^>]*?(viewBox="[^"]+")[^>]*>/, '<svg x="65" y="102" width="120" height="120" $1 fill="#' + V[1] + '">');
  const file = CACHE + `badge-${key}.png`;
  await sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="250" height="290"><path d="M0 290 V125 A125 125 0 0 1 250 125 V290 Z" fill="#${V[0]}"/>${inner}</svg>`)).png().toFile(file);
  return (ICON_CACHE[key] = file);
}
const icon = async (name, color) => {           // plain icon (no badge)
  const svg = RDS.renderToStaticMarkup(React.createElement(fa[name], { size: 256, color: '#' + color }));
  const file = CACHE + `icon-${name}-${color}.png`;
  if (!fs.existsSync(file)) await sharp(Buffer.from((svg.includes('xmlns=') ? svg : svg.replace('<svg', '<svg xmlns="http://www.w3.org/2000/svg"')))).png().toFile(file);
  return file;
};

/* ------------------------------------------------------------------ layouts */
const logoDark = IMG + 'brand/logo-dark.png', logoLight = IMG + 'brand/logo-light.png';
function defineLayouts(logoAR) {
  const logoH = 0.52, logoW = logoH * logoAR;
  const common = (bg, logo, num, foot) => ({
    background: { color: bg },
    objects: [
      { image: { path: logo, x: W - M - logoW, y: 0.42, w: logoW, h: logoH } },
      { text: { text: 'Ultra Progress Contracting · MEP Profile 2026', options: { x: M, y: H - 0.5, w: 6, h: 0.3, fontSize: 9, color: foot, margin: 0 } } }
    ],
    slideNumber: { x: W - M - 0.6, y: H - 0.52, w: 0.6, h: 0.3, fontFace: NUM, fontSize: 11, color: num, align: 'right' },
    placeholders: true
  });
  const titleOpts = color => ({ placeholder: { options: { name: 'title', type: 'title', x: M, y: 0.92, w: 9.6, h: 0.95, fontSize: 34, bold: true, color, valign: 'top', align: 'left', margin: 0 }, text: '' } });
  const L = (title, bg, logo, num, foot, tcolor) => { const d = common(bg, logo, num, foot); d.title = title; d.objects.push(titleOpts(tcolor)); return d; };
  pres.defineSlideMaster(L('UPC Light', COL.ala, logoDark, COL.ink, COL.grey, COL.navy));
  pres.defineSlideMaster(L('UPC Sand', COL.sand, logoDark, COL.ink, COL.grey, COL.navy));
  pres.defineSlideMaster(L('UPC Navy', COL.navy, logoLight, COL.orange2, '8C93A6', COL.white));
  pres.defineSlideMaster({ title: 'UPC Full Bleed', background: { color: COL.navy }, objects: [] });
}

/* ------------------------------------------------------------------ text helpers */
const T = (slide, text, o) => slide.addText(text, Object.assign({ isTextBox: true, margin: 0, fontSize: 15, color: COL.para, valign: 'top' }, o));
function kicker(slide, num, label, x, y, dark = false) {
  T(slide, num, { x, y, w: 0.5, h: 0.32, fontFace: NUM, italic: true, fontSize: 15, color: dark ? COL.orange2 : COL.orange, objectName: 'kicker-num' });
  T(slide, label.toUpperCase(), { x: x + 0.48, y: y + 0.04, w: 5, h: 0.28, fontSize: 11, bold: true, charSpacing: 2, color: dark ? COL.orange2 : COL.ink, objectName: 'kicker-label', fit: 'shrink' });
}
const title = (slide, text) => slide.addText(text, { placeholder: 'title' });
const richTitle = (slide, parts, dark) => slide.addText(parts.map((p, i) => ({ text: p[0], options: { color: p[1] ? COL.orange : (dark ? COL.white : COL.navy), breakLine: false } })), { placeholder: 'title' });
function addSlide(layout, section) { return pres.addSlide({ masterName: layout, sectionTitle: section }); }
function card(slide, x, y, w, h, fill = COL.white, line = HEX.line) {
  slide.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h, rectRadius: 0.08, fill: { color: fill }, line: { color: line, width: 0.75 }, shadow: { type: 'outer', color: '0B1736', opacity: 0.08, blur: 14, offset: 4, angle: 90 } });
}
const pill = (slide, x, y, w, text, dark) => {
  slide.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w, h: 0.42, rectRadius: 0.21, fill: { color: dark ? COL.navy2 : COL.white }, line: { color: dark ? HEX.lineDark : HEX.line, width: 0.75 } });
  T(slide, text, { x: x + 0.2, y: y + 0.07, w: w - 0.3, h: 0.28, fontSize: 12, bold: true, color: dark ? COL.white : COL.navy, valign: 'middle' });
};
async function valuesRow(slide, items, x, y, w, dark = true) {   // icon badges + labels, evenly spaced
  const n = items.length, cw = w / n;
  for (let i = 0; i < n; i++) {
    const [ic, label] = items[i];
    slide.addImage({ path: await badge(ic, dark ? 'ghost' : 'soft'), x: x + i * cw + (cw - 0.5) / 2, y, w: 0.5, h: 0.58 });
    T(slide, label.toUpperCase(), { x: x + i * cw, y: y + 0.68, w: cw, h: 0.5, fontSize: 10.5, bold: true, align: 'center', color: dark ? COL.white : COL.navy, charSpacing: 1 });
    if (i) slide.addShape(pres.shapes.LINE, { x: x + i * cw, y: y + 0.1, w: 0, h: 1.0, line: { color: dark ? HEX.lineDark : HEX.line, width: 0.75 } });
  }
}
const ticks = (slide, items, x, y, w, h, o = {}) => T(slide, items.map((t, i) => ({ text: t, options: { bullet: { code: '25C6' }, breakLine: i < items.length - 1, paraSpaceAfter: 7 } })), Object.assign({ x, y, w, h, fontSize: 14, color: COL.para }, o));
/* ================================================================== TABLE helper */
function table(slide, header, rows, x, y, w, colW, o = {}) {
  const fs = o.fontSize || 11;
  const head = header.map(t => ({ text: t.toUpperCase(), options: { bold: true, color: HEX.white, fill: { color: HEX.navy }, fontSize: 9.5, charSpacing: 1, valign: 'middle' } }));
  const body = rows.map((r, ri) => r.map((c, ci) => ({ text: String(c), options: { color: ci === 0 ? HEX.ink : (ci === 1 ? HEX.navy : HEX.para), bold: ci === 1, fontFace: ci === 0 ? NUM : undefined, italic: ci === 0, fill: { color: ri % 2 ? HEX.ala : HEX.white }, fontSize: fs, valign: 'middle' } })));
  slide.addTable([head, ...body], { x, y, w, colW, rowH: o.rowH || 0.42, margin: [3, 8, 3, 8], border: { type: 'solid', color: HEX.line, pt: 0.75 }, fontFace: THEME.bodyFontFace, autoPage: false, objectName: o.name || 'table' });
}

/* ================================================================== MEP CONTENT
 * Source: "new profile mep.pdf" (21 pages) + projects / track record / documents of the main company profile.
 */
const media = n => MEDIA + n;
const B = IMG + 'brochure/', P = IMG + 'projects/', DOC = IMG + 'docs/', SRC = __dirname + '/src/';

const scope = [
  ['FaFan', 'HVAC', 'Mechanical', 'VRF / VRV, DX & chilled-water systems, ducting, ventilation and air balancing.'],
  ['FaFireExtinguisher', 'Firefighting', 'Mechanical', 'Sprinkler networks, fire pumps, hydrants and suppression systems.'],
  ['FaFaucetDrip', 'Plumbing', 'Mechanical', 'Water supply, drainage and sanitary networks for every building type.'],
  ['FaGears', 'Mechanical', 'Mechanical', 'Mechanical installations, pumps and plant-room works.'],
  ['FaBolt', 'Electrical', 'Electrical', 'Conduits, cable trays, wiring, lighting and complete building electrification.'],
  ['FaPlugCircleBolt', 'Power', 'Electrical', 'Power distribution, MDB / SMDB panels, transformers and cabling.'],
  ['FaNetworkWired', 'Low Current', 'Electrical', 'Data, CCTV, fire alarm, access control and communication networks.'],
  ['FaSolarPanel', 'Solar Cell', 'Electrical', 'Rooftop & ground-mounted solar PV, storage and grid connection.'],
  ['FaHouseSignal', 'Smart Home', 'Electrical', 'Home automation, smart lighting, climate and security control.']
];

const clientsA = [['MAGRABI', 'magrabi.png'], ['HEMAM ALSHARQ', 'hemmam.png'], ['KHARAFI', 'khrafy.png'], ['PIF', 'public_invest.png'], ['NOBU', 'nobu-hotels.png'], ['AJDAN', 'ajdan.png'], ['SKY HOTEL', 'sky_hotel.png'], ['EUROPLAST', 'ep.png'], ['HAYAL', 'hayal.png'], ['SEC', 'saudia_electric_company.png'], ['RETAL', 'retal.png'], ['APEX', 'apex.png']];
const clientsB = [['MAZAYA', 'mazaya.png'], ['ROYAL COMMISSION', 'royal_commission.png'], ['DHAHRAN EXPO', 'dharan_expo.png'], ['JABEEN', 'jabeen.png'], ['SHUBAILY GRAND MALL', 'grand_mall.png'], ['ROSHN', 'roshin.png']];

const previous = [['Himm Real Estate', 'Villas'], ['Dhahran Expo', 'Service Building'], ['Dammam Airport', 'Service Building'], ['Europlast Factory', 'Ras Al Khair'], ['Al Shobaily Mall', 'Al Khobar'], ['Al Malki Hotel', 'Hospitality'], ['Hayal Building', 'Commercial']];
const current = [['Infinity Ajdan Development', 'Al Khobar'], ['Apex Project', 'Commercial'], ['Wetan Villas', 'Residential'], ['Nobu Hotel — Retal', 'Al Khobar'], ['Magrabi Medical Centers', 'Maintenance'], ['Saudi Electricity Company — SEC', 'Utilities'], ['Bayfront — Ajdan', 'Corniche lighting'], ['Jabeen Jubail — 200 Villas', 'Royal Commission · Retal']];

// [num, kicker, name, location, MEP description, images (first = arch), tags]
const projects = [
  ['11', 'Integrated works', 'Qimam Construction Villas', 'Al-Rakah', 'Integrated MEP works for a villa community — embedded electrical conduits and boxes laid in the slabs and columns before casting, coordinated with plumbing and drainage sleeves from the structural stage.', [P + 'qimam-villas/13.jpg', P + 'qimam-villas/07.jpg', P + 'qimam-villas/11.jpg', P + 'qimam-villas/03.jpg'], ['Electrical', 'Plumbing', 'Integrated']],
  ['12', 'Industrial complex', 'IMI Industrial Complex', 'Ras Al Khair', 'Industrial Complex Project for the International Maritime Industries (IMI) — heavy-duty power distribution, industrial control panels, cable-tray networks and testing & commissioning.', [P + 'imi-industrial/06.jpg', P + 'imi-industrial/25.jpg', P + 'imi-industrial/02.jpg', P + 'imi-industrial/21.jpg'], ['Power', 'Control panels', 'Industrial']],
  ['13', 'Electrical works', 'Himm Real Estate Building', 'Al Khobar', 'Electrical works for the Himm Real Estate Development Company building — underground cable routes, power feeders and complete building electrification for premium office space.', [P + 'hemm-building/05.jpg', P + 'hemm-building/01.jpg', P + 'hemm-building/02.jpg', P + 'hemm-building/07.jpg'], ['Electrical', 'Power', 'Commercial']],
  ['14', 'Hospitality tower', 'Nobu Hotel', 'Al Khobar', 'A prestigious hospitality skyscraper (developed by Retal) — MEP works for a modern architectural icon of luxury lodging in the region.', [P + 'nobu-hotel/01.jpg', media('image8.png'), media('image43.png')], ['MEP', 'High-rise', 'Hospitality']],
  ['15', 'Electrical works', 'Infinity Ajdan Corniche', 'Al Khobar', 'Electrical works at the Infinity project, Ajdan Corniche — internal conduit installations, metal piping systems, distribution boards and cable management with high technical precision.', [P + 'infinity-corniche/08.jpg', P + 'infinity-corniche/18.jpg', P + 'infinity-corniche/11.jpg', P + 'infinity-corniche/16.jpg'], ['Electrical', 'Distribution', 'Mixed-use']],
  ['16', 'Waterfront landmark', 'Shubaily Grand Mall', 'Al Khobar', 'A massive waterfront commercial landmark — complex, high-capacity electrical infrastructure: main panels, risers, cable trays and final distribution across the mall.', [P + 'shubaily-mall/02.jpg', P + 'shubaily-mall/01.jpg', P + 'shubaily-mall/12.jpg', P + 'shubaily-mall/28.jpg'], ['Electrical', 'Panels', 'Retail']],
  ['17', 'Hotel project', 'Hotel Project in Al Khobar', 'Al Khobar', 'Electrical installation for a hotel project in Al Khobar — distribution boards, isolators, final circuits and site supervision by the UPC MEP team.', [P + 'hotel-khobar/01.jpg', P + 'hotel-khobar/04.jpg', P + 'hotel-khobar/02.jpg', P + 'hotel-khobar/05.jpg'], ['Electrical', 'Distribution', 'Hospitality']],
  ['19', 'Waterfront lighting', 'Bayfront — Al Khobar Corniche', 'Al Khobar · Ajdan', 'External lighting works for Bayfront, the waterfront leisure destination developed by Ajdan on the Al Khobar Corniche — lighting poles, landscape and pathway spotlights, cabling, connections, testing and commissioning.', [P + 'bayfront/02.jpg', P + 'bayfront/01.jpg', P + 'bayfront/03.jpg', P + 'bayfront/04.jpg'], ['Lighting', 'Electrical', 'Waterfront']]
];

/* track record (main profile — all MEP scopes) */
const completed = [
  ['1', 'Officers & Personnel Housing', 'Sahari Maintenance Services Ltd.', 'KFMC, Dammam', 'Supply, install, maintain & operate 32-building Zamil DX AC system', '2024'],
  ['2', 'Al Amer Mall', 'Takamul Aloula Co.', 'Al Ahsa', 'TRANE Chiller maintenance & operation', '2024'],
  ['3', 'Amalak Real Estate HQ', 'Amalak Real Estate Co.', 'Dammam', 'Supply & install Toshiba VRF AC system', '2024'],
  ['4', 'Top Café', 'Grillo Restaurants Group', 'Jubail', 'Supply & install LG VRF AC system', '2023'],
  ['5', 'Saif Tower', 'Saif Al-Khalawi', 'Al Khobar', 'Supply & install Rosenberg ventilation for basement & floors', '2023'],
  ['6', 'Residential Apartment', 'Eng. Ahmed Al-Mulla', 'Dammam', 'Supply & install LG DX AC, plumbing & electrical', '2023'],
  ['7', 'Tarabeth Arabia Contracting HQ', 'Tarabeth Arabia for Contracting', 'Al Khobar — Onyx', 'Supply & install Fuji DX AC system', '2023']
];
const progress = [
  ['1', 'Residential Duplex', 'Hamad Al-Athath', 'Dammam', 'Supply & install Gree DX AC system', 90],
  ['2', 'Residential Villa', 'Salman Al-Balawi', 'Al Khobar', 'Supply & install Carrier DX AC system', 90],
  ['3', 'Bunat Al-Emarah Contracting HQ', 'Bunat Al-Emarah for Contracting', 'Al Khobar — Al-Fardan', 'Supply & install LG VRF AC system', 85]
];
const leadership = [
  ['1', 'Khushman Al-Dosary Hotel 1', 'Khushman Al-Dosary Holding', 'Al Ahsa', 'Design, supply & install LG VRF AC + plumbing, electrical & firefighting'],
  ['2', 'Khushman Al-Dosary Hotel 2', 'Khushman Al-Dosary Holding', 'Al Khobar — Olaya', 'Design, supply & install LG VRF AC + plumbing & electrical'],
  ['3', 'Retal Al-Qairawan (178 Villas)', 'Retal Co.', 'Dammam — Qairawan', 'Design, supply & install Zamil DX AC + plumbing & electrical'],
  ['4', 'Retal Al-Aali (76 Villas)', 'Retal Co.', 'Rakah', 'Design, supply & install Gree DX AC'],
  ['5', 'Kayan 1 & 2 Villa Complex', 'Binyan Contracting Co.', 'Al-Qairawan', 'Design, supply & install Daikin DX AC'],
  ['6', 'Saif Tower', 'Saif Al-Khalawi', 'Al Khobar', 'Design, supply & install Trane TVR AC'],
  ['7', 'Building Opposite US Embassy', 'Commercial Client', 'Al Khobar', 'Design, supply & install Hitachi VRF AC'],
  ['8', 'NEOM — Long Span Buildings', 'Al-Tamimi', 'Sharma — NEOM', 'Design, supply & install LG VRF + DX AC'],
  ['9', 'NEOM — Amala 01, 02 & 03', 'Daikin', 'NEOM', 'Supply & install Daikin VRV AC'],
  ['10', 'Abdulkarim Tower (5 Floors)', 'Abdulkarim Co.', 'Al Khobar', "Supply & install SKM CHW FCU's + Daikin VRV AC"]
];

/* company papers: [file, title, subtitle] */
const docSlides = [
  ['30', 'Company papers', 'Commercial Registration', [[SRC + 'doc18.png', 'Commercial Registration Certificate', 'Ministry of Commerce · Unified No. 7039320465'], [DOC + 'chamber.jpg', 'Asharqia Chamber Membership', 'Membership No. 1091352']]],
  ['31', 'Company papers', 'Tax & Zakat Registration', [[SRC + 'doc19.png', 'VAT Registration Certificate', 'ZATCA · VAT No. 312772425200003'], [SRC + 'doc20.png', 'Zakat & Tax Registration Certificate', 'ZATCA · TIN 3127724252']]],
  ['32', 'Company papers', 'National Address & Labour Compliance', [[DOC + 'address.jpg', 'National Address Proof', 'Short address ECAA7518 · Al Khobar'], [DOC + 'cert-c.jpg', 'Saudization Certificate', 'Qiwa · 235984-19690843'], [DOC + 'cert-d.jpg', 'Wage Protection Certificate', 'Qiwa · 152862-36364516']]],
  ['33', 'Integrated management systems', 'ISO Certifications', [[DOC + 'iso-9001.jpg', 'ISO 9001:2015', 'Quality Management · IBC'], [DOC + 'iso-14001.jpg', 'ISO 14001:2015', 'Environmental Management · IBC'], [DOC + 'iso-45001.jpg', 'ISO 45001:2018', 'Occupational Health & Safety · IBC']]]
];

/* small labelled photo tiles stacked over the left edge of an arch */
async function mepTiles(s, tiles, x, y, w = 1.75, h = 1.35, gap = 0.22) {
  for (let i = 0; i < tiles.length; i++) {
    const ty = y + i * (h + gap);
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: x - 0.04, y: ty - 0.04, w: w + 0.08, h: h + 0.08, rectRadius: 0.12, fill: { color: COL.white }, line: { color: HEX.white, width: 0 }, shadow: { type: 'outer', color: '0B1736', opacity: 0.18, blur: 12, offset: 3, angle: 90 } });
    s.addImage({ path: await shaped(tiles[i][0], w, h, { shape: 'round', radius: 0.1 }), x, y: ty, w, h });
    const cw = Math.min(w - 0.2, 0.25 + tiles[i][1].length * 0.075);
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: x + 0.1, y: ty + h - 0.38, w: cw, h: 0.27, rectRadius: 0.135, fill: { color: COL.navy }, line: { color: HEX.navy, width: 0 } });
    T(s, tiles[i][1].toUpperCase(), { x: x + 0.1, y: ty + h - 0.38, w: cw, h: 0.27, fontSize: 7.5, bold: true, charSpacing: 1, color: COL.white, align: 'center', valign: 'middle', fit: 'shrink' });
  }
}

/* ================================================================== BUILD */
(async () => {
  const lm = await sharp(logoDark).metadata();
  const LAR = lm.width / lm.height;
  defineLayouts(LAR);

  /* ---------- 1 · Cover */
  pres.addSection({ title: 'Introduction' });
  {
    const s = addSlide('UPC Full Bleed', 'Introduction');
    s.addImage({ path: logoLight, x: M, y: 0.7, w: 1.25 * LAR, h: 1.25 });
    kicker(s, '01', 'MEP Profile 2026', M, 2.45, true);
    T(s, [{ text: 'ULTRA ', options: { color: COL.white } }, { text: 'PROGRESS', options: { color: COL.orange } }, { text: '\nCONTRACTING', options: { color: COL.white } }], { x: M, y: 2.85, w: 6.6, h: 1.75, fontFace: 'Arial', bold: true, fontSize: 44, lineSpacingMultiple: 0.95 });
    T(s, [{ text: 'Electromechanical Company ', options: { color: COL.white } }, { text: '(MEP)', options: { color: COL.orange2 } }], { x: M, y: 4.62, w: 6.4, h: 0.5, fontFace: 'Arial', bold: true, fontSize: 22 });
    T(s, 'Integrated mechanical, electrical & plumbing solutions for residential, commercial and industrial projects.', { x: M, y: 5.2, w: 5.8, h: 0.8, fontSize: 15, color: 'C9CDD6' });
    pill(s, M, 6.2, 3.2, 'contracting.ultra-progress.com', true);
    const ax = 7.25, base = 6.95, aw = 1.75, gap = 0.2;
    const arc = [[P + 'infinity-corniche/08.jpg', 3.6, 'centre'], [SRC + 'p3-0.png', 5.4, 'north'], [P + 'imi-industrial/06.jpg', 4.3, 'centre']];
    s.addImage({ path: await archOutline(aw * 3 + gap * 2 + 0.5, 5.9, HEX.orange), x: ax - 0.25, y: base - 5.9, w: aw * 3 + gap * 2 + 0.5, h: 5.9, transparency: 55 });
    for (let i = 0; i < 3; i++) {
      const [src, h, pos] = arc[i];
      s.addImage({ path: await shaped(src, aw, h, { shape: 'arch', pos }), x: ax + i * (aw + gap), y: base - h, w: aw, h });
    }
    s.addShape(pres.shapes.LINE, { x: ax - 0.4, y: base + 0.02, w: aw * 3 + gap * 2 + 0.8, h: 0, line: { color: HEX.orange, width: 1 } });
  }

  /* ---------- 2 · What is UPC */
  {
    const s = addSlide('UPC Light', 'Introduction');
    kicker(s, '02', 'About us', M, 0.55);
    title(s, 'What is UPC?');
    T(s, [{ text: 'Ultra Progress Contracting Company', options: { color: COL.orange, bold: true } }, { text: ' provides integrated electromechanical (MEP) solutions for residential, commercial, and industrial projects with a focus on quality and technical excellence.' }], { x: M, y: 2.1, w: 6.5, h: 1.75, fontSize: 20, color: COL.navy, bold: true, lineSpacingMultiple: 1.15 });
    T(s, 'From design coordination and supply to installation, testing & commissioning, our engineers and technicians deliver safe, efficient and reliable building systems — on time and within budget.', { x: M, y: 3.95, w: 6.3, h: 1.2, fontSize: 15, lineSpacingMultiple: 1.2 });
    await valuesRow(s, [['FaHelmetSafety', 'Safety first'], ['FaMedal', 'Quality'], ['FaScrewdriverWrench', 'Technical excellence'], ['FaClock', 'On-time delivery']], M, 5.4, 6.3, false);
    // "integrated MEP contractor" at a glance: UPC technicians on an electrical riser + discipline tiles
    s.addImage({ path: await archOutline(3.9, 5.6), x: 8.85, y: 1.55, w: 3.9, h: 5.6 });
    s.addImage({ path: await shaped(P + 'shubaily-mall/02.jpg', 3.7, 5.4, { shape: 'arch', pos: 'centre' }), x: 8.55, y: 1.35, w: 3.7, h: 5.4 });
    await mepTiles(s, [[P + 'imi-industrial/13.jpg', 'Electrical'], [P + 'imi-industrial/15.jpg', 'HVAC'], [P + 'conciled-hvac/04.jpg', 'Plumbing · Firefighting']], 7.45, 2.0);
  }

  /* ---------- 3 · At a glance */
  {
    const s = addSlide('UPC Sand', 'Introduction');
    kicker(s, '02', 'At a glance', M, 0.55);
    title(s, 'Your MEP Partner in the Eastern Province');
    const facts = [['FaCalendarCheck', 'Founded', '2022', 'Established in Saudi Arabia'], ['FaLocationDot', 'Location', 'Al Khobar', 'Eastern Province, Kingdom of Saudi Arabia'], ['FaGears', 'Specialty', 'MEP Contracting', 'Mechanical, Electrical, Plumbing, Solar & Smart Systems'], ['FaBuilding', 'Sectors', 'Residential · Commercial · Industrial', 'Villas, towers, malls, hotels, factories & utilities']];
    for (let i = 0; i < 4; i++) {
      const x = M + i * 3.07, y = 2.35, w = 2.85, h = 4.2, dark = i === 0;
      card(s, x, y, w, h, dark ? COL.navy : COL.white, dark ? HEX.navy : HEX.line);
      s.addImage({ path: await badge(facts[i][0], dark ? 'ghost' : 'navy'), x: x + 0.3, y: y + 0.35, w: 0.55, h: 0.64 });
      T(s, facts[i][1].toUpperCase(), { x: x + 0.3, y: y + 1.3, w: w - 0.6, h: 0.3, fontSize: 10.5, bold: true, charSpacing: 2, color: dark ? COL.orange2 : COL.ink });
      T(s, facts[i][2], { x: x + 0.3, y: y + 1.65, w: w - 0.6, h: 1.25, fontFace: dark ? NUM : 'Arial', bold: !dark, fontSize: dark ? 54 : 20, color: dark ? COL.white : COL.navy, fit: 'shrink' });
      T(s, facts[i][3], { x: x + 0.3, y: y + 3.0, w: w - 0.6, h: 0.95, fontSize: 13.5, color: dark ? 'C9CDD6' : COL.para });
    }
  }

  /* ---------- 4 · Vision & Mission */
  {
    const s = addSlide('UPC Navy', 'Introduction');
    kicker(s, '03', 'Our direction', M, 0.55, true);
    title(s, 'Vision & Mission');
    const vm = [['FaEye', 'VISION', 'To be one of the leading MEP contracting companies in the Kingdom.'], ['FaBullseye', 'MISSION', 'To deliver innovative and sustainable solutions ensuring client satisfaction and project efficiency.']];
    for (let i = 0; i < 2; i++) {
      const y = 2.2 + i * 2.35;
      s.addImage({ path: await badge(vm[i][0], 'orange'), x: M, y, w: 0.62, h: 0.72 });
      T(s, vm[i][1], { x: M + 0.9, y: y + 0.02, w: 4, h: 0.4, fontSize: 14, bold: true, charSpacing: 4, color: COL.orange2 });
      T(s, vm[i][2], { x: M + 0.9, y: y + 0.45, w: 6.3, h: 1.5, fontFace: 'Arial', bold: true, fontSize: 24, color: COL.white, lineSpacingMultiple: 1.1 });
    }
    s.addImage({ path: await archOutline(3.9, 5.5, HEX.orange), x: 8.55, y: 1.65, w: 3.9, h: 5.5, transparency: 30 });
    s.addImage({ path: await shaped(SRC + 'p3-0.png', 3.7, 5.3, { shape: 'arch', pos: 'north' }), x: 8.25, y: 1.45, w: 3.7, h: 5.3 });
  }

  /* ---------- 5 · Scope of work (overview) */
  pres.addSection({ title: 'Scope of work' });
  {
    const s = addSlide('UPC Sand', 'Scope of work');
    kicker(s, '04', 'Ultra Progress Contracting MEP works', M, 0.55);
    title(s, 'Scope of Work');
    T(s, 'Complete electromechanical solutions across all project types with precision and reliability.', { x: M, y: 1.8, w: 7.4, h: 0.4, fontSize: 16 });
    const cols = [['FaFan', 'Mechanical', ['HVAC', 'Firefighting', 'Plumbing']], ['FaBolt', 'Electrical', ['Power', 'Low Current', 'Solar Cell', 'Smart Home']]];
    for (let i = 0; i < 2; i++) {
      const x = M + i * 3.75, y = 2.55, w = 3.5, h = 4.25;
      card(s, x, y, w, h);
      s.addImage({ path: await badge(cols[i][0], 'navy'), x: x + 0.3, y: y + 0.3, w: 0.55, h: 0.64 });
      T(s, cols[i][1], { x: x + 0.3, y: y + 1.1, w: w - 0.5, h: 0.4, fontSize: 19, bold: true, color: COL.navy, fontFace: 'Arial' });
      ticks(s, cols[i][2], x + 0.3, y + 1.7, w - 0.5, h - 1.85, { fontSize: 16, color: COL.navy });
    }
    s.addImage({ path: await shaped(P + 'shubaily-mall/28.jpg', 4.05, 5.35, { shape: 'arch' }), x: 8.45, y: 1.45, w: 4.05, h: 5.35 });
    T(s, 'MEP WORKS', { x: 8.45, y: 6.85, w: 4.05, h: 0.3, fontSize: 10, bold: true, charSpacing: 4, color: COL.ink, align: 'center' });
  }

  /* ---------- 6 · Scope of work (9 disciplines) */
  {
    const s = addSlide('UPC Light', 'Scope of work');
    kicker(s, '05', 'Our disciplines', M, 0.55);
    title(s, 'Nine Disciplines. One Team.');
    for (let i = 0; i < 9; i++) {
      const col = i % 3, row = Math.floor(i / 3), x = M + col * 4.1, y = 2.0 + row * 1.6, w = 3.85, h = 1.45;
      const [ic, name, group, text] = scope[i];
      card(s, x, y, w, h);
      s.addImage({ path: await badge(ic, group === 'Mechanical' ? 'navy' : 'orange'), x: x + 0.25, y: y + 0.25, w: 0.5, h: 0.58 });
      T(s, name, { x: x + 0.95, y: y + 0.2, w: 2.1, h: 0.35, fontSize: 15.5, bold: true, color: COL.navy, fontFace: 'Arial' });
      T(s, group.toUpperCase(), { x: x + w - 1.35, y: y + 0.24, w: 1.15, h: 0.25, fontSize: 8.5, bold: true, charSpacing: 1.5, color: COL.ink, align: 'right' });
      T(s, text, { x: x + 0.95, y: y + 0.6, w: w - 1.15, h: 0.75, fontSize: 11.5 });
    }
  }

  /* ---------- 7-8 · Clients */
  pres.addSection({ title: 'Clients' });
  for (const [num, list, part] of [['06', clientsA, 'Part 1'], ['07', clientsB, 'Part 2']]) {
    const s = addSlide('UPC Light', 'Clients');
    kicker(s, num, 'Trusted by', M, 0.55);
    title(s, 'Our Clients');
    T(s, `Developers, operators and utilities who trust UPC with their MEP works — (${part})`, { x: M, y: 1.8, w: 10, h: 0.4, fontSize: 16 });
    const perRow = list.length > 8 ? 6 : 3, cw = list.length > 8 ? 1.88 : 3.6, ch = 1.85, gx = 0.17, gy = 0.25;
    for (let i = 0; i < list.length; i++) {
      const r = Math.floor(i / perRow), inRow = Math.min(perRow, list.length - r * perRow);
      const x0 = M + (W - 2 * M - (inRow * cw + (inRow - 1) * gx)) / 2;
      const x = x0 + (i % perRow) * (cw + gx), y = 2.55 + r * (ch + gy);
      card(s, x, y, cw, ch);
      const logo = IMG + 'partners/' + list[i][1];
      const mt = await sharp(logo).metadata(), ar = mt.width / mt.height;
      let lw = cw - 0.4, lh = lw / ar; if (lh > 0.95) { lh = 0.95; lw = lh * ar; }
      s.addImage({ path: logo, x: x + (cw - lw) / 2, y: y + 0.25 + (0.95 - lh) / 2, w: lw, h: lh });
      T(s, list[i][0], { x, y: y + ch - 0.48, w: cw, h: 0.3, fontSize: 9.5, bold: true, charSpacing: 1.2, color: COL.navy, align: 'center', fit: 'shrink' });
    }
  }

  /* ---------- 9-10 · Projects lists (previous / current) */
  pres.addSection({ title: 'Our projects' });
  for (const [num, label, list, ic, img, dark] of [['08', 'Previous', previous, 'FaCircleCheck', P + 'shubaily-mall/01.jpg', false], ['09', 'Current', current, 'FaClock', P + 'infinity-corniche/18.jpg', true]]) {
    const s = addSlide(dark ? 'UPC Navy' : 'UPC Sand', 'Our projects');
    kicker(s, num, label + ' projects', M, 0.55, dark);
    title(s, 'Our Projects — ' + label);
    const cols = 2, cw = 3.55, ch = 0.95, gx = 0.2, gy = 0.2;
    for (let i = 0; i < list.length; i++) {
      const x = M + (i % cols) * (cw + gx), y = 2.15 + Math.floor(i / cols) * (ch + gy);
      card(s, x, y, cw, ch, dark ? COL.navy2 : COL.white, dark ? HEX.lineDark : HEX.line);
      s.addImage({ path: await icon(ic, HEX.orange), x: x + 0.25, y: y + 0.3, w: 0.34, h: 0.34 });
      T(s, list[i][0], { x: x + 0.75, y: y + 0.16, w: cw - 0.9, h: 0.38, fontSize: 14, bold: true, color: dark ? COL.white : COL.navy, fit: 'shrink' });
      T(s, list[i][1].toUpperCase(), { x: x + 0.75, y: y + 0.55, w: cw - 0.9, h: 0.25, fontSize: 9.5, bold: true, charSpacing: 1.5, color: dark ? COL.orange2 : COL.ink });
    }
    s.addImage({ path: await archOutline(4.75, 5.6, HEX.orange), x: 8.15, y: 1.45, w: 4.75, h: 5.6, transparency: dark ? 30 : 0 });
    s.addImage({ path: await shaped(img, 4.55, 5.4, { shape: 'arch' }), x: 7.95, y: 1.25, w: 4.55, h: 5.4 });
  }

  /* ---------- 11-17 · Project detail slides */
  const LAST = projects.findIndex(x => /Bayfront/.test(x[2]));   // shown after the Royal Commission slide, as the final project
  const detailSlide = async k => {
    const [num, kick, name, loc, desc, imgs, tags] = projects[k];
    const s = addSlide(k % 2 ? 'UPC Light' : 'UPC Sand', 'Our projects');
    const right = k % 2 === 0, tx = right ? M : 7.65, gx = right ? 5.75 : M;
    kicker(s, num, kick, tx, 0.55);
    T(s, name, { x: tx, y: 0.92, w: 5.1, h: 1.5, fontFace: 'Arial', bold: true, fontSize: 32, color: COL.navy, fit: 'shrink' });
    s.addImage({ path: await icon('FaLocationDot', HEX.orange), x: tx, y: 2.62, w: 0.22, h: 0.22 });
    T(s, loc, { x: tx + 0.32, y: 2.58, w: 4, h: 0.3, fontSize: 14, bold: true, color: COL.ink });
    T(s, desc, { x: tx, y: 3.1, w: 5.05, h: 2.3, fontSize: 15.5, color: COL.para, lineSpacingMultiple: 1.22 });
    for (let t = 0; t < tags.length; t++) pill(s, tx + t * 1.68, 5.55, 1.58, tags[t].toUpperCase(), true);
    T(s, num, { x: tx, y: 6.05, w: 2.5, h: 0.9, fontFace: NUM, italic: true, fontSize: 52, color: 'E8E1D3' });
    const others = imgs.slice(1, 4), aw = 3.0, ah = 5.85, gy0 = 1.05;
    const archX = right ? gx : gx + 3.65;
    s.addImage({ path: await shaped(imgs[0], aw, ah, { shape: 'arch' }), x: archX, y: gy0 + 0.05, w: aw, h: ah });
    const tw = 3.4, gap = 0.18, th = (ah - gap * (others.length - 1)) / others.length, tx2 = right ? gx + aw + 0.25 : gx;
    for (let i = 0; i < others.length; i++) s.addImage({ path: await shaped(others[i], tw, th, { shape: 'round', radius: 0.09 }), x: tx2, y: gy0 + 0.05 + i * (th + gap), w: tw, h: th });
  };
  for (let k = 0; k < projects.length; k++) if (k !== LAST) await detailSlide(k);

  /* ---------- 18 · Royal Commission — Jabeen / Retal — 200 villas */
  {
    const s = addSlide('UPC Navy', 'Our projects');
    kicker(s, '18', 'Residential community · MEP', M, 0.55, true);
    title(s, 'Jabeen Jubail Project — 200 Villas');
    T(s, '200', { x: M, y: 2.0, w: 3.6, h: 1.5, fontFace: NUM, bold: true, fontSize: 96, color: COL.orange });
    T(s, 'RESIDENTIAL VILLAS · JUBAIL', { x: M, y: 3.45, w: 4.5, h: 0.3, fontSize: 12, bold: true, charSpacing: 3, color: COL.orange2 });
    T(s, 'Electromechanical works — electrical and plumbing — for 200 residential villas in the Jabeen project at Jubail Industrial City (Royal Commission), for Retal with Building Construction Co.', { x: M, y: 3.95, w: 6.4, h: 1.2, fontSize: 15, color: 'C9CDD6', lineSpacingMultiple: 1.2 });
    const facts = [['FaLandmark', 'Owner', 'Royal Commission · Jabeen'], ['FaBuilding', 'Developer', 'Retal'], ['FaHelmetSafety', 'Main contractor', 'Building Construction Co.']];
    for (let i = 0; i < 3; i++) {
      const x = M + i * 2.2, y = 5.35;
      card(s, x, y, 2.05, 1.25, COL.navy2, HEX.lineDark);
      s.addImage({ path: await icon(facts[i][0], HEX.orange), x: x + 0.2, y: y + 0.2, w: 0.3, h: 0.3 });
      T(s, facts[i][1].toUpperCase(), { x: x + 0.6, y: y + 0.22, w: 1.4, h: 0.26, fontSize: 8.5, bold: true, charSpacing: 1.5, color: COL.orange2 });
      T(s, facts[i][2], { x: x + 0.2, y: y + 0.62, w: 1.75, h: 0.5, fontSize: 11.5, bold: true, color: COL.white, fit: 'shrink' });
    }
    for (let t = 0; t < 3; t++) pill(s, M + 3.75 + t * 0.0, 2.0 + t * 0.55, 2.6, ['Electrical works', 'Plumbing works', 'Electromechanical'][t].toUpperCase(), true);
    s.addImage({ path: await archOutline(4.75, 5.6, HEX.orange), x: 8.15, y: 1.45, w: 4.75, h: 5.6, transparency: 30 });
    s.addImage({ path: await shaped(P + 'rcjy-villas/01.jpg', 4.55, 5.4, { shape: 'arch' }), x: 7.95, y: 1.25, w: 4.55, h: 5.4 });
  }

  /* ---------- 19 · Bayfront — last project */
  if (LAST >= 0) await detailSlide(LAST);

  /* ---------- 20 · More MEP projects from the main profile */
  {
    const s = addSlide('UPC Navy', 'Our projects');
    kicker(s, '20', 'More MEP projects', M, 0.55, true);
    title(s, 'MEP Across Landmark Developments');
    const more = [[B + 'ajyal-render.jpg', 'Ajyal Mall', 'Dhahran · Mechanical, electrical & plumbing systems'], [B + 'ishraqah-site.jpg', 'Ishraqah & Thiqah Buildings', 'Firefighting & plumbing works'], [P + 'sky-hotel/01.jpg', 'Sky Hotel', 'Al Khobar · Hospitality MEP & finishes'], [B + 'solar-roof.jpg', 'Solar PV Projects', '20+ MW installed · rooftop & industrial']];
    for (let i = 0; i < 4; i++) {
      const x = M + i * 3.07, y = 2.05, w = 2.85, h = 3.4;
      s.addImage({ path: await shaped(more[i][0], w, h, { shape: i % 2 ? 'round' : 'arch', radius: 0.1 }), x, y, w, h });
      T(s, more[i][1], { x, y: y + h + 0.18, w, h: 0.35, fontSize: 15, bold: true, color: COL.white });
      T(s, more[i][2], { x, y: y + h + 0.56, w, h: 0.55, fontSize: 11.5, color: 'C9CDD6' });
    }
  }

  /* ---------- 21 · Leadership track record (completed / in-progress tables removed on request) */
  pres.addSection({ title: 'Track record' });
  {
    const s = addSlide('UPC Light', 'Track record');
    kicker(s, '21', 'Foundational expertise', M, 0.55);
    title(s, 'Leadership Track Record');
    T(s, 'Major MEP projects executed and managed by our leadership team prior to the current establishment.', { x: M, y: 1.8, w: 10.5, h: 0.4, fontSize: 15 });
    table(s, ['#', 'Project', 'Client', 'Location', 'Scope of work'], leadership, M, 2.35, W - 2 * M, [0.45, 2.95, 2.55, 1.85, 4.33], { rowH: 0.405, fontSize: 10.5 });
  }

  /* ---------- 22-25 · Company papers */
  pres.addSection({ title: 'Company papers' });
  for (let d = 0; d < docSlides.length; d++) {
    const [num, kick, ttl, docs] = docSlides[d];
    const s = addSlide(d % 2 ? 'UPC Sand' : 'UPC Light', 'Company papers');
    kicker(s, String(22 + d), kick, M, 0.55);
    title(s, ttl);
    const n = docs.length, areaW = W - 2 * M, gap = 0.45, cw = (areaW - gap * (n - 1)) / n, top = 2.0, maxH = n > 2 ? 3.9 : 4.25;
    for (let i = 0; i < n; i++) {
      const file = docs[i][0], mt = await sharp(file).metadata(), ar = mt.width / mt.height;
      let w = cw - 0.4, h = w / ar; if (h > maxH) { h = maxH; w = h * ar; }
      const x0 = M + i * (cw + gap);
      card(s, x0, top - 0.15, cw, maxH + 0.3);
      s.addImage({ path: file, x: x0 + (cw - w) / 2, y: top + (maxH - h) / 2, w, h });
      T(s, docs[i][1], { x: x0, y: top + maxH + 0.3, w: cw, h: 0.32, fontSize: 14, bold: true, color: COL.navy, align: 'center', fit: 'shrink' });
      T(s, docs[i][2], { x: x0, y: top + maxH + 0.62, w: cw, h: 0.3, fontSize: 11.5, color: COL.ink, align: 'center' });
    }
  }

  /* ---------- 26 · Thank you / contact */
  pres.addSection({ title: 'Closing' });
  {
    const s = addSlide('UPC Full Bleed', 'Closing');
    s.addImage({ path: logoLight, x: M, y: 0.7, w: 1.0 * LAR, h: 1.0 });
    T(s, [{ text: 'THANK ', options: { color: COL.white } }, { text: 'YOU', options: { color: COL.orange } }], { x: M, y: 2.0, w: 6.5, h: 1.0, fontFace: 'Arial', bold: true, fontSize: 54 });
    T(s, "Let's power, cool and connect your next project together.", { x: M, y: 3.05, w: 6.3, h: 0.5, fontSize: 17, color: 'C9CDD6' });
    const ct = [['FaPhone', 'Phone', '+966 55 126 1510'], ['FaEnvelope', 'Email', 'info@ultra-progress.com'], ['FaGlobe', 'Website', 'contracting.ultra-progress.com'], ['FaLocationDot', 'Address', 'Al Jisr Dist., Bldg 7518, Al Khobar 34714']];
    for (let i = 0; i < 4; i++) {
      const x = M + (i % 2) * 3.45, y = 3.85 + Math.floor(i / 2) * 1.3, w = 3.3;
      card(s, x, y, w, 1.12, COL.navy2, HEX.lineDark);
      s.addImage({ path: await badge(ct[i][0], 'orange'), x: x + 0.22, y: y + 0.25, w: 0.5, h: 0.58 });
      T(s, ct[i][1].toUpperCase(), { x: x + 0.9, y: y + 0.22, w: w - 1.0, h: 0.26, fontSize: 9.5, bold: true, charSpacing: 2, color: COL.orange2 });
      T(s, ct[i][2], { x: x + 0.9, y: y + 0.5, w: w - 1.05, h: 0.45, fontSize: 12.5, bold: true, color: COL.white, fit: 'shrink' });
    }
    // QR (from the original thank-you page) inside a white arch
    s.addImage({ path: await archOutline(4.3, 5.7, HEX.orange), x: 8.25, y: 1.15, w: 4.3, h: 5.7, transparency: 40 });
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: 8.55, y: 2.6, w: 3.7, h: 3.7, rectRadius: 0.15, fill: { color: COL.white }, line: { color: HEX.white, width: 0 } });
    s.addImage({ path: SRC + 'qr.png', x: 8.8, y: 2.85, w: 3.2, h: 3.2 });
    T(s, 'SCAN TO CONNECT', { x: 8.25, y: 6.45, w: 4.3, h: 0.3, fontSize: 11, bold: true, charSpacing: 3, color: COL.orange2, align: 'center' });
    T(s, '© 2026 Ultra Progress Contracting · CR 7039320465 · VAT 312772425200003', { x: M, y: H - 0.42, w: 8, h: 0.28, fontSize: 9.5, color: '8C93A6' });
  }

  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT, THEME);
  console.log('written', OUT);
})();
