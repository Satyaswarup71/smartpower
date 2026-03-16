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
  <title>Contact — SmartPower Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    .contact-grid { display:grid; grid-template-columns:1fr 380px; gap:1.5rem; }
    .info-card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--r-lg); padding:1.5rem; margin-bottom:1rem; }
    .info-icon { font-size:1.5rem; margin-bottom:0.6rem; }
    .info-card h4 { font-size:0.9rem; font-weight:600; margin-bottom:0.3rem; }
    .info-card p  { font-size:0.84rem; color:var(--text-2); }
    .info-card small { font-size:0.75rem; color:var(--text-3); }
    .faq-item { padding:0.85rem 0; border-bottom:1px solid var(--border); cursor:pointer; }
    .faq-item:last-child { border-bottom:none; }
    .faq-q { font-size:0.875rem; color:var(--text-2); display:flex; justify-content:space-between; align-items:center; }
    .faq-q::after { content:'＋'; color:var(--accent); }
    .faq-item.open .faq-q::after { content:'－'; }
    .faq-a { font-size:0.82rem; color:var(--accent); line-height:1.6; margin-top:0.5rem; display:none; }
    .faq-item.open .faq-a { display:block; }
    @media(max-width:800px){ .contact-grid{ grid-template-columns:1fr; } }
  </style>
</head>
<body data-page="contact">
<nav class="navbar" id="navbar"></nav>
<div class="app-layout">
  <aside class="sidebar" id="sidebar"></aside>
  <main class="main-content">
    <div class="page-head">
      <div class="page-head-left">
        <h1>Contact <em>&amp; Support</em></h1>
        <p>We're here to help you save energy and get the most from SmartPower</p>
      </div>
    </div>

    <div class="contact-grid">
      <!-- Form -->
      <div class="card">
        <div class="card-title" style="margin-bottom:1.5rem"><span class="icon">✉</span> Send a Message</div>
        <div id="contactAlert"></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Your Name</label><input type="text" class="form-input" id="cName" placeholder="Rahul Sharma"></div>
          <div class="form-group"><label class="form-label">Email Address</label><input type="email" class="form-input" id="cEmail" placeholder="you@example.com"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Subject</label>
          <select class="form-input" id="cSubject">
            <option>Technical Support</option>
            <option>Feature Request</option>
            <option>Billing Issue</option>
            <option>General Inquiry</option>
            <option>IoT Device Setup</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Message</label>
          <textarea class="form-input" id="cMessage" rows="5" placeholder="Describe your query in detail…"></textarea>
        </div>
        <button class="btn btn-primary btn-lg" onclick="sendContact()">Send Message →</button>
      </div>

      <!-- Info panel -->
      <div>
        <div class="info-card">
          <div class="info-icon">📧</div>
          <h4>Email Support</h4>
          <p>support@smartpowerweb.in</p>
          <small>Reply within 24 hours</small>
        </div>
        <div class="info-card">
          <div class="info-icon">📱</div>
          <h4>Phone Support</h4>
          <p>+91 98765 43210</p>
          <small>Mon–Sat, 9 AM – 6 PM IST</small>
        </div>
        <div class="info-card">
          <div class="info-icon">📍</div>
          <h4>Office</h4>
          <p>Tech Park, Sector 62<br>Noida, UP — 201309</p>
        </div>
        <div class="card">
          <div class="card-title" style="margin-bottom:1rem"><span class="icon">❓</span> FAQ</div>
          <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">How do I connect my smart meter?</div>
            <div class="faq-a">Go to Dashboard → Settings → Add Device, enter your device ID, and follow the IoT setup wizard to connect via MQTT.</div>
          </div>
          <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">Is my energy data private and secure?</div>
            <div class="faq-a">Yes. All data is encrypted in transit (HTTPS) and at rest. We never share your data without explicit consent.</div>
          </div>
          <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">What energy rate is used for cost calculation?</div>
            <div class="faq-a">We use ₹8.50/kWh (India average). Administrators can customise this in the Admin Panel → Settings.</div>
          </div>
          <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">How are AI suggestions generated?</div>
            <div class="faq-a">Suggestions are generated by analysing your historical usage patterns and comparing against energy-efficient benchmarks for each appliance type.</div>
          </div>
          <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">Can I add multiple buildings?</div>
            <div class="faq-a">Yes. You can add multiple buildings (home, office, industrial) from Dashboard → Buildings. Each has its own appliance list and monitoring.</div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/shared.js"></script>
<script>
function toggleFaq(el) { el.classList.toggle('open'); }

async function sendContact() {
  const name    = document.getElementById('cName').value.trim();
  const email   = document.getElementById('cEmail').value.trim();
  const subject = document.getElementById('cSubject').value;
  const message = document.getElementById('cMessage').value.trim();

  if (!name||!email||!message) {
    document.getElementById('contactAlert').innerHTML = '<div class="alert alert-error">⚠ Please fill all required fields.</div>';
    return;
  }

  try {
    const res = await apiPost('data.php?action=contact',{name,email,subject,message});
    if (res?.success) {
      document.getElementById('contactAlert').innerHTML = '<div class="alert alert-success">✓ Message sent! We will reply within 24 hours.</div>';
      document.getElementById('cName').value=''; document.getElementById('cEmail').value='';
      document.getElementById('cMessage').value='';
    } else {
      document.getElementById('contactAlert').innerHTML = `<div class="alert alert-error">⚠ ${res?.error||'Failed to send.'}</div>`;
    }
  } catch(e) {
    // Demo fallback
    document.getElementById('contactAlert').innerHTML = '<div class="alert alert-success">✓ Message sent! (Demo mode — PHP backend not connected.)</div>';
    document.getElementById('cName').value=''; document.getElementById('cEmail').value='';
    document.getElementById('cMessage').value='';
  }
  setTimeout(()=>document.getElementById('contactAlert').innerHTML='',5000);
}

(async()=>{ await initPage(); })();
</script>
</body>
</html>
