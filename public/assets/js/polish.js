/* Sprint 6 polish pages: line-item editor, client 360, ledgers, HR insights, payslip */
(function (U) {
  'use strict';
  const A = U.app, e = U.esc, t = U.t, tr = U.tr, S = U.store;
  const P = (window.POLISH = {});
  const money = v => U.fmt.money(+v || 0);
  const qs = new URLSearchParams(location.search);
  const head = (icon, title, sub) => A.head({ icon, title, sub });
  const kpi = (icon, label, value, dark) => `<div class="kpi ${dark ? 'dark' : ''}"><span class="k-ic"><i class="${icon}"></i></span><div><div class="k-lbl">${label}</div><div class="k-val">${value}</div></div></div>`;
  const table = (cols, rows) => rows.length
    ? `<div class="tbl-wrap"><table class="tbl"><thead><tr>${cols.map(c => `<th>${c}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>`
    : A.empty();
  const api = (method, path, body) => {
    const r = U.api(method, path, body);
    if (!r.ok) { U.apiFail(r); return null; }
    return r.data;
  };

  /* ------------------------------------------------ line-item editor */
  P.lineItems = function () {
    const types = {
      quotations: { label: tr('عرض سعر', 'Quotation'), coll: 'quotations', back: 'quotations' },
      invoices: { label: tr('فاتورة', 'Invoice'), coll: 'invoices', back: 'invoices' },
      purchaseOrders: { label: tr('أمر شراء', 'Purchase order'), coll: 'purchaseOrders', back: 'purchase-orders' },
    };
    let type = qs.get('type') || 'quotations';
    if (!types[type]) type = 'quotations';
    let docId = qs.get('id') || '';
    const docs = () => S.all(types[type].coll);
    let doc = docs().find(d => String(d.id) === String(docId)) || docs()[0] || null;
    let items = doc && Array.isArray(doc.items) ? doc.items.map(i => ({ ...i })) : [];

    const totals = () => items.reduce((a, i) => {
      const gross = (+i.qty || 0) * (+i.unitPrice || 0);
      const net = Math.max(0, gross - (+i.discount || 0));
      const tax = net * (+i.taxRate || 0) / 100;
      a.subtotal += gross; a.discount += (+i.discount || 0); a.tax += tax; a.total += net + tax;
      return a;
    }, { subtotal: 0, discount: 0, tax: 0, total: 0 });

    const render = () => {
      const tt = totals();
      document.querySelector('#appContent').innerHTML = `
        ${head('fa-solid fa-list-check', tr('محرر البنود', 'Line-item editor'), tr('بنود تفصيلية مع إجماليات حية — الحفظ يعيد حساب إجمالي المستند في الخادم.', 'Detailed items with live totals — saving recomputes the document total on the server.'))}
        <div class="pn"><div class="pn-b">
          <div class="row g-2 mb-3">
            <div class="col-md-4"><label class="fl">${tr('نوع المستند', 'Document type')}</label>
              <select class="fc" id="liType">${Object.entries(types).map(([k, v]) => `<option value="${k}" ${k === type ? 'selected' : ''}>${v.label}</option>`).join('')}</select></div>
            <div class="col-md-5"><label class="fl">${tr('المستند', 'Document')}</label>
              <select class="fc" id="liDoc">${docs().map(d => `<option value="${e(d.id)}" ${doc && String(d.id) === String(doc.id) ? 'selected' : ''}>${e(d.number || ('#' + d.id))} — ${e(d.client || d.subject || d.description || '')}</option>`).join('')}</select></div>
            <div class="col-md-3 d-flex align-items-end gap-2">
              <button class="bt gh" id="liAdd"><i class="fa-solid fa-plus"></i>${tr('بند جديد', 'Add item')}</button>
              <button class="bt or" id="liSave"><i class="fa-solid fa-floppy-disk"></i>${tr('حفظ البنود', 'Save items')}</button>
            </div>
          </div>
          ${doc ? table(
            [tr('الوصف', 'Description'), tr('الكمية', 'Qty'), tr('الوحدة', 'Unit'), tr('سعر الوحدة', 'Unit price'), tr('خصم', 'Discount'), tr('ضريبة %', 'Tax %'), tr('إجمالي السطر', 'Line total'), ''],
            items.map((i, ix) => {
              const net = Math.max(0, (+i.qty || 0) * (+i.unitPrice || 0) - (+i.discount || 0));
              const line = net * (1 + (+i.taxRate || 0) / 100);
              const inp = (k, v, step) => `<input class="fc li-in" data-ix="${ix}" data-k="${k}" type="${k === 'description' || k === 'unit' ? 'text' : 'number'}" ${step ? `step="${step}" min="0"` : ''} value="${e(v ?? '')}">`;
              return `<tr><td>${inp('description', i.description)}</td><td>${inp('qty', i.qty, '0.01')}</td><td>${inp('unit', i.unit)}</td>
                <td>${inp('unitPrice', i.unitPrice, '0.01')}</td><td>${inp('discount', i.discount, '0.01')}</td><td>${inp('taxRate', i.taxRate, '0.01')}</td>
                <td class="n"><b>${money(line)}</b></td>
                <td><button class="bt gh sm" data-del="${ix}"><i class="fa-solid fa-trash"></i></button></td></tr>`;
            })) : A.empty(tr('لا مستندات بعد', 'No documents yet'))}
          <div class="kpis mt-3">
            ${kpi('fa-solid fa-receipt', tr('المجموع الفرعي', 'Subtotal'), money(tt.subtotal))}
            ${kpi('fa-solid fa-tag', tr('الخصم', 'Discount'), money(tt.discount))}
            ${kpi('fa-solid fa-percent', tr('الضريبة', 'Tax'), money(tt.tax))}
            ${kpi('fa-solid fa-calculator', tr('الإجمالي', 'Total'), money(tt.total), true)}
          </div>
          ${doc ? `<a class="bt gh mt-2" href="${types[type].back}"><i class="fa-solid fa-arrow-right"></i>${tr('عودة للقائمة', 'Back to list')}</a>` : ''}
        </div></div>`;
      document.querySelector('#liType').addEventListener('change', ev => {
        type = ev.target.value; doc = docs()[0] || null;
        items = doc && Array.isArray(doc.items) ? doc.items.map(i => ({ ...i })) : []; render();
      });
      const docSel = document.querySelector('#liDoc');
      docSel && docSel.addEventListener('change', ev => {
        doc = docs().find(d => String(d.id) === ev.target.value) || null;
        items = doc && Array.isArray(doc.items) ? doc.items.map(i => ({ ...i })) : []; render();
      });
      document.querySelector('#liAdd').addEventListener('click', () => {
        items.push({ description: '', qty: 1, unit: '', unitPrice: 0, discount: 0, taxRate: 15 }); render();
      });
      document.querySelectorAll('.li-in').forEach(inp => inp.addEventListener('input', () => {
        const i = items[+inp.dataset.ix];
        i[inp.dataset.k] = ['description', 'unit'].includes(inp.dataset.k) ? inp.value : (+inp.value || 0);
        const tt2 = totals();
        document.querySelectorAll('.kpi .k-val')[0].textContent = money(tt2.subtotal);
        document.querySelectorAll('.kpi .k-val')[1].textContent = money(tt2.discount);
        document.querySelectorAll('.kpi .k-val')[2].textContent = money(tt2.tax);
        document.querySelectorAll('.kpi .k-val')[3].textContent = money(tt2.total);
        const net = Math.max(0, (+i.qty || 0) * (+i.unitPrice || 0) - (+i.discount || 0));
        inp.closest('tr').querySelector('td.n b').textContent = money(net * (1 + (+i.taxRate || 0) / 100));
      }));
      document.querySelectorAll('[data-del]').forEach(b => b.addEventListener('click', () => {
        items.splice(+b.dataset.del, 1); render();
      }));
      document.querySelector('#liSave').addEventListener('click', () => {
        if (!doc) return;
        const clean = items.filter(i => String(i.description || '').trim() !== '');
        const saved = S.update(types[type].coll, doc.id, { items: clean });
        if (saved) { doc = saved; items = (saved.items || []).map(i => ({ ...i })); U.toast(tr('تم حفظ البنود وإعادة حساب الإجمالي', 'Items saved and total recomputed')); render(); }
      });
    };
    render();
  };

  /* ------------------------------------------------ client 360 */
  P.client360 = function () {
    const clients = S.all('clients');
    let id = qs.get('id') || (clients[0] && clients[0].id);
    const render = () => {
      const data = id ? api('GET', 'erp/api/clients/' + id + '/360') : null;
      const s = data ? data.summary : {};
      const section = (title, icon, cols, rows) => `<div class="pn mt-3"><div class="pn-h"><h3><i class="${icon}"></i>${title}</h3></div><div class="pn-b">${table(cols, rows)}</div></div>`;
      document.querySelector('#appContent').innerHTML = `
        ${head('fa-solid fa-address-card', tr('ملف العميل 360', 'Client 360'), tr('كل تعاملات العميل في مكان واحد.', 'Everything about the client in one place.'))}
        <div class="pn"><div class="pn-b"><label class="fl">${tr('العميل', 'Client')}</label>
          <select class="fc" id="c360Sel">${clients.map(c => `<option value="${e(c.id)}" ${String(c.id) === String(id) ? 'selected' : ''}>${e(U.isAr() && c.nameAr ? c.nameAr : c.name)}</option>`).join('')}</select>
          ${data ? `<div class="kpis mt-3">
            ${kpi('fa-solid fa-file-invoice-dollar', tr('إجمالي الفواتير', 'Invoiced'), money(s.invoiced))}
            ${kpi('fa-solid fa-money-check-dollar', tr('المدفوع', 'Paid'), money(s.paid))}
            ${kpi('fa-solid fa-hourglass-half', tr('المستحق', 'Outstanding'), money(s.outstanding), true)}
            ${kpi('fa-solid fa-diagram-project', tr('مشاريع نشطة', 'Active projects'), s.activeProjects + ' / ' + s.projects)}
            ${kpi('fa-solid fa-diagram-next', tr('صفقات مفتوحة', 'Open deals'), s.openDeals)}
            ${kpi('fa-solid fa-door-open', tr('وحدات / أقساط متبقية', 'Units / installments left'), s.units + ' · ' + money(s.installmentsRemaining))}
          </div>` : A.empty()}
        </div></div>
        ${data ? `
        ${section(tr('جهات الاتصال', 'Contacts'), 'fa-solid fa-address-book', [tr('الاسم', 'Name'), tr('المنصب', 'Title'), tr('الهاتف', 'Phone'), tr('البريد', 'Email')],
          data.contacts.map(c => `<tr><td>${e(c.name)}</td><td>${e(c.title || '')}</td><td>${e(c.phone || '')}</td><td>${e(c.email || '')}</td></tr>`))}
        ${section(tr('الصفقات', 'Deals'), 'fa-solid fa-diagram-next', [tr('الصفقة', 'Deal'), tr('المرحلة', 'Stage'), tr('القيمة', 'Value')],
          data.deals.map(d => `<tr><td>${e(d.title)}</td><td>${e(d.stage)}</td><td class="n">${money(d.value)}</td></tr>`))}
        ${section(tr('عروض الأسعار', 'Quotations'), 'fa-solid fa-file-signature', [tr('الرقم', 'Number'), tr('الموضوع', 'Subject'), tr('الحالة', 'Status'), tr('الإجمالي', 'Total')],
          data.quotations.map(q => `<tr><td>${e(q.number)}</td><td>${e(q.subject)}</td><td>${e(q.status)}</td><td class="n">${money(q.total ?? q.amount)}</td></tr>`))}
        ${section(tr('الفواتير', 'Invoices'), 'fa-solid fa-file-invoice-dollar', [tr('الرقم', 'Number'), tr('الحالة', 'Status'), tr('الإجمالي', 'Total'), tr('المدفوع', 'Paid')],
          data.invoices.map(i => `<tr><td>${e(i.number)}</td><td>${e(i.status)}</td><td class="n">${money(i.total)}</td><td class="n">${money(i.paid)}</td></tr>`))}
        ${section(tr('المدفوعات', 'Payments'), 'fa-solid fa-money-check-dollar', [tr('الرقم', 'Number'), tr('التاريخ', 'Date'), tr('المبلغ', 'Amount')],
          data.payments.map(p => `<tr><td>${e(p.number || '')}</td><td>${e(p.date || '')}</td><td class="n">${money(p.amount)}</td></tr>`))}
        ${section(tr('المشاريع', 'Projects'), 'fa-solid fa-diagram-project', [tr('الكود', 'Code'), tr('المشروع', 'Project'), tr('الحالة', 'Status'), tr('القيمة', 'Value')],
          data.projects.map(p => `<tr><td>${e(p.code)}</td><td><a href="project?id=${e(p.id)}">${e(t(p.title))}</a></td><td>${e(p.status)}</td><td class="n">${money(p.value)}</td></tr>`))}
        ${section(tr('الوحدات والأقساط', 'Units & installments'), 'fa-solid fa-door-open', [tr('العقد', 'Contract'), tr('الوحدة', 'Unit'), tr('الإجمالي', 'Total'), tr('المدفوع', 'Paid'), tr('المتبقي', 'Remaining'), tr('المتأخر', 'Overdue')],
          data.units.map(u => `<tr><td>${e(u.number || '')}</td><td>${e(u.unitCode || '')}</td><td class="n">${money(u.totalPrice)}</td><td class="n">${money(u.paid)}</td><td class="n">${money(u.remaining)}</td><td class="n">${money(u.overdue)}</td></tr>`))}
        ${section(tr('طلبات الدعم', 'Support requests'), 'fa-solid fa-headset', [tr('الرقم', 'Number'), tr('الموضوع', 'Subject'), tr('الحالة', 'Status')],
          data.requests.map(r => `<tr><td>${e(r.number || '')}</td><td>${e(r.subject)}</td><td>${e(r.status)}</td></tr>`))}
        ` : ''}`;
      const sel = document.querySelector('#c360Sel');
      sel && sel.addEventListener('change', ev => { id = ev.target.value; render(); });
    };
    render();
  };

  /* ------------------------------------------------ supplier payments */
  P.supplierPayments = function () {
    const render = () => {
      const ledger = api('GET', 'erp/api/reports/payables-ledger') || { suppliers: [], totalOpen: 0 };
      const payments = S.all('supplierPayments');
      const suppliers = S.all('suppliers');
      const pos = S.all('purchaseOrders');
      document.querySelector('#appContent').innerHTML = `
        ${head('fa-solid fa-money-bill-transfer', tr('مدفوعات الموردين', 'Supplier payments'), tr('دفتر مدفوعات الموردين والمستحقات المفتوحة.', 'Supplier payment ledger and open payables.'))}
        <div class="kpis">${kpi('fa-solid fa-scale-balanced', tr('إجمالي المستحق للموردين', 'Total open payables'), money(ledger.totalOpen), true)}
        ${kpi('fa-solid fa-receipt', tr('مدفوعات مسجلة', 'Recorded payments'), payments.length)}</div>
        <div class="pn mt-3"><div class="pn-h"><h3>${tr('تسجيل دفعة', 'Record payment')}</h3></div><div class="pn-b">
          <div class="row g-2">
            <div class="col-md-3"><label class="fl">${tr('المورد', 'Supplier')}</label><select class="fc" id="spSupplier">${suppliers.map(s => `<option value="${e(s.id)}">${e(s.name)}</option>`).join('')}</select></div>
            <div class="col-md-3"><label class="fl">${tr('أمر شراء (اختياري)', 'Purchase order (optional)')}</label><select class="fc" id="spPo"><option value="">—</option>${pos.map(p => `<option value="${e(p.id)}" data-supplier="${e(p.supplierId)}">${e(p.number)} · ${money(p.balance ?? ((+p.effectiveTotal || +p.total || +p.amount || 0) - (+p.paidAmount || 0)))}</option>`).join('')}</select></div>
            <div class="col-md-2"><label class="fl">${tr('المبلغ', 'Amount')}</label><input class="fc" id="spAmount" type="number" min="0" step="0.01"></div>
            <div class="col-md-2"><label class="fl">${tr('التاريخ', 'Date')}</label><input class="fc" id="spDate" type="date" value="${new Date().toISOString().slice(0, 10)}"></div>
            <div class="col-md-2 d-flex align-items-end"><button class="bt or" id="spSave"><i class="fa-solid fa-plus"></i>${tr('تسجيل', 'Record')}</button></div>
          </div></div></div>
        <div class="pn mt-3"><div class="pn-h"><h3>${tr('مستحقات الموردين', 'Payables by supplier')}</h3></div><div class="pn-b">
          ${table([tr('المورد', 'Supplier'), tr('أوامر شراء', 'POs'), tr('مصروفات', 'Expenses'), tr('المدفوع', 'Paid'), tr('المستحق', 'Open')],
            ledger.suppliers.map(r => `<tr><td>${e(r.supplier)}</td><td class="n">${money(r.purchaseOrdersTotal)}</td><td class="n">${money(r.expensesTotal)}</td><td class="n">${money(r.paid)}</td><td class="n"><b>${money(r.openBalance)}</b></td></tr>`))}
        </div></div>
        <div class="pn mt-3"><div class="pn-h"><h3>${tr('سجل المدفوعات', 'Payment history')}</h3></div><div class="pn-b">
          ${table([tr('التاريخ', 'Date'), tr('المورد', 'Supplier'), tr('المبلغ', 'Amount'), tr('الطريقة', 'Method'), tr('المرجع', 'Reference')],
            payments.map(p => `<tr><td>${e(p.date)}</td><td>${e(p.supplierName || '')}</td><td class="n">${money(p.amount)}</td><td>${e(p.method)}</td><td>${e(p.reference || '')}</td></tr>`))}
        </div></div>`;
      document.querySelector('#spSave').addEventListener('click', () => {
        const body = {
          supplierId: +document.querySelector('#spSupplier').value,
          purchaseOrderId: document.querySelector('#spPo').value ? +document.querySelector('#spPo').value : null,
          amount: +document.querySelector('#spAmount').value,
          date: document.querySelector('#spDate').value,
        };
        if (api('POST', 'erp/api/supplier-payments', body)) {
          S.reload('supplierPayments'); S.reload('purchaseOrders'); S.reload('suppliers');
          U.toast(tr('تم تسجيل الدفعة', 'Payment recorded')); render();
        }
      });
    };
    render();
  };

  /* ------------------------------------------------ rent ledger */
  P.rentLedger = function () {
    const render = () => {
      const data = api('GET', 'erp/api/real-estate/rent-ledger') || { summary: {}, data: [] };
      const leases = S.all('leases');
      document.querySelector('#appContent').innerHTML = `
        ${head('fa-solid fa-book', tr('دفتر الإيجارات', 'Rent ledger'), tr('المستحق مقابل المحصّل لكل فترة إيجار.', 'Due vs collected for every rent period.'))}
        <div class="kpis">
          ${kpi('fa-solid fa-file-invoice', tr('المستحق', 'Due'), money(data.summary.due))}
          ${kpi('fa-solid fa-money-check-dollar', tr('المحصّل', 'Collected'), money(data.summary.collected))}
          ${kpi('fa-solid fa-hourglass-half', tr('المتبقي', 'Outstanding'), money(data.summary.outstanding), true)}
          ${kpi('fa-solid fa-triangle-exclamation', tr('المتأخر', 'Overdue'), money(data.summary.overdue))}
        </div>
        <div class="pn mt-3"><div class="pn-b"><div class="row g-2">
          <div class="col-md-6"><label class="fl">${tr('توليد جدول إيجار لعقد', 'Generate schedule for lease')}</label>
            <select class="fc" id="rlLease">${leases.map(l => `<option value="${e(l.id)}">${e(l.number || ('#' + l.id))} · ${e(l.unitCode || '')} · ${e(l.clientName || '')}</option>`).join('')}</select></div>
          <div class="col-md-3 d-flex align-items-end"><button class="bt gh" id="rlGen"><i class="fa-solid fa-calendar-plus"></i>${tr('توليد الجدول', 'Generate')}</button></div>
        </div></div></div>
        <div class="pn mt-3"><div class="pn-b">
          ${table([tr('الوحدة', 'Unit'), tr('المستأجر', 'Tenant'), tr('الاستحقاق', 'Due date'), tr('المستحق', 'Due'), tr('المدفوع', 'Paid'), tr('المتبقي', 'Remaining'), tr('الحالة', 'Status'), ''],
            data.data.map(r => `<tr><td>${e(r.unitCode || '')}</td><td>${e(r.clientName || '')}</td><td>${e(r.dueDate)}</td>
              <td class="n">${money(r.amountDue)}</td><td class="n">${money(r.amountPaid)}</td><td class="n">${money(r.remaining)}</td>
              <td>${r.overdue ? `<span class="bd or">${tr('متأخر', 'Overdue')}</span>` : e(r.status)}</td>
              <td>${+r.remaining > 0 ? `<button class="bt gh sm" data-pay="${e(r.id)}" data-amt="${e(r.remaining)}"><i class="fa-solid fa-money-bill"></i>${tr('تحصيل', 'Collect')}</button>` : ''}</td></tr>`))}
        </div></div>`;
      document.querySelector('#rlGen').addEventListener('click', () => {
        const id = document.querySelector('#rlLease').value;
        if (id && api('POST', 'erp/api/real-estate/leases/' + id + '/rent-schedule')) { U.toast(tr('تم توليد الجدول', 'Schedule generated')); render(); }
      });
      document.querySelectorAll('[data-pay]').forEach(b => b.addEventListener('click', async () => {
        const v = await A.formModal({ title: tr('تحصيل إيجار', 'Collect rent'), icon: 'fa-solid fa-money-bill', size: 'sm',
          record: { amount: +b.dataset.amt }, fields: [{ k: 'amount', l: { ar: 'المبلغ', en: 'Amount' }, type: 'money', req: true }] });
        if (v && api('POST', 'erp/api/real-estate/rent-payments/' + b.dataset.pay + '/pay', { amount: +v.amount })) {
          U.toast(tr('تم التحصيل', 'Collected')); render();
        }
      }));
    };
    render();
  };

  /* ------------------------------------------------ late fees */
  P.lateFees = function () {
    const render = () => {
      const cfg = api('GET', 'erp/api/real-estate/late-fee-settings') || {};
      const fees = S.all('installmentLateFees');
      document.querySelector('#appContent').innerHTML = `
        ${head('fa-solid fa-triangle-exclamation', tr('رسوم تأخير الأقساط', 'Installment late fees'), tr('رسوم منفصلة قابلة للإعفاء على الأقساط المتأخرة.', 'Separate waivable charges on overdue installments.'))}
        <div class="pn"><div class="pn-h"><h3>${tr('إعدادات الرسوم', 'Fee settings')}</h3></div><div class="pn-b">
          <div class="row g-2">
            <div class="col-md-3"><label class="fl">${tr('نسبة من المتأخر %', 'Percent of overdue %')}</label><input class="fc" id="lfPercent" type="number" min="0" step="0.01" value="${e(cfg.percent ?? 0)}"></div>
            <div class="col-md-3"><label class="fl">${tr('أو مبلغ ثابت', 'Or flat amount')}</label><input class="fc" id="lfFlat" type="number" min="0" step="0.01" value="${e(cfg.flat ?? 0)}"></div>
            <div class="col-md-3"><label class="fl">${tr('أيام سماح', 'Grace days')}</label><input class="fc" id="lfGrace" type="number" min="0" step="1" value="${e(cfg.graceDays ?? 0)}"></div>
            <div class="col-md-3 d-flex align-items-end gap-2">
              <button class="bt gh" id="lfSave">${tr('حفظ الإعدادات', 'Save settings')}</button>
              <button class="bt or" id="lfAssess"><i class="fa-solid fa-calculator"></i>${tr('احتساب الآن', 'Assess now')}</button>
            </div>
          </div></div></div>
        <div class="pn mt-3"><div class="pn-b">
          ${table([tr('الفترة', 'Period'), tr('المبلغ', 'Amount'), tr('الحالة', 'Status'), ''],
            fees.map(f => `<tr><td>${e(f.period)}</td><td class="n">${money(f.amount)}</td><td>${e(f.status)}</td>
              <td>${f.status === 'pending' ? `<button class="bt gh sm" data-waive="${e(f.id)}">${tr('إعفاء', 'Waive')}</button>
              <button class="bt gh sm" data-payfee="${e(f.id)}">${tr('تعليم مدفوع', 'Mark paid')}</button>` : ''}</td></tr>`))}
        </div></div>`;
      document.querySelector('#lfSave').addEventListener('click', () => {
        if (api('PUT', 'erp/api/real-estate/late-fee-settings', {
          percent: +document.querySelector('#lfPercent').value,
          flat: +document.querySelector('#lfFlat').value,
          graceDays: +document.querySelector('#lfGrace').value, enabled: true,
        })) U.toast(tr('تم حفظ الإعدادات', 'Settings saved'));
      });
      document.querySelector('#lfAssess').addEventListener('click', () => {
        const r = api('POST', 'erp/api/real-estate/late-fees/assess');
        if (r) { S.reload('installmentLateFees'); U.toast(tr('تم احتساب', 'Assessed') + ' ' + r.assessed + ' · ' + money(r.total)); render(); }
      });
      document.querySelectorAll('[data-waive]').forEach(b => b.addEventListener('click', () => {
        if (api('POST', 'erp/api/real-estate/late-fees/' + b.dataset.waive + '/waive')) { S.reload('installmentLateFees'); render(); }
      }));
      document.querySelectorAll('[data-payfee]').forEach(b => b.addEventListener('click', () => {
        if (api('POST', 'erp/api/real-estate/late-fees/' + b.dataset.payfee + '/pay')) { S.reload('installmentLateFees'); render(); }
      }));
    };
    render();
  };

  /* ------------------------------------------------ HR insights */
  P.hrInsights = function () {
    const month = qs.get('month') || new Date().toISOString().slice(0, 7);
    const att = api('GET', 'erp/api/hr/attendance-summary?month=' + month) || { data: [] };
    const bal = api('GET', 'erp/api/hr/leave-balances') || { data: [] };
    const alerts = api('GET', 'erp/api/hr/expiry-alerts?days=60') || { data: [] };
    const payroll = S.all('payroll');
    document.querySelector('#appContent').innerHTML = `
      ${head('fa-solid fa-chart-simple', tr('تحليلات الموارد البشرية', 'HR insights'), tr('حضور، أرصدة إجازات، تنبيهات انتهاء مستندات، وقسائم رواتب.', 'Attendance, leave balances, document expiry alerts and payslips.'))}
      <div class="kpis">
        ${kpi('fa-solid fa-id-badge', tr('الموظفون', 'Employees'), bal.data.length)}
        ${kpi('fa-solid fa-triangle-exclamation', tr('تنبيهات انتهاء (60 يوم)', 'Expiry alerts (60d)'), alerts.count ?? alerts.data.length, true)}
        ${kpi('fa-solid fa-plane-departure', tr('إجازات معلقة', 'Pending leave days'), bal.data.reduce((a, r) => a + (+r.pending || 0), 0))}
      </div>
      <div class="pn mt-3"><div class="pn-h"><h3>${tr('تنبيهات انتهاء المستندات', 'Document expiry alerts')}</h3></div><div class="pn-b">
        ${table([tr('الموظف', 'Employee'), tr('المستند', 'Document'), tr('الانتهاء', 'Expiry'), tr('المتبقي', 'Days left')],
          alerts.data.map(a => `<tr><td>${e(a.name)} <small>${e(a.code)}</small></td><td>${e(a.label)}</td><td>${e(a.expiryDate)}</td>
            <td>${a.expired ? `<span class="bd or">${tr('منتهي', 'Expired')}</span>` : a.daysLeft + ' ' + tr('يوم', 'days')}</td></tr>`))}
      </div></div>
      <div class="pn mt-3"><div class="pn-h"><h3>${tr('ملخص الحضور', 'Attendance summary')} · ${e(month)}</h3></div><div class="pn-b">
        ${table([tr('الموظف', 'Employee'), tr('القسم', 'Dept'), tr('حاضر', 'Present'), tr('متأخر', 'Late'), tr('غائب', 'Absent'), tr('إجازة', 'Leave')],
          att.data.map(r => `<tr><td>${e(r.name)}</td><td>${e(r.department || '')}</td><td>${r.present}</td><td>${r.late}</td><td>${r.absent}</td><td>${r.leave}</td></tr>`))}
      </div></div>
      <div class="pn mt-3"><div class="pn-h"><h3>${tr('أرصدة الإجازات السنوية', 'Annual leave balances')} · ${e(bal.year || '')}</h3></div><div class="pn-b">
        ${table([tr('الموظف', 'Employee'), tr('الاستحقاق', 'Entitlement'), tr('المستخدم', 'Taken'), tr('قيد الانتظار', 'Pending'), tr('الرصيد', 'Balance')],
          bal.data.map(r => `<tr><td>${e(r.name)}</td><td>${r.entitlement}</td><td>${r.taken}</td><td>${r.pending}</td><td><b>${r.balance}</b></td></tr>`))}
      </div></div>
      <div class="pn mt-3"><div class="pn-h"><h3>${tr('قسائم الرواتب', 'Payslips')}</h3></div><div class="pn-b">
        <p class="muted">${tr('اختر مسير رواتب ثم موظفًا لعرض قسيمة قابلة للطباعة.', 'Pick a payroll run and employee for a printable payslip.')}</p>
        <div class="row g-2"><div class="col-md-5"><select class="fc" id="hrRun">${payroll.map(p => `<option value="${e(p.id)}">${e(p.month)} · ${e(p.status)}</option>`).join('')}</select></div>
        <div class="col-md-5"><select class="fc" id="hrEmp">${S.all('employees').map(x => `<option value="${e(x.id)}">${e(x.name)}</option>`).join('')}</select></div>
        <div class="col-md-2"><button class="bt or" id="hrSlip"><i class="fa-solid fa-print"></i>${tr('عرض القسيمة', 'View payslip')}</button></div></div>
      </div></div>`;
    const btn = document.querySelector('#hrSlip');
    btn && btn.addEventListener('click', () => {
      const runId = document.querySelector('#hrRun').value;
      const empId = document.querySelector('#hrEmp').value;
      location.href = 'payslip?run=' + encodeURIComponent(runId) + '&employee=' + encodeURIComponent(empId);
    });
  };

  /* ------------------------------------------------ payslip (printable) */
  P.payslip = function () {
    const itemId = qs.get('item');
    const runId = qs.get('run');
    const empId = qs.get('employee');
    let slip = itemId ? api('GET', 'erp/api/hr/payslip/' + itemId) : null;
    if (!slip && runId && empId) {
      slip = api('GET', 'erp/api/hr/payslip/run/' + runId + '/employee/' + empId);
    }
    document.querySelector('#appContent').innerHTML = slip ? `
      ${head('fa-solid fa-money-bill-wave', tr('قسيمة راتب', 'Payslip'), e(slip.company) + ' · ' + e(slip.month || ''))}
      <div class="pn"><div class="pn-b" id="slipBody">
        <h3>${e(slip.employee.name)} <small class="muted">${e(slip.employee.code || '')} · ${e(slip.employee.department || '')} · ${e(slip.employee.position || '')}</small></h3>
        ${table([tr('البند', 'Item'), tr('المبلغ', 'Amount')], [
          `<tr><td>${tr('الراتب الأساسي', 'Basic')}</td><td class="n">${money(slip.earnings.basic)}</td></tr>`,
          `<tr><td>${tr('البدلات', 'Allowances')}</td><td class="n">${money(slip.earnings.allowances)}</td></tr>`,
          `<tr><td>${tr('العمل الإضافي', 'Overtime')}</td><td class="n">${money(slip.earnings.overtime)}</td></tr>`,
          `<tr><td><b>${tr('الإجمالي', 'Gross')}</b></td><td class="n"><b>${money(slip.earnings.gross)}</b></td></tr>`,
          `<tr><td>${tr('الخصومات', 'Deductions')}</td><td class="n">(${money(slip.deductions)})</td></tr>`,
          `<tr><td><b>${tr('الصافي', 'Net pay')}</b></td><td class="n"><b>${money(slip.net)} ${e(slip.currency)}</b></td></tr>`,
        ])}
        <button class="bt or mt-3" onclick="window.print()"><i class="fa-solid fa-print"></i>${tr('طباعة', 'Print')}</button>
        <a class="bt gh mt-3" href="hr-insights">${tr('عودة', 'Back')}</a>
      </div></div>`
      : `${head('fa-solid fa-money-bill-wave', tr('قسيمة راتب', 'Payslip'), '')}<div class="pn"><div class="pn-b">${A.empty(tr('اختر قسيمة من تحليلات الموارد البشرية', 'Pick a payslip from HR insights'))}<a class="bt gh" href="hr-insights">${tr('تحليلات الموارد البشرية', 'HR insights')}</a></div></div>`;
  };
})(window.UPC);
