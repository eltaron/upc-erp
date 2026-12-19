<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>باقات الخدمات | {{ $tenant?->name ?? 'UPC' }}</title>
<style>
body{font-family:system-ui,sans-serif;background:#F9F8F6;color:#0B1736;margin:0;padding:24px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;max-width:1200px;margin-inline:auto}
.card{background:#fff;border:1px solid #e5e0d8;border-radius:16px;padding:20px}
.card.featured{border:2px solid #F7941D}
.price{font-size:1.6rem;font-weight:900;color:#c46a00}
input,textarea{width:100%;padding:9px;margin:5px 0;border:1px solid #ccc;border-radius:8px;box-sizing:border-box}
button{background:#F7941D;border:0;border-radius:999px;padding:10px 24px;font-weight:800;cursor:pointer}
.ok{background:#e6f4ea;border:1px solid #1a936f;padding:14px;border-radius:12px;max-width:1200px;margin:0 auto 16px}
</style>
</head>
<body>
<h1 style="text-align:center">باقات خدماتنا</h1>
@if(session('order'))
  <div class="ok"><strong>تم استلام طلبك.</strong> الإجمالي {{ number_format(session('order')['total']) }}
  {{ session('order')['currency'] }} — {{ session('order')['instructions'] }}</div>
@endif
<div class="grid">
@foreach($packages as $p)
  <div class="card {{ $p->is_featured ? 'featured' : '' }}">
    <h3>{{ $p->name_ar ?: $p->name }}</h3>
    <p>{{ $p->description }}</p>
    <p class="price">{{ number_format((float)$p->price) }} {{ $p->currency }}
      <small>/ {{ ['one_time'=>'مرة واحدة','monthly'=>'شهريًا','yearly'=>'سنويًا','per_project'=>'للمشروع'][$p->billing_period] ?? $p->billing_period }}</small></p>
    @if($p->features)<ul>@foreach($p->features as $f)<li>{{ $f }}</li>@endforeach</ul>@endif
    <form method="post" action="{{ route('site.packages.order', $p) }}">
      @csrf
      <input name="name" required placeholder="الاسم">
      <input name="phone" required placeholder="رقم الجوال / واتساب">
      <input name="email" type="email" placeholder="البريد الإلكتروني">
      <input name="company" placeholder="الشركة (اختياري)">
      <button type="submit">اطلب الباقة</button>
    </form>
  </div>
@endforeach
</div>
</body>
</html>
