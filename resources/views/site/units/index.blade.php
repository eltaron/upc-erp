<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>الوحدات المتاحة | {{ $tenant?->name ?? 'UPC' }}</title>
<style>
body{font-family:system-ui,sans-serif;background:#F9F8F6;color:#0B1736;margin:0;padding:24px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px}
.card{background:#fff;border:1px solid #e5e0d8;border-radius:14px;padding:16px}
.badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.8rem;color:#fff}
.available{background:#1a936f}.reserved{background:#e8a13a}.sold{background:#b23a48}.rented{background:#4361ee}.blocked{background:#777}
a{color:#0B1736;text-decoration:none} .price{font-weight:800;color:#c46a00}
svg rect{cursor:pointer} svg text{font-size:11px;fill:#fff;font-weight:700}
</style>
</head>
<body>
<h1>الوحدات المتاحة للحجز أونلاين</h1>

<h2>المخطط التفاعلي حسب الدور</h2>
@foreach($units->groupBy(fn($u)=>(int)($u->floor ?? 0)) as $floor => $group)
  <h3>الدور {{ $floor }}</h3>
  <svg width="100%" height="90" role="img" aria-label="مخطط الدور {{ $floor }}">
    @foreach($group->values() as $i => $u)
      @php $colors=['available'=>'#1a936f','reserved'=>'#e8a13a','sold'=>'#b23a48','rented'=>'#4361ee','blocked'=>'#777']; @endphp
      <a href="{{ route('site.units.show', $u) }}">
        <rect x="{{ ($u->plan_x ?? $i) * 92 + 4 }}" y="{{ ($u->plan_y ?? 0) * 44 + 4 }}" width="84" height="38" rx="8" fill="{{ $colors[$u->status] ?? '#777' }}">
          <title>{{ $u->code }} — {{ $u->status }}</title>
        </rect>
        <text x="{{ ($u->plan_x ?? $i) * 92 + 14 }}" y="{{ ($u->plan_y ?? 0) * 44 + 28 }}">{{ $u->code }}</text>
      </a>
    @endforeach
  </svg>
@endforeach

<h2>كل الوحدات</h2>
<div class="grid">
@foreach($units as $u)
  <div class="card">
    <span class="badge {{ $u->status }}">{{ $u->status }}</span>
    <h3><a href="{{ route('site.units.show', $u) }}">{{ $u->code }} — {{ $u->name ?? $u->type }}</a></h3>
    <p>{{ $u->development?->name_ar ?? $u->development?->name }} · الدور {{ $u->floor }} · {{ $u->area_sqm }} م² · {{ $u->rooms }} غرف</p>
    <p class="price">{{ number_format((float)$u->price) }} {{ $u->currency }}</p>
    <p>مقدم الحجز: {{ number_format($u->depositAmount()) }} {{ $u->currency }}</p>
  </div>
@endforeach
</div>
</body>
</html>
