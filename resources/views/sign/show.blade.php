<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>توقيع: {{ $request->title }}</title>
<style>
body{font-family:system-ui,sans-serif;background:#F9F8F6;color:#0B1736;margin:0;padding:24px;max-width:820px;margin-inline:auto}
.doc{background:#fff;border:1px solid #e5e0d8;border-radius:14px;padding:22px;line-height:1.9}
canvas{border:1px dashed #999;border-radius:10px;background:#fff;touch-action:none;width:100%;height:180px}
input[type=text]{width:100%;padding:12px;font-size:1.2rem;border:1px solid #ccc;border-radius:8px}
button{background:#F7941D;border:0;border-radius:999px;padding:12px 30px;font-weight:800;cursor:pointer}
button.ghost{background:#eee}.ok{background:#e6f4ea;border:1px solid #1a936f;padding:14px;border-radius:12px}
</style>
</head>
<body>
<h1>{{ $request->title }}</h1>
<p>المطلوب توقيع: <strong>{{ $request->signer_name }}</strong></p>
<div class="doc">{!! $request->body !!}</div>

@if($request->status === 'signed')
  <div class="ok"><strong>تم التوقيع بنجاح.</strong><br>
  الوقت: {{ $request->signed_at }}<br>SHA-256: <code>{{ $request->document_hash }}</code></div>
@elseif(in_array($request->status, ['declined','expired']))
  <div class="ok">هذا الطلب {{ $request->status === 'declined' ? 'تم رفضه' : 'انتهت صلاحيته' }}.</div>
@else
  <h2>التوقيع</h2>
  <label><input type="radio" name="mode" value="drawn" checked> رسم التوقيع</label>
  <label><input type="radio" name="mode" value="typed"> كتابة الاسم</label>
  <canvas id="pad" width="760" height="180"></canvas>
  <input type="text" id="typed" placeholder="اكتب اسمك الكامل" hidden>
  <p><label><input type="checkbox" id="agree"> أوافق على التوقيع إلكترونيًا على هذا المستند</label></p>
  <button id="signBtn" type="button">توقيع</button>
  <button class="ghost" id="clearBtn" type="button">مسح</button>
  <form method="post" action="{{ route('sign.decline', $token) }}" style="display:inline">
    @csrf <button class="ghost" type="submit">رفض</button>
  </form>
  <script>
    const pad=document.getElementById('pad'),ctx=pad.getContext('2d');let drawing=false;
    const pos=e=>{const r=pad.getBoundingClientRect();return[(e.clientX-r.left)*pad.width/r.width,(e.clientY-r.top)*pad.height/r.height]};
    pad.addEventListener('pointerdown',e=>{drawing=true;ctx.beginPath();ctx.moveTo(...pos(e))});
    pad.addEventListener('pointermove',e=>{if(drawing){ctx.lineWidth=2.4;ctx.lineCap='round';ctx.lineTo(...pos(e));ctx.stroke()}});
    addEventListener('pointerup',()=>drawing=false);
    document.getElementById('clearBtn').onclick=()=>ctx.clearRect(0,0,pad.width,pad.height);
    document.querySelectorAll('input[name=mode]').forEach(r=>r.onchange=()=>{
      const typed=document.querySelector('input[name=mode]:checked').value==='typed';
      pad.hidden=typed;document.getElementById('typed').hidden=!typed;});
    document.getElementById('signBtn').onclick=async()=>{
      if(!document.getElementById('agree').checked){alert('يجب الموافقة أولًا');return}
      const mode=document.querySelector('input[name=mode]:checked').value;
      const signature=mode==='drawn'?pad.toDataURL('image/png'):document.getElementById('typed').value.trim();
      if(!signature){alert('وقّع أو اكتب اسمك');return}
      const r=await fetch('{{ route('sign.sign', $token) }}',{method:'POST',
        headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body:JSON.stringify({type:mode,signature,agree:true})});
      if(r.ok)location.reload();else alert('حدث خطأ، حاول مرة أخرى');
    };
  </script>
@endif
</body>
</html>
