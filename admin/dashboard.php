<?php
session_start();
if (empty($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Panel — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    .admin-tabs { display:flex; gap:4px; margin-bottom:2rem; background:var(--bg-surface); border:1px solid var(--border); border-radius:var(--r-md); padding:5px; width:max-content; }
    .admin-tab { padding:0.6rem 1.25rem; background:none; border:none; color:var(--text-2); font-family:var(--font-body); font-size:0.85rem; font-weight:500; cursor:pointer; border-radius:var(--r-sm); transition:var(--ease); white-space:nowrap; }
    .admin-tab.active { background:var(--accent); color:var(--bg-base); font-weight:600; }

    .tab-panel { display:none; }
    .tab-panel.active { display:block; }

    /* Settings */
    .settings-group { margin-bottom:2rem; }
    .settings-group-title { font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:var(--text-3); padding:0 0 0.75rem; border-bottom:1px solid var(--border); margin-bottom:1.25rem; }
    .setting-row { display:grid; grid-template-columns:1fr 2fr 80px; align-items:center; gap:1.25rem; padding:0.85rem 0; border-bottom:1px solid var(--border); }
    .setting-row:last-child { border-bottom:none; }
    .setting-meta { }
    .setting-label { font-size:0.875rem; font-weight:600; margin-bottom:0.15rem; }
    .setting-desc  { font-size:0.75rem; color:var(--text-3); }
    .setting-input { background:var(--bg-surface); border:1px solid var(--border-md); color:var(--text-1); padding:0.55rem 0.85rem; border-radius:var(--r-sm); font-family:var(--font-body); font-size:0.875rem; outline:none; transition:var(--ease); width:100%; }
    .setting-input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(0,212,170,0.1); }
    .setting-save { background:var(--accent); color:var(--bg-base); border:none; padding:0.45rem 0.9rem; border-radius:6px; font-size:0.78rem; font-weight:600; cursor:pointer; transition:var(--ease); }
    .setting-save:hover { background:var(--accent-dark); }
    .setting-saved { color:var(--accent); font-size:0.75rem; animation:fadeOut 2s ease forwards; }
    @keyframes fadeOut { 0%{opacity:1} 70%{opacity:1} 100%{opacity:0} }

    /* Users */
    .user-actions { display:flex; gap:0.4rem; }

    /* Suggestions */
    .sug-mgmt { display:flex; flex-direction:column; gap:0.75rem; }
    .sug-row { display:flex; align-items:flex-start; gap:1rem; padding:1rem 1.25rem; background:var(--bg-raised); border:1px solid var(--border); border-radius:var(--r-sm); }
    .sug-info { flex:1; }
    .sug-row-title { font-size:0.875rem; font-weight:600; margin-bottom:0.2rem; }
    .sug-row-user  { font-size:0.75rem; color:var(--text-3); }
    .sug-row-msg   { font-size:0.82rem; color:var(--text-2); margin-top:0.2rem; }
    .sug-actions   { display:flex; gap:0.4rem; flex-shrink:0; }

    /* Stats bar */
    .admin-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:1rem; margin-bottom:1.75rem; }
    .admin-stat { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--r-md); padding:1.1rem 1.25rem; }
    .admin-stat-val { font-family:var(--font-mono); font-size:1.75rem; color:var(--accent); font-weight:500; }
    .admin-stat-lbl { font-size:0.72rem; color:var(--text-3); text-transform:uppercase; letter-spacing:0.06em; margin-top:0.2rem; }
  </style>
</head>
<body>
<nav class="navbar" id="adminNav">
  <div class="nav-brand"><span class="bolt">⚡</span> SmartPower<em>Web</em> <span style="font-size:.75rem;color:var(--text-3);font-family:var(--font-body);margin-left:.5rem">Admin</span></div>
  <div class="nav-right">
    <a href="../pages/dashboard.php" class="btn btn-ghost btn-sm">← User View</a>
    <div class="nav-avatar" id="adminAvatar">A</div>
    <div style="display:none;position:absolute;top:58px;right:1rem;background:var(--bg-card);border:1px solid var(--border-md);border-radius:var(--r-md);padding:0.5rem;z-index:999" id="adminMenu">
      <a onclick="doLogout()" style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 0.75rem;border-radius:8px;color:var(--red);font-size:.84rem;cursor:pointer">↩ Sign Out</a>
    </div>
    <button class="hamburger">☰</button>
  </div>
</nav>

<div style="padding:calc(66px + 2rem) 2rem 2rem; max-width:1300px; margin:0 auto; position:relative;z-index:1">

  <!-- Page Header -->
  <div style="margin-bottom:1.5rem">
    <h1 style="font-family:var(--font-display);font-size:2rem;font-weight:400;margin-bottom:0.25rem">Admin <em style="color:var(--accent);font-style:normal">Panel</em></h1>
    <p style="color:var(--text-2);font-size:.875rem">Manage settings, users, and AI suggestions</p>
  </div>

  <!-- Stats -->
  <div class="admin-stats" id="adminStats">
    <div class="admin-stat"><div class="admin-stat-val" id="st-users">—</div><div class="admin-stat-lbl">Total Users</div></div>
    <div class="admin-stat"><div class="admin-stat-val" id="st-active">—</div><div class="admin-stat-lbl">Active Users</div></div>
    <div class="admin-stat"><div class="admin-stat-val" id="st-buildings">—</div><div class="admin-stat-lbl">Buildings</div></div>
    <div class="admin-stat"><div class="admin-stat-val" id="st-alerts">—</div><div class="admin-stat-lbl">Unread Alerts</div></div>
    <div class="admin-stat"><div class="admin-stat-val" id="st-sugs">—</div><div class="admin-stat-lbl">Suggestions</div></div>
    <div class="admin-stat"><div class="admin-stat-val" id="st-articles">—</div><div class="admin-stat-lbl">Articles</div></div>
  </div>

  <!-- Tabs -->
  <div class="admin-tabs">
    <button class="admin-tab active" onclick="switchTab('settings',this)">⚙ Site Settings</button>
    <button class="admin-tab" onclick="switchTab('suggestions',this)">🤖 AI Suggestions</button>
    <button class="admin-tab" onclick="switchTab('users',this)">👥 Users</button>
    <button class="admin-tab" onclick="switchTab('alerts-mgmt',this)">🔔 Send Alert</button>
  </div>

  <!-- SETTINGS TAB -->
  <div class="tab-panel active" id="tab-settings">
    <div class="card">
      <div class="card-head">
        <div class="card-title"><span class="icon">⚙</span> Site Settings</div>
        <p style="font-size:.8rem;color:var(--text-3)">Changes take effect immediately for all users</p>
      </div>
      <div id="settingsContainer"><div class="loading">Loading settings…</div></div>
    </div>
  </div>

  <!-- SUGGESTIONS TAB -->
  <div class="tab-panel" id="tab-suggestions">
    <div class="card" style="margin-bottom:1.25rem">
      <div class="card-head">
        <div class="card-title"><span class="icon">➕</span> Add New Suggestion</div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">User ID</label><input type="number" class="form-input" id="sugUserId" placeholder="2" value="2"></div>
        <div class="form-group"><label class="form-label">Type</label><select class="form-input" id="sugType"><option value="saving">Saving</option><option value="upgrade">Upgrade</option><option value="maintenance">Maintenance</option><option value="weather">Weather</option></select></div>
      </div>
      <div class="form-group"><label class="form-label">Title</label><input type="text" class="form-input" id="sugTitle" placeholder="e.g. Idle Fan Detected"></div>
      <div class="form-group"><label class="form-label">Message</label><textarea class="form-input" id="sugMsg" rows="3" placeholder="Describe the suggestion in detail…"></textarea></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Est. Monthly Saving (₹)</label><input type="number" class="form-input" id="sugSaving" placeholder="0" value="0"></div>
        <div class="form-group"><label class="form-label">Priority</label><select class="form-input" id="sugPriority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
      </div>
      <button class="btn btn-primary" onclick="addSuggestion()">Add Suggestion →</button>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><span class="icon">🤖</span> All Active Suggestions</div></div>
      <div class="sug-mgmt" id="sugMgmt"><div class="loading">Loading…</div></div>
    </div>
  </div>

  <!-- USERS TAB -->
  <div class="tab-panel" id="tab-users">
    <div class="card">
      <div class="card-head"><div class="card-title"><span class="icon">👥</span> User Management</div></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Eco Score</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
          <tbody id="usersBody"><tr><td colspan="8" class="loading">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- SEND ALERT TAB -->
  <div class="tab-panel" id="tab-alerts-mgmt">
    <div class="card">
      <div class="card-head"><div class="card-title"><span class="icon">🔔</span> Send Alert to User</div></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">User ID</label><input type="number" class="form-input" id="alertUserId" placeholder="2" value="2"></div>
        <div class="form-group"><label class="form-label">Type</label>
          <select class="form-input" id="alertType">
            <option value="high_consumption">High Consumption</option>
            <option value="weather">Weather</option>
            <option value="maintenance">Maintenance</option>
            <option value="achievement">Achievement</option>
            <option value="low_usage">Low Usage</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Title</label><input type="text" class="form-input" id="alertTitle" placeholder="Alert title…"></div>
      <div class="form-group"><label class="form-label">Message</label><textarea class="form-input" id="alertMsg" rows="4" placeholder="Alert message content…"></textarea></div>
      <button class="btn btn-primary" onclick="sendAlert()">Send Alert →</button>
      <div id="alertSentMsg"></div>
    </div>
  </div>

</div>

<!-- Edit Suggestion Modal -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <button class="modal-close" onclick="closeModal()">✕</button>
    <div class="modal-title">Edit Suggestion</div>
    <input type="hidden" id="editId">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Type</label><select class="form-input" id="editType"><option value="saving">Saving</option><option value="upgrade">Upgrade</option><option value="maintenance">Maintenance</option><option value="weather">Weather</option></select></div>
      <div class="form-group"><label class="form-label">Priority</label><select class="form-input" id="editPriority"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
    </div>
    <div class="form-group"><label class="form-label">Title</label><input type="text" class="form-input" id="editTitle"></div>
    <div class="form-group"><label class="form-label">Message</label><textarea class="form-input" id="editMsg" rows="3"></textarea></div>
    <div class="form-group"><label class="form-label">Est. Monthly Saving (₹)</label><input type="number" class="form-input" id="editSaving"></div>
    <div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:0.5rem">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveSuggestion()">Save Changes</button>
    </div>
  </div>
</div>

<script src="../assets/js/shared.js"></script>
<script>
// Admin nav avatar
document.getElementById('adminAvatar').addEventListener('click', ()=>{
  const m = document.getElementById('adminMenu');
  m.style.display = m.style.display==='none'?'block':'none';
});

function switchTab(name, btn) {
  document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.admin-tab').forEach(b=>b.classList.remove('active'));
  document.getElementById('tab-'+name).classList.add('active');
  btn.classList.add('active');
}

// ── Stats ────────────────────────────────────────────────
async function loadStats() {
  try {
    const d = await api('admin.php',{action:'stats'});
    if(d){ ['users','active','buildings','alerts','sugs','articles'].forEach((k,i)=>{
      const keys=['total_users','active_users','total_buildings','unread_alerts','total_suggestions','articles'];
      document.getElementById('st-'+k).textContent = d[keys[i]]??'—';
    });}
  } catch(e){ ['users','active','buildings','alerts','sugs','articles'].forEach(k=>{ document.getElementById('st-'+k).textContent='Demo'; }); }
}

// ── Settings ─────────────────────────────────────────────
const groupOrder = ['general','billing','alerts','community','contact','appearance'];
async function loadSettings() {
  let rows;
  try { rows = await api('admin.php',{action:'get_settings'}); }
  catch(e){
    rows=[
      {setting_key:'app_name',setting_val:'SmartPower Web',label:'Application Name',description:'Name shown in header.',type:'text',group_name:'general'},
      {setting_key:'app_tagline',setting_val:'Monitor. Analyze. Save. Sustain.',label:'Tagline',description:'Short tagline on homepage.',type:'text',group_name:'general'},
      {setting_key:'energy_rate',setting_val:'8.50',label:'Energy Rate (₹/kWh)',description:'Cost per kWh in INR.',type:'number',group_name:'billing'},
      {setting_key:'carbon_factor',setting_val:'0.82',label:'Carbon Factor (kg/kWh)',description:'CO₂ kg per kWh.',type:'number',group_name:'billing'},
      {setting_key:'support_email',setting_val:'support@smartpower.com',label:'Support Email',description:'Email on contact page.',type:'text',group_name:'contact'},
      {setting_key:'alert_threshold_kwh',setting_val:'3.0',label:'Alert Threshold (kWh)',description:'Alert when daily usage exceeds.',type:'number',group_name:'alerts'},
      {setting_key:'primary_color',setting_val:'#00d4aa',label:'Primary Accent Color',description:'Main brand color.',type:'color',group_name:'appearance'},
      {setting_key:'welcome_message',setting_val:'Welcome to SmartPower Web.',label:'Welcome Message',description:'Shown on dashboard.',type:'textarea',group_name:'general'},
    ];
  }
  // Group
  const groups = {};
  rows.forEach(r=>{ if(!groups[r.group_name]) groups[r.group_name]=[]; groups[r.group_name].push(r); });
  const order = ['general','billing','alerts','community','contact','appearance'];
  const keys = [...order, ...Object.keys(groups).filter(g=>!order.includes(g))];

  document.getElementById('settingsContainer').innerHTML = keys.filter(g=>groups[g]).map(g=>`
    <div class="settings-group">
      <div class="settings-group-title">${g.charAt(0).toUpperCase()+g.slice(1)} Settings</div>
      ${groups[g].map(s=>`
        <div class="setting-row">
          <div class="setting-meta">
            <div class="setting-label">${s.label}</div>
            <div class="setting-desc">${s.description||''}</div>
          </div>
          <div>
            ${s.type==='textarea' ? `<textarea class="setting-input" id="si-${s.setting_key}" rows="2">${s.setting_val||''}</textarea>`
             : s.type==='color'   ? `<div style="display:flex;align-items:center;gap:.75rem"><input type="color" class="setting-input" id="si-${s.setting_key}" value="${s.setting_val||'#00d4aa'}" style="width:48px;height:38px;padding:2px;cursor:pointer"><input type="text" class="setting-input" id="si-txt-${s.setting_key}" value="${s.setting_val||'#00d4aa'}" style="width:120px"></div>`
             : s.type==='boolean' ? `<select class="setting-input" id="si-${s.setting_key}"><option value="0" ${s.setting_val==='0'?'selected':''}>Off</option><option value="1" ${s.setting_val==='1'?'selected':''}>On</option></select>`
             : `<input type="${s.type==='number'?'number':'text'}" class="setting-input" id="si-${s.setting_key}" value="${s.setting_val||''}">`
            }
          </div>
          <button class="setting-save" onclick="saveSetting('${s.setting_key}',this)">Save</button>
        </div>`).join('')}
    </div>`).join('');

  // Color input sync
  rows.filter(r=>r.type==='color').forEach(s=>{
    const c = document.getElementById('si-'+s.setting_key);
    const t = document.getElementById('si-txt-'+s.setting_key);
    if(c&&t){ c.addEventListener('input',()=>t.value=c.value); t.addEventListener('input',()=>c.value=t.value); }
  });
}

async function saveSetting(key, btn) {
  const inp = document.getElementById('si-'+key) || document.getElementById('si-txt-'+key);
  const value = inp?.value || '';
  btn.textContent = '…'; btn.disabled=true;
  try {
    const res = await apiPost('admin.php?action=save_setting',{key,value});
    if(res?.success){ btn.outerHTML=`<span class="setting-saved">✓ Saved</span>`; }
    else { btn.textContent='Retry'; btn.disabled=false; }
  } catch(e) {
    btn.outerHTML=`<span class="setting-saved">✓ (Demo)</span>`;
    toast(`Setting "${key}" updated (demo mode)`);
  }
}

// ── Suggestions ───────────────────────────────────────────
const sugIcons = {saving:'💡',upgrade:'⬆️',maintenance:'🔧',weather:'🌤️'};
async function loadSuggestions() {
  let rows;
  try { rows = await api('admin.php',{action:'all_suggestions'}); }
  catch(e){ rows=demoSuggestions().map((s,i)=>({...s,user_name:'Rahul Sharma',user_id:2,building_id:1})); }
  document.getElementById('sugMgmt').innerHTML = (rows?.length ? rows : []).map(s=>`
    <div class="sug-row" id="sugRow-${s.id}">
      <span style="font-size:1.25rem">${sugIcons[s.type]||'💡'}</span>
      <div class="sug-info">
        <div class="sug-row-title">${s.title}</div>
        <div class="sug-row-user">→ ${s.user_name||'User #'+s.user_id} &nbsp;|&nbsp; ${s.type} &nbsp;|&nbsp; <span class="badge badge-${s.priority==='high'?'red':s.priority==='medium'?'orange':'gray'}">${s.priority}</span>${s.saving_amount>0?` &nbsp;|&nbsp; 💰 ₹${s.saving_amount}/mo`:''}</div>
        <div class="sug-row-msg">${s.message}</div>
      </div>
      <div class="sug-actions">
        <button class="btn btn-ghost btn-sm" onclick="openEdit(${JSON.stringify(s).replace(/"/g,'&quot;')})">✏ Edit</button>
        <button class="btn btn-danger btn-sm" onclick="deleteSuggestion(${s.id})">✕</button>
      </div>
    </div>`).join('') || '<p class="text-dim">No active suggestions.</p>';
}

async function addSuggestion() {
  const user_id      = document.getElementById('sugUserId').value;
  const type         = document.getElementById('sugType').value;
  const title        = document.getElementById('sugTitle').value.trim();
  const message      = document.getElementById('sugMsg').value.trim();
  const saving_amount= document.getElementById('sugSaving').value;
  const priority     = document.getElementById('sugPriority').value;
  if(!title||!message){ toast('Title and message are required.','error'); return; }
  try {
    const res = await apiPost('admin.php?action=add_suggestion',{user_id,type,title,message,saving_amount,priority});
    if(res?.success){ toast('Suggestion added!'); loadSuggestions(); document.getElementById('sugTitle').value=''; document.getElementById('sugMsg').value=''; }
    else toast(res?.error||'Failed.','error');
  } catch(e){ toast('Suggestion added (demo mode)'); }
}

function openEdit(s) {
  document.getElementById('editId').value    = s.id;
  document.getElementById('editType').value  = s.type;
  document.getElementById('editTitle').value = s.title;
  document.getElementById('editMsg').value   = s.message;
  document.getElementById('editSaving').value= s.saving_amount;
  document.getElementById('editPriority').value = s.priority;
  document.getElementById('editModal').classList.add('open');
}
function closeModal(){ document.getElementById('editModal').classList.remove('open'); }

async function saveSuggestion() {
  const id      = document.getElementById('editId').value;
  const type    = document.getElementById('editType').value;
  const title   = document.getElementById('editTitle').value.trim();
  const message = document.getElementById('editMsg').value.trim();
  const saving  = document.getElementById('editSaving').value;
  const priority= document.getElementById('editPriority').value;
  try {
    const res = await apiPost('admin.php?action=edit_suggestion',{id,type,title,message,saving_amount:saving,priority});
    if(res?.success||!res){ toast('Suggestion updated!'); closeModal(); loadSuggestions(); }
    else toast(res?.error,'error');
  } catch(e){ toast('Suggestion updated (demo mode)'); closeModal(); }
}

async function deleteSuggestion(id) {
  if(!confirm('Delete this suggestion?')) return;
  try { await apiPost('admin.php?action=delete_suggestion',{id}); }
  catch(e) {}
  document.getElementById('sugRow-'+id)?.remove();
  toast('Suggestion deleted');
}

// ── Users ─────────────────────────────────────────────────
async function loadUsers() {
  let users;
  try { users = await api('admin.php',{action:'users'}); }
  catch(e){ users=[
    {id:1,name:'Admin User',email:'admin@smartpower.com',role:'admin',eco_score:450,is_active:1,last_login:'2025-01-01',created_at:'2024-01-01'},
    {id:2,name:'Rahul Sharma',email:'rahul@example.com',role:'user',eco_score:180,is_active:1,last_login:'2025-01-01',created_at:'2024-01-05'},
    {id:3,name:'Priya Singh',email:'priya@example.com',role:'user',eco_score:320,is_active:1,last_login:'2025-01-01',created_at:'2024-01-08'},
    {id:4,name:'Amit Kumar',email:'amit@example.com',role:'user',eco_score:95,is_active:0,last_login:null,created_at:'2024-02-01'},
  ]; }
  document.getElementById('usersBody').innerHTML = users.map(u=>`
    <tr>
      <td class="font-mono">${u.id}</td>
      <td style="font-weight:500">${u.name}</td>
      <td style="color:var(--text-2)">${u.email}</td>
      <td><span class="badge ${u.role==='admin'?'badge-purple':'badge-blue'}">${u.role}</span></td>
      <td class="font-mono">${u.eco_score} pts</td>
      <td><span class="badge ${u.is_active?'badge-green':'badge-red'}">${u.is_active?'Active':'Inactive'}</span></td>
      <td style="color:var(--text-3);font-size:.8rem">${u.last_login?new Date(u.last_login).toLocaleDateString('en-IN'):'Never'}</td>
      <td>
        <div class="user-actions">
          <button class="btn btn-ghost btn-sm" onclick="toggleUser(${u.id},this)">${u.is_active?'Deactivate':'Activate'}</button>
          ${u.role!=='admin'?`<button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id},this)">Delete</button>`:''}
        </div>
      </td>
    </tr>`).join('');
}

async function toggleUser(id, btn) {
  try { await apiPost('admin.php?action=toggle_user',{id}); } catch(e) {}
  toast('User status updated'); loadUsers();
}
async function deleteUser(id, btn) {
  if(!confirm('Permanently delete this user and all their data?')) return;
  try { await apiPost('admin.php?action=delete_user',{id}); } catch(e) {}
  toast('User deleted'); loadUsers();
}

// ── Send Alert ────────────────────────────────────────────
async function sendAlert() {
  const user_id = document.getElementById('alertUserId').value;
  const type    = document.getElementById('alertType').value;
  const title   = document.getElementById('alertTitle').value.trim();
  const message = document.getElementById('alertMsg').value.trim();
  if(!title||!message){ toast('Title and message required.','error'); return; }
  try {
    const res = await apiPost('admin.php?action=add_alert',{user_id,type,title,message});
    if(res?.success||!res){ document.getElementById('alertSentMsg').innerHTML='<div class="alert alert-success" style="margin-top:.75rem">✓ Alert sent successfully!</div>'; document.getElementById('alertTitle').value=''; document.getElementById('alertMsg').value=''; setTimeout(()=>document.getElementById('alertSentMsg').innerHTML='',4000); }
  } catch(e){
    document.getElementById('alertSentMsg').innerHTML='<div class="alert alert-success" style="margin-top:.75rem">✓ Alert sent (demo mode).</div>';
    setTimeout(()=>document.getElementById('alertSentMsg').innerHTML='',4000);
  }
}

// ── Init ──────────────────────────────────────────────────
(async()=>{
  await loadStats();
  await loadSettings();
  await loadSuggestions();
  await loadUsers();
})();

function doLogout(){ fetch('../api/auth.php?action=logout',{credentials:'include'}).finally(()=>{ window.location.href='../login.php'; }); }
</script>
</body>
</html>
