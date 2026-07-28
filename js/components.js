/**
 * UPC ERP - Shared Components (Sidebar, Header, Layout)
 * This file generates the consistent sidebar and header for all pages.
 */

function getSidebarHTML(activePage) {
  const navItems = [
    { section: 'الرئيسية', items: [
      { href: 'dashboard.html', icon: 'fas fa-gauge-high', label: 'لوحة التحكم', id: 'dashboard' }
    ]},
    { section: 'إدارة المشاريع', items: [
      { href: 'projects.html', icon: 'fas fa-diagram-project', label: 'المشاريع', badge: '24', id: 'projects' },
      { href: 'clients.html', icon: 'fas fa-users', label: 'العملاء', id: 'clients' },
      { href: 'companies.html', icon: 'fas fa-building', label: 'الشركات', id: 'companies' },
      { href: 'contracts.html', icon: 'fas fa-file-contract', label: 'العقود', id: 'contracts' }
    ]},
    { section: 'المالية والمشتريات', items: [
      { href: 'purchase-orders.html', icon: 'fas fa-cart-shopping', label: 'أوامر الشراء', badge: '12', id: 'purchase-orders' },
      { href: 'invoices.html', icon: 'fas fa-file-invoice-dollar', label: 'الفواتير', id: 'invoices' },
      { href: 'finance.html', icon: 'fas fa-chart-line', label: 'المالية', id: 'finance' },
      { href: 'procurement.html', icon: 'fas fa-truck', label: 'المشتريات', id: 'procurement' }
    ]},
    { section: 'الموارد البشرية', items: [
      { href: 'hr.html', icon: 'fas fa-user-tie', label: 'الموارد البشرية', id: 'hr' },
      { href: 'payroll.html', icon: 'fas fa-money-bill-wave', label: 'الرواتب', id: 'payroll' },
      { href: 'attendance.html', icon: 'fas fa-calendar-check', label: 'الحضور والانصراف', id: 'attendance' },
      { href: 'leave-requests.html', icon: 'fas fa-calendar-xmark', label: 'طلبات الإجازة', id: 'leave-requests' },
      { href: 'approvals.html', icon: 'fas fa-circle-check', label: 'الاعتمادات', id: 'approvals' }
    ]},
    { section: 'المخازن والأصول', items: [
      { href: 'warehouse.html', icon: 'fas fa-warehouse', label: 'المخازن', id: 'warehouse' },
      { href: 'inventory.html', icon: 'fas fa-boxes-stacked', label: 'المخزون', id: 'inventory' },
      { href: 'assets.html', icon: 'fas fa-desktop', label: 'الأصول', id: 'assets' },
      { href: 'equipment.html', icon: 'fas fa-wrench', label: 'المعدات', id: 'equipment' },
      { href: 'vehicles.html', icon: 'fas fa-truck-monster', label: 'المركبات', id: 'vehicles' }
    ]},
    { section: 'الموقع', items: [
      { href: 'site-engineers.html', icon: 'fas fa-hard-hat', label: 'مهندسي الموقع', id: 'site-engineers' },
      { href: 'timesheets.html', icon: 'fas fa-clock', label: 'ساعات العمل', id: 'timesheets' },
      { href: 'safety.html', icon: 'fas fa-shield-halved', label: 'السلامة (HSE)', id: 'safety' },
      { href: 'qaqc.html', icon: 'fas fa-clipboard-check', label: 'QA/QC', id: 'qaqc' }
    ]},
    { section: 'المستندات', items: [
      { href: 'documents.html', icon: 'fas fa-folder-open', label: 'المستندات', id: 'documents' },
      { href: 'drawings.html', icon: 'fas fa-drafting-compass', label: 'الرسومات', id: 'drawings' },
      { href: 'submittals.html', icon: 'fas fa-upload', label: 'العروض الفنية', id: 'submittals' },
      { href: 'rfi.html', icon: 'fas fa-circle-question', label: 'طلبات المعلومات', id: 'rfi' },
      { href: 'meetings.html', icon: 'fas fa-people-group', label: 'الاجتماعات', id: 'meetings' }
    ]},
    { section: 'المهام والتقارير', items: [
      { href: 'tasks.html', icon: 'fas fa-list-check', label: 'المهام', id: 'tasks' },
      { href: 'reports.html', icon: 'fas fa-chart-bar', label: 'التقارير', id: 'reports' }
    ]},
    { section: 'النظام', items: [
      { href: 'settings.html', icon: 'fas fa-gear', label: 'الإعدادات', id: 'settings' },
      { href: 'users.html', icon: 'fas fa-user-gear', label: 'المستخدمين', id: 'users' },
      { href: 'permissions.html', icon: 'fas fa-lock', label: 'الصلاحيات', id: 'permissions' },
      { href: 'notifications.html', icon: 'fas fa-bell', label: 'الإشعارات', id: 'notifications' }
    ]}
  ];

  let html = `
    <div class="sidebar-header">
      <a href="dashboard.html" class="sidebar-logo">
        <img src="../assets/images/logo.png" alt="UPC ERP">
        <div class="sidebar-logo-text">
          <span class="logo-title">UPC ERP</span>
          <span class="logo-subtitle">Ultra Progress Contracting</span>
        </div>
      </a>
    </div>
    <nav class="sidebar-nav">`;

  navItems.forEach(section => {
    html += `<div class="sidebar-section-title">${section.section}</div>`;
    section.items.forEach(item => {
      const isActive = item.id === activePage ? ' active' : '';
      const badgeHtml = item.badge ? `<span class="nav-badge">${item.badge}</span>` : '';
      html += `
      <a href="${item.href}" class="sidebar-nav-item${isActive}">
        <i class="${item.icon}"></i>
        <span>${item.label}</span>
        ${badgeHtml}
      </a>`;
    });
  });

  html += `
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="sidebar-user-avatar">مأ</div>
        <div class="sidebar-user-info">
          <div class="user-name">محمد الأحمد</div>
          <div class="user-role">مدير النظام</div>
        </div>
      </div>
    </div>`;

  return html;
}

function getHeaderHTML(breadcrumbText) {
  return `
    <button class="header-toggle"><i class="fas fa-bars"></i></button>
    <div class="header-breadcrumb">
      <a href="dashboard.html">الرئيسية</a>
      <span class="separator"><i class="fas fa-chevron-left"></i></span>
      <span class="current">${breadcrumbText}</span>
    </div>
    <div class="header-right">
      <div class="header-search">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="بحث... (Ctrl+K)">
      </div>
    </div>
    <div class="header-actions">
      <button class="header-lang">EN</button>
      <button class="header-action-btn"><i class="fas fa-bell"></i><span class="notification-dot"></span></button>
      <div class="header-user">
        <div class="header-user-avatar">مأ</div>
        <div class="header-user-info">
          <span class="user-name">محمد الأحمد</span>
          <span class="user-role">مدير النظام</span>
        </div>
      </div>
    </div>`;
}

/**
 * Initialize the layout by injecting sidebar and header
 * @param {string} activePage - The current page ID
 * @param {string} breadcrumbText - The breadcrumb text for current page
 */
function initLayout(activePage, breadcrumbText) {
  const sidebar = document.querySelector('.app-sidebar');
  const header = document.querySelector('.app-header');
  
  if (sidebar) {
    sidebar.innerHTML = getSidebarHTML(activePage);
  }
  
  if (header) {
    header.innerHTML = getHeaderHTML(breadcrumbText);
  }
}
