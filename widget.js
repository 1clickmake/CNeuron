(function () {
  const script = document.currentScript;
  if (!script) return;
  const baseUrl = new URL(script.src).origin;
  const agentId = parseInt(script.getAttribute('data-agent') || '1', 10);
  const apiKey = script.getAttribute('data-key') || '';
  const title = script.getAttribute('data-title') || 'CNeuron AI Assistant';

  const wrap = document.createElement('div');
  wrap.innerHTML = `
    <style>
      #cn-w-btn{position:fixed;right:20px;bottom:20px;z-index:99999;width:54px;height:54px;border-radius:50%;border:0;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;font-size:22px;cursor:pointer;box-shadow:0 10px 28px rgba(59,130,246,.38)}
      #cn-w-box{position:fixed;right:20px;bottom:84px;z-index:99999;width:340px;max-width:calc(100vw - 32px);height:440px;background:#0f172a;color:#f1f5f9;border:1px solid rgba(148,163,184,.25);border-radius:18px;display:none;flex-direction:column;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.55);font-family:system-ui,sans-serif}
      #cn-w-head{padding:12px 14px;background:rgba(30,41,59,.9);font-weight:700;font-size:14px;display:flex;justify-content:space-between;align-items:center}
      #cn-w-msgs{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px;font-size:13px}
      .cn-m{padding:8px 11px;border-radius:11px;max-width:85%;line-height:1.5;white-space:pre-wrap;word-break:break-word}
      .cn-u{align-self:flex-end;background:#2563eb;color:#fff}
      .cn-a{align-self:flex-start;background:#1e293b;color:#e2e8f0}
      #cn-w-form{display:flex;gap:6px;padding:10px;border-top:1px solid rgba(148,163,184,.18)}
      #cn-w-in{flex:1;background:#020617;border:1px solid rgba(148,163,184,.25);color:#fff;border-radius:9px;padding:8px 10px;font-size:13px;outline:none}
      #cn-w-send{background:#3b82f6;border:0;color:#fff;border-radius:9px;padding:0 12px;font-weight:600;cursor:pointer}
    </style>
    <button id="cn-w-btn" title="${title}">🧠</button>
    <div id="cn-w-box">
      <div id="cn-w-head"><span>🧠 ${title}</span><span id="cn-w-close" style="cursor:pointer;opacity:.7">✕</span></div>
      <div id="cn-w-msgs"><div class="cn-m cn-a">Hello! Ask me anything.</div></div>
      <form id="cn-w-form">
        <input id="cn-w-in" placeholder="Type a message..." />
        <button id="cn-w-send" type="submit">Send</button>
      </form>
    </div>`;
  document.body.appendChild(wrap);

  const btn = document.getElementById('cn-w-btn');
  const box = document.getElementById('cn-w-box');
  const msgs = document.getElementById('cn-w-msgs');
  const input = document.getElementById('cn-w-in');

  btn.onclick = () => { box.style.display = box.style.display === 'flex' ? 'none' : 'flex'; };
  document.getElementById('cn-w-close').onclick = () => { box.style.display = 'none'; };

  document.getElementById('cn-w-form').onsubmit = async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    const u = document.createElement('div');
    u.className = 'cn-m cn-u';
    u.textContent = text;
    msgs.appendChild(u);

    const a = document.createElement('div');
    a.className = 'cn-m cn-a';
    a.textContent = '...';
    msgs.appendChild(a);
    msgs.scrollTop = msgs.scrollHeight;

    try {
      const res = await fetch(baseUrl + '/api.php?action=widget_chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CNeuron-Key': apiKey },
        body: JSON.stringify({ agent_id: agentId, prompt: text })
      });
      const json = await res.json();
      a.textContent = json.success ? (json.data.reply || '(empty)') : ('Error: ' + (json.error || 'failed'));
    } catch (err) {
      a.textContent = 'Connection error.';
    }
    msgs.scrollTop = msgs.scrollHeight;
  };
})();
