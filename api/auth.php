<?php
// ============================================================
// api/auth.php — Login · Register · Logout · Session
// ============================================================
require_once '../includes/config.php';
corsHeaders();

$db     = DB::get();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── POST /api/auth.php?action=login ──────────────────────
if ($method === 'POST' && $action === 'login') {
    $body     = requestBody();
    $email    = trim($body['email']    ?? '');
    $password = trim($body['password'] ?? '');
    $remember = !empty($body['remember']);

    if (!$email || !$password)      jsonError('Email and password are required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Invalid email address.');

    $user = $db->row("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email], 's');
    if (!$user || !password_verify($password, $user['password'])) {
        jsonError('Invalid email or password.', 401);
    }

    // Update last_login
    $db->q("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']], 'i');

    // Start PHP session
    startSession();
    $_SESSION['user'] = [
        'id'        => $user['id'],
        'name'      => $user['name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
        'eco_score' => $user['eco_score'],
        'avatar'    => $user['avatar'],
    ];

    // Remember-me cookie + DB token
    if ($remember) {
        $token     = bin2hex(random_bytes(48));
        $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME * 30);
        $db->q(
            "INSERT INTO user_sessions (user_id, token, ip_address, user_agent, expires_at) VALUES (?,?,?,?,?)",
            [$user['id'], $token, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $expiresAt],
            'issss'
        );
        setcookie('sp_token', $token, time() + SESSION_LIFETIME * 30, '/', '', false, true);
    }

    jsonOk([
        'user' => $_SESSION['user'],
        'redirect' => $user['role'] === 'admin' ? '../admin/dashboard.php' : '../pages/dashboard.php'
    ]);
}

// ── POST /api/auth.php?action=register ───────────────────
if ($method === 'POST' && $action === 'register') {
    $body     = requestBody();
    $name     = trim($body['name']     ?? '');
    $email    = trim($body['email']    ?? '');
    $password = trim($body['password'] ?? '');
    $phone    = trim($body['phone']    ?? '');

    if (!$name)                               jsonError('Name is required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Invalid email address.');
    if (strlen($password) < 8)                jsonError('Password must be at least 8 characters.');

    $existing = $db->row("SELECT id FROM users WHERE email = ?", [$email], 's');
    if ($existing) jsonError('This email is already registered.', 409);

    $hash   = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $result = $db->q(
        "INSERT INTO users (name, email, password, phone) VALUES (?,?,?,?)",
        [$name, $email, $hash, $phone], 'ssss'
    );

    if (!isset($result['insert_id'])) jsonError('Registration failed. Please try again.', 500);

    $uid = $result['insert_id'];
    // Create default building
    $db->q(
        "INSERT INTO buildings (user_id, name, type, city) VALUES (?, 'My Home', 'home', 'India')",
        [$uid], 'i'
    );
    // Default welcome suggestion
    $db->q(
        "INSERT INTO suggestions (user_id, type, title, message, priority) VALUES (?,?,?,?,?)",
        [$uid, 'saving', 'Welcome to SmartPower!',
         'Start by adding your appliances in the Dashboard to get personalised energy saving recommendations.', 'low'],
        'issss'
    );

    jsonOk(['message' => 'Account created successfully. Please sign in.']);
}

// ── GET /api/auth.php?action=logout ──────────────────────
if ($action === 'logout') {
    logout();
    jsonOk(['message' => 'Logged out.']);
}

// ── GET /api/auth.php?action=me ──────────────────────────
if ($action === 'me') {
    $user = currentUser();
    if (!$user) jsonError('Not authenticated.', 401);
    jsonOk(['user' => $user]);
}

jsonError('Invalid action.', 404);
