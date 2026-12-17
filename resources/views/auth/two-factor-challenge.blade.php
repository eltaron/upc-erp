<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Two-factor authentication</title>
<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#0f1c2e;color:#fff}.card{background:#fff;color:#14202e;padding:2rem;border-radius:12px;width:min(92vw,380px)}input{width:100%;padding:.7rem;margin:.4rem 0 1rem;box-sizing:border-box}button{width:100%;padding:.8rem;background:#e8762d;color:#fff;border:0;border-radius:8px;cursor:pointer}.err{color:#c0392b}</style></head>
<body><form class="card" method="POST" action="{{ route('erp.2fa.verify') }}">@csrf
<h2>{{ tr('التحقق بخطوتين','Two-factor authentication') }}</h2>
<p>{{ tr('أدخل الرمز من تطبيق المصادقة أو رمز استرداد.','Enter the code from your authenticator app or a recovery code.') }}</p>
@if($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
<label>{{ tr('الرمز','Code') }}<input name="code" autocomplete="one-time-code" required autofocus></label>
<button type="submit">{{ tr('تأكيد','Verify') }}</button></form></body></html>
