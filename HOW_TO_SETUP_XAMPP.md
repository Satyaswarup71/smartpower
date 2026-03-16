# ⚡ SmartPower Web 2.0 — XAMPP Setup Guide

---

## ✅ STEP 1 — Copy Project to XAMPP

1. Copy the entire `smartpower2` folder to:
   - **Windows:** `C:\xampp\htdocs\smartpower2\`
   - **Mac/Linux:** `/opt/lampp/htdocs/smartpower2/`

---

## ✅ STEP 2 — Start XAMPP

1. Open the **XAMPP Control Panel**
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**

Both should show green "Running" status.

---

## ✅ STEP 3 — Create the Database

1. Open your browser → go to: **http://localhost/phpmyadmin**
2. Click **"New"** in the left sidebar
3. Type database name: `smartpower2_db`
4. Click **Create**
5. Click the **Import** tab (top menu)
6. Click **"Choose File"** → select `smartpower2/database.sql`
7. Click **Go** at the bottom

You should see a success message. ✅

---

## ✅ STEP 4 — Configure Database Connection

Open this file in a text editor:
```
smartpower2/includes/config.php
```

Edit these lines:
```php
define('DB_HOST', 'localhost');      // Keep as localhost
define('DB_USER', 'root');           // Default XAMPP username
define('DB_PASS', '');               // Default XAMPP password (empty)
define('DB_NAME', 'smartpower2_db'); // Must match what you created in Step 3
```

> **Note:** XAMPP's default MySQL user is `root` with NO password.
> If you set a password via phpMyAdmin, enter it in `DB_PASS`.

---

## ✅ STEP 5 — Open the App

Go to: **http://localhost/smartpower2/**

You will be redirected to the login page.

---

## 🔑 Default Login Accounts

| Role  | Email                   | Password    |
|-------|-------------------------|-------------|
| Admin | admin@smartpower.com    | password123 |
| User  | rahul@example.com       | password123 |

---

## 📁 Final Folder Structure

```
C:\xampp\htdocs\smartpower2\
│
├── index.php              ← Auto-redirects to login or dashboard
├── login.php              ← Login + Register page
├── database.sql           ← MySQL schema (import once)
├── HOW_TO_SETUP_XAMPP.md  ← This file
│
├── pages/
│   ├── dashboard.php      ← Main user dashboard
│   ├── analytics.php      ← Charts & reports
│   ├── alerts.php         ← Notifications
│   ├── learn.php          ← Energy awareness hub
│   ├── community.php      ← Leaderboard
│   └── contact.php        ← Support
│
├── admin/
│   └── dashboard.php      ← Admin panel (admin role only)
│
├── api/
│   ├── auth.php           ← Login / Register / Logout
│   ├── dashboard.php      ← Live data API
│   ├── data.php           ← Alerts, suggestions, community
│   └── admin.php          ← Admin CRUD API
│
├── includes/
│   └── config.php         ← ⚙️ DB config — EDIT THIS
│
└── assets/
    ├── css/main.css
    └── js/shared.js
```

---

## 🐞 Troubleshooting

| Problem | Solution |
|---------|----------|
| Blank page | Check Apache is running in XAMPP |
| "DB connection failed" | Verify DB name/user/pass in `config.php` |
| Login doesn't work | Make sure you imported `database.sql` |
| 404 error | Check folder is named `smartpower2` exactly |
| Port conflict | Change Apache port in XAMPP settings (default 80) |

---

## 🔒 How PHP Session Auth Works

- When you log in via `login.php`, the API (`api/auth.php`) creates a **PHP session**
- Every protected page (`pages/*.php`, `admin/*.php`) checks `$_SESSION['user']`
- If not logged in → redirected back to `login.php`
- Admin pages also check `$_SESSION['user']['role'] === 'admin'`

---

*SmartPower Web 2.0 · PHP + MySQL + XAMPP Ready*
