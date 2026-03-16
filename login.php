<?php
session_start();
if (!empty($_SESSION["user"])) {
    if($user['role'] == 'admin'){
header("Location: admin/dashboard.php");
}else{
header("Location: pages/dashboard.php");
}
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign In — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600&family=JetBrains+Mono:wght@400&display=swap" rel="stylesheet">
  <style>
    :root {
      /* ── Backgrounds (matches main.css exactly) ── */
      --bg-base:    #070c14;
      --bg-surface: #0d1525;
      --bg-card:    #111d30;
      --bg-raised:  #172037;
      --bg-hover:   #1e2b42;

      /* ── Aliases used in login layout ── */
      --bg:      var(--bg-base);
      --surface: var(--bg-surface);
      --card:    var(--bg-card);

      /* ── Borders ── */
      --border:    rgba(255,255,255,0.07);
      --border-md: rgba(255,255,255,0.12);
      --border-hi: rgba(0,212,170,0.35);

      /* ── Accent — Teal ── */
      --accent:      #00d4aa;
      --accent-dim:  rgba(0,212,170,0.12);
      --accent-glow: 0 0 24px rgba(0,212,170,0.25);
      --accent-dark: #00a883;

      /* ── Status Colors ── */
      --red:    #f87272;
      --orange: #fb923c;
      --yellow: #facc15;
      --blue:   #60a5fa;
      --purple: #a78bfa;

      /* ── Text ── */
      --text-1: #edf2f8;
      --text-2: #8fa3bf;
      --text-3: #4d6278;
      --text-4: #2d3f52;

      /* ── Typography ── */
      --font-display: 'Cormorant Garamond', Georgia, serif;
      --font-body:    'Sora', system-ui, sans-serif;
      --font-mono:    'JetBrains Mono', monospace;

      /* ── Radius ── */
      --r-sm: 8px;  --r-md: 14px;  --r-lg: 20px;  --r-xl: 28px;

      /* ── Shadows & Transitions ── */
      --shadow-card:  0 2px 20px rgba(0,0,0,0.45);
      --shadow-modal: 0 8px 48px rgba(0,0,0,0.7);
      --ease: all 0.22s cubic-bezier(0.4,0,0.2,1);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    /* ─── Scrollbar (matches main.css) ─── */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: var(--bg-base); }
    ::-webkit-scrollbar-thumb { background: var(--bg-raised); border-radius: 3px; }
    ::-webkit-scrollbar-thumb:hover { background: var(--border-md); }

    body {
      font-family: var(--font-body);
      background: var(--bg-base);
      color: var(--text-1);
      min-height: 100vh;
      display: flex;
      overflow: hidden;
    }
    /* ─── Background glow texture (matches main.css body::before) ─── */
    body::before {
      content: '';
      position: fixed; inset: 0; z-index: 0; pointer-events: none;
      background-image:
        radial-gradient(ellipse 90% 70% at 75% 10%, rgba(0,212,170,0.04) 0%, transparent 55%),
        radial-gradient(ellipse 60% 80% at 5%  90%, rgba(96,165,250,0.03) 0%, transparent 55%);
    }

    /* ─── Left Panel ─── */
    .left-panel {
      flex: 1; display: flex; align-items: center; justify-content: center;
      flex-direction: column; padding: 3rem;
      background: var(--surface);
      border-right: 1px solid var(--border);
      position: relative; overflow: hidden; z-index: 1;
    }
    .left-panel::before {
      content: '';
      position: absolute; inset: 0;
      background:
        radial-gradient(ellipse 80% 60% at 30% 40%, rgba(0,212,170,0.07) 0%, transparent 60%),
        radial-gradient(ellipse 50% 70% at 80% 80%, rgba(96,165,250,0.04) 0%, transparent 50%);
    }
    .left-content { position: relative; z-index: 1; max-width: 460px; }

    .brand {
      display: flex; align-items: center; gap: 0.65rem;
      margin-bottom: 3rem;
    }
    .brand-bolt {
      width: 42px; height: 42px;
      background: var(--accent-dim);
      border: 1px solid rgba(0,212,170,0.3);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
    }
    .brand-name {
      font-family: var(--font-display);
      font-size: 1.5rem; font-weight: 500;
    }
    .brand-name em { color: var(--accent); font-style: normal; }

    .hero-copy h1 {
      font-family: var(--font-display);
      font-size: clamp(2.2rem, 3.5vw, 3.2rem);
      font-weight: 300; line-height: 1.15;
      margin-bottom: 1.25rem;
    }
    .hero-copy h1 span { color: var(--accent); }
    .hero-copy p {
      color: var(--text-2); font-size: 0.95rem;
      line-height: 1.75; margin-bottom: 2.5rem;
    }

    .stat-row {
      display: grid; grid-template-columns: repeat(3, 1fr);
      gap: 1rem; margin-bottom: 2rem;
    }
    .stat-box {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 12px; padding: 1rem 0.75rem; text-align: center;
    }
    .stat-box .num {
      font-family: var(--font-mono); font-size: 1.5rem;
      color: var(--accent); display: block; margin-bottom: 0.2rem;
    }
    .stat-box .lbl { font-size: 0.7rem; color: var(--text-3); text-transform: uppercase; letter-spacing: 0.06em; }

    /* Dots decoration */
    .dots {
      display: grid; grid-template-columns: repeat(8,12px);
      gap: 10px; margin-top: 2.5rem; opacity: 0.15;
    }
    .dots span {
      width: 4px; height: 4px; border-radius: 50%;
      background: var(--accent);
    }

    /* ─── Right Panel (Form) ─── */
    .right-panel {
      width: 480px; display: flex; align-items: center;
      justify-content: center; padding: 2rem;
      position: relative; z-index: 1;
    }
    .form-card {
      width: 100%; max-width: 400px;
    }

    .tab-switcher {
      display: flex; gap: 0; margin-bottom: 2rem;
      background: var(--surface);
      border: 1px solid var(--border-md);
      border-radius: 10px; padding: 4px; overflow: hidden;
    }
    .tab-btn {
      flex: 1; padding: 0.6rem;
      background: none; border: none;
      color: var(--text-2); font-family: var(--font-body);
      font-size: 0.85rem; font-weight: 500;
      cursor: pointer; border-radius: 7px;
      transition: all 0.2s;
    }
    .tab-btn.active {
      background: var(--accent); color: var(--bg);
      font-weight: 600;
    }

    .form-title {
      font-family: var(--font-display); font-size: 1.75rem;
      font-weight: 400; margin-bottom: 0.4rem;
    }
    .form-subtitle { color: var(--text-2); font-size: 0.875rem; margin-bottom: 1.75rem; }

    .form-group { margin-bottom: 1.1rem; }
    .form-label {
      display: block; font-size: 0.72rem; font-weight: 600;
      text-transform: uppercase; letter-spacing: 0.07em;
      color: var(--text-2); margin-bottom: 0.4rem;
    }
    .input-wrap { position: relative; }
    .input-icon {
      position: absolute; left: 0.9rem; top: 50%; transform: translateY(-50%);
      color: var(--text-3); font-size: 0.95rem; pointer-events: none;
    }
    .form-input {
      width: 100%; background: var(--surface);
      border: 1px solid var(--border-md);
      color: var(--text-1); padding: 0.72rem 1rem 0.72rem 2.5rem;
      border-radius: 9px; font-family: var(--font-body);
      font-size: 0.875rem; outline: none; transition: all 0.2s;
    }
    .form-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(0,212,170,0.1); }
    .form-input::placeholder { color: var(--text-3); }
    .form-input.no-icon { padding-left: 1rem; }

    .eye-toggle {
      position: absolute; right: 0.9rem; top: 50%; transform: translateY(-50%);
      background: none; border: none; color: var(--text-3);
      cursor: pointer; font-size: 0.9rem; transition: color 0.2s;
    }
    .eye-toggle:hover { color: var(--text-1); }

    .form-options {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 1.5rem; font-size: 0.8rem;
    }
    .checkbox-label {
      display: flex; align-items: center; gap: 0.5rem;
      color: var(--text-2); cursor: pointer;
    }
    .checkbox-label input { accent-color: var(--accent); width: 14px; height: 14px; }
    .forgot-link { color: var(--accent); font-size: 0.8rem; }
    .forgot-link:hover { text-decoration: underline; }

    .btn-submit {
      width: 100%; padding: 0.85rem;
      background: var(--accent); color: var(--bg);
      border: none; border-radius: 10px;
      font-family: var(--font-body); font-size: 0.9rem; font-weight: 600;
      cursor: pointer; transition: all 0.22s;
      display: flex; align-items: center; justify-content: center; gap: 0.5rem;
    }
    .btn-submit:hover { background: #00b894; transform: translateY(-1px); box-shadow: var(--accent-glow); }
    .btn-submit:active { transform: translateY(0); }
    .btn-submit[disabled] { opacity: 0.6; pointer-events: none; }

    .divider-text {
      text-align: center; color: var(--text-3); font-size: 0.78rem;
      margin: 1.25rem 0; position: relative;
    }
    .divider-text::before, .divider-text::after {
      content: ''; position: absolute; top: 50%;
      width: calc(50% - 24px); height: 1px;
      background: var(--border);
    }
    .divider-text::before { left: 0; }
    .divider-text::after  { right: 0; }

    .demo-box {
      background: rgba(0,212,170,0.06);
      border: 1px solid rgba(0,212,170,0.2);
      border-radius: 9px; padding: 0.85rem 1rem;
      font-size: 0.8rem; color: var(--text-2);
      margin-top: 1rem;
    }
    .demo-box strong { color: var(--accent); }
    .demo-box a { color: var(--accent); cursor: pointer; }
    .demo-box a:hover { text-decoration: underline; }

    .alert-msg {
      padding: 0.7rem 0.9rem; border-radius: 8px;
      font-size: 0.82rem; margin-bottom: 1rem;
      display: none;
    }
    .alert-error   { background: rgba(248,114,114,0.1); border:1px solid rgba(248,114,114,0.25); color: var(--red); display: flex; gap: 0.5rem; }
    .alert-success { background: rgba(0,212,170,0.1);   border:1px solid rgba(0,212,170,0.25);   color: var(--accent); display: flex; gap: 0.5rem; }

    /* Spinner */
    .spinner {
      width: 16px; height: 16px; border: 2px solid rgba(7,12,20,0.3);
      border-top-color: var(--bg); border-radius: 50%;
      animation: spin 0.6s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    @media (max-width: 900px) {
      .left-panel { display: none; }
      .right-panel { width: 100%; }
    }
  </style>
</head>
<body>

<!-- ─── Left Panel ─────────────────────────────────────── -->
<div class="left-panel">
  <div class="left-content">
    <div class="brand">
      <div class="brand-bolt">⚡</div>
      <div class="brand-name">SmartPower<em>Web</em></div>
    </div>
    <div class="hero-copy">
      <h1>Intelligent<br>Energy<br><span>Management</span></h1>
      <p>Monitor consumption in real-time, receive AI-powered saving recommendations, and track your journey to a sustainable future — all from one unified platform.</p>
    </div>
    <div class="stat-row">
      <div class="stat-box"><span class="num" id="s1">0</span><span class="lbl">Users</span></div>
      <div class="stat-box"><span class="num" id="s2">0%</span><span class="lbl">Avg. Saving</span></div>
      <div class="stat-box"><span class="num" id="s3">0</span><span class="lbl">kWh Saved</span></div>
    </div>
    <div class="dots">
      <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
      <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
      <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
    </div>
  </div>
</div>

<!-- ─── Right Panel (Form) ─────────────────────────────── -->
<div class="right-panel">
  <div class="form-card">

    <div class="tab-switcher">
      <button class="tab-btn active" id="tabLogin" onclick="showTab('login')">Sign In</button>
      <button class="tab-btn" id="tabReg" onclick="showTab('register')">Create Account</button>
    </div>

    <!-- LOGIN FORM -->
    <div id="loginSection">
      <h2 class="form-title">Welcome back</h2>
      <p class="form-subtitle">Sign in to your SmartPower account</p>

      <div class="alert-msg alert-error" id="loginError"></div>
      <div class="alert-msg alert-success" id="loginSuccess"></div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="input-wrap">
          <span class="input-icon">✉</span>
          <input type="email" class="form-input" id="loginEmail" placeholder="you@example.com" autocomplete="email">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <span class="input-icon">🔒</span>
          <input type="password" class="form-input" id="loginPwd" placeholder="••••••••" autocomplete="current-password">
          <button class="eye-toggle" onclick="togglePwd('loginPwd',this)" type="button">👁</button>
        </div>
      </div>
      <div class="form-options">
        <label class="checkbox-label">
          <input type="checkbox" id="rememberMe"> Remember me for 30 days
        </label>
        <a href="#" class="forgot-link">Forgot password?</a>
      </div>
      <button class="btn-submit" id="loginBtn" onclick="doLogin()">
        Sign In →
      </button>
      <div class="demo-box">
        <strong>Demo Accounts:</strong><br>
        Admin: <a onclick="fillDemo('admin@smartpower.com','password123')">admin@smartpower.com</a><br>
        User: <a onclick="fillDemo('rahul@example.com','password123')">rahul@example.com</a><br>
        Password: <strong>password123</strong>
      </div>
    </div>

    <!-- REGISTER FORM -->
    <div id="registerSection" style="display:none">
      <h2 class="form-title">Create account</h2>
      <p class="form-subtitle">Join SmartPower Web and start saving energy</p>

      <div class="alert-msg alert-error" id="regError"></div>
      <div class="alert-msg alert-success" id="regSuccess"></div>

      <div class="form-group">
        <label class="form-label">Full Name</label>
        <div class="input-wrap">
          <span class="input-icon">👤</span>
          <input type="text" class="form-input" id="regName" placeholder="Your full name">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="input-wrap">
          <span class="input-icon">✉</span>
          <input type="email" class="form-input" id="regEmail" placeholder="you@example.com">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Phone (optional)</label>
        <div class="input-wrap">
          <span class="input-icon">📱</span>
          <input type="tel" class="form-input" id="regPhone" placeholder="+91 98765 43210">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <span class="input-icon">🔒</span>
          <input type="password" class="form-input" id="regPwd" placeholder="Minimum 8 characters">
          <button class="eye-toggle" onclick="togglePwd('regPwd',this)" type="button">👁</button>
        </div>
      </div>
      <button class="btn-submit" id="regBtn" onclick="doRegister()">
        Create Account →
      </button>
    </div>

  </div>
</div>

<script>
// Animate counters
const targets = [{ id:'s1', val:2400, suffix:'' },{ id:'s2', val:28, suffix:'%' },{ id:'s3', val:180000, suffix:'' }];
targets.forEach(t => {
  let start = performance.now();
  const dur = 2000;
  function step(now) {
    const p = Math.min((now-start)/dur, 1);
    const e = 1 - Math.pow(1-p, 3);
    const v = Math.round(t.val * e);
    document.getElementById(t.id).textContent = v.toLocaleString('en-IN') + t.suffix;
    if (p < 1) requestAnimationFrame(step);
  }
  requestAnimationFrame(step);
});

function showTab(tab) {
  document.getElementById('loginSection').style.display   = tab==='login' ? 'block' : 'none';
  document.getElementById('registerSection').style.display= tab==='register' ? 'block' : 'none';
  document.getElementById('tabLogin').classList.toggle('active', tab==='login');
  document.getElementById('tabReg').classList.toggle('active', tab==='register');
}

function togglePwd(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.textContent = inp.type === 'password' ? '👁' : '🙈';
}

function fillDemo(email, pwd) {
  document.getElementById('loginEmail').value = email;
  document.getElementById('loginPwd').value   = pwd;
}

function showMsg(id, msg, type='error') {
  const el = document.getElementById(id);
  el.className = `alert-msg alert-${type}`;
  el.innerHTML = (type==='error' ? '⚠ ' : '✓ ') + msg;
  el.style.display = 'flex';
  setTimeout(() => el.style.display='none', 5000);
}

function setLoading(btnId, loading) {
  const btn = document.getElementById(btnId);
  if (loading) { btn.innerHTML = '<div class="spinner"></div> Please wait...'; btn.disabled = true; }
  else { btn.innerHTML = btnId==='loginBtn' ? 'Sign In →' : 'Create Account →'; btn.disabled = false; }
}

async function doLogin() {
  const email    = document.getElementById('loginEmail').value.trim();
  const password = document.getElementById('loginPwd').value;
  const remember = document.getElementById('rememberMe').checked;

  if (!email || !password) { showMsg('loginError','Please enter email and password.'); return; }

  setLoading('loginBtn', true);
  try {
    const res  = await fetch('api/auth.php?action=login', {
      method:'POST', headers:{'Content-Type':'application/json'},
      credentials:'include',
      body: JSON.stringify({email, password, remember})
    });
    const data = await res.json();
    if (data.success) {
      showMsg('loginSuccess','Login successful! Redirecting…','success');
      setTimeout(() => window.location.href = './pages/dashboard.php', 800);
    } else {
      showMsg('loginError', data.error || 'Login failed.');
      setLoading('loginBtn', false);
    }
  } catch(e) {
    // DEMO fallback (no backend)
    if (email && password) {
      showMsg('loginSuccess','Demo mode — redirecting to dashboard…','success');
      setTimeout(() => window.location.href = './pages/dashboard.php', 800);
    } else {
      showMsg('loginError','Server unavailable. Check your connection.');
      setLoading('loginBtn', false);
    }
  }
}

async function doRegister() {
  const name     = document.getElementById('regName').value.trim();
  const email    = document.getElementById('regEmail').value.trim();
  const phone    = document.getElementById('regPhone').value.trim();
  const password = document.getElementById('regPwd').value;

  if (!name || !email || !password) { showMsg('regError','Name, email, and password are required.'); return; }
  if (password.length < 8)          { showMsg('regError','Password must be at least 8 characters.'); return; }

  setLoading('regBtn', true);
  try {
    const res  = await fetch('api/auth.php?action=register', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({name, email, phone, password})
    });
    const data = await res.json();
    if (data.success) {
      showMsg('regSuccess', data.message || 'Account created! Please sign in.', 'success');
      setTimeout(() => showTab('login'), 2000);
    } else {
      showMsg('regError', data.error || 'Registration failed.');
    }
  } catch(e) {
    showMsg('regError','Server unavailable. Please check your PHP backend.');
  }
  setLoading('regBtn', false);
}

// Enter key
document.addEventListener('keydown', e => {
  if (e.key === 'Enter') {
    const loginVisible = document.getElementById('loginSection').style.display !== 'none';
    if (loginVisible) doLogin(); else doRegister();
  }
});
</script>

</body>
</html>
