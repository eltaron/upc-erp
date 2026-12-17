<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Password reset</title>
<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#0f1c2e}.card{background:#fff;padding:2rem;border-radius:12px;width:min(92vw,380px)}input{width:100%;padding:.7rem;margin:.4rem 0 1rem;box-sizing:border-box}button{width:100%;padding:.8rem;background:#e8762d;color:#fff;border:0;border-radius:8px;cursor:pointer}.err{color:#c0392b}</style></head>
<body><form class="card" method="POST" action="{{ route('portal.password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<h2>{{ tr('كلمة مرور جديدة','New password') }}</h2>
@if($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
<label>{{ tr('البريد الإلكتروني','Email') }}<input type="email" name="email" value="{{ $email }}" required></label>
<label>{{ tr('كلمة المرور الجديدة','New password') }}<input type="password" name="password" required></label>
<label>{{ tr('تأكيد كلمة المرور','Confirm password') }}<input type="password" name="password_confirmation" required></label>
<button type="submit">{{ tr('حفظ','Save') }}</button></form></body></html>
