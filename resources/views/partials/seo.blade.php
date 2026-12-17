{{--
  SEO / AEO head block for every public page (layouts.site).
  Pages set: title, description (optional), og_image (optional, absolute URL), og_type (optional)
  and may @push('jsonld') extra schema.org blocks (Service, FAQPage, Person, Project…).
--}}
@php
  $isAr = app()->getLocale() === 'ar';
  // inline @section values arrive HTML-escaped once — decode, then escape exactly once on output
  $seoTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: (string) setting('seo.title');
  $seoDesc = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: (string) setting('seo.description');
  $seoDesc = \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', strip_tags($seoDesc)), 300);
  $seoImage = html_entity_decode(trim($__env->yieldContent('og_image')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: asset('assets/img/og/company.jpg');
  $seoType = trim($__env->yieldContent('og_type')) ?: 'website';
  $canonical = url()->current();
  $general = \App\Models\Setting::read('general') ?? [];
  $contact = \App\Models\Setting::read('contact') ?? [];
  $social = collect(\App\Models\Setting::read('social') ?? [])->filter(fn ($u) => is_string($u) && str_starts_with($u, 'http'))->values()->all();
  $orgName = loc($general['name'] ?? 'Ultra Progress Contracting');
  $orgId = url('/').'#organization';

  $org = array_filter([
    '@type' => 'GeneralContractor',
    '@id' => $orgId,
    'name' => $orgName,
    'alternateName' => array_values(array_unique(array_filter([loc($general['name'] ?? null, $isAr ? 'en' : 'ar'), 'Ultra Progress Contracting', 'UPC', 'الترا بروجرس للمقاولات']))),
    'url' => url('/'),
    'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/img/brand/android-chrome-512x512.png'), 'width' => 512, 'height' => 512],
    'image' => asset('assets/img/og/company.jpg'),
    'description' => loc($general['about'] ?? null) ?: $seoDesc,
    'slogan' => loc($general['tagline'] ?? null),
    'telephone' => $contact['phone'] ?? null,
    'email' => $contact['email'] ?? null,
    'address' => [
      '@type' => 'PostalAddress',
      'streetAddress' => $isAr ? 'حي الجسر، مبنى 7518' : 'Al Jisr Dist., Bldg 7518',
      'addressLocality' => $isAr ? 'الخبر' : 'Al Khobar',
      'addressRegion' => $isAr ? 'المنطقة الشرقية' : 'Eastern Province',
      'postalCode' => '34714',
      'addressCountry' => 'SA',
    ],
    'areaServed' => [['@type' => 'AdministrativeArea', 'name' => $isAr ? 'المنطقة الشرقية' : 'Eastern Province'], ['@type' => 'Country', 'name' => $isAr ? 'المملكة العربية السعودية' : 'Saudi Arabia']],
    'knowsAbout' => $isAr
      ? ['المقاولات العامة', 'أعمال MEP الكهروميكانيكية', 'التكييف والتهوية HVAC', 'الأعمال الكهربائية وتوزيع الطاقة', 'السباكة', 'مكافحة الحريق', 'الطاقة الشمسية', 'الإنارة الخارجية', 'الصيانة والتشغيل']
      : ['General contracting', 'MEP contracting', 'HVAC', 'Electrical works & power distribution', 'Plumbing', 'Firefighting', 'Solar PV', 'External lighting', 'Operation & maintenance'],
    'identifier' => !empty($contact['crNumber']) ? ['@type' => 'PropertyValue', 'propertyID' => 'CR', 'name' => $isAr ? 'السجل التجاري' : 'Commercial Registration', 'value' => $contact['crNumber']] : null,
    'employee' => ['@type' => 'Person', '@id' => route('profiles.nour').'#person', 'name' => $isAr ? 'م. نور الدين غانم يوسف' : 'Eng. Nour El-Den Ghanem Yousef', 'jobTitle' => $isAr ? 'المدير العام' : 'General Manager', 'url' => route('profiles.nour')],
    'contactPoint' => !empty($contact['phone']) ? [['@type' => 'ContactPoint', 'telephone' => $contact['phone'], 'email' => $contact['email'] ?? null, 'contactType' => 'sales', 'areaServed' => 'SA', 'availableLanguage' => ['ar', 'en']]] : null,
    'sameAs' => $social ?: null,
  ], fn ($v) => $v !== null && $v !== '' && $v !== []);

  $graph = [
    $org,
    ['@type' => 'WebSite', '@id' => url('/').'#website', 'url' => url('/'), 'name' => $orgName, 'inLanguage' => ['ar', 'en'], 'publisher' => ['@id' => $orgId]],
    ['@type' => 'WebPage', '@id' => $canonical.'#webpage', 'url' => $canonical, 'name' => $seoTitle, 'description' => $seoDesc, 'inLanguage' => app()->getLocale(), 'isPartOf' => ['@id' => url('/').'#website'], 'about' => ['@id' => $orgId], 'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $seoImage]],
  ];
@endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDesc }}">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
  <link rel="canonical" href="{{ $canonical }}">
  @foreach (config('upc.locales') as $code => $label)
    <link rel="alternate" hreflang="{{ $code }}" href="{{ $canonical }}?lang={{ $code }}">
  @endforeach
  <link rel="alternate" hreflang="x-default" href="{{ $canonical }}">

  <meta property="og:type" content="{{ $seoType }}">
  <meta property="og:site_name" content="{{ $orgName }}">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDesc }}">
  <meta property="og:url" content="{{ $canonical }}">
  <meta property="og:image" content="{{ $seoImage }}">
  <meta property="og:image:secure_url" content="{{ $seoImage }}">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="{{ $seoTitle }}">
  <meta property="og:locale" content="{{ $isAr ? 'ar_SA' : 'en_US' }}">
  <meta property="og:locale:alternate" content="{{ $isAr ? 'en_US' : 'ar_SA' }}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $seoTitle }}">
  <meta name="twitter:description" content="{{ $seoDesc }}">
  <meta name="twitter:image" content="{{ $seoImage }}">

  <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
  @stack('jsonld')
