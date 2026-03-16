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
  <title>Alerts — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    .weather-strip {
      background:linear-gradient(135deg,rgba(96,165,250,0.08),rgba(0,212,170,0.05));
      border:1px solid rgba(96,165,250,0.2); border-radius:var(--r-lg);
      padding:1.5rem 2rem; display:flex; align-items:center; gap:1.5rem; margin-bottom:1.5rem;
    }
    .weather-ico { font-size:2.5rem; }
    .weather-txt h3 { font-size:1rem; font-weight:600; margin-bottom:0.2rem; }
    .weather-txt p  { color:var(--text-2); font-size:0.875rem; }
    .weather-temp { font-family:var(--font-mono); font-size:2.5rem; color:var(--blue); margin-left:auto; }

    .alert-item {
      display:flex; align-items:flex-start; gap:1rem;
      padding:1.1rem 1.25rem; background:var(--bg-card);
      border:1px solid var(--border); border-radius:var(--r-md);
      border-left:4px solid; margin-bottom:0.6rem; transition:var(--ease);
      cursor:pointer;
    }
    .alert-item:hover { transform:translateX(4px); border-color:var(--border-md); }
    .alert-item.unread { background:var(--bg-raised); }
    .alert-item.high_consumption { border-left-color:var(--red); }
    .alert-item.low_usage        { border-left-color:var(--accent); }
    .alert-item.voltage_issue    { border-left-color:var(--orange); }
    .alert-item.weather          { border-left-color:var(--blue); }
    .alert-item.maintenance      { border-left-color:var(--orange); }
    .alert-item.achievement      { border-left-color:var(--yellow); }
    .alert-ico { font-size:1.4rem; margin-top:2px; }
    .alert-body { flex:1; }
    .alert-title { font-size:0.875rem; font-weight:600; margin-bottom:0.2rem; }
    .alert-msg   { font-size:0.82rem; color:var(--text-2); line-height:1.5; }
    .alert-time  { font-size:0.72rem; color:var(--text-3); margin-top:0.3rem; }
    .unread-dot  { width:8px;height:8px;border-radius:50%;background:var(--accent);flex-shrink:0;margin-top:6px; }

    .filter-row { display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:1.25rem; }
    .filter-chip { background:var(--bg-raised); border:1px solid var(--border); color:var(--text-2); padding:0.35rem 0.85rem; border-radius:99px; font-size:0.78rem; cursor:pointer; transition:var(--ease); }
    .filter-chip.active,.filter-chip:hover { background:var(--accent-dim); border-color:var(--border-hi); color:var(--accent); }
  </style>
</head>
<body data-page="alerts">
<nav class="navbar" id="navbar"></nav>
<div class="app-layout">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-head">
      <div class="page-head-left">
        <h1>Alerts &amp; <em>Notifications</em></h1>
        <p>Stay informed about your energy usage and system events</p>
      </div>
      <div class="page-head-right">
        <button class="btn btn-ghost btn-sm" onclick="markAllRead()">✓ Mark All Read</button>
      </div>
    </div>

    <!-- Weather Strip -->
    <div class="weather-strip">
      <div class="weather-ico" id="weatherIco">🌤️</div>
      <div class="weather-txt">
        <h3>Today's Weather Impact</h3>
        <p id="weatherMsg">Checking weather data…</p>
      </div>
      <div class="weather-temp" id="weatherTemp">—°C</div>
    </div>

    <div class="filter-row">
      <button class="filter-chip active" onclick="filterAlerts('',this)">All</button>
      <button class="filter-chip" onclick="filterAlerts('high_consumption',this)">🔴 High Usage</button>
      <button class="filter-chip" onclick="filterAlerts('weather',this)">🌤 Weather</button>
      <button class="filter-chip" onclick="filterAlerts('maintenance',this)">🔧 Maintenance</button>
      <button class="filter-chip" onclick="filterAlerts('achievement',this)">🏆 Achievements</button>
    </div>

    <div id="alertsContainer"><div class="loading">Loading alerts…</div></div>
  </main>
</div>

<script src="../assets/js/shared.js"></script>
<script>
const alertIcons = {high_consumption:'🔴',low_usage:'🟢',voltage_issue:'⚠️',weather:'🌤️',maintenance:'🔧',achievement:'🏆'};
let allAlerts = [];

const demoAlerts = [
  {id:1,type:'high_consumption',title:'High Usage Alert',message:'Usage exceeded 3 kWh between 2 PM–4 PM today.',is_read:0,created_at:new Date().toISOString()},
  {id:2,type:'weather',title:'Heatwave Warning',message:'38°C forecast tomorrow. AC usage may spike by 25%.',is_read:0,created_at:new Date(Date.now()-3600000).toISOString()},
  {id:3,type:'achievement',title:'🏆 Eco Milestone!',message:'You saved 20% more energy than last week. +50 Eco Points!',is_read:1,created_at:new Date(Date.now()-7200000).toISOString()},
  {id:4,type:'voltage_issue',title:'Voltage Fluctuation',message:'Irregular voltage detected at 11:45 PM. Check main supply.',is_read:1,created_at:new Date(Date.now()-86400000).toISOString()},
  {id:5,type:'low_usage',title:'Great Conservation!',message:'Usage 18% below your weekly average. Keep it up!',is_read:1,created_at:new Date(Date.now()-172800000).toISOString()},
];

async function loadAlerts() {
  const temps=[30,32,35,38,28], temp=temps[Math.floor(Math.random()*temps.length)];
  const impact=temp>35?`Heatwave (${temp}°C) — AC usage expected +${Math.round((temp-30)*5)}%`:
               temp>30?`Warm day (${temp}°C) — moderate cooling needed`:
               `Pleasant weather (${temp}°C) — minimal AC required`;
  document.getElementById('weatherMsg').textContent = impact;
  document.getElementById('weatherTemp').textContent = temp+'°C';
  document.getElementById('weatherIco').textContent  = temp>35?'🌡️':temp>30?'☀️':'🌤️';

  try {
    const data = await api('data.php',{action:'alerts'});
    allAlerts = data?.alerts || demoAlerts;
  } catch(e) { allAlerts = demoAlerts; }
  renderAlerts(allAlerts);
}

function renderAlerts(alerts) {
  if (!alerts.length) { document.getElementById('alertsContainer').innerHTML='<p class="text-dim" style="font-size:.875rem;padding:1rem 0">No alerts found.</p>'; return; }
  document.getElementById('alertsContainer').innerHTML = alerts.map(a=>`
    <div class="alert-item ${a.type} ${a.is_read?'':'unread'}" onclick="markRead(${a.id},this)">
      <span class="alert-ico">${alertIcons[a.type]||'🔔'}</span>
      <div class="alert-body">
        <div class="alert-title">${a.title}</div>
        <div class="alert-msg">${a.message}</div>
        <div class="alert-time">${new Date(a.created_at).toLocaleString('en-IN',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'})}</div>
      </div>
      ${!a.is_read?'<div class="unread-dot"></div>':''}
    </div>`).join('');
}

function filterAlerts(type, btn) {
  document.querySelectorAll('.filter-chip').forEach(c=>c.classList.remove('active'));
  btn.classList.add('active');
  renderAlerts(type ? allAlerts.filter(a=>a.type===type) : allAlerts);
}

async function markRead(id, el) {
  el.classList.remove('unread');
  el.querySelector('.unread-dot')?.remove();
  try { await apiPost('data.php?action=mark_alert_read',{id}); } catch(e) {}
}

async function markAllRead() {
  document.querySelectorAll('.alert-item').forEach(el=>{
    el.classList.remove('unread');
    el.querySelector('.unread-dot')?.remove();
  });
  try { await apiPost('data.php?action=mark_all_read',{}); toast('All alerts marked as read'); } catch(e) { toast('Alerts updated (demo mode)'); }
}

(async()=>{ await initPage(); loadAlerts(); })();
</script>
</body>
</html>
