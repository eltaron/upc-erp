/* Editable business-card template (PowerPoint). Each slide = one card face at 96×61 mm
 * (90×55 trim + 3 mm bleed on each side). Edit the name / title / phone / email text boxes, then export to PDF.
 * Run: NODE_PATH=../../brochure-build/node_modules node cards-pptx.js
 */
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const pptxgen = require('pptxgenjs');

const A = path.join(__dirname, 'assets'), TMP = path.join(__dirname, 'tmp');
const IN = mm => mm / 25.4, T = 3, W = 96, H = 61;
const NAVY = '0B1736', OR = 'F7941D', INK = 'B9650A', CHAR = '2B3040';
const { nour, company } = require('./build.js');

const png = async (name, svg, wPx, hPx) => {
  const f = path.join(TMP, name + '.png');
  await sharp(Buffer.from(svg)).resize(wPx, hPx).png().toFile(f);
  return f;
};
const ICONS = {
  phone: 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z',
  mail: 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7.2L4.4 7H19.6zM4 9v8h16V9l-8 5.4z',
  web: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a14 14 0 0 1 1.9 4h-3.8A14 14 0 0 1 12 4zM4.3 14a8.2 8.2 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4zm7.7 6a14 14 0 0 1-1.9-4h3.8A14 14 0 0 1 12 20zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.6a14.7 14.7 0 0 1 0 4zm2 0a16.5 16.5 0 0 0 0-4h3.4a8.2 8.2 0 0 1 0 4z',
  pin: 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z'
};

(async () => {
  fs.mkdirSync(TMP, { recursive: true });
  const icon = {};
  for (const [k, d] of Object.entries(ICONS)) icon[k] = await png('ico-' + k, `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-6 -6 36 36"><circle cx="12" cy="12" r="18" fill="#${NAVY}"/><path fill="#${OR}" d="${d}"/></svg>`, 120, 120);
  const archFront = await png('arch-front', `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 72 70"><g fill="none" stroke="#${OR}"><path d="M4 70 V36 A32 32 0 0 1 68 36 V70" stroke-width=".5" stroke-opacity=".55"/><path d="M14 70 V36 A22 22 0 0 1 58 36 V70" stroke-width=".35" stroke-opacity=".3"/></g></svg>`, 720, 700);
  const archBack = await png('arch-back', `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 62"><g fill="none" stroke="#${OR}"><path d="M3 62 V20 A15 15 0 0 1 33 20 V62" stroke-width=".55" stroke-opacity=".7"/><path d="M9 62 V21 A9 9 0 0 1 27 21 V62" stroke-width=".35" stroke-opacity=".35"/></g></svg>`, 360, 620);
  const logoL = path.join(A, 'logo-light.png'); const lm = await sharp(logoL).metadata(); const lr = lm.width / lm.height;

  const pres = new pptxgen();
  pres.defineLayout({ name: 'CARD', width: IN(W), height: IN(H) });
  pres.layout = 'CARD';
  pres.title = 'UPC business cards'; pres.company = 'Ultra Progress Contracting';
  const tx = (s, text, o) => s.addText(text, Object.assign({ margin: 0, valign: 'middle', fit: 'shrink', rtlMode: false }, o, { x: IN(o.x), y: IN(o.y), w: IN(o.w), h: IN(o.h) }));
  const NOTE = 'Trim size 90×55 mm. Keep text inside the inner 84×49 mm (6 mm from each edge). Background colours run into the 3 mm bleed.';

  // ---- front (brand side)
  const f = pres.addSlide(); f.background = { color: NAVY };
  f.addImage({ path: archFront, x: IN(-20 + T), y: IN(-6 + T), w: IN(72), h: IN(70) });
  const lh = 24, lw = lh * lr;
  f.addImage({ path: logoL, x: IN((W - lw) / 2), y: IN(T + 8.5), w: IN(lw), h: IN(lh) });
  tx(f, 'شركة الترا بروجرس للمقاولات', { x: T + 5, y: T + 34, w: 80, h: 5, align: 'center', fontFace: 'Tajawal', bold: true, fontSize: 9.6, color: 'FFFFFF', rtlMode: true });
  tx(f, 'ULTRA PROGRESS CONTRACTING', { x: T + 5, y: T + 39.2, w: 80, h: 3, align: 'center', fontFace: 'Inter', bold: true, fontSize: 6.2, color: OR, charSpacing: 1.6 });
  tx(f, 'CONTRACTING.ULTRA-PROGRESS.COM', { x: T + 5, y: T + 47, w: 80, h: 3, align: 'center', fontFace: 'Inter', fontSize: 5.6, color: 'AEB6CC', charSpacing: 1 });
  f.addNotes('Front (brand side) — shared by every staff member. ' + NOTE);

  // ---- back (person side)
  const back = (p, note) => {
    const s = pres.addSlide(); s.background = { color: 'FFFFFF' };
    s.addShape(pres.shapes.RECTANGLE, { x: 0, y: 0, w: IN(30 + T), h: IN(H), fill: { color: NAVY }, line: { color: NAVY, width: 0 } });
    s.addImage({ path: archBack, x: 0, y: IN(H - 62), w: IN(36 - 3), h: IN(62) });
    s.addShape(pres.shapes.RECTANGLE, { x: IN(30 + T), y: 0, w: IN(1), h: IN(H), fill: { color: OR }, line: { color: OR, width: 0 } });
    s.addImage({ path: logoL, x: IN(5.5 + T), y: IN(15 + T), w: IN(19), h: IN(19 / lr) });
    const R = { x: T + 36, w: 90 - 36 - 6 };
    tx(s, p.ar, { ...R, y: T + 5.5, h: 5.5, align: 'right', fontFace: 'Tajawal', bold: true, fontSize: p.arSize || 11, color: NAVY, rtlMode: true });
    tx(s, p.en, { ...R, y: T + 11.2, h: 3, align: 'right', fontFace: 'Inter', bold: true, fontSize: 7, color: NAVY });
    tx(s, p.roleAr, { ...R, y: T + 14.6, h: 3.4, align: 'right', fontFace: 'Tajawal', fontSize: 7, color: INK, rtlMode: true });
    tx(s, p.roleEn, { ...R, y: T + 18, h: 3, align: 'right', fontFace: 'Georgia', italic: true, fontSize: 6.6, color: OR });
    const n = p.lines.length;
    p.lines.forEach(([ico, text], i) => {
      const y = T + 55 - 5.5 - (n - i) * 5.1;
      tx(s, text, { x: R.x, y: y + .3, w: R.w - 5.6, h: 4, align: 'right', fontFace: 'Inter', fontSize: 6.4, color: CHAR });
      s.addImage({ path: icon[ico], x: IN(R.x + R.w - 4), y: IN(y + .3), w: IN(4), h: IN(4) });
    });
    s.addNotes(note + ' ' + NOTE);
  };
  const keyOf = svg => Object.keys(ICONS).find(k => svg.includes(ICONS[k].slice(0, 12))) || (svg.includes('M12 2a7') ? 'pin' : svg.includes('M3 5h18') ? 'mail' : svg.includes('M6.6') ? 'phone' : 'web');
  const conv = p => ({ ...p, lines: p.lines.map(([svg, t]) => [keyOf(svg), t]) });

  back({ ar: 'م. الاسم الكامل', en: 'Eng. Full Name', roleAr: 'المسمى الوظيفي', roleEn: 'Job Title',
    lines: [['phone', '+966 5X XXX XXXX'], ['mail', 'name@ultra-progress.com'], ['web', 'contracting.ultra-progress.com']] },
    'TEMPLATE — duplicate this slide for each staff member and replace the name, title, mobile and email.');
  back(conv(nour), 'Eng. Nour El-Den Ghanem Yousef.');
  back(conv(company), 'Company general card.');

  const out = path.resolve(__dirname, '..', 'business-cards.pptx');
  await pres.writeFile({ fileName: out });
  console.log('written', out);
})();
