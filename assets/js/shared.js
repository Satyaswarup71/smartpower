// ============================================================
// shared.js — Navbar, Sidebar, Toast, Auth Guard
// ============================================================

const PAGES = {
  dashboard:  { label: 'Dashboard',   icon: '⊞',  path: 'dashboard.php' },
  analytics:  { label: 'Analytics',   icon: '📊',  path: 'analytics.php' },
  alerts:     { label: 'Alerts',       icon: '🔔',  path: 'alerts.php' },
  learn:      { label: 'Learn',        icon: '📚',  path: 'learn.php' },
  community:  { label: 'Community',   icon: '🌱',  path: 'community.php' },
  contact:    { label: 'Contact',      icon: '📞',  path: 'contact.php' },
};

const CURRENT_PAGE = document.body.dataset.page || '';

// ── Render Navbar ──────────────────────────────────────────
function renderNavbar(user) {
  const initials = user ? user.name.split(' ').map(w=>w[0]).join('').slice(0,2).toUpperCase() : '?';
  document.getElementById('navbar').innerHTML = `
    <div class="nav-brand">
      <span class="bolt">⚡</span>
      SmartPower<em>Web</em>
    </div>
    <ul class="nav-links" id="navLinks">
      ${Object.entries(PAGES).map(([key,pg]) => `
        <li><a href="${pg.path}" class="${key===CURRENT_PAGE?'active':''}">${pg.icon} ${pg.label}</a></li>
      `).join('')}
    </ul>
    <div class="nav-right">
      <div class="nav-right">
  <div class="nav-bell" onclick="window.location='alerts.php'" title="Alerts">
    🔔 <span class="badge" id="navAlertBadge" style="display:none">0</span>
  </div>

  <button onclick="toggleTheme()" style="background:none;border:none;font-size:18px;cursor:pointer;margin-right:10px">
    🌙
  </button>
      <div class="nav-avatar" onclick="toggleUserMenu()" id="navAvatar" title="${user?.name || 'Guest'}">${initials}</div>
      <div id="userMenu" style="display:none;position:absolute;top:54px;right:1rem;background:var(--bg-card);border:1px solid var(--border-md);border-radius:var(--r-md);padding:0.5rem;min-width:180px;z-index:999;box-shadow:var(--shadow-modal)">
        <div style="padding:0.6rem 0.75rem;border-bottom:1px solid var(--border);margin-bottom:0.35rem">
          <div style="font-size:0.85rem;font-weight:600">${user?.name || 'Guest'}</div>
          <div style="font-size:0.75rem;color:var(--text-2)">${user?.email || ''}</div>
        </div>
        <a href="profile.php" style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 0.75rem;border-radius:8px;color:var(--text-2);font-size:0.84rem">👤 Profile</a>
        <a href="dashboard.php" style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 0.75rem;border-radius:8px;color:var(--text-2);font-size:0.84rem;transition:all 0.2s" onmouseover="this.style.background='var(--bg-raised)'" onmouseout="this.style.background='none'">⊞ Dashboard</a>
        ${user?.role==='admin' ? `<a href="../admin/dashboard.html" style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 0.75rem;border-radius:8px;color:var(--text-2);font-size:0.84rem;transition:all 0.2s" onmouseover="this.style.background='var(--bg-raised)'" onmouseout="this.style.background='none'">⚙ Admin Panel</a>` : ''}
        <div style="border-top:1px solid var(--border);margin-top:0.35rem;padding-top:0.35rem">
          <a onclick="doLogout()" style="display:flex;align-items:center;gap:0.5rem;padding:0.55rem 0.75rem;border-radius:8px;color:var(--red);font-size:0.84rem;cursor:pointer;transition:all 0.2s" onmouseover="this.style.background='rgba(248,114,114,0.08)'" onmouseout="this.style.background='none'">↩ Sign Out</a>
        </div>
      </div>
      <button class="hamburger" onclick="toggleSidebar()">☰</button>
    </div>
  `;
}

// ── Render Sidebar ────────────────────────────────────────
function renderSidebar(user) {
  document.getElementById('sidebar').innerHTML = `
    <div class="sidebar-section">
      <div class="sidebar-label">Navigation</div>
      ${Object.entries(PAGES).map(([key,pg]) => `
        <a href="${pg.path}" class="sidebar-link ${key===CURRENT_PAGE?'active':''}">
          <span class="icon">${pg.icon}</span> ${pg.label}
          ${key==='alerts' ? `<span class="badge" id="sideAlertBadge" style="display:none">0</span>` : ''}
        </a>
      `).join('')}
    </div>
    ${user?.role === 'admin' ? `
    <div class="sidebar-section">
      <div class="sidebar-label">Admin</div>
      <a href="../admin/dashboard.php" class="sidebar-link">
        <span class="icon">⚙</span> Admin Panel
      </a>
    </div>` : ''}
    <div class="sidebar-section" style="margin-top:auto;padding-top:1rem;border-top:1px solid var(--border)">
      <div style="padding:0.75rem 1.25rem">
        <div style="font-size:0.78rem;color:var(--text-3);margin-bottom:0.4rem">Signed in as</div>
        <div style="font-size:0.84rem;font-weight:500">${user?.name || 'Guest'}</div>
        <div style="font-size:0.75rem;color:var(--text-2)">${user?.email || ''}</div>
      </div>
      <a onclick="doLogout()" class="sidebar-link" style="color:var(--red)">
        <span class="icon">↩</span> Sign Out
      </a>
    </div>
  `;
}

function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}
function toggleUserMenu() {
  const m = document.getElementById('userMenu');
  m.style.display = m.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', e => {
  if (!e.target.closest('#navAvatar') && !e.target.closest('#userMenu')) {
    const m = document.getElementById('userMenu');
    if (m) m.style.display = 'none';
  }
});

// ── Toast Notifications ───────────────────────────────────
function toast(msg, type = 'success') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const t = document.createElement('div');
  t.className = `toast toast-${type}`;
  t.textContent = (type==='success'?'✓ ':'⚠ ') + msg;
  container.appendChild(t);
  setTimeout(() => { t.style.opacity='0'; t.style.transform='translateX(20px)'; t.style.transition='all 0.3s'; setTimeout(() => t.remove(), 300); }, 3500);
}

// ── API Helpers ───────────────────────────────────────────
async function api(endpoint, params = {}) {
  const url = new URL('../api/' + endpoint, window.location.href);
  Object.entries(params).forEach(([k,v]) => url.searchParams.set(k, v));
  const res = await fetch(url, { credentials: 'include' });
  if (res.status === 401) { window.location.href = '../login.php'; return null; }
  return res.json();
}

async function apiPost(endpoint, body = {}) {
  const res = await fetch('../api/' + endpoint, {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
  if (res.status === 401) { window.location.href = '../login.php'; return null; }
  return res.json();
}

// ── Auth Guard + Init ─────────────────────────────────────
async function initPage() {
  const data = await api('auth.php', { action: 'me' }).catch(() => null);
  const user = data?.user || null;

  // Demo mode — allow without backend
  const demoUser = { name: 'Rahul Sharma', email: 'rahul@example.com', role: 'user', eco_score: 180 };
  const activeUser = user || demoUser;

  renderNavbar(activeUser);
  renderSidebar(activeUser);

  // Load unread alerts badge
  loadAlertBadge();

  return activeUser;
}

async function loadAlertBadge() {
  try {
    const data = await api('data.php', { action: 'alerts' });
    if (data?.unread > 0) {
      ['navAlertBadge','sideAlertBadge'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.textContent = data.unread; el.style.display = 'flex'; }
      });
    }
  } catch(e) {}
}

async function doLogout() {
  try { await api('auth.php', { action: 'logout' }); } catch(e) {}
  window.location.href = '../login.php';
}

// ── Demo data generators ──────────────────────────────────
function demoReadings(days = 7) {
  return Array.from({length: days}, (_, i) => ({
    date: new Date(Date.now() - (days-1-i)*86400000).toISOString().split('T')[0],
    kwh:  parseFloat((8 + Math.random()*18).toFixed(2)),
    cost: 0
  })).map(d => ({ ...d, cost: parseFloat((d.kwh*8.5).toFixed(2)) }));
}

function demoAppliances() {
  return [
    { name:'Split AC 1.5T',   room:'Living Room', wattage:1500, status:'on',   category:'cooling',       star_rating:5 },
    { name:'Refrigerator',    room:'Kitchen',     wattage:150,  status:'on',   category:'kitchen',       star_rating:4 },
    { name:'LED TV 55"',      room:'Living Room', wattage:80,   status:'on',   category:'entertainment', star_rating:5 },
    { name:'Ceiling Fan',     room:'Bedroom',     wattage:75,   status:'idle', category:'cooling',       star_rating:5 },
    { name:'Geyser',          room:'Bathroom',    wattage:2000, status:'off',  category:'heating',       star_rating:4 },
    { name:'Washing Machine', room:'Utility',     wattage:500,  status:'off',  category:'utility',       star_rating:5 },
  ];
}

function demoSuggestions() {
  return [
    { id:1, type:'saving',      title:'Idle Fan Detected',       message:'Ceiling fan in Bedroom idle 45 min. Switch off to save ₹12/day.',   saving_amount:12,  priority:'medium' },
    { id:2, type:'upgrade',     title:'Switch to LED Bulbs',      message:'Replace 200W incandescent with 20W LEDs. Save ₹250/month.',           saving_amount:250, priority:'high' },
    { id:3, type:'maintenance', title:'AC Efficiency Dropped',   message:'AC efficiency dropped 10% this week. Consider servicing.',            saving_amount:180, priority:'high' },
    { id:4, type:'weather',     title:'Hot Day Ahead',            message:'38°C forecast tomorrow. Expect 25% more AC consumption.',             saving_amount:0,   priority:'medium' },
  ];
}

// ── Chart.js defaults ─────────────────────────────────────
function chartDefaults() {
  return {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#4d6278', font: { size: 11 } } },
      y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#4d6278', font: { size: 11 } } }
    }
  };
}
