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
  <title>Community — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    .community-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-bottom:1.25rem; }
    .lb-item { display:flex; align-items:center; gap:1rem; padding:0.85rem 1rem; background:var(--bg-raised); border-radius:var(--r-sm); margin-bottom:0.4rem; transition:var(--ease); }
    .lb-item:hover { background:var(--bg-hover); }
    .lb-rank { font-family:var(--font-mono); font-size:0.85rem; color:var(--text-3); width:24px; text-align:center; flex-shrink:0; }
    .lb-rank.gold   { color:var(--yellow); font-size:1.1rem; }
    .lb-rank.silver { color:#9ca3af; font-size:1.1rem; }
    .lb-rank.bronze { color:#b45309; font-size:1rem; }
    .lb-name { flex:1; font-size:0.875rem; font-weight:500; }
    .lb-score { font-family:var(--font-mono); font-size:0.82rem; color:var(--accent); background:var(--accent-dim); padding:2px 10px; border-radius:99px; font-weight:600; }

    .challenge-card { background:var(--bg-raised); border:1px solid var(--border); border-radius:var(--r-md); padding:1.1rem; margin-bottom:0.6rem; transition:var(--ease); }
    .challenge-card:hover { border-color:var(--border-md); }
    .ch-header { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:0.4rem; }
    .ch-title { font-size:0.875rem; font-weight:600; }
    .ch-desc  { font-size:0.8rem; color:var(--text-2); line-height:1.5; margin-bottom:0.65rem; }
    .ch-footer{ display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; }
    .ch-pts   { background:rgba(250,204,21,0.1); color:var(--yellow); font-size:0.72rem; font-weight:700; padding:2px 8px; border-radius:99px; }
    .ch-time  { font-size:0.72rem; color:var(--text-3); }

    .tips-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:0.75rem; }
    .tip-card { background:var(--bg-raised); border:1px solid var(--border); border-radius:var(--r-sm); padding:0.9rem 1rem; font-size:0.84rem; color:var(--text-2); line-height:1.5; transition:var(--ease); }
    .tip-card:hover { border-color:var(--border-md); color:var(--text-1); }
    .tip-card strong { color:var(--text-1); }

    @media(max-width:800px){ .community-grid{ grid-template-columns:1fr; } }
  </style>
</head>
<body data-page="community">
<nav class="navbar" id="navbar"></nav>
<div class="app-layout">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-head">
      <div class="page-head-left">
        <h1>Community <em>Hub</em></h1>
        <p>Compete, challenge, and celebrate energy saving together</p>
      </div>
    </div>

    <div class="community-grid">
      <div class="card">
        <div class="card-head"><div class="card-title"><span class="icon">🏆</span> Top Energy Savers</div></div>
        <div id="leaderboard"><div class="loading">Loading…</div></div>
      </div>
      <div class="card">
        <div class="card-head"><div class="card-title"><span class="icon">🎯</span> Active Challenges</div></div>
        <div id="challenges"><div class="loading">Loading…</div></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><span class="icon">💡</span> Daily Energy Saving Tips</div></div>
      <div class="tips-grid">
        <div class="tip-card">🌡️ <strong>Set AC to 24°C</strong> — every degree above 18°C saves ~6% energy</div>
        <div class="tip-card">💡 <strong>Switch to LED bulbs</strong> — 80% less energy than incandescent</div>
        <div class="tip-card">🔌 <strong>Unplug standby devices</strong> — phantom loads cost ₹500+ per year</div>
        <div class="tip-card">🌅 <strong>Use natural daylight</strong> — open curtains during the day</div>
        <div class="tip-card">🧺 <strong>Full loads only</strong> — run washing machines at full capacity</div>
        <div class="tip-card">⭐ <strong>Buy 5-star rated appliances</strong> — use 30–50% less power</div>
        <div class="tip-card">🚿 <strong>Short hot showers</strong> — geysers consume 2–3 kW per use</div>
        <div class="tip-card">🌙 <strong>Night-time usage</strong> — shift heavy tasks to off-peak hours (10 PM–6 AM)</div>
        <div class="tip-card">🌿 <strong>Plant trees</strong> — shading your AC condenser improves efficiency by 10%</div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/shared.js"></script>
<script>
const demoLB = [
  {name:'Priya Singh',eco_score:320},{name:'Admin User',eco_score:250},{name:'Rahul Sharma',eco_score:180},
  {name:'Amit Kumar',eco_score:95},{name:'Meera Patel',eco_score:87},{name:'Suresh Rao',eco_score:64},
];
const demoChallenge = [
  {id:1,title:'Save 1 Unit Today',description:'Reduce consumption by 1 kWh vs yesterday.',reward_pts:10,difficulty:'easy',days_left:0},
  {id:2,title:'Weekend Warrior',description:'Keep usage under 5 kWh across Sat & Sun.',reward_pts:25,difficulty:'medium',days_left:2},
  {id:3,title:'Monthly Champion',description:'Achieve 20% reduction vs last month.',reward_pts:100,difficulty:'hard',days_left:28},
  {id:4,title:'Zero Peak Hour',description:'Avoid AC during 2–6 PM for 5 consecutive days.',reward_pts:60,difficulty:'hard',days_left:7},
];

async function loadCommunity() {
  // Leaderboard
  let lb; try { lb = await api('data.php',{action:'leaderboard'}); } catch(e){}
  lb = lb || demoLB;
  const medals = ['🥇','🥈','🥉'];
  const rankCls = ['gold','silver','bronze'];
  document.getElementById('leaderboard').innerHTML = lb.map((u,i)=>`
    <div class="lb-item">
      <span class="lb-rank ${rankCls[i]||''}">${medals[i]||(i+1)}</span>
      <span class="lb-name">${u.name}</span>
      <span class="lb-score">⚡ ${u.eco_score} pts</span>
    </div>`).join('');

  // Challenges
  let ch; try { ch = await api('data.php',{action:'challenges'}); } catch(e){}
  ch = ch || demoChallenge;
  const diffBadge = {easy:'badge-green',medium:'badge-yellow',hard:'badge-red'};
  document.getElementById('challenges').innerHTML = ch.map(c=>`
    <div class="challenge-card">
      <div class="ch-header">
        <div class="ch-title">🎯 ${c.title}</div>
        <span class="badge ${diffBadge[c.difficulty]||'badge-gray'}">${c.difficulty}</span>
      </div>
      <div class="ch-desc">${c.description}</div>
      <div class="ch-footer">
        <span class="ch-pts">+${c.reward_pts} pts</span>
        <span class="ch-time">${c.days_left>0?`${c.days_left} days left`:'Ends today'}</span>
        <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="toast('Challenge joined! (demo mode)')">Join →</button>
      </div>
    </div>`).join('');
}

(async()=>{ await initPage(); loadCommunity(); })();
</script>
</body>
</html>
