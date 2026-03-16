<?php
// ============================================================
// api/data.php — Alerts · Suggestions · Community · Articles
// ============================================================
require_once '../includes/config.php';
corsHeaders();

$user   = currentUser();
if (!$user) jsonError('Not authenticated.', 401);

$db     = DB::get();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {

case 'alerts':
    $alerts = $db->q(
        "SELECT * FROM alerts WHERE user_id = ? ORDER BY created_at DESC LIMIT 20",
        [$user['id']], 'i'
    );
    $unread = count(array_filter($alerts, fn($a) => !$a['is_read']));
    json(['alerts' => $alerts, 'unread' => $unread]);
    break;

case 'mark_alert_read':
    $body = requestBody();
    $id   = (int)($body['id'] ?? 0);
    $db->q("UPDATE alerts SET is_read = 1 WHERE id = ? AND user_id = ?", [$id, $user['id']], 'ii');
    jsonOk();
    break;

case 'mark_all_read':
    $db->q("UPDATE alerts SET is_read = 1 WHERE user_id = ?", [$user['id']], 'i');
    jsonOk();
    break;

case 'suggestions':
    $suggestions = $db->q(
        "SELECT * FROM suggestions WHERE user_id = ? AND is_dismissed = 0 ORDER BY priority DESC, created_at DESC",
        [$user['id']], 'i'
    );
    json($suggestions);
    break;

case 'dismiss_suggestion':
    $body = requestBody();
    $id   = (int)($body['id'] ?? 0);
    $db->q("UPDATE suggestions SET is_dismissed = 1 WHERE id = ? AND user_id = ?", [$id, $user['id']], 'ii');
    jsonOk();
    break;

case 'leaderboard':
    $data = $db->q("SELECT name, eco_score FROM users WHERE is_active=1 ORDER BY eco_score DESC LIMIT 10");
    json($data);
    break;

case 'challenges':
    $data = $db->q(
        "SELECT *, DATEDIFF(end_date, CURDATE()) as days_left FROM challenges WHERE is_active=1 AND end_date >= CURDATE() ORDER BY reward_pts DESC"
    );
    json($data);
    break;

case 'articles':
    $cat  = $_GET['category'] ?? '';
    if ($cat) {
        $data = $db->q(
            "SELECT id,title,excerpt,category,views,created_at FROM articles WHERE category=? AND is_published=1 ORDER BY views DESC",
            [$cat], 's'
        );
    } else {
        $data = $db->q("SELECT id,title,excerpt,category,views,created_at FROM articles WHERE is_published=1 ORDER BY views DESC LIMIT 12");
    }
    json($data);
    break;

case 'article':
    $id  = (int)($_GET['id'] ?? 0);
    $art = $db->row("SELECT * FROM articles WHERE id = ? AND is_published = 1", [$id], 'i');
    if (!$art) jsonError('Article not found.', 404);
    $db->q("UPDATE articles SET views = views + 1 WHERE id = ?", [$id], 'i');
    json($art);
    break;

case 'contact':
    if ($method !== 'POST') jsonError('POST required.');
    $body    = requestBody();
    $name    = trim($body['name']    ?? '');
    $email   = trim($body['email']   ?? '');
    $subject = trim($body['subject'] ?? '');
    $message = trim($body['message'] ?? '');
    if (!$name || !$email || !$message) jsonError('All fields required.');
    // In production: send email via PHP mail() or SMTP
    // For now, just log as an alert to admin
    $db->q(
        "INSERT INTO alerts (user_id, type, title, message) VALUES (1, 'maintenance', ?, ?)",
        ["Contact from $name ($email): $subject", $message], 'ss'
    );
    jsonOk(['message' => 'Your message has been sent. We will reply within 24 hours.']);
    break;

default:
    jsonError('Invalid action.', 404);
}
