/* Editable Word letterhead: captures the HTML letterhead's header & footer as images and places them
 * in the Word page header/footer, so letters are typed in the body.   Run: node letterhead-docx.js
 */
const fs = require('fs');
const path = require('path');
const { Document, Packer, Paragraph, TextRun, ImageRun, Header, Footer, AlignmentType } = require('docx');

const SRC = __dirname, TMP = path.join(SRC, 'tmp');
const puppeteerPath = process.env.PUPPETEER || 'C:/Users/intel/AppData/Local/Temp/claude/D--xamp-htdocs-erb-upc/95cf29c3-0422-4d49-a0bc-9290ad72e6b7/scratchpad/tools/node_modules/puppeteer-core';

(async () => {
  const puppeteer = require(puppeteerPath);
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', userDataDir: path.join(TMP, 'chrome'), args: ['--allow-file-access-from-files'] });
  let boxes;
  try {
    const page = await b.newPage();
    await page.setViewport({ width: 794, height: 1123, deviceScaleFactor: 3 });   // A4 @96dpi
    await page.goto('file:///' + path.join(SRC, 'letterhead.html').replace(/\\/g, '/'), { waitUntil: 'networkidle0' });
    await page.evaluateHandle('document.fonts.ready');
    await page.addStyleTag({ content: '.wm{display:none}' });
    boxes = await page.evaluate(() => {
      const r = s => document.querySelector(s).getBoundingClientRect();
      return { rule: r('.rule').bottom, ft: r('.ft').top, h: r('.page').height, w: r('.page').width };
    });
    await page.screenshot({ path: path.join(TMP, 'lh-header.png'), clip: { x: 0, y: 0, width: boxes.w, height: Math.ceil(boxes.rule + 2) } });
    await page.screenshot({ path: path.join(TMP, 'lh-footer.png'), clip: { x: 0, y: Math.floor(boxes.ft), width: boxes.w, height: Math.ceil(boxes.h - boxes.ft) } });
  } finally { await b.close(); }

  const pt = px => px * 0.75;                     // css px → pt (docx ImageRun uses px@96 → we pass px)
  const W = 794, hH = Math.ceil(boxes.rule + 2), fH = Math.ceil(boxes.h - boxes.ft);
  const img = (file, h) => new ImageRun({ type: 'png', data: fs.readFileSync(path.join(TMP, file)), transformation: { width: W, height: h },
    floating: { horizontalPosition: { relative: 'page', offset: 0 }, verticalPosition: { relative: 'page', offset: file.includes('footer') ? Math.round((1123 - h) * 9525) : 0 }, behindDocument: true, allowOverlap: true } });

  const p = (text, opts = {}) => new Paragraph({ bidirectional: true, alignment: AlignmentType.START, spacing: { after: 160, line: 300 }, ...opts,
    children: [new TextRun({ text, rightToLeft: true, font: { name: 'Tajawal', cs: 'Tajawal' }, size: 22, sizeComplexScript: 22, color: '161A22', ...(opts.run || {}) })] });

  const doc = new Document({
    creator: 'Ultra Progress Contracting', title: 'UPC Letterhead',
    styles: { default: { document: { run: { font: 'Tajawal', size: 22 } } } },
    sections: [{
      properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: Math.round(pt(hH) * 20) + 340, bottom: Math.round(pt(fH) * 20) + 340, right: 1020, left: 1020, header: 0, footer: 0 } } },
      headers: { default: new Header({ children: [new Paragraph({ children: [img('lh-header.png', hH)] })] }) },
      footers: { default: new Footer({ children: [new Paragraph({ children: [img('lh-footer.png', fH)] })] }) },
      children: [
        p('الرقم: ............................          التاريخ: ......./......./.........هـ   الموافق ......./......./.........م', { run: { size: 19, sizeComplexScript: 19, color: '4A5060' } }),
        p(''),
        p('السادة / ...........................................................    المحترمين', { run: { bold: true, color: '0B1736' } }),
        p('السلام عليكم ورحمة الله وبركاته،'),
        p('الموضوع: ...........................................................', { run: { bold: true, color: '0B1736' } }),
        p('اكتب نص الخطاب هنا ...'),
        p(''), p(''),
        p('وتفضلوا بقبول فائق الاحترام والتقدير،'),
        p('شركة الترا بروجرس للمقاولات', { alignment: AlignmentType.END, run: { bold: true, color: '0B1736' } }),
        p('الاسم / التوقيع / الختم', { alignment: AlignmentType.END, run: { color: '7D8494', size: 19, sizeComplexScript: 19 } })
      ]
    }]
  });
  fs.writeFileSync(path.resolve(SRC, '..', 'letterhead.docx'), await Packer.toBuffer(doc));
  console.log('letterhead.docx written', boxes);
})();
