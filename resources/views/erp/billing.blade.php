<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ tr('الاشتراك والفوترة', 'Subscription & billing') }} | {{ $tenant->branding()['name'] }}</title>
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap'.(is_rtl() ? '.rtl' : '').'.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
  <script>window.UPC_BOOT = @json(\App\Support\Boot::erp());</script>
  @if ($tenant->primary_color)<style>:root{--navy:{{ $tenant->primary_color }}}</style>@endif
  <style>
    .wrap{max-width:1180px;margin:0 auto;padding:28px 20px 60px}
    .stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:20px}
    .stat-card{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:18px}
    .stat-card b{font-size:1.5rem;color:var(--navy);display:block;line-height:1.2}
    .stat-card span{color:var(--grey);font-size:.85rem}
    .badge-soft{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.78rem;font-weight:700;background:var(--sand)}
    .badge-ok{background:var(--ok-bg);color:var(--ok)} .badge-warn{background:var(--warn-bg);color:var(--warn)}
    .badge-bad{background:var(--bad-bg);color:var(--bad)} .badge-info{background:var(--info-bg);color:var(--info)}
    .fc{width:100%;height:40px;border:1px solid var(--line-n);border-radius:var(--r);padding:0 12px;background:#fff;font-family:inherit}
    label.fl{display:block;font-weight:700;color:var(--navy);margin-bottom:6px;font-size:.88rem}
    .bar{height:8px;background:var(--sand);border-radius:99px;overflow:hidden}.bar i{display:block;height:100%;background:var(--navy)}
  </style>
</head>
<body class="app"><div class="wrap">
  <header class="d-flex flex-wrap align-items-center gap-3 mb-4">
    @if ($tenant->logo_path)<img src="{{ $tenant->logo_path }}" alt="" style="height:44px">@endif
    <div class="flex-grow-1"><h1 style="font-size:1.5rem;margin:0">{{ tr('الاشتراك والفوترة', 'Subscription & billing') }}</h1>
    <small class="muted">{{ $tenant->branding()['name'] }} · <span dir="ltr">{{ $tenant->slug }}</span></small></div>
    <a class="bt gh sm" href="{{ route('erp.dashboard') }}">{{ tr('العودة للـ ERP', 'Back to ERP') }}</a>
    <form method="post" action="{{ route('erp.logout') }}">@csrf<button class="bt sm" type="submit">{{ tr('تسجيل الخروج', 'Sign out') }}</button></form>
  </header>

  @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="stat-grid">
    <div class="stat-card"><b>{{ $subscription?->plan?->displayName() ?? '—' }}</b><span>{{ tr('الباقة الحالية', 'Current package') }}@if($tenant->account_type) · {{ tr(\App\Models\Plan::ACCOUNT_TYPE_LABELS[$tenant->account_type]['ar'] ?? $tenant->account_type, \App\Models\Plan::ACCOUNT_TYPE_LABELS[$tenant->account_type]['en'] ?? $tenant->account_type) }}@endif</span></div>
    <div class="stat-card"><b>{{ $subscription?->status ?? '—' }}</b><span>{{ tr('حالة الاشتراك', 'Subscription status') }}</span></div>
    <div class="stat-card"><b>{{ $subscription?->plan ? number_format($subscription->plan->priceForTenant($tenant)['amount'], 2).' '.$subscription->plan->priceForTenant($tenant)['currency'] : '—' }}</b><span>{{ tr('السعر الشهري', 'Monthly price') }}</span></div>
    <div class="stat-card"><b>{{ ($subscription?->current_period_end ?? $subscription?->trial_ends_at)?->format('Y-m-d') ?? '—' }}</b><span>{{ tr('نهاية الفترة / التجربة', 'Period / trial end') }}</span></div>
  </div>

  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('الاستخدام مقابل حدود الخطة', 'Usage vs plan limits') }}</h3></div>
  <div class="p-3"><div class="row g-3">
    @foreach ($usage as $key => $row)
      <div class="col-md-4"><label class="fl">{{ tr(['users'=>'المستخدمون','clients'=>'عملاء البوابة','projects'=>'المشاريع','units'=>'الوحدات','storage_mb'=>'التخزين MB'][$key], $key) }}</label>
      <div>{{ $row['usage'] }} / {{ $row['unlimited'] ? '∞' : $row['limit'] }}</div>
      @if (! $row['unlimited'])<div class="bar mt-1"><i style="width:{{ $row['percent'] }}%"></i></div>@endif</div>
    @endforeach
  </div></div></div>


  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('مقاعد الأدوار (المستخدمون حسب الدور)', 'Role seats (users per role)') }}</h3></div>
  <div class="p-3">
    @if (! $seats['restricted'])
      <p class="muted mb-2">{{ tr('لا يوجد توزيع مقاعد محدد لهذا الحساب؛ يسري حد مستخدمي الباقة فقط.', 'No seat allocation set for this account; only the package user limit applies.') }}</p>
    @endif
    <form method="post" action="{{ route('erp.billing.seats.update') }}">@csrf
      <div class="row g-3">
      @foreach ($seats['rows'] as $row)
        <div class="col-md-3"><label class="fl">{{ $row['label'] }} — {{ $row['used'] }} / {{ $row['allowed'] ?? '∞' }}@if($row['full']) <span class="badge-soft badge-bad">{{ tr('مكتمل', 'Full') }}</span>@endif</label>
        <input class="fc" type="number" min="0" max="1000" name="role_seats[{{ $row['type'] }}]"
          value="{{ old('role_seats.'.$row['type'], $row['allowed'] ?? $row['used']) }}" @disabled(! $canManage || $tenant->isEngineerAccount())></div>
      @endforeach
      </div>
      @if ($tenant->isEngineerAccount())
        <p class="muted mt-2 mb-0">{{ tr('حساب المهندس فردي: مستخدم واحد فقط. رقِّ لباقة شركة لإضافة فريق.', 'Engineer accounts are single-user. Upgrade to a company package to add a team.') }}</p>
      @elseif ($canManage)
        <button class="bt mt-3" type="submit">{{ tr('حفظ المقاعد', 'Save seats') }}</button>
        <small class="muted">{{ tr('مجموع المقاعد لا يتجاوز حد مستخدمي الباقة.', 'Total seats may not exceed the package user limit.') }}</small>
      @endif
    </form>
  </div></div>

  @unless ($tenant->isEngineerAccount())
  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('نوع الشركة والتخصصات', 'Company type & specializations') }}</h3></div>
  <form method="post" action="{{ route('erp.billing.company-profile.update') }}" class="p-3 row g-3">@csrf
    <div class="col-md-4"><label class="fl">{{ tr('نوع الشركة', 'Company type') }}</label>
      <select class="fc" name="company_type" required @disabled(! $canManage)>
        <option value="">{{ tr('اختر…', 'Choose…') }}</option>
        @foreach ($companyTypes as $value => $label)
          <option value="{{ $value }}" @selected(old('company_type', $tenant->company_type) === $value)>{{ tr($label['ar'], $label['en']) }}</option>
        @endforeach
      </select></div>
    <div class="col-md-8"><label class="fl">{{ tr('التخصصات', 'Specializations') }}</label>
      <div class="d-flex flex-wrap gap-2">
      @foreach ($specializationPresets as $spec)
        <label class="badge-soft"><input type="checkbox" name="specializations[]" value="{{ $spec }}"
          @checked(in_array($spec, old('specializations', $tenant->specializations ?? []), true)) @disabled(! $canManage)> {{ $spec }}</label>
      @endforeach
      </div>
      <input class="fc mt-2" name="specializations_other" placeholder="{{ tr('تخصصات أخرى مفصولة بفواصل', 'Other specializations, comma-separated') }}" @disabled(! $canManage)>
      <small class="muted">{{ tr('تظهر في البروفايل العام للشركة.', 'Shown on the company public profile.') }}</small></div>
    @if ($canManage)<div class="col-12"><button class="bt" type="submit">{{ tr('حفظ', 'Save') }}</button></div>@endif
  </form></div>
  @endunless

  <div class="pn mb-3"><div class="pn-h"><h3>{{ tr('فواتير الاشتراك', 'Subscription invoices') }}</h3></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr>
    <th>{{ tr('الرقم', 'Number') }}</th><th>{{ tr('الفترة', 'Period') }}</th><th>{{ tr('الإجمالي', 'Total') }}</th>
    <th>{{ tr('المدفوع', 'Paid') }}</th><th>{{ tr('المتبقي', 'Balance') }}</th><th>{{ tr('الاستحقاق', 'Due') }}</th><th>{{ tr('الحالة', 'Status') }}</th>
  </tr></thead><tbody>
  @forelse ($invoices as $inv)
    <tr><td dir="ltr">{{ $inv->number }}</td>
    <td>{{ $inv->period_start?->format('Y-m-d') }} → {{ $inv->period_end?->format('Y-m-d') }}</td>
    <td>{{ number_format((float) $inv->total, 2) }} {{ $inv->currency }}</td>
    <td>{{ number_format((float) $inv->amount_paid, 2) }}</td>
    <td>{{ number_format($inv->balance(), 2) }}</td>
    <td>{{ $inv->due_date?->format('Y-m-d') ?? '—' }}</td>
    <td><span class="badge-soft {{ $inv->status === 'paid' ? 'badge-ok' : ($inv->status === 'past_due' ? 'badge-bad' : 'badge-warn') }}">{{ $inv->status }}</span></td></tr>
  @empty<tr><td colspan="7" class="muted">{{ tr('لا فواتير بعد', 'No invoices yet') }}</td></tr>@endforelse
  </tbody></table></div>
  <div class="p-3">
    <p class="mb-1"><strong>{{ tr('طريقة الدفع:', 'How to pay:') }}</strong>
    {{ tr('حوّل المبلغ إلى الحساب البنكي التالي مع كتابة رقم الفاتورة في مرجع التحويل، وسيقوم فريق المنصة بتسجيل الدفعة.', 'Transfer the amount to the bank account below quoting the invoice number as reference; the platform team will record your payment.') }}</p>
    @if (! empty($company['bank']) || ! empty($company['iban']))
      <div dir="ltr">{{ $company['bank'] ?? '' }} · IBAN: {{ $company['iban'] ?? '' }}</div>
    @endif
    {{ $invoices->links() }}
  </div></div>

  @if ($canManage)
  <div class="row g-3">
    <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('هوية الشركة وإعداداتها', 'Company branding & settings') }}</h3></div>
    <form method="post" action="{{ route('erp.billing.branding') }}" class="p-3 row g-3">@csrf
      <div class="col-md-6"><label class="fl">{{ tr('الاسم المعروض', 'Display name') }}</label><input class="fc" name="display_name" value="{{ old('display_name', $tenant->display_name) }}"></div>
      <div class="col-md-6"><label class="fl">{{ tr('رابط الشعار', 'Logo URL/path') }}</label><input class="fc" name="logo_path" dir="ltr" value="{{ old('logo_path', $tenant->logo_path) }}"></div>
      <div class="col-md-4"><label class="fl">{{ tr('اللون الأساسي', 'Primary color') }}</label><input class="fc" name="primary_color" dir="ltr" placeholder="#0B1736" value="{{ old('primary_color', $tenant->primary_color) }}"></div>
      <div class="col-md-4"><label class="fl">{{ tr('العملة', 'Currency') }}</label><input class="fc" name="currency" dir="ltr" maxlength="3" value="{{ old('currency', $tenant->currency) }}" required></div>
      <div class="col-md-4"><label class="fl">{{ tr('نسبة الضريبة %', 'VAT rate %') }}</label><input class="fc" type="number" step="0.01" min="0" max="100" name="vat_rate" value="{{ old('vat_rate', $tenant->vat_rate) }}" required></div>
      <div class="col-md-6"><label class="fl">{{ tr('المنطقة الزمنية', 'Timezone') }}</label><input class="fc" name="timezone" dir="ltr" value="{{ old('timezone', $tenant->timezone) }}" required></div>
      <div class="col-md-6"><label class="fl">{{ tr('اللغة', 'Locale') }}</label>
        <select class="fc" name="locale">@foreach (config('upc.locales') as $code => $label)<option value="{{ $code }}" @selected(old('locale', $tenant->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
      <div class="col-12"><button class="bt" type="submit">{{ tr('حفظ', 'Save') }}</button></div>
    </form></div></div>

    <div class="col-lg-6"><div class="pn"><div class="pn-h"><h3>{{ tr('تسلسلات ترقيم المستندات', 'Document numbering') }}</h3></div>
    <form method="post" action="{{ route('erp.billing.numbering.update') }}" class="p-3">@csrf
      <div class="table-responsive"><table class="table mb-2"><thead><tr><th>{{ tr('المستند', 'Document') }}</th><th>Prefix</th><th>{{ tr('التالي', 'Next') }}</th><th>{{ tr('خانات', 'Padding') }}</th></tr></thead><tbody>
      @foreach ($numbering as $type => $seq)
        <tr><td dir="ltr">{{ $type }}</td>
        <td><input class="fc" dir="ltr" name="sequences[{{ $type }}][prefix]" value="{{ $seq->prefix }}" maxlength="20"></td>
        <td><input class="fc" type="number" min="1" name="sequences[{{ $type }}][next_number]" value="{{ $seq->next_number }}" required></td>
        <td><input class="fc" type="number" min="1" max="10" name="sequences[{{ $type }}][padding]" value="{{ $seq->padding }}" required></td></tr>
      @endforeach
      </tbody></table></div>
      <button class="bt" type="submit">{{ tr('حفظ الترقيم', 'Save numbering') }}</button>
    </form></div></div>
  </div>
  @endif
</div></body></html>
