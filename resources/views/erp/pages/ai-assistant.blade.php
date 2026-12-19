@extends('layouts.app')

@section('title', 'المساعد الذكي | UPC ERP')
@section('body')data-scope="erp" data-page="ai-assistant"@endsection

@push('styles')
<style>
body{font-family:system-ui,sans-serif;background:#F9F8F6;color:#0B1736;margin:0;padding:24px;max-width:820px;margin-inline:auto}
#chat{display:flex;flex-direction:column;gap:10px;margin:16px 0}
.msg{padding:12px 16px;border-radius:16px;max-width:85%;line-height:1.8;white-space:pre-wrap}
.me{background:#0B1736;color:#fff;align-self:flex-start}
.bot{background:#fff;border:1px solid #e5e0d8;align-self:flex-end}
.chips{display:flex;flex-wrap:wrap;gap:8px}.chips button{background:#fff;border:1px solid #ddd;border-radius:999px;padding:6px 14px;cursor:pointer;font:inherit}
form{display:flex;gap:8px}input{flex:1;padding:12px;border:1px solid #ccc;border-radius:999px;font:inherit}
form button{background:#F7941D;border:0;border-radius:999px;padding:12px 26px;font-weight:800;cursor:pointer}
</style>
@endpush

@section('content')
<div style="max-width:820px;margin-inline:auto;padding:24px">

<h1>🤖 المساعد الذكي</h1>
<p>اسأل بالعربي عن بيانات شركتك: الأقساط المتأخرة، تكاليف المشاريع، الحضور، المبيعات، الصيانة، الفواتير، الأرصدة.</p>
<div class="chips" id="chips"></div>
<div id="chat"></div>
<form id="askForm">
  <input id="q" placeholder="اكتب سؤالك هنا..." autocomplete="off" required>
  <button type="submit">اسأل</button>
</form>

</div>
@endsection

@push('scripts')
<script>
const chat=document.getElementById('chat'),q=document.getElementById('q');
const add=(text,cls)=>{const d=document.createElement('div');d.className='msg '+cls;d.textContent=text;chat.appendChild(d);d.scrollIntoView({behavior:'smooth'})};
async function ask(question){
  add(question,'me');
  const r=await fetch('/erp/api/ai/ask',{method:'POST',credentials:'same-origin',
    headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
    body:JSON.stringify({question})});
  const data=await r.json().catch(()=>({}));
  add(data.answer||'حدث خطأ، حاول مرة أخرى.','bot');
  renderChips(data.suggestions||[]);
}
function renderChips(list){
  const box=document.getElementById('chips');box.innerHTML='';
  list.forEach(s=>{const b=document.createElement('button');b.type='button';b.textContent=s;
    b.onclick=()=>ask(s);box.appendChild(b)});
}
document.getElementById('askForm').onsubmit=e=>{e.preventDefault();const v=q.value.trim();if(v){q.value='';ask(v)}};
renderChips(@json(\App\Ai\ArabicAssistant::suggestions()));
add('أهلًا! أنا مساعدك داخل النظام. اسألني عن شركتك بالعربي.','bot');
</script>
@endpush
