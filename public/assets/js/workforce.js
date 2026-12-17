/* Sprint 8 workforce pages: dashboard, my work (self-service), my crew (supervisor) */
(function (U) {
  'use strict';
  const A = U.app, e = U.esc, tr = U.tr;
  const W = (window.WF = {});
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
  const typeLabel = t => ({ engineer: tr('مهندس', 'Engineer'), supervisor: tr('مشرف', 'Supervisor'), technician: tr('فني', 'Technician'), worker: tr('عامل', 'Worker'), driver: tr('سائق', 'Driver'), admin: tr('إداري', 'Admin'), other: tr('أخرى', 'Other') }[t] || t || '—');
  const mins = m => Math.floor((+m || 0) / 60) + tr('س ', 'h ') + ((+m || 0) % 60) + tr('د', 'm');
  const panel = (title, body) => `<div class="pn mb-3"><div class="pn-h"><h3>${title}</h3></div><div class="pn-b">${body}</div></div>`;

  /* ------------------------------------------------ dashboard */
  W.dashboard = function () {
    const d = api('GET', 'workforce/dashboard');
    if (!d) return;
    const expiry = api('GET', 'workforce/expiry-alerts?days=60');
    const overdue = api('GET', 'workforce/custody/overdue');
    document.querySelector('#appContent').innerHTML = `
      ${head('fa-solid fa-helmet-safety', tr('لوحة القوى العاملة', 'Workforce dashboard'), tr('المهندسون والمشرفون والفنيون والعمال — الحضور والمهام والشهادات والعهد في مكان واحد.', 'Engineers, supervisors, technicians and workers — attendance, tasks, certifications and custody in one place.'))}
      <div class="kpis">
        ${kpi('fa-solid fa-users', tr('القوى العاملة النشطة', 'Active workforce'), d.headcount, true)}
        ${kpi('fa-solid fa-user-clock', tr('حضور اليوم', 'Attendance today'), d.attendanceToday.percent + '%')}
        ${kpi('fa-solid fa-list-check', tr('مهام مفتوحة', 'Open tasks'), d.openTasks)}
        ${kpi('fa-solid fa-triangle-exclamation', tr('مهام متأخرة', 'Overdue tasks'), d.overdueTasks)}
        ${kpi('fa-solid fa-certificate', tr('شهادات تنتهي قريبًا', 'Certs expiring'), d.expiringCerts)}
        ${kpi('fa-solid fa-toolbox', tr('عهد متأخرة', 'Overdue custody'), d.overdueCustody)}
        ${kpi('fa-solid fa-people-group', tr('فرق نشطة', 'Active crews'), d.crews)}
        ${kpi('fa-solid fa-stamp', tr('اعتمادات معلقة', 'Pending approvals'), d.pendingApprovals)}
      </div>
      ${panel(tr('التوزيع حسب النوع', 'Headcount by type'), table(
        [tr('النوع', 'Type'), tr('العدد', 'Count')],
        Object.entries(d.byType || {}).map(([k, v]) => `<tr><td>${typeLabel(k)}</td><td>${v}</td></tr>`)))}
      ${panel(tr('شهادات تنتهي خلال 60 يومًا', 'Certifications expiring within 60 days'), table(
        [tr('الموظف', 'Employee'), tr('الشهادة', 'Certification'), tr('الانتهاء', 'Expiry'), tr('المتبقي', 'Days left')],
        (expiry?.data || []).map(x => `<tr><td>${e(x.name || '')} <small class="en">${e(x.code || '')}</small></td><td>${e(x.label)}</td><td>${e(x.expiryDate)}</td><td>${x.daysLeft}</td></tr>`)))}
      ${panel(tr('عهد متأخرة', 'Overdue custody'), table(
        [tr('الموظف', 'Employee'), tr('الصنف', 'Item'), tr('النوع', 'Type'), tr('الاستحقاق', 'Due'), tr('أيام التأخير', 'Days overdue')],
        (overdue?.data || []).map(x => `<tr><td>${e(x.employeeName || '')}</td><td>${e(x.itemName)}</td><td>${e(x.itemType)}</td><td>${e(x.dueOn)}</td><td>${x.daysOverdue}</td></tr>`)))}`;
  };

  /* ------------------------------------------------ my work (self-service) */
  W.myWork = function () {
    const me = api('GET', 'workforce/me');
    if (!me) return;
    const tasks = api('GET', 'workforce/me/tasks')?.data || [];
    const att = api('GET', 'workforce/me/attendance');
    const slips = api('GET', 'workforce/me/payslips')?.data || [];
    const leaves = api('GET', 'workforce/me/leaves');
    const custody = api('GET', 'workforce/me/custody')?.data || [];
    const docs = api('GET', 'workforce/me/documents');
    const emp = me.employee;
    document.querySelector('#appContent').innerHTML = `
      ${head('fa-solid fa-user-check', tr('عملي', 'My work'), tr('خدمة ذاتية: مهامك وحضورك ورواتبك وإجازاتك وعهدك — سجلاتك أنت فقط.', 'Self-service: your tasks, attendance, payslips, leave and custody — your records only.'))}
      <div class="kpis">
        ${kpi('fa-solid fa-id-badge', e(emp.name), typeLabel(emp.workforceType) + (emp.trade ? ' · ' + e(emp.trade) : ''), true)}
        ${kpi('fa-solid fa-list-check', tr('مهام مفتوحة', 'Open tasks'), me.openTasks)}
        ${kpi('fa-solid fa-plane-departure', tr('رصيد الإجازة', 'Leave balance'), emp.leaveBalance + ' / ' + emp.leaveEntitlement)}
        ${kpi('fa-solid fa-toolbox', tr('عهد بعهدتي', 'Custody items'), me.custodyItems)}
        ${kpi('fa-solid fa-file-circle-exclamation', tr('مستندات تنتهي قريبًا', 'Documents expiring'), me.expiringDocuments)}
      </div>
      ${panel(tr('حضور اليوم', "Today's attendance"), `
        <p>${me.attendanceToday
          ? tr('الدخول', 'In') + ': <b class="en">' + e(me.attendanceToday.checkIn || '—') + '</b> · ' + tr('الخروج', 'Out') + ': <b class="en">' + e(me.attendanceToday.checkOut || '—') + '</b> · ' + tr('الحالة', 'Status') + ': ' + e(me.attendanceToday.status) + ' · ' + tr('العمل', 'Worked') + ': ' + mins(me.attendanceToday.workedMinutes)
          : tr('لم تسجّل حضور اليوم بعد.', 'You have not checked in today.')}</p>
        <div class="d-flex gap-2">
          <button class="bt or" id="wfIn"><i class="fa-solid fa-right-to-bracket"></i>${tr('تسجيل دخول', 'Check in')}</button>
          <button class="bt gh" id="wfOut"><i class="fa-solid fa-right-from-bracket"></i>${tr('تسجيل خروج', 'Check out')}</button>
        </div>`)}
      ${panel(tr('مهامي', 'My tasks'), table(
        [tr('المهمة', 'Task'), tr('الأولوية', 'Priority'), tr('الاستحقاق', 'Due'), tr('الحالة', 'Status'), ''],
        tasks.map(t => `<tr><td>${e(t.title)}</td><td>${e(t.priority)}</td><td>${e(t.dueDate || '—')}</td><td>${e(t.status)}</td>
          <td>${t.status !== 'done' ? `<button class="bt sm or" data-complete="${t.id}">${tr('إنجاز', 'Complete')}</button>` : ''}</td></tr>`)))}
      ${panel(tr('حضور الشهر', 'Attendance this month'), `
        <p>${tr('حاضر', 'Present')}: <b>${att?.summary.present ?? 0}</b> · ${tr('متأخر', 'Late')}: <b>${att?.summary.late ?? 0}</b> · ${tr('غائب', 'Absent')}: <b>${att?.summary.absent ?? 0}</b> · ${tr('ساعات العمل', 'Worked')}: <b>${mins(att?.summary.workedMinutes)}</b> · ${tr('إضافي', 'Overtime')}: <b>${mins(att?.summary.overtimeMinutes)}</b></p>`)}
      ${panel(tr('كشوف الراتب', 'My payslips'), table(
        [tr('الشهر', 'Month'), tr('الأساسي', 'Basic'), tr('إضافي', 'Overtime'), tr('خصومات', 'Deductions'), tr('الصافي', 'Net')],
        slips.map(s => `<tr><td class="en">${e(s.month || '')}</td><td>${U.fmt.money(s.basic)}</td><td>${U.fmt.money(s.overtime)}</td><td>${U.fmt.money(s.deductions)}</td><td><b>${U.fmt.money(s.net)}</b></td></tr>`)))}
      ${panel(tr('إجازاتي', 'My leave'), `
        ${table([tr('النوع', 'Type'), tr('من', 'From'), tr('إلى', 'To'), tr('أيام', 'Days'), tr('الحالة', 'Status')],
          (leaves?.data || []).map(l => `<tr><td>${e(l.type)}</td><td>${e(l.from)}</td><td>${e(l.to)}</td><td>${l.days}</td><td>${e(l.status)}</td></tr>`))}
        <div class="row g-2 mt-2">
          <div class="col-md-3"><label class="fl">${tr('النوع', 'Type')}</label>
            <select class="fc" id="lvType"><option value="annual">${tr('سنوية', 'Annual')}</option><option value="sick">${tr('مرضية', 'Sick')}</option><option value="emergency">${tr('طارئة', 'Emergency')}</option><option value="unpaid">${tr('بدون راتب', 'Unpaid')}</option></select></div>
          <div class="col-md-3"><label class="fl">${tr('من', 'From')}</label><input class="fc" type="date" id="lvFrom"></div>
          <div class="col-md-3"><label class="fl">${tr('إلى', 'To')}</label><input class="fc" type="date" id="lvTo"></div>
          <div class="col-md-3 d-flex align-items-end"><button class="bt or" id="lvSend">${tr('تقديم طلب إجازة', 'Request leave')}</button></div>
        </div>`)}
      ${panel(tr('العهد بعهدتي', 'My custody'), table(
        [tr('الصنف', 'Item'), tr('النوع', 'Type'), tr('الصرف', 'Issued'), tr('الاستحقاق', 'Due'), tr('الحالة', 'Status')],
        custody.map(c => `<tr><td>${e(c.itemName)}</td><td>${e(c.itemType)}</td><td>${e(c.issuedOn || '—')}</td><td>${e(c.dueOn || '—')}</td><td>${e(c.displayStatus)}</td></tr>`)))}
      ${panel(tr('مستنداتي وشهاداتي', 'My documents & certifications'), table(
        [tr('المستند / الشهادة', 'Document / certification'), tr('الانتهاء', 'Expiry')],
        [...(docs?.documents || []).map(d => `<tr><td>${e(d.label)}</td><td>${e(d.expiryDate)}</td></tr>`),
         ...(docs?.skills || []).map(s => `<tr><td>${e(s.skill)}${s.certNumber ? ' <small class="en">' + e(s.certNumber) + '</small>' : ''}</td><td>${e(s.expiresOn || '—')}</td></tr>`)]))}`;
    const punch = path => { if (api('POST', path, {})) location.reload(); };
    document.querySelector('#wfIn')?.addEventListener('click', () => punch('workforce/me/check-in'));
    document.querySelector('#wfOut')?.addEventListener('click', () => punch('workforce/me/check-out'));
    document.querySelectorAll('[data-complete]').forEach(b => b.addEventListener('click', () => {
      if (api('POST', 'workforce/tasks/' + b.dataset.complete + '/complete', {})) location.reload();
    }));
    document.querySelector('#lvSend')?.addEventListener('click', () => {
      const body = { type: document.querySelector('#lvType').value, from: document.querySelector('#lvFrom').value, to: document.querySelector('#lvTo').value };
      if (api('POST', 'workforce/me/leaves', body)) location.reload();
    });
  };

  /* ------------------------------------------------ my crew (supervisor) */
  W.myCrew = function () {
    const d = api('GET', 'workforce/my-crew');
    if (!d) return;
    const crews = U.store.all('crews');
    document.querySelector('#appContent').innerHTML = `
      ${head('fa-solid fa-people-group', tr('فريقي اليوم', 'My crew today'), tr('مرؤوسوك المباشرون وأعضاء فرقك: الحضور والمهام والاعتمادات المعلقة.', 'Your direct reports and crew members: attendance, tasks and pending approvals.'))}
      <div class="kpis">
        ${kpi('fa-solid fa-users', tr('أعضاء الفريق', 'Team members'), d.data.length, true)}
        ${kpi('fa-solid fa-user-clock', tr('حضور بانتظار الاعتماد', 'Attendance to approve'), d.pendingApprovals.attendance)}
        ${kpi('fa-solid fa-business-time', tr('ساعات بانتظار الاعتماد', 'Timesheets to approve'), d.pendingApprovals.timesheets)}
        ${kpi('fa-solid fa-plane-departure', tr('إجازات بانتظار القرار', 'Leaves to decide'), d.pendingApprovals.leaves)}
      </div>
      ${panel(tr('تسجيل حضور جماعي', 'Bulk attendance entry'), `
        <div class="row g-2">
          <div class="col-md-3"><label class="fl">${tr('التاريخ', 'Date')}</label><input class="fc" type="date" id="baDate" value="${e(d.date)}"></div>
          <div class="col-md-3"><label class="fl">${tr('الفريق', 'Crew')}</label>
            <select class="fc" id="baCrew"><option value="">${tr('— كل فريقي —', '— my whole team —')}</option>${crews.map(c => `<option value="${c.id}">${e(c.name)}</option>`).join('')}</select></div>
          <div class="col-md-2"><label class="fl">${tr('الحالة', 'Status')}</label>
            <select class="fc" id="baStatus"><option value="present">${tr('حاضر', 'Present')}</option><option value="late">${tr('متأخر', 'Late')}</option><option value="absent">${tr('غائب', 'Absent')}</option><option value="half_day">${tr('نصف يوم', 'Half day')}</option></select></div>
          <div class="col-md-2"><label class="fl">${tr('الدخول', 'Check-in')}</label><input class="fc" type="time" id="baIn" value="07:00"></div>
          <div class="col-md-2"><label class="fl">${tr('الخروج', 'Check-out')}</label><input class="fc" type="time" id="baOut" value="15:00"></div>
        </div>
        <button class="bt or mt-2" id="baSend"><i class="fa-solid fa-user-clock"></i>${tr('تسجيل الحضور', 'Record attendance')}</button>`)}
      ${panel(tr('الفريق اليوم', 'Team today'), table(
        [tr('الموظف', 'Employee'), tr('النوع / المهنة', 'Type / trade'), tr('حضور اليوم', 'Attendance today'), tr('تأخير', 'Late'), tr('إضافي', 'Overtime'), tr('مهام مفتوحة', 'Open tasks'), ''],
        d.data.map(x => `<tr><td>${e(x.name)} <small class="en">${e(x.code || '')}</small></td>
          <td>${typeLabel(x.workforceType)}${x.trade ? ' · ' + e(x.trade) : ''}</td>
          <td>${x.attendanceToday ? e(x.attendanceToday.status) + ' (' + e(x.attendanceToday.approvalStatus) + ')' : '—'}</td>
          <td>${x.attendanceToday ? mins(x.attendanceToday.lateMinutes) : '—'}</td>
          <td>${x.attendanceToday ? mins(x.attendanceToday.overtimeMinutes) : '—'}</td>
          <td>${x.openTasks}</td>
          <td>${x.attendanceToday && x.attendanceToday.approvalStatus === 'draft'
            ? `<button class="bt sm or" data-approve="${x.attendanceToday.id}">${tr('اعتماد', 'Approve')}</button>` : ''}
            ${x.attendanceToday && x.attendanceToday.approvalStatus === 'approved'
            ? `<button class="bt sm gh" data-lock="${x.attendanceToday.id}">${tr('قفل', 'Lock')}</button>` : ''}</td></tr>`)))}
      ${panel(tr('مهام الفريق', 'Team tasks'), table(
        [tr('المهمة', 'Task'), tr('الأولوية', 'Priority'), tr('الاستحقاق', 'Due'), tr('الحالة', 'Status')],
        (d.tasks || []).map(t => `<tr><td>${e(t.title)}</td><td>${e(t.priority)}</td><td>${e(t.dueDate || '—')}</td><td>${e(t.status)}</td></tr>`)))}`;
    document.querySelector('#baSend')?.addEventListener('click', () => {
      const crewId = document.querySelector('#baCrew').value;
      const body = { date: document.querySelector('#baDate').value, status: document.querySelector('#baStatus').value,
        checkIn: document.querySelector('#baIn').value, checkOut: document.querySelector('#baOut').value };
      if (crewId) body.crewId = +crewId; else body.employeeIds = d.data.map(x => x.id);
      if (api('POST', 'workforce/attendance/bulk', body)) location.reload();
    });
    document.querySelectorAll('[data-approve]').forEach(b => b.addEventListener('click', () => {
      if (api('POST', 'workforce/attendance/' + b.dataset.approve + '/approve', {})) location.reload();
    }));
    document.querySelectorAll('[data-lock]').forEach(b => b.addEventListener('click', () => {
      if (api('POST', 'workforce/attendance/' + b.dataset.lock + '/lock', {})) location.reload();
    }));
  };
})(window.UPC);
