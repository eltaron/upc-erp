<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Password reset</title>
<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#0f1c2e}.card{background:#fff;padding:2rem;border-radius:12px;width:min(92vw,380px)}input{width:100%;padding:.7rem;margin:.4rem 0 1rem;box-sizing:border-box}button{width:100%;padding:.8rem;background:#e8762d;color:#fff;border:0;border-radius:8px;cursor:pointer}.ok{color:#1e7d32}</style></head>
<body><form class="card" method="POST" action="{{ route('portal.password.email') }}">@csrf
<h2>{{ tr('استعادة كلمة المرور','Reset password') }}</h2>
@if(session('status'))<p class="ok">{{ session('status') }}</p>@endif
<label>{{ tr('البريد الإلكتروني','Email') }}<input type="email" name="email" required autofocus></label>
<button type="submit">{{ tr('إرسال رابط الاستعادة','Send reset link') }}</button></form></body></html>
