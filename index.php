<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CNeuron — Neuron AI Control Dashboard</title>
<style>
  :root {
    --bg: #090d1a;
    --card: rgba(15, 23, 42, 0.78);
    --border: rgba(148, 163, 184, 0.18);
    --text: #f1f5f9;
    --muted: #94a3b8;
    --accent: #60a5fa;
    --green: #34d399;
    --amber: #fbbf24;
    --rose: #fb7185;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background:
      radial-gradient(circle at 12% 18%, rgba(59, 130, 246, 0.16), transparent 42%),
      radial-gradient(circle at 86% 80%, rgba(139, 92, 246, 0.14), transparent 45%),
      var(--bg);
    color: var(--text);
    min-height: 100vh;
  }
  .hidden { display: none !important; }
  input, select, textarea {
    width: 100%;
    background: rgba(9, 13, 26, 0.85);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 10px;
    padding: 9px 12px;
    font-size: 13.5px;
    font-family: inherit;
    outline: none;
  }
  input:focus, select:focus, textarea:focus { border-color: rgba(96, 165, 250, 0.6); }
  .btn {
    border: 1px solid var(--border);
    background: rgba(51, 65, 85, 0.55);
    color: var(--text);
    padding: 8px 14px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .btn-primary { background: linear-gradient(135deg, #3b82f6, #6366f1); border: 0; color: #fff; }
  .btn-ok { background: rgba(52, 211, 153, 0.18); border-color: rgba(52, 211, 153, 0.45); color: #6ee7b7; }
  .btn-no { background: rgba(251, 113, 133, 0.16); border-color: rgba(251, 113, 133, 0.4); color: #fda4af; }
  .btn-sm { padding: 5px 10px; font-size: 12px; }

  .login-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
  .login-card {
    max-width: 390px; width: 100%;
    background: var(--card); backdrop-filter: blur(18px);
    border: 1px solid var(--border); border-radius: 20px;
    padding: 34px 28px; text-align: center;
  }

  .wrap { max-width: 1200px; margin: 0 auto; padding: 18px; }
  .topbar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    padding-bottom: 14px; margin-bottom: 18px; border-bottom: 1px solid var(--border);
  }
  .brand { font-size: 19px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
  .badge { padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; background: rgba(96, 165, 250, 0.16); color: #93c5fd; }

  .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 18px; }
  .kpi { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px; }
  .kpi .lbl { font-size: 12px; color: var(--muted); }
  .kpi .val { font-size: 22px; font-weight: 800; margin-top: 4px; }

  .tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
  .tab { background: rgba(30, 41, 59, 0.55); border: 1px solid var(--border); color: var(--muted); padding: 8px 14px; border-radius: 10px; cursor: pointer; font-size: 13px; font-weight: 600; }
  .tab.active { background: rgba(59, 130, 246, 0.22); border-color: rgba(96, 165, 250, 0.55); color: #fff; }

  .card { background: var(--card); backdrop-filter: blur(14px); border: 1px solid var(--border); border-radius: 16px; padding: 18px; margin-bottom: 16px; }
  .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 16px; }

  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th, td { padding: 10px 8px; border-bottom: 1px solid rgba(148, 163, 184, 0.12); text-align: left; vertical-align: top; }
  th { color: var(--muted); font-weight: 600; font-size: 12px; }
  pre.code { background: #020617; border: 1px solid var(--border); border-radius: 10px; padding: 12px; font-size: 12px; overflow-x: auto; white-space: pre-wrap; word-break: break-word; margin: 8px 0 0; }
</style>
</head>
<body>

<div id="login-view" class="login-wrap">
  <div class="login-card">
    <div style="font-size:38px;margin-bottom:8px">🧠</div>
    <h1 style="margin:0 0 6px;font-size:21px">CNeuron</h1>
    <p style="margin:0 0 20px;font-size:13px;color:var(--muted)" data-t="login_sub">Self-Hosted Neuron AI Control Dashboard</p>
    <form onsubmit="doLogin(event)" style="display:flex;flex-direction:column;gap:10px">
      <input type="password" id="login-pw" placeholder="Admin Password (default: admin1234)" required>
      <button type="submit" class="btn btn-primary" style="justify-content:center;padding:10px">Sign In</button>
    </form>
    <div id="login-err" style="color:var(--rose);font-size:12.5px;margin-top:10px;min-height:18px"></div>
  </div>
</div>

<div id="app-view" class="wrap hidden">
  <header class="topbar">
    <div class="brand">
      <span>🧠 CNeuron</span>
      <span class="badge">Neuron AI v4</span>
      <span id="composer-warn" class="badge hidden" style="background:rgba(251,113,133,.2);color:#fda4af">composer install needed</span>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
      <select id="ui-lang" style="width:auto;padding:6px 10px;font-size:12.5px" onchange="setUiLang(this.value)">
        <option value="en">🇺🇸 English</option>
        <option value="ko">🇰🇷 한국어</option>
      </select>
      <a href="https://forum.cmake.work/page/cneuron" target="_blank" class="btn btn-sm" style="text-decoration:none">📖 Docs</a>
      <a href="https://github.com/1clickmake/CHost" target="_blank" class="btn btn-sm" style="text-decoration:none">⚡ Powered by CHost</a>
      <button class="btn btn-sm" onclick="refreshAll()">🔄</button>
      <button class="btn btn-sm" onclick="doLogout()">Logout</button>
    </div>
  </header>

  <section class="kpis">
    <div class="kpi"><div class="lbl" data-t="kpi_runs">Total Runs</div><div class="val" id="k-runs">0</div></div>
    <div class="kpi"><div class="lbl" data-t="kpi_tokens">Total Tokens</div><div class="val" id="k-tokens">0</div></div>
    <div class="kpi"><div class="lbl" data-t="kpi_cost">Est. Cost (USD)</div><div class="val" id="k-cost">$0.00</div></div>
    <div class="kpi"><div class="lbl" data-t="kpi_approvals">Pending Approvals</div><div class="val" id="k-approvals" style="color:var(--amber)">0</div></div>
    <div class="kpi"><div class="lbl" data-t="kpi_rag">RAG Docs / Tools</div><div class="val" id="k-rag">0 / 0</div></div>
  </section>

  <nav class="tabs">
    <button class="tab active" onclick="openTab('playground', this)" data-t="tab_play">🤖 Playground &amp; Agents</button>
    <button class="tab" onclick="openTab('approvals', this)" data-t="tab_app">⏳ Approvals</button>
    <button class="tab" onclick="openTab('traces', this)" data-t="tab_traces">📊 Traces &amp; Cost</button>
    <button class="tab" onclick="openTab('rag', this)" data-t="tab_rag">📚 RAG Debugger</button>
    <button class="tab" onclick="openTab('tools', this)" data-t="tab_tools">🔗 Webhook Tools &amp; Widget</button>
  </nav>

  <!-- 1. Playground & Agents -->
  <section id="tab-playground" class="tab-pane">
    <div class="grid-2">
      <div class="card">
        <h3 style="margin-top:0" data-t="agent_cfg">⚙️ Agent &amp; LLM Switcher</h3>
        <div style="display:flex;flex-direction:column;gap:10px">
          <select id="ag-select" onchange="fillAgentForm(this.value)"></select>
          <input id="ag-name" placeholder="Agent Name">
          <div style="display:flex;gap:8px">
            <select id="ag-provider" onchange="onProviderChange()">
              <option value="openai">OpenAI</option>
              <option value="anthropic">Anthropic (Claude)</option>
              <option value="gemini">Google Gemini</option>
              <option value="ollama">Ollama (Local)</option>
            </select>
            <input id="ag-model" placeholder="Model (e.g. gpt-4o-mini, gemini-2.5-flash)">
          </div>
          <input id="ag-key" type="password" placeholder="API Key (leave blank to keep existing)">
          <input id="ag-url" placeholder="Base URL (Ollama only, e.g. http://127.0.0.1:11434/api)">
          <textarea id="ag-inst" rows="4" placeholder="System instructions..."></textarea>
          <div style="display:flex;gap:8px">
            <button class="btn btn-primary" onclick="saveAgent(false)" data-t="btn_save_agent">Save Selected</button>
            <button class="btn" onclick="saveAgent(true)" data-t="btn_new_agent">+ Save as New</button>
          </div>
        </div>
      </div>

      <div class="card" style="display:flex;flex-direction:column">
        <h3 style="margin-top:0" data-t="play_title">💬 Interactive Playground</h3>
        <div id="play-log" style="flex:1;min-height:240px;max-height:360px;overflow-y:auto;background:rgba(2,6,23,.55);border:1px solid var(--border);border-radius:12px;padding:12px;margin-bottom:10px;font-size:13.5px;line-height:1.6"></div>
        <div style="display:flex;gap:8px">
          <input id="play-input" placeholder="Test your Neuron AI agent, RAG context, and Webhook tools..." onkeydown="if(event.key==='Enter') runPlayground()">
          <button id="play-btn" class="btn btn-primary" onclick="runPlayground()">Run</button>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. Approvals -->
  <section id="tab-approvals" class="tab-pane hidden">
    <div class="card">
      <h3 style="margin-top:0" data-t="app_title">⏳ Human-in-the-Loop Approval Queue</h3>
      <p style="font-size:13px;color:var(--muted)" data-t="app_desc">Tools marked "Require Approval" pause here before firing external HTTP webhooks. Review or edit payload and approve.</p>
      <div id="approvals-list"></div>
    </div>
  </section>

  <!-- 3. Traces -->
  <section id="tab-traces" class="tab-pane hidden">
    <div class="card" style="overflow-x:auto">
      <h3 style="margin-top:0" data-t="trace_title">📊 Execution Traces &amp; Token Cost</h3>
      <table>
        <thead>
          <tr><th>Time</th><th>Agent / Model</th><th>Prompt</th><th>Tokens (In/Out)</th><th>Cost / Latency</th><th>Status</th></tr>
        </thead>
        <tbody id="traces-tbody"></tbody>
      </table>
    </div>
  </section>

  <!-- 4. RAG Debugger -->
  <section id="tab-rag" class="tab-pane hidden">
    <div class="grid-2">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
          <h3 style="margin:0" data-t="rag_up_title">📄 Upload Knowledge Document</h3>
          <button type="button" class="btn btn-sm" onclick="fillSampleRag()" data-t="btn_sample">✨ Load Sample</button>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px">
          <input id="rag-title" placeholder="Document Title (e.g. Refund Policy 2026)">
          <input id="rag-chunk" type="number" value="600" placeholder="Chunk Size (chars)">
          <textarea id="rag-content" rows="7" placeholder="Paste Markdown, TXT, or policy text here..."></textarea>
          <button class="btn btn-primary" onclick="uploadRag()">Chunk &amp; Index</button>
        </div>
        <hr style="border:0;border-top:1px solid var(--border);margin:16px 0">
        <div id="rag-docs-list"></div>
      </div>

      <div class="card">
        <h3 style="margin-top:0" data-t="rag_dbg_title">🔍 Retrieval Score Debugger</h3>
        <p style="font-size:13px;color:var(--muted)" data-t="rag_dbg_desc">Test what chunks and similarity scores are injected into your agent for a given query.</p>
        <div style="display:flex;gap:8px;margin-bottom:12px">
          <input id="rag-q" placeholder="Test query (e.g. refund shipping fee)" onkeydown="if(event.key==='Enter') searchRag()">
          <button class="btn btn-primary" onclick="searchRag()">Search</button>
        </div>
        <div id="rag-hits"></div>
      </div>
    </div>
  </section>

  <!-- 5. Tools & Widget -->
  <section id="tab-tools" class="tab-pane hidden">
    <div class="grid-2">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
          <h3 style="margin:0" data-t="tool_title">🔗 Register External REST API / Webhook Tool</h3>
          <button type="button" class="btn btn-sm" onclick="fillSampleTool()" data-t="btn_sample">✨ Load Sample</button>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px">
          <input id="tl-name" placeholder="Tool Name (e.g. refund_order)">
          <input id="tl-desc" placeholder="Description for AI (e.g. Refund a customer order by order_id)">
          <div style="display:flex;gap:8px">
            <select id="tl-method" style="max-width:110px"><option>POST</option><option>GET</option><option>PUT</option></select>
            <input id="tl-url" placeholder="https://shop.example.com/api/refund">
          </div>
          <input id="tl-headers" value="{}" placeholder='Headers JSON (e.g. {"Authorization":"Bearer xxx"})'>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
            <input type="checkbox" id="tl-req-app" checked style="width:auto">
            <span data-t="tool_req_app">Require Human Approval before executing this Webhook</span>
          </label>
          <button class="btn btn-primary" onclick="saveTool()">Add Tool</button>
        </div>
        <hr style="border:0;border-top:1px solid var(--border);margin:16px 0">
        <div id="tools-list"></div>
      </div>

      <div class="card">
        <h3 style="margin-top:0" data-t="widget_title">🧩 1-Line Embeddable Chat Widget</h3>
        <p style="font-size:13px;color:var(--muted)" data-t="widget_desc">Embed this snippet into any PHP, WordPress, Next.js, or static site to connect your CNeuron agent.</p>
        <pre id="widget-snippet" class="code"></pre>
      </div>
    </div>
  </section>
</div>

<script>
const I18N = {
  en: {
    login_sub: 'Self-Hosted Neuron AI Control Dashboard',
    kpi_runs: 'Total Runs', kpi_tokens: 'Total Tokens', kpi_cost: 'Est. Cost (USD)',
    kpi_approvals: 'Pending Approvals', kpi_rag: 'RAG Docs / Tools',
    tab_play: '🤖 Playground & Agents', tab_app: '⏳ Approvals', tab_traces: '📊 Traces & Cost',
    tab_rag: '📚 RAG Debugger', tab_tools: '🔗 Webhook Tools & Widget',
    agent_cfg: '⚙️ Agent & LLM Switcher', play_title: '💬 Interactive Playground',
    btn_save_agent: 'Save Selected', btn_new_agent: '+ Save as New',
    app_title: '⏳ Human-in-the-Loop Approval Queue',
    app_desc: 'Tools marked "Require Approval" pause here before firing external HTTP webhooks. Review or edit payload and approve.',
    trace_title: '📊 Execution Traces & Token Cost',
    rag_up_title: '📄 Upload Knowledge Document', rag_dbg_title: '🔍 Retrieval Score Debugger',
    rag_dbg_desc: 'Test what chunks and similarity scores are injected into your agent for a given query.',
    tool_title: '🔗 Register External REST API / Webhook Tool',
    tool_req_app: 'Require Human Approval before executing this Webhook',
    widget_title: '🧩 1-Line Embeddable Chat Widget',
    widget_desc: 'Embed this snippet into any PHP, WordPress, Next.js, or static site to connect your CNeuron agent.',
    btn_sample: '✨ Load Sample'
  },
  ko: {
    login_sub: '셀프호스팅 Neuron AI 통합 관제 대시보드',
    kpi_runs: '총 실행 횟수', kpi_tokens: '총 토큰 사용량', kpi_cost: '예상 비용 (USD)',
    kpi_approvals: '승인 대기열', kpi_rag: 'RAG 문서 / 툴',
    tab_play: '🤖 플레이그라운드 & 에이전트', tab_app: '⏳ 승인 대기열', tab_traces: '📊 트레이스 & 비용',
    tab_rag: '📚 RAG 디버거', tab_tools: '🔗 웹훅 툴 & 위젯',
    agent_cfg: '⚙️ 에이전트 & 모델 스위처', play_title: '💬 실시간 테스트 플레이그라운드',
    btn_save_agent: '선택 에이전트 저장', btn_new_agent: '+ 새 에이전트로 저장',
    app_title: '⏳ Human-in-the-Loop 승인 대기열',
    app_desc: '승인이 필요한 외부 Webhook 툴은 실행 전 이곳에서 대기합니다. 파라미터를 검토/수정하고 승인하세요.',
    trace_title: '📊 실행 트레이스 & 토큰 비용 모니터',
    rag_up_title: '📄 지식 문서 업로드 & 청킹', rag_dbg_title: '🔍 RAG 검색 점수 디버거',
    rag_dbg_desc: '특정 질문을 입력했을 때 어떤 문단이 몇 점으로 검색되어 AI에 주입되는지 확인합니다.',
    tool_title: '🔗 외부 REST API / Webhook 툴 등록',
    tool_req_app: '이 웹훅 실행 전 관리자 승인(Human-in-the-loop) 필수',
    widget_title: '🧩 1줄 삽입 AI 채팅 위젯',
    widget_desc: '어떤 쇼핑몰·워드프레스·Next.js 사이트든 아래 스크립트 1줄만 넣으면 CNeuron 에이전트가 붙습니다.',
    btn_sample: '✨ 샘플 예제 채우기'
  }
};

let AGENTS = [];

function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
async function api(action, opts = {}, q = '') {
  const res = await fetch('/api.php?action=' + encodeURIComponent(action) + (q ? '&' + q : ''), {
    credentials: 'include', headers: { 'Content-Type': 'application/json' }, ...opts
  });
  return res.json();
}

function setUiLang(lang) {
  localStorage.setItem('cneuron_lang', lang);
  const dict = I18N[lang] || I18N.en;
  document.querySelectorAll('[data-t]').forEach(el => {
    const k = el.getAttribute('data-t');
    if (dict[k]) el.textContent = dict[k];
  });
}

async function init() {
  const saved = localStorage.getItem('cneuron_lang') || 'en';
  document.getElementById('ui-lang').value = saved;
  setUiLang(saved);
  const r = await api('status');
  if (!r.composer_ready) document.getElementById('composer-warn').classList.remove('hidden');
  if (r.authed) showApp();
}

async function doLogin(e) {
  e.preventDefault();
  const pw = document.getElementById('login-pw').value;
  const r = await api('login', { method: 'POST', body: JSON.stringify({ password: pw }) });
  if (r.success) showApp();
  else document.getElementById('login-err').textContent = r.error || 'Login failed';
}

async function doLogout() { await api('logout', { method: 'POST' }); location.reload(); }

function showApp() {
  document.getElementById('login-view').classList.add('hidden');
  document.getElementById('app-view').classList.remove('hidden');
  refreshAll();
}

function openTab(name, btn) {
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.add('hidden'));
  document.getElementById('tab-' + name).classList.remove('hidden');
  document.querySelectorAll('.tab').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
}

async function refreshAll() {
  await Promise.all([loadOverview(), loadAgents(), loadApprovals(), loadTraces(), loadRagDocs(), loadTools()]);
}

async function loadOverview() {
  const r = await api('overview');
  if (!r.success) return;
  document.getElementById('k-runs').textContent = r.stats.total_runs || 0;
  document.getElementById('k-tokens').textContent = (r.stats.total_tokens || 0).toLocaleString();
  document.getElementById('k-cost').textContent = '$' + Number(r.stats.total_cost || 0).toFixed(4);
  document.getElementById('k-approvals').textContent = r.pending_approvals || 0;
  document.getElementById('k-rag').textContent = `${r.doc_count || 0} / ${r.tool_count || 0}`;
  const agId = document.getElementById('ag-select').value || '1';
  document.getElementById('widget-snippet').textContent = `<script src="${location.origin}/widget.js" data-agent="${agId}" data-key="${r.widget_api_key}"><\/script>`;
}

async function loadAgents() {
  const r = await api('agents_list');
  if (!r.success) return;
  AGENTS = r.agents || [];
  const sel = document.getElementById('ag-select');
  const prev = sel.value;
  sel.innerHTML = AGENTS.map(a => `<option value="${a.id}">#${a.id} ${esc(a.name)} (${esc(a.provider)} / ${esc(a.model)})</option>`).join('');
  if (prev && AGENTS.some(a => String(a.id) === prev)) sel.value = prev;
  if (sel.value) fillAgentForm(sel.value);
}

function onProviderChange() {
  const p = document.getElementById('ag-provider').value;
  const m = document.getElementById('ag-model');
  const defaults = {
    openai: 'gpt-4o-mini',
    anthropic: 'claude-3-7-sonnet-latest',
    gemini: 'gemini-2.5-flash',
    ollama: 'llama3.2'
  };
  if (defaults[p]) m.value = defaults[p];
}

function fillAgentForm(id) {
  const a = AGENTS.find(x => String(x.id) === String(id));
  if (!a) return;
  document.getElementById('ag-name').value = a.name;
  document.getElementById('ag-provider').value = a.provider;
  document.getElementById('ag-model').value = a.model;
  document.getElementById('ag-key').value = '';
  document.getElementById('ag-key').placeholder = a.has_key ? 'API Key configured (leave blank to keep)' : 'Enter API Key';
  document.getElementById('ag-url').value = a.base_url || '';
  document.getElementById('ag-inst').value = a.instructions || '';
}

async function saveAgent(asNew) {
  const body = {
    id: asNew ? 0 : parseInt(document.getElementById('ag-select').value || '0', 10),
    name: document.getElementById('ag-name').value,
    provider: document.getElementById('ag-provider').value,
    model: document.getElementById('ag-model').value,
    api_key: document.getElementById('ag-key').value,
    base_url: document.getElementById('ag-url').value,
    instructions: document.getElementById('ag-inst').value
  };
  const r = await api('agent_save', { method: 'POST', body: JSON.stringify(body) });
  if (r.success) { await loadAgents(); alert('✅ Agent saved!'); }
  else alert('❌ ' + (r.error || 'Failed'));
}

async function runPlayground() {
  const inp = document.getElementById('play-input');
  const prompt = inp.value.trim();
  if (!prompt) return;
  const agentId = parseInt(document.getElementById('ag-select').value || '1', 10);
  const log = document.getElementById('play-log');
  inp.value = '';
  log.innerHTML += `<div style="margin-bottom:8px"><strong style="color:var(--accent)">You:</strong> ${esc(prompt)}</div>`;
  const btn = document.getElementById('play-btn');
  btn.disabled = true; btn.textContent = '...';
  try {
    const r = await api('chat', { method: 'POST', body: JSON.stringify({ agent_id: agentId, prompt }) });
    if (r.success) {
      const d = r.data;
      const meta = `<span style="font-size:11px;color:var(--muted)">[${d.latency_ms}ms · ${d.input_tokens}+${d.output_tokens} tok · $${d.cost_usd}]</span>`;
      log.innerHTML += `<div style="margin-bottom:12px;padding:8px 10px;background:rgba(30,41,59,.65);border-radius:10px"><strong style="color:var(--green)">Agent:</strong> ${esc(d.reply)}<br>${meta}</div>`;
    } else {
      log.innerHTML += `<div style="color:var(--rose);margin-bottom:10px">Error: ${esc(r.error)}</div>`;
    }
    refreshAll();
  } finally {
    btn.disabled = false; btn.textContent = 'Run';
    log.scrollTop = log.scrollHeight;
  }
}

async function loadApprovals() {
  const r = await api('approvals_list');
  if (!r.success) return;
  const box = document.getElementById('approvals-list');
  const rows = r.approvals || [];
  if (!rows.length) { box.innerHTML = '<div style="color:var(--muted);padding:16px 0">No approval requests yet.</div>'; return; }
  box.innerHTML = rows.map(a => `
    <div class="card" style="margin-bottom:10px;border-color:${a.status==='pending' ? 'rgba(251,191,36,.45)' : 'var(--border)'}">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
        <div><strong>#${a.id} ${esc(a.tool_name)}</strong> <span class="badge">${esc(a.method)} ${esc(a.url)}</span></div>
        <span class="badge" style="color:${a.status==='pending'?'var(--amber)':(a.status==='approved'?'var(--green)':'var(--rose)')}">${esc(a.status.toUpperCase())}</span>
      </div>
      <div style="font-size:12.5px;color:var(--muted);margin:6px 0">Agent: ${esc(a.agent_name)} · Reason: ${esc(a.reason)}</div>
      <textarea id="app-pay-${a.id}" rows="2" ${a.status!=='pending'?'disabled':''}>${esc(a.payload_json)}</textarea>
      ${a.status==='pending' ? `
        <div style="margin-top:8px;display:flex;gap:8px">
          <button class="btn btn-sm btn-ok" onclick="decideApproval(${a.id}, 'approved')">✅ Approve &amp; Execute</button>
          <button class="btn btn-sm btn-no" onclick="decideApproval(${a.id}, 'rejected')">❌ Reject</button>
        </div>` : `<pre class="code">HTTP ${a.exec_status_code || '-'} · ${esc(a.exec_response || '')}</pre>`}
    </div>
  `).join('');
}

async function decideApproval(id, decision) {
  const payload_json = document.getElementById('app-pay-' + id)?.value || '{}';
  const r = await api('approval_decide', { method: 'POST', body: JSON.stringify({ id, decision, payload_json }) });
  if (r.success) refreshAll();
  else alert('Error: ' + (r.error || 'failed'));
}

async function loadTraces() {
  const r = await api('traces_list');
  if (!r.success) return;
  const tb = document.getElementById('traces-tbody');
  tb.innerHTML = (r.traces || []).map(t => `
    <tr>
      <td style="white-space:nowrap;font-size:12px;color:var(--muted)">${esc(t.created_at)}</td>
      <td><strong>${esc(t.agent_name)}</strong><br><span style="font-size:11.5px;color:var(--muted)">${esc(t.provider)}/${esc(t.model)}</span></td>
      <td style="max-width:260px">${esc(t.user_prompt)}</td>
      <td>${t.input_tokens} / ${t.output_tokens}</td>
      <td>$${Number(t.cost_usd).toFixed(5)}<br><span style="font-size:11.5px;color:var(--muted)">${t.latency_ms} ms</span></td>
      <td><span class="badge" style="color:${t.status==='ok'?'var(--green)':'var(--rose)'}">${esc(t.status)}</span></td>
    </tr>
  `).join('') || '<tr><td colspan="6" style="color:var(--muted)">No traces recorded yet.</td></tr>';
}

async function loadRagDocs() {
  const r = await api('rag_list');
  if (!r.success) return;
  const box = document.getElementById('rag-docs-list');
  box.innerHTML = (r.docs || []).map(d => `
    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid rgba(148,163,184,.12)">
      <div><strong>${esc(d.title)}</strong> <span class="badge">${d.chunk_count} chunks</span></div>
      <button class="btn btn-sm btn-no" onclick="delRag(${d.id})">Delete</button>
    </div>
  `).join('') || '<div style="color:var(--muted);font-size:13px">No documents indexed yet.</div>';
}

async function uploadRag() {
  const title = document.getElementById('rag-title').value.trim() || 'Untitled';
  const chunk_size = parseInt(document.getElementById('rag-chunk').value || '600', 10);
  const content = document.getElementById('rag-content').value.trim();
  const r = await api('rag_upload', { method: 'POST', body: JSON.stringify({ title, chunk_size, content }) });
  if (r.success) {
    document.getElementById('rag-title').value = '';
    document.getElementById('rag-content').value = '';
    refreshAll();
  } else alert('❌ ' + (r.error || 'Failed'));
}

async function delRag(id) { await api('rag_delete', { method: 'POST', body: JSON.stringify({ id }) }); refreshAll(); }

async function searchRag() {
  const query = document.getElementById('rag-q').value.trim();
  const r = await api('rag_search', { method: 'POST', body: JSON.stringify({ query }) });
  const box = document.getElementById('rag-hits');
  const hits = r.hits || [];
  if (!hits.length) { box.innerHTML = '<div style="color:var(--muted)">No matching chunks found.</div>'; return; }
  box.innerHTML = hits.map(h => `
    <div class="card" style="padding:12px;margin-bottom:8px">
      <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
        <strong>${esc(h.title)} #${h.chunk_index}</strong>
        <span class="badge" style="color:var(--green)">Score: ${h.score}</span>
      </div>
      <div style="font-size:13px;color:#cbd5e1;white-space:pre-wrap">${esc(h.content)}</div>
    </div>
  `).join('');
}

async function loadTools() {
  const r = await api('tools_list');
  if (!r.success) return;
  const box = document.getElementById('tools-list');
  box.innerHTML = (r.tools || []).map(t => `
    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid rgba(148,163,184,.12)">
      <div>
        <strong>${esc(t.name)}</strong> <span class="badge">${esc(t.method)}</span>
        ${t.require_approval ? '<span class="badge" style="color:var(--amber)">Approval</span>' : ''}
        <div style="font-size:12px;color:var(--muted)">${esc(t.url)}</div>
      </div>
      <button class="btn btn-sm btn-no" onclick="delTool(${t.id})">Delete</button>
    </div>
  `).join('') || '<div style="color:var(--muted);font-size:13px">No external webhook tools registered.</div>';
}

async function saveTool() {
  const body = {
    name: document.getElementById('tl-name').value,
    description: document.getElementById('tl-desc').value,
    method: document.getElementById('tl-method').value,
    url: document.getElementById('tl-url').value,
    headers_json: document.getElementById('tl-headers').value,
    require_approval: document.getElementById('tl-req-app').checked
  };
  const r = await api('tool_save', { method: 'POST', body: JSON.stringify(body) });
  if (r.success) {
    document.getElementById('tl-name').value = '';
    document.getElementById('tl-desc').value = '';
    document.getElementById('tl-url').value = '';
    refreshAll();
  } else alert('❌ ' + (r.error || 'Failed'));
}

async function delTool(id) { await api('tool_delete', { method: 'POST', body: JSON.stringify({ id }) }); refreshAll(); }

function fillSampleRag() {
  document.getElementById('rag-title').value = 'Sample Store Refund & Shipping Policy';
  document.getElementById('rag-chunk').value = '500';
  document.getElementById('rag-content').value =
    '1. Refund Policy: Customers can request a full refund within 7 days of delivery if the product is unopened.\n\n' +
    '2. Return Shipping Fee: Standard round-trip return shipping is $6 unless the item arrived damaged or defective.\n\n' +
    '3. Express Support: Orders over $100 qualify for priority replacement within 24 hours.';
}

function fillSampleTool() {
  document.getElementById('tl-name').value = 'refund_order';
  document.getElementById('tl-desc').value = 'Process a customer order refund by order_id and amount (requires human approval).';
  document.getElementById('tl-method').value = 'POST';
  document.getElementById('tl-url').value = 'https://httpbin.org/post';
  document.getElementById('tl-headers').value = '{"X-Demo-Source":"CNeuron"}';
  document.getElementById('tl-req-app').checked = true;
}

init();
</script>
</body>
</html>
