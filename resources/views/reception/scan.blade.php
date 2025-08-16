<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Reception Scanner</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0;background:#0b1220;color:#e5e7eb}
  .wrap{max-width:720px;margin:40px auto;padding:24px}
  h1{font-size:24px;margin:0 0 16px}
  .scanbox{background:#111827;border:1px solid #1f2937;border-radius:8px;padding:16px}
  input[type=text]{width:100%;font-size:20px;padding:12px;border-radius:6px;border:1px solid #374151;background:#0f172a;color:#e5e7eb;outline:none}
  .row{display:flex;gap:8px;margin-top:10px;align-items:center}
  .btn{padding:10px 14px;border-radius:6px;background:#374151;border:1px solid #4b5563;color:#e5e7eb;cursor:pointer}
  .btn:disabled{opacity:.6;cursor:not-allowed}
  .status{margin-top:12px;padding:10px;border-radius:6px;display:none}
  .ok{background:#064e3b;border:1px solid #065f46}
  .bad{background:#7f1d1d;border:1px solid #991b1b}
  .msg{color:#9ca3af;font-size:12px;margin-top:8px;white-space:pre-wrap}
</style>
</head>
<body>
<div class="wrap">
  <h1>Reception Scanner</h1>
  <div class="scanbox">
    <form id="f" autocomplete="off">
      <div class="row">
        <input id="qr" name="qr" type="text" placeholder="Scan or paste token…" autofocus autocomplete="off" />
        <button id="go" class="btn" type="submit">Submit</button>
      </div>
    </form>
    <div id="ok"  class="status ok">Checked in ✔</div>
    <div id="bad" class="status bad">Invalid / already processed ✖</div>
    <div id="msg" class="msg"></div>
  </div>
</div>
<script>
(function(){
  const el = document.getElementById(qr);
  const ok = document.getElementById(ok);
  const bad = document.getElementById(bad);
  const msg = document.getElementById(msg);
  const form = document.getElementById(f);
  const go = document.getElementById(go);

  const show = (which, text) => {
    ok.style.display = which===ok ? block : none;
    bad.style.display = which===bad ? block : none;
    msg.textContent = text || ;
  };
  const clear = () => { el.value=; el.focus(); };

  window.addEventListener(load,()=>el.focus());

  async function submitToken(token){
    show(, );
    go.disabled = true;
    try{
      const r = await fetch(/api/reception/validate, {
        method:POST,
        headers:{Content-Type:application/json},
        body: JSON.stringify({token})
      });
      const text = await r.text();
      let j = {};
      try { j = JSON.parse(text); } catch(e) {}
      if(r.ok && j && j.valid === true){
        show(ok, OK);
      } else {
        show(bad, Server
