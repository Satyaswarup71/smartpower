<?php
// ============================================================
// api/admin.php — Admin: Settings · Users · Suggestions
// ============================================================
require_once '../includes/config.php';
corsHeaders();

$user = requireAdmin();
$db   = DB::get();
$act  = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($act) {

// ── Site Settings ────────────────────────────────────────
case 'get_settings':
    $rows = $db->q("SELECT * FROM site_settings ORDER BY group_name, id");
    json($rows);
    break;

case 'save_setting':
    if ($method !== 'POST') jsonError('POST required.');
    $body = requestBody();
    $key  = trim($body['key'] ?? '');
    $val  = trim($body['value'] ?? '');
    if (!$key) jsonError('Setting key required.');
    $db->q("UPDATE site_settings SET setting_val = ? WHERE setting_key = ?", [$val, $key], 'ss');
    jsonOk(['message' => 'Setting saved.']);
    break;

// ── Users ─────────────────────────────────────────────────
case 'users':
    $users = $db->q(
        "SELECT id,name,email,phone,role,eco_score,is_active,last_login,created_at FROM users ORDER BY id DESC"
    );
    json($users);
    break;

case 'toggle_user':
    if ($method !== 'POST') jsonError('POST required.');
    $body = requestBody();
    $id   = (int)($body['id'] ?? 0);
    if ($id === $user['id']) jsonError('Cannot deactivate yourself.');
    $db->q("UPDATE users SET is_active = NOT is_active WHERE id = ?", [$id], 'i');
    jsonOk();
    break;

case 'delete_user':
    if ($method !== 'POST') jsonError('POST required.');
    $body = requestBody();
    $id   = (int)($body['id'] ?? 0);
    if ($id === $user['id']) jsonError('Cannot delete yourself.');
    $db->q("DELETE FROM users WHERE id = ?", [$id], 'i');
    jsonOk();
    break;

// ── Suggestions Management ───────────────────────────────
case 'all_suggestions':
    $rows = $db->q(
        "SELECT s.*, u.name as user_name FROM suggestions s JOIN users u ON u.id=s.user_id ORDER BY s.created_at DESC"
    );
    json($rows);
    break;

case 'add_suggestion':
    if ($method !== 'POST') jsonError('POST required.');
    $body   = requestBody();
    $uid    = (int)($body['user_id']  ?? 0);
    $bid    = !empty($body['building_id']) ? (int)$body['building_id'] : null;
    $type   = $body['type']     ?? 'saving';
    $title  = trim($body['title']   ?? '');
    $msg    = trim($body['message'] ?? '');
    $saving = (float)($body['saving_amount'] ?? 0);
    $prio   = $body['priority'] ?? 'medium';
    if (!$uid || !$title || !$msg) jsonError('user_id, title and message are required.');
    $res = $db->q(
        "INSERT INTO suggestions (user_id, building_id, type, title, message, saving_amount, priority) VALUES (?,?,?,?,?,?,?)",
        [$uid, $bid, $type, $title, $msg, $saving, $prio], 'iisssds'
    );
    jsonOk(['id' => $res['insert_id']]);
    break;

case 'edit_suggestion':
    if ($method !== 'POST') jsonError('POST required.');
    $body  = requestBody();
    $id    = (int)($body['id']    ?? 0);
    $title = trim($body['title']  ?? '');
    $msg   = trim($body['message']?? '');
    $saving= (float)($body['saving_amount'] ?? 0);
    $prio  = $body['priority'] ?? 'medium';
    $type  = $body['type']     ?? 'saving';
    $db->q(
        "UPDATE suggestions SET type=?,title=?,message=?,saving_amount=?,priority=? WHERE id=?",
        [$type, $title, $msg, $saving, $prio, $id], 'sssdsi'
    );
    jsonOk();
    break;

case 'delete_suggestion':
    if ($method !== 'POST') jsonError('POST required.');
    $id = (int)(requestBody()['id'] ?? 0);
    $db->q("DELETE FROM suggestions WHERE id = ?", [$id], 'i');
    jsonOk();
    break;

// ── Alerts Management ────────────────────────────────────
case 'all_alerts':
    $rows = $db->q(
        "SELECT a.*, u.name as user_name FROM alerts a JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC LIMIT 50"
    );
    json($rows);
    break;

case 'add_alert':
    if ($method !== 'POST') jsonError('POST required.');
    $body = requestBody();
    $uid  = (int)($body['user_id'] ?? 0);
    $type = $body['type']    ?? 'maintenance';
    $title= trim($body['title']   ?? '');
    $msg  = trim($body['message'] ?? '');
    if (!$uid || !$title || !$msg) jsonError('Fields required.');
    $res = $db->q(
        "INSERT INTO alerts (user_id, type, title, message) VALUES (?,?,?,?)",
        [$uid, $type, $title, $msg], 'isss'
    );
    jsonOk(['id' => $res['insert_id']]);
    break;

// ── Stats ─────────────────────────────────────────────────
case 'stats':
    $stats = [
        'total_users'    => $db->row("SELECT COUNT(*) as n FROM users WHERE role='user'")['n'],
        'active_users'   => $db->row("SELECT COUNT(*) as n FROM users WHERE is_active=1 AND role='user'")['n'],
        'total_buildings'=> $db->row("SELECT COUNT(*) as n FROM buildings")['n'],
        'unread_alerts'  => $db->row("SELECT COUNT(*) as n FROM alerts WHERE is_read=0")['n'],
        'total_suggestions' => $db->row("SELECT COUNT(*) as n FROM suggestions WHERE is_dismissed=0")['n'],
        'articles'       => $db->row("SELECT COUNT(*) as n FROM articles WHERE is_published=1")['n'],
    ];
    json($stats);
    break;

default:
    jsonError('Invalid action.', 404);
}
