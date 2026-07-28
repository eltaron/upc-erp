/**
 * UPC ERP - Main Application JavaScript
 */
document.addEventListener('DOMContentLoaded', function() {
  initSidebar();
  initHeader();
  initTabs();
  initDropdowns();
  initModals();
});

/* ===========================
   SIDEBAR
   =========================== */
function initSidebar() {
  const sidebar = document.querySelector('.app-sidebar');
  const main = document.querySelector('.app-main');
  const toggle = document.querySelector('.header-toggle');
  const overlay = document.querySelector('.sidebar-overlay');

  if (toggle) {
    toggle.addEventListener('click', function() {
      if (window.innerWidth <= 992) {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('show');
      } else {
        sidebar.classList.toggle('collapsed');
        main.classList.toggle('expanded');
      }
    });
  }

  if (overlay) {
    overlay.addEventListener('click', function() {
      sidebar.classList.remove('mobile-open');
      overlay.classList.remove('show');
    });
  }

  // Sidebar navigation
  const navItems = document.querySelectorAll('.sidebar-nav-item[data-toggle="submenu"]');
  navItems.forEach(item => {
    item.addEventListener('click', function(e) {
      e.preventDefault();
      const submenu = this.nextElementSibling;
      if (submenu && submenu.classList.contains('sidebar-submenu')) {
        submenu.classList.toggle('show');
        this.classList.toggle('expanded');
      }
    });
  });

  // Active state
  const currentPage = window.location.pathname.split('/').pop();
  document.querySelectorAll('.sidebar-nav-item[href]').forEach(link => {
    if (link.getAttribute('href') === currentPage) {
      link.classList.add('active');
      const parentSubmenu = link.closest('.sidebar-submenu');
      if (parentSubmenu) {
        parentSubmenu.classList.add('show');
        parentSubmenu.previousElementSibling.classList.add('expanded');
      }
    }
  });
}

/* ===========================
   HEADER
   =========================== */
function initHeader() {
  // Language switcher
  const langBtn = document.querySelector('.header-lang');
  if (langBtn) {
    langBtn.addEventListener('click', function() {
      const html = document.documentElement;
      if (html.dir === 'rtl') {
        html.dir = 'ltr';
        html.lang = 'en';
        this.textContent = 'AR';
      } else {
        html.dir = 'rtl';
        html.lang = 'ar';
        this.textContent = 'EN';
      }
    });
  }

  // Search shortcut
  document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
      e.preventDefault();
      const searchInput = document.querySelector('.header-search input');
      if (searchInput) searchInput.focus();
    }
  });
}

/* ===========================
   TABS
   =========================== */
function initTabs() {
  document.querySelectorAll('.tabs').forEach(tabContainer => {
    const items = tabContainer.querySelectorAll('.tab-item');
    const parentCard = tabContainer.closest('.card') || tabContainer.parentElement;
    const contents = parentCard ? parentCard.querySelectorAll('.tab-content') : [];

    items.forEach(item => {
      item.addEventListener('click', function() {
        items.forEach(i => i.classList.remove('active'));
        contents.forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        const target = document.querySelector(this.dataset.target);
        if (target) target.classList.add('active');
      });
    });
  });
}

/* ===========================
   DROPDOWNS
   =========================== */
function initDropdowns() {
  document.querySelectorAll('.dropdown').forEach(dropdown => {
    const trigger = dropdown.querySelector('[data-toggle="dropdown"]');
    if (trigger) {
      trigger.addEventListener('click', function(e) {
        e.stopPropagation();
        document.querySelectorAll('.dropdown.show').forEach(d => {
          if (d !== dropdown) d.classList.remove('show');
        });
        dropdown.classList.toggle('show');
      });
    }
  });

  document.addEventListener('click', function() {
    document.querySelectorAll('.dropdown.show').forEach(d => d.classList.remove('show'));
  });
}

/* ===========================
   MODALS
   =========================== */
function initModals() {
  document.querySelectorAll('[data-modal]').forEach(trigger => {
    trigger.addEventListener('click', function() {
      const modal = document.querySelector(this.dataset.modal);
      if (modal) openModal(modal);
    });
  });

  document.querySelectorAll('.modal-close, [data-dismiss="modal"]').forEach(btn => {
    btn.addEventListener('click', function() {
      const modal = this.closest('.modal-backdrop');
      if (modal) closeModal(modal);
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach(modal => {
    modal.addEventListener('click', function(e) {
      if (e.target === this) closeModal(this);
    });
  });
}

function openModal(modal) {
  modal.classList.add('show');
  document.body.style.overflow = 'hidden';
}

function closeModal(modal) {
  modal.classList.remove('show');
  document.body.style.overflow = '';
}

/* ===========================
   SWEET ALERT HELPERS
   =========================== */
function showAlert(title, text, icon) {
  Swal.fire({ title, text, icon, confirmButtonText: 'حسناً' });
}

function showConfirm(title, text) {
  return Swal.fire({
    title, text, icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#F7941D',
    cancelButtonColor: '#64748B',
    confirmButtonText: 'نعم، احذف',
    cancelButtonText: 'إلغاء'
  });
}

function showSuccess(title) {
  Swal.fire({ icon: 'success', title, timer: 2000, showConfirmButton: false });
}

/* ===========================
   TABLE SELECT ALL
   =========================== */
function initTableSelectAll() {
  const selectAll = document.querySelector('.select-all');
  if (selectAll) {
    selectAll.addEventListener('change', function() {
      document.querySelectorAll('.row-select').forEach(cb => {
        cb.checked = this.checked;
      });
    });
  }
}

/* ===========================
   FORMAT CURRENCY
   =========================== */
function formatCurrency(amount) {
  return new Intl.NumberFormat('ar-SA', { style: 'currency', currency: 'SAR' }).format(amount);
}

function formatNumber(num) {
  return new Intl.NumberFormat('ar-SA').format(num);
}
