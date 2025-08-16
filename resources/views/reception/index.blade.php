<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Reception Check-In</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { --ok:#16a34a; --bad:#dc2626; --muted:#64748b; }
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin:0; background:#f8fafc; }
    .wrap { min-height: 100vh; display:flex; align-items:center; justify-content:center; }
    .card { background:#fff; padding:2rem; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,.06); width:min(560px,92vw); }
    h1 { margin:0 0 1rem; font-size:1.5rem; color:#0f172a; }
    input { width:100%; font-size:1.6rem; padding:0.75rem 1rem; border:1px solid #cbd5e1; border-radius:10px; }
    input:focus { outline:none; border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14,165,233,.2); }
    .hint { color:var(--muted); margin-top:0.5rem; font-size:.9rem; }
    #result { margin-top:1.25rem; font-size:1.25rem; font-weight:600; }
    .ok { color:var(--ok); }
    .fail { color:var(--bad); }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>Reception Check-In</h1>
      <input id="scanInput" type="text" placeholder="Scan QR or paste token" autofocus autocomplete="off" spellcheck="false">
      <div class="hint">Scanner in keyboard-wedge mode: it will “type” the token and press Enter.</div>
      <div id="result" class="hint">Ready.</div>
    </div>
  </div>

  <script>
    const input = document.getElementById('scanInput');
    const result = document.getElementById('result');

    async function validateAndShow(token) {
      if (!token) return;
      try {
        const r = await fetch('/api/reception/validate', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ token })
        });
        if (!r.ok) throw new Error('Network error');
        const data = await r.json();
        if (data.valid) {
          result.textContent = 'Came ✅';
          result.className = 'ok';
        } else {
          result.textContent = 'Invalid ❌';
          result.className = 'fail';
        }
      } catch (e) {
        result.textContent = 'Error contacting server ❌';
        result.className = 'fail';
      } finally {
        input.value = '';
        setTimeout(() => { input.focus(); }, 50);
      }
    }

    // Submit on Enter or when scanners send newline
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        validateAndShow(input.value.trim());
      }
    });

    // Fallback if scanner fires change()
    input.addEventListener('change', () => validateAndShow(input.value.trim()));

    // Keep focus sticky
    window.addEventListener('load', () => input.focus());
    window.addEventListener('click', () => input.focus());
  </script>
</body>
</html>
