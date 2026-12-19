<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Two-factor authentication</title>
<style>body{font-family:system-ui,sans-serif;margin:2rem auto;max-width:560px;padding:0 1rem}input{width:100%;padding:.6rem;margin:.3rem 0 .8rem;box-sizing:border-box}button{padding:.7rem 1.2rem;background:#e8762d;color:#fff;border:0;border-radius:8px;cursor:pointer}code{background:#eef;padding:.2rem .4rem;word-break:break-all}.err{color:#c0392b}.ok{color:#1e7d32}</style></head>
<body><h2>{{ tr('التحقق بخطوتين (2FA)','Two-factor authentication (2FA)') }}</h2>
@if(session('status'))<p class="ok">{{ session('status') }}</p>@endif
@if($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
@if($recoveryCodes)<p>{{ tr('رموز الاسترداد — احفظها في مكان آمن، لن تظهر مرة أخرى:','Recovery codes — store them safely, they will not be shown again:') }}</p>
<ul>@foreach($recoveryCodes as $c)<li><code>{{ $c }}</code></li>@endforeach</ul>@endif
@if($enabled)
<p>{{ tr('التحقق بخطوتين مفعّل على حسابك.','Two-factor authentication is enabled on your account.') }}</p>
<form method="POST" action="{{ route('erp.2fa.disable') }}">@csrf
<label>{{ tr('كلمة المرور','Password') }}<input type="password" name="password" required></label>
<button type="submit">{{ tr('تعطيل','Disable') }}</button></form>
@else
<p>{{ tr('أضف هذا السر إلى تطبيق المصادقة ثم أدخل الرمز للتفعيل:','Add this secret to your authenticator app, then enter a code to enable:') }}</p>
<p><code>{{ $secret }}</code></p><p><code>{{ $otpauth }}</code></p>
<form method="POST" action="{{ route('erp.2fa.confirm') }}">@csrf
<label>{{ tr('رمز المصادقة','Authentication code') }}<input name="code" autocomplete="one-time-code" required></label>
<label>{{ tr('كلمة المرور','Password') }}<input type="password" name="password" required></label>
<button type="submit">{{ tr('تفعيل','Enable') }}</button></form>
@endif
<p><a href="{{ route('erp.dashboard') }}">{{ tr('عودة إلى النظام','Back to ERP') }}</a></p></body></html>
