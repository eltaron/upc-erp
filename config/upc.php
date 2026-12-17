<?php

/*
|--------------------------------------------------------------------------
| UPC platform configuration — the single source of truth for navigation and
| module keys. The ERP sidebar, the role/permission matrix and the module
| middleware all read from here (nothing is repeated in views or JS).
|
| Item format: [module-key, icon, label-ar, label-en]
| The module key is also the route name suffix: erp.{key}
|--------------------------------------------------------------------------
*/

return [

    'locales' => ['ar' => 'العربية', 'en' => 'English'],
    'rtl_locales' => ['ar'],

    // Read-only access groups: a role that can open ANY of these modules may READ the data group
    // (e.g. a project manager sees invoices inside a project, without the Invoices module).
    'read_groups' => [
        'finance' => ['finance', 'invoices', 'payments', 'expenses', 'contracts', 'reports', 'projects'],
        'crm' => ['crm', 'crm-pipeline', 'crm-leads', 'crm-contacts', 'crm-companies', 'crm-activities', 'quotations', 'reports'],
        'hr' => ['employees', 'attendance', 'leaves', 'payroll', 'timesheets', 'reports'],
    ],

    'vat_rate' => 15,
    'currency' => 'SAR',

    'erp_nav' => [
        ['ar' => 'الرئيسية', 'en' => 'Main', 'items' => [
            ['dashboard', 'fa-solid fa-gauge-high', 'لوحة التحكم', 'Dashboard'],
            ['notifications', 'fa-solid fa-bell', 'الإشعارات', 'Notifications'],
        ]],
        ['ar' => 'إدارة الموقع (CMS)', 'en' => 'Website (CMS)', 'items' => [
            ['cms-settings', 'fa-solid fa-sliders', 'الهوية والإعدادات', 'Identity & settings'],
            ['cms-home', 'fa-solid fa-house', 'محتوى الصفحة الرئيسية', 'Homepage content'],
            ['cms-projects', 'fa-solid fa-city', 'مشاريع الموقع', 'Website projects'],
            ['cms-services', 'fa-solid fa-gears', 'الخدمات', 'Services'],
            ['cms-partners', 'fa-solid fa-handshake', 'العملاء والشركاء', 'Clients & partners'],
            ['cms-certificates', 'fa-solid fa-certificate', 'الشهادات', 'Certificates'],
            ['cms-records', 'fa-solid fa-table-list', 'سجل الإنجازات', 'Track record'],
            ['cms-equipment', 'fa-solid fa-truck-monster', 'أسطول المعدات (عرض)', 'Equipment (public)'],
            ['cms-media', 'fa-solid fa-photo-film', 'مكتبة الوسائط', 'Media library'],
            ['inquiries', 'fa-solid fa-inbox', 'رسائل الموقع', 'Website inquiries'],
        ]],
        ['ar' => 'إدارة العملاء CRM', 'en' => 'CRM', 'items' => [
            ['crm', 'fa-solid fa-chart-pie', 'لوحة CRM', 'CRM overview'],
            ['crm-pipeline', 'fa-solid fa-diagram-next', 'مسار الصفقات', 'Deals pipeline'],
            ['crm-leads', 'fa-solid fa-bullseye', 'العملاء المحتملون', 'Leads'],
            ['crm-contacts', 'fa-solid fa-address-book', 'جهات الاتصال', 'Contacts'],
            ['crm-companies', 'fa-solid fa-building', 'الشركات', 'Companies'],
            ['crm-activities', 'fa-solid fa-calendar-check', 'الأنشطة والمتابعات', 'Activities'],
            ['quotations', 'fa-solid fa-file-signature', 'عروض الأسعار', 'Quotations'],
        ]],
        ['ar' => 'المشاريع والموقع', 'en' => 'Projects & site', 'items' => [
            ['projects', 'fa-solid fa-diagram-project', 'المشاريع', 'Projects'],
            ['tasks', 'fa-solid fa-list-check', 'المهام', 'Tasks'],
            ['daily-reports', 'fa-solid fa-clipboard', 'التقارير اليومية', 'Daily reports'],
            ['rfi', 'fa-solid fa-circle-question', 'طلبات المعلومات RFI', 'RFIs'],
            ['submittals', 'fa-solid fa-file-arrow-up', 'العروض الفنية', 'Submittals'],
            ['drawings', 'fa-solid fa-compass-drafting', 'المخططات', 'Drawings'],
            ['qaqc', 'fa-solid fa-clipboard-check', 'الجودة QA/QC', 'QA/QC'],
            ['safety', 'fa-solid fa-helmet-safety', 'السلامة HSE', 'HSE'],
            ['meetings', 'fa-solid fa-people-group', 'الاجتماعات', 'Meetings'],
            ['documents', 'fa-solid fa-folder-open', 'المستندات', 'Documents'],
        ]],
        ['ar' => 'العملاء والبوابة', 'en' => 'Clients & portal', 'items' => [
            ['clients', 'fa-solid fa-user-tie', 'العملاء', 'Clients'],
            ['client-requests', 'fa-solid fa-headset', 'طلبات العملاء', 'Client requests'],
        ]],
        ['ar' => 'المالية', 'en' => 'Finance', 'items' => [
            ['finance', 'fa-solid fa-chart-line', 'نظرة مالية', 'Finance overview'],
            ['invoices', 'fa-solid fa-file-invoice-dollar', 'الفواتير', 'Invoices'],
            ['payments', 'fa-solid fa-money-check-dollar', 'المقبوضات', 'Payments'],
            ['expenses', 'fa-solid fa-receipt', 'المصروفات', 'Expenses'],
            ['contracts', 'fa-solid fa-file-contract', 'العقود', 'Contracts'],
        ]],
        ['ar' => 'المشتريات والأصول', 'en' => 'Procurement & assets', 'items' => [
            ['suppliers', 'fa-solid fa-truck-field', 'الموردون', 'Suppliers'],
            ['purchase-orders', 'fa-solid fa-cart-shopping', 'أوامر الشراء', 'Purchase orders'],
            ['inventory', 'fa-solid fa-boxes-stacked', 'المخزون', 'Inventory'],
            ['fleet', 'fa-solid fa-truck-monster', 'المعدات والمركبات', 'Fleet & equipment'],
        ]],
        ['ar' => 'الموارد البشرية', 'en' => 'HR', 'items' => [
            ['employees', 'fa-solid fa-id-badge', 'الموظفون', 'Employees'],
            ['attendance', 'fa-solid fa-user-clock', 'الحضور والانصراف', 'Attendance'],
            ['leaves', 'fa-solid fa-plane-departure', 'الإجازات', 'Leave requests'],
            ['payroll', 'fa-solid fa-money-bill-wave', 'الرواتب', 'Payroll'],
            ['timesheets', 'fa-solid fa-business-time', 'ساعات العمل', 'Timesheets'],
        ]],
        ['ar' => 'النظام', 'en' => 'System', 'items' => [
            ['reports', 'fa-solid fa-chart-column', 'التقارير', 'Reports'],
            ['users', 'fa-solid fa-users-gear', 'المستخدمون', 'Users'],
            ['roles', 'fa-solid fa-user-shield', 'الأدوار والصلاحيات', 'Roles & permissions'],
            ['settings', 'fa-solid fa-gear', 'إعدادات النظام', 'System settings'],
            ['audit', 'fa-solid fa-clock-rotate-left', 'سجل النشاط', 'Activity log'],
        ]],
    ],

    'portal_nav' => [
        ['ar' => 'بوابة العميل', 'en' => 'Client portal', 'items' => [
            ['dashboard', 'fa-solid fa-house', 'نظرة عامة', 'Overview'],
            ['projects', 'fa-solid fa-diagram-project', 'مشاريعي', 'My projects'],
            ['invoices', 'fa-solid fa-file-invoice-dollar', 'الفواتير والمدفوعات', 'Invoices & payments'],
            ['documents', 'fa-solid fa-folder-open', 'المستندات', 'Documents'],
            ['requests', 'fa-solid fa-headset', 'الطلبات والدعم', 'Requests & support'],
            ['profile', 'fa-solid fa-user', 'الملف الشخصي', 'Profile'],
        ]],
    ],

    // Public website navigation (route names under site.*)
    'site_nav' => [
        ['home', 'الرئيسية', 'Home'],
        ['about', 'من نحن', 'About'],
        ['services', 'خدماتنا', 'Services'],
        ['mep', 'أعمال MEP', 'MEP'],
        ['projects', 'مشاريعنا', 'Projects'],
        ['credentials', 'الاعتمادات', 'Credentials'],
        ['clients', 'عملاؤنا', 'Clients'],
        ['contact', 'تواصل معنا', 'Contact'],
    ],
];
