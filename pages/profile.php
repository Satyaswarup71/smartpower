<?php
session_start();
if (empty($_SESSION["user"])) {
    header("Location: ../login.php");
    exit;
}
$user = $_SESSION["user"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile — SmartPower</title>

<link rel="stylesheet" href="../assets/css/main.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

.profile-grid{
display:grid;
grid-template-columns:300px 1fr;
gap:1.5rem;
}

.profile-card{
background:var(--bg-raised);
border:1px solid var(--border);
border-radius:var(--r-md);
padding:1.5rem;
}

.profile-avatar{
width:80px;
height:80px;
border-radius:50%;
background:var(--accent);
display:flex;
align-items:center;
justify-content:center;
font-size:28px;
color:white;
margin-bottom:1rem;
}

.profile-name{
font-size:1.1rem;
font-weight:600;
}

.profile-email{
font-size:.85rem;
color:var(--text-3);
margin-bottom:1rem;
}

.stat-grid{
display:grid;
grid-template-columns:repeat(3,1fr);
gap:1rem;
margin-top:1rem;
}

.stat-card{
background:var(--bg-raised);
border:1px solid var(--border);
border-radius:var(--r-sm);
padding:1rem;
text-align:center;
}

.stat-value{
font-size:1.3rem;
font-weight:600;
color:var(--accent);
}

@media(max-width:800px){
.profile-grid{
grid-template-columns:1fr;
}
}

</style>

</head>

<body data-page="profile">

<nav id="navbar"></nav>

<div class="app-layout">

<aside id="sidebar" class="sidebar"></aside>

<main class="main-content">

<h1>User <em>Profile</em></h1>

<div class="profile-grid">

<!-- User Info -->
<div class="profile-card">

<div class="profile-avatar">
<?php echo strtoupper(substr($user['name'],0,1)); ?>
</div>

<div class="profile-name">
<?php echo $user['name']; ?>
</div>

<div class="profile-email">
<?php echo $user['email'] ?? 'Not available'; ?>
</div>

<div class="text-dim" style="font-size:.8rem">
Role: <?php echo $user['role'] ?? 'User'; ?>
</div>

</div>

<!-- Usage Info -->
<div>

<div class="card">
<div class="card-head">
<div class="card-title">📊 Last Month Energy Usage</div>
</div>

<div class="chart-wrap">
<canvas id="usageChart"></canvas>
</div>

</div>

<div class="stat-grid">

<div class="stat-card">
<div class="stat-value">312</div>
<div class="text-dim">kWh Used</div>
</div>

<div class="stat-card">
<div class="stat-value">₹2650</div>
<div class="text-dim">Electricity Cost</div>
</div>

<div class="stat-card">
<div class="stat-value">220</div>
<div class="text-dim">Eco Score</div>
</div>

</div>

</div>

</div>

</main>

</div>

<script src="../assets/js/shared.js"></script>

<script>

let chart;

function loadChart(){

const data = [40,50,45,60,70,65,55];

const ctx = document.getElementById("usageChart").getContext("2d");

chart = new Chart(ctx,{
type:'bar',
data:{
labels:['Week 1','Week 2','Week 3','Week 4','Week 5','Week 6','Week 7'],
datasets:[{
label:'Energy Usage',
data:data,
backgroundColor:'#00d4aa'
}]
},
options:{
responsive:true,
plugins:{legend:{display:false}}
}
});

}

(async()=>{
await initPage();
loadChart();
})();

</script>

</body>
</html>