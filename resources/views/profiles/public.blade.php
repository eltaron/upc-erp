<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $profile->name }} — {{ $profile->headline }}</title>
<meta name="description" content="{{ Str::limit(strip_tags($profile->bio ?? ''), 150) }}">
<style>
body{font-family:system-ui,sans-serif;background:#F9F8F6;color:#0B1736;margin:0}
.hero{background:linear-gradient(135deg,#0B1736,#16305e);color:#fff;padding:56px 24px;text-align:center}
.hero img{width:128px;height:128px;border-radius:50%;object-fit:cover;border:4px solid #F7941D;background:#fff}
.hero h1{margin:14px 0 4px}.hero .headline{color:#F7941D;font-weight:700}
main{max-width:880px;margin-inline:auto;padding:24px}
section{background:#fff;border:1px solid #e5e0d8;border-radius:16px;padding:22px;margin-bottom:16px}
.chip{display:inline-block;background:#eef2f8;border-radius:999px;padding:4px 14px;margin:3px}
a.btn{display:inline-block;background:#F7941D;color:#0B1736;font-weight:800;border-radius:999px;padding:10px 24px;text-decoration:none}
.item{border-inline-start:3px solid #F7941D;padding-inline-start:14px;margin-bottom:14px}
.muted{color:#667}
</style>
</head>
<body>
<header class="hero">
  @if($profile->photo)<img src="{{ $profile->photo }}" alt="{{ $profile->name }}">@endif
  <h1>{{ $profile->name }}</h1>
  <div class="headline">{{ $profile->headline }}</div>
  <p>{{ $profile->location }} @if($profile->email)· {{ $profile->email }}@endif @if($profile->phone)· {{ $profile->phone }}@endif</p>
  <a class="btn" href="{{ route('profiles.cv', $profile->slug) }}">تحميل / طباعة CV</a>
  @foreach($profile->socials ?? [] as $network => $url)
    @if($url)<a class="btn" href="{{ $url }}" target="_blank" rel="noopener">{{ $network }}</a>@endif
  @endforeach
</header>
<main>
  @if($profile->bio)<section><h2>نبذة</h2><p>{{ $profile->bio }}</p></section>@endif
  @if($profile->skills)<section><h2>المهارات</h2>@foreach($profile->skills as $s)<span class="chip">{{ $s }}</span>@endforeach</section>@endif
  @if($profile->experience)<section><h2>الخبرات</h2>
    @foreach($profile->experience as $e)<div class="item">
      <strong>{{ $e['title'] ?? '' }}</strong> — {{ $e['company'] ?? '' }}
      <div class="muted">{{ $e['from'] ?? '' }} – {{ $e['to'] ?? 'الآن' }}</div>
      <p>{{ $e['summary'] ?? '' }}</p></div>@endforeach</section>@endif
  @if($profile->projects)<section><h2>المشاريع</h2>
    @foreach($profile->projects as $p)<div class="item">
      <strong>{{ $p['title'] ?? '' }}</strong> @if(!empty($p['year']))<span class="muted">({{ $p['year'] }})</span>@endif
      @if(!empty($p['role']))<div class="muted">{{ $p['role'] }}</div>@endif
      <p>{{ $p['summary'] ?? '' }}</p></div>@endforeach</section>@endif
  @if($profile->education)<section><h2>التعليم</h2>
    @foreach($profile->education as $e)<div class="item"><strong>{{ $e['degree'] ?? '' }}</strong> — {{ $e['school'] ?? '' }} <span class="muted">{{ $e['year'] ?? '' }}</span></div>@endforeach</section>@endif
  @if($profile->certifications)<section><h2>الشهادات</h2>@foreach($profile->certifications as $c)<span class="chip">{{ is_array($c) ? ($c['name'] ?? '') : $c }}</span>@endforeach</section>@endif
</main>
</body>
</html>
