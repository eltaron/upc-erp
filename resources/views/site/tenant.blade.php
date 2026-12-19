<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $tenant->branding()['name'] }}@if($profile?->headline) — {{ $profile->headline }}@endif</title>
<meta name="description" content="{{ Str::limit(strip_tags($profile->bio ?? ''), 150) }}">
<link rel="canonical" href="{{ $tenant->siteUrl() }}">
<style>{!! \App\Saas\SiteTheme::css($theme, $tenant->primary_color) !!}</style>
</head>
<body class="theme-{{ $theme }}" data-theme="{{ $theme }}">
<header class="hero">
  @if($tenant->logo_path)<img class="logo" src="{{ $tenant->logo_path }}" alt="{{ $tenant->branding()['name'] }}">
  @elseif($profile?->photo)<img class="avatar" src="{{ $profile->photo }}" alt="{{ $profile->name }}">@endif
  <h1>{{ $tenant->branding()['name'] }}</h1>
  @if($profile?->headline)<div class="headline">{{ $profile->headline }}</div>@endif
  @if($tenant->companyTypeLabel())<p class="meta">{{ $tenant->companyTypeLabel() }}</p>@endif
  @foreach($tenant->specializations ?? [] as $spec)<span class="chip">{{ $spec }}</span>@endforeach
  <p>
    @if($profile)<a class="btn" href="{{ route('profiles.show', $profile->slug) }}">{{ $tenant->isEngineerAccount() ? tr('البروفايل والسيرة الذاتية', 'Profile & CV') : tr('الملف التعريفي', 'Company profile') }}</a>@endif
    @if($tenant->isEngineerAccount() && $profile)<a class="btn ghost" href="{{ route('profiles.cv', $profile->slug) }}">{{ tr('طباعة CV', 'Print CV') }}</a>@endif
    <a class="btn ghost" href="#contact">{{ tr('تواصل معنا', 'Contact us') }}</a>
  </p>
</header>
<main>
  @if($profile?->bio)<section class="card"><h2>{{ tr('من نحن', 'About us') }}</h2><p>{{ $profile->bio }}</p></section>@endif

  @if($tenant->isEngineerAccount() && $profile && ($profile->skills || $profile->experience))
  <section class="card"><h2>{{ tr('المهارات والخبرات', 'Skills & experience') }}</h2>
    @foreach($profile->skills ?? [] as $s)<span class="chip">{{ $s }}</span>@endforeach
    @foreach($profile->experience ?? [] as $e)<div class="item">
      <strong>{{ $e['title'] ?? '' }}</strong> — {{ $e['company'] ?? '' }}
      <div class="muted">{{ $e['from'] ?? '' }} – {{ $e['to'] ?? tr('الآن', 'Present') }}</div>
      <p>{{ $e['summary'] ?? '' }}</p></div>@endforeach
    <p><a class="btn" href="{{ route('profiles.cv', $profile->slug) }}">{{ tr('تحميل / طباعة CV', 'Download / print CV') }}</a></p>
  </section>@endif

  @if($services->isNotEmpty())<section class="card"><h2>{{ tr('خدماتنا', 'Our services') }}</h2>
    <div class="grid">@foreach($services as $service)<div class="tile">
      <h3>{{ $service->getTranslation('title', app()->getLocale(), false) ?: $service->getTranslation('title', 'ar', false) ?: $service->slug }}</h3>
      <p>{{ $service->getTranslation('text', app()->getLocale(), false) ?: $service->getTranslation('text', 'ar', false) }}</p>
      @foreach((array) ($service->getTranslation('items', app()->getLocale(), false) ?: $service->getTranslation('items', 'ar', false) ?: []) as $item)<span class="chip">{{ $item }}</span>@endforeach
    </div>@endforeach</div></section>@endif

  @if($packages->isNotEmpty())<section class="card"><h2>{{ tr('باقات الخدمات', 'Service packages') }}</h2>
    <div class="grid">@foreach($packages as $package)<div class="tile">
      <h3>{{ app()->getLocale() === 'ar' && $package->name_ar ? $package->name_ar : $package->name }}</h3>
      @if($package->description)<p>{{ $package->description }}</p>@endif
      <p class="price">{{ number_format((float) $package->price, 2) }} {{ $package->currency }}
        <span class="muted">/ {{ tr(['one_time'=>'مرة واحدة','monthly'=>'شهرياً','yearly'=>'سنوياً','per_project'=>'لكل مشروع'][$package->billing_period] ?? $package->billing_period, $package->billing_period) }}</span></p>
      @foreach($package->features ?? [] as $f)<span class="chip">{{ is_array($f) ? ($f['ar'] ?? $f['en'] ?? '') : $f }}</span>@endforeach
    </div>@endforeach</div></section>@endif

  @if($projects->isNotEmpty())<section class="card"><h2>{{ tr('مشاريعنا', 'Our projects') }}</h2>
    <div class="grid">@foreach($projects as $project)<div class="tile">
      <h3>{{ $project->getTranslation('title', app()->getLocale(), false) ?: $project->getTranslation('title', 'ar', false) ?: $project->slug }}</h3>
      <p class="muted">{{ $project->getTranslation('location', app()->getLocale(), false) ?: $project->getTranslation('location', 'ar', false) }} @if($project->year)· {{ $project->year }}@endif</p>
      <p>{{ Str::limit(strip_tags((string) ($project->getTranslation('description', app()->getLocale(), false) ?: $project->getTranslation('description', 'ar', false))), 180) }}</p>
    </div>@endforeach</div></section>@endif

  @if($units->isNotEmpty())<section class="card"><h2>{{ tr('وحدات متاحة', 'Available units') }}</h2>
    <div class="grid">@foreach($units as $unit)<div class="tile">
      <h3>{{ $unit->name ?: $unit->code }}</h3>
      <p class="muted">{{ $unit->type }} @if($unit->area_sqm)· {{ $unit->area_sqm }} م²@endif @if($unit->rooms)· {{ $unit->rooms }} {{ tr('غرف', 'rooms') }}@endif</p>
      @if($unit->description)<p>{{ Str::limit($unit->description, 140) }}</p>@endif
      <p class="price">{{ number_format((float) $unit->price, 2) }} {{ $unit->currency }}</p>
    </div>@endforeach</div></section>@endif

  <section class="card" id="contact"><h2>{{ tr('تواصل معنا', 'Contact us') }}</h2>
    @if($profile?->location)<p>📍 {{ $profile->location }}</p>@endif
    @if($profile?->email)<p>✉️ <a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></p>@endif
    @if($profile?->phone)<p>📞 <a href="tel:{{ $profile->phone }}" dir="ltr">{{ $profile->phone }}</a></p>@endif
    <p>@foreach($profile->socials ?? [] as $network => $url)
      @if($url)<a class="btn" href="{{ $url }}" target="_blank" rel="noopener">{{ $network }}</a>@endif
    @endforeach</p>
  </section>
</main>
<footer>{{ $tenant->branding()['name'] }} · <a href="{{ $tenant->siteUrl() }}" dir="ltr">{{ $tenant->siteUrl() }}</a>
  · {{ tr('يعمل بواسطة', 'Powered by') }} <a href="{{ url('/') }}">UPC-SaaS</a></footer>
</body>
</html>
