<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><title>CV — {{ $profile->name }}</title>
<style>
body{font-family:system-ui,sans-serif;color:#111;margin:32px;line-height:1.7}
h1{margin:0}h2{border-bottom:2px solid #F7941D;padding-bottom:4px;margin-top:26px}
.muted{color:#555}.chip{display:inline-block;border:1px solid #ccc;border-radius:999px;padding:2px 12px;margin:2px}
@media print{button{display:none}body{margin:12px}}
</style>
</head>
<body>
<button onclick="print()">🖨 طباعة / حفظ PDF</button>
<h1>{{ $profile->name }}</h1>
<div><strong>{{ $profile->headline }}</strong></div>
<div class="muted">{{ $profile->location }} · {{ $profile->email }} · {{ $profile->phone }}</div>
@if($profile->bio)<h2>نبذة</h2><p>{{ $profile->bio }}</p>@endif
@if($profile->skills)<h2>المهارات</h2>@foreach($profile->skills as $s)<span class="chip">{{ $s }}</span>@endforeach @endif
@if($profile->experience)<h2>الخبرات العملية</h2>
@foreach($profile->experience as $e)<p><strong>{{ $e['title'] ?? '' }}</strong> — {{ $e['company'] ?? '' }}
<span class="muted">({{ $e['from'] ?? '' }} – {{ $e['to'] ?? 'الآن' }})</span><br>{{ $e['summary'] ?? '' }}</p>@endforeach @endif
@if($profile->projects)<h2>المشاريع</h2>
@foreach($profile->projects as $p)<p><strong>{{ $p['title'] ?? '' }}</strong> <span class="muted">{{ $p['year'] ?? '' }}</span><br>{{ $p['summary'] ?? '' }}</p>@endforeach @endif
@if($profile->education)<h2>التعليم</h2>
@foreach($profile->education as $e)<p><strong>{{ $e['degree'] ?? '' }}</strong> — {{ $e['school'] ?? '' }} ({{ $e['year'] ?? '' }})</p>@endforeach @endif
@if($profile->certifications)<h2>الشهادات</h2><p>{{ collect($profile->certifications)->map(fn($c)=>is_array($c)?($c['name']??''):$c)->implode(' · ') }}</p>@endif
</body>
</html>
