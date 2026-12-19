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
        'hr' => ['employees', 'attendance', 'leaves', 'payroll', 'timesheets', 'reports', 'workforce'],
        'workforce' => ['workforce', 'employees', 'attendance', 'timesheets', 'tasks', 'daily-reports', 'projects', 'reports'],
        'real-estate' => ['real-estate', 'crm', 'finance', 'reports', 'clients'],
        'contracting' => ['contracting-boq','contracting-variations','contracting-subcontractors','contracting-subcontracts','contracting-certificates','projects','finance','reports'],
    ],

    'collection_cap' => (int) env('COLLECTION_CAP', 2000),
    'upload_max_bytes' => (int) env('UPLOAD_MAX_BYTES', 10 * 1024 * 1024),
    'vat_rate' => 15,
    'currency' => 'SAR',

    'inventory' => [
        // Reject stock issues that would drive the running balance below zero.
        'allow_negative_stock' => env('UPC_ALLOW_NEGATIVE_STOCK', false),
    ],

    'erp_nav' => [
        ['ar' => 'الرئيسية', 'en' => 'Main', 'items' => [
            ['dashboard', 'fa-solid fa-gauge-high', 'لوحة التحكم', 'Dashboard'],
            ['notifications', 'fa-solid fa-bell', 'الإشعارات', 'Notifications'],
            ['ai-assistant', 'fa-solid fa-robot', 'المساعد الذكي', 'AI assistant'],
        ]],
        ['ar' => 'إدارة الموقع (CMS)', 'en' => 'Website (CMS)', 'items' => [
            ['cms-settings', 'fa-solid fa-sliders', 'الهوية والإعدادات', 'Identity & settings'],
            ['site-panel', 'fa-solid fa-globe', 'لوحة موقعي', 'My site panel'],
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
            ['line-items', 'fa-solid fa-list-check', 'محرر البنود', 'Line-item editor'],
            ['client-360', 'fa-solid fa-address-card', 'ملف العميل 360', 'Client 360'],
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
            ['progress-certificates', 'fa-solid fa-file-circle-check', 'المستخلصات', 'Progress certificates'],
            ['finance-reports', 'fa-solid fa-chart-pie', 'تقارير مالية (أعمار ديون/ضريبة)', 'Finance reports (aging/VAT)'],
            ['supplier-payments', 'fa-solid fa-money-bill-transfer', 'مدفوعات الموردين', 'Supplier payments'],
        ]],
        ['ar' => 'المقاولات', 'en' => 'Contracting', 'items' => [
            ['boq', 'fa-solid fa-list-ol', 'جدول الكميات BOQ', 'Bill of quantities'],
            ['variation-orders', 'fa-solid fa-code-branch', 'أوامر التغيير', 'Variation orders'],
            ['subcontractors', 'fa-solid fa-helmet-safety', 'مقاولو الباطن', 'Subcontractors'],
            ['subcontract-agreements', 'fa-solid fa-file-signature', 'عقود الباطن', 'Subcontract agreements'],
        ]],
        ['ar' => 'العقارات', 'en' => 'Real estate', 'items' => [
            ['developments', 'fa-solid fa-building', 'المشاريع العقارية', 'Developments'],
            ['units', 'fa-solid fa-door-open', 'الوحدات', 'Units'],
            ['reservations', 'fa-solid fa-bookmark', 'الحجوزات', 'Reservations'],
            ['sale-contracts', 'fa-solid fa-file-signature', 'عقود البيع', 'Sale contracts'],
            ['installments', 'fa-solid fa-calendar-days', 'الأقساط', 'Installments'],
            ['brokers', 'fa-solid fa-user-tie', 'الوسطاء', 'Brokers'],
            ['commissions', 'fa-solid fa-percent', 'العمولات', 'Commissions'],
            ['leases', 'fa-solid fa-key', 'عقود الإيجار', 'Leases'],
            ['real-estate-reports', 'fa-solid fa-chart-pie', 'تقارير عقارية', 'Real-estate reports'],
            ['rent-ledger', 'fa-solid fa-book', 'دفتر الإيجارات', 'Rent ledger'],
            ['late-fees', 'fa-solid fa-triangle-exclamation', 'رسوم التأخير', 'Late fees'],
        ]],
        ['ar' => 'المشتريات والأصول', 'en' => 'Procurement & assets', 'items' => [
            ['suppliers', 'fa-solid fa-truck-field', 'الموردون', 'Suppliers'],
            ['purchase-orders', 'fa-solid fa-cart-shopping', 'أوامر الشراء', 'Purchase orders'],
            ['inventory', 'fa-solid fa-boxes-stacked', 'المخزون', 'Inventory'],
            ['warehouses', 'fa-solid fa-warehouse', 'المستودعات', 'Warehouses'],
            ['fleet', 'fa-solid fa-truck-monster', 'المعدات والمركبات', 'Fleet & equipment'],
        ]],
        ['ar' => 'القوى العاملة', 'en' => 'Workforce', 'items' => [
            ['workforce', 'fa-solid fa-chart-pie', 'لوحة القوى العاملة', 'Workforce dashboard'],
            ['my-work', 'fa-solid fa-user-check', 'عملي (خدمة ذاتية)', 'My work'],
            ['my-crew', 'fa-solid fa-people-group', 'فريقي اليوم', 'My crew today'],
            ['crews', 'fa-solid fa-people-group', 'فرق العمل', 'Crews'],
            ['crew-members', 'fa-solid fa-user-group', 'أعضاء الفرق', 'Crew members'],
            ['assignments', 'fa-solid fa-location-dot', 'إسناد المواقع', 'Site assignments'],
            ['shifts', 'fa-solid fa-clock', 'الورديات', 'Shifts'],
            ['employee-skills', 'fa-solid fa-certificate', 'المهارات والشهادات', 'Skills & certs'],
            ['custody', 'fa-solid fa-toolbox', 'عهد الأدوات وPPE', 'Tool & PPE custody'],
        ]],
        ['ar' => 'الموارد البشرية', 'en' => 'HR', 'items' => [
            ['employees', 'fa-solid fa-id-badge', 'الموظفون', 'Employees'],
            ['attendance', 'fa-solid fa-user-clock', 'الحضور والانصراف', 'Attendance'],
            ['leaves', 'fa-solid fa-plane-departure', 'الإجازات', 'Leave requests'],
            ['payroll', 'fa-solid fa-money-bill-wave', 'الرواتب', 'Payroll'],
            ['timesheets', 'fa-solid fa-business-time', 'ساعات العمل', 'Timesheets'],
            ['hr-insights', 'fa-solid fa-chart-simple', 'تحليلات الموارد البشرية', 'HR insights'],
        ]],
        ['ar' => 'النظام', 'en' => 'System', 'items' => [
            ['reports', 'fa-solid fa-chart-column', 'التقارير', 'Reports'],
            ['users', 'fa-solid fa-users-gear', 'المستخدمون', 'Users'],
            ['roles', 'fa-solid fa-user-shield', 'الأدوار والصلاحيات', 'Roles & permissions'],
            ['settings', 'fa-solid fa-gear', 'إعدادات النظام', 'System settings'],
            ['billing', 'fa-solid fa-credit-card', 'الاشتراك والفوترة', 'Subscription & billing'],
            ['audit', 'fa-solid fa-clock-rotate-left', 'سجل النشاط', 'Activity log'],
        ]],
    ],

    'portal_nav' => [
        ['ar' => 'بوابة العميل', 'en' => 'Client portal', 'items' => [
            ['dashboard', 'fa-solid fa-house', 'نظرة عامة', 'Overview'],
            ['projects', 'fa-solid fa-diagram-project', 'مشاريعي', 'My projects'],
            ['invoices', 'fa-solid fa-file-invoice-dollar', 'الفواتير والمدفوعات', 'Invoices & payments'],
            ['units', 'fa-solid fa-door-open', 'وحداتي والأقساط', 'My units & installments'],
            ['documents', 'fa-solid fa-folder-open', 'المستندات', 'Documents'],
            ['requests', 'fa-solid fa-headset', 'الطلبات والدعم', 'Requests & support'],
            ['notifications', 'fa-solid fa-bell', 'الإشعارات', 'Notifications'],
            ['ai-assistant', 'fa-solid fa-robot', 'المساعد الذكي', 'AI assistant'],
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
