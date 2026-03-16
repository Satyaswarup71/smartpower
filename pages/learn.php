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
  <title>Learn — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    .articles-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:1rem; margin-bottom:2rem; }
    .article-card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--r-lg); padding:1.5rem; cursor:pointer; transition:var(--ease); display:flex; flex-direction:column; gap:0.65rem; }
    .article-card:hover { border-color:var(--border-hi); transform:translateY(-3px); box-shadow:0 4px 24px rgba(0,212,170,0.08); }
    .article-cat { font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:var(--accent); }
    .article-title { font-family:var(--font-display); font-size:1.1rem; font-weight:500; line-height:1.35; }
    .article-excerpt { font-size:0.83rem; color:var(--text-2); line-height:1.6; flex:1; }
    .article-footer { display:flex; justify-content:space-between; align-items:center; }
    .article-views { font-size:0.75rem; color:var(--text-3); }

    .energy-cards { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:1rem; }
    .energy-card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--r-lg); overflow:hidden; }
    .energy-header { padding:1.1rem 1.5rem; font-size:1rem; font-weight:600; display:flex; align-items:center; gap:0.5rem; }
    .solar-h   { background:rgba(250,204,21,0.06);  color:var(--yellow); }
    .wind-h    { background:rgba(96,165,250,0.06);  color:var(--blue); }
    .hydro-h   { background:rgba(0,212,170,0.06);   color:var(--accent); }
    .thermal-h { background:rgba(248,114,114,0.06); color:var(--red); }
    .nuclear-h { background:rgba(167,139,250,0.06); color:var(--purple); }
    .energy-body { padding:1.1rem 1.5rem; font-size:0.83rem; color:var(--text-2); line-height:1.6; }
    .energy-body strong { color:var(--text-1); }

    .filter-row { display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:1.5rem; }
    .filter-chip { background:var(--bg-raised); border:1px solid var(--border); color:var(--text-2); padding:0.35rem 0.85rem; border-radius:99px; font-size:0.78rem; cursor:pointer; transition:var(--ease); }
    .filter-chip.active,.filter-chip:hover { background:var(--accent-dim); border-color:var(--border-hi); color:var(--accent); }
  </style>
</head>
<body data-page="learn">
<nav class="navbar" id="navbar"></nav>
<div class="app-layout">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-head">
      <div class="page-head-left">
        <h1>Awareness <em>Hub</em></h1>
        <p>Learn about energy, conservation, and building a sustainable future</p>
      </div>
    </div>

    <div class="filter-row">
      <button class="filter-chip active" onclick="filterArticles('',this)">All</button>
      <button class="filter-chip" onclick="filterArticles('renewable',this)">☀️ Renewable</button>
      <button class="filter-chip" onclick="filterArticles('conservation',this)">🌍 Conservation</button>
      <button class="filter-chip" onclick="filterArticles('tips',this)">💡 Tips</button>
      <button class="filter-chip" onclick="filterArticles('technology',this)">🤖 Technology</button>
    </div>

    <div class="articles-grid" id="articlesGrid"><div class="loading">Loading articles…</div></div>

    <div style="border-top:1px solid var(--border);margin:2rem 0"></div>

    <div style="margin-bottom:1.25rem">
      <h2 style="font-family:var(--font-display);font-size:1.7rem;font-weight:400;margin-bottom:0.4rem">India's Energy <em style="color:var(--accent);font-style:normal">Types</em></h2>
      <p class="text-muted" style="font-size:.875rem">Understanding where our electricity comes from</p>
    </div>
    <div class="energy-cards">
      <div class="energy-card">
        <div class="energy-header solar-h">☀️ Solar Energy</div>
        <div class="energy-body">Converts sunlight via photovoltaic cells. India targets <strong>500 GW by 2030</strong>. Installed capacity crossed 80 GW in 2024. Fastest-growing energy source globally.<br><br><span class="badge badge-green">Renewable</span></div>
      </div>
      <div class="energy-card">
        <div class="energy-header wind-h">💨 Wind Energy</div>
        <div class="energy-body">Turbines harness wind kinetic energy. India ranks <strong>4th globally</strong> with ~47 GW installed. Tamil Nadu and Gujarat lead in capacity.<br><br><span class="badge badge-green">Renewable</span></div>
      </div>
      <div class="energy-card">
        <div class="energy-header hydro-h">💧 Hydro Power</div>
        <div class="energy-body">Water flow drives turbines. India has <strong>~47 GW</strong> of large hydro. Himalayan rivers provide immense potential. Stable baseload power.<br><br><span class="badge badge-green">Renewable</span></div>
      </div>
      <div class="energy-card">
        <div class="energy-header thermal-h">🔥 Thermal Power</div>
        <div class="energy-body">Burns coal, gas, or oil. Still accounts for <strong>~60% of India's</strong> electricity. India is actively phasing down coal under COP26 commitments.<br><br><span class="badge badge-red">Non-Renewable</span></div>
      </div>
      <div class="energy-card">
        <div class="energy-header nuclear-h">⚛️ Nuclear Energy</div>
        <div class="energy-body">Nuclear fission produces low-carbon power. India operates <strong>22 reactors</strong> across 7 plants. Targeting 22 GW by 2031 with new reactor projects.<br><br><span class="badge badge-purple">Low Carbon</span></div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/shared.js"></script>
<script>
const catLabels = {renewable:'☀️ Renewable',conservation:'🌍 Conservation',tips:'💡 Tips',technology:'🤖 Technology',case_study:'📖 Case Study'};
const demoArticleData = [
  {id:1,title:'Understanding Solar Energy in India',excerpt:'How photovoltaic cells work and why India is targeting 500 GW by 2030.',category:'renewable',views:2140},
  {id:2,title:'10 Ways to Slash Your Electricity Bill',excerpt:'Practical tips that can cut your monthly energy bill by up to 35%.',category:'tips',views:5820},
  {id:3,title:"India's Renewable Energy Goals 2030",excerpt:"A data-driven look at India's clean energy ambition and current progress.",category:'conservation',views:1890},
  {id:4,title:'Carbon Footprint: Your Action Guide',excerpt:'Step-by-step guide to calculating and reducing your household carbon footprint.',category:'conservation',views:3100},
  {id:5,title:'Smart Meters: The Future of Home Energy',excerpt:'How IoT-based smart meters are transforming energy management.',category:'technology',views:1650},
  {id:6,title:'Wind Energy: From Blade to Grid',excerpt:'A complete explainer on how wind turbines generate electricity.',category:'renewable',views:920},
];
let allArticles = [];

async function loadArticles(category='') {
  try {
    const data = await api('data.php', category ? {action:'articles',category} : {action:'articles'});
    allArticles = data || demoArticleData;
  } catch(e) { allArticles = demoArticleData; }
  renderArticles(category ? allArticles.filter(a=>a.category===category) : allArticles);
}

function renderArticles(articles) {
  document.getElementById('articlesGrid').innerHTML = articles.map(a=>`
    <div class="article-card" onclick="openArticle(${a.id})">
      <span class="article-cat">${catLabels[a.category]||a.category}</span>
      <div class="article-title">${a.title}</div>
      <div class="article-excerpt">${a.excerpt}</div>
      <div class="article-footer">
        <span class="article-views">👁 ${(a.views||0).toLocaleString('en-IN')} views</span>
        <span class="text-accent" style="font-size:.8rem">Read →</span>
      </div>
    </div>`).join('');
}

function filterArticles(cat, btn) {
  document.querySelectorAll('.filter-chip').forEach(c=>c.classList.remove('active'));
  btn.classList.add('active');
  loadArticles(cat);
}

function openArticle(id) {
  toast('Full article view: connect PHP backend to load article content.','error');
}

(async()=>{ await initPage(); loadArticles(); })();
</script>
</body>
</html>
