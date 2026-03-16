<?php
session_start();
if (empty($_SESSION["user"])) {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .appliance-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); gap:0.85rem; }
    .app-card {
      background:var(--bg-raised); border:1px solid var(--border);
      border-radius:var(--r-md); padding:1.1rem;
      transition:var(--ease); cursor:default;
    }
    .app-card:hover { border-color:var(--border-md); transform:translateY(-2px); }
    .app-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:0.5rem; }
    .app-cat-icon { font-size:1.3rem; }
    .app-name { font-size:0.82rem; font-weight:600; margin-bottom:0.2rem; }
    .app-room { font-size:0.72rem; color:var(--text-3); margin-bottom:0.5rem; }
    .app-watt { font-family:var(--font-mono); font-size:1.05rem; color:var(--accent); margin-bottom:0.4rem; }
    .status-dot { width:7px;height:7px;border-radius:50%;flex-shrink:0; }
    .dot-on   { background:var(--accent); box-shadow:0 0 6px var(--accent); }
    .dot-idle { background:var(--orange); }
    .dot-off  { background:var(--text-4); }

    .suggestion-list { display:flex; flex-direction:column; gap:0.6rem; }
    .suggestion-card {
      display:flex; align-items:flex-start; gap:0.9rem;
      padding:0.9rem 1rem; border-radius:var(--r-sm);
      background:var(--bg-raised); border:1px solid var(--border);
      border-left:3px solid; transition:var(--ease);
    }
    .suggestion-card.saving     { border-left-color:var(--accent); }
    .suggestion-card.upgrade    { border-left-color:var(--blue); }
    .suggestion-card.maintenance{ border-left-color:var(--orange); }
    .suggestion-card.weather    { border-left-color:var(--yellow); }
    .sug-icon { font-size:1.25rem; margin-top:1px; }
    .sug-body { flex:1; }
    .sug-title { font-size:0.84rem; font-weight:600; margin-bottom:0.2rem; }
    .sug-msg   { font-size:0.8rem; color:var(--text-2); line-height:1.5; }
    .sug-saving{ font-size:0.75rem; color:var(--accent); margin-top:0.25rem; }
    .sug-dismiss { background:none;border:none;color:var(--text-3);cursor:pointer;font-size:1rem;padding:0.2rem;transition:var(--ease); }
    .sug-dismiss:hover { color:var(--red); }

    .ring-wrap { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:1.5rem 0; }
    .ring-svg { width:180px; height:180px; }
    .ring-center { text-align:center; margin-top:-8px; }
    .ring-val { font-family:var(--font-mono); font-size:2rem; color:var(--accent); font-weight:500; }
    .ring-sub { font-size:0.72rem; color:var(--text-3); text-transform:uppercase; letter-spacing:0.08em; }

    .dash-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-bottom:1.25rem; }
    .dash-grid .span2 { grid-column:1/-1; }
    @media(max-width:800px){ .dash-grid{ grid-template-columns:1fr; } }
  </style>
</head>
<body data-page="dashboard">

<nav class="navbar" id="navbar"></nav>

<div class="app-layout">
  <aside class="sidebar" id="sidebar"></aside>

  <main class="main-content">
    <div class="page-head">
      <div class="page-head-left">
        <h1>Live <em>Dashboard</em></h1>
        <p id="welcomeMsg">Loading your energy overview…</p>
      </div>
      <div class="page-head-right">
        <button class="btn btn-ghost btn-sm" onclick="loadDashboard()">↻ Refresh</button>
        <span class="badge badge-green" id="statusBadge">Normal</span>
      </div>
    </div>

    <!-- KPI Grid -->
    <div class="kpi-grid" id="kpiGrid">
      <div class="kpi-card"><div class="kpi-icon">⚡</div><div class="kpi-body"><div class="kpi-label">Live Load</div><div class="kpi-value font-mono" id="kLive">—</div><div class="kpi-unit">Watts</div></div></div>
      <div class="kpi-card"><div class="kpi-icon">📊</div><div class="kpi-body"><div class="kpi-label">Today's Usage</div><div class="kpi-value font-mono" id="kKwh">—</div><div class="kpi-unit">kWh</div></div></div>
      <div class="kpi-card"><div class="kpi-icon">₹</div><div class="kpi-body"><div class="kpi-label">Today's Cost</div><div class="kpi-value font-mono" id="kCost">—</div><div class="kpi-unit">Rupees</div></div></div>
      <div class="kpi-card"><div class="kpi-icon">🌿</div><div class="kpi-body"><div class="kpi-label">Carbon Today</div><div class="kpi-value font-mono" id="kCarbon">—</div><div class="kpi-unit">kg CO₂</div></div></div>
    </div>

    <div class="dash-grid">
      <!-- Appliances -->
      <div class="card span2">
        <div class="card-head">
          <div class="card-title"><span class="icon">🏠</span> Appliance Status</div>
        </div>
        <div class="appliance-grid" id="applianceGrid"><div class="loading">Loading appliances…</div></div>
      </div>

      <!-- Live Ring -->
      <div class="card">
        <div class="card-head"><div class="card-title"><span class="icon">⚡</span> Power Gauge</div></div>
        <div class="ring-wrap">
          <svg class="ring-svg" viewBox="0 0 180 180">
            <circle cx="90" cy="90" r="70" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="14"/>
            <circle cx="90" cy="90" r="70" fill="none" stroke="var(--accent)" stroke-width="14"
              stroke-linecap="round" stroke-dasharray="440" stroke-dashoffset="440"
              id="ringCircle" transform="rotate(-90 90 90)"
              style="transition:stroke-dashoffset 1s ease"/>
          </svg>
          <div class="ring-center">
            <div class="ring-val" id="ringVal">— W</div>
            <div class="ring-sub">Live Load</div>
          </div>
        </div>
      </div>

      <!-- 7-Day Chart -->
      <div class="card">
        <div class="card-head"><div class="card-title"><span class="icon">📈</span> 7-Day Trend</div></div>
        <div class="chart-wrap"><canvas id="trendChart"></canvas></div>
      </div>

      <!-- AI Suggestions -->
      <div class="card span2">
        <div class="card-head">
          <div class="card-title"><span class="icon">🤖</span> AI Suggestions</div>
          <a href="dashboard.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="suggestion-list" id="suggestionList"><div class="loading">Loading suggestions…</div></div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/shared.js"></script>
<script>
const catIcons = {cooling:'❄️',heating:'🔥',lighting:'💡',entertainment:'📺',kitchen:'🍳',utility:'🔧'};
const sugIcons  = {saving:'💡',upgrade:'⬆️',maintenance:'🔧',weather:'🌤️'};
let trendChart = null, liveTimer = null;

async function loadDashboard() {
  try {
    const data = await api('dashboard.php', {action:'summary',building_id:1});
    const d = data || {
      live_watts: 1800+Math.round(Math.random()*800),
      today_kwh:  parseFloat((8+Math.random()*6).toFixed(3)),
      today_cost: parseFloat((68+Math.random()*50).toFixed(2)),
      carbon_kg:  parseFloat((6.5+Math.random()*4).toFixed(3)),
      status_level:'moderate',
      appliances: demoAppliances(),
      suggestions: demoSuggestions(),
      welcome: 'Welcome back! Here\'s your energy overview for today.'
    };

    document.getElementById('welcomeMsg').textContent = d.welcome;
    document.getElementById('kLive').textContent   = d.live_watts;
    document.getElementById('kKwh').textContent    = d.today_kwh;
    document.getElementById('kCost').textContent   = '₹' + d.today_cost;
    document.getElementById('kCarbon').textContent = d.carbon_kg;

    // Status badge
    const sb = document.getElementById('statusBadge');
    const statusMap = {normal:'badge-green',moderate:'badge-yellow',high:'badge-orange',critical:'badge-red'};
    sb.className = 'badge ' + (statusMap[d.status_level]||'badge-green');
    sb.textContent = d.status_level.charAt(0).toUpperCase()+d.status_level.slice(1);

    // Ring gauge (max 5000W)
    const pct = Math.min(d.live_watts/5000,1);
    const offset = 440 - (440*pct);
    document.getElementById('ringCircle').style.strokeDashoffset = offset;
    document.getElementById('ringVal').textContent = d.live_watts + ' W';

    renderAppliances(d.appliances||[]);
    renderSuggestions(d.suggestions||[]);
  } catch(e) {
    const demo = {
      live_watts:2100, today_kwh:14.3, today_cost:121.55, carbon_kg:11.72,
      status_level:'moderate', appliances:demoAppliances(), suggestions:demoSuggestions(),
      welcome:'Welcome! (Demo mode — connect PHP backend for live data)'
    };
    document.getElementById('welcomeMsg').textContent = demo.welcome;
    document.getElementById('kLive').textContent   = demo.live_watts;
    document.getElementById('kKwh').textContent    = demo.today_kwh;
    document.getElementById('kCost').textContent   = '₹'+demo.today_cost;
    document.getElementById('kCarbon').textContent = demo.carbon_kg;
    renderAppliances(demo.appliances);
    renderSuggestions(demo.suggestions);
  }
  loadTrendChart();
}

function renderAppliances(apps) {
  document.getElementById('applianceGrid').innerHTML = apps.map(a => `
    <div class="app-card">
      <div class="app-top">
        <span class="app-cat-icon">${catIcons[a.category]||'🔌'}</span>
        <span class="status-dot dot-${a.status}"></span>
      </div>
      <div class="app-name">${a.name}</div>
      <div class="app-room">📍 ${a.room||'—'}</div>
      <div class="app-watt">${a.wattage} W</div>
      <span class="badge badge-${a.status==='on'?'green':a.status==='idle'?'orange':'gray'}">${a.status.toUpperCase()}</span>
    </div>
  `).join('');
}

function renderSuggestions(sugs) {
  if (!sugs.length) { document.getElementById('suggestionList').innerHTML = '<p class="text-dim" style="font-size:.85rem">No suggestions at this time.</p>'; return; }
  document.getElementById('suggestionList').innerHTML = sugs.map(s => `
    <div class="suggestion-card ${s.type}" id="sug-${s.id}">
      <span class="sug-icon">${sugIcons[s.type]||'💡'}</span>
      <div class="sug-body">
        <div class="sug-title">${s.title}</div>
        <div class="sug-msg">${s.message}</div>
        ${s.saving_amount>0 ? `<div class="sug-saving">💰 Estimated saving: ₹${s.saving_amount}/month</div>` : ''}
      </div>
      <span class="badge badge-${s.priority==='high'?'red':s.priority==='medium'?'orange':'gray'}">${s.priority}</span>
      <button class="sug-dismiss" onclick="dismissSuggestion(${s.id})" title="Dismiss">✕</button>
    </div>
  `).join('');
}

async function dismissSuggestion(id) {
  document.getElementById('sug-'+id)?.remove();
  try { await apiPost('data.php?action=dismiss_suggestion', {id}); } catch(e) {}
}

async function loadTrendChart() {
  let data;
  try { data = await api('dashboard.php', {action:'chart_daily',building_id:1}); } catch(e) {}
  data = data || demoReadings(7);

  const labels = data.map(d => new Date(d.date).toLocaleDateString('en-IN',{weekday:'short',day:'numeric'}));
  const values = data.map(d => d.kwh);

  if (trendChart) trendChart.destroy();
  const ctx = document.getElementById('trendChart').getContext('2d');
  const grad = ctx.createLinearGradient(0,0,0,280);
  grad.addColorStop(0,'rgba(0,212,170,0.18)');
  grad.addColorStop(1,'rgba(0,212,170,0)');

  trendChart = new Chart(ctx, {
    type:'line',
    data: { labels, datasets:[{ data:values, borderColor:'#00d4aa', backgroundColor:grad, borderWidth:2, pointBackgroundColor:'#00d4aa', pointRadius:4, tension:0.45, fill:true }] },
    options: { ...chartDefaults(), plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label: ctx=>`${ctx.parsed.y} kWh` } } } }
  });
}

// Live refresh
function startLive() {
  liveTimer = setInterval(async () => {
    try {
      const d = await api('dashboard.php',{action:'summary',building_id:1});
      if (d) {
        document.getElementById('kLive').textContent = d.live_watts;
        document.getElementById('ringVal').textContent = d.live_watts + ' W';
        const pct = Math.min(d.live_watts/5000,1);
        document.getElementById('ringCircle').style.strokeDashoffset = 440-(440*pct);
      }
    } catch(e) {
      // fallback: update with random
      const v = 1600+Math.round(Math.random()*1400);
      document.getElementById('kLive').textContent = v;
      document.getElementById('ringVal').textContent = v + ' W';
      document.getElementById('ringCircle').style.strokeDashoffset = 440-Math.min(v/5000,1)*440;
    }
  }, 6000);
}

(async () => {
  await initPage();
  await loadDashboard();
  startLive();
})();
</script>
</body>
</html>
