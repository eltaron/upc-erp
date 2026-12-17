/* UPC Company Profile 2026 — rebuilt in the "Arch Luxe" identity (navy + orange).
 * Content source: brochure.pptx (all 54 slides). Run: node build.js  → ../brochure-2026.pptx
 */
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
const MEDIA = __dirname + '/media/';
const PAGES = __dirname + '/pages/';
const OUT = path.resolve(__dirname, '..', 'brochure-2026.pptx');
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
pres.title = 'Ultra Progress Contracting — Company Profile 2026';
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
      { text: { text: 'Ultra Progress Contracting · Company Profile 2026', options: { x: M, y: H - 0.5, w: 6, h: 0.3, fontSize: 9, color: foot, margin: 0 } } }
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

/* ================================================================== CONTENT */
const media = n => (/[\\/]/.test(n) ? n : MEDIA + n);
const B = IMG + 'brochure/', P = IMG + 'projects/', DOC = IMG + 'docs/';

// ongoing projects first, then completed
const projects = [
  ['08', 'Bayfront — Al Khobar Corniche', 'Al Khobar · Ajdan', 'External lighting for the Ajdan waterfront destination on the Al Khobar Corniche — lighting poles, landscape and pathway spotlights, cabling and commissioning.', ['D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/bayfront/02.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/bayfront/01.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/bayfront/03.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/bayfront/04.jpg']],
  ['09', 'Jabeen Jubail Project — 200 Villas', 'Jubail Industrial City · Royal Commission', 'Electromechanical works — electrical and plumbing — for 200 residential villas in the Jabeen project at Jubail Industrial City, for Retal with Building Construction Co.', ['D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/rcjy-villas/01.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/rcjy-villas/site-01.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/rcjy-villas/02.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/rcjy-villas/03.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/rcjy-villas/05.jpg']],
  ['10', 'Al Danah Project — Al Khobar', 'Al Khobar · ROSHN Group (PIF)', 'A new partnership with Building Construction Co. — electromechanical works (electrical and plumbing) at Al Danah, owned by ROSHN Group, a Public Investment Fund company.', ['D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/aldanah-khobar/01.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/aldanah-khobar/02.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/aldanah-khobar/03.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/aldanah-khobar/04.jpg']],
  ['11', 'Nobu Hotel', 'Al Khobar', 'A prestigious hospitality skyscraper under construction, set to become a modern architectural icon for luxury lodging in the region.', ['image8.png', 'image43.png']],
  ['12', 'Ajyal Mall', 'Saudi Arabia', 'A major retail destination under development designed to provide expansive commercial spaces and innovative shopping environments.', ['image61.png', 'image60.png', 'image62.png']],
  ['13', 'Al Rakah Villas', 'Al Rakah', 'A structured residential housing project currently in the essential structural phase of erecting reinforced concrete pillars.', ['image66.png', 'image65.png', 'image67.png']],
  ['14', 'Border Guard Housing', 'Saudi Arabia', 'A comprehensive coastal residential community planned to provide integrated services in a strategic and scenic waterfront location.', ['image9.png', 'image68.png']],
  ['15', 'Talal Qamra — Safwa', 'Safwa · with Retal', 'Architectural finishes with Retal: interior & exterior plastering; floor, wall and skirting ceramics; interior & exterior profile painting; gypsum board; and supply & installation of Omani marble stairs, landings, skirting and thresholds.', ['D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/talal-qamra/01.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/talal-qamra/03.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/talal-qamra/02.jpg']],
  ['16', 'Shubaily Grand Mall', 'Al Khobar', 'A massive waterfront commercial landmark that combines grand architectural design with complex, high-capacity electrical infrastructure.', ['image31.png', 'image32.png', 'image33.png', 'image34.png', 'image35.png', 'image36.png']],
  ['17', 'Chevron Compound', 'Saudi Arabia', 'An extensive residential or industrial development focused on large-scale structural concrete work and robust foundational engineering.', ['image37.png', 'image38.png', 'image39.png', 'image40.png']],
  ['18', 'Infinity Ajdan Corniche', 'Al Khobar', 'This project showcases high-level technical precision in internal electrical conduit installations and metal piping systems.', ['D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/infinity-corniche/18.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/infinity-corniche/11.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/infinity-corniche/09.jpg', 'D:/xamp/htdocs/erb/upc/backend/public/assets/img/projects/infinity-corniche/13.jpg']],
  ['19', 'Mamdouh Al-Anzi Villa', 'Al Khobar', 'A high-quality private residential project emphasizing solid structural masonry and meticulous block work.', ['image45.png', 'image44.png', 'image46.png', 'image47.png', 'image48.png']],
  ['20', 'Hemam Real Estate Building', 'Al Khobar', 'A premium commercial development offering modern office spaces with advanced infrastructure and a professional aesthetic.', ['image51.png', 'image49.png', 'image50.png', 'image52.png']],
  ['21', 'Sky Hotel', 'Al Khobar', 'A contemporary hospitality destination featuring exceptional interior design and high-end finishes for a premium guest experience.', ['image54.png', 'image53.png', 'image29.png']],
  ['22', "Ta'aziz Tower", 'Saudi Arabia', 'An ambitious high-rise development reflecting rapid urban growth through advanced vertical construction and modern glazed architecture.', ['image55.png', 'image10.png', 'image56.png']],
  ['23', 'Nesaj Tower 2', 'Saudi Arabia', 'A modern residential project offering sleek, minimalist living spaces with clean interior finishes and contemporary design.', ['image57.png', 'image58.png', 'image59.png']],
  ['24', 'IMI Industrial Complex', 'Ras Al Khair', 'A specialized industrial facility highlighting expertise in heavy-duty electrical systems and complex industrial control panels.', ['image63.png', 'image64.png']]
];

const clients1 = [['AJDAN', 'ajdan.png'], ['MAGRABI', 'magrabi.png'], ['KHARAFI', 'khrafy.png'], ['NOBU', 'nobu-hotels.png'], ['PIF', 'public_invest.png'], ['EUROPLAST', 'ep.png'], ['RETAL', 'retal.png'], ['SEC', 'saudia_electric_company.png'], ['MAZAYA', 'mazaya.png'], ['Royal Commission', 'royal_commission.png']];
const clients2 = [['Dhahran Expo', 'dharan_expo.png'], ['ROSHN', 'roshin.png'], ['Shubaily Mall', 'grand_mall.png'], ['JABEEN', 'jabeen.png'], ['Chevron', 'cheveron.png'], ['APEX', 'apex.png'], ['Sky Hotel', 'sky_hotel.png'], ['Aramco', 'aramco.png']];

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
const equipment = [['01', 'Excavator', '9'], ['02', 'Front Loader', '7'], ['03', 'Bulldozer', '4'], ['04', 'Grader', '1'], ['05', 'Back-Hoe Loader', '3'], ['06', 'Bob Cat', '2'], ['07', 'Crane 50 Tone', '1'], ['08', 'Conductor Puller', '2 Sets'], ['09', 'U/G Cable Pulling Machine', '2'], ['10', 'Cable Pulling Rollers', '1000'], ['11', 'Conductor Pulling Roller', '500'], ['12', 'Drum stand', '6'], ['13', 'Pilot Wire', '35000 Meter'],
  ['14', 'Dump Truck 16 m³', '5'], ['15', 'Dump Truck 24 m³', '13'], ['16', 'Water Tanker', '2'], ['17', 'Boom Truck', '2'], ['18', 'Transport Vehicle (Bus)', '2'], ['19', 'TOYOTA Hilux', '7'], ['20', 'ISUZU Pickup', '8'], ['21', 'Vehicles for Employees', '10'], ['22', 'Jack Hammers', '10'], ['23', 'Vibratory Roller Compactor', '3'], ['24', 'Scaffolding Material', 'As Required'], ['25', 'Civil/Mechanical/Electric Tools', 'As Required'], ['26', 'Hand Tools', 'As Required']];

/* ================================================================== TABLE helper */
function table(slide, header, rows, x, y, w, colW, o = {}) {
  const fs = o.fontSize || 11;
  const head = header.map(t => ({ text: t.toUpperCase(), options: { bold: true, color: HEX.white, fill: { color: HEX.navy }, fontSize: 9.5, charSpacing: 1, valign: 'middle' } }));
  const body = rows.map((r, ri) => r.map((c, ci) => ({ text: String(c), options: { color: ci === 0 ? HEX.ink : (ci === 1 ? HEX.navy : HEX.para), bold: ci === 1, fontFace: ci === 0 ? NUM : undefined, italic: ci === 0, fill: { color: ri % 2 ? HEX.ala : HEX.white }, fontSize: fs, valign: 'middle' } })));
  slide.addTable([head, ...body], { x, y, w, colW, rowH: o.rowH || 0.42, margin: [3, 8, 3, 8], border: { type: 'solid', color: HEX.line, pt: 0.75 }, fontFace: THEME.bodyFontFace, autoPage: false, objectName: o.name || 'table' });
}

/* small labelled photo tiles stacked over the left edge of an arch */
async function lineTiles(s, tiles, x, y, w = 1.75, h = 1.35, gap = 0.22) {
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
  defineLayouts(lm.width / lm.height);

  /* ---------- 1 · Cover */
  pres.addSection({ title: 'Introduction' });
  {
    const s = addSlide('UPC Full Bleed', 'Introduction');
    const ar = lm.width / lm.height;
    s.addImage({ path: logoLight, x: M, y: 0.7, w: 1.25 * ar, h: 1.25 });
    kicker(s, '01', 'Company Profile 2026', M, 2.55, true);
    T(s, [{ text: 'ULTRA ', options: { color: COL.white } }, { text: 'PROGRESS', options: { color: COL.orange } }, { text: '\nCONTRACTING', options: { color: COL.white } }], { x: M, y: 2.95, w: 6.6, h: 1.9, fontFace: 'Arial', bold: true, fontSize: 44, lineSpacingMultiple: 0.95 });
    T(s, 'Ultra Progress Contracting (UPC) combines deep expertise with a passion for excellence to turn ambitious visions into reality.', { x: M, y: 4.95, w: 5.8, h: 0.95, fontSize: 16, color: 'C9CDD6' });
    pill(s, M, 6.15, 3.2, 'contracting.ultra-progress.com', true);
    // arcade of three arches
    const ax = 7.25, base = 6.95, aw = 1.75, gap = 0.2;
    const arc = [[P + 'shubaily-mall/01.jpg', 3.6, 'centre'], [B + 'towers-b.jpg', 5.4, 'north'], [B + 'ajdan-island.jpg', 4.3, 'centre']];
    s.addImage({ path: await archOutline(aw * 3 + gap * 2 + 0.5, 5.9, HEX.orange), x: ax - 0.25, y: base - 5.9, w: aw * 3 + gap * 2 + 0.5, h: 5.9, transparency: 55 });
    for (let i = 0; i < 3; i++) {
      const [src, h, pos] = arc[i];
      s.addImage({ path: await shaped(src, aw, h, { shape: 'arch', bg: HEX.navy, pos }), x: ax + i * (aw + gap), y: base - h, w: aw, h });
    }
    s.addShape(pres.shapes.LINE, { x: ax - 0.4, y: base + 0.02, w: aw * 3 + gap * 2 + 0.8, h: 0, line: { color: HEX.orange, width: 1 } });
    s.addNotes('Cover — original slide 1.');
  }

  /* ---------- 2 · What is UPC */
  {
    const s = addSlide('UPC Light', 'Introduction');
    kicker(s, '02', 'About us', M, 0.55);
    title(s, 'What is UPC?');
    T(s, 'Founded on deep expertise and a passion for excellence, Ultra Progress Contracting (UPC) is a trusted partner in turning ambitious visions into reality.', { x: M, y: 2.1, w: 6.4, h: 1.3, fontSize: 19, color: COL.navy, bold: true, lineSpacingMultiple: 1.15 });
    T(s, 'Committed to quality and continuous innovation, we leave a distinctive mark on every project we build, delivering sustainable, high-precision engineering solutions across the Kingdom of Saudi Arabia.', { x: M, y: 3.65, w: 6.2, h: 1.3, fontSize: 15.5, lineSpacingMultiple: 1.2 });
    await valuesRow(s, [['FaHelmetSafety', 'Safety first'], ['FaMedal', 'Quality'], ['FaLightbulb', 'Innovation'], ['FaLeaf', 'Sustainability']], M, 5.35, 6.2, false);
    // what UPC is at a glance: the team + one tile per business line
    s.addImage({ path: await archOutline(3.9, 5.6), x: 8.85, y: 1.55, w: 3.9, h: 5.6 });
    s.addImage({ path: await shaped(B + 'team-photo.jpg', 3.7, 5.4, { shape: 'arch' }), x: 8.55, y: 1.35, w: 3.7, h: 5.4 });
    await lineTiles(s, [[B + 'skyline.jpg', 'General contracting'], [P + 'infinity-corniche/18.jpg', 'MEP works'], [B + 'solar-roof.jpg', 'Solar energy']], 7.45, 2.0);
  }

  /* ---------- 3 · Key facts */
  {
    const s = addSlide('UPC Sand', 'Introduction');
    kicker(s, '02', 'At a glance', M, 0.55);
    title(s, 'Built in the Eastern Province');
    const facts = [['FaCalendarCheck', 'Founded', '2024', 'Established in Saudi Arabia'], ['FaLocationDot', 'Location', 'Al Khobar', 'Eastern Province, Kingdom of Saudi Arabia'], ['FaGears', 'Specialty', 'MEP & General Contracting', 'Mechanical, Electrical, Plumbing & Civil Works'], ['FaBullseye', 'Client focus', 'Excellence & Precision', 'Delivering projects on-time & within budget']];
    for (let i = 0; i < 4; i++) {
      const x = M + i * 3.07, y = 2.35, w = 2.85, h = 4.2;
      card(s, x, y, w, h, i === 0 ? COL.navy : COL.white, i === 0 ? HEX.navy : HEX.line);
      const dark = i === 0;
      s.addImage({ path: await badge(facts[i][0], dark ? 'ghost' : 'navy'), x: x + 0.3, y: y + 0.35, w: 0.55, h: 0.64 });
      T(s, facts[i][1].toUpperCase(), { x: x + 0.3, y: y + 1.3, w: w - 0.6, h: 0.3, fontSize: 10.5, bold: true, charSpacing: 2, color: dark ? COL.orange2 : COL.ink });
      T(s, facts[i][2], { x: x + 0.3, y: y + 1.65, w: w - 0.6, h: 1.25, fontFace: i === 0 ? NUM : 'Arial', bold: i !== 0, fontSize: i === 0 ? 54 : 21, color: dark ? COL.white : COL.navy, valign: 'top', fit: 'shrink' });
      T(s, facts[i][3], { x: x + 0.3, y: y + 3.0, w: w - 0.6, h: 0.95, fontSize: 13.5, color: dark ? 'C9CDD6' : COL.para });
    }
  }

  /* ---------- 4-5 · Vision / Mission */
  for (const [num, label, word, text, img, iconName] of [['03', 'Our direction · Vision', 'VISION', 'To Be One Of The Leading Contracting Companies In The Kingdom.', B + 'vision.jpg', 'FaEye'], ['03', 'Our direction · Mission', 'MISSION', 'To Deliver Innovative And Sustainable Solutions Ensuring Client Satisfaction.', B + 'mission.jpg', 'FaBullseye']]) {
    const s = addSlide('UPC Navy', 'Introduction');
    kicker(s, num, label, M, 0.55, true);
    title(s, 'Vision & Mission');
    s.addImage({ path: await badge(iconName, 'orange'), x: M, y: 2.35, w: 0.7, h: 0.81 });
    T(s, word, { x: M + 1.0, y: 2.55, w: 4, h: 0.45, fontSize: 14, bold: true, charSpacing: 4, color: COL.orange2 });
    T(s, '“', { x: M - 0.05, y: 3.15, w: 1, h: 1, fontFace: NUM, fontSize: 80, color: COL.orange });
    T(s, text, { x: M, y: 3.9, w: 6.6, h: 2.2, fontFace: 'Arial', bold: true, fontSize: 32, color: COL.white, lineSpacingMultiple: 1.1 });
    s.addImage({ path: await archOutline(3.9, 5.5, HEX.orange), x: 8.55, y: 1.65, w: 3.9, h: 5.5, transparency: 30 });
    s.addImage({ path: await shaped(img, 3.7, 5.3, { shape: 'arch', bg: HEX.navy }), x: 8.25, y: 1.45, w: 3.7, h: 5.3 });
  }

  /* ---------- 6 · Services */
  pres.addSection({ title: 'What we offer' });
  {
    const s = addSlide('UPC Light', 'What we offer');
    kicker(s, '04', 'What we offer', M, 0.55);
    title(s, 'Our Comprehensive Solutions');
    T(s, 'End-to-end services covering every phase of your project.', { x: M, y: 1.8, w: 9, h: 0.4, fontSize: 16 });
    const sv = [['FaBuilding', 'General Contracting', 'End-to-end execution with superior craftsmanship.'], ['FaListCheck', 'Project Management', 'Meticulous oversight ensuring timelines and budgets.'], ['FaCompassDrafting', 'Engineering Consultancy', 'Specialized services for asset preservation.'], ['FaCouch', 'Interior Design & Finishing', 'Innovative design and luxury finishing.'], ['FaScrewdriverWrench', 'Maintenance & Renovation', 'Expert consultation for operational outcomes.'], ['FaGears', 'MEP Works', 'Mechanical, electrical, and plumbing systems.']];
    for (let i = 0; i < 6; i++) {
      const col = i % 3, row = Math.floor(i / 3), x = M + col * 4.1, y = 2.5 + row * 2.25, w = 3.85, h = 2.0;
      card(s, x, y, w, h);
      s.addImage({ path: await badge(sv[i][0], 'navy'), x: x + 0.3, y: y + 0.3, w: 0.55, h: 0.64 });
      T(s, '0' + (i + 1), { x: x + w - 0.9, y: y + 0.25, w: 0.6, h: 0.45, fontFace: NUM, italic: true, fontSize: 22, color: 'E3DCCD', align: 'right' });
      T(s, sv[i][1], { x: x + 0.3, y: y + 1.05, w: w - 0.6, h: 0.35, fontSize: 16, bold: true, color: COL.navy, fontFace: 'Arial' });
      T(s, sv[i][2], { x: x + 0.3, y: y + 1.43, w: w - 0.6, h: 0.45, fontSize: 13 });
    }
  }

  /* ---------- 7 · MEP scope */
  {
    const s = addSlide('UPC Sand', 'What we offer');
    kicker(s, '05', 'Our expertise', M, 0.55);
    title(s, 'Scope of Work — MEP');
    T(s, 'Complete MEP solutions across all project types with precision and reliability.', { x: M, y: 1.8, w: 7.4, h: 0.4, fontSize: 16 });
    const cols = [['FaFan', 'Mechanical Systems', ['HVAC (Heating, Ventilation & Air Conditioning)', 'Fire Fighting & Suppression Systems', 'Plumbing & Drainage Networks']], ['FaBolt', 'Electrical & Smart Systems', ['Power Distribution & Transformers', 'Low Current & Communication Networks', 'Solar Cell & Renewable Energy', 'Smart Home & Automation Systems']]];
    for (let i = 0; i < 2; i++) {
      const x = M + i * 3.75, y = 2.55, w = 3.5, h = 4.25;
      card(s, x, y, w, h);
      s.addImage({ path: await badge(cols[i][0], 'navy'), x: x + 0.3, y: y + 0.3, w: 0.55, h: 0.64 });
      T(s, cols[i][1], { x: x + 0.3, y: y + 1.1, w: w - 0.5, h: 0.4, fontSize: 17, bold: true, color: COL.navy, fontFace: 'Arial' });
      ticks(s, cols[i][2], x + 0.3, y + 1.65, w - 0.5, h - 1.8, { fontSize: 13.5 });
    }
    s.addImage({ path: await shaped(media('image12.png'), 4.05, 5.35, { shape: 'arch', bg: HEX.sand }), x: 8.45, y: 1.45, w: 4.05, h: 5.35 });
    T(s, 'MEP WORKS', { x: 8.45, y: 6.85, w: 4.05, h: 0.3, fontSize: 10, bold: true, charSpacing: 4, color: COL.ink, align: 'center' });
  }

  /* ---------- 8-9 · Clients */
  pres.addSection({ title: 'Clients' });
  for (const [part, list] of [['Part 1', clients1], ['Part 2', clients2]]) {
    const s = addSlide('UPC Light', 'Clients');
    kicker(s, part === 'Part 1' ? '06' : '07', 'Trusted by', M, 0.55);
    title(s, 'Our Clients');
    T(s, `Key partners and valued clients who trust UPC's capabilities — (${part})`, { x: M, y: 1.8, w: 10, h: 0.4, fontSize: 16 });
    const perRow = 5, cw = 2.3, ch = 1.85, gx = 0.13, gy = 0.25;
    const rows = Math.ceil(list.length / perRow);
    for (let i = 0; i < list.length; i++) {
      const r = Math.floor(i / perRow), inRow = Math.min(perRow, list.length - r * perRow);
      const x0 = M + (W - 2 * M - (inRow * cw + (inRow - 1) * gx)) / 2;
      const x = x0 + (i % perRow) * (cw + gx), y = 2.55 + r * (ch + gy);
      card(s, x, y, cw, ch);
      const logo = IMG + 'partners/' + list[i][1];
      const mt = await sharp(logo).metadata(); const ar = mt.width / mt.height;
      let lw = 1.8, lh = lw / ar; if (lh > 0.95) { lh = 0.95; lw = lh * ar; }
      s.addImage({ path: logo, x: x + (cw - lw) / 2, y: y + 0.25 + (0.95 - lh) / 2, w: lw, h: lh });
      T(s, list[i][0].toUpperCase(), { x, y: y + ch - 0.48, w: cw, h: 0.3, fontSize: 10, bold: true, charSpacing: 1.5, color: COL.navy, align: 'center' });
    }
  }

  /* ---------- 10-24 · Project slides */
  pres.addSection({ title: 'Featured projects' });
  for (let k = 0; k < projects.length; k++) {
    const [num, name, loc, desc, imgs] = projects[k];
    const s = addSlide(k % 2 ? 'UPC Light' : 'UPC Sand', 'Featured projects');
    const bg = k % 2 ? HEX.ala : HEX.sand;
    const right = k % 2 === 0;                                    // alternate gallery side
    const tx = right ? M : 7.65, gx = right ? 5.75 : M;
    kicker(s, num, 'Featured project', tx, 0.55);
    T(s, name, { x: tx, y: 0.92, w: 5.1, h: 1.5, fontFace: 'Arial', bold: true, fontSize: 32, color: COL.navy, fit: 'shrink', objectName: 'project-title' });
    s.addImage({ path: await icon('FaLocationDot', HEX.orange), x: tx, y: 2.62, w: 0.22, h: 0.22 });
    T(s, loc, { x: tx + 0.32, y: 2.58, w: 4, h: 0.3, fontSize: 14, bold: true, color: COL.ink });
    T(s, desc, { x: tx, y: 3.15, w: 5.05, h: 2.2, fontSize: 17, color: COL.para, lineSpacingMultiple: 1.25 });
    T(s, num, { x: tx, y: 5.6, w: 2.5, h: 1.2, fontFace: NUM, italic: true, fontSize: 72, color: 'E8E1D3' });
    // gallery: arch + up to 3 tiles
    const main = imgs.filter(n => n !== 'image29.png');
    const others = main.slice(1, 4);
    const aw = others.length ? 3.0 : 6.3, ah = 5.85, gy0 = 1.05;
    const archX = right ? gx : gx + (others.length ? 3.65 : 0);
    s.addImage({ path: await shaped(media(main[0]), aw, ah, { shape: 'arch', bg }), x: archX, y: gy0 + 0.05, w: aw, h: ah });
    if (others.length) {
      const tw = 3.4, gap = 0.18, th = (ah - gap * (others.length - 1)) / others.length;
      const tx2 = right ? gx + aw + 0.25 : gx;
      for (let i = 0; i < others.length; i++) s.addImage({ path: await shaped(media(others[i]), tw, th, { shape: 'round', bg, radius: 0.09 }), x: tx2, y: gy0 + 0.05 + i * (th + gap), w: tw, h: th });
    }
    if (imgs.includes('image29.png')) s.addImage({ path: media('image29.png'), x: tx, y: 4.85, w: 1.7, h: 1.7 * 0.62, sizing: { type: 'contain', w: 1.7, h: 1.05 } });
  }

  /* ---------- 23 · Ajyal Mall overview */
  pres.addSection({ title: 'Landmark projects' });
  {
    const s = addSlide('UPC Navy', 'Landmark projects');
    kicker(s, '21', 'Project overview', M, 0.55, true);
    T(s, [{ text: 'AJYAL\n', options: { color: COL.white } }, { text: 'MALL', options: { color: COL.orange } }], { x: M, y: 0.95, w: 5.2, h: 2.4, fontFace: 'Arial', bold: true, fontSize: 60, lineSpacingMultiple: 0.9 });
    s.addImage({ path: await icon('FaLocationDot', HEX.orange2), x: M, y: 3.62, w: 0.22, h: 0.22 });
    T(s, 'DHAHRAN, EASTERN PROVINCE\nKINGDOM OF SAUDI ARABIA', { x: M + 0.35, y: 3.55, w: 4.8, h: 0.7, fontSize: 14, bold: true, color: COL.white, charSpacing: 1 });
    T(s, [{ text: 'A landmark mixed-use retail destination shaping the ' }, { text: 'future of Dhahran', options: { color: COL.orange2, bold: true } }, { text: '.' }], { x: M, y: 4.55, w: 4.9, h: 0.9, fontSize: 17, color: 'C9CDD6' });
    s.addImage({ path: await shaped(B + 'ajyal-render.jpg', 6.55, 4.55, { shape: 'round', bg: HEX.navy, radius: 0.12 }), x: 6.15, y: 1.25, w: 6.55, h: 4.55 });
    await valuesRow(s, [['FaCity', 'Mixed-use development'], ['FaGears', 'MEP systems'], ['FaFan', 'Mechanical works'], ['FaBolt', 'Electrical infrastructure'], ['FaShieldHalved', 'Quality & safety']], 6.15, 5.95, 6.55, true);
  }
  /* ---------- 24 · Ajyal highlights */
  {
    const s = addSlide('UPC Light', 'Landmark projects');
    kicker(s, '22', 'Ajyal Mall', M, 0.55);
    T(s, 'Project Highlights', { x: M, y: 0.92, w: 4.1, h: 0.95, fontFace: 'Arial', bold: true, fontSize: 30, color: COL.navy });
    const hl = [['FaLocationDot', 'Strategic Location', 'Dhahran, Eastern Province'], ['FaRulerCombined', 'Large Scale Development', 'Modern Retail & Entertainment Hub'], ['FaGears', 'MEP Works', 'Mechanical, Electrical & Plumbing'], ['FaShieldHalved', 'Safety First', 'Committed to Quality & Safety Standards'], ['FaClock', 'On-Time Delivery', 'Driven by Planning & Performance']];
    for (let i = 0; i < 5; i++) {
      const y = 2.05 + i * 0.78;
      s.addImage({ path: await badge(hl[i][0], 'soft'), x: M, y, w: 0.46, h: 0.53 });
      T(s, hl[i][1], { x: M + 0.65, y: y + 0.01, w: 3.6, h: 0.3, fontSize: 14.5, bold: true, color: COL.navy });
      T(s, hl[i][2], { x: M + 0.65, y: y + 0.3, w: 3.6, h: 0.28, fontSize: 12.5 });
    }
    const tri = [[[533, 0, 900, 720], 'The Vision'], [[930, 0, 1340, 720], 'The Progress'], [[1395, 0, 1920, 720], 'The Future']];
    for (let i = 0; i < 3; i++) {
      const x = 4.85 + i * 2.65, y = 1.15, w = 2.45, h = 4.35;
      s.addImage({ path: await crop('p24.png', tri[i][0], w, h, { shape: i === 1 ? 'arch' : 'round', bg: HEX.ala, radius: 0.1 }), x, y, w, h });
      pill(s, x + 0.4, y + h - 0.6, w - 0.8, tri[i][1].toUpperCase(), true);
    }
    card(s, M, 5.85, W - 2 * M, 1.05, COL.navy, HEX.navy);
    T(s, [{ text: 'OUR COMMITMENT  ', options: { bold: true, color: COL.orange2, charSpacing: 2 } }, { text: 'We are committed to delivering engineering excellence through innovation, precision and unwavering dedication.', options: { color: COL.white } }], { x: M + 0.3, y: 6.0, w: 5.6, h: 0.8, fontSize: 12.5, valign: 'middle' });
    const cm = [['FaAward', 'Excellence in execution'], ['FaUsers', 'Experienced team'], ['FaClock', 'Efficient delivery'], ['FaHelmetSafety', 'Built on safety']];
    for (let i = 0; i < 4; i++) {
      const x = 6.45 + i * 1.57;
      s.addImage({ path: await badge(cm[i][0], 'ghost'), x: x, y: 6.07, w: 0.42, h: 0.49 });
      T(s, cm[i][1].toUpperCase(), { x: x + 0.5, y: 6.08, w: 1.05, h: 0.5, fontSize: 8.5, bold: true, color: COL.white, valign: 'middle' });
    }
  }
  /* ---------- 25 · School works */
  {
    const s = addSlide('UPC Sand', 'Landmark projects');
    kicker(s, '23', 'Government schools', M, 0.55);
    title(s, 'From Foundations to the Future');
    const tiles = [[[80, 70, 625, 370], 'Foundation works'], [[690, 70, 1210, 370], 'Reinforcement works'], [[1280, 150, 1760, 370], 'Concrete pouring'], [[80, 440, 590, 700], 'Formwork installation'], [[620, 440, 1170, 700], 'Site work in progress'], [[1200, 440, 1845, 700], 'Building the future']];
    for (let i = 0; i < 6; i++) {
      const col = i % 3, row = Math.floor(i / 3), x = M + col * 4.1, y = 1.95 + row * 2.05, w = 3.9, h = 1.85;
      s.addImage({ path: await crop('p25.png', tiles[i][0], w, h, { shape: 'round', bg: HEX.sand, radius: 0.1 }), x, y, w, h });
      pill(s, x + 0.2, y + h - 0.56, 2.6, tiles[i][1].toUpperCase(), true);
    }
    s.addImage({ path: await badge('FaHelmetSafety', 'navy'), x: M, y: 6.15, w: 0.5, h: 0.58 });
    T(s, [{ text: 'We are proud to contribute to the development of safe, modern, and inspiring learning environments that ' }, { text: 'shape the future', options: { bold: true, color: COL.ink } }, { text: ' of our communities.' }], { x: M + 0.75, y: 6.1, w: 6.3, h: 0.75, fontSize: 13.5, color: COL.para, valign: 'middle' });
    ticks(s, ['High Standards', 'Experienced Team'], 8.2, 6.12, 2.2, 0.75, { fontSize: 12.5, color: COL.navy, bold: true });
    ticks(s, ['Efficient Management', 'Sustainable Construction'], 10.4, 6.12, 2.4, 0.75, { fontSize: 12.5, color: COL.navy, bold: true });
  }
  /* ---------- 26 · Sadeeq school  /  27 · Dammam school */
  for (const sc of [
    { num: '24', kick: 'A Saudi Aramco project', head: [['BUILDING TODAY FOR A BETTER\n', 0], ['TOMORROW', 1]], name: [['SADEEQ ', 0], ['PRIMARY SCHOOL ', 1], ['FOR BOYS', 0]], sub: [['A ', 0], ['Saudi Aramco', 1], [' Project to Build Government Schools', 0]], img: B + 'sadeeq-site.jpg', vals: [['FaShieldHalved', 'Safety first'], ['FaUsers', 'Strong teamwork'], ['FaCrosshairs', 'Commitment to quality'], ['FaAward', 'Quality execution'], ['FaChartLine', 'On time. Every time.']] },
    { num: '25', kick: 'A Saudi Aramco project', head: [['ANOTHER STEP\n', 0], ['TOWARDS THE FUTURE', 1]], name: [['Dammam Intermediate School (Girls)', 0]], sub: [['A Project by ', 0], ['Saudi Aramco', 1], [' — For Government Schools', 0]], img: B + 'dammam-site.jpg', vals: [['FaShieldHalved', 'Safety first'], ['FaUsers', 'Teamwork built in'], ['FaGear', 'Quality delivered'], ['FaChartLine', 'Progress every day']] }
  ]) {
    const s = addSlide('UPC Navy', 'Landmark projects');
    kicker(s, sc.num, sc.kick, M, 0.55, true);
    T(s, sc.head.map(([t, o]) => ({ text: t, options: { color: o ? COL.orange : COL.white } })), { x: M, y: 0.98, w: 6.6, h: 1.5, fontFace: 'Arial', bold: true, fontSize: 30, lineSpacingMultiple: 0.95 });
    T(s, sc.name.map(([t, o]) => ({ text: t, options: { color: o ? COL.orange2 : COL.white } })), { x: M, y: 2.75, w: 6.3, h: 1.1, fontFace: 'Arial', bold: true, fontSize: 24 });
    T(s, sc.sub.map(([t, o]) => ({ text: t, options: { color: o ? COL.orange2 : 'C9CDD6', bold: !!o } })), { x: M, y: 3.95, w: 6.2, h: 0.7, fontSize: 16 });
    s.addImage({ path: await archOutline(4.95, 5.95, HEX.orange), x: 7.95, y: 1.15, w: 4.95, h: 5.95, transparency: 40 });
    s.addImage({ path: await shaped(sc.img, 4.75, 5.75, { shape: 'arch', bg: HEX.navy }), x: 7.75, y: 0.95, w: 4.75, h: 5.75 });
    await valuesRow(s, sc.vals, M, 5.25, 6.6, true);
  }
  /* ---------- 28 · School site photos */
  {
    const s = addSlide('UPC Light', 'Landmark projects');
    kicker(s, '26', 'Dammam, Saudi Arabia', M, 0.55);
    title(s, 'Building Better Schools');
    const ph = [[20, 0, 980, 520], [1040, 0, 1920, 520], [0, 560, 590, 870], [630, 560, 1320, 870], [1370, 560, 1920, 870]];
    const pos = [[M, 1.95, 6.0, 2.6], [M + 6.2, 1.95, 5.9, 2.6], [M, 4.7, 3.9, 1.85], [M + 4.08, 4.7, 4.0, 1.85], [M + 8.27, 4.7, 3.83, 1.85]];
    for (let i = 0; i < 5; i++) s.addImage({ path: await crop('p28.png', ph[i], pos[i][2], pos[i][3], { shape: 'round', bg: HEX.ala, radius: 0.1 }), x: pos[i][0], y: pos[i][1], w: pos[i][2], h: pos[i][3] });
    T(s, [{ text: 'Building Better Schools — Building a ' }, { text: 'Better Tomorrow', options: { color: COL.orange, bold: true } }], { x: M, y: 6.7, w: 9, h: 0.35, fontSize: 15, color: COL.navy, bold: true });
  }
  /* ---------- 29 · Ajdan icon */
  {
    const s = addSlide('UPC Navy', 'Landmark projects');
    kicker(s, '27', 'Ajdan Island · Al Khobar, Saudi Arabia', M, 0.55, true);
    T(s, [{ text: 'BUILDING AN\n', options: { color: COL.white } }, { text: 'ICON.\n', options: { color: COL.orange } }, { text: 'DELIVERING\n', options: { color: COL.white } }, { text: 'EXCELLENCE.', options: { color: COL.orange } }], { x: M, y: 0.98, w: 5.6, h: 3.2, fontFace: 'Arial', bold: true, fontSize: 38, lineSpacingMultiple: 0.95 });
    T(s, [{ text: 'Proud to be part of ' }, { text: 'Ajdan Island Project', options: { color: COL.orange2, bold: true } }, { text: ', a landmark development shaping the future of ' }, { text: 'Al Khobar', options: { color: COL.orange2, bold: true } }, { text: '.' }], { x: M, y: 4.35, w: 5.0, h: 1.0, fontSize: 16, color: 'C9CDD6' });
    await valuesRow(s, [['FaShieldHalved', 'Safety first'], ['FaUsers', 'Strong teamwork'], ['FaCrosshairs', 'Focus on quality'], ['FaChartLine', 'Built for results']], M, 5.55, 5.3, true);
    s.addImage({ path: await shaped(B + 'ajdan-island.jpg', 6.35, 5.75, { shape: 'arch', bg: HEX.navy }), x: 6.35, y: 1.15, w: 6.35, h: 5.75 });
  }
  /* ---------- 30 · Ajdan construction grid */
  {
    const s = addSlide('UPC Light', 'Landmark projects');
    kicker(s, '28', 'Ajdan Island', M, 0.55);
    title(s, 'Building a Landmark for a Better Future');
    const t = [[[75, 55, 700, 470], 'Foundation & earthworks'], [[760, 55, 1270, 470], 'Structural works'], [[1310, 135, 1760, 470], 'Tower construction'], [[75, 535, 660, 940], 'Reinforcement & formwork'], [[700, 535, 1220, 940], 'Concrete pouring'], [[1270, 535, 1850, 940], 'Building a landmark']];
    for (let i = 0; i < 6; i++) {
      const col = i % 3, row = Math.floor(i / 3), x = M + col * 4.1, y = 1.95 + row * 2.55, w = 3.9, h = 2.35;
      s.addImage({ path: await crop('p30.png', t[i][0], w, h, { shape: 'round', bg: HEX.ala, radius: 0.1 }), x, y, w, h });
      pill(s, x + 0.2, y + h - 0.56, 2.75, t[i][1].toUpperCase(), true);
    }
  }
  /* ---------- 31 · Ishraqah & Thiqah */
  {
    const s = addSlide('UPC Sand', 'Landmark projects');
    kicker(s, '29', 'Building the future with confidence', M, 0.55);
    T(s, [{ text: 'ISHRAQAH & THIQAH\n', options: { color: COL.navy } }, { text: 'BUILDINGS PROJECT', options: { color: COL.orange } }], { x: M, y: 0.98, w: 5.6, h: 1.6, fontFace: 'Arial', bold: true, fontSize: 32 });
    T(s, [{ text: 'We are committed to delivering ' }, { text: 'high-quality', options: { bold: true, color: COL.ink } }, { text: ' MEP works with precision, ' }, { text: 'safety', options: { bold: true, color: COL.ink } }, { text: ', and efficiency.' }], { x: M, y: 2.85, w: 5.0, h: 1.1, fontSize: 18, color: COL.para, lineSpacingMultiple: 1.2 });
    await valuesRow(s, [['FaFireExtinguisher', 'Fire fighting'], ['FaFaucetDrip', 'Plumbing'], ['FaHelmetSafety', 'Safety']], M, 4.5, 4.2, false);
    const g = [[[1110, 0, 1920, 640]], [[620, 690, 1060, 1080]], [[1090, 690, 1550, 1080]], [[1590, 690, 1920, 1080]]];
    s.addImage({ path: await crop('p31.png', g[0][0], 6.55, 3.25, { shape: 'round', bg: HEX.sand, radius: 0.12 }), x: 6.15, y: 0.95, w: 6.55, h: 3.25 });
    for (let i = 1; i < 4; i++) s.addImage({ path: await crop('p31.png', g[i][0], 2.1, 2.55, { shape: i === 2 ? 'arch' : 'round', bg: HEX.sand, radius: 0.1 }), x: 6.15 + (i - 1) * 2.225, y: 4.35, w: 2.1, h: 2.55 });
  }

  /* ---------- 32-35 · Solar */
  pres.addSection({ title: 'Solar energy' });
  {
    const s = addSlide('UPC Navy', 'Solar energy');
    kicker(s, '30', 'Solar energy', M, 0.55, true);
    T(s, [{ text: 'POWERING\n', options: { color: COL.white } }, { text: 'A SUSTAINABLE\n', options: { color: COL.orange } }, { text: 'FUTURE', options: { color: COL.white } }], { x: M, y: 0.98, w: 6.2, h: 2.75, fontFace: 'Arial', bold: true, fontSize: 44, lineSpacingMultiple: 0.95 });
    T(s, [{ text: 'Delivering high-quality solar energy solutions for a ' }, { text: 'cleaner, brighter tomorrow.', options: { color: COL.orange2, bold: true } }], { x: M, y: 3.95, w: 5.6, h: 0.9, fontSize: 18, color: 'C9CDD6' });
    await valuesRow(s, [['FaShieldHalved', 'Reliable solutions'], ['FaGears', 'Engineered to perform'], ['FaLeaf', 'Clean energy for tomorrow'], ['FaChartLine', 'Maximum efficiency & long term value']], M, 5.25, 6.4, true);
    s.addImage({ path: await shaped(B + 'solar-sunset.jpg', 4.75, 5.75, { shape: 'arch', bg: HEX.navy }), x: 7.75, y: 0.95, w: 4.75, h: 5.75 });
  }
  {
    const s = addSlide('UPC Light', 'Solar energy');
    kicker(s, '31', 'Energy · Efficiency · Impact', M, 0.55);
    title(s, 'Our Solar Solutions');
    T(s, 'We design, supply, install and maintain solar energy systems that help reduce energy costs and carbon footprint while ensuring superior performance and reliability.', { x: M, y: 1.8, w: 11.5, h: 0.65, fontSize: 15 });
    const so = [['FaSolarPanel', 'Solar PV Systems', 'Grid-tied, off-grid and hybrid systems for all applications.'], ['FaCarBattery', 'Battery Energy Storage', 'Smart storage solutions for energy security and efficiency.'], ['FaScrewdriverWrench', 'Operation & Maintenance', 'Preventive maintenance and performance monitoring.'], ['FaClipboardCheck', 'Consultancy & Engineering', 'Feasibility studies, detailed design and project management.']];
    for (let i = 0; i < 4; i++) {
      const x = M + i * 3.07, y = 2.65, w = 2.85, h = 2.05;
      card(s, x, y, w, h);
      s.addImage({ path: await badge(so[i][0], 'navy'), x: x + 0.28, y: y + 0.25, w: 0.48, h: 0.56 });
      T(s, so[i][1], { x: x + 0.28, y: y + 0.95, w: w - 0.5, h: 0.3, fontSize: 14.5, bold: true, color: COL.navy });
      T(s, so[i][2], { x: x + 0.28, y: y + 1.28, w: w - 0.5, h: 0.7, fontSize: 12.5 });
    }
    card(s, M, 4.95, 8.9, 1.85, COL.navy, HEX.navy);
    const st = [['17+', 'Solar projects delivered'], ['20+', 'Megawatts installed'], ['25,000+', 'Tons of CO₂ reduction / year'], ['10,000+', 'Homes powered cleanly']];
    for (let i = 0; i < 4; i++) {
      T(s, st[i][0], { x: M + 0.3 + i * 2.15, y: 5.22, w: 2.1, h: 0.7, fontFace: NUM, fontSize: 27, color: COL.white, bold: true, fit: 'shrink' });
      T(s, st[i][1].toUpperCase(), { x: M + 0.3 + i * 2.15, y: 5.98, w: 1.95, h: 0.6, fontSize: 10, bold: true, charSpacing: 1, color: COL.orange2 });
    }
    card(s, 9.75, 4.95, 2.98, 1.85, COL.orange, HEX.orange);
    s.addImage({ path: await icon('FaLeaf', HEX.navy), x: 10.05, y: 5.18, w: 0.4, h: 0.4 });
    T(s, [{ text: 'SUSTAINABLE TODAY,\n', options: { color: COL.navy } }, { text: 'CLEANER TOMORROW.', options: { color: COL.white } }], { x: 10.05, y: 5.75, w: 2.6, h: 0.85, fontSize: 14, bold: true });
  }
  {
    const s = addSlide('UPC Sand', 'Solar energy');
    kicker(s, '32', 'Solar portfolio', M, 0.55);
    title(s, 'Our Solar Projects');
    const sp = [['solar-ajdan.jpg', 'Ajdan Island Project', 'Al Khobar, Saudi Arabia'], ['solar-plant.jpg', 'Industrial Solar Plant', 'Eastern Province, KSA'], ['solar-commercial.jpg', 'Commercial Solar System', 'Dammam, Saudi Arabia'], ['solar-canopy.jpg', 'Solar Parking Canopy', 'Government Facility, KSA']];
    for (let i = 0; i < 4; i++) {
      const x = M + i * 3.07, y = 1.95, w = 2.85, h = 2.5;
      s.addImage({ path: await shaped(B + sp[i][0], w, h, { shape: i % 2 ? 'round' : 'arch', bg: HEX.sand, radius: 0.1 }), x, y, w, h });
      T(s, sp[i][1], { x, y: y + h + 0.12, w, h: 0.3, fontSize: 14.5, bold: true, color: COL.navy });
      T(s, sp[i][2].toUpperCase(), { x, y: y + h + 0.43, w, h: 0.28, fontSize: 10, bold: true, charSpacing: 1, color: COL.ink });
    }
    card(s, M, 5.55, W - 2 * M, 1.3, COL.navy, HEX.navy);
    T(s, [{ text: 'WHY CHOOSE ', options: { color: COL.white } }, { text: 'US?', options: { color: COL.orange } }], { x: M + 0.35, y: 5.75, w: 2.6, h: 0.9, fontSize: 22, bold: true, fontFace: 'Arial', valign: 'middle' });
    ticks(s, ['Experienced Engineering Team', 'High Quality Materials', 'On-time Project Delivery'], 3.45, 5.72, 4.2, 1.05, { fontSize: 12.5, color: COL.white, paraSpaceAfter: 3 });
    ticks(s, ['International Standards Compliance', 'Cost-effective & Sustainable Solutions', 'After-sales Support & Maintenance'], 7.95, 5.72, 4.6, 1.05, { fontSize: 12.5, color: COL.white, paraSpaceAfter: 3 });
  }
  {
    const s = addSlide('UPC Light', 'Solar energy');
    kicker(s, '33', 'Our solar energy projects', M, 0.55);
    title(s, 'Powering Industries & Communities');
    T(s, 'Delivering sustainable solar solutions that power industries and communities.', { x: M, y: 1.8, w: 7, h: 0.4, fontSize: 16 });
    const rows = [['01', 'Rooftop Solar Project', 'For Residential Use', '1,900,000', '1.9', 'solar-roof.jpg'], ['02', 'Solar Rooftop Project', 'For Large Factories', '5,800,000', '5.8', 'solar-factory.jpg'], ['03', 'Solar Power Project', 'For Industrial Plants', '7,500,000', '7.5', 'solar-field.jpg']];
    for (let i = 0; i < 3; i++) {
      const y = 2.45 + i * 1.5;
      card(s, M, y, 7.35, 1.3);
      T(s, rows[i][0], { x: M + 0.3, y: y + 0.28, w: 0.9, h: 0.7, fontFace: NUM, italic: true, fontSize: 30, color: COL.orange });
      T(s, rows[i][1], { x: M + 1.25, y: y + 0.27, w: 3.0, h: 0.35, fontSize: 16, bold: true, color: COL.navy });
      T(s, rows[i][2], { x: M + 1.25, y: y + 0.66, w: 3.0, h: 0.3, fontSize: 13 });
      T(s, [{ text: 'WATT  ', options: { color: COL.ink, fontSize: 10, bold: true } }, { text: rows[i][3], options: { fontFace: NUM, color: COL.navy, fontSize: 15, bold: true } }], { x: M + 4.45, y: y + 0.22, w: 2.8, h: 0.4 });
      T(s, [{ text: 'MEGA  ', options: { color: COL.ink, fontSize: 10, bold: true } }, { text: rows[i][4] + ' MW', options: { fontFace: NUM, color: COL.orange, fontSize: 19, bold: true } }], { x: M + 4.45, y: y + 0.65, w: 2.8, h: 0.45 });
      s.addImage({ path: await shaped(B + rows[i][5], 4.6, 1.3, { shape: 'round', bg: HEX.ala, radius: 0.1 }), x: 8.13, y, w: 4.6, h: 1.3 });
    }
  }

  /* ---------- 36-38 · Track record tables */
  pres.addSection({ title: 'Track record' });
  {
    const s = addSlide('UPC Light', 'Track record');
    kicker(s, '34', 'Our achievements', M, 0.55);
    title(s, 'Completed Projects');
    T(s, 'A testament to our operational excellence — projects delivered under our current company name.', { x: M, y: 1.8, w: 10, h: 0.4, fontSize: 15 });
    table(s, ['#', 'Project', 'Client', 'Location', 'Scope of work', 'Year'], completed, M, 2.45, W - 2 * M, [0.45, 2.55, 2.55, 1.75, 4.15, 0.68], { rowH: 0.52, fontSize: 11.5 });
  }
  {
    const s = addSlide('UPC Sand', 'Track record');
    kicker(s, '35', 'Current operations', M, 0.55);
    title(s, 'Works in Progress');
    T(s, 'Ongoing projects reflecting client trust and our financial & technical stability.', { x: M, y: 1.8, w: 10, h: 0.4, fontSize: 15 });
    const tx = M, ty = 2.6, colW = [0.45, 2.55, 2.75, 1.95, 3.5, 0.93];
    table(s, ['#', 'Project', 'Client', 'Location', 'Scope of work', 'Progress'], progress.map(r => [...r.slice(0, 5), r[5] + '%']), tx, ty, W - 2 * M, colW, { rowH: 0.55, fontSize: 12 });
    // progress bars under the table
    for (let i = 0; i < 3; i++) {
      const y = 5.55 + i * 0.42, w = 7.5;
      T(s, progress[i][1], { x: M, y, w: 3.4, h: 0.3, fontSize: 12.5, bold: true, color: COL.navy });
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: M + 3.6, y: y + 0.09, w, h: 0.13, rectRadius: 0.065, fill: { color: COL.sand2 || 'E9E5DC' }, line: { color: 'E9E5DC', width: 0 } });
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: M + 3.6, y: y + 0.09, w: w * progress[i][5] / 100, h: 0.13, rectRadius: 0.065, fill: { color: COL.orange }, line: { color: HEX.orange, width: 0 } });
      T(s, progress[i][5] + '%', { x: M + 3.6 + w + 0.2, y: y - 0.02, w: 0.9, h: 0.34, fontFace: NUM, fontSize: 15, bold: true, color: COL.navy });
    }
  }
  {
    const s = addSlide('UPC Light', 'Track record');
    kicker(s, '36', 'Foundational expertise', M, 0.55);
    title(s, 'Leadership Track Record');
    T(s, 'Major projects executed and managed by our leadership team prior to the current establishment.', { x: M, y: 1.8, w: 10, h: 0.4, fontSize: 15 });
    table(s, ['#', 'Project', 'Client', 'Location', 'Scope of work'], leadership, M, 2.35, W - 2 * M, [0.45, 2.95, 2.55, 1.85, 4.33], { rowH: 0.405, fontSize: 10.5 });
  }

  /* ---------- 39-40 · Site activities */
  pres.addSection({ title: 'Site activities & fleet' });
  {
    const xs = [556, 710, 868, 1026].map(v => v * 1.6), xe = [688, 850, 1005, 1165].map(v => v * 1.6);
    const ys = [86, 232, 382, 526].map(v => v * 1.6), ye = [212, 362, 510, 645].map(v => v * 1.6);
    const s = addSlide('UPC Navy', 'Site activities & fleet');
    kicker(s, '37', 'On site', M, 0.55, true);
    T(s, [{ text: 'SOME PHOTOS FOR\n', options: { color: COL.white } }, { text: 'OUR SITE ACTIVITIES', options: { color: COL.orange } }], { x: M, y: 0.98, w: 4.6, h: 1.5, fontFace: 'Arial', bold: true, fontSize: 28 });
    await valuesRow(s, [['FaShieldHalved', 'Safety'], ['FaMedal', 'Quality'], ['FaHandshake', 'Commitment'], ['FaChartLine', 'Progress']], M, 5.45, 4.4, true);
    s.addImage({ path: await crop('p39.png', [0, 380, 860, 1080], 4.4, 2.35, { shape: 'arch', bg: HEX.navy, pos: 'south' }), x: M, y: 2.75, w: 4.4, h: 2.35 });
    const gx = 5.55, gw = 1.72, gh = 1.36, gg = 0.12;
    for (let r = 0; r < 4; r++) for (let c = 0; c < 4; c++)
      s.addImage({ path: await crop('p39.png', [xs[c] + 8, ys[r] + 8, xe[c] - 8, ye[r] - 8], gw, gh, { shape: 'round', bg: HEX.navy, radius: 0.08 }), x: gx + c * (gw + gg), y: 0.98 + r * (gh + gg), w: gw, h: gh });
  }
  {
    const xs = [416, 542, 673, 816], xe = [532, 663, 806, 939];
    const ys = [31, 92, 145, 211, 271, 320, 368, 421, 469], ye = [85, 138, 200, 265, 316, 359, 416, 463, 515];
    const s = addSlide('UPC Light', 'Site activities & fleet');
    kicker(s, '38', 'On site', M, 0.55);
    title(s, 'More From Our Sites');
    // 36 photos → 6 columns × 6 rows grid
    const all = []; for (let r = 0; r < 9; r++) for (let c = 0; c < 4; c++) all.push([xs[c] * 2 + 4, ys[r] * 2 + 4, xe[c] * 2 - 4, ye[r] * 2 - 4]);
    const cols = 6, cw = (W - 2 * M - (cols - 1) * 0.14) / cols, chh = 0.78;
    for (let i = 0; i < all.length; i++) {
      const c = i % cols, r = Math.floor(i / cols);
      s.addImage({ path: await crop('p40.png', all[i], cw, chh, { shape: 'round', bg: HEX.ala, radius: 0.07 }), x: M + c * (cw + 0.14), y: 2.0 + r * (chh + 0.12), w: cw, h: chh });
    }
  }
  /* ---------- 41 · Equipment fleet */
  {
    const s = addSlide('UPC Sand', 'Site activities & fleet');
    kicker(s, '39', 'Reliable equipment · Powerful performance', M, 0.55);
    title(s, 'Our Equipment Fleet List');
    T(s, 'Reliable Equipment. Powerful Performance. Delivered On Every Project.', { x: M, y: 1.78, w: 5.6, h: 0.35, fontSize: 14 });
    const hd = ['S/N', 'Description', 'Qty (owned / leased)'];
    table(s, hd, equipment.slice(0, 13), M, 2.35, 5.95, [0.65, 3.6, 1.7], { rowH: 0.3, fontSize: 10, name: 'fleet-1' });
    table(s, hd, equipment.slice(13), M + 6.18, 2.35, 5.95, [0.65, 3.6, 1.7], { rowH: 0.3, fontSize: 10, name: 'fleet-2' });
    const ft = [['FaShieldHalved', 'Safety', 'Our priority'], ['FaAward', 'Quality', 'Our standard'], ['FaHandshake', 'Commitment', 'Our promise'], ['FaChartLine', 'Progress', 'Our goal']];
    for (let i = 0; i < 4; i++) {
      const x = 6.55 + i * 1.55;
      s.addImage({ path: await badge(ft[i][0], 'navy'), x, y: 1.62, w: 0.36, h: 0.42 });
      T(s, [{ text: ft[i][1].toUpperCase(), options: { bold: true, color: COL.navy, breakLine: true } }, { text: ft[i][2], options: { color: COL.grey } }], { x: x + 0.45, y: 1.6, w: 1.1, h: 0.5, fontSize: 9.5 });
    }
  }

  /* ---------- 42-52 · Credentials (all 11 documents) */
  pres.addSection({ title: 'Credentials' });
  const docSlides = [
    ['40', 'Official registrations', 'Commercial Registration & Chamber', [['cr.jpg', 'Commercial Registration Certificate', 'Ministry of Commerce · 7039320465'], ['chamber.jpg', 'Asharqia Chamber Membership', 'Membership No. 1091352']]],
    ['41', 'Official registrations', 'National Address & VAT', [['address.jpg', 'National Address Proof', 'Short address ECAA7518 · Al Khobar'], ['vat.jpg', 'VAT Registration Certificate', 'Zakat, Tax and Customs Authority']]],
    ['42', 'Labour compliance (Qiwa)', 'Saudization & Wage Protection', [['cert-c.jpg', 'Saudization Certificate', 'Qiwa · 235984-19690843'], ['cert-d.jpg', 'Wage Protection Certificate', 'Qiwa · 152862-36364516']]],
    ['43', 'Labour compliance (Qiwa)', 'Debts Certificate', [['cert-a.jpg', 'Debts Certificate — page 1', 'Qiwa · 551542-10834087'], ['cert-b.jpg', 'Debts Certificate — page 2', 'Qiwa · 551542-10834087']]],
    ['44', 'Integrated management systems', 'ISO Certifications', [['iso-9001.jpg', 'ISO 9001:2015', 'Quality Management · IBC'], ['iso-14001.jpg', 'ISO 14001:2015', 'Environmental Management · IBC'], ['iso-45001.jpg', 'ISO 45001:2018', 'Occupational Health & Safety · IBC']]]
  ];
  for (let d = 0; d < docSlides.length; d++) {
    const [num, kick, ttl, docs] = docSlides[d];
    const s = addSlide(d % 2 ? 'UPC Sand' : 'UPC Light', 'Credentials');
    kicker(s, num, kick, M, 0.55);
    title(s, ttl);
    const n = docs.length, areaW = W - 2 * M, gap = 0.45, cw = (areaW - gap * (n - 1)) / n, top = 2.0, maxH = 4.25;
    for (let i = 0; i < n; i++) {
      const file = DOC + docs[i][0], mt = await sharp(file).metadata(), ar = mt.width / mt.height;
      let w = cw - 0.4, h = w / ar; if (h > maxH) { h = maxH; w = h * ar; }
      const x0 = M + i * (cw + gap);
      card(s, x0, top - 0.15, cw, maxH + 0.3);
      s.addImage({ path: file, x: x0 + (cw - w) / 2, y: top + (maxH - h) / 2, w, h });
      T(s, docs[i][1], { x: x0, y: top + maxH + 0.3, w: cw, h: 0.32, fontSize: 14, bold: true, color: COL.navy, align: 'center' });
      T(s, docs[i][2], { x: x0, y: top + maxH + 0.62, w: cw, h: 0.3, fontSize: 11.5, color: COL.ink, align: 'center' });
    }
  }

  /* ---------- 53 · Team */
  pres.addSection({ title: 'Closing' });
  {
    const s = addSlide('UPC Navy', 'Closing');
    kicker(s, '47', 'Our people', M, 0.55, true);
    T(s, [{ text: 'OUR TEAM\n', options: { color: COL.white } }, { text: 'OUR STRENGTH', options: { color: COL.orange } }], { x: M, y: 0.98, w: 5.2, h: 1.6, fontFace: 'Arial', bold: true, fontSize: 40 });
    T(s, [{ text: 'Behind every successful project is a dedicated team that builds with ' }, { text: 'commitment', options: { color: COL.orange2, bold: true } }, { text: ' and ' }, { text: 'pride', options: { color: COL.orange2, bold: true } }, { text: '.' }], { x: M, y: 2.85, w: 5.0, h: 1.1, fontSize: 18, color: 'C9CDD6' });
    await valuesRow(s, [['FaShieldHalved', 'Safety'], ['FaUsers', 'Teamwork'], ['FaCrosshairs', 'Focus'], ['FaAward', 'Quality'], ['FaChartLine', 'Results']], M, 5.25, 5.4, true);
    s.addImage({ path: await shaped(B + 'team-photo.jpg', 6.4, 5.75, { shape: 'arch', bg: HEX.navy }), x: 6.3, y: 1.15, w: 6.4, h: 5.75 });
  }
  /* ---------- 54 · Contact */
  {
    const s = addSlide('UPC Full Bleed', 'Closing');
    const ar = lm.width / lm.height;
    s.addImage({ path: logoLight, x: (W - 1.1 * ar) / 2, y: 0.75, w: 1.1 * ar, h: 1.1 });
    T(s, [{ text: "Let's Build ", options: { color: COL.white } }, { text: 'Together', options: { color: COL.orange } }], { x: 1, y: 2.25, w: W - 2, h: 0.95, fontFace: 'Arial', bold: true, fontSize: 44, align: 'center' });
    T(s, 'Ready to turn your vision into reality? Get in touch with us today.', { x: 1.5, y: 3.25, w: W - 3, h: 0.5, fontSize: 18, color: 'C9CDD6', align: 'center' });
    const ct = [['FaPhone', 'Phone', '+966 55 126 1510'], ['FaEnvelope', 'Email', 'info@ultra-progress.com'], ['FaGlobe', 'Website', 'contracting.ultra-progress.com']];
    for (let i = 0; i < 3; i++) {
      const w = 3.75, x = (W - (3 * w + 2 * 0.3)) / 2 + i * (w + 0.3), y = 4.25;
      card(s, x, y, w, 1.25, COL.navy2, HEX.lineDark);
      s.addImage({ path: await badge(ct[i][0], 'orange'), x: x + 0.3, y: y + 0.3, w: 0.55, h: 0.64 });
      T(s, ct[i][1].toUpperCase(), { x: x + 1.05, y: y + 0.3, w: w - 1.2, h: 0.28, fontSize: 10, bold: true, charSpacing: 2, color: COL.orange2 });
      T(s, ct[i][2], { x: x + 1.05, y: y + 0.6, w: w - 1.2, h: 0.35, fontSize: 14.5, bold: true, color: COL.white, fit: 'shrink' });
    }
    await valuesRow(s, [['FaShieldHalved', 'Safety'], ['FaUsers', 'Teamwork'], ['FaCrosshairs', 'Focus'], ['FaAward', 'Quality'], ['FaChartLine', 'Results']], 2.4, 5.85, W - 4.8, true);
    T(s, '© 2026 Ultra Progress Contracting. All Rights Reserved.', { x: 1, y: H - 0.42, w: W - 2, h: 0.28, fontSize: 9.5, color: '8C93A6', align: 'center' });
  }

  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT, THEME);
  console.log('written', OUT);
})().catch(e => { console.error(e); process.exit(1); });
