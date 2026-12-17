/* =========================================================================
   UPC ERP — Operations / Finance / HR / System page controllers.
   Shared field configs (reused by module pages and the project workspace).
   Each page: UPC.app.boot({title}).then(() => UPC.app.render(OPS.<page>))
   ========================================================================= */
(function (U) {
  'use strict';
  const A = U.app, tr = U.tr, t = U.t, e = U.esc;
  const OPS = (window.OPS = {});
  const today = () => new Date().toISOString().slice(0, 10);
  const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); };
  const daysBetween = (a, b) => Math.round((new Date(b) - new Date(a)) / 864e5);
  const L = (ar, en) => ({ ar, en });
  const o = (v, ar, en, c) => ({ v, l: L(ar, en), c });
  const sum = (a, k) => a.reduce((s, x) => s + (+(typeof k === 'function' ? k(x) : x[k]) || 0), 0);
  OPS.nextNo = (coll, prefix, pad = 3, key = 'number') => {
    const n = U.store.all(coll).reduce((m, r) => { const x = parseInt(String(r[key] || '').replace(/^.*?(\d+)$/, '$1'), 10); return isNaN(x) ? m : Math.max(m, x); }, 0);
    return prefix + String(n + 1).padStart(pad, '0');
  };

  /* ------------------------------------------------------------ options */
  const jobsOpt = A.rel('jobs', j => (j.code ? j.code + ' · ' : '') + t(j.title));
  const usersOpt = A.rel('users', u => u.name);
  const clientsOpt = A.rel('clients', c => (U.isAr() && c.nameAr ? c.nameAr : c.name));
  const empOpt = A.rel('employees', x => (U.isAr() ? x.name : x.nameEn || x.name));
  const suppOpt = A.rel('suppliers', s => s.name);
  const invOpt = A.rel('invoices', i => i.number);
  const rolesOpt = A.rel('roles', r => t(r.name));
  const portfolioOpt = A.rel('projects', p => t(p.title));
  const contractsOpt = A.rel('contracts', c => (c.number ? c.number + ' · ' : '') + (c.title || ''));
  const subOpt = A.rel('subcontractors', x => x.name);
  const whOpt = A.rel('warehouses', w => w.name);
  const devOpt = A.rel('developments', d => (d.code ? d.code + ' · ' : '') + d.name);
  const unitOpt = A.rel('units', u => u.code + (u.name ? ' · ' + u.name : ''));
  const brokerOpt = A.rel('brokers', b => b.name);
  const saleOpt = A.rel('saleContracts', s => (s.number || ('#' + s.id)) + (s.unitCode ? ' · ' + s.unitCode : ''));
  const leadOpt = A.rel('crmLeads', l => l.name || l.title || ('#' + l.id));
  OPS.opt = { jobsOpt, usersOpt, clientsOpt, empOpt, suppOpt, invOpt, rolesOpt, portfolioOpt };
  const X = OPS.X = {
    weather: [o('sunny', 'مشمس', 'Sunny'), o('hot', 'حار', 'Hot'), o('dusty', 'غبار', 'Dusty'), o('cloudy', 'غائم', 'Cloudy'), o('rainy', 'ممطر', 'Rainy')],
    discipline: [o('architectural', 'معماري', 'Architectural'), o('structural', 'إنشائي', 'Structural'), o('mechanical', 'ميكانيكي', 'Mechanical'), o('electrical', 'كهربائي', 'Electrical'), o('plumbing', 'سباكة', 'Plumbing'), o('fire', 'حريق', 'Fire fighting')],
    dwgStatus: [o('for_approval', 'للاعتماد', 'For approval', 'warn'), o('ifc', 'معتمد للتنفيذ IFC', 'IFC', 'ok'), o('as_built', 'As-built', 'As-built', 'info'), o('superseded', 'ملغى/مستبدل', 'Superseded', 'mut')],
    qcType: [o('inspection', 'طلب فحص IR', 'Inspection (IR)', 'info'), o('ncr', 'عدم مطابقة NCR', 'NCR', 'bad'), o('test', 'اختبار', 'Test', 'or')],
    hseType: [o('observation', 'ملاحظة', 'Observation', 'warn'), o('toolbox', 'حديث سلامة', 'Toolbox talk', 'info'), o('incident', 'حادث', 'Incident', 'bad'), o('inspection', 'تفتيش', 'Inspection', 'or'), o('permit', 'تصريح عمل', 'Work permit', 'mut')],
    openClosed: [o('open', 'مفتوح', 'Open', 'warn'), o('closed', 'مغلق', 'Closed', 'ok')],
    expCat: [o('fuel', 'وقود', 'Fuel'), o('materials', 'مواد', 'Materials'), o('transport', 'نقل', 'Transport'), o('rent', 'إيجار معدات', 'Rental'), o('office', 'مكتبية', 'Office'), o('salaries', 'رواتب', 'Salaries'), o('other', 'أخرى', 'Other')],
    payMethod: [o('transfer', 'تحويل بنكي', 'Bank transfer'), o('cheque', 'شيك', 'Cheque'), o('cash', 'نقداً', 'Cash'), o('card', 'بطاقة', 'Card')],
    suppCat: [o('HVAC', 'تكييف HVAC', 'HVAC'), o('Electrical', 'كهرباء', 'Electrical'), o('Plumbing', 'سباكة', 'Plumbing'), o('Fire Fighting', 'مكافحة حريق', 'Fire fighting'), o('Materials', 'مواد بناء', 'Materials'), o('Rental', 'تأجير معدات', 'Rental'), o('Services', 'خدمات', 'Services')],
    invCat: [o('HVAC', 'تكييف', 'HVAC'), o('Electrical', 'كهرباء', 'Electrical'), o('Plumbing', 'سباكة', 'Plumbing'), o('Fire Fighting', 'مكافحة حريق', 'Fire fighting'), o('Materials', 'مواد', 'Materials'), o('HSE', 'سلامة', 'HSE')],
    leaveType: [o('annual', 'سنوية', 'Annual'), o('sick', 'مرضية', 'Sick'), o('emergency', 'اضطرارية', 'Emergency'), o('unpaid', 'بدون راتب', 'Unpaid'), o('other', 'أخرى', 'Other')],
    tsStatus: [o('submitted', 'مُقدّم', 'Submitted', 'warn'), o('approved', 'معتمد', 'Approved', 'ok'), o('rejected', 'مرفوض', 'Rejected', 'bad')],
    ownership: [o('owned', 'مملوك', 'Owned', 'nv'), o('leased', 'مستأجر', 'Leased', 'or')],
    clientType: [o('company', 'شركة', 'Company'), o('individual', 'فرد', 'Individual'), o('government', 'جهة حكومية', 'Government')],
    nat: [o('SA', 'سعودي', 'Saudi'), o('EG', 'مصري', 'Egyptian'), o('PK', 'باكستاني', 'Pakistani'), o('IN', 'هندي', 'Indian'), o('BD', 'بنغلاديشي', 'Bangladeshi'), o('PH', 'فلبيني', 'Filipino'), o('other', 'أخرى', 'Other')]
  };

  /* ------------------------------------------------------------ shared field configs */
  const F = OPS.F = {
    tasks: [
      { k: 'title', l: L('المهمة', 'Task'), req: true, col: 12 },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
      { k: 'assignee', l: L('المسؤول (حساب)', 'Assignee (account)'), type: 'relation', options: usersOpt },
    { k: 'employeeId', l: L('الموظف المكلّف', 'Assigned employee'), type: 'relation', options: empOpt },
    { k: 'crewId', l: L('الفريق المكلّف', 'Assigned crew'), type: 'relation', options: crewOpt },
    { k: 'description', l: L('الوصف', 'Description'), type: 'textarea', hideInList: true },
    { k: 'completionNotes', l: L('ملاحظات الإنجاز', 'Completion notes'), type: 'textarea', hideInList: true },
      { k: 'due', l: L('الاستحقاق', 'Due'), type: 'date' },
      { k: 'priority', l: L('الأولوية', 'Priority'), type: 'status', options: A.OPT.priority, req: true, def: 'medium' },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.task, req: true, def: 'todo' }
    ],
    dailyReports: [
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', req: true, def: today },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
      { k: 'engineer', l: L('المهندس', 'Engineer'), type: 'relation', options: usersOpt },
      { k: 'manpower', l: L('العمالة', 'Manpower'), type: 'number' },
      { k: 'weather', l: L('الطقس', 'Weather'), type: 'select', options: X.weather, badge: false },
      { k: 'progress', l: L('نسبة الإنجاز', 'Progress'), type: 'progress' },
      { k: 'work', l: L('الأعمال المنفذة', 'Work done'), type: 'textarea', req: true, render: r => `<span class="d-inline-block text-truncate" style="max-width:320px">${e(r.work)}</span>` },
      { k: 'issues', l: L('المعوقات', 'Issues'), type: 'textarea', hideInList: true }
    ],
    rfis: [
      { k: 'number', l: L('الرقم', 'No.'), req: true, ltr: true, def: () => OPS.nextNo('rfis', 'RFI-') },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
      { k: 'subject', l: L('الموضوع', 'Subject'), req: true, col: 12 },
      { k: 'to', l: L('موجه إلى', 'Addressed to') },
      { k: 'date', l: L('تاريخ الإرسال', 'Sent'), type: 'date', def: today },
      { k: 'due', l: L('الرد المطلوب قبل', 'Reply due'), type: 'date', def: () => addDays(today(), 7) },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.rfi, req: true, def: 'open' },
      { k: 'answer', l: L('الرد', 'Answer'), type: 'textarea', hideInList: true }
    ],
    submittals: [
      { k: 'number', l: L('الرقم', 'No.'), req: true, ltr: true, def: () => OPS.nextNo('submittals', 'SUB-MEP-') },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
      { k: 'title', l: L('العنوان', 'Title'), req: true, col: 12 },
      { k: 'rev', l: L('المراجعة', 'Rev.'), def: 'A' },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', def: today },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.review, req: true, def: 'under_review' }
    ],
    drawings: [
      { k: 'number', l: L('رقم المخطط', 'Drawing no.'), req: true, ltr: true },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
      { k: 'title', l: L('العنوان', 'Title'), req: true, col: 12 },
      { k: 'discipline', l: L('التخصص', 'Discipline'), type: 'select', options: X.discipline, badge: false },
      { k: 'rev', l: L('المراجعة', 'Rev.'), def: 'A' },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: X.dwgStatus, def: 'for_approval' },
      { k: 'file', l: L('الملف (PDF / صورة / Office)', 'File (PDF / image / Office)'), type: 'file' }
    ],
    qaqc: [
      { k: 'number', l: L('الرقم', 'No.'), req: true, ltr: true, def: () => OPS.nextNo('qaqc', 'IR-') },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
      { k: 'type', l: L('النوع', 'Type'), type: 'status', options: X.qcType, def: 'inspection' },
      { k: 'title', l: L('الوصف', 'Description'), req: true, col: 12 },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', def: today },
      { k: 'result', l: L('النتيجة', 'Result'), type: 'status', options: A.OPT.qc, def: 'open' },
      { k: 'inspector', l: L('المفتش', 'Inspector'), type: 'relation', options: usersOpt }
    ],
    safety: [
      { k: 'number', l: L('الرقم', 'No.'), req: true, ltr: true, def: () => OPS.nextNo('safety', 'HSE-') },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
      { k: 'type', l: L('النوع', 'Type'), type: 'status', options: X.hseType, def: 'observation' },
      { k: 'title', l: L('الوصف', 'Description'), req: true, col: 12 },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', def: today },
      { k: 'severity', l: L('الخطورة', 'Severity'), type: 'status', options: A.OPT.severity, def: 'low' },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: X.openClosed, def: 'open' },
      { k: 'action', l: L('الإجراء التصحيحي', 'Corrective action'), type: 'textarea', hideInList: true }
    ],
    meetings: [
      { k: 'title', l: L('عنوان الاجتماع', 'Title'), req: true, col: 12 },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', req: true, def: today },
      { k: 'time', l: L('الوقت', 'Time'), type: 'time', def: '10:00' },
      { k: 'place', l: L('المكان', 'Location') },
      { k: 'attendees', l: L('الحضور', 'Attendees') },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.meeting, def: 'scheduled' },
      { k: 'minutes', l: L('محضر الاجتماع', 'Minutes'), type: 'textarea', hideInList: true, rows: 5 }
    ],
    documents: [
      { k: 'title', l: L('عنوان المستند', 'Title'), req: true, col: 12, render: r => `<div class="cell-main"><span class="av navy sm"><i class="fa-regular fa-file-lines"></i></span><div><b>${e(r.title)}</b><small>${e(r.size || '')}</small></div></div>` },
      { k: 'category', l: L('التصنيف', 'Category'), type: 'status', options: A.OPT.docCat, def: 'other' },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
      { k: 'clientId', l: L('العميل', 'Client'), type: 'relation', options: clientsOpt },
      { k: 'shared', l: L('مرئي للعميل', 'Client-visible'), type: 'bool', hint: L('إظهار المستند في بوابة العميل', 'Show this document in the client portal') },
      { k: 'date', l: L('التاريخ', 'Date'), type: 'date', def: today },
      { k: 'size', l: L('الحجم', 'Size'), hideInList: true },
      { k: 'file', l: L('الملف', 'File'), type: 'file', help: L('PDF أو صورة أو ملف Office — حتى 15 ميجابايت.', 'PDF, image or Office file — up to 15 MB.') }
    ],
    invoices: [
      { k: 'number', l: L('رقم الفاتورة', 'Number'), req: true, ltr: true, def: () => OPS.nextNo('invoices', 'INV-' + new Date().getFullYear() + '-') },
      { k: 'clientId', l: L('العميل', 'Client'), type: 'relation', options: clientsOpt, req: true },
      { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, hideInList: true },
      { k: 'desc', l: L('البيان', 'Description'), type: 'bi' },
      { k: 'amount', l: L('المبلغ قبل الضريبة', 'Amount excl. VAT'), type: 'money', req: true, hideInList: true },
      { k: 'total', l: L('الإجمالي', 'Total'), type: 'money', hideInForm: true },
      { k: 'paid', l: L('المدفوع', 'Paid'), type: 'money', def: 0 },
      { k: 'issueDate', l: L('الإصدار', 'Issued'), type: 'date', req: true, def: today },
      { k: 'dueDate', l: L('الاستحقاق', 'Due'), type: 'date', req: true, def: () => addDays(today(), 30) },
      { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.invoice, def: 'unpaid' }
    ]
  };
  OPS.invoiceSave = rec => {
    const vat = (U.store.get('company') || {}).vatRate || 15;
    const amount = +rec.amount || 0, total = Math.round(amount * (1 + vat / 100));
    const patch = { vat: total - amount, total };
    if (!['cancelled', 'draft'].includes(rec.status)) patch.status = (+rec.paid >= total && total > 0) ? 'paid' : (+rec.paid > 0 ? 'partial' : (rec.dueDate < today() ? 'overdue' : 'unpaid'));
    U.store.update('invoices', rec.id, patch);
  };

  /* ======================================================== GENERIC RESOURCE PAGES */
  const jobName = id => (id ? A.relLabel('jobs', id, j => t(j.title)) : '—');
  const CFG = OPS.CFG = {
    'daily-reports': () => ({ coll: 'dailyReports', icon: 'fa-solid fa-clipboard', title: L('التقارير اليومية', 'Daily site reports'), sub: L('سجل يومي للأعمال المنفذة والعمالة والمعوقات في كل موقع.', 'Daily log of work done, manpower and issues per site.'), addText: L('تقرير جديد', 'New report'), fields: F.dailyReports, sort: { k: 'date', dir: 'desc' },
      filters: [{ k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-clipboard', label: L('التقارير', 'Reports'), value: rows.length, dark: true }, { icon: 'fa-solid fa-calendar-day', label: L('تقارير اليوم', 'Today'), value: rows.filter(r => r.date === today()).length }, { icon: 'fa-solid fa-people-group', label: L('متوسط العمالة', 'Avg. manpower'), value: rows.length ? Math.round(sum(rows, 'manpower') / rows.length) : 0 }, { icon: 'fa-solid fa-triangle-exclamation', label: L('تقارير بمعوقات', 'With issues'), value: rows.filter(r => r.issues && !/^(لا يوجد|none|-)?$/i.test(r.issues.trim())).length }] }),
    rfi: () => ({ coll: 'rfis', icon: 'fa-solid fa-circle-question', title: L('طلبات المعلومات RFI', 'Requests for information'), addText: L('RFI جديد', 'New RFI'), fields: F.rfis, sort: { k: 'date', dir: 'desc' },
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.rfi }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-circle-question', label: L('الإجمالي', 'Total'), value: rows.length, dark: true }, { icon: 'fa-solid fa-envelope-open', label: L('مفتوحة', 'Open'), value: rows.filter(r => r.status === 'open').length }, { icon: 'fa-solid fa-clock', label: L('متأخر الرد', 'Overdue reply'), value: rows.filter(r => r.status === 'open' && r.due && r.due < today()).length }],
      actions: [{ icon: 'fa-solid fa-reply', title: L('تسجيل الرد', 'Record answer'), show: r => r.status === 'open', run: async r => { const v = await A.formModal({ title: tr('الرد على', 'Answer') + ' ' + r.number, icon: 'fa-solid fa-reply', size: 'md', record: r, fields: [{ k: 'answer', l: L('الرد', 'Answer'), type: 'textarea', req: true, col: 12 }] }); if (v) { U.store.update('rfis', r.id, { answer: v.answer, status: 'answered' }); U.toast(tr('تم الحفظ', 'Saved')); } } }] }),
    submittals: () => ({ coll: 'submittals', icon: 'fa-solid fa-file-arrow-up', title: L('العروض الفنية', 'Submittals'), addText: L('عرض فني جديد', 'New submittal'), fields: F.submittals, sort: { k: 'date', dir: 'desc' },
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.review }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-file-arrow-up', label: L('الإجمالي', 'Total'), value: rows.length, dark: true }, { icon: 'fa-solid fa-hourglass-half', label: L('قيد المراجعة', 'Under review'), value: rows.filter(r => r.status === 'under_review').length }, { icon: 'fa-solid fa-circle-check', label: L('معتمدة', 'Approved'), value: rows.filter(r => /^approved/.test(r.status)).length }, { icon: 'fa-solid fa-circle-xmark', label: L('مرفوضة', 'Rejected'), value: rows.filter(r => r.status === 'rejected').length }] }),
    drawings: () => ({ coll: 'drawings', icon: 'fa-solid fa-compass-drafting', title: L('المخططات', 'Drawings register'), addText: L('مخطط جديد', 'New drawing'), fields: F.drawings, sort: { k: 'number', dir: 'asc' },
      filters: [{ k: 'discipline', l: L('التخصص', 'Discipline'), options: X.discipline }, { k: 'status', l: L('الحالة', 'Status'), options: X.dwgStatus }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      actions: [{ icon: 'fa-solid fa-eye', title: L('معاينة', 'Preview'), show: r => !!r.file, run: r => window.open(U.url(r.file), '_blank') }] }),
    qaqc: () => ({ coll: 'qaqc', icon: 'fa-solid fa-clipboard-check', title: L('الجودة QA/QC', 'QA / QC'), sub: L('طلبات الفحص، تقارير عدم المطابقة والاختبارات.', 'Inspection requests, non-conformance reports and tests.'), addText: L('سجل جديد', 'New record'), fields: F.qaqc, sort: { k: 'date', dir: 'desc' },
      filters: [{ k: 'type', l: L('النوع', 'Type'), options: X.qcType }, { k: 'result', l: L('النتيجة', 'Result'), options: A.OPT.qc }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => { const ins = rows.filter(r => r.type === 'inspection'); const pass = ins.filter(r => r.result === 'pass').length; return [{ icon: 'fa-solid fa-clipboard-check', label: L('طلبات الفحص', 'Inspections'), value: ins.length, dark: true }, { icon: 'fa-solid fa-percent', label: L('نسبة القبول', 'Pass rate'), value: (ins.length ? Math.round(pass / ins.length * 100) : 0) + '%' }, { icon: 'fa-solid fa-triangle-exclamation', label: L('NCR مفتوحة', 'Open NCRs'), value: rows.filter(r => r.type === 'ncr' && r.result !== 'closed').length }]; } }),
    safety: () => ({ coll: 'safety', icon: 'fa-solid fa-helmet-safety', title: L('السلامة HSE', 'Health, safety & environment'), addText: L('سجل جديد', 'New record'), fields: F.safety, sort: { k: 'date', dir: 'desc' },
      filters: [{ k: 'type', l: L('النوع', 'Type'), options: X.hseType }, { k: 'severity', l: L('الخطورة', 'Severity'), options: A.OPT.severity }, { k: 'status', l: L('الحالة', 'Status'), options: X.openClosed }],
      kpis: rows => { const inc = rows.filter(r => r.type === 'incident').sort((a, b) => (b.date > a.date ? 1 : -1))[0]; return [{ icon: 'fa-solid fa-shield-halved', label: L('أيام بدون حوادث', 'Days without incident'), value: inc ? daysBetween(inc.date, today()) : '—', dark: true }, { icon: 'fa-solid fa-eye', label: L('ملاحظات مفتوحة', 'Open observations'), value: rows.filter(r => r.status === 'open').length }, { icon: 'fa-solid fa-people-line', label: L('أحاديث السلامة', 'Toolbox talks'), value: rows.filter(r => r.type === 'toolbox').length }, { icon: 'fa-solid fa-truck-medical', label: L('الحوادث', 'Incidents'), value: rows.filter(r => r.type === 'incident').length }]; },
      actions: [{ icon: 'fa-solid fa-lock', title: L('إغلاق', 'Close'), show: r => r.status === 'open', run: r => { U.store.update('safety', r.id, { status: 'closed' }); U.toast(tr('تم الإغلاق', 'Closed')); } }] }),
    meetings: () => ({ coll: 'meetings', icon: 'fa-solid fa-people-group', title: L('الاجتماعات', 'Meetings'), addText: L('اجتماع جديد', 'New meeting'), fields: F.meetings, sort: { k: 'date', dir: 'asc' },
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.meeting }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-calendar', label: L('القادمة', 'Upcoming'), value: rows.filter(r => r.status === 'scheduled' && r.date >= today()).length, dark: true }, { icon: 'fa-solid fa-calendar-week', label: L('هذا الأسبوع', 'This week'), value: rows.filter(r => r.date >= today() && r.date <= addDays(today(), 7)).length }, { icon: 'fa-solid fa-file-lines', label: L('محاضر موثقة', 'Minutes recorded'), value: rows.filter(r => r.minutes).length }],
      actions: [{ icon: 'fa-solid fa-check', title: L('تم الاجتماع', 'Mark done'), show: r => r.status === 'scheduled', run: r => { U.store.update('meetings', r.id, { status: 'done' }); } }] }),
    documents: () => ({ coll: 'documents', icon: 'fa-solid fa-folder-open', title: L('المستندات', 'Documents'), sub: L('المستندات المعلَّمة "مرئي للعميل" تظهر في بوابة العميل.', 'Documents flagged "client-visible" appear in the client portal.'), addText: L('رفع مستند', 'Add document'), fields: F.documents, sort: { k: 'date', dir: 'desc' },
      filters: [{ k: 'category', l: L('التصنيف', 'Category'), options: A.OPT.docCat }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }, { k: 'shared', l: L('الظهور', 'Visibility'), options: [o('true', 'مرئي للعميل', 'Client-visible'), o('false', 'داخلي', 'Internal')], test: (r, v) => String(!!r.shared) === v }],
      kpis: rows => [{ icon: 'fa-solid fa-folder-open', label: L('المستندات', 'Documents'), value: rows.length, dark: true }, { icon: 'fa-solid fa-eye', label: L('مرئية للعملاء', 'Client-visible'), value: rows.filter(r => r.shared).length }, { icon: 'fa-solid fa-lock', label: L('داخلية', 'Internal'), value: rows.filter(r => !r.shared).length }],
      actions: [{ icon: 'fa-solid fa-eye', title: L('فتح', 'Open'), show: r => !!r.file, run: r => window.open(U.url(r.file), '_blank') }, { icon: 'fa-solid fa-share-nodes', title: L('تبديل الظهور للعميل', 'Toggle client visibility'), run: r => { U.store.update('documents', r.id, { shared: !r.shared }); U.toast(!r.shared ? tr('أصبح مرئياً للعميل', 'Now visible to client') : tr('أصبح داخلياً', 'Now internal')); } }] }),

    clients: () => ({ coll: 'clients', icon: 'fa-solid fa-user-tie', title: L('العملاء', 'Clients'), sub: L('حسابات العملاء — فعّل "دخول البوابة" ليتمكن العميل من متابعة مشاريعه وفواتيره.', 'Client accounts — enable "portal access" so the client can follow projects & invoices.'), addText: L('عميل جديد', 'New client'), sort: { k: 'name', dir: 'asc' },
      defaults: () => ({ type: 'company', status: 'active', portal: true, password: 'client123' }),
      fields: [
        { k: 'name', l: L('الاسم (إنجليزي)', 'Name (English)'), req: true, render: r => `<div class="cell-main"><span class="av sm">${e(U.fmt.initials(r.name))}</span><div><a class="tt" href="#" data-edit="${e(r.id)}">${e(U.isAr() && r.nameAr ? r.nameAr : r.name)}</a><small>${e(U.isAr() ? r.name : r.nameAr || '')}</small></div></div>` },
        { k: 'nameAr', l: L('الاسم (عربي)', 'Name (Arabic)'), hideInList: true },
        { k: 'type', l: L('النوع', 'Type'), type: 'select', options: X.clientType, badge: false },
        { k: 'contact', l: L('المسؤول', 'Contact person'), hideInList: true },
        { k: 'email', l: L('البريد', 'Email'), type: 'email' },
        { k: 'phone', l: L('الجوال', 'Phone'), type: 'tel' },
        { k: 'city', l: L('المدينة', 'City') },
        { k: '_jobs', l: L('المشاريع', 'Projects'), virtual: true, hideInForm: true, sortable: false, render: r => `<span class="num">${U.store.where('jobs', j => String(j.clientId) === String(r.id)).length}</span>` },
        { k: '_inv', l: L('الفواتير', 'Invoices'), virtual: true, hideInForm: true, sortable: false, render: r => { const iv = U.store.where('invoices', i => String(i.clientId) === String(r.id)); const due = sum(iv, i => (i.total || 0) - (i.paid || 0)); return `<span class="num">${iv.length}</span>${due > 0 ? ` <small class="muted">(${U.fmt.money(due)})</small>` : ''}`; } },
        { k: 'portal', l: L('دخول البوابة', 'Portal access'), type: 'bool', hint: L('السماح بدخول بوابة العملاء', 'Allow client portal sign-in') },
        { k: 'password', l: L('كلمة مرور البوابة', 'Portal password'), type: 'password', hideInList: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active, def: 'active' }
      ],
      filters: [{ k: 'type', l: L('النوع', 'Type'), options: X.clientType }, { k: 'portal', l: L('البوابة', 'Portal'), options: [o('true', 'مفعّلة', 'Enabled'), o('false', 'غير مفعّلة', 'Disabled')], test: (r, v) => String(!!r.portal) === v }],
      kpis: rows => [{ icon: 'fa-solid fa-user-tie', label: L('العملاء', 'Clients'), value: rows.length, dark: true }, { icon: 'fa-solid fa-door-open', label: L('لديهم دخول للبوابة', 'With portal access'), value: rows.filter(r => r.portal).length }, { icon: 'fa-solid fa-diagram-project', label: L('مشاريع قيد التنفيذ', 'Active projects'), value: U.store.where('jobs', j => j.status === 'active' && j.clientId).length }, { icon: 'fa-solid fa-headset', label: L('طلبات مفتوحة', 'Open requests'), value: U.store.where('clientRequests', q => q.status !== 'closed').length }],
      actions: [{ icon: 'fa-solid fa-arrow-up-right-from-square', title: L('فتح البوابة كعميل', 'Open portal as client'), show: r => r.portal, run: r => U.reauthForm('erp/impersonate/' + r.id, 'IMPERSONATE') }] }),

    payments: () => ({ coll: 'payments', icon: 'fa-solid fa-money-check-dollar', title: L('المقبوضات', 'Payments received'), addText: L('سند قبض', 'New receipt'), sort: { k: 'date', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('payments', 'RCPT-', 4), date: today(), method: 'transfer' }),
      fields: [
        { k: 'number', l: L('رقم السند', 'Receipt no.'), req: true, ltr: true },
        { k: 'invoiceId', l: L('الفاتورة', 'Invoice'), type: 'relation', options: invOpt },
        { k: 'clientId', l: L('العميل', 'Client'), type: 'relation', options: clientsOpt, req: true },
        { k: 'amount', l: L('المبلغ', 'Amount'), type: 'money', req: true },
        { k: 'method', l: L('الطريقة', 'Method'), type: 'select', options: X.payMethod, badge: false },
        { k: 'date', l: L('التاريخ', 'Date'), type: 'date', req: true },
        { k: 'note', l: L('ملاحظة', 'Note'), hideInList: true }
      ],
      filters: [{ k: 'method', l: L('الطريقة', 'Method'), options: X.payMethod }, { k: 'clientId', l: L('العميل', 'Client'), options: clientsOpt }],
      kpis: rows => { const m = today().slice(0, 7); return [{ icon: 'fa-solid fa-sack-dollar', label: L('إجمالي المقبوضات', 'Total collected'), value: U.fmt.money(sum(rows, 'amount')), dark: true }, { icon: 'fa-solid fa-calendar', label: L('هذا الشهر', 'This month'), value: U.fmt.money(sum(rows.filter(r => (r.date || '').startsWith(m)), 'amount')) }, { icon: 'fa-solid fa-receipt', label: L('عدد السندات', 'Receipts'), value: rows.length }]; },
      onSave: (rec, isNew) => { if (isNew && rec.invoiceId) { const inv = U.store.find('invoices', rec.invoiceId); if (inv) { const paid = (+inv.paid || 0) + (+rec.amount || 0); U.store.update('invoices', inv.id, { paid, status: paid >= inv.total ? 'paid' : 'partial' }); } } } }),
    expenses: () => ({ coll: 'expenses', icon: 'fa-solid fa-receipt', title: L('المصروفات', 'Expenses'), addText: L('مصروف جديد', 'New expense'), sort: { k: 'date', dir: 'desc' },
      defaults: () => ({ date: today(), status: 'pending', category: 'materials' }),
      fields: [
        { k: 'date', l: L('التاريخ', 'Date'), type: 'date', req: true },
        { k: 'desc', l: L('البيان', 'Description'), req: true, col: 12 },
        { k: 'category', l: L('التصنيف', 'Category'), type: 'select', options: X.expCat, badge: false },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
        { k: 'amount', l: L('المبلغ', 'Amount'), type: 'money', req: true },
        { k: 'status', l: L('الاعتماد', 'Approval'), type: 'status', options: A.OPT.approval }
      ],
      filters: [{ k: 'category', l: L('التصنيف', 'Category'), options: X.expCat }, { k: 'status', l: L('الاعتماد', 'Approval'), options: A.OPT.approval }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-receipt', label: L('إجمالي المصروفات', 'Total expenses'), value: U.fmt.money(sum(rows.filter(r => r.status !== 'rejected'), 'amount')), dark: true }, { icon: 'fa-solid fa-hourglass-half', label: L('بانتظار الاعتماد', 'Pending approval'), value: rows.filter(r => r.status === 'pending').length, sub: U.fmt.money(sum(rows.filter(r => r.status === 'pending'), 'amount')) }, { icon: 'fa-solid fa-diagram-project', label: L('محملة على مشاريع', 'Charged to projects'), value: U.fmt.money(sum(rows.filter(r => r.jobId && r.status === 'approved'), 'amount')) }],
      actions: [{ icon: 'fa-solid fa-check', title: L('اعتماد', 'Approve'), show: r => r.status === 'pending', run: r => { U.store.update('expenses', r.id, { status: 'approved' }); U.toast(tr('تم الاعتماد', 'Approved')); } }, { icon: 'fa-solid fa-xmark', title: L('رفض', 'Reject'), show: r => r.status === 'pending', run: r => { U.store.update('expenses', r.id, { status: 'rejected' }); } }] }),
    contracts: () => ({ coll: 'contracts', icon: 'fa-solid fa-file-contract', title: L('العقود', 'Contracts'), addText: L('عقد جديد', 'New contract'), sort: { k: 'start', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('contracts', 'CT-' + new Date().getFullYear() + '-'), start: today(), status: 'draft', retention: 5 }),
      fields: [
        { k: 'number', l: L('رقم العقد', 'Number'), req: true, ltr: true },
        { k: 'title', l: L('عنوان العقد', 'Title'), req: true, col: 12 },
        { k: 'clientId', l: L('العميل', 'Client'), type: 'relation', options: clientsOpt },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
        { k: 'value', l: L('القيمة', 'Value'), type: 'money' },
        { k: 'retention', l: L('المحتجزات %', 'Retention %'), type: 'number', render: r => r.retention ? `<span class="num">${r.retention}%</span>` : '—' },
        { k: 'start', l: L('البداية', 'Start'), type: 'date' },
        { k: 'end', l: L('النهاية', 'End'), type: 'date', render: r => `<span class="text-nowrap">${U.fmt.date(r.end)}</span>${r.status === 'active' && r.end && r.end <= addDays(today(), 30) ? ' <span class="bd warn plain">' + tr('ينتهي قريباً', 'ending soon') + '</span>' : ''}` },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.contract }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.contract }, { k: 'clientId', l: L('العميل', 'Client'), options: clientsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-file-contract', label: L('عقود سارية', 'Active contracts'), value: rows.filter(r => r.status === 'active').length, dark: true }, { icon: 'fa-solid fa-sack-dollar', label: L('قيمة العقود السارية', 'Active value'), value: U.fmt.money(sum(rows.filter(r => r.status === 'active'), 'value')) }, { icon: 'fa-solid fa-lock', label: L('المحتجزات المتوقعة', 'Expected retention'), value: U.fmt.money(sum(rows.filter(r => r.status === 'active'), r => (+r.value || 0) * (+r.retention || 0) / 100)) }] }),

    suppliers: () => ({ coll: 'suppliers', icon: 'fa-solid fa-truck-field', title: L('الموردون', 'Suppliers'), addText: L('مورد جديد', 'New supplier'), sort: { k: 'name', dir: 'asc' }, defaults: () => ({ status: 'active', rating: 4 }),
      fields: [
        { k: 'name', l: L('اسم المورد', 'Supplier'), req: true, col: 12 },
        { k: 'category', l: L('التصنيف', 'Category'), type: 'select', options: X.suppCat, badge: false },
        { k: 'contact', l: L('المسؤول', 'Contact') },
        { k: 'phone', l: L('الهاتف', 'Phone'), type: 'tel' },
        { k: 'email', l: L('البريد', 'Email'), type: 'email' },
        { k: 'rating', l: L('التقييم (1-5)', 'Rating (1-5)'), type: 'number', render: r => `<span style="color:var(--orange);white-space:nowrap">${'★'.repeat(+r.rating || 0)}<span style="color:var(--sand-2)">${'★'.repeat(5 - (+r.rating || 0))}</span></span>` },
        { k: '_po', l: L('أوامر الشراء', 'POs'), virtual: true, hideInForm: true, sortable: false, render: r => { const p = U.store.where('purchaseOrders', x => String(x.supplierId) === String(r.id)); return `<span class="num">${p.length}</span> <small class="muted">${U.fmt.money(sum(p, 'amount'))}</small>`; } },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ],
      filters: [{ k: 'category', l: L('التصنيف', 'Category'), options: X.suppCat }] }),
    'purchase-orders': () => ({ coll: 'purchaseOrders', icon: 'fa-solid fa-cart-shopping', title: L('أوامر الشراء', 'Purchase orders'), addText: L('أمر شراء', 'New PO'), sort: { k: 'date', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('purchaseOrders', 'PO-' + new Date().getFullYear() + '-'), date: today(), delivery: addDays(today(), 7), status: 'pending' }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), req: true, ltr: true },
        { k: 'supplierId', l: L('المورد', 'Supplier'), type: 'relation', options: suppOpt, req: true },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
        { k: 'desc', l: L('البيان', 'Description'), req: true, col: 12 },
        { k: 'amount', l: L('المبلغ', 'Amount'), type: 'money', req: true },
        { k: 'date', l: L('تاريخ الطلب', 'Order date'), type: 'date' },
        { k: 'delivery', l: L('التوريد المتوقع', 'Expected delivery'), type: 'date' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.po }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.po }, { k: 'supplierId', l: L('المورد', 'Supplier'), options: suppOpt }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-cart-shopping', label: L('قيمة الأوامر', 'PO value'), value: U.fmt.money(sum(rows.filter(r => r.status !== 'cancelled'), 'amount')), dark: true }, { icon: 'fa-solid fa-hourglass-half', label: L('بانتظار الاعتماد', 'Pending approval'), value: rows.filter(r => r.status === 'pending').length }, { icon: 'fa-solid fa-truck', label: L('قيد التوريد', 'Awaiting delivery'), value: rows.filter(r => ['approved', 'ordered'].includes(r.status)).length }, { icon: 'fa-solid fa-clock', label: L('توريد متأخر', 'Late delivery'), value: rows.filter(r => ['approved', 'ordered'].includes(r.status) && r.delivery < today()).length }],
      actions: [
        { icon: 'fa-solid fa-check', title: L('اعتماد', 'Approve'), show: r => r.status === 'pending', run: r => { U.store.update('purchaseOrders', r.id, { status: 'approved' }); U.toast(tr('تم الاعتماد', 'Approved')); } },
        { icon: 'fa-solid fa-paper-plane', title: L('تم الطلب من المورد', 'Mark ordered'), show: r => r.status === 'approved', run: r => { U.store.update('purchaseOrders', r.id, { status: 'ordered' }); } },
        { icon: 'fa-solid fa-box-open', title: L('استلام', 'Receive'), show: r => ['approved', 'ordered'].includes(r.status), run: r => { U.store.update('purchaseOrders', r.id, { status: 'received', receivedAt: today() }); U.toast(tr('تم الاستلام', 'Received')); } }
      ] }),
    inventory: () => ({ coll: 'inventory', icon: 'fa-solid fa-boxes-stacked', title: L('المخزون', 'Inventory'), addText: L('صنف جديد', 'New item'), sort: { k: 'sku', dir: 'asc' }, defaults: () => ({ unit: 'pcs', qty: 0, min: 0, warehouse: 'Al Khobar Main' }),
      fields: [
        { k: 'sku', l: L('الكود', 'SKU'), req: true, ltr: true, render: r => `<b class="en">${e(r.sku)}</b>` },
        { k: 'name', l: L('الصنف', 'Item'), req: true },
        { k: 'category', l: L('التصنيف', 'Category'), type: 'select', options: X.invCat, badge: false },
        { k: 'qty', l: L('الكمية', 'Qty'), type: 'number', render: r => `<span class="num ${+r.qty <= +r.min ? 'text-danger fw-bold' : ''}">${U.fmt.num(r.qty)}</span> <small class="muted">${e(r.unit || '')}</small>${+r.qty <= +r.min ? ' <span class="bd bad plain">' + tr('منخفض', 'Low') + '</span>' : ''}` },
        { k: 'min', l: L('حد إعادة الطلب', 'Reorder level'), type: 'number' },
        { k: 'unit', l: L('الوحدة', 'Unit'), hideInList: true },
        { k: 'cost', l: L('تكلفة الوحدة', 'Unit cost'), type: 'money' },
        { k: '_val', l: L('القيمة', 'Value'), virtual: true, hideInForm: true, type: 'money', sortBy: r => (+r.qty || 0) * (+r.cost || 0), render: r => `<span class="num text-nowrap">${U.fmt.money((+r.qty || 0) * (+r.cost || 0))}</span>` },
        { k: 'warehouse', l: L('المستودع', 'Warehouse') }
      ],
      filters: [{ k: 'category', l: L('التصنيف', 'Category'), options: X.invCat }, { k: '_low', l: L('المخزون', 'Stock'), options: [o('low', 'منخفض فقط', 'Low only')], test: r => +r.qty <= +r.min }],
      kpis: rows => [{ icon: 'fa-solid fa-boxes-stacked', label: L('قيمة المخزون', 'Stock value'), value: U.fmt.money(sum(rows, r => (+r.qty || 0) * (+r.cost || 0))), dark: true }, { icon: 'fa-solid fa-cubes', label: L('الأصناف', 'Items'), value: rows.length }, { icon: 'fa-solid fa-triangle-exclamation', label: L('تحت حد الطلب', 'Below reorder level'), value: rows.filter(r => +r.qty <= +r.min).length, sub: `<span class="down">${tr('تحتاج أمر شراء', 'needs a PO')}</span>` }],
      afterRender: () => { U.store.all('inventory').forEach(r => { if (+r.qty <= +r.min) { const tr_ = U.qs(`#rsTable tr[data-id="${r.id}"]`); tr_ && (tr_.style.background = 'rgba(185,28,28,.04)'); } }); const box = U.qs('#movesBox'); if (box) box.innerHTML = OPS.movesHTML(); },
      after: `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-right-left"></i>${tr('آخر حركات المخزون', 'Latest stock movements')}</h3></div><div class="pn-b" id="movesBox"></div></div>`,
      actions: [{ icon: 'fa-solid fa-right-left', title: L('حركة مخزون (إدخال/صرف)', 'Stock in / out'), run: async r => {
        const v = await A.formModal({ title: tr('حركة مخزون', 'Stock movement') + ' — ' + r.name, icon: 'fa-solid fa-right-left', size: 'md', record: { type: 'out', qty: 1, date: today() }, fields: [
          { k: 'type', l: L('النوع', 'Type'), type: 'select', req: true, options: [o('in', 'إدخال (استلام)', 'Stock in'), o('out', 'صرف للموقع', 'Issue to site')] },
          { k: 'qty', l: L('الكمية', 'Quantity'), type: 'number', req: true },
          { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
          { k: 'date', l: L('التاريخ', 'Date'), type: 'date' },
          { k: 'note', l: L('ملاحظة', 'Note'), col: 12 }] });
        if (!v) return;
        const q = Math.abs(+v.qty || 0); const nq = (+r.qty || 0) + (v.type === 'in' ? q : -q);
        if (nq < 0) { U.alert(tr('الكمية غير كافية', 'Insufficient stock'), tr('الرصيد الحالي: ', 'Current balance: ') + r.qty, 'error'); return; }
        U.store.update('inventory', r.id, { qty: nq });
        U.store.insert('stockMoves', { itemId: r.id, sku: r.sku, name: r.name, type: v.type, qty: q, jobId: v.jobId, date: v.date, note: v.note, by: (A.user() || {}).name });
        if (nq <= +r.min) A.notify(L('مخزون منخفض: ' + r.name, 'Low stock: ' + r.name), 'inventory', 'fa-solid fa-boxes-stacked', 'manager');
        U.toast(tr('تم تحديث الرصيد', 'Stock updated'));
      } }] }),
    fleet: () => ({ coll: 'fleet', icon: 'fa-solid fa-truck-monster', title: L('المعدات والمركبات', 'Fleet & equipment'), sub: L('أسطول الشركة حسب البروشور — مع المواقع وجداول الصيانة.', 'Company fleet from the brochure — with locations and service schedule.'), addText: L('معدة جديدة', 'New equipment'), sort: { k: 'code', dir: 'asc' },
      defaults: () => ({ code: OPS.nextNo('fleet', 'EQ-'), qty: 1, available: 1, ownership: 'owned', status: 'available', nextService: addDays(today(), 30) }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), req: true, ltr: true, render: r => `<b class="en">${e(r.code)}</b>` },
        { k: 'name', l: L('المعدة', 'Equipment'), type: 'bi', req: true },
        { k: 'qty', l: L('العدد', 'Qty'), type: 'number' },
        { k: 'available', l: L('المتاح', 'Available'), type: 'number', render: r => `<div class="pg-row" style="min-width:120px"><div class="pg-bar navy flex-grow-1"><span style="width:${r.qty ? Math.round(r.available / r.qty * 100) : 0}%"></span></div><b>${+r.available || 0}/${+r.qty || 0}</b></div>` },
        { k: 'location', l: L('الموقع', 'Location') },
        { k: 'ownership', l: L('الملكية', 'Ownership'), type: 'status', options: X.ownership },
        { k: 'nextService', l: L('الصيانة القادمة', 'Next service'), type: 'date', render: r => { const d = daysBetween(today(), r.nextService); return `<span class="text-nowrap">${U.fmt.date(r.nextService)}</span>${r.nextService && d <= 14 ? ` <span class="bd ${d < 0 ? 'bad' : 'warn'} plain">${d < 0 ? tr('متأخرة', 'overdue') : d + ' ' + tr('يوم', 'd')}</span>` : ''}`; } },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.fleet }
      ],
      search: ['code', 'name', 'location'],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.fleet }, { k: 'ownership', l: L('الملكية', 'Ownership'), options: X.ownership }, { k: 'location', l: L('الموقع', 'Location'), options: () => [...new Set(U.store.all('fleet').map(f => f.location).filter(Boolean))].map(x => ({ v: x, l: { ar: x, en: x } })) }],
      kpis: rows => [{ icon: 'fa-solid fa-truck-monster', label: L('إجمالي الوحدات', 'Total units'), value: U.fmt.num(sum(rows, 'qty')), dark: true }, { icon: 'fa-solid fa-circle-check', label: L('المتاح الآن', 'Available now'), value: U.fmt.num(sum(rows, 'available')) }, { icon: 'fa-solid fa-screwdriver-wrench', label: L('صيانة خلال 14 يوماً', 'Service due ≤ 14 days'), value: rows.filter(r => r.nextService && daysBetween(today(), r.nextService) <= 14).length }, { icon: 'fa-solid fa-triangle-exclamation', label: L('في الصيانة', 'In maintenance'), value: rows.filter(r => r.status === 'maintenance').length }],
      actions: [{ icon: 'fa-solid fa-screwdriver-wrench', title: L('تسجيل صيانة', 'Log service'), run: r => { U.store.update('fleet', r.id, { lastService: today(), nextService: addDays(today(), 90), status: 'available' }); U.toast(tr('تم تسجيل الصيانة — الموعد القادم بعد 90 يوماً', 'Service logged — next in 90 days')); } }] }),

    employees: () => ({ coll: 'employees', icon: 'fa-solid fa-id-badge', title: L('الموظفون', 'Employees'), addText: L('موظف جديد', 'New employee'), sort: { k: 'code', dir: 'asc' },
      defaults: () => ({ code: OPS.nextNo('employees', 'EMP-'), status: 'active', hireDate: today(), transport: 500, nationality: 'SA', dept: 'site' }),
      search: ['code', 'name', 'nameEn', 'position', 'phone'],
      fields: [
        { k: 'code', l: L('الرقم الوظيفي', 'Emp. no.'), req: true, ltr: true, render: r => `<b class="en">${e(r.code)}</b>` },
        { k: 'name', l: L('الاسم (عربي)', 'Name (Arabic)'), req: true, render: r => `<div class="cell-main"><span class="av sm">${e(U.fmt.initials(U.isAr() ? r.name : r.nameEn || r.name))}</span><div><a href="#" class="tt" data-edit="${e(r.id)}">${e(U.isAr() ? r.name : r.nameEn || r.name)}</a><small>${e(r.position || '')}</small></div></div>` },
        { k: 'nameEn', l: L('الاسم (إنجليزي)', 'Name (English)'), hideInList: true },
        { k: 'dept', l: L('القسم', 'Department'), type: 'select', options: A.OPT.dept, badge: false },
        { k: 'position', l: L('المسمى الوظيفي', 'Position'), hideInList: true },
        { k: 'nationality', l: L('الجنسية', 'Nationality'), type: 'select', options: X.nat, badge: false },
        { k: 'salary', l: L('الراتب الأساسي', 'Basic salary'), type: 'money' },
        { k: 'housing', l: L('بدل السكن', 'Housing'), type: 'money', hideInList: true },
        { k: 'transport', l: L('بدل النقل', 'Transport'), type: 'money', hideInList: true },
        { k: 'hireDate', l: L('تاريخ التعيين', 'Hire date'), type: 'date', hideInList: true },
        { k: 'phone', l: L('الجوال', 'Phone'), type: 'tel' },
        { k: 'iqamaExpiry', l: L('انتهاء الإقامة/الهوية', 'Iqama / ID expiry'), type: 'date', render: r => { if (!r.iqamaExpiry) return '—'; const d = daysBetween(today(), r.iqamaExpiry); return `<span class="text-nowrap">${U.fmt.date(r.iqamaExpiry)}</span>${d <= 60 ? ` <span class="bd ${d < 0 ? 'bad' : 'warn'} plain">${d < 0 ? tr('منتهية', 'expired') : d + ' ' + tr('يوم', 'd')}</span>` : ''}`; } },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ],
      filters: [{ k: 'dept', l: L('القسم', 'Department'), options: A.OPT.dept }, { k: 'nationality', l: L('الجنسية', 'Nationality'), options: X.nat }, { k: '_exp', l: L('الإقامة', 'Iqama'), options: [o('soon', 'تنتهي خلال 60 يوماً', 'Expiring ≤ 60 days')], test: r => r.iqamaExpiry && daysBetween(today(), r.iqamaExpiry) <= 60 }],
      kpis: rows => { const act = rows.filter(r => r.status === 'active'); const sa = act.filter(r => r.nationality === 'SA').length; return [{ icon: 'fa-solid fa-users', label: L('الموظفون النشطون', 'Active employees'), value: act.length, dark: true }, { icon: 'fa-solid fa-flag', label: L('نسبة التوطين', 'Saudization'), value: (act.length ? Math.round(sa / act.length * 100) : 0) + '%', sub: sa + ' ' + tr('سعودي', 'Saudi') }, { icon: 'fa-solid fa-money-bill-wave', label: L('الرواتب الشهرية', 'Monthly payroll'), value: U.fmt.money(sum(act, r => (+r.salary || 0) + (+r.housing || 0) + (+r.transport || 0))) }, { icon: 'fa-solid fa-id-card', label: L('إقامات تنتهي قريباً', 'Iqamas expiring soon'), value: act.filter(r => r.iqamaExpiry && daysBetween(today(), r.iqamaExpiry) <= 60).length }]; } }),
    leaves: () => ({ coll: 'leaves', icon: 'fa-solid fa-plane-departure', title: L('الإجازات', 'Leave requests'), addText: L('طلب إجازة', 'New request'), sort: { k: 'from', dir: 'desc' },
      defaults: () => ({ type: 'annual', from: today(), to: addDays(today(), 7), status: 'pending' }),
      fields: [
        { k: 'employeeId', l: L('الموظف', 'Employee'), type: 'relation', options: empOpt, req: true },
        { k: 'type', l: L('النوع', 'Type'), type: 'select', options: X.leaveType, badge: false },
        { k: 'from', l: L('من', 'From'), type: 'date', req: true },
        { k: 'to', l: L('إلى', 'To'), type: 'date', req: true },
        { k: 'days', l: L('الأيام', 'Days'), type: 'number', hideInForm: true },
        { k: 'reason', l: L('السبب', 'Reason'), col: 12 },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.approval }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.approval }, { k: 'type', l: L('النوع', 'Type'), options: X.leaveType }],
      kpis: rows => [{ icon: 'fa-solid fa-hourglass-half', label: L('بانتظار الاعتماد', 'Pending'), value: rows.filter(r => r.status === 'pending').length, dark: true }, { icon: 'fa-solid fa-plane', label: L('في إجازة اليوم', 'On leave today'), value: rows.filter(r => r.status === 'approved' && r.from <= today() && r.to >= today()).length }, { icon: 'fa-solid fa-calendar-days', label: L('أيام معتمدة', 'Approved days'), value: sum(rows.filter(r => r.status === 'approved'), 'days') }],
      onSave: rec => U.store.update('leaves', rec.id, { days: Math.max(1, daysBetween(rec.from, rec.to) + 1) }),
      actions: [{ icon: 'fa-solid fa-check', title: L('اعتماد', 'Approve'), show: r => r.status === 'pending', run: r => { U.store.update('leaves', r.id, { status: 'approved' }); U.toast(tr('تم الاعتماد', 'Approved')); } }, { icon: 'fa-solid fa-xmark', title: L('رفض', 'Reject'), show: r => r.status === 'pending', run: r => { U.store.update('leaves', r.id, { status: 'rejected' }); } }] }),
    timesheets: () => ({ coll: 'timesheets', icon: 'fa-solid fa-business-time', title: L('ساعات العمل', 'Timesheets'), addText: L('سجل ساعات', 'New timesheet'), sort: { k: 'week', dir: 'desc' },
      defaults: () => ({ week: today(), hours: 48, overtime: 0, status: 'submitted' }),
      fields: [
        { k: 'employeeId', l: L('الموظف', 'Employee'), type: 'relation', options: empOpt, req: true },
        { k: 'week', l: L('بداية الأسبوع', 'Week of'), type: 'date', req: true },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt },
        { k: 'hours', l: L('الساعات', 'Hours'), type: 'number' },
        { k: 'overtime', l: L('إضافي', 'Overtime'), type: 'number' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: X.tsStatus }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: X.tsStatus }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-clock', label: L('إجمالي الساعات', 'Total hours'), value: U.fmt.num(sum(rows, 'hours')), dark: true }, { icon: 'fa-solid fa-bolt', label: L('ساعات إضافية', 'Overtime'), value: U.fmt.num(sum(rows, 'overtime')) }, { icon: 'fa-solid fa-hourglass-half', label: L('بانتظار الاعتماد', 'Awaiting approval'), value: rows.filter(r => r.status === 'submitted').length }],
      actions: [{ icon: 'fa-solid fa-check', title: L('اعتماد', 'Approve'), show: r => r.status === 'submitted', run: r => { U.store.update('timesheets', r.id, { status: 'approved' }); } }] }),

    users: () => ({ coll: 'users', icon: 'fa-solid fa-users-gear', title: L('المستخدمون', 'Users'), sub: L('حسابات الدخول لنظام ERP — الصلاحيات تُحدد حسب الدور.', 'ERP sign-in accounts — permissions come from the role.'), addText: L('مستخدم جديد', 'New user'), sort: { k: 'name', dir: 'asc' }, defaults: () => ({ status: 'active', role: 'engineer' }),
      fields: [
        { k: 'name', l: L('الاسم', 'Name'), req: true, render: r => `<div class="cell-main"><span class="av sm">${e(U.fmt.initials(r.name))}</span><div><a href="#" class="tt" data-edit="${e(r.id)}">${e(r.name)}</a><small class="en">${e(r.email)}</small></div></div>` },
        { k: 'email', l: L('البريد', 'Email'), type: 'email', req: true, hideInList: true },
        { k: 'phone', l: L('الجوال', 'Phone'), type: 'tel' },
        { k: 'role', l: L('الدور', 'Role'), type: 'relation', options: rolesOpt, req: true, render: r => `<span class="bd or plain">${e(A.relLabel('roles', r.role, x => t(x.name)))}</span>` },
        { k: 'password', l: L('كلمة المرور', 'Password'), type: 'password', req: true, hideInList: true },
        { k: 'lastLogin', l: L('آخر دخول', 'Last sign-in'), hideInForm: true, render: r => r.lastLogin ? `<span class="text-nowrap">${U.fmt.ago(r.lastLogin)}</span>` : '—' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ],
      filters: [{ k: 'role', l: L('الدور', 'Role'), options: rolesOpt }, { k: 'status', l: L('الحالة', 'Status'), options: A.OPT.active }] }),
    boq: () => ({ coll: 'boqItems', icon: 'fa-solid fa-list-ol', title: L('جدول الكميات BOQ', 'Bill of quantities'), addText: L('بند جديد', 'New BOQ item'), sort: { k: 'sort', dir: 'asc' },
      defaults: () => ({ qty: 1, rate: 0 }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), ltr: true },
        { k: 'section', l: L('القسم', 'Section') },
        { k: 'desc', l: L('الوصف', 'Description'), req: true, col: 12 },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
        { k: 'contractId', l: L('العقد', 'Contract'), type: 'relation', options: contractsOpt },
        { k: 'unit', l: L('الوحدة', 'Unit') },
        { k: 'qty', l: L('الكمية', 'Qty'), type: 'number', req: true },
        { k: 'rate', l: L('السعر', 'Rate'), type: 'money', req: true },
        { k: 'amount', l: L('المبلغ', 'Amount'), type: 'money', hideInForm: true }
      ],
      filters: [{ k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-list-ol', label: L('بنود BOQ', 'BOQ items'), value: rows.length, dark: true }, { icon: 'fa-solid fa-sack-dollar', label: L('إجمالي القيمة', 'Total value'), value: U.fmt.money(sum(rows, 'amount')) }] }),
    'variation-orders': () => ({ coll: 'variationOrders', icon: 'fa-solid fa-code-branch', title: L('أوامر التغيير', 'Variation orders'), addText: L('أمر تغيير جديد', 'New variation'), sort: { k: 'id', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('variationOrders', 'VO-'), status: 'draft', amount: 0 }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), ltr: true },
        { k: 'title', l: L('العنوان', 'Title'), req: true, col: 12 },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
        { k: 'contractId', l: L('العقد', 'Contract'), type: 'relation', options: contractsOpt },
        { k: 'amount', l: L('المبلغ (+ إضافة / − حذف)', 'Amount (+ add / − omit)'), type: 'money', req: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('draft', 'مسودة', 'Draft', 'mut'), o('submitted', 'مُقدّم', 'Submitted', 'warn'), o('approved', 'معتمد', 'Approved', 'ok'), o('rejected', 'مرفوض', 'Rejected', 'bad')] },
        { k: 'desc', l: L('الوصف', 'Description'), type: 'textarea', hideInList: true }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('draft', 'مسودة', 'Draft'), o('submitted', 'مُقدّم', 'Submitted'), o('approved', 'معتمد', 'Approved'), o('rejected', 'مرفوض', 'Rejected')] }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-code-branch', label: L('أوامر التغيير', 'Variations'), value: rows.length, dark: true }, { icon: 'fa-solid fa-circle-check', label: L('قيمة المعتمد', 'Approved value'), value: U.fmt.money(sum(rows.filter(r => r.status === 'approved'), 'amount')) }] }),
    subcontractors: () => ({ coll: 'subcontractors', icon: 'fa-solid fa-helmet-safety', title: L('مقاولو الباطن', 'Subcontractors'), addText: L('مقاول باطن جديد', 'New subcontractor'), sort: { k: 'name', dir: 'asc' }, defaults: () => ({ status: 'active', rating: 4 }),
      fields: [
        { k: 'name', l: L('الاسم', 'Name'), req: true, col: 12 },
        { k: 'trade', l: L('التخصص', 'Trade') },
        { k: 'contact', l: L('المسؤول', 'Contact') },
        { k: 'phone', l: L('الهاتف', 'Phone'), type: 'tel' },
        { k: 'email', l: L('البريد', 'Email'), type: 'email' },
        { k: 'rating', l: L('التقييم (1-5)', 'Rating (1-5)'), type: 'number' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.active }] }),
    'subcontract-agreements': () => ({ coll: 'subcontractAgreements', icon: 'fa-solid fa-file-signature', title: L('عقود الباطن', 'Subcontract agreements'), addText: L('عقد باطن جديد', 'New agreement'), sort: { k: 'id', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('subcontractAgreements', 'SC-'), status: 'draft', retention: 10, start: today() }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), ltr: true },
        { k: 'title', l: L('العنوان', 'Title'), req: true, col: 12 },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
        { k: 'subcontractorId', l: L('مقاول الباطن', 'Subcontractor'), type: 'relation', options: subOpt, req: true },
        { k: 'value', l: L('القيمة', 'Value'), type: 'money' },
        { k: 'retention', l: L('المحتجزات %', 'Retention %'), type: 'number' },
        { k: 'start', l: L('البداية', 'Start'), type: 'date' },
        { k: 'end', l: L('النهاية', 'End'), type: 'date' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.contract }
      ],
      filters: [{ k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }, { k: 'subcontractorId', l: L('مقاول الباطن', 'Subcontractor'), options: subOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-file-signature', label: L('عقود الباطن', 'Agreements'), value: rows.length, dark: true }, { icon: 'fa-solid fa-sack-dollar', label: L('إجمالي القيمة', 'Total value'), value: U.fmt.money(sum(rows, 'value')) }] }),
    'progress-certificates': () => ({ coll: 'progressCertificates', icon: 'fa-solid fa-file-circle-check', title: L('المستخلصات', 'Progress certificates'), addText: L('مستخلص جديد', 'New certificate'), sort: { k: 'id', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('progressCertificates', 'IPC-'), status: 'draft', retention: 10, gross: 0, advanceRecovery: 0 }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), ltr: true },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, req: true },
        { k: 'contractId', l: L('العقد', 'Contract'), type: 'relation', options: contractsOpt },
        { k: 'periodStart', l: L('من', 'Period from'), type: 'date' },
        { k: 'periodEnd', l: L('إلى', 'Period to'), type: 'date' },
        { k: 'gross', l: L('القيمة الإجمالية', 'Gross amount'), type: 'money', req: true },
        { k: 'retention', l: L('المحتجزات %', 'Retention %'), type: 'number' },
        { k: 'advanceRecovery', l: L('استرداد الدفعة المقدمة', 'Advance recovery'), type: 'money' },
        { k: 'net', l: L('الصافي المستحق', 'Net payable'), type: 'money', hideInForm: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('draft', 'مسودة', 'Draft', 'mut'), o('submitted', 'مُقدّم', 'Submitted', 'warn'), o('certified', 'معتمد', 'Certified', 'info'), o('paid', 'مدفوع', 'Paid', 'ok'), o('rejected', 'مرفوض', 'Rejected', 'bad')] }
      ],
      filters: [{ k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-file-circle-check', label: L('المستخلصات', 'Certificates'), value: rows.length, dark: true }, { icon: 'fa-solid fa-sack-dollar', label: L('صافي المعتمد', 'Certified net'), value: U.fmt.money(sum(rows.filter(r => ['certified', 'paid'].includes(r.status)), 'net')) }] }),
    warehouses: () => ({ coll: 'warehouses', icon: 'fa-solid fa-warehouse', title: L('المستودعات', 'Warehouses'), addText: L('مستودع جديد', 'New warehouse'), sort: { k: 'name', dir: 'asc' }, defaults: () => ({ status: 'active' }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), ltr: true },
        { k: 'name', l: L('الاسم', 'Name'), req: true, col: 12 },
        { k: 'location', l: L('الموقع', 'Location') },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ] }),
    developments: () => ({ coll: 'developments', icon: 'fa-solid fa-building', title: L('المشاريع العقارية', 'Developments'), addText: L('مشروع جديد', 'New development'), sort: { k: 'id', dir: 'desc' }, defaults: () => ({ type: 'residential', status: 'selling' }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), ltr: true },
        { k: 'name', l: L('الاسم', 'Name'), req: true, col: 12 },
        { k: 'nameAr', l: L('الاسم بالعربي', 'Arabic name'), hideInList: true },
        { k: 'location', l: L('الموقع', 'Location') },
        { k: 'type', l: L('النوع', 'Type'), type: 'status', options: [o('residential', 'سكني', 'Residential', 'info'), o('commercial', 'تجاري', 'Commercial', 'or'), o('mixed', 'مختلط', 'Mixed', 'nv')] },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('planning', 'تخطيط', 'Planning', 'mut'), o('under_construction', 'تحت الإنشاء', 'Under construction', 'warn'), o('selling', 'للبيع', 'Selling', 'ok'), o('completed', 'مكتمل', 'Completed', 'info')] },
        { k: 'handover', l: L('التسليم', 'Handover'), type: 'date' },
        { k: 'unitsCount', l: L('الوحدات', 'Units'), hideInForm: true },
        { k: 'availableCount', l: L('المتاح', 'Available'), hideInForm: true },
        { k: 'desc', l: L('الوصف', 'Description'), type: 'textarea', hideInList: true }
      ],
      kpis: rows => [{ icon: 'fa-solid fa-building', label: L('المشاريع', 'Developments'), value: rows.length, dark: true }, { icon: 'fa-solid fa-door-open', label: L('وحدات متاحة', 'Available units'), value: sum(rows, 'availableCount') }] }),
    units: () => ({ coll: 'units', icon: 'fa-solid fa-door-open', title: L('الوحدات', 'Units'), addText: L('وحدة جديدة', 'New unit'), sort: { k: 'code', dir: 'asc' }, defaults: () => ({ type: 'apartment', status: 'available', currency: 'SAR', price: 0 }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), req: true, ltr: true },
        { k: 'developmentId', l: L('المشروع', 'Development'), type: 'relation', options: devOpt },
        { k: 'name', l: L('الاسم', 'Name') },
        { k: 'type', l: L('النوع', 'Type'), type: 'status', options: [o('apartment', 'شقة', 'Apartment', 'info'), o('villa', 'فيلا', 'Villa', 'nv'), o('office', 'مكتب', 'Office', 'or'), o('shop', 'محل', 'Shop', 'warn'), o('land', 'أرض', 'Land', 'mut')] },
        { k: 'floor', l: L('الدور', 'Floor'), type: 'number' },
        { k: 'area', l: L('المساحة م²', 'Area sqm'), type: 'number' },
        { k: 'rooms', l: L('الغرف', 'Rooms'), type: 'number' },
        { k: 'bathrooms', l: L('الحمامات', 'Bathrooms'), type: 'number', hideInList: true },
        { k: 'price', l: L('السعر', 'Price'), type: 'money' },
        { k: 'currency', l: L('العملة', 'Currency'), ltr: true, hideInList: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('available', 'متاحة', 'Available', 'ok'), o('reserved', 'محجوزة', 'Reserved', 'warn'), o('sold', 'مباعة', 'Sold', 'info'), o('rented', 'مؤجرة', 'Rented', 'nv'), o('blocked', 'محظورة', 'Blocked', 'bad')] }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('available', 'متاحة', 'Available'), o('reserved', 'محجوزة', 'Reserved'), o('sold', 'مباعة', 'Sold'), o('rented', 'مؤجرة', 'Rented'), o('blocked', 'محظورة', 'Blocked')] }, { k: 'developmentId', l: L('المشروع', 'Development'), options: devOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-door-open', label: L('الوحدات', 'Units'), value: rows.length, dark: true }, { icon: 'fa-solid fa-circle-check', label: L('متاحة', 'Available'), value: rows.filter(r => r.status === 'available').length }, { icon: 'fa-solid fa-sack-dollar', label: L('قيمة المتاح', 'Available value'), value: U.fmt.money(sum(rows.filter(r => r.status === 'available'), 'price')) }] }),
    reservations: () => ({ coll: 'reservations', icon: 'fa-solid fa-bookmark', title: L('الحجوزات', 'Reservations'), addText: L('حجز جديد', 'New reservation'), sort: { k: 'id', dir: 'desc' }, defaults: () => ({ number: OPS.nextNo('reservations', 'RES-'), status: 'active', fee: 0, reservedAt: today(), expiresAt: addDays(today(), 14) }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), ltr: true },
        { k: 'unitId', l: L('الوحدة', 'Unit'), type: 'relation', options: unitOpt, req: true },
        { k: 'clientId', l: L('العميل', 'Client'), type: 'relation', options: clientsOpt },
        { k: 'leadId', l: L('عميل محتمل', 'Lead'), type: 'relation', options: leadOpt, hideInList: true },
        { k: 'brokerId', l: L('الوسيط', 'Broker'), type: 'relation', options: brokerOpt },
        { k: 'fee', l: L('رسوم الحجز', 'Reservation fee'), type: 'money' },
        { k: 'reservedAt', l: L('تاريخ الحجز', 'Reserved'), type: 'date' },
        { k: 'expiresAt', l: L('انتهاء الحجز', 'Expires'), type: 'date' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('active', 'نشط', 'Active', 'warn'), o('converted', 'تم البيع', 'Converted', 'ok'), o('cancelled', 'ملغي', 'Cancelled', 'bad'), o('expired', 'منتهي', 'Expired', 'mut')] }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('active', 'نشط', 'Active'), o('converted', 'تم البيع', 'Converted'), o('cancelled', 'ملغي', 'Cancelled'), o('expired', 'منتهي', 'Expired')] }],
      actions: [{ icon: 'fa-solid fa-file-signature', title: L('تحويل إلى بيع', 'Convert to sale'), show: r => r.status === 'active', run: async r => {
        if (!r.clientId) return U.alert(tr('يلزم عميل للتحويل', 'A client is required'), tr('اربط الحجز بعميل أولًا', 'Link the reservation to a client first'), 'warning');
        const unit = U.store.find('units', r.unitId) || {};
        const price = +unit.price || 0;
        const resp = await fetch(window.UPC_BOOT.base + 'erp/api/real-estate/reservations/' + r.id + '/convert', { method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': window.UPC_BOOT.csrf },
          body: JSON.stringify({ totalPrice: price, downPayment: Math.round(price * 0.2), installmentsCount: 12, installmentFrequency: 'monthly' }) });
        if (resp.ok) { U.toast(tr('تم إنشاء عقد البيع والأقساط', 'Sale contract + installments created')); setTimeout(() => location.reload(), 600); }
        else U.alert(tr('تعذّر التحويل', 'Conversion failed'), '', 'error');
      } }],
      kpis: rows => [{ icon: 'fa-solid fa-bookmark', label: L('حجوزات نشطة', 'Active reservations'), value: rows.filter(r => r.status === 'active').length, dark: true }, { icon: 'fa-solid fa-file-signature', label: L('تم تحويلها لبيع', 'Converted'), value: rows.filter(r => r.status === 'converted').length }] }),
    'sale-contracts': () => ({ coll: 'saleContracts', icon: 'fa-solid fa-file-signature', title: L('عقود البيع', 'Sale contracts'), addText: L('عقد بيع جديد', 'New sale'), sort: { k: 'id', dir: 'desc' }, defaults: () => ({ number: OPS.nextNo('saleContracts', 'SALE-'), status: 'active', contractDate: today(), installmentsCount: 12, installmentFrequency: 'monthly', currency: 'SAR' }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), ltr: true },
        { k: 'unitId', l: L('الوحدة', 'Unit'), type: 'relation', options: unitOpt, req: true },
        { k: 'clientId', l: L('المشتري', 'Buyer'), type: 'relation', options: clientsOpt, req: true },
        { k: 'brokerId', l: L('الوسيط', 'Broker'), type: 'relation', options: brokerOpt },
        { k: 'totalPrice', l: L('إجمالي السعر', 'Total price'), type: 'money', req: true },
        { k: 'downPayment', l: L('الدفعة الأولى', 'Down payment'), type: 'money' },
        { k: 'installmentsCount', l: L('عدد الأقساط', 'Installments'), type: 'number' },
        { k: 'installmentFrequency', l: L('الدورية', 'Frequency'), type: 'select', options: [o('monthly', 'شهري', 'Monthly'), o('quarterly', 'ربع سنوي', 'Quarterly')], badge: false, hideInList: true },
        { k: 'firstDueDate', l: L('أول استحقاق', 'First due'), type: 'date', hideInList: true },
        { k: 'contractDate', l: L('تاريخ العقد', 'Contract date'), type: 'date' },
        { k: 'paidTotal', l: L('المدفوع', 'Paid'), type: 'money', hideInForm: true },
        { k: 'remaining', l: L('المتبقي', 'Remaining'), type: 'money', hideInForm: true },
        { k: 'nextDueDate', l: L('الاستحقاق القادم', 'Next due'), type: 'date', hideInForm: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('active', 'نشط', 'Active', 'ok'), o('completed', 'مكتمل', 'Completed', 'info'), o('cancelled', 'ملغي', 'Cancelled', 'bad')] }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('active', 'نشط', 'Active'), o('completed', 'مكتمل', 'Completed'), o('cancelled', 'ملغي', 'Cancelled')] }],
      kpis: rows => [{ icon: 'fa-solid fa-file-signature', label: L('عقود البيع', 'Sales'), value: rows.length, dark: true }, { icon: 'fa-solid fa-sack-dollar', label: L('إجمالي المبيعات', 'Sales value'), value: U.fmt.money(sum(rows, 'totalPrice')) }, { icon: 'fa-solid fa-wallet', label: L('المتبقي للتحصيل', 'Remaining'), value: U.fmt.money(sum(rows, 'remaining')) }] }),
    installments: () => ({ coll: 'installmentSchedules', icon: 'fa-solid fa-calendar-days', title: L('الأقساط', 'Installments'), addText: L('قسط جديد', 'New installment'), sort: { k: 'dueDate', dir: 'asc' },
      fields: [
        { k: 'saleContractId', l: L('عقد البيع', 'Sale contract'), type: 'relation', options: saleOpt, req: true },
        { k: 'unitCode', l: L('الوحدة', 'Unit'), hideInForm: true, ltr: true },
        { k: 'sequence', l: L('رقم القسط', 'Seq.'), type: 'number' },
        { k: 'dueDate', l: L('الاستحقاق', 'Due date'), type: 'date', req: true },
        { k: 'amount', l: L('المبلغ', 'Amount'), type: 'money', req: true },
        { k: 'paidAmount', l: L('المدفوع منه', 'Paid'), type: 'money', hideInForm: true },
        { k: 'remaining', l: L('المتبقي', 'Remaining'), type: 'money', hideInForm: true },
        { k: 'displayStatus', l: L('الحالة', 'Status'), hideInForm: true, type: 'status', options: [o('pending', 'قادم', 'Pending', 'mut'), o('partial', 'جزئي', 'Partial', 'warn'), o('paid', 'مدفوع', 'Paid', 'ok'), o('overdue', 'متأخر', 'Overdue', 'bad')] }
      ],
      filters: [{ k: 'displayStatus', l: L('الحالة', 'Status'), options: [o('pending', 'قادم', 'Pending'), o('partial', 'جزئي', 'Partial'), o('paid', 'مدفوع', 'Paid'), o('overdue', 'متأخر', 'Overdue')] }],
      kpis: rows => [{ icon: 'fa-solid fa-calendar-days', label: L('الأقساط', 'Installments'), value: rows.length, dark: true }, { icon: 'fa-solid fa-triangle-exclamation', label: L('متأخر', 'Overdue'), value: U.fmt.money(sum(rows.filter(r => r.displayStatus === 'overdue'), 'remaining')) }] }),
    brokers: () => ({ coll: 'brokers', icon: 'fa-solid fa-user-tie', title: L('الوسطاء', 'Brokers'), addText: L('وسيط جديد', 'New broker'), sort: { k: 'name', dir: 'asc' }, defaults: () => ({ status: 'active', commissionType: 'percent', commissionPercent: 2.5 }),
      fields: [
        { k: 'name', l: L('الاسم', 'Name'), req: true, col: 12 },
        { k: 'company', l: L('الشركة', 'Company') },
        { k: 'phone', l: L('الهاتف', 'Phone'), type: 'tel' },
        { k: 'email', l: L('البريد', 'Email'), type: 'email' },
        { k: 'commissionType', l: L('نوع العمولة', 'Commission type'), type: 'select', options: [o('percent', 'نسبة %', 'Percent %'), o('flat', 'مبلغ ثابت', 'Flat amount')], badge: false },
        { k: 'commissionPercent', l: L('النسبة %', 'Percent %'), type: 'number' },
        { k: 'commissionFlat', l: L('المبلغ الثابت', 'Flat amount'), type: 'money' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ] }),
    commissions: () => ({ coll: 'commissions', icon: 'fa-solid fa-percent', title: L('العمولات', 'Commissions'), addText: L('عمولة جديدة', 'New commission'), sort: { k: 'id', dir: 'desc' }, defaults: () => ({ status: 'pending', currency: 'SAR' }),
      fields: [
        { k: 'brokerId', l: L('الوسيط', 'Broker'), type: 'relation', options: brokerOpt, req: true },
        { k: 'saleContractId', l: L('عقد البيع', 'Sale contract'), type: 'relation', options: saleOpt },
        { k: 'amount', l: L('المبلغ', 'Amount'), type: 'money', req: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('pending', 'قيد الانتظار', 'Pending', 'warn'), o('approved', 'معتمدة', 'Approved', 'info'), o('paid', 'مدفوعة', 'Paid', 'ok')] },
        { k: 'paidAt', l: L('تاريخ الدفع', 'Paid at'), type: 'date' }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('pending', 'قيد الانتظار', 'Pending'), o('approved', 'معتمدة', 'Approved'), o('paid', 'مدفوعة', 'Paid')] }],
      actions: [{ icon: 'fa-solid fa-money-check-dollar', title: L('تعليم كمدفوعة', 'Mark paid'), show: r => r.status !== 'paid', run: r => { U.store.update('commissions', r.id, { status: 'paid' }); } }],
      kpis: rows => [{ icon: 'fa-solid fa-percent', label: L('عمولات مستحقة', 'Payable'), value: U.fmt.money(sum(rows.filter(r => r.status !== 'paid'), 'amount')), dark: true }] }),
    leases: () => ({ coll: 'leases', icon: 'fa-solid fa-key', title: L('عقود الإيجار', 'Leases'), addText: L('عقد إيجار جديد', 'New lease'), sort: { k: 'id', dir: 'desc' }, defaults: () => ({ number: OPS.nextNo('leases', 'LEASE-'), status: 'active', frequency: 'monthly', start: today(), currency: 'SAR' }),
      fields: [
        { k: 'number', l: L('الرقم', 'Number'), ltr: true },
        { k: 'unitId', l: L('الوحدة', 'Unit'), type: 'relation', options: unitOpt, req: true },
        { k: 'clientId', l: L('المستأجر', 'Tenant'), type: 'relation', options: clientsOpt, req: true },
        { k: 'start', l: L('البداية', 'Start'), type: 'date' },
        { k: 'end', l: L('النهاية', 'End'), type: 'date' },
        { k: 'rent', l: L('الإيجار', 'Rent'), type: 'money', req: true },
        { k: 'frequency', l: L('الدورية', 'Frequency'), type: 'select', options: [o('monthly', 'شهري', 'Monthly'), o('quarterly', 'ربع سنوي', 'Quarterly'), o('yearly', 'سنوي', 'Yearly')], badge: false },
        { k: 'deposit', l: L('التأمين', 'Deposit'), type: 'money' },
        { k: 'nextDueDate', l: L('الاستحقاق القادم', 'Next due'), type: 'date', hideInForm: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('active', 'نشط', 'Active', 'ok'), o('ended', 'منتهي', 'Ended', 'mut'), o('cancelled', 'ملغي', 'Cancelled', 'bad')] }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('active', 'نشط', 'Active'), o('ended', 'منتهي', 'Ended'), o('cancelled', 'ملغي', 'Cancelled')] }],
      kpis: rows => [{ icon: 'fa-solid fa-key', label: L('إيجارات نشطة', 'Active leases'), value: rows.filter(r => r.status === 'active').length, dark: true }] }),
    'employee-skills': () => ({ coll: 'employeeSkills', icon: 'fa-solid fa-certificate', title: L('المهارات والشهادات', 'Skills & certifications'), addText: L('شهادة جديدة', 'New certification'), sort: { k: 'expiresOn', dir: 'asc' }, defaults: () => ({ status: 'active', level: 'intermediate' }),
      fields: [
        { k: 'employeeId', l: L('الموظف', 'Employee'), type: 'relation', options: empOpt, req: true },
        { k: 'skill', l: L('المهارة / الشهادة', 'Skill / certification'), req: true },
        { k: 'level', l: L('المستوى', 'Level'), type: 'status', options: [o('beginner', 'مبتدئ', 'Beginner', 'mut'), o('intermediate', 'متوسط', 'Intermediate', 'info'), o('advanced', 'متقدم', 'Advanced', 'ok'), o('expert', 'خبير', 'Expert', 'nv')] },
        { k: 'certNumber', l: L('رقم الشهادة', 'Certificate no.'), ltr: true },
        { k: 'issuedOn', l: L('تاريخ الإصدار', 'Issued'), type: 'date' },
        { k: 'expiresOn', l: L('تاريخ الانتهاء', 'Expires'), type: 'date' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ],
      filters: [{ k: 'level', l: L('المستوى', 'Level'), options: [o('beginner', 'مبتدئ', 'Beginner'), o('intermediate', 'متوسط', 'Intermediate'), o('advanced', 'متقدم', 'Advanced'), o('expert', 'خبير', 'Expert')] }],
      kpis: rows => [{ icon: 'fa-solid fa-certificate', label: L('شهادات', 'Certifications'), value: rows.length, dark: true }, { icon: 'fa-solid fa-triangle-exclamation', label: L('تنتهي خلال 60 يومًا', 'Expiring ≤60d'), value: rows.filter(r => r.expiringSoon).length }] }),
    crews: () => ({ coll: 'crews', icon: 'fa-solid fa-people-group', title: L('فرق العمل', 'Crews'), addText: L('فريق جديد', 'New crew'), sort: { k: 'code', dir: 'asc' }, defaults: () => ({ status: 'active' }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), req: true, ltr: true },
        { k: 'name', l: L('اسم الفريق', 'Crew name'), req: true },
        { k: 'leaderEmployeeId', l: L('قائد الفريق', 'Crew leader'), type: 'relation', options: empOpt },
        { k: 'projectId', l: L('المشروع / الموقع', 'Project / site'), type: 'relation', options: jobsOpt },
        { k: 'trade', l: L('المهنة', 'Trade') },
        { k: 'membersCount', l: L('الأعضاء', 'Members'), hideInForm: true },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ],
      kpis: rows => [{ icon: 'fa-solid fa-people-group', label: L('فرق نشطة', 'Active crews'), value: rows.filter(r => r.status === 'active').length, dark: true }] }),
    'crew-members': () => ({ coll: 'crewMembers', icon: 'fa-solid fa-user-group', title: L('أعضاء الفرق', 'Crew members'), addText: L('عضو جديد', 'New member'), sort: { k: 'id', dir: 'desc' },
      fields: [
        { k: 'crewId', l: L('الفريق', 'Crew'), type: 'relation', options: crewOpt, req: true },
        { k: 'employeeId', l: L('الموظف', 'Employee'), type: 'relation', options: empOpt, req: true },
        { k: 'role', l: L('الدور في الفريق', 'Role in crew') }
      ] }),
    assignments: () => ({ coll: 'employeeAssignments', icon: 'fa-solid fa-location-dot', title: L('إسناد المواقع', 'Site assignments'), addText: L('إسناد جديد', 'New assignment'), sort: { k: 'startsOn', dir: 'desc' }, defaults: () => ({ status: 'active', startsOn: today() }),
      fields: [
        { k: 'employeeId', l: L('الموظف', 'Employee'), type: 'relation', options: empOpt, req: true },
        { k: 'projectId', l: L('المشروع / الموقع', 'Project / site'), type: 'relation', options: jobsOpt },
        { k: 'crewId', l: L('الفريق', 'Crew'), type: 'relation', options: crewOpt },
        { k: 'shiftId', l: L('الوردية', 'Shift'), type: 'relation', options: shiftOpt },
        { k: 'roleOnSite', l: L('الدور في الموقع', 'Role on site') },
        { k: 'startsOn', l: L('من', 'From'), type: 'date', req: true },
        { k: 'endsOn', l: L('إلى', 'To'), type: 'date' },
        { k: 'isCurrent', l: L('حالي؟', 'Current?'), hideInForm: true, render: r => r.isCurrent ? '<span class="bdg ok">' + tr('حالي', 'Current') + '</span>' : '—' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: [o('active', 'نشط', 'Active', 'ok'), o('completed', 'مكتمل', 'Completed', 'mut'), o('cancelled', 'ملغي', 'Cancelled', 'bad')] }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: [o('active', 'نشط', 'Active'), o('completed', 'مكتمل', 'Completed'), o('cancelled', 'ملغي', 'Cancelled')] }],
      kpis: rows => [{ icon: 'fa-solid fa-location-dot', label: L('إسنادات حالية', 'Current assignments'), value: rows.filter(r => r.isCurrent).length, dark: true }] }),
    shifts: () => ({ coll: 'shifts', icon: 'fa-solid fa-clock', title: L('الورديات', 'Shifts'), addText: L('وردية جديدة', 'New shift'), sort: { k: 'code', dir: 'asc' }, defaults: () => ({ status: 'active', startsAt: '07:00', endsAt: '15:00', graceMinutes: 10, overtimeMultiplier: 1.5 }),
      fields: [
        { k: 'code', l: L('الكود', 'Code'), req: true, ltr: true },
        { k: 'name', l: L('اسم الوردية', 'Shift name'), req: true },
        { k: 'startsAt', l: L('البداية', 'Starts'), ltr: true },
        { k: 'endsAt', l: L('النهاية', 'Ends'), ltr: true },
        { k: 'graceMinutes', l: L('دقائق السماح', 'Grace minutes'), type: 'number' },
        { k: 'overtimeAfterMinutes', l: L('إضافي بعد (دقيقة)', 'Overtime after (min)'), type: 'number' },
        { k: 'overtimeMultiplier', l: L('معامل الإضافي', 'Overtime multiplier'), type: 'number' },
        { k: 'isNight', l: L('ليلية؟', 'Night?'), hideInForm: true, render: r => r.isNight ? '<span class="bdg nv">' + tr('ليلية', 'Night') + '</span>' : '—' },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.active }
      ] }),
    custody: () => ({ coll: 'custodyRecords', icon: 'fa-solid fa-toolbox', title: L('عهد الأدوات وPPE', 'Tool & PPE custody'), addText: L('عهدة جديدة', 'New custody'), sort: { k: 'dueOn', dir: 'asc' }, defaults: () => ({ status: 'issued', itemType: 'tool', quantity: 1, issuedOn: today() }),
      fields: [
        { k: 'employeeId', l: L('الموظف', 'Employee'), type: 'relation', options: empOpt, req: true },
        { k: 'itemName', l: L('الصنف', 'Item'), req: true },
        { k: 'itemType', l: L('النوع', 'Type'), type: 'status', options: [o('tool', 'أداة', 'Tool', 'info'), o('ppe', 'مهمات وقاية PPE', 'PPE', 'warn'), o('equipment', 'معدة', 'Equipment', 'nv')] },
        { k: 'equipmentId', l: L('المعدة المرتبطة', 'Linked equipment'), type: 'relation', options: equipOpt, hideInList: true },
        { k: 'quantity', l: L('الكمية', 'Qty'), type: 'number' },
        { k: 'issuedOn', l: L('تاريخ الصرف', 'Issued'), type: 'date' },
        { k: 'dueOn', l: L('الاستحقاق / الاستبدال', 'Due / replacement'), type: 'date' },
        { k: 'returnedOn', l: L('تاريخ الإرجاع', 'Returned'), type: 'date' },
        { k: 'conditionOut', l: L('الحالة عند الصرف', 'Condition out'), hideInList: true },
        { k: 'conditionIn', l: L('الحالة عند الإرجاع', 'Condition in'), hideInList: true },
        { k: 'signatureNote', l: L('ملاحظة التوقيع', 'Signature note'), hideInList: true },
        { k: 'displayStatus', l: L('الحالة', 'Status'), hideInForm: true, type: 'status', options: [o('issued', 'مصروفة', 'Issued', 'info'), o('overdue', 'متأخرة', 'Overdue', 'bad'), o('returned', 'مُرجعة', 'Returned', 'ok'), o('lost', 'مفقودة', 'Lost', 'bad'), o('damaged', 'تالفة', 'Damaged', 'warn')] },
        { k: 'status', l: L('حالة السجل', 'Record status'), type: 'status', hideInList: true, options: [o('issued', 'مصروفة', 'Issued', 'info'), o('returned', 'مُرجعة', 'Returned', 'ok'), o('lost', 'مفقودة', 'Lost', 'bad'), o('damaged', 'تالفة', 'Damaged', 'warn')] }
      ],
      filters: [{ k: 'itemType', l: L('النوع', 'Type'), options: [o('tool', 'أداة', 'Tool'), o('ppe', 'PPE', 'PPE'), o('equipment', 'معدة', 'Equipment')] }, { k: 'displayStatus', l: L('الحالة', 'Status'), options: [o('issued', 'مصروفة', 'Issued'), o('overdue', 'متأخرة', 'Overdue'), o('returned', 'مُرجعة', 'Returned')] }],
      kpis: rows => [{ icon: 'fa-solid fa-toolbox', label: L('عهد مصروفة', 'Issued'), value: rows.filter(r => r.status === 'issued').length, dark: true }, { icon: 'fa-solid fa-triangle-exclamation', label: L('متأخرة', 'Overdue'), value: rows.filter(r => r.overdue).length }] }),
    audit: () => ({ coll: 'auditLog', icon: 'fa-solid fa-clock-rotate-left', title: L('سجل النشاط', 'Activity log'), sub: L('كل عمليات الإضافة والتعديل والحذف داخل النظام (آخر 300 عملية).', 'Every create / update / delete in the system (last 300).'), create: false, edit: false, del: false, sort: { k: 'at', dir: 'desc' }, pageSize: 50,
      headActions: `<button class="bt dg" id="clearAudit"><i class="fa-solid fa-broom"></i><span>${tr('مسح السجل', 'Clear log')}</span></button>`,
      fields: [
        { k: 'at', l: L('الوقت', 'Time'), render: r => `<span class="text-nowrap">${U.fmt.dateTime(r.at)}</span>` },
        { k: 'user', l: L('المستخدم', 'User') },
        { k: 'action', l: L('العملية', 'Action'), type: 'status', options: [o('create', 'إضافة', 'Create', 'ok'), o('update', 'تعديل', 'Update', 'info'), o('delete', 'حذف', 'Delete', 'bad')] },
        { k: 'coll', l: L('الجدول', 'Collection'), render: r => `<span class="tag en">${e(r.coll)}</span>` },
        { k: 'label', l: L('السجل', 'Record') }
      ],
      filters: [{ k: 'action', l: L('العملية', 'Action'), options: [o('create', 'إضافة', 'Create'), o('update', 'تعديل', 'Update'), o('delete', 'حذف', 'Delete')] }, { k: 'coll', l: L('الجدول', 'Collection'), options: () => [...new Set(U.store.all('auditLog').map(a => a.coll))].map(x => ({ v: x, l: { ar: x, en: x } })) }],
      afterRender: () => { const b = U.qs('#clearAudit'); if (b && !b.dataset.b) { b.dataset.b = 1; b.addEventListener('click', async () => { if (await U.confirm(tr('مسح سجل النشاط؟', 'Clear the activity log?'))) { U.store.set('auditLog', []); location.reload(); } }); } } })
  };
  OPS.movesHTML = () => { const m = U.store.all('stockMoves').slice(0, 8); return m.length ? `<ul class="list-x">${m.map(x => `<li><span class="li-ic"><i class="fa-solid ${x.type === 'in' ? 'fa-arrow-down' : 'fa-arrow-up'}"></i></span><div class="li-b"><b>${e(x.name)} — ${x.type === 'in' ? '+' : '−'}${x.qty}</b><small>${U.fmt.date(x.date)} · ${e(x.by || '')}${x.jobId ? ' · ' + e(jobName(x.jobId)) : ''}${x.note ? ' · ' + e(x.note) : ''}</small></div></li>`).join('')}</ul>` : A.empty(tr('لا توجد حركات بعد — استخدم زر "حركة مخزون" في أي صنف.', 'No movements yet — use "Stock in / out" on any item.'), 'fa-solid fa-right-left'); };

  /** Generic resource page from CFG */
  OPS.page = name => A.resource(CFG[name]());

  /* ======================================================== PROJECTS (jobs) */
  OPS.jobFields = () => [
    { k: 'code', l: L('الكود', 'Code'), req: true, ltr: true },
    { k: 'title', l: L('اسم المشروع', 'Project name'), type: 'bi', req: true },
    { k: 'clientId', l: L('العميل (حساب بوابة)', 'Client (portal account)'), type: 'relation', options: clientsOpt },
    { k: 'clientName', l: L('اسم العميل (إن لم يكن له حساب)', 'Client name (if no account)') },
    { k: 'location', l: L('الموقع', 'Location'), type: 'bi' },
    { k: 'scope', l: L('نطاق العمل', 'Scope of work'), type: 'bi' },
    { k: 'value', l: L('قيمة العقد', 'Contract value'), type: 'money' },
    { k: 'cost', l: L('التكلفة الفعلية', 'Actual cost'), type: 'money' },
    { k: 'progress', l: L('نسبة الإنجاز', 'Progress'), type: 'progress' },
    { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.job, req: true, def: 'planning' },
    { k: 'start', l: L('تاريخ البدء', 'Start'), type: 'date' },
    { k: 'end', l: L('تاريخ التسليم', 'Handover'), type: 'date' },
    { k: 'manager', l: L('مدير المشروع', 'Project manager'), type: 'relation', options: usersOpt },
    { k: 'engineer', l: L('مهندس الموقع', 'Site engineer'), type: 'relation', options: usersOpt },
    { k: 'sitePortfolioId', l: L('المشروع المرتبط على الموقع', 'Linked website project'), type: 'relation', options: portfolioOpt, help: L('لعرض صور ووصف المشروع العام', 'Shows the public project page & photos') },
    { k: 'cover', l: L('صورة الغلاف', 'Cover image'), type: 'image' }
  ];
  const jobClient = j => j.clientId ? A.clientName(j.clientId) : (j.clientName || '—');
  OPS.projects = () => {
    let mode = (() => { try { return localStorage.getItem('upc.jobsView') || 'cards'; } catch (x) { return 'cards'; } })();
    const fields = OPS.jobFields().map(f => {
      if (f.k === 'title') return Object.assign({}, f, { render: r => `<div class="cell-main"><img class="thumb" src="${e(U.url(r.cover || ''))}" alt=""><div><a class="tt" href="project?id=${e(r.id)}">${e(t(r.title))}</a><small class="en">${e(r.code)}</small></div></div>` });
      if (['code', 'scope', 'cost', 'engineer', 'sitePortfolioId', 'cover', 'clientName', 'start'].includes(f.k)) return Object.assign({}, f, { hideInList: true });
      if (f.k === 'clientId') return Object.assign({}, f, { render: r => e(jobClient(r)) });
      return f;
    });
    const r = A.resource({ coll: 'jobs', icon: 'fa-solid fa-diagram-project', title: L('المشاريع', 'Projects'), sub: L('المشاريع التشغيلية — التقدم والمراحل والتحديثات تظهر للعميل في البوابة.', 'Operational projects — progress, milestones and updates are visible to the client in the portal.'), addText: L('مشروع جديد', 'New project'),
      fields, sort: { k: 'start', dir: 'desc' }, search: ['code', 'title', 'clientName', 'location'],
      defaults: () => ({ code: OPS.nextNo('jobs', 'UPC-' + String(new Date().getFullYear()).slice(2) + '-'), status: 'planning', progress: 0, start: today(), milestones: [], updates: [] }),
      rowLink: x => 'project?id=' + x.id,
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.job }, { k: 'clientId', l: L('العميل', 'Client'), options: clientsOpt }, { k: 'manager', l: L('المدير', 'Manager'), options: usersOpt }],
      headActions: `<div class="seg" id="jobsView"><button data-v="cards" class="${mode === 'cards' ? 'on' : ''}"><i class="fa-solid fa-grip"></i></button><button data-v="table" class="${mode === 'table' ? 'on' : ''}"><i class="fa-solid fa-table-list"></i></button></div>`,
      kpis: rows => { const act = rows.filter(x => x.status === 'active'); const late = act.filter(x => x.end && x.end < today()); return [
        { icon: 'fa-solid fa-diagram-project', label: L('قيد التنفيذ', 'In progress'), value: act.length, dark: true, sub: rows.length + ' ' + tr('إجمالي', 'total') },
        { icon: 'fa-solid fa-sack-dollar', label: L('قيمة المشاريع الجارية', 'Active contract value'), value: U.fmt.money(sum(act, 'value')) },
        { icon: 'fa-solid fa-gauge', label: L('متوسط الإنجاز', 'Average progress'), value: (act.length ? Math.round(sum(act, 'progress') / act.length) : 0) + '%' },
        { icon: 'fa-solid fa-clock', label: L('متأخرة عن التسليم', 'Past handover date'), value: late.length, sub: late.length ? `<span class="down">${tr('تحتاج مراجعة', 'needs review')}</span>` : '' }]; },
      after: `<div id="jobCards" class="mt-0"></div>`,
      afterRender: rows => {
        const cards = U.qs('#jobCards'), table = U.qs('#rsTable'), pager = U.qs('#rsPager');
        const seg = U.qs('#jobsView'); if (seg && !seg.dataset.b) { seg.dataset.b = 1; seg.addEventListener('click', ev => { const b = ev.target.closest('[data-v]'); if (!b) return; mode = b.dataset.v; try { localStorage.setItem('upc.jobsView', mode); } catch (x) {} U.qsa('button', seg).forEach(x => x.classList.toggle('on', x === b)); r.draw(); }); }
        const cardMode = mode === 'cards';
        table.style.display = cardMode ? 'none' : ''; pager.style.display = cardMode ? 'none' : '';
        cards.innerHTML = cardMode ? (rows.length ? `<div class="job-grid">${rows.map(j => OPS.jobCard(j)).join('')}</div>` : '') : '';
      } });
  };
  OPS.jobCard = j => {
    const st = A.OPT.job.find(x => x.v === j.status) || {};
    return `<a class="job-card" href="project?id=${e(j.id)}">
      <div class="jc-media"><img src="${e(U.url(j.cover || 'assets/img/brand/og-image.jpg'))}" alt="" loading="lazy"><span class="bd ${st.c || 'mut'}">${e(t(st.l) || j.status)}</span></div>
      <div class="jc-b"><small class="en">${e(j.code)}</small><b>${e(t(j.title))}</b><span class="muted"><i class="fa-solid fa-location-dot"></i> ${e(t(j.location))} · ${e(jobClient(j))}</span>
        ${A.progress(j.progress)}
        <div class="jc-f"><span><i class="fa-regular fa-calendar"></i> ${U.fmt.date(j.end)}</span><span class="num">${j.value ? U.fmt.money(j.value) : '—'}</span></div></div></a>`;
  };

  /* ======================================================== PROJECT WORKSPACE */
  OPS.project = () => {
    const root = U.qs('#appContent'); const id = U.param('id');
    const j = U.store.find('jobs', id);
    if (!j) { root.innerHTML = A.head({ icon: 'fa-solid fa-diagram-project', title: L('المشروع غير موجود', 'Project not found') }) + `<div class="pn">${A.empty(tr('لم يتم العثور على المشروع', 'Project not found'))}<div class="text-center pb-4"><a class="bt" href="projects">${tr('كل المشاريع', 'All projects')}</a></div></div>`; return; }
    const tab = OPS._tab || 'overview';
    const TABS = [['overview', 'fa-solid fa-gauge', 'نظرة عامة', 'Overview'], ['milestones', 'fa-solid fa-flag-checkered', 'المراحل', 'Milestones'], ['updates', 'fa-solid fa-camera', 'تحديثات العميل', 'Client updates'], ['tasks', 'fa-solid fa-list-check', 'المهام', 'Tasks'], ['daily', 'fa-solid fa-clipboard', 'التقارير اليومية', 'Daily reports'], ['rfi', 'fa-solid fa-circle-question', 'RFI', 'RFIs'], ['submittals', 'fa-solid fa-file-arrow-up', 'العروض الفنية', 'Submittals'], ['documents', 'fa-solid fa-folder-open', 'المستندات', 'Documents'], ['invoices', 'fa-solid fa-file-invoice-dollar', 'الفواتير', 'Invoices'], ['team', 'fa-solid fa-people-group', 'الفريق', 'Team']];
    const st = A.OPT.job.find(x => x.v === j.status) || {};
    root.innerHTML = A.head({ icon: 'fa-solid fa-diagram-project', title: j.title, sub: { ar: (j.code || '') + ' · ' + t(j.location, 'ar') + ' · ' + jobClient(j), en: (j.code || '') + ' · ' + t(j.location, 'en') + ' · ' + jobClient(j) },
      crumbs: [{ label: tr('المشاريع', 'Projects'), href: 'projects' }, { label: j.code }],
      actions: `<span class="bd ${st.c || 'mut'}" style="align-self:center">${e(t(st.l) || '')}</span>${j.clientId ? `<button class="bt gh" id="asClient"><i class="fa-solid fa-eye"></i><span>${tr('معاينة كما يراه العميل', 'Preview as client')}</span></button>` : ''}<button class="bt or" id="editJob"><i class="fa-solid fa-pen"></i><span>${tr('تعديل المشروع', 'Edit project')}</span></button>` }) +
      `<div class="tabs-line" role="tablist">${TABS.map(x => `<button data-tab="${x[0]}" class="${x[0] === tab ? 'on' : ''}"><i class="${x[1]} me-1"></i> ${tr(x[2], x[3])}${OPS.tabCount(x[0], j)}</button>`).join('')}</div><div id="tabBody"></div>`;
    U.qsa('[data-tab]').forEach(b => b.addEventListener('click', () => { OPS._tab = b.dataset.tab; OPS.project(); }));
    U.qs('#editJob').addEventListener('click', async () => { const v = await A.formModal({ title: tr('تعديل المشروع', 'Edit project'), icon: 'fa-solid fa-diagram-project', fields: OPS.jobFields(), record: j, size: 'xl' }); if (v) { U.store.update('jobs', j.id, v); U.toast(tr('تم الحفظ', 'Saved')); OPS.project(); } });
    const ac = U.qs('#asClient'); ac && ac.addEventListener('click', () => { const c = U.store.find('clients', j.clientId) || {}; if (!c.portal) return U.toast(tr('هذا العميل لا يملك دخولاً للبوابة', 'This client has no portal access'), 'warning'); U.reauthForm('erp/impersonate/' + c.id, 'IMPERSONATE', { to: 'project?id=' + j.id }); });
    const body = U.qs('#tabBody');
    const fn = OPS.tabs[tab]; fn && fn(body, j);
  };
  OPS.tabCount = (k, j) => { const c = { tasks: 'tasks', daily: 'dailyReports', rfi: 'rfis', submittals: 'submittals', documents: 'documents', invoices: 'invoices' }[k]; let n = c ? U.store.where(c, x => String(x.jobId) === String(j.id)).length : (k === 'milestones' ? (j.milestones || []).length : k === 'updates' ? (j.updates || []).length : 0); return n ? ` <span class="tag num">${n}</span>` : ''; };

  /** mini table for a collection filtered by job, with add/edit/delete */
  OPS.mini = (body, j, { coll, fields, cols, addText, defaults, onSave, title, icon }) => {
    const rows = U.store.where(coll, x => String(x.jobId) === String(j.id));
    const show = fields.filter(f => cols.includes(f.k));
    body.innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="${icon}"></i>${e(t(title))} <span class="tag num">${rows.length}</span></h3><button class="bt sm or" data-add><i class="fa-solid fa-plus"></i>${e(t(addText))}</button></div>
      ${rows.length ? `<div class="tw"><table class="tbl"><thead><tr>${show.map(f => `<th>${e(t(f.l))}</th>`).join('')}<th class="act"></th></tr></thead><tbody>${rows.map(r => `<tr>${show.map(f => `<td>${A.cell(f, r)}</td>`).join('')}<td class="act"><button class="ia" data-ed="${e(r.id)}"><i class="fa-solid fa-pen"></i></button><button class="ia del" data-rm="${e(r.id)}"><i class="fa-regular fa-trash-can"></i></button></td></tr>`).join('')}</tbody></table></div>` : A.empty(tr('لا توجد سجلات لهذا المشروع', 'Nothing for this project yet'), icon)}</div>`;
    const ed = async rec => { const isNew = !rec; const base = isNew ? Object.assign({}, defaults ? defaults() : {}, { jobId: j.id }) : rec; const v = await A.formModal({ title: (isNew ? t(addText) : tr('تعديل', 'Edit')), icon, fields, record: base }); if (!v) return; const s = isNew ? U.store.insert(coll, v) : U.store.update(coll, rec.id, v); onSave && onSave(s, isNew); U.toast(tr('تم الحفظ', 'Saved')); OPS.project(); };
    U.qs('[data-add]', body).addEventListener('click', () => ed(null));
    U.qsa('[data-ed]', body).forEach(b => b.addEventListener('click', () => ed(U.store.find(coll, b.dataset.ed))));
    U.qsa('[data-rm]', body).forEach(b => b.addEventListener('click', async () => { if (await U.confirm(tr('تأكيد الحذف', 'Confirm delete'))) { U.store.remove(coll, b.dataset.rm); OPS.project(); } }));
  };
  const fieldsDefaults = fields => () => { const o2 = {}; fields.forEach(f => { if (f.def !== undefined) o2[f.k] = typeof f.def === 'function' ? f.def() : f.def; }); return o2; };

  OPS.tabs = {
    overview(body, j) {
      const inv = U.store.where('invoices', i => String(i.jobId) === String(j.id));
      const exp = U.store.where('expenses', x => String(x.jobId) === String(j.id) && x.status !== 'rejected');
      const po = U.store.where('purchaseOrders', x => String(x.jobId) === String(j.id) && x.status !== 'cancelled');
      const value = +j.value || 0, cost = +j.cost || 0, margin = value - cost;
      const ms = j.milestones || [], msDone = ms.filter(m => m.done).length;
      const daysLeft = j.end ? daysBetween(today(), j.end) : null;
      const c = U.store.find('clients', j.clientId);
      body.innerHTML = `<div class="grid-2"><div class="gap-y">
        <div class="pn"><div class="pn-b"><div class="ov-hero">
          <div class="arch-img ov-cover"><img src="${e(U.url(j.cover || 'assets/img/brand/og-image.jpg'))}" alt=""></div>
          <div class="flex-grow-1"><dl class="dl">
            <dt>${tr('الكود', 'Code')}</dt><dd class="en">${e(j.code)}</dd>
            <dt>${tr('العميل', 'Client')}</dt><dd>${e(jobClient(j))}</dd>
            <dt>${tr('الموقع', 'Location')}</dt><dd>${e(t(j.location))}</dd>
            <dt>${tr('نطاق العمل', 'Scope')}</dt><dd>${e(t(j.scope))}</dd>
            <dt>${tr('المدة', 'Duration')}</dt><dd>${U.fmt.date(j.start)} — ${U.fmt.date(j.end)}${daysLeft !== null && j.status === 'active' ? ` <span class="bd ${daysLeft < 0 ? 'bad' : daysLeft < 15 ? 'warn' : 'info'} plain">${daysLeft < 0 ? tr('متأخر ', 'late ') + (-daysLeft) + tr(' يوم', ' d') : daysLeft + tr(' يوم متبقٍ', ' days left')}</span>` : ''}</dd>
            <dt>${tr('مدير المشروع', 'Manager')}</dt><dd>${e(A.userName(j.manager))}</dd>
            <dt>${tr('مهندس الموقع', 'Engineer')}</dt><dd>${e(A.userName(j.engineer))}</dd>
            ${j.sitePortfolioId ? `<dt>${tr('على الموقع', 'On website')}</dt><dd><a href="../project?id=${e(j.sitePortfolioId)}" target="_blank">${e(A.relLabel('projects', j.sitePortfolioId, p => t(p.title)))} <i class="fa-solid fa-arrow-up-right-from-square"></i></a></dd>` : ''}
          </dl></div>
          <div class="text-center">${A.ring(j.progress, 130)}<div class="muted mt-2" style="font-size:.8rem">${tr('نسبة الإنجاز', 'Progress')}</div></div>
        </div></div></div>
        <div class="kpis compact mb-0">
          <div class="kpi dark"><span class="k-ic"><i class="fa-solid fa-sack-dollar"></i></span><div><div class="k-lbl">${tr('قيمة العقد', 'Contract value')}</div><div class="k-val">${value ? U.fmt.money(value) : '—'}</div></div></div>
          <div class="kpi"><span class="k-ic"><i class="fa-solid fa-coins"></i></span><div><div class="k-lbl">${tr('التكلفة', 'Cost')}</div><div class="k-val">${cost ? U.fmt.money(cost) : '—'}</div><div class="k-sub">${tr('مصروفات', 'Expenses')} ${U.fmt.money(sum(exp, 'amount'))} · PO ${U.fmt.money(sum(po, 'amount'))}</div></div></div>
          <div class="kpi"><span class="k-ic"><i class="fa-solid fa-chart-line"></i></span><div><div class="k-lbl">${tr('هامش الربح', 'Margin')}</div><div class="k-val">${value ? U.fmt.money(margin) : '—'}</div><div class="k-sub">${value ? `<span class="${margin >= 0 ? 'up' : 'down'}">${Math.round(margin / value * 100)}%</span>` : ''}</div></div></div>
          <div class="kpi"><span class="k-ic"><i class="fa-solid fa-file-invoice-dollar"></i></span><div><div class="k-lbl">${tr('المفوتر / المحصل', 'Invoiced / collected')}</div><div class="k-val" style="font-size:1.25rem">${U.fmt.money(sum(inv, 'total'))}</div><div class="k-sub">${tr('محصل', 'collected')} ${U.fmt.money(sum(inv, 'paid'))}</div></div></div>
        </div>
        ${value ? `<div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-scale-balanced"></i>${tr('الميزانية مقابل التكلفة', 'Budget vs cost')}</h3></div><div class="pn-b">
          <div class="mb-2 d-flex justify-content-between"><small class="muted">${tr('التكلفة من القيمة', 'Cost of value')}</small><b class="num">${Math.round(cost / value * 100)}%</b></div><div class="pg-bar navy" style="height:10px"><span style="width:${Math.min(100, Math.round(cost / value * 100))}%"></span></div>
          <div class="mt-3 mb-2 d-flex justify-content-between"><small class="muted">${tr('المفوتر من القيمة', 'Invoiced of value')}</small><b class="num">${Math.round(sum(inv, 'amount') / value * 100)}%</b></div><div class="pg-bar" style="height:10px"><span style="width:${Math.min(100, Math.round(sum(inv, 'amount') / value * 100))}%"></span></div>
          <div class="mt-3 mb-2 d-flex justify-content-between"><small class="muted">${tr('الإنجاز الفعلي', 'Physical progress')}</small><b class="num">${+j.progress || 0}%</b></div><div class="pg-bar" style="height:10px"><span style="width:${+j.progress || 0}%;background:var(--orange-ink)"></span></div>
        </div></div>` : ''}
      </div><div class="gap-y">
        <div class="pn navy"><div class="pn-h"><h3><i class="fa-solid fa-user-tie" style="color:var(--orange)"></i>${tr('بوابة العميل', 'Client portal')}</h3></div><div class="pn-b">
          ${c ? `<p class="mb-2" style="color:#fff"><b>${e(A.clientName(c.id))}</b></p><p style="font-size:.85rem">${c.portal ? tr('العميل يرى في البوابة: نسبة الإنجاز، المراحل، تحديثات الصور، المستندات المشتركة والفواتير.', 'In the portal the client sees: progress, milestones, photo updates, shared documents and invoices.') : tr('دخول البوابة غير مفعّل لهذا العميل.', 'Portal access is disabled for this client.')}</p>
          <div class="d-flex gap-3 mt-3"><div class="stat-mini"><b style="color:#fff">${msDone}/${ms.length}</b><small style="color:rgba(255,255,255,.6)">${tr('مراحل', 'milestones')}</small></div><div class="stat-mini"><b style="color:#fff">${(j.updates || []).length}</b><small style="color:rgba(255,255,255,.6)">${tr('تحديثات', 'updates')}</small></div><div class="stat-mini"><b style="color:#fff">${U.store.where('documents', d => String(d.jobId) === String(j.id) && d.shared).length}</b><small style="color:rgba(255,255,255,.6)">${tr('مستندات مشتركة', 'shared docs')}</small></div><div class="stat-mini"><b style="color:#fff">${U.store.where('clientRequests', q => String(q.jobId) === String(j.id) && q.status !== 'closed').length}</b><small style="color:rgba(255,255,255,.6)">${tr('طلبات مفتوحة', 'open requests')}</small></div></div>` : `<p style="font-size:.85rem">${tr('لا يوجد حساب بوابة مرتبط. اختر عميلاً من "تعديل المشروع".', 'No portal account linked. Choose a client in "Edit project".')}</p>`}
        </div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-flag-checkered"></i>${tr('المراحل', 'Milestones')}</h3><button class="bt sm gh" data-goto="milestones">${tr('إدارة', 'Manage')}</button></div><div class="pn-b">
          ${ms.length ? `<ul class="tl-x">${ms.map(m => `<li class="${m.done ? 'done' : ''}"><b>${e(t(m.title))}</b><small>${U.fmt.date(m.date)}</small></li>`).join('')}</ul>` : A.empty(tr('لا توجد مراحل', 'No milestones'), 'fa-solid fa-flag')}
        </div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-list-check"></i>${tr('مهام مفتوحة', 'Open tasks')}</h3><button class="bt sm gh" data-goto="tasks">${tr('الكل', 'All')}</button></div><div class="pn-b py-1">
          ${(() => { const ts = U.store.where('tasks', x => String(x.jobId) === String(j.id) && x.status !== 'done'); return ts.length ? `<ul class="list-x">${ts.slice(0, 5).map(x => `<li><span class="li-ic"><i class="fa-solid fa-list-check"></i></span><div class="li-b"><b>${e(x.title)}</b><small>${e(A.userName(x.assignee))} · ${U.fmt.date(x.due)}</small></div>${A.badge(A.OPT.priority, x.priority)}</li>`).join('')}</ul>` : A.empty(tr('لا مهام مفتوحة', 'No open tasks'), 'fa-solid fa-check'); })()}
        </div></div>
      </div></div>`;
      U.qsa('[data-goto]', body).forEach(b => b.addEventListener('click', () => { OPS._tab = b.dataset.goto; OPS.project(); }));
    },
    milestones(body, j) {
      const ms = j.milestones || [];
      const done = ms.filter(m => m.done).length;
      body.innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-flag-checkered"></i>${tr('المراحل الرئيسية', 'Key milestones')} <span class="tag num">${done}/${ms.length}</span></h3>
        <div class="d-flex gap-2"><span class="muted align-self-center" style="font-size:.8rem"><i class="fa-solid fa-eye"></i> ${tr('تظهر للعميل في البوابة', 'Visible to the client portal')}</span><button class="bt sm or" id="msAdd"><i class="fa-solid fa-plus"></i>${tr('مرحلة', 'Milestone')}</button></div></div>
        <div class="pn-b">${ms.length ? `<ul class="ms-list">${ms.map((m, i) => `<li class="${m.done ? 'done' : ''}">
          <label class="sw"><input type="checkbox" data-tg="${i}" ${m.done ? 'checked' : ''}><span class="tr"></span></label>
          <div class="flex-grow-1"><b>${e(t(m.title))}</b><small>${U.fmt.date(m.date)}${!m.done && m.date < today() ? ` <span class="bd bad plain">${tr('متأخرة', 'overdue')}</span>` : ''}</small></div>
          <button class="ia" data-up="${i}" title="${tr('أعلى', 'Up')}"><i class="fa-solid fa-arrow-up"></i></button><button class="ia" data-ed="${i}"><i class="fa-solid fa-pen"></i></button><button class="ia del" data-rm="${i}"><i class="fa-regular fa-trash-can"></i></button></li>`).join('')}</ul>
          <div class="mt-3">${A.progress(ms.length ? done / ms.length * 100 : 0)}</div>` : A.empty(tr('أضف مراحل المشروع ليتابعها العميل', 'Add milestones for the client to follow'), 'fa-solid fa-flag')}</div></div>`;
      const save = list => { U.store.update('jobs', j.id, { milestones: list }); OPS.project(); };
      const msF = [{ k: 'title', l: L('عنوان المرحلة', 'Milestone'), type: 'bi', req: true }, { k: 'date', l: L('التاريخ المستهدف', 'Target date'), type: 'date', req: true }, { k: 'done', l: L('منجزة', 'Done'), type: 'bool', hint: L('تم الإنجاز', 'Completed') }];
      const toBi = m => (typeof m.title === 'string' ? Object.assign({}, m, { title: { ar: m.title, en: m.title } }) : m);
      U.qs('#msAdd').addEventListener('click', async () => { const v = await A.formModal({ title: tr('مرحلة جديدة', 'New milestone'), icon: 'fa-solid fa-flag', fields: msF, record: { date: today() }, size: 'md' }); if (v) save(ms.concat([v]).sort((a, b) => (a.date > b.date ? 1 : -1))); });
      U.qsa('[data-tg]', body).forEach(c => c.addEventListener('change', () => { const l = ms.slice(); l[+c.dataset.tg] = Object.assign({}, l[+c.dataset.tg], { done: c.checked }); const pct = Math.round(l.filter(m => m.done).length / l.length * 100); save(l); if (c.checked) A.notify(L('مرحلة منجزة: ' + t(l[+c.dataset.tg].title, 'ar'), 'Milestone done: ' + t(l[+c.dataset.tg].title, 'en')), 'project?id=' + j.id, 'fa-solid fa-flag-checkered', 'manager'); void pct; }));
      U.qsa('[data-ed]', body).forEach(b => b.addEventListener('click', async () => { const i = +b.dataset.ed; const v = await A.formModal({ title: tr('تعديل المرحلة', 'Edit milestone'), icon: 'fa-solid fa-flag', fields: msF, record: toBi(ms[i]), size: 'md' }); if (v) { const l = ms.slice(); l[i] = v; save(l); } }));
      U.qsa('[data-up]', body).forEach(b => b.addEventListener('click', () => { const i = +b.dataset.up; if (!i) return; const l = ms.slice(); [l[i - 1], l[i]] = [l[i], l[i - 1]]; save(l); }));
      U.qsa('[data-rm]', body).forEach(b => b.addEventListener('click', async () => { if (await U.confirm(tr('حذف المرحلة؟', 'Delete milestone?'))) save(ms.filter((_, k) => k !== +b.dataset.rm)); }));
    },
    updates(body, j) {
      const ups = j.updates || [];
      body.innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-camera"></i>${tr('تحديثات المشروع للعميل', 'Client-facing project updates')}</h3><button class="bt sm or" id="upAdd"><i class="fa-solid fa-plus"></i>${tr('نشر تحديث', 'Post update')}</button></div>
        <div class="pn-b">${ups.length ? `<ul class="tl-x">${ups.map((u, i) => `<li class="done"><div class="d-flex justify-content-between gap-2"><div><b>${e(t(u.text))}</b><small>${U.fmt.date(u.date)}${u.by ? ' · ' + e(u.by) : ''}</small></div><div class="text-nowrap"><button class="ia" data-ed="${i}"><i class="fa-solid fa-pen"></i></button><button class="ia del" data-rm="${i}"><i class="fa-regular fa-trash-can"></i></button></div></div>
          ${(u.images || []).length ? `<div class="thumbs mt-2" style="grid-template-columns:repeat(auto-fill,minmax(110px,140px))">${u.images.map(s => `<a href="${e(U.url(s))}" target="_blank"><img src="${e(U.url(s))}" alt="" loading="lazy"></a>`).join('')}</div>` : ''}</li>`).join('')}</ul>` : A.empty(tr('انشر أول تحديث بالصور ليظهر للعميل في البوابة', 'Post the first photo update for the client portal'), 'fa-solid fa-camera')}</div></div>`;
      const upF = [{ k: 'text', l: L('نص التحديث', 'Update text'), type: 'bitext', req: true, rows: 3 }, { k: 'date', l: L('التاريخ', 'Date'), type: 'date', req: true }, { k: 'progress', l: L('تحديث نسبة الإنجاز للمشروع', 'Update project progress'), type: 'progress' }, { k: 'images', l: L('الصور', 'Photos'), type: 'gallery' }];
      const save = l => { U.store.update('jobs', j.id, { updates: l }); OPS.project(); };
      U.qs('#upAdd').addEventListener('click', async () => {
        const v = await A.formModal({ title: tr('نشر تحديث للعميل', 'Post client update'), icon: 'fa-solid fa-camera', fields: upF, record: { date: today(), progress: j.progress, images: [] } });
        if (!v) return; const p = v.progress; delete v.progress; v.by = (A.user() || {}).name;
        if (p !== '' && p !== undefined) U.store.update('jobs', j.id, { progress: +p });
        save([v].concat(ups));
        U.toast(tr('تم النشر — يظهر الآن في بوابة العميل', 'Posted — now visible in the client portal'));
      });
      U.qsa('[data-ed]', body).forEach(b => b.addEventListener('click', async () => { const i = +b.dataset.ed; const u = ups[i]; const rec = Object.assign({}, u, { text: typeof u.text === 'string' ? { ar: u.text, en: u.text } : u.text }); const v = await A.formModal({ title: tr('تعديل التحديث', 'Edit update'), icon: 'fa-solid fa-camera', fields: upF.filter(f => f.k !== 'progress'), record: rec }); if (v) { const l = ups.slice(); l[i] = v; save(l); } }));
      U.qsa('[data-rm]', body).forEach(b => b.addEventListener('click', async () => { if (await U.confirm(tr('حذف التحديث؟', 'Delete update?'))) save(ups.filter((_, k) => k !== +b.dataset.rm)); }));
    },
    tasks: (b, j) => OPS.mini(b, j, { coll: 'tasks', fields: F.tasks, cols: ['title', 'assignee', 'due', 'priority', 'status'], addText: L('مهمة جديدة', 'New task'), title: L('المهام', 'Tasks'), icon: 'fa-solid fa-list-check', defaults: fieldsDefaults(F.tasks) }),
    daily: (b, j) => OPS.mini(b, j, { coll: 'dailyReports', fields: F.dailyReports, cols: ['date', 'engineer', 'manpower', 'weather', 'work', 'progress'], addText: L('تقرير يومي', 'Daily report'), title: L('التقارير اليومية', 'Daily reports'), icon: 'fa-solid fa-clipboard', defaults: () => Object.assign(fieldsDefaults(F.dailyReports)(), { engineer: (A.user() || {}).id }), onSave: (r, isNew) => { if (isNew && r.progress !== '' && r.progress != null) U.store.update('jobs', r.jobId, { progress: +r.progress }); } }),
    rfi: (b, j) => OPS.mini(b, j, { coll: 'rfis', fields: F.rfis, cols: ['number', 'subject', 'to', 'due', 'status'], addText: L('RFI جديد', 'New RFI'), title: L('طلبات المعلومات', 'RFIs'), icon: 'fa-solid fa-circle-question', defaults: fieldsDefaults(F.rfis) }),
    submittals: (b, j) => OPS.mini(b, j, { coll: 'submittals', fields: F.submittals, cols: ['number', 'title', 'rev', 'date', 'status'], addText: L('عرض فني', 'Submittal'), title: L('العروض الفنية', 'Submittals'), icon: 'fa-solid fa-file-arrow-up', defaults: fieldsDefaults(F.submittals) }),
    documents: (b, j) => OPS.mini(b, j, { coll: 'documents', fields: F.documents, cols: ['title', 'category', 'shared', 'date'], addText: L('مستند', 'Document'), title: L('المستندات', 'Documents'), icon: 'fa-solid fa-folder-open', defaults: () => Object.assign(fieldsDefaults(F.documents)(), { clientId: j.clientId, shared: true }) }),
    invoices: (b, j) => OPS.mini(b, j, { coll: 'invoices', fields: F.invoices, cols: ['number', 'issueDate', 'dueDate', 'total', 'paid', 'status'], addText: L('فاتورة', 'Invoice'), title: L('الفواتير', 'Invoices'), icon: 'fa-solid fa-file-invoice-dollar', defaults: () => Object.assign(fieldsDefaults(F.invoices)(), { clientId: j.clientId }), onSave: r => OPS.invoiceSave(r) }),
    team(body, j) {
      const ts = U.store.where('timesheets', x => String(x.jobId) === String(j.id));
      const att = U.store.where('attendance', x => x.site === j.id && x.date === today());
      const empIds = [...new Set(ts.map(x => x.employeeId).concat(att.map(x => x.employeeId)))];
      const ppl = [j.manager && ['u', j.manager, tr('مدير المشروع', 'Project manager')], j.engineer && ['u', j.engineer, tr('مهندس الموقع', 'Site engineer')]].filter(Boolean);
      body.innerHTML = `<div class="grid-2e"><div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-user-tie"></i>${tr('إدارة المشروع', 'Project management')}</h3></div><div class="pn-b py-1"><ul class="list-x">${ppl.map(p => { const u = U.store.find('users', p[1]) || {}; return `<li><span class="av sm">${e(U.fmt.initials(u.name))}</span><div class="li-b"><b>${e(u.name || '—')}</b><small>${e(p[2])} · <span class="ltr">${e(u.phone || '')}</span></small></div></li>`; }).join('') || `<li>${A.empty()}</li>`}</ul></div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-helmet-safety"></i>${tr('فريق الموقع', 'Site crew')} <span class="tag num">${empIds.length}</span></h3></div><div class="pn-b py-1">${empIds.length ? `<ul class="list-x">${empIds.map(id => { const x = U.store.find('employees', id) || {}; const h = sum(ts.filter(s => String(s.employeeId) === String(id)), 'hours'); const a = att.find(s => String(s.employeeId) === String(id)); return `<li><span class="av navy sm">${e(U.fmt.initials(x.nameEn || x.name))}</span><div class="li-b"><b>${e(A.empName(id))}</b><small>${e(x.position || '')} · ${h} ${tr('ساعة', 'h')}</small></div>${a ? A.badge(A.OPT.attend, a.status) : ''}</li>`; }).join('')}</ul>` : A.empty(tr('لا يوجد فريق مسجل على هذا الموقع', 'No crew logged on this site'), 'fa-solid fa-helmet-safety')}</div></div></div>`;
    }
  };

  /* ======================================================== TASKS (kanban + table) */
  OPS.tasks = () => {
    let mode = (() => { try { return localStorage.getItem('upc.tasksView') || 'board'; } catch (x) { return 'board'; } })();
    const seg = () => `<div class="seg" id="tView"><button data-v="board" class="${mode === 'board' ? 'on' : ''}"><i class="fa-solid fa-table-columns"></i> ${tr('لوحة', 'Board')}</button><button data-v="table" class="${mode === 'table' ? 'on' : ''}"><i class="fa-solid fa-table-list"></i> ${tr('جدول', 'Table')}</button></div>`;
    const bindSeg = () => { const s = U.qs('#tView'); s && s.addEventListener('click', ev => { const b = ev.target.closest('[data-v]'); if (!b) return; mode = b.dataset.v; try { localStorage.setItem('upc.tasksView', mode); } catch (x) {} OPS.tasks(); }); };
    const kp = rows => [{ icon: 'fa-solid fa-list-check', label: L('مهام مفتوحة', 'Open tasks'), value: rows.filter(r => r.status !== 'done').length, dark: true }, { icon: 'fa-solid fa-fire', label: L('أولوية عالية', 'High priority'), value: rows.filter(r => r.priority === 'high' && r.status !== 'done').length }, { icon: 'fa-solid fa-clock', label: L('متأخرة', 'Overdue'), value: rows.filter(r => r.status !== 'done' && r.due && r.due < today()).length }, { icon: 'fa-solid fa-circle-check', label: L('منجزة', 'Done'), value: rows.filter(r => r.status === 'done').length }];
    if (mode === 'table') {
      A.resource({ coll: 'tasks', icon: 'fa-solid fa-list-check', title: L('المهام', 'Tasks'), addText: L('مهمة جديدة', 'New task'), fields: F.tasks, sort: { k: 'due', dir: 'asc' }, defaults: fieldsDefaults(F.tasks), headActions: seg(), kpis: kp,
        filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.task }, { k: 'priority', l: L('الأولوية', 'Priority'), options: A.OPT.priority }, { k: 'assignee', l: L('المسؤول', 'Assignee'), options: usersOpt }, { k: 'jobId', l: L('المشروع', 'Project'), options: jobsOpt }],
        actions: [{ icon: 'fa-solid fa-check', title: L('إنهاء', 'Complete'), show: r => r.status !== 'done', run: r => U.store.update('tasks', r.id, { status: 'done' }) }] });
      bindSeg(); return;
    }
    const root = U.qs('#appContent');
    const fJob = OPS._tJob || '', fUser = OPS._tUser || '';
    const rows = U.store.all('tasks').filter(r => (!fJob || String(r.jobId) === String(fJob)) && (!fUser || r.assignee === fUser));
    const cols = [['todo', '#A9B3C7'], ['in_progress', '#F7941D'], ['review', '#1D4ED8'], ['done', '#15803D']];
    root.innerHTML = A.head({ icon: 'fa-solid fa-list-check', title: L('المهام', 'Tasks'), sub: L('اسحب البطاقة لتغيير حالتها.', 'Drag a card to change its status.'), actions: `${seg()}<button class="bt or" id="tAdd"><i class="fa-solid fa-plus"></i><span>${tr('مهمة جديدة', 'New task')}</span></button>` }) +
      A.kpis(kp(rows)) +
      `<div class="d-flex gap-2 mb-3 flex-wrap"><select class="fc" style="width:auto" id="tJob"><option value="">${tr('كل المشاريع', 'All projects')}</option>${jobsOpt().map(x => `<option value="${e(x.v)}" ${x.v === fJob ? 'selected' : ''}>${e(x.l)}</option>`).join('')}</select><select class="fc" style="width:auto" id="tUser"><option value="">${tr('كل المسؤولين', 'All assignees')}</option>${usersOpt().map(x => `<option value="${e(x.v)}" ${x.v === fUser ? 'selected' : ''}>${e(x.l)}</option>`).join('')}</select></div>
      <div class="kb">${cols.map(([s, c]) => { const list = rows.filter(r => r.status === s); return `<div class="kb-col" style="--c:${c}"><div class="kb-col-h"><b>${e(t(A.OPT.task.find(o2 => o2.v === s).l))}</b><small>${list.length}</small></div><div class="kb-list" data-status="${s}">${list.map(r => `<div class="kb-card" data-id="${e(r.id)}"><b>${e(r.title)}</b>${r.jobId ? `<small class="muted d-block"><i class="fa-solid fa-diagram-project"></i> ${e(jobName(r.jobId))}</small>` : ''}<div class="kc-f"><span><span class="av sm d-inline-grid" style="width:22px;height:25px;font-size:.6rem;vertical-align:middle">${e(U.fmt.initials(A.userName(r.assignee)))}</span> ${U.fmt.date(r.due)}${r.status !== 'done' && r.due && r.due < today() ? ' <i class="fa-solid fa-circle-exclamation" style="color:var(--bad)"></i>' : ''}</span>${A.badge(A.OPT.priority, r.priority)}</div></div>`).join('')}</div></div>`; }).join('')}</div>`;
    bindSeg();
    U.qs('#tJob').addEventListener('change', ev => { OPS._tJob = ev.target.value; OPS.tasks(); });
    U.qs('#tUser').addEventListener('change', ev => { OPS._tUser = ev.target.value; OPS.tasks(); });
    const edit = async rec => { const isNew = !rec; const v = await A.formModal({ title: isNew ? tr('مهمة جديدة', 'New task') : tr('تعديل المهمة', 'Edit task'), icon: 'fa-solid fa-list-check', fields: F.tasks, record: isNew ? Object.assign(fieldsDefaults(F.tasks)(), { jobId: fJob, assignee: fUser }) : rec }); if (!v) return; isNew ? U.store.insert('tasks', v) : U.store.update('tasks', rec.id, v); U.toast(tr('تم الحفظ', 'Saved')); OPS.tasks(); };
    U.qs('#tAdd').addEventListener('click', () => edit(null));
    U.qsa('.kb-card').forEach(c => c.addEventListener('click', () => edit(U.store.find('tasks', c.dataset.id))));
    if (window.Sortable) U.qsa('.kb-list').forEach(l => Sortable.create(l, { group: 'tasks', animation: 200, onAdd: ev => { U.store.update('tasks', ev.item.dataset.id, { status: ev.to.dataset.status }); U.toast(tr('تم تحديث الحالة', 'Status updated')); setTimeout(OPS.tasks, 250); } }));
  };

  /* ======================================================== CLIENT REQUESTS */
  OPS.clientRequests = () => {
    const r = A.resource({ coll: 'clientRequests', icon: 'fa-solid fa-headset', title: L('طلبات العملاء', 'Client requests'), sub: L('الطلبات الواردة من بوابة العملاء — الردود تظهر للعميل فوراً.', 'Requests from the client portal — replies show to the client instantly.'), addText: L('طلب جديد', 'New request'), sort: { k: 'date', dir: 'desc' },
      defaults: () => ({ number: OPS.nextNo('clientRequests', 'REQ-', 4), date: today(), status: 'open', priority: 'medium', type: 'inquiry', replies: [] }),
      fields: [
        { k: 'number', l: L('الرقم', 'No.'), req: true, ltr: true, render: x => `<a href="#" class="tt en" data-chat="${e(x.id)}">${e(x.number)}</a>` },
        { k: 'subject', l: L('الموضوع', 'Subject'), req: true, col: 12, render: x => `<div><b>${e(x.subject)}</b><small class="d-block muted">${e(A.clientName(x.clientId))}${x.jobId ? ' · ' + e(jobName(x.jobId)) : ''}</small></div>` },
        { k: 'clientId', l: L('العميل', 'Client'), type: 'relation', options: clientsOpt, req: true, hideInList: true },
        { k: 'jobId', l: L('المشروع', 'Project'), type: 'relation', options: jobsOpt, hideInList: true },
        { k: 'type', l: L('النوع', 'Type'), type: 'status', options: A.OPT.requestType },
        { k: 'priority', l: L('الأولوية', 'Priority'), type: 'status', options: A.OPT.priority },
        { k: 'body', l: L('التفاصيل', 'Details'), type: 'textarea', hideInList: true },
        { k: 'date', l: L('التاريخ', 'Date'), type: 'date' },
        { k: '_r', l: L('الردود', 'Replies'), virtual: true, hideInForm: true, sortable: false, render: x => `<span class="num">${(x.replies || []).length}</span> <i class="fa-regular fa-comments muted"></i>` },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.request }
      ],
      filters: [{ k: 'status', l: L('الحالة', 'Status'), options: A.OPT.request }, { k: 'type', l: L('النوع', 'Type'), options: A.OPT.requestType }, { k: 'priority', l: L('الأولوية', 'Priority'), options: A.OPT.priority }, { k: 'clientId', l: L('العميل', 'Client'), options: clientsOpt }],
      kpis: rows => [{ icon: 'fa-solid fa-inbox', label: L('جديدة', 'New'), value: rows.filter(x => x.status === 'open').length, dark: true }, { icon: 'fa-solid fa-spinner', label: L('قيد المعالجة', 'In progress'), value: rows.filter(x => x.status === 'in_progress').length }, { icon: 'fa-solid fa-fire', label: L('عالية الأولوية مفتوحة', 'High priority open'), value: rows.filter(x => x.priority === 'high' && x.status !== 'closed').length }, { icon: 'fa-solid fa-circle-check', label: L('مغلقة', 'Closed'), value: rows.filter(x => x.status === 'closed').length }],
      actions: [{ icon: 'fa-regular fa-comments', title: L('المحادثة', 'Conversation'), run: x => OPS.chat(x.id, () => r.draw()) }],
      afterRender: () => U.qsa('[data-chat]').forEach(a => a.addEventListener('click', ev => { ev.preventDefault(); OPS.chat(a.dataset.chat, () => r.draw()); })) });
    const open = U.param('id'); open && OPS.chat(open, () => r.draw());
  };
  OPS.chat = (id, after) => {
    const q = U.store.find('clientRequests', id); if (!q) return;
    U.qsa('.offcanvas.req-oc').forEach(x => x.remove());
    const ocId = 'oc' + Date.now();
    const draw = rq => `<div class="offcanvas-header"><div><small class="en muted">${e(rq.number)}</small><h5 class="offcanvas-title" style="font-family:var(--ff-head);color:var(--navy);font-weight:800">${e(rq.subject)}</h5></div><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
      <div class="offcanvas-body d-flex flex-column">
        <div class="d-flex flex-wrap gap-2 mb-3">${A.badge(A.OPT.requestType, rq.type)}${A.badge(A.OPT.priority, rq.priority)}${A.badge(A.OPT.request, rq.status)}</div>
        <dl class="dl mb-3"><dt>${tr('العميل', 'Client')}</dt><dd>${e(A.clientName(rq.clientId))}</dd><dt>${tr('المشروع', 'Project')}</dt><dd>${e(jobName(rq.jobId))}</dd><dt>${tr('التاريخ', 'Date')}</dt><dd>${U.fmt.date(rq.date)}</dd></dl>
        <div class="chat flex-grow-1 mb-3"><div class="msg"><b>${e(A.clientName(rq.clientId))}</b><br>${e(rq.body || '')}<small>${U.fmt.date(rq.date)}</small></div>
          ${(rq.replies || []).map(m => `<div class="msg ${m.by === 'staff' ? 'me' : ''}"><b>${e(m.name || '')}</b><br>${e(m.text)}<small>${U.fmt.dateTime(m.date)}</small></div>`).join('')}</div>
        <form class="req-reply"><textarea class="fc mb-2" rows="3" required placeholder="${tr('اكتب ردك للعميل…', 'Write your reply to the client…')}"></textarea>
          <div class="d-flex gap-2 align-items-center"><select class="fc" style="width:auto">${A.OPT.request.map(o2 => `<option value="${o2.v}" ${o2.v === (rq.status === 'open' ? 'in_progress' : rq.status) ? 'selected' : ''}>${e(t(o2.l))}</option>`).join('')}</select><button class="bt or flex-grow-1" type="submit"><i class="fa-solid fa-paper-plane"></i>${tr('إرسال الرد', 'Send reply')}</button></div></form>
      </div>`;
    document.body.insertAdjacentHTML('beforeend', `<div class="offcanvas offcanvas-${U.isAr() ? 'start' : 'end'} req-oc" tabindex="-1" id="${ocId}" style="width:min(520px,100vw)">${draw(q)}</div>`);
    const el = U.qs('#' + ocId); const oc = new bootstrap.Offcanvas(el);
    const bind = () => U.qs('.req-reply', el).addEventListener('submit', ev => {
      ev.preventDefault(); const txt = U.qs('textarea', ev.target).value.trim(); const st = U.qs('select', ev.target).value;
      const cur = U.store.find('clientRequests', id); const patch = { status: st };
      if (txt) patch.replies = (cur.replies || []).concat([{ by: 'staff', name: (A.user() || {}).name, text: txt, date: new Date().toISOString() }]);
      const nr = U.store.update('clientRequests', id, patch); el.innerHTML = draw(nr); bind(); U.toast(tr('تم الإرسال', 'Sent')); after && after();
      const c = U.qs('.chat', el); c && c.lastElementChild && c.lastElementChild.scrollIntoView();
    });
    bind(); el.addEventListener('hidden.bs.offcanvas', () => el.remove()); oc.show();
  };

  /* ======================================================== FINANCE OVERVIEW */
  OPS.finance = () => {
    const root = U.qs('#appContent');
    const inv = U.store.all('invoices').filter(i => !['cancelled', 'draft'].includes(i.status));
    const pays = U.store.all('payments'), exps = U.store.all('expenses').filter(x => x.status !== 'rejected');
    const jobs = U.store.all('jobs').filter(j => +j.value > 0);
    const invoiced = sum(inv, 'total'), collected = sum(inv, 'paid'), outstanding = invoiced - collected;
    const margin = sum(jobs, j => (+j.value || 0) - (+j.cost || 0)), jv = sum(jobs, 'value');
    // aging
    const open = inv.filter(i => (i.total || 0) > (i.paid || 0));
    const buckets = [['current', 'لم يستحق', 'Not due'], ['0-30', '1–30 يوم', '1–30 days'], ['31-60', '31–60 يوم', '31–60 days'], ['61-90', '61–90 يوم', '61–90 days'], ['90+', '+90 يوم', '90+ days']].map(b => ({ k: b[0], l: tr(b[1], b[2]), v: 0 }));
    open.forEach(i => { const d = daysBetween(i.dueDate, today()); const bal = i.total - i.paid; const k = d <= 0 ? 0 : d <= 30 ? 1 : d <= 60 ? 2 : d <= 90 ? 3 : 4; buckets[k].v += bal; });
    // monthly collections (last 6 months, payments + paid portions)
    const months = []; for (let m = 5; m >= 0; m--) { const d = new Date(); d.setDate(1); d.setMonth(d.getMonth() - m); months.push(d.toISOString().slice(0, 7)); }
    const coll = months.map(m => sum(pays.filter(p => (p.date || '').startsWith(m)), 'amount'));
    const invM = months.map(m => sum(inv.filter(p => (p.issueDate || '').startsWith(m)), 'total'));
    const cats = OPS.X.expCat.map(c => ({ l: t(c.l), v: sum(exps.filter(x => x.category === c.v), 'amount') })).filter(c => c.v > 0);
    root.innerHTML = A.head({ icon: 'fa-solid fa-chart-line', title: L('النظرة المالية', 'Finance overview'), sub: L('ملخص التدفقات والمستحقات والربحية — محسوب من الفواتير والمقبوضات والمصروفات.', 'Cash flow, receivables and profitability — computed from invoices, payments and expenses.'),
      actions: `<a class="bt gh" href="invoices"><i class="fa-solid fa-file-invoice-dollar"></i><span>${tr('الفواتير', 'Invoices')}</span></a><a class="bt gh" href="expenses"><i class="fa-solid fa-receipt"></i><span>${tr('المصروفات', 'Expenses')}</span></a><button class="bt" onclick="print()"><i class="fa-solid fa-print"></i><span>${tr('طباعة', 'Print')}</span></button>` }) +
      A.kpis([
        { icon: 'fa-solid fa-file-invoice', label: L('إجمالي المفوتر', 'Total invoiced'), value: U.fmt.money(invoiced), dark: true, sub: inv.length + ' ' + tr('فاتورة', 'invoices') },
        { icon: 'fa-solid fa-circle-check', label: L('المحصّل', 'Collected'), value: U.fmt.money(collected), sub: `<span class="up">${invoiced ? Math.round(collected / invoiced * 100) : 0}% ${tr('نسبة التحصيل', 'collection rate')}</span>` },
        { icon: 'fa-solid fa-hourglass-half', label: L('المستحق على العملاء', 'Receivables'), value: U.fmt.money(outstanding), sub: open.length + ' ' + tr('فاتورة مفتوحة', 'open invoices') },
        { icon: 'fa-solid fa-receipt', label: L('المصروفات المعتمدة', 'Approved expenses'), value: U.fmt.money(sum(exps.filter(x => x.status === 'approved'), 'amount')) },
        { icon: 'fa-solid fa-chart-pie', label: L('هامش ربح المشاريع', 'Projects gross margin'), value: U.fmt.money(margin), sub: jv ? `<span class="${margin >= 0 ? 'up' : 'down'}">${Math.round(margin / jv * 100)}%</span> ${tr('من قيمة العقود', 'of contract value')}` : '' }
      ]).replace('class="kpis"', 'class="kpis compact"') +
      `<div class="grid-2 mb-4"><div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-chart-column"></i>${tr('الفوترة والتحصيل — آخر 6 أشهر', 'Invoicing & collections — last 6 months')}</h3></div><div class="pn-b"><div class="chart-box"><canvas id="cMonthly"></canvas></div></div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-chart-pie"></i>${tr('المصروفات حسب التصنيف', 'Expenses by category')}</h3></div><div class="pn-b"><div class="chart-box"><canvas id="cExp"></canvas></div></div></div></div>
      <div class="grid-2"><div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-triangle-exclamation"></i>${tr('أعلى المستحقات', 'Top outstanding invoices')}</h3><a class="bt sm gh" href="invoices">${tr('الكل', 'All')}</a></div>
          ${open.length ? `<div class="tw"><table class="tbl"><thead><tr><th>${tr('الفاتورة', 'Invoice')}</th><th>${tr('العميل', 'Client')}</th><th>${tr('الاستحقاق', 'Due')}</th><th class="n">${tr('المتبقي', 'Balance')}</th><th>${tr('الحالة', 'Status')}</th></tr></thead><tbody>${open.sort((a, b) => (b.total - b.paid) - (a.total - a.paid)).slice(0, 8).map(i => { const d = daysBetween(i.dueDate, today()); return `<tr><td><b class="en">${e(i.number)}</b></td><td>${e(A.clientName(i.clientId))}</td><td><span class="text-nowrap">${U.fmt.date(i.dueDate)}</span>${d > 0 ? ` <span class="bd bad plain">${d} ${tr('يوم', 'd')}</span>` : ''}</td><td class="n"><span class="num text-nowrap">${U.fmt.money(i.total - i.paid)}</span></td><td>${A.badge(A.OPT.invoice, i.status)}</td></tr>`; }).join('')}</tbody></table></div>` : A.empty(tr('لا مستحقات مفتوحة', 'No open receivables'), 'fa-solid fa-circle-check')}</div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-hourglass"></i>${tr('أعمار الديون', 'Receivables aging')}</h3></div><div class="pn-b"><div class="chart-box" style="height:220px"><canvas id="cAging"></canvas></div>
          <ul class="list-x mt-2">${buckets.map((b, i) => `<li><span class="li-ic" style="background:${['#E8F5EC', '#FEF3E2', '#FDE7D3', '#FDECEC', '#F9D5D5'][i]}"><i class="fa-solid fa-clock"></i></span><div class="li-b"><b>${e(b.l)}</b></div><b class="num">${U.fmt.money(b.v)}</b></li>`).join('')}</ul></div></div></div>
      <div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-diagram-project"></i>${tr('ربحية المشاريع', 'Project profitability')}</h3></div>${jobs.length ? `<div class="tw"><table class="tbl"><thead><tr><th>${tr('المشروع', 'Project')}</th><th class="n">${tr('القيمة', 'Value')}</th><th class="n">${tr('التكلفة', 'Cost')}</th><th class="n">${tr('الهامش', 'Margin')}</th><th>${tr('الإنجاز', 'Progress')}</th><th>${tr('المفوتر', 'Invoiced')}</th></tr></thead><tbody>${jobs.map(j => { const m = j.value - j.cost; const ji = sum(U.store.where('invoices', i => String(i.jobId) === String(j.id)), 'amount'); return `<tr><td><a class="tt" href="project?id=${e(j.id)}">${e(t(j.title))}</a></td><td class="n">${U.fmt.money(j.value)}</td><td class="n">${U.fmt.money(j.cost)}</td><td class="n"><span class="${m >= 0 ? '' : 'text-danger'}">${U.fmt.money(m)}</span> <small class="muted">${Math.round(m / j.value * 100)}%</small></td><td style="min-width:140px">${A.progress(j.progress)}</td><td style="min-width:140px">${A.progress(ji / j.value * 100)}</td></tr>`; }).join('')}</tbody></table></div>` : A.empty()}</div>`;
    A.chart(U.qs('#cMonthly'), { type: 'bar', data: { labels: months.map(m => new Date(m + '-01').toLocaleDateString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { month: 'short', year: '2-digit' })), datasets: [{ label: tr('مفوتر', 'Invoiced'), data: invM, backgroundColor: '#0B1736', borderRadius: 4, maxBarThickness: 26 }, { label: tr('محصّل', 'Collected'), data: coll, backgroundColor: '#F7941D', borderRadius: 4, maxBarThickness: 26 }] }, options: { scales: { y: { ticks: { callback: v => U.fmt.num(v / 1000) + 'k' } }, x: { grid: { display: false } } } } });
    A.chart(U.qs('#cExp'), { type: 'doughnut', data: { labels: cats.map(c => c.l), datasets: [{ data: cats.map(c => c.v), backgroundColor: A.PALETTE, borderWidth: 2, borderColor: '#fff' }] }, options: { cutout: '64%' } });
    A.chart(U.qs('#cAging'), { type: 'bar', data: { labels: buckets.map(b => b.l), datasets: [{ data: buckets.map(b => b.v), backgroundColor: ['#15803D', '#F7941D', '#E07A10', '#B91C1C', '#7F1D1D'], borderRadius: 4, maxBarThickness: 34 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => U.fmt.num(v / 1000) + 'k' } }, x: { grid: { display: false } } } } });
  };

  /* ======================================================== ATTENDANCE */
  OPS.attendance = () => {
    const root = U.qs('#appContent'); const date = OPS._aDate || today();
    const emps = U.store.all('employees').filter(x => x.status === 'active');
    const recs = U.store.where('attendance', a => a.date === date);
    const rec = id => recs.find(a => String(a.employeeId) === String(id));
    const cnt = s => emps.filter(x => (rec(x.id) || {}).status === s).length;
    const marked = emps.filter(x => rec(x.id)).length;
    const now = () => new Date().toTimeString().slice(0, 5);
    root.innerHTML = A.head({ icon: 'fa-solid fa-user-clock', title: L('الحضور والانصراف', 'Attendance'), sub: L('سجل يومي للحضور — المكتب والمواقع.', 'Daily attendance — office and sites.'),
      actions: `<input type="date" class="fc" style="width:auto" id="aDate" value="${date}"><button class="bt gh" id="aPrev"><i class="fa-solid fa-chevron-right"></i></button><button class="bt gh" id="aNext"><i class="fa-solid fa-chevron-left"></i></button><button class="bt gh" id="aCsv"><i class="fa-solid fa-file-csv"></i><span>${tr('تصدير', 'Export')}</span></button>` }) +
      A.kpis([{ icon: 'fa-solid fa-user-check', label: L('حاضر', 'Present'), value: cnt('present'), dark: true, sub: `${marked}/${emps.length} ${tr('مُسجّل', 'marked')}` }, { icon: 'fa-solid fa-user-clock', label: L('متأخر', 'Late'), value: cnt('late') }, { icon: 'fa-solid fa-user-xmark', label: L('غائب', 'Absent'), value: cnt('absent') }, { icon: 'fa-solid fa-plane', label: L('إجازة', 'On leave'), value: cnt('leave') }, { icon: 'fa-solid fa-percent', label: L('نسبة الالتزام', 'Attendance rate'), value: (marked ? Math.round((cnt('present') + cnt('late')) / Math.max(1, marked - cnt('leave')) * 100) : 0) + '%' }]).replace('class="kpis"', 'class="kpis compact"') +
      `<div class="pn"><div class="tw"><table class="tbl"><thead><tr><th>${tr('الموظف', 'Employee')}</th><th>${tr('القسم', 'Department')}</th><th>${tr('الموقع', 'Site')}</th><th>${tr('الدخول', 'In')}</th><th>${tr('الخروج', 'Out')}</th><th>${tr('الحالة', 'Status')}</th><th class="act"></th></tr></thead><tbody>
      ${emps.map(x => { const r = rec(x.id) || {}; return `<tr><td><div class="cell-main"><span class="av sm">${e(U.fmt.initials(x.nameEn || x.name))}</span><div><b>${e(A.empName(x.id))}</b><small>${e(x.position || '')}</small></div></div></td><td>${e(t((A.OPT.dept.find(d => d.v === x.dept) || {}).l) || '')}</td>
        <td>${r.site && r.site !== 'office' ? e(jobName(r.site)) : (r.site ? tr('المكتب', 'Office') : '—')}</td><td class="num">${e(r.checkIn || '—')}</td><td class="num">${e(r.checkOut || '—')}</td><td>${r.status ? A.badge(A.OPT.attend, r.status) : '<span class="bd mut">' + tr('غير مسجل', 'Not marked') + '</span>'}</td>
        <td class="act"><button class="ia" data-in="${x.id}" title="${tr('تسجيل دخول الآن', 'Check in now')}"><i class="fa-solid fa-right-to-bracket"></i></button><button class="ia" data-out="${x.id}" title="${tr('تسجيل خروج الآن', 'Check out now')}"><i class="fa-solid fa-right-from-bracket"></i></button><button class="ia" data-set="${x.id}" title="${tr('تعديل', 'Edit')}"><i class="fa-solid fa-pen"></i></button></td></tr>`; }).join('')}</tbody></table></div></div>`;
    const go = d => { OPS._aDate = d; OPS.attendance(); };
    U.qs('#aDate').addEventListener('change', ev => go(ev.target.value));
    U.qs('#aPrev').addEventListener('click', () => go(addDays(date, -1)));
    U.qs('#aNext').addEventListener('click', () => go(addDays(date, 1)));
    U.qs('#aCsv').addEventListener('click', () => A.csv('attendance-' + date, [{ k: 'employee', l: L('الموظف', 'Employee') }, { k: 'checkIn', l: L('الدخول', 'In') }, { k: 'checkOut', l: L('الخروج', 'Out') }, { k: 'status', l: L('الحالة', 'Status') }], emps.map(x => Object.assign({ employee: A.empName(x.id) }, rec(x.id) || {}))));
    const upsert = (empId, patch) => { const r = rec(empId); r ? U.store.update('attendance', r.id, patch) : U.store.insert('attendance', Object.assign({ employeeId: empId, date, site: 'office' }, patch)); OPS.attendance(); };
    U.qsa('[data-in]').forEach(b => b.addEventListener('click', () => { const tm = now(); upsert(b.dataset.in, { checkIn: tm, status: tm > '08:00' ? 'late' : 'present' }); }));
    U.qsa('[data-out]').forEach(b => b.addEventListener('click', () => upsert(b.dataset.out, { checkOut: now() })));
    U.qsa('[data-set]').forEach(b => b.addEventListener('click', async () => {
      const r = rec(b.dataset.set) || { site: 'office', status: 'present' };
      const v = await A.formModal({ title: A.empName(b.dataset.set) + ' — ' + U.fmt.date(date), icon: 'fa-solid fa-user-clock', size: 'md', record: r, fields: [
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.attend, req: true }, { k: 'site', l: L('الموقع', 'Site'), type: 'select', options: () => [{ v: 'office', l: L('المكتب', 'Office') }].concat(jobsOpt()) },
        { k: 'checkIn', l: L('الدخول', 'In'), type: 'time' }, { k: 'checkOut', l: L('الخروج', 'Out'), type: 'time' }] });
      if (v) upsert(b.dataset.set, v);
    }));
  };

  /* ======================================================== PAYROLL */
  const GOSI_SA = 0.0975; // employee share (Saudis) on basic + housing
  OPS.payLines = () => U.store.all('employees').filter(x => x.status === 'active').map(x => { const gross = (+x.salary || 0) + (+x.housing || 0) + (+x.transport || 0); const gosi = x.nationality === 'SA' ? Math.round(((+x.salary || 0) + (+x.housing || 0)) * GOSI_SA) : 0; return { employeeId: x.id, name: A.empName(x.id), code: x.code, basic: +x.salary || 0, housing: +x.housing || 0, transport: +x.transport || 0, gross, gosi, other: 0, net: gross - gosi }; });
  OPS.payroll = () => {
    const r = A.resource({ coll: 'payroll', icon: 'fa-solid fa-money-bill-wave', title: L('الرواتب', 'Payroll'), sub: L('مسيرات الرواتب الشهرية — تُحسب من بيانات الموظفين (الأساسي + السكن + النقل − التأمينات للسعوديين 9.75%).', 'Monthly payroll runs — computed from employee data (basic + housing + transport − GOSI 9.75% for Saudis).'), create: false, sort: { k: 'month', dir: 'desc' },
      headActions: `<button class="bt or" id="genPay"><i class="fa-solid fa-calculator"></i><span>${tr('إنشاء مسير شهر', 'Generate monthly run')}</span></button>`,
      fields: [
        { k: 'month', l: L('الشهر', 'Month'), type: 'month', req: true, render: x => `<a href="#" class="tt" data-run="${e(x.id)}">${new Date(x.month + '-01').toLocaleDateString(U.isAr() ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { month: 'long', year: 'numeric' })}</a>` },
        { k: 'employees', l: L('عدد الموظفين', 'Employees'), type: 'number' },
        { k: 'gross', l: L('الإجمالي', 'Gross'), type: 'money' },
        { k: 'deductions', l: L('الاستقطاعات', 'Deductions'), type: 'money' },
        { k: '_net', l: L('الصافي', 'Net'), virtual: true, hideInForm: true, type: 'money', sortBy: x => x.gross - x.deductions, render: x => `<b class="num text-nowrap">${U.fmt.money((x.gross || 0) - (x.deductions || 0))}</b>` },
        { k: 'status', l: L('الحالة', 'Status'), type: 'status', options: A.OPT.payroll }
      ],
      kpis: rows => { const last = rows.slice().sort((a, b) => (b.month > a.month ? 1 : -1))[0] || {}; return [{ icon: 'fa-solid fa-money-bill-wave', label: L('آخر مسير (صافي)', 'Last run (net)'), value: U.fmt.money((last.gross || 0) - (last.deductions || 0)), dark: true, sub: last.month || '' }, { icon: 'fa-solid fa-users', label: L('الموظفون', 'Employees'), value: last.employees || 0 }, { icon: 'fa-solid fa-hourglass-half', label: L('مسيرات غير مصروفة', 'Unpaid runs'), value: rows.filter(x => x.status !== 'paid').length }, { icon: 'fa-solid fa-calendar', label: L('إجمالي السنة', 'Year to date'), value: U.fmt.money(sum(rows.filter(x => (x.month || '').startsWith(String(new Date().getFullYear()))), x => x.gross - x.deductions)) }]; },
      actions: [
        { icon: 'fa-solid fa-list', title: L('تفاصيل المسير', 'Run details'), run: x => OPS.payRun(x.id) },
        { icon: 'fa-solid fa-check', title: L('اعتماد', 'Approve'), show: x => x.status === 'draft', run: x => { U.store.update('payroll', x.id, { status: 'approved' }); U.toast(tr('تم الاعتماد', 'Approved')); } },
        { icon: 'fa-solid fa-sack-dollar', title: L('تعيين كمصروف', 'Mark paid'), show: x => x.status === 'approved', run: x => { U.store.update('payroll', x.id, { status: 'paid', paidAt: today() }); U.toast(tr('تم الصرف', 'Marked paid')); } }
      ],
      afterRender: () => U.qsa('[data-run]').forEach(a => a.addEventListener('click', ev => { ev.preventDefault(); OPS.payRun(a.dataset.run); })) });
    U.qs('#genPay').addEventListener('click', async () => {
      const def = new Date().toISOString().slice(0, 7);
      const v = await A.formModal({ title: tr('إنشاء مسير رواتب', 'Generate payroll run'), icon: 'fa-solid fa-calculator', size: 'md', record: { month: def }, fields: [{ k: 'month', l: L('الشهر', 'Month'), type: 'month', req: true, col: 12 }], saveText: tr('إنشاء', 'Generate') });
      if (!v) return;
      if (U.store.all('payroll').some(p => p.month === v.month && p.status !== 'draft')) return U.alert(tr('المسير موجود ومعتمد', 'Run already approved'), v.month, 'warning');
      const lines = OPS.payLines();
      const run = { month: v.month, employees: lines.length, gross: sum(lines, 'gross'), deductions: sum(lines, 'gosi'), status: 'draft', lines };
      const ex = U.store.all('payroll').find(p => p.month === v.month);
      const saved = ex ? U.store.update('payroll', ex.id, run) : U.store.insert('payroll', Object.assign({ id: 'pr' + v.month }, run));
      U.toast(tr('تم إنشاء المسير', 'Payroll generated')); r.draw(); OPS.payRun(saved.id);
    });
  };
  OPS.payRun = id => {
    const run = U.store.find('payroll', id); if (!run) return;
    const lines = run.lines && run.lines.length ? run.lines : OPS.payLines();
    const mId = 'pr' + Date.now();
    document.body.insertAdjacentHTML('beforeend', `<div class="modal fade" id="${mId}" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-money-bill-wave"></i>${tr('مسير رواتب', 'Payroll run')} ${e(run.month)} ${A.badge(A.OPT.payroll, run.status)}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body p-0"><div class="tw"><table class="tbl"><thead><tr><th>${tr('الموظف', 'Employee')}</th><th class="n">${tr('الأساسي', 'Basic')}</th><th class="n">${tr('السكن', 'Housing')}</th><th class="n">${tr('النقل', 'Transport')}</th><th class="n">${tr('الإجمالي', 'Gross')}</th><th class="n">${tr('التأمينات', 'GOSI')}</th><th class="n">${tr('الصافي', 'Net')}</th><th class="act"></th></tr></thead><tbody>
      ${lines.map((l, i) => `<tr><td><b>${e(l.name)}</b><small class="d-block muted en">${e(l.code)}</small></td><td class="n">${U.fmt.num(l.basic)}</td><td class="n">${U.fmt.num(l.housing)}</td><td class="n">${U.fmt.num(l.transport)}</td><td class="n">${U.fmt.num(l.gross)}</td><td class="n">${l.gosi ? '−' + U.fmt.num(l.gosi) : '—'}</td><td class="n"><b>${U.fmt.num(l.net)}</b></td><td class="act"><button class="ia" data-slip="${i}" title="${tr('قسيمة راتب', 'Payslip')}"><i class="fa-solid fa-print"></i></button></td></tr>`).join('')}
      <tr style="background:var(--sand)"><td><b>${tr('الإجمالي', 'Total')}</b></td><td class="n">${U.fmt.num(sum(lines, 'basic'))}</td><td class="n">${U.fmt.num(sum(lines, 'housing'))}</td><td class="n">${U.fmt.num(sum(lines, 'transport'))}</td><td class="n"><b>${U.fmt.num(sum(lines, 'gross'))}</b></td><td class="n">−${U.fmt.num(sum(lines, 'gosi'))}</td><td class="n"><b>${U.fmt.money(sum(lines, 'net'))}</b></td><td></td></tr></tbody></table></div></div>
      <div class="modal-footer"><button class="bt gh" id="${mId}csv"><i class="fa-solid fa-file-csv"></i>CSV</button><button class="bt" data-bs-dismiss="modal">${tr('إغلاق', 'Close')}</button></div></div></div></div>`);
    const el = U.qs('#' + mId), m = new bootstrap.Modal(el);
    U.qs('#' + mId + 'csv').addEventListener('click', () => A.csv('payroll-' + run.month, ['code', 'name', 'basic', 'housing', 'transport', 'gross', 'gosi', 'net'].map(k => ({ k, l: { ar: k, en: k } })), lines));
    U.qsa('[data-slip]', el).forEach(b => b.addEventListener('click', () => OPS.payslip(run, lines[+b.dataset.slip])));
    el.addEventListener('hidden.bs.modal', () => el.remove()); m.show();
  };
  OPS.printDoc = (title, html) => {
    const base = location.origin + location.pathname.replace(/erp\/[^/]*$/, '');
    const s = U.store.get('settings') || {};
    const w = window.open('', '_blank');
    w.document.write(`<!doctype html><html dir="${U.isAr() ? 'rtl' : 'ltr'}"><head><meta charset="utf-8"><title>${e(title)}</title><link rel="stylesheet" href="${base}assets/css/fonts.css"><style>
      body{font-family:'IBM Plex Sans Arabic','Inter',sans-serif;color:#161A22;margin:36px;font-size:13px} h1{font-family:Tajawal;color:#0B1736;margin:0;font-size:22px} .top{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #F7941D;padding-bottom:14px;margin-bottom:18px}
      table{width:100%;border-collapse:collapse;margin-top:12px} th,td{padding:8px 10px;border-bottom:1px solid #eee;text-align:start} th{color:#737A8A;font-size:11px;background:#FCFBF9} .n{text-align:end;font-variant-numeric:tabular-nums} small{color:#737A8A} .tot td{font-weight:700;color:#0B1736}</style></head><body>
      <div class="top"><div><h1>${e(title)}</h1><small>${e(t(s.name))} · ${U.fmt.dateTime(new Date().toISOString())}</small></div><img src="${base}assets/img/brand/logo-dark.png" style="height:60px"></div>${html}<script>onload=()=>print()<\/script></body></html>`);
    w.document.close();
  };
  OPS.payslip = (run, l) => OPS.printDoc(tr('قسيمة راتب', 'Payslip') + ' — ' + run.month, `<p><b>${e(l.name)}</b> · <span>${e(l.code)}</span></p><table><tbody>
    <tr><td>${tr('الراتب الأساسي', 'Basic salary')}</td><td class="n">${U.fmt.money(l.basic)}</td></tr><tr><td>${tr('بدل السكن', 'Housing')}</td><td class="n">${U.fmt.money(l.housing)}</td></tr><tr><td>${tr('بدل النقل', 'Transport')}</td><td class="n">${U.fmt.money(l.transport)}</td></tr>
    <tr class="tot"><td>${tr('الإجمالي', 'Gross')}</td><td class="n">${U.fmt.money(l.gross)}</td></tr><tr><td>${tr('التأمينات الاجتماعية', 'GOSI')}</td><td class="n">−${U.fmt.money(l.gosi)}</td></tr><tr class="tot"><td>${tr('صافي الراتب', 'Net pay')}</td><td class="n">${U.fmt.money(l.net)}</td></tr></tbody></table>`);

  /* ======================================================== REPORTS */

  /* Finance reports: aging / payables / cost control / VAT (server endpoints) */
  OPS.financeReports = () => {
    const root = U.qs('#appContent');
    root.innerHTML = `<div class="pn"><div class="pn-b">${tr('جارٍ تحميل التقارير…', 'Loading reports…')}</div></div>`;
    const get = path => fetch(window.UPC_BOOT.base + 'erp/api/reports/' + path, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(r => r.json());
    const money = v => U.fmt.money(+v || 0);
    const table = (title, icon, cols, rows) => `<div class="pn mt-4"><div class="pn-h"><h3><i class="${icon}"></i>${title}</h3></div><div class="pn-b"><div class="table-responsive"><table class="table mb-0"><thead><tr>${cols.map(c => `<th>${c}</th>`).join('')}</tr></thead><tbody>${rows || `<tr><td colspan="${cols.length}" class="muted">${tr('لا توجد بيانات', 'No data')}</td></tr>`}</tbody></table></div></div></div>`;
    Promise.all([get('aging'), get('payables'), get('project-cost-control'), get('vat-summary')]).then(([aging, pay, cost, vat]) => {
      root.innerHTML =
        table(tr('أعمار الديون (مستحقات العملاء)', 'Receivables aging'), 'fa-solid fa-hourglass-half',
          [tr('العميل', 'Client'), tr('جارٍ', 'Current'), '1-30', '31-60', '61-90', '+90', tr('الإجمالي', 'Total')],
          (aging.clients || []).map(c => `<tr><td>${e(c.client || '—')}</td><td>${money(c.current)}</td><td>${money(c.d1_30)}</td><td>${money(c.d31_60)}</td><td>${money(c.d61_90)}</td><td>${money(c.d90_plus)}</td><td><b>${money(c.total)}</b></td></tr>`).join('')) +
        table(tr('المستحقات للموردين', 'Payables'), 'fa-solid fa-truck-field',
          [tr('المورد', 'Supplier'), tr('أوامر مفتوحة', 'Open POs'), tr('التزامات', 'Commitments'), tr('مستلم بانتظار الدفع', 'Received, awaiting payment')],
          (pay.suppliers || []).map(x => `<tr><td>${e(x.supplier || '—')}</td><td>${x.openOrders}</td><td>${money(x.commitments)}</td><td>${money(x.receivedAwaitingPayment)}</td></tr>`).join('')) +
        table(tr('ضبط تكاليف المشاريع', 'Project cost control'), 'fa-solid fa-diagram-project',
          [tr('المشروع', 'Project'), tr('قيمة العقد', 'Contract'), tr('تغييرات معتمدة', 'Variations'), tr('القيمة المعدلة', 'Revised'), tr('مستخلصات معتمدة', 'Certified'), tr('مفوتر', 'Invoiced'), tr('مدفوع', 'Paid'), tr('مصروفات', 'Expenses'), tr('التزامات شراء', 'PO commitments')],
          (cost.projects || []).map(x => `<tr><td>${e(x.code || '')} ${e(t(x.title))}</td><td>${money(x.contractValue)}</td><td>${money(x.approvedVariations)}</td><td><b>${money(x.revisedValue)}</b></td><td>${money(x.certified)}</td><td>${money(x.invoiced)}</td><td>${money(x.paid)}</td><td>${money(x.expenses)}</td><td>${money(x.poCommitments)}</td></tr>`).join('')) +
        `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-percent"></i>${tr('ملخص ضريبة القيمة المضافة', 'VAT summary')} (${e(vat.from)} → ${e(vat.to)})</h3></div><div class="pn-b">
          <p>${tr('مبيعات خاضعة', 'Taxable sales')}: <b>${money(vat.taxableSales)}</b> · ${tr('ضريبة مخرجات', 'Output VAT')}: <b>${money(vat.outputVat)}</b> · ${tr('ضريبة مدخلات', 'Input VAT')}: <b>${money(vat.inputVat)}</b> · ${tr('الصافي المستحق', 'Net payable')}: <b>${money(vat.netVatPayable)}</b></p></div></div>`;
    }).catch(() => { root.innerHTML = `<div class="pn"><div class="pn-b">${tr('تعذّر تحميل التقارير', 'Could not load reports')}</div></div>`; });
  };

  /* Real-estate reports: inventory / pipeline / collections / commissions / rent due */
  OPS.realEstateReports = () => {
    const root = U.qs('#appContent');
    root.innerHTML = `<div class="pn"><div class="pn-b">${tr('جارٍ تحميل التقارير…', 'Loading reports…')}</div></div>`;
    const get = path => fetch(window.UPC_BOOT.base + 'erp/api/real-estate/reports/' + path, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(r => r.json());
    const money = v => U.fmt.money(+v || 0);
    const table = (title, icon, cols, rows) => `<div class="pn mt-4"><div class="pn-h"><h3><i class="${icon}"></i>${title}</h3></div><div class="pn-b"><div class="table-responsive"><table class="table mb-0"><thead><tr>${cols.map(c => `<th>${c}</th>`).join('')}</tr></thead><tbody>${rows || `<tr><td colspan="${cols.length}" class="muted">${tr('لا توجد بيانات', 'No data')}</td></tr>`}</tbody></table></div></div></div>`;
    Promise.all([get('inventory'), get('pipeline'), get('collections'), get('commissions'), get('rent-due')]).then(([inv, pipe, col, comm, rent]) => {
      root.innerHTML =
        table(tr('المخزون العقاري حسب المشروع', 'Inventory by development'), 'fa-solid fa-building',
          [tr('المشروع', 'Development'), tr('الإجمالي', 'Total'), tr('متاحة', 'Available'), tr('محجوزة', 'Reserved'), tr('مباعة', 'Sold'), tr('مؤجرة', 'Rented'), tr('قيمة المتاح', 'Available value')],
          (inv.developments || []).map(d => `<tr><td>${e(d.development)}</td><td>${d.total}</td><td>${d.byStatus.available}</td><td>${d.byStatus.reserved}</td><td>${d.byStatus.sold}</td><td>${d.byStatus.rented}</td><td><b>${money(d.availableValue)}</b></td></tr>`).join('')) +
        `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-diagram-next"></i>${tr('مسار المبيعات', 'Sales pipeline')}</h3></div><div class="pn-b">
          <p>${tr('حجوزات نشطة', 'Active reservations')}: <b>${pipe.reservationsByStatus.active}</b> · ${tr('تم تحويلها', 'Converted')}: <b>${pipe.reservationsByStatus.converted}</b> · ${tr('نسبة التحويل', 'Conversion')}: <b>${pipe.conversionRate ?? '—'}%</b> · ${tr('عقود بيع', 'Sales')}: <b>${pipe.salesCount}</b> · ${tr('قيمة المبيعات', 'Sales value')}: <b>${money(pipe.salesValue)}</b></p></div></div>` +
        `<div class="pn mt-4"><div class="pn-h"><h3><i class="fa-solid fa-wallet"></i>${tr('التحصيلات', 'Collections')} (${e(col.month)})</h3></div><div class="pn-b">
          <p>${tr('مستحق هذا الشهر', 'Due this month')}: <b>${money(col.dueThisMonth)}</b> · ${tr('المتبقي منه', 'Remaining')}: <b>${money(col.dueThisMonthRemaining)}</b> · ${tr('متأخر', 'Overdue')}: <b>${money(col.overdueTotal)}</b> (${col.overdueCount}) · ${tr('تم تحصيله هذا الشهر', 'Collected this month')}: <b>${money(col.collectedThisMonth)}</b> · ${tr('إجمالي المحصّل', 'Collected total')}: <b>${money(col.collectedTotal)}</b></p></div></div>` +
        table(tr('الأقساط المتأخرة', 'Overdue installments'), 'fa-solid fa-triangle-exclamation',
          [tr('الوحدة', 'Unit'), tr('العميل', 'Client'), tr('الاستحقاق', 'Due'), tr('المتبقي', 'Remaining')],
          (col.overdue || []).map(x => `<tr><td class="en">${e(x.unitCode || '—')}</td><td>${e(x.clientName || '—')}</td><td>${U.fmt.date(x.dueDate)}</td><td><b>${money(x.remaining)}</b></td></tr>`).join('')) +
        table(tr('عمولات الوسطاء', 'Broker commissions'), 'fa-solid fa-percent',
          [tr('الوسيط', 'Broker'), tr('قيد الانتظار', 'Pending'), tr('معتمدة', 'Approved'), tr('مدفوعة', 'Paid')],
          (comm.brokers || []).map(b => `<tr><td>${e(b.broker || '—')}</td><td>${money(b.pending)}</td><td>${money(b.approved)}</td><td>${money(b.paid)}</td></tr>`).join('')) +
        table(tr('إيجارات مستحقة قريبًا', 'Rent due'), 'fa-solid fa-key',
          [tr('الوحدة', 'Unit'), tr('المستأجر', 'Tenant'), tr('الإيجار', 'Rent'), tr('الدورية', 'Frequency'), tr('الاستحقاق القادم', 'Next due')],
          (rent.leases || []).map(l => `<tr><td class="en">${e(l.unitCode || '—')}</td><td>${e(l.clientName || '—')}</td><td>${money(l.rent)}</td><td>${e(l.frequency)}</td><td>${l.nextDueDate ? U.fmt.date(l.nextDueDate) : '—'}</td></tr>`).join(''));
    }).catch(() => { root.innerHTML = `<div class="pn"><div class="pn-b">${tr('تعذّر تحميل التقارير', 'Could not load reports')}</div></div>`; });
  };

  OPS.reports = () => {
    const root = U.qs('#appContent');
    const REP = [
      { id: 'projects', icon: 'fa-solid fa-diagram-project', t: L('حالة المشاريع', 'Project status'), d: L('الإنجاز والقيمة والتكلفة والهامش لكل مشروع.', 'Progress, value, cost and margin per project.'),
        rows: () => U.store.all('jobs').map(j => ({ code: j.code, title: t(j.title), client: jobClient(j), status: t((A.OPT.job.find(x => x.v === j.status) || {}).l), progress: (+j.progress || 0) + '%', value: j.value || 0, cost: j.cost || 0, margin: (j.value || 0) - (j.cost || 0), end: j.end })),
        cols: [['code', 'الكود', 'Code'], ['title', 'المشروع', 'Project'], ['client', 'العميل', 'Client'], ['status', 'الحالة', 'Status'], ['progress', 'الإنجاز', 'Progress'], ['value', 'القيمة', 'Value', 1], ['cost', 'التكلفة', 'Cost', 1], ['margin', 'الهامش', 'Margin', 1], ['end', 'التسليم', 'Handover']] },
      { id: 'aging', icon: 'fa-solid fa-hourglass', t: L('أعمار الديون', 'Receivables aging'), d: L('الفواتير المفتوحة مصنفة حسب أيام التأخير.', 'Open invoices bucketed by days past due.'),
        rows: () => U.store.all('invoices').filter(i => (i.total || 0) > (i.paid || 0) && !['cancelled', 'draft'].includes(i.status)).map(i => { const d = daysBetween(i.dueDate, today()); return { number: i.number, client: A.clientName(i.clientId), due: i.dueDate, days: Math.max(0, d), bucket: d <= 0 ? tr('لم يستحق', 'Not due') : d <= 30 ? '1–30' : d <= 60 ? '31–60' : d <= 90 ? '61–90' : '90+', balance: i.total - i.paid }; }),
        cols: [['number', 'الفاتورة', 'Invoice'], ['client', 'العميل', 'Client'], ['due', 'الاستحقاق', 'Due'], ['days', 'أيام التأخير', 'Days late'], ['bucket', 'الفئة', 'Bucket'], ['balance', 'الرصيد', 'Balance', 1]] },
      { id: 'payroll', icon: 'fa-solid fa-money-bill-wave', t: L('ملخص الرواتب', 'Payroll summary'), d: L('الرواتب الحالية لكل موظف مع التأمينات والصافي.', 'Current pay per employee with GOSI and net.'),
        rows: () => OPS.payLines(), cols: [['code', 'الرقم', 'No.'], ['name', 'الموظف', 'Employee'], ['basic', 'الأساسي', 'Basic', 1], ['housing', 'السكن', 'Housing', 1], ['transport', 'النقل', 'Transport', 1], ['gross', 'الإجمالي', 'Gross', 1], ['gosi', 'التأمينات', 'GOSI', 1], ['net', 'الصافي', 'Net', 1]] },
      { id: 'crm', icon: 'fa-solid fa-diagram-next', t: L('مسار الصفقات CRM', 'CRM pipeline'), d: L('الصفقات حسب المرحلة مع القيمة المرجحة بالاحتمالية.', 'Deals by stage with probability-weighted value.'),
        rows: () => U.store.all('deals').map(d => ({ title: d.title, company: d.company, stage: t((A.OPT.stage.find(x => x.v === d.stage) || {}).l), value: d.value || 0, probability: (d.probability || 0) + '%', weighted: Math.round((d.value || 0) * (d.probability || 0) / 100), owner: A.userName(d.owner), close: d.close })),
        cols: [['title', 'الصفقة', 'Deal'], ['company', 'الشركة', 'Company'], ['stage', 'المرحلة', 'Stage'], ['value', 'القيمة', 'Value', 1], ['probability', 'الاحتمالية', 'Prob.'], ['weighted', 'المرجحة', 'Weighted', 1], ['owner', 'المسؤول', 'Owner'], ['close', 'الإغلاق المتوقع', 'Expected close']] },
      { id: 'inventory', icon: 'fa-solid fa-boxes-stacked', t: L('تقييم المخزون', 'Inventory valuation'), d: L('الكميات والتكلفة والقيمة مع الأصناف تحت حد الطلب.', 'Quantities, cost and value with below-reorder items.'),
        rows: () => U.store.all('inventory').map(i => ({ sku: i.sku, name: i.name, warehouse: i.warehouse, qty: i.qty, min: i.min, cost: i.cost, value: (+i.qty || 0) * (+i.cost || 0), flag: +i.qty <= +i.min ? tr('منخفض', 'LOW') : '' })),
        cols: [['sku', 'الكود', 'SKU'], ['name', 'الصنف', 'Item'], ['warehouse', 'المستودع', 'Warehouse'], ['qty', 'الكمية', 'Qty'], ['min', 'حد الطلب', 'Reorder'], ['cost', 'التكلفة', 'Cost', 1], ['value', 'القيمة', 'Value', 1], ['flag', 'تنبيه', 'Flag']] },
      { id: 'hse', icon: 'fa-solid fa-helmet-safety', t: L('ملخص السلامة HSE', 'HSE summary'), d: L('الملاحظات والحوادث وأحاديث السلامة لكل مشروع.', 'Observations, incidents and toolbox talks per project.'),
        rows: () => U.store.all('safety').map(h => ({ number: h.number, project: jobName(h.jobId), type: t((X.hseType.find(x => x.v === h.type) || {}).l), title: h.title, date: h.date, severity: t((A.OPT.severity.find(x => x.v === h.severity) || {}).l), status: t((X.openClosed.find(x => x.v === h.status) || {}).l) })),
        cols: [['number', 'الرقم', 'No.'], ['project', 'المشروع', 'Project'], ['type', 'النوع', 'Type'], ['title', 'الوصف', 'Description'], ['date', 'التاريخ', 'Date'], ['severity', 'الخطورة', 'Severity'], ['status', 'الحالة', 'Status']] }
    ];
    root.innerHTML = A.head({ icon: 'fa-solid fa-chart-column', title: L('التقارير', 'Reports'), sub: L('تقارير جاهزة للطباعة أو التصدير إلى Excel (CSV).', 'Ready-made reports to print or export to Excel (CSV).') }) +
      `<div class="rep-grid">${REP.map(r => `<div class="pn rep-card"><div class="pn-b"><span class="rep-ic"><i class="${r.icon}"></i></span><h3>${e(t(r.t))}</h3><p class="muted">${e(t(r.d))}</p><div class="d-flex gap-2 mt-auto"><button class="bt sm" data-print="${r.id}"><i class="fa-solid fa-print"></i>${tr('طباعة', 'Print')}</button><button class="bt sm gh" data-csv="${r.id}"><i class="fa-solid fa-file-csv"></i>CSV</button><button class="bt sm gh" data-view="${r.id}"><i class="fa-solid fa-eye"></i>${tr('معاينة', 'Preview')}</button></div></div></div>`).join('')}</div><div id="repView" class="mt-4"></div>`;
    const get = id => REP.find(r => String(r.id) === String(id));
    const fmt = (c, v) => (c[3] ? U.fmt.money(v) : (/^\d{4}-\d{2}-\d{2}$/.test(v) ? U.fmt.date(v) : v ?? ''));
    const table = r => { const rows = r.rows(); return `<table class="tbl"><thead><tr>${r.cols.map(c => `<th class="${c[3] ? 'n' : ''}">${e(tr(c[1], c[2]))}</th>`).join('')}</tr></thead><tbody>${rows.map(x => `<tr>${r.cols.map(c => `<td class="${c[3] ? 'n' : ''}">${e(fmt(c, x[c[0]]))}</td>`).join('')}</tr>`).join('')}${rows.length && r.cols.some(c => c[3]) ? `<tr class="tot" style="background:var(--sand)">${r.cols.map((c, i) => `<td class="${c[3] ? 'n' : ''}"><b>${i === 0 ? tr('الإجمالي', 'Total') : c[3] ? e(U.fmt.money(sum(rows, c[0]))) : ''}</b></td>`).join('')}</tr>` : ''}</tbody></table>`; };
    U.qsa('[data-print]').forEach(b => b.addEventListener('click', () => { const r = get(b.dataset.print); OPS.printDoc(t(r.t), table(r)); }));
    U.qsa('[data-csv]').forEach(b => b.addEventListener('click', () => { const r = get(b.dataset.csv); A.csv('report-' + r.id, r.cols.map(c => ({ k: c[0], l: L(c[1], c[2]) })), r.rows()); }));
    U.qsa('[data-view]').forEach(b => b.addEventListener('click', () => { const r = get(b.dataset.view); U.qs('#repView').innerHTML = `<div class="pn"><div class="pn-h"><h3><i class="${r.icon}"></i>${e(t(r.t))}</h3><span class="muted">${r.rows().length} ${tr('سجل', 'rows')}</span></div><div class="tw">${table(r)}</div></div>`; U.qs('#repView').scrollIntoView({ behavior: 'smooth' }); }));
  };

  /* ======================================================== ROLES MATRIX */
  OPS.roles = () => {
    const root = U.qs('#appContent');
    const roles = U.store.all('roles');
    const has = (r, id) => (r.modules || []).includes('*') || (r.modules || []).includes(id) || (r.modules || []).some(x => id.startsWith(x + '-'));
    root.innerHTML = A.head({ icon: 'fa-solid fa-user-shield', title: L('الأدوار والصلاحيات', 'Roles & permissions'), sub: L('حدد الوحدات المتاحة لكل دور. "وصول كامل" يمنح كل الوحدات الحالية والمستقبلية.', 'Choose the modules each role can open. "Full access" grants every current and future module.'),
      actions: `<button class="bt gh" id="addRole"><i class="fa-solid fa-plus"></i><span>${tr('دور جديد', 'New role')}</span></button><button class="bt or" id="saveRoles"><i class="fa-solid fa-floppy-disk"></i><span>${tr('حفظ الصلاحيات', 'Save permissions')}</span></button>` }) +
      `<div class="pn"><div class="tw roles-matrix"><table class="tbl"><thead><tr><th>${tr('الوحدة', 'Module')}</th>${roles.map(r => `<th class="text-center"><div>${e(t(r.name))}</div><small class="muted">${U.store.where('users', u => u.role === r.id).length} ${tr('مستخدم', 'users')}</small></th>`).join('')}</tr>
        <tr class="full-row"><th>${tr('وصول كامل (*)', 'Full access (*)')}</th>${roles.map(r => `<th class="text-center"><label class="sw justify-content-center"><input type="checkbox" data-full="${e(r.id)}" ${(r.modules || []).includes('*') ? 'checked' : ''} ${r.id === 'admin' ? 'disabled' : ''}><span class="tr"></span></label></th>`).join('')}</tr></thead><tbody>
        ${A.NAV.erp.map(sec => `<tr class="sec-row"><td colspan="${roles.length + 1}"><b>${e(t(sec.sec))}</b></td></tr>${sec.items.map(it => `<tr><td><i class="${it[1]} me-2" style="color:var(--orange)"></i>${e(tr(it[2], it[3]))} <small class="muted en">${it[0]}</small></td>${roles.map(r => `<td class="text-center"><input type="checkbox" class="cbx" data-r="${e(r.id)}" data-m="${it[0]}" ${has(r, it[0]) ? 'checked' : ''} ${(r.modules || []).includes('*') ? 'disabled' : ''}></td>`).join('')}</tr>`).join('')}`).join('')}
      </tbody></table></div></div>`;
    U.qsa('[data-full]').forEach(c => c.addEventListener('change', () => U.qsa(`[data-r="${c.dataset.full}"]`).forEach(x => { x.disabled = c.checked; if (c.checked) x.checked = true; })));
    U.qs('#saveRoles').addEventListener('click', () => {
      U.store.set('roles', roles.map(r => { if (r.id === 'admin') return r; const full = U.qs(`[data-full="${r.id}"]`).checked; return Object.assign({}, r, { modules: full ? ['*'] : U.qsa(`[data-r="${r.id}"]:checked`).map(x => x.dataset.m) }); }));
      U.toast(tr('تم حفظ الصلاحيات', 'Permissions saved'));
    });
    U.qs('#addRole').addEventListener('click', async () => {
      const v = await A.formModal({ title: tr('دور جديد', 'New role'), icon: 'fa-solid fa-user-shield', size: 'md', fields: [{ k: 'id', l: L('المعرف (إنجليزي)', 'ID (latin)'), req: true, ltr: true }, { k: 'name', l: L('اسم الدور', 'Role name'), type: 'bi', req: true }] });
      if (!v) return; v.id = v.id.toLowerCase().replace(/[^a-z0-9-]/g, '-'); if (U.store.find('roles', v.id)) return U.alert(tr('المعرف مستخدم', 'ID already exists'), '', 'error');
      U.store.set('roles', U.store.all('roles').concat([{ id: v.id, name: v.name, modules: ['dashboard', 'notifications'] }])); OPS.roles();
    });
  };

  /* ======================================================== SETTINGS */
  OPS.settings = () => {
    const root = U.qs('#appContent');
    const c = U.store.get('company') || {};
    const fields = [
      { k: 'vatRate', l: L('نسبة الضريبة %', 'VAT rate %'), type: 'number' }, { k: 'currency', l: L('العملة', 'Currency'), ltr: true },
      { k: 'vatNo', l: L('الرقم الضريبي', 'VAT number'), ltr: true }, { k: 'invoicePrefix', l: L('بادئة الفواتير', 'Invoice prefix'), ltr: true },
      { k: 'bank', l: L('البنك', 'Bank') }, { k: 'iban', l: L('رقم الآيبان', 'IBAN'), ltr: true },
      { k: 'workingHours', l: L('ساعات العمل', 'Working hours'), ltr: true }, { k: 'weekend', l: L('العطلة الأسبوعية', 'Weekend'), ltr: true },
      { k: 'fiscalYearStart', l: L('بداية السنة المالية (شهر-يوم)', 'Fiscal year start (MM-DD)'), ltr: true }
    ];
    const st = (U.api('GET', 'erp/system/stats') || {}).data || { tables: {}, records: 0, uploads: { files: 0, bytes: 0 }, app: {} };
    root.innerHTML = A.head({ icon: 'fa-solid fa-gear', title: L('إعدادات النظام', 'System settings'), sub: L('إعدادات الشركة المالية والتشغيلية وأدوات البيانات. (هوية الموقع من "إدارة الموقع ← الهوية والإعدادات")', 'Company financial & operational settings and data tools. (Website identity lives in "Website → Identity & settings")') }) +
      `<div class="grid-2"><form class="pn" id="cForm" novalidate><div class="pn-h"><h3><i class="fa-solid fa-building"></i>${tr('بيانات الشركة المالية', 'Company finance settings')}</h3><button class="bt sm or" type="submit"><i class="fa-solid fa-check"></i>${tr('حفظ', 'Save')}</button></div><div class="pn-b"><div class="row gx-3">${fields.map(f => A.fieldHTML(f, c[f.k])).join('')}</div></div></form>
      <div class="gap-y">
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-database"></i>${tr('البيانات', 'Data')}</h3></div><div class="pn-b">
          <p class="muted" style="font-size:.85rem">${tr('كل البيانات محفوظة في قاعدة بيانات MySQL على الخادم. النسخة الاحتياطية الكاملة للخادم تتم عبر mysqldump؛ ويمكنك هنا تنزيل نسخة JSON من كل الجداول.', 'All data is stored in the server MySQL database. Full server backups use mysqldump; here you can download a JSON copy of every table.')}</p>
          <dl class="dl mb-3"><dt>${tr('إجمالي السجلات', 'Total records')}</dt><dd class="num">${U.fmt.num(st.records)}</dd><dt>${tr('الملفات المرفوعة', 'Uploaded files')}</dt><dd class="num">${U.fmt.num(st.uploads.files)} · ${U.fmt.num(Math.round(st.uploads.bytes / 1024))} KB</dd></dl>
          <div class="d-grid gap-2"><button class="bt" id="backupBtn"><i class="fa-solid fa-download"></i>${tr('تنزيل نسخة احتياطية مشفرة', 'Download encrypted backup')}</button>
          <button class="bt gh" id="clearCache"><i class="fa-solid fa-broom"></i>${tr('مسح ذاكرة التخزين المؤقت للنظام', 'Clear application cache')}</button></div>
        </div></div>
        <div class="pn"><div class="pn-h"><h3><i class="fa-solid fa-circle-info"></i>${tr('عن النظام', 'About')}</h3></div><div class="pn-b"><dl class="dl"><dt>${tr('الإصدار', 'Version')}</dt><dd class="en">UPC Platform 1.0 · Laravel ${e(st.app.laravel || '')} · PHP ${e(st.app.php || '')}</dd><dt>${tr('الخادم المقترح', 'Planned backend')}</dt><dd class="en">Laravel 12 · MySQL</dd><dt>${tr('المستخدم', 'Signed in')}</dt><dd>${e((A.user() || {}).name)}</dd></dl></div></div>
      </div></div>`;
    A.bindFormWidgets(root);
    U.qs('#cForm').addEventListener('submit', ev => { ev.preventDefault(); const v = A.readForm(ev.target, fields, c); if (!v) return; U.store.set('company', v); U.toast(tr('تم الحفظ', 'Saved')); });
    U.qs('#backupBtn').addEventListener('click', () => U.reauthForm('erp/system/backup', 'BACKUP'));
    U.qs('#clearCache').addEventListener('click', () => { const creds = U.reauth('CLEAR'); if (!creds) return; const r = U.api('POST', 'erp/system/clear-cache', creds); r.ok ? U.toast(tr('تم مسح ذاكرة التخزين المؤقت', 'Cache cleared')) : U.apiFail(r); });
  };
})(window.UPC);
