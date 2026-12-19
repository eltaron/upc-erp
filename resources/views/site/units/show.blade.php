<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $unit->code }} | {{ $tenant?->name ?? 'UPC' }}</title>
<style>
body{font-family:system-ui,sans-serif;background:#F9F8F6;color:#0B1736;margin:0;padding:24px;max-width:900px;margin-inline:auto}
.tour{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
.tour figure{margin:0}.tour img{width:100%;border-radius:12px;aspect-ratio:16/9;object-fit:cover;background:#ddd}
input,textarea{width:100%;padding:10px;margin:6px 0;border:1px solid #ccc;border-radius:8px}
button{background:#F7941D;border:0;border-radius:999px;padding:12px 28px;font-weight:800;cursor:pointer}
.ok{background:#e6f4ea;border:1px solid #1a936f;padding:14px;border-radius:12px}
</style>
</head>
<body>
<p><a href="{{ route('site.units.index') }}">← كل الوحدات</a></p>
<h1>{{ $unit->code }} — {{ $unit->name ?? $unit->type }}</h1>
<p>{{ $unit->development?->name_ar ?? $unit->development?->name }} · الدور {{ $unit->floor }} · {{ $unit->area_sqm }} م² · {{ $unit->rooms }} غرف · {{ $unit->bathrooms }} حمام</p>
<p><strong>{{ number_format((float)$unit->price) }} {{ $unit->currency }}</strong> — الحالة: {{ $unit->status }}</p>
@if($unit->description)<p>{{ $unit->description }}</p>@endif

<h2>جولة افتراضية</h2>
<div class="tour">
@forelse($unit->tour_images ?? [] as $img)
  <figure>
    <img src="{{ $img['url'] ?? '' }}" alt="{{ $img['caption'] ?? $unit->code }}" loading="lazy"
         @if(!empty($img['is_360'])) data-360="true" title="صورة 360°" @endif>
    <figcaption>{{ $img['caption'] ?? '' }}@if(!empty($img['is_360'])) · 360°@endif</figcaption>
  </figure>
@empty
  <p>صور الجولة الافتراضية ستُضاف قريبًا.</p>
@endforelse
</div>

@if(session('booking'))
  <div class="ok">
    <strong>تم حجز الوحدة مؤقتًا.</strong>
    مقدم الحجز: {{ number_format(session('booking')['depositAmount']) }} {{ session('booking')['currency'] }}<br>
    {{ session('booking')['payment']['instructions'] }}<br>
    ينتهي الحجز المؤقت: {{ session('booking')['holdExpiresAt'] }}
  </div>
@elseif($unit->status === 'available')
  <h2>احجز أونلاين — مقدم {{ number_format($unit->depositAmount()) }} {{ $unit->currency }}</h2>
  <form method="post" action="{{ route('site.units.reserve', $unit) }}">
    @csrf
    <input name="name" required placeholder="الاسم الكامل">
    <input name="phone" required placeholder="رقم الجوال / واتساب">
    <input name="email" type="email" placeholder="البريد الإلكتروني (اختياري)">
    <textarea name="notes" placeholder="ملاحظات (اختياري)"></textarea>
    <button type="submit">تأكيد الحجز المؤقت</button>
  </form>
@else
  <p>هذه الوحدة غير متاحة للحجز حاليًا.</p>
@endif
</body>
</html>
