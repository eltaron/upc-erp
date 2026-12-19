<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $profile->name }} — {{ $profile->headline }}</title>
<meta name="description" content="{{ Str::limit(strip_tags($profile->bio ?? ''), 150) }}">
<style>{!! \App\Saas\SiteTheme::css($theme ?? $profile->siteTheme(), $tenant->primary_color ?? null) !!}</style>
</head>
<body class="theme-{{ $theme ?? $profile->siteTheme() }}" data-theme="{{ $theme ?? $profile->siteTheme() }}">
<header class="hero">
  @if($profile->photo)<img class="avatar" src="{{ $profile->photo }}" alt="{{ $profile->name }}">@endif
  <h1>{{ $profile->name }}</h1>
  <div class="headline">{{ $profile->headline }}</div>
  <p>{{ $profile->location }} @if($profile->email)· {{ $profile->email }}@endif @if($profile->phone)· {{ $profile->phone }}@endif</p>
  <a class="btn" href="{{ route('profiles.cv', $profile->slug) }}">تحميل / طباعة CV</a>
  @foreach($profile->socials ?? [] as $network => $url)
    @if($url)<a class="btn" href="{{ $url }}" target="_blank" rel="noopener">{{ $network }}</a>@endif
  @endforeach
</header>
<main>
  @if(!empty($tenant) && ($tenant->companyTypeLabel() || $tenant->specializations))<section class="card"><h2>نوع الشركة والتخصصات</h2>
    @if($tenant->companyTypeLabel())<p><strong>{{ $tenant->companyTypeLabel() }}</strong></p>@endif
    @foreach($tenant->specializations ?? [] as $spec)<span class="chip">{{ $spec }}</span>@endforeach</section>@endif
  @if($profile->bio)<section class="card"><h2>نبذة</h2><p>{{ $profile->bio }}</p></section>@endif
  @if($profile->skills)<section class="card"><h2>المهارات</h2>@foreach($profile->skills as $s)<span class="chip">{{ $s }}</span>@endforeach</section>@endif
  @if($profile->experience)<section class="card"><h2>الخبرات</h2>
    @foreach($profile->experience as $e)<div class="item">
      <strong>{{ $e['title'] ?? '' }}</strong> — {{ $e['company'] ?? '' }}
      <div class="muted">{{ $e['from'] ?? '' }} – {{ $e['to'] ?? 'الآن' }}</div>
      <p>{{ $e['summary'] ?? '' }}</p></div>@endforeach</section>@endif
  @if($profile->projects)<section class="card"><h2>المشاريع</h2>
    @foreach($profile->projects as $p)<div class="item">
      <strong>{{ $p['title'] ?? '' }}</strong> @if(!empty($p['year']))<span class="muted">({{ $p['year'] }})</span>@endif
      @if(!empty($p['role']))<div class="muted">{{ $p['role'] }}</div>@endif
      <p>{{ $p['summary'] ?? '' }}</p></div>@endforeach</section>@endif
  @if($profile->education)<section class="card"><h2>التعليم</h2>
    @foreach($profile->education as $e)<div class="item"><strong>{{ $e['degree'] ?? '' }}</strong> — {{ $e['school'] ?? '' }} <span class="muted">{{ $e['year'] ?? '' }}</span></div>@endforeach</section>@endif
  @if($profile->certifications)<section class="card"><h2>الشهادات</h2>@foreach($profile->certifications as $c)<span class="chip">{{ is_array($c) ? ($c['name'] ?? '') : $c }}</span>@endforeach</section>@endif
  @if(!empty($tenant))<section class="card"><h2>{{ tr('الموقع العام', 'Public website') }}</h2>
    <p><a class="btn" href="{{ $tenant->siteUrl() }}">{{ tr('زيارة الموقع', 'Visit website') }}</a>
    <span dir="ltr">{{ $tenant->siteUrl() }}</span></p></section>@endif
</main>
<footer>{{ $profile->name }} · {{ tr('يعمل بواسطة', 'Powered by') }} <a href="{{ url('/') }}">UPC-SaaS</a></footer>
</body>
</html>
