<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Reception Scan</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;margin:0;padding:16px;background:#0b1b2b;color:#e8f1ff}
h1{margin:0 0 12px 0;font-size:20px}
#token{width:100%;font-size:28px;padding:12px;border-radius:8px;border:2px solid #345}
.result{margin-top:12px;padding:12px;border-radius:8px}
.ok{background:#0f5132}
.err{background:#842029}
.grid{display:grid;gap:12px;grid-template-columns:1fr 1fr}
.card{padding:10px;border-radius:8px;background:#13293d}
small{color:#9fbad1}
label{display:block;margin:10px 0 4px}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  const input=document.getElementById('token');
  const res=document.getElementById('res');
  const form=document.getElementById('f');
  const focus=()=>input.focus();
  focus();

  form.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const token=input.value.trim();
    if(!token) return;
    const r=await fetch('/reception/scan',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:'token='+encodeURIComponent(token)});
    const j=await r.json();
    res.className='result '+(j.ok?'ok':'err');
    res.innerHTML = j.ok
      ? `<b>OK — ${j.already?'Already Came':'Checked In'}</b><br>
         #${j.res.reservation_id} • ${j.res.first_name||''} ${j.res.last_name||''} • Party ${j.res.guest_num}<br>
         <small>${j.res.reserve_date} ${j.res.reserve_time}</small>`
      : `<b>ERROR:</b> ${j.reason||'Unknown'}`;
    input.value='';
    setTimeout(()=>{res.innerHTML=''; focus();}, 1200);
  });

  document.addEventListener('keydown', (e)=>{ if(e.key==='Enter'){ form.dispatchEvent(new Event('submit')); } });
});
</script>
</head>
<body>
  <h1>Reception — Scan</h1>
  <form id="f" autocomplete="off">
    <label>Scan QR token</label>
    <input id="token" name="token" autofocus autocomplete="off" inputmode="none" />
  </form>
  <div id="res" class="result"></div>

  <div class="grid">
    <div class="card">
      <b>Green list (Welcome/Came)</b>
      <ul>
        @foreach($greens as $g)
          <li>#{{ $g->reservation_id }} — {{ $g->first_name }} {{ $g->last_name }} ({{ $g->guest_num }}) <small>{{ $g->reserve_time }}</small></li>
        @endforeach
      </ul>
    </div>
    <div class="card">
      <b>Red list (Denied/No-Show)</b>
      <ul>
        @foreach($reds as $g)
          <li>#{{ $g->reservation_id }} — {{ $g->first_name }} {{ $g->last_name }} ({{ $g->guest_num }}) <small>{{ $g->reserve_time }}</small></li>
        @endforeach
      </ul>
    </div>
  </div>
</body>
</html>
