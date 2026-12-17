# Contact sheet of every stationery item -> ../stationery-preview.pdf   (run: python preview-sheet.py)
import fitz, os
here = os.path.dirname(os.path.abspath(__file__)); prev = os.path.join(here, '..', 'previews')
items = [('letterhead', 'Letterhead (A4)'), ('tax-invoice', 'Tax invoice (A4)'), ('quotation', 'Quotation (A4)'), ('purchase-order', 'Purchase order (A4)'),
         ('delivery-receipt-note', 'Delivery & receipt note (A4)'), ('receipt-voucher-2up-a4', 'Receipt voucher — A5 x2 on A4'), ('payment-voucher-2up-a4', 'Payment voucher — A5 x2 on A4'),
         ('compliment-slip', 'Compliment slip (DL)'), ('receipt-voucher-a5', 'Receipt voucher (A5)'), ('payment-voucher-a5', 'Payment voucher (A5)'), ('envelope-dl', 'DL envelope 220x110'),
         ('business-card-eng-nour', 'Business card — Eng. Nour'), ('business-card-company', 'Business card — Company')]
doc = fitz.open(); PW, PH = 1191, 842          # A3 landscape (pt)
cols, rows, pad, cap = 4, 2, 24, 18
cw, ch = (PW - pad * (cols + 1)) / cols, (PH - 60 - pad * (rows + 1)) / rows
for i, (name, label) in enumerate(items):
    if i % (cols * rows) == 0:
        page = doc.new_page(width=PW, height=PH)
        page.draw_rect(fitz.Rect(0, 0, PW, 46), color=None, fill=(11/255, 23/255, 54/255))
        page.draw_rect(fitz.Rect(0, 46, PW, 49), color=None, fill=(247/255, 148/255, 29/255))
        page.insert_text((pad, 30), 'UPC Stationery  -  Ultra Progress Contracting', fontsize=15, color=(1, 1, 1), fontname='helv')
    k = i % (cols * rows); c, r = k % cols, k // cols
    x0, y0 = pad + c * (cw + pad), 60 + pad + r * (ch + pad)
    f = os.path.join(prev, name + '.png'); pix = fitz.Pixmap(f)
    s = min(cw / pix.width, (ch - cap) / pix.height); w, h = pix.width * s, pix.height * s
    rect = fitz.Rect(x0 + (cw - w) / 2, y0, x0 + (cw - w) / 2 + w, y0 + h)
    page.draw_rect(rect + (-1, -1, 1, 1), color=(.85, .83, .8), width=.6)
    page.insert_image(rect, filename=f)
    page.insert_text((x0, y0 + h + 13), label + '   |   ' + name + '.pdf', fontsize=8, color=(.3, .3, .35), fontname='helv')
doc.save(os.path.join(here, '..', 'stationery-preview.pdf'), deflate=True, garbage=3)
print('pages', len(doc))
