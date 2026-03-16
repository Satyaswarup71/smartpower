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
  <title>Analytics — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .analytics-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-bottom:1.25rem; }
    .analytics-grid .span2 { grid-column:1/-1; }
    .chart-tabs { display:flex; gap:4px; }
    .chart-tab { background:var(--bg-raised); border:1px solid var(--border); color:var(--text-2); padding:0.3rem 0.8rem; border-radius:6px; font-size:0.78rem; cursor:pointer; transition:var(--ease); }
    .chart-tab.active { background:var(--accent); color:var(--bg-base); border-color:var(--accent); font-weight:600; }
    .cost-row { display:flex; align-items:center; justify-content:space-between; padding:0.85rem 0; border-bottom:1px solid var(--border); }
    .cost-row:last-child { border-bottom:none; }
    .cost-label { font-size:0.84rem; color:var(--text-2); }
    .cost-val { font-family:var(--font-mono); font-size:0.95rem; color:var(--accent); }
    @media(max-width:800px){ .analytics-grid{ grid-template-columns:1fr; } }
  </style>
</head>
<body data-page="analytics">
<nav class="navbar" id="navbar"></nav>
<div class="app-layout">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-head">
      <div class="page-head-left">
        <h1>Energy <em>Analytics</em></h1>
        <p>Consumption trends, cost analysis, and appliance breakdown</p>
      </div>
      <div class="page-head-right">
        <button class="btn btn-ghost btn-sm" onclick="exportReport()">⬇ Export Report</button>
      </div>
    </div>

    <div class="analytics-grid">
      <!-- Bar Chart -->
      <div class="card span2">
        <div class="card-head">
          <div class="card-title"><span class="icon">📊</span> Consumption Trend</div>
          <div class="chart-tabs">
            <button class="chart-tab active" onclick="switchPeriod('weekly',this)">7 Days</button>
            <button class="chart-tab" onclick="switchPeriod('monthly',this)">6 Months</button>
          </div>
        </div>
        <div class="chart-wrap tall"><canvas id="barChart"></canvas></div>
      </div>

      <!-- Pie -->
      <div class="card">
        <div class="card-head"><div class="card-title"><span class="icon">🍩</span> Appliance Breakdown</div></div>
        <div class="chart-wrap"><canvas id="pieChart"></canvas></div>
      </div>

      <!-- Cost Stats -->
      <div class="card">
        <div class="card-head"><div class="card-title"><span class="icon">₹</span> Cost Analysis</div></div>
        <div id="costStats"><div class="loading">Loading…</div></div>
      </div>
    </div>

    <!-- Report Table -->
    <div class="card">
      <div class="card-head">
        <div class="card-title"><span class="icon">📋</span> Daily Report</div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date</th><th>kWh Used</th><th>Cost (₹)</th><th>Peak (W)</th><th>Carbon (kg)</th><th>Status</th></tr></thead>
          <tbody id="reportBody"><tr><td colspan="6" class="loading">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/shared.js"></script>
<script>
let barChart = null, pieChart = null;

async function loadAnalytics() {
  await loadBarChart('weekly');
  await loadPieChart();
  loadCostStats();
  loadReportTable();
}

async function loadBarChart(period) {
  let data;
  try {
    const action = period==='monthly' ? 'chart_monthly' : 'chart_daily';
    data = await api('dashboard.php',{action,building_id:1});
  } catch(e) {}
  data = data || (period==='monthly'
    ? ['Oct','Nov','Dec','Jan','Feb','Mar'].map(m=>({month:m,kwh:180+Math.round(Math.random()*250)}))
    : demoReadings(7)
  );

  const labels = data.map(d => d.month || new Date(d.date).toLocaleDateString('en-IN',{weekday:'short',day:'numeric'}));
  const values = data.map(d=>d.kwh);

  if (barChart) barChart.destroy();
  const ctx = document.getElementById('barChart').getContext('2d');
  barChart = new Chart(ctx, {
    type:'bar',
    data: { labels, datasets:[{ data:values, backgroundColor: values.map(v=>v>20?'rgba(248,114,114,0.7)':v>14?'rgba(251,146,60,0.7)':'rgba(0,212,170,0.7)'), borderRadius:6, borderSkipped:false }] },
    options: { ...chartDefaults(), plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label: ctx=>`${ctx.parsed.y} kWh — ₹${(ctx.parsed.y*8.5).toFixed(0)}` } } } }
  });
}

async function loadPieChart() {
  const apps = demoAppliances();
  if (pieChart) pieChart.destroy();
  const ctx = document.getElementById('pieChart').getContext('2d');
  pieChart = new Chart(ctx, {
    type:'doughnut',
    data: {
      labels: apps.map(a=>a.name),
      datasets:[{ data:apps.map(a=>a.status==='on'?a.wattage:a.status==='idle'?a.wattage*0.08:0), backgroundColor:['#00d4aa','#60a5fa','#facc15','#fb923c','#f87272','#a78bfa'], borderWidth:0, hoverOffset:10 }]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{ color:'#8fa3bf', boxWidth:12, padding:12, font:{size:11} } } } }
  });
}

function loadCostStats() {
  const rate=8.5, daily=14.3, weekly=101.5, monthly=430, yearly=5160;
  document.getElementById('costStats').innerHTML = [
    ['Today',       `${daily} kWh`,   `₹${(daily*rate).toFixed(0)}`],
    ['This Week',   `${weekly} kWh`,  `₹${(weekly*rate).toFixed(0)}`],
    ['This Month',  `${monthly} kWh`, `₹${(monthly*rate).toFixed(0)}`],
    ['Yearly Est.', `${yearly} kWh`,  `₹${(yearly*rate).toFixed(0)}`],
    ['CO₂ Today',   `${(daily*0.82).toFixed(2)} kg`, ''],
    ['Peak Load',   '3.2 kW', 'At 2:30 PM'],
  ].map(([l,v,s])=>`
    <div class="cost-row">
      <span class="cost-label">${l}</span>
      <span class="cost-val">${v} <small style="color:var(--text-3);font-family:var(--font-body)">${s}</small></span>
    </div>`).join('');
}

function loadReportTable() {
  const rows = Array.from({length:10},(_,i)=>{
    const date = new Date(Date.now()-i*86400000);
    const kwh=(9+Math.random()*17).toFixed(2);
    const cost=(kwh*8.5).toFixed(2);
    const peak=Math.round(1400+Math.random()*2200);
    const carbon=(kwh*0.82).toFixed(2);
    const st=kwh>22?'high':kwh>15?'moderate':'normal';
    return `<tr>
      <td>${date.toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'})}</td>
      <td class="font-mono">${kwh}</td>
      <td class="font-mono">₹${cost}</td>
      <td class="font-mono">${peak} W</td>
      <td class="font-mono">${carbon}</td>
      <td><span class="badge badge-${st==='high'?'red':st==='moderate'?'orange':'green'}">${st}</span></td>
    </tr>`;
  });
  document.getElementById('reportBody').innerHTML = rows.join('');
}

function switchPeriod(period, btn) {
  document.querySelectorAll('.chart-tab').forEach(t=>t.classList.remove('active'));
  btn.classList.add('active');
  loadBarChart(period);
}

function exportReport() {
  toast('Export requires FPDF library in PHP backend. See README for setup.','error');
}

(async()=>{ await initPage(); loadAnalytics(); })();
</script>
</body>
</html>
