@extends('saas.layout')

@section('title', ($plan->name_ar ?: $plan->name).' — باقة UPC-SaaS')
@section('description', $plan->description_ar ?: $plan->description)

@php
    $sa = $plan->resolvedPrice('SA');
    $eg = $plan->resolvedPrice('EG');
    $moduleLabels = [
        'dashboard' => ['لوحة التحكم', 'Dashboard'], 'notifications' => ['الإشعارات', 'Notifications'],
        'cms' => ['إدارة محتوى الموقع', 'Website CMS'], 'inquiries' => ['رسائل الموقع', 'Website inquiries'],
        'crm' => ['إدارة العملاء CRM', 'CRM'], 'quotations' => ['عروض الأسعار', 'Quotations'],
        'projects' => ['المشاريع', 'Projects'], 'tasks' => ['المهام', 'Tasks'],
        'documents' => ['المستندات', 'Documents'], 'clients' => ['العملاء', 'Clients'],
        'client-requests' => ['طلبات العملاء', 'Client requests'], 'finance' => ['المالية', 'Finance'],
        'invoices' => ['الفواتير', 'Invoices'], 'payments' => ['المدفوعات', 'Payments'],
        'expenses' => ['المصروفات', 'Expenses'], 'contracts' => ['العقود', 'Contracts'],
        'suppliers' => ['الموردون', 'Suppliers'], 'purchase-orders' => ['أوامر الشراء', 'Purchase orders'],
        'inventory' => ['المخزون', 'Inventory'], 'reports' => ['التقارير', 'Reports'],
        'finance-reports' => ['التقارير المالية', 'Financial reports'], 'users' => ['المستخدمون', 'Users'],
        'roles' => ['الأدوار والصلاحيات', 'Roles & permissions'], 'settings' => ['الإعدادات', 'Settings'],
        'audit' => ['سجل التدقيق', 'Audit log'], 'billing' => ['اشتراك المنصة', 'Platform billing'],
        'daily-reports' => ['التقارير اليومية', 'Daily reports'], 'rfi' => ['طلبات المعلومات RFI', 'RFIs'],
        'submittals' => ['الاعتمادات', 'Submittals'], 'drawings' => ['الرسومات', 'Drawings'],
        'qaqc' => ['الجودة QA/QC', 'QA/QC'], 'safety' => ['السلامة', 'Safety'],
        'meetings' => ['الاجتماعات', 'Meetings'], 'fleet' => ['الأسطول والمعدات', 'Fleet'],
        'employees' => ['الموظفون', 'Employees'], 'attendance' => ['الحضور', 'Attendance'],
        'leaves' => ['الإجازات', 'Leaves'], 'payroll' => ['الرواتب', 'Payroll'],
        'timesheets' => ['ساعات العمل', 'Timesheets'], 'contracting' => ['المقاولات (BOQ ومستخلصات)', 'Contracting (BOQ & certificates)'],
        'real-estate' => ['العقارات والوحدات', 'Real estate & units'], 'workforce' => ['العمالة والفرق', 'Workforce & crews'],
        'pwa' => ['التطبيق الميداني أوفلاين PWA', 'Offline field PWA'], 'online-booking' => ['حجز الوحدات أونلاين', 'Online unit booking'],
        'maintenance' => ['الصيانة', 'Maintenance'], 'equipment-tracking' => ['تتبع المعدات GPS', 'Equipment GPS tracking'],
        'ocr' => ['قراءة المستندات OCR', 'Document OCR'], 'e-signature' => ['التوقيع الإلكتروني', 'E-signatures'],
        'e-invoicing' => ['الفوترة الإلكترونية ZATCA/ETA', 'E-invoicing ZATCA/ETA'],
        'accounting' => ['المحاسبة قيد مزدوج', 'Double-entry accounting'],
        'ai-assistant' => ['المساعد العربي الذكي', 'Arabic AI assistant'],
        'messaging' => ['واتساب وتيليجرام', 'WhatsApp & Telegram'],
        'profiles' => ['البروفايل العام وCV', 'Public profile & CV'],
        'service-packages' => ['باقات الخدمات', 'Service packages'],
    ];
    $limitLabels = [
        'users' => ['المستخدمون', 'Users'], 'clients' => ['العملاء', 'Clients'],
        'projects' => ['المشاريع', 'Projects'], 'units' => ['الوحدات العقارية', 'Real-estate units'],
        'storage_mb' => ['التخزين (ميجابايت)', 'Storage (MB)'],
    ];
    $allModules = in_array('*', $plan->modules ?? [], true);
@endphp

@section('content')
<section class="hero" style="padding:52px 0 44px">
  <div class="wrap">
    <h1>{{ $plan->name_ar ?: $plan->name }}</h1>
    <p class="en" dir="ltr" style="text-align:start">{{ $plan->name }}</p>
    <p>{{ $plan->description_ar }}</p>
    <p class="en" dir="ltr" style="text-align:start">{{ $plan->description }}</p>
    <div class="cta">
      <a class="btn" href="{{ route('saas.signup', ['plan' => $plan->slug]) }}">سجّل في هذه الباقة — Sign up for this package</a>
      <a class="btn ghost" href="{{ route('saas.packages.index') }}">كل الباقات — All packages</a>
    </div>
  </div>
</section>

<section class="block">
  <div class="wrap">
    <div class="grid c2">
      <div class="card">
        <h3>الأسعار الشهرية · <span dir="ltr">Monthly prices</span></h3>
        <table class="tbl">
          <tr><th>السوق · Market</th><th>السعر · Price</th></tr>
          <tr><td>السعودية · Saudi Arabia</td><td><strong>{{ number_format($sa['amount']) }} {{ $sa['currency'] }}</strong> / شهرياً</td></tr>
          <tr><td>مصر · Egypt</td><td><strong>{{ number_format($eg['amount']) }} {{ $eg['currency'] }}</strong> / شهرياً</td></tr>
        </table>
        <p class="hint">قبل ضريبة القيمة المضافة، مع فترة تجريبية {{ $plan->trial_days }} يوماً بعد الاعتماد.<br>
        <span dir="ltr">Before VAT, with a {{ $plan->trial_days }}-day free trial after approval.</span></p>

        <h3 style="margin-top:26px">حدود الاستخدام · <span dir="ltr">Usage limits</span></h3>
        <table class="tbl">
          @foreach($limitLabels as $key => [$ar, $en])
            <tr><td>{{ $ar }} · <span dir="ltr">{{ $en }}</span></td>
                <td>{{ ($plan->limits[$key] ?? null) === null ? 'مفتوح · Unlimited' : number_format($plan->limits[$key]) }}</td></tr>
          @endforeach
        </table>
      </div>

      <div class="card">
        <h3>أبرز المزايا · <span dir="ltr">Highlights</span></h3>
        <ul>
          @foreach($plan->features ?? [] as $feature)
            <li>{{ is_array($feature) ? ($feature['ar'] ?? '') : $feature }}
              @if(is_array($feature) && !empty($feature['en']))<br><span class="hint" dir="ltr">{{ $feature['en'] }}</span>@endif</li>
          @endforeach
        </ul>

        <h3 style="margin-top:26px">الوحدات المشمولة · <span dir="ltr">Included modules</span></h3>
        @if($allModules)
          <p><strong>كل وحدات المنصة</strong> — المقاولات والعقارات والمالية والعمالة وكل الإضافات.<br>
          <span class="hint" dir="ltr">Every platform module — contracting, real estate, finance, workforce and all add-ons.</span></p>
        @else
          <div class="checks">
            @foreach($plan->modules ?? [] as $module)
              <span class="chip" style="background:#eef2f8;border-color:var(--line)">
                {{ $moduleLabels[$module][0] ?? $module }} · <span dir="ltr">{{ $moduleLabels[$module][1] ?? $module }}</span>
              </span>
            @endforeach
          </div>
        @endif
      </div>
    </div>

    <h2 class="sec" style="margin-top:48px">باقات أخرى</h2>
    <p class="sec-en" dir="ltr" style="text-align:start">Other packages</p>
    <div class="grid c3">
      @foreach($others as $other)
        @include('saas.partials.plan-card', ['plan' => $other])
      @endforeach
    </div>
  </div>
</section>
@endsection
