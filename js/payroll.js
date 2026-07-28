/**
 * UPC ERP - Payroll Page JavaScript
 */
document.addEventListener('DOMContentLoaded', function () {
  let payrollData = [
    { id: 1, month: 'يونيو', year: 2026, employees: 186, base: 1050000, allowances: 120000, deductions: 85000, bonuses: 160000, status: 'معلق', notes: 'رواتب يونيو 2026' },
    { id: 2, month: 'مايو', year: 2026, employees: 184, base: 1040000, allowances: 115000, deductions: 78500, bonuses: 153500, status: 'مدفوع', notes: 'رواتب مايو 2026' },
    { id: 3, month: 'أبريل', year: 2026, employees: 182, base: 1030000, allowances: 110000, deductions: 72000, bonuses: 147000, status: 'مدفوع', notes: 'رواتب أبريل 2026' },
    { id: 4, month: 'مارس', year: 2026, employees: 180, base: 1020000, allowances: 105000, deductions: 68000, bonuses: 145000, status: 'مدفوع', notes: 'رواتب مارس 2026' },
    { id: 5, month: 'فبراير', year: 2026, employees: 178, base: 1010000, allowances: 100000, deductions: 65500, bonuses: 140500, status: 'مدفوع', notes: 'رواتب فبراير 2026' },
    { id: 6, month: 'يناير', year: 2026, employees: 176, base: 1000000, allowances: 95000, deductions: 62000, bonuses: 137000, status: 'مدفوع', notes: 'رواتب يناير 2026' }
  ];

  const employees = [
    'أحمد محمد العلي', 'فهد عبدالرحمن السعيد', 'خالد إبراهيم الحربي',
    ' Saud نورة سالم الشمري', 'عبدالله فهد الدوسري', 'محمد عادل القحطاني'
  ];
  const months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

  const tbody = document.getElementById('payrollBody');
  const filterYear = document.getElementById('filterYear');
  const filterStatus = document.getElementById('filterStatus');

  function calcNet(row) {
    return row.base + row.allowances - row.deductions + row.bonuses;
  }

  function fmt(n) {
    return n.toLocaleString('ar-SA') + ' ر.س';
  }

  function renderTable() {
    const y = filterYear.value;
    const s = filterStatus.value;
    const filtered = payrollData.filter(r => {
      if (r.year != y) return false;
      if (s !== 'all' && r.status !== s) return false;
      return true;
    });

    if (filtered.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">لا توجد نتائج</td></tr>';
      return;
    }

    tbody.innerHTML = filtered.map(r => {
      const net = calcNet(r);
      const statusClass = r.status === 'مدفوع' ? 'active' : 'pending';
      const payBtn = r.status === 'معلق' ? `<button class="btn btn-outline-success btn-sm" onclick="payRow(${r.id})" title="دفع"><i class="fas fa-money-bill"></i></button>` : '';
      return `<tr>
        <td><i class="fa-regular fa-calendar text-primary ms-1"></i> ${r.month} ${r.year}</td>
        <td>${r.employees}</td>
        <td>${fmt(r.base + r.allowances + r.bonuses)}</td>
        <td class="text-danger">- ${fmt(r.deductions)}</td>
        <td class="fw-semibold">${fmt(net)}</td>
        <td><span class="status-chip ${statusClass}"><span class="dot"></span>${r.status}</span></td>
        <td>
          <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-primary btn-sm" onclick="viewRow(${r.id})" title="عرض"><i class="fas fa-eye"></i></button>
            ${payBtn}
            <button class="btn btn-outline-secondary btn-sm" onclick="editRow(${r.id})" title="تعديل"><i class="fas fa-pen"></i></button>
            <button class="btn btn-outline-danger btn-sm" onclick="deleteRow(${r.id})" title="حذف"><i class="fas fa-trash"></i></button>
            <button class="btn btn-outline-secondary btn-sm" onclick="exportRow(${r.id})" title="تصدير"><i class="fas fa-download"></i></button>
          </div>
        </td>
      </tr>`;
    }).join('');
  }

  function openFormModal(prefill) {
    const isEdit = !!prefill;
    const title = isEdit ? 'تعديل بيانات الراتب' : 'إضافة راتب جديد';
    const empOptions = employees.map(e => `<option value="${e}" ${isEdit && prefill.employee === e ? 'selected' : ''}>${e}</option>`).join('');
    const monthOptions = months.map(m => `<option value="${m}" ${isEdit && prefill.month === m ? 'selected' : ''}>${m}</option>`).join('');
    const statusSelectedPaid = isEdit && prefill.status === 'مدفوع';
    const statusSelectedPending = !statusSelectedPaid;

    const html = `<form id="salaryForm">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">الموظف</label>
          <select class="form-select" id="sf_employee" required><option value="">اختر الموظف</option>${empOptions}</select>
        </div>
        <div class="col-md-6">
          <label class="form-label">الشهر</label>
          <select class="form-select" id="sf_month" required><option value="">اختر الشهر</option>${monthOptions}</select>
        </div>
        <div class="col-md-6">
          <label class="form-label">الراتب الأساسي</label>
          <input type="number" class="form-control" id="sf_base" value="${isEdit ? prefill.base : ''}" min="0" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">البدلات</label>
          <input type="number" class="form-control" id="sf_allowances" value="${isEdit ? prefill.allowances : 0}" min="0">
        </div>
        <div class="col-md-6">
          <label class="form-label">الخصومات</label>
          <input type="number" class="form-control" id="sf_deductions" value="${isEdit ? prefill.deductions : 0}" min="0">
        </div>
        <div class="col-md-6">
          <label class="form-label">المكافآت</label>
          <input type="number" class="form-control" id="sf_bonuses" value="${isEdit ? prefill.bonuses : 0}" min="0">
        </div>
        <div class="col-md-6">
          <label class="form-label">صافي الراتب</label>
          <input type="text" class="form-control bg-light" id="sf_net" readonly>
        </div>
        <div class="col-md-6">
          <label class="form-label">الحالة</label>
          <select class="form-select" id="sf_status">
            <option value="مدفوع" ${statusSelectedPaid ? 'selected' : ''}>مدفوع</option>
            <option value="معلق" ${statusSelectedPending ? 'selected' : ''}>معلق</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">ملاحظات</label>
          <textarea class="form-control" id="sf_notes" rows="2">${isEdit ? (prefill.notes || '') : ''}</textarea>
        </div>
      </div>
    </form>`;

    Swal.fire({
      title: title,
      html: html,
      width: '700px',
      showCancelButton: true,
      confirmButtonColor: '#F7941D',
      cancelButtonColor: '#64748B',
      confirmButtonText: isEdit ? 'حفظ التعديلات' : 'إضافة',
      cancelButtonText: 'إلغاء',
      didOpen: () => {
        const calcNet = () => {
          const base = parseFloat(document.getElementById('sf_base').value) || 0;
          const allowances = parseFloat(document.getElementById('sf_allowances').value) || 0;
          const deductions = parseFloat(document.getElementById('sf_deductions').value) || 0;
          const bonuses = parseFloat(document.getElementById('sf_bonuses').value) || 0;
          document.getElementById('sf_net').value = fmt(base + allowances - deductions + bonuses);
        };
        ['sf_base', 'sf_allowances', 'sf_deductions', 'sf_bonuses'].forEach(id => {
          document.getElementById(id).addEventListener('input', calcNet);
        });
        calcNet();
      },
      preConfirm: () => {
        const employee = document.getElementById('sf_employee').value;
        const month = document.getElementById('sf_month').value;
        const base = parseFloat(document.getElementById('sf_base').value) || 0;
        const allowances = parseFloat(document.getElementById('sf_allowances').value) || 0;
        const deductions = parseFloat(document.getElementById('sf_deductions').value) || 0;
        const bonuses = parseFloat(document.getElementById('sf_bonuses').value) || 0;
        const status = document.getElementById('sf_status').value;
        const notes = document.getElementById('sf_notes').value;
        if (!employee || !month || !base) {
          Swal.showValidationMessage('يرجى ملء جميع الحقول المطلوبة');
          return false;
        }
        return { employee, month, base, allowances, deductions, bonuses, status, notes };
      }
    }).then(result => {
      if (result.isConfirmed) {
        const d = result.value;
        if (isEdit) {
          prefill.employee = d.employee;
          prefill.month = d.month;
          prefill.base = d.base;
          prefill.allowances = d.allowances;
          prefill.deductions = d.deductions;
          prefill.bonuses = d.bonuses;
          prefill.status = d.status;
          prefill.notes = d.notes;
          Swal.fire({ icon: 'success', title: 'تم التعديل بنجاح', confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
        } else {
          payrollData.unshift({
            id: Date.now(),
            employee: d.employee,
            month: d.month,
            year: parseInt(filterYear.value),
            employees: 1,
            base: d.base,
            allowances: d.allowances,
            deductions: d.deductions,
          bonuses: d.bonuses,
            status: d.status,
            notes: d.notes
          });
          Swal.fire({ icon: 'success', title: 'تمت الإضافة بنجاح', confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
        }
        renderTable();
      }
    });
  }

  // View row
  window.viewRow = function (id) {
    const r = payrollData.find(x => x.id === id);
    if (!r) return;
    const net = calcNet(r);
    const statusBadge = r.status === 'مدفوع'
      ? '<span class="badge bg-success">مدفوع</span>'
      : '<span class="badge bg-warning text-dark">معلق</span>';

    Swal.fire({
      title: `${r.month} ${r.year}`,
      html: `
        <div style="text-align:right; direction:rtl; font-size:14px;">
          <table class="table table-borderless mb-0" style="width:100%;">
            <tr><td style="width:45%; color:#64748B;">الموظف / عدد الموظفين</td><td style="font-weight:600;">${r.employees} موظف</td></tr>
            <tr><td style="color:#64748B;">الراتب الأساسي</td><td style="font-weight:600;">${fmt(r.base)}</td></tr>
            <tr><td style="color:#64748B;">البدلات</td><td style="font-weight:600; color:#16a34a;">+ ${fmt(r.allowances)}</td></tr>
            <tr><td style="color:#64748B;">الخصومات</td><td style="font-weight:600; color:#dc2626;">- ${fmt(r.deductions)}</td></tr>
            <tr><td style="color:#64748B;">المكافآت</td><td style="font-weight:600; color:#16a34a;">+ ${fmt(r.bonuses)}</td></tr>
            <tr style="border-top:2px solid #eee;"><td style="color:#64748B; font-weight:700;">صافي الراتب</td><td style="font-weight:700; font-size:16px;">${fmt(net)}</td></tr>
            <tr><td style="color:#64748B;">الحالة</td><td>${statusBadge}</td></tr>
            <tr><td style="color:#64748B;">ملاحظات</td><td>${r.notes || '-'}</td></tr>
          </table>
        </div>`,
      width: '550px',
      confirmButtonColor: '#F7941D',
      confirmButtonText: 'إغلاق'
    });
  };

  // Edit row
  window.editRow = function (id) {
    const r = payrollData.find(x => x.id === id);
    if (!r) return;
    openFormModal(r);
  };

  // Delete row
  window.deleteRow = function (id) {
    const r = payrollData.find(x => x.id === id);
    if (!r) return;
    Swal.fire({
      title: 'هل أنت متأكد؟',
      text: `سيتم حذف رواتب ${r.month} ${r.year} نهائياً`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#F7941D',
      cancelButtonColor: '#64748B',
      confirmButtonText: 'نعم، احذف',
      cancelButtonText: 'إلغاء'
    }).then(result => {
      if (result.isConfirmed) {
        payrollData = payrollData.filter(x => x.id !== id);
        renderTable();
        Swal.fire({ icon: 'success', title: 'تم الحذف بنجاح', confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
      }
    });
  };

  // Pay single row
  window.payRow = function (id) {
    const r = payrollData.find(x => x.id === id);
    if (!r) return;
    Swal.fire({
      title: 'تأكيد الدفع',
      text: `هل تريد تسجيل رواتب ${r.month} ${r.year} كمدفوعة؟`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#F7941D',
      cancelButtonColor: '#64748B',
      confirmButtonText: 'نعم، دفع',
      cancelButtonText: 'إلغاء'
    }).then(result => {
      if (result.isConfirmed) {
        r.status = 'مدفوع';
        renderTable();
        Swal.fire({ icon: 'success', title: 'تم الدفع بنجاح', confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
      }
    });
  };

  // Export row
  window.exportRow = function (id) {
    const r = payrollData.find(x => x.id === id);
    if (!r) return;
    const net = calcNet(r);
    const csv = `الشهر,السنة,الموظفين,الاساسي,البدلات,الخصومات,المكافآت,الصافي,الحالة\n${r.month},${r.year},${r.employees},${r.base},${r.allowances},${r.deductions},${r.bonuses},${net},${r.status}`;
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `payroll_${r.month}_${r.year}.csv`;
    a.click();
    URL.revokeObjectURL(url);
    Swal.fire({ icon: 'success', title: 'تم التصدير بنجاح', confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
  };

  // Add salary
  document.getElementById('btnAddSalary').addEventListener('click', function () {
    openFormModal(null);
  });

  // Pay all
  document.getElementById('btnPayAll').addEventListener('click', function () {
    const pending = payrollData.filter(r => r.status === 'معلق');
    if (pending.length === 0) {
      Swal.fire({ icon: 'info', title: 'لا توجد رواتب معلقة', confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
      return;
    }
    Swal.fire({
      title: 'دفع جميع الرواتب المعلقة',
      text: `هل تريد تسجيل ${pending.length} كشف رواتب كمدفوعة؟`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#F7941D',
      cancelButtonColor: '#64748B',
      confirmButtonText: 'نعم، دفع الكل',
      cancelButtonText: 'إلغاء'
    }).then(result => {
      if (result.isConfirmed) {
        pending.forEach(r => r.status = 'مدفوع');
        renderTable();
        Swal.fire({ icon: 'success', title: 'تم الدفع بنجاح', text: `تم دفع ${pending.length} كشف رواتب`, confirmButtonColor: '#F7941D', confirmButtonText: 'حسناً' });
      }
    });
  });

  // Filters
  filterYear.addEventListener('change', renderTable);
  filterStatus.addEventListener('change', renderTable);

  renderTable();
});
