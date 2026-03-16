<?php
// ============================================================
// SmartPower Web 2.0 — Core Configuration
// ============================================================

define('DB_HOST',    'localhost');
define('DB_USER',    'root');          // ← Change to your MySQL username
define('DB_PASS',    '');              // ← Change to your MySQL password
define('DB_NAME',    'smartpower2_db');
define('DB_CHARSET', 'utf8mb4');

define('APP_ROOT',   dirname(__DIR__));
define('SESSION_LIFETIME', 86400); // 24 hours

// ─── Database Singleton ───────────────────────────────────
class DB {
    private static ?DB $inst = null;
    private mysqli $conn;

    private function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            http_response_code(500);
            die(json_encode(['error' => 'DB connection failed: ' . $this->conn->connect_error]));
        }
        $this->conn->set_charset(DB_CHARSET);
    }

    public static function get(): DB {
        if (!self::$inst) self::$inst = new self();
        return self::$inst;
    }

    // Run query → returns array of rows or ['insert_id'=>…,'affected'=>…]
    public function q(string $sql, array $params = [], string $types = ''): array {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return ['db_error' => $this->conn->error];
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result !== false) {
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $rows;
        }
        $out = ['insert_id' => $stmt->insert_id, 'affected' => $stmt->affected_rows];
        $stmt->close();
        return $out;
    }

    public function row(string $sql, array $params = [], string $types = ''): ?array {
        $rows = $this->q($sql, $params, $types);
        return $rows[0] ?? null;
    }

    public function escape(string $val): string {
        return $this->conn->real_escape_string($val);
    }
}

// ─── Settings Helper ──────────────────────────────────────
function getSetting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $rows = DB::get()->q("SELECT setting_key, setting_val FROM site_settings");
        $cache = array_column($rows, 'setting_val', 'setting_key');
    }
    return $cache[$key] ?? $default;
}

// ─── Auth / Session ───────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime' => SESSION_LIFETIME, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function currentUser(): ?array {
    startSession();
    if (!empty($_SESSION['user'])) return $_SESSION['user'];
    // Check remember-me token cookie
    if (!empty($_COOKIE['sp_token'])) {
        $token = $_COOKIE['sp_token'];
        $db = DB::get();
        $sess = $db->row(
            "SELECT us.*, u.id as uid, u.name, u.email, u.role, u.eco_score, u.avatar
             FROM user_sessions us JOIN users u ON u.id = us.user_id
             WHERE us.token = ? AND us.expires_at > NOW() AND u.is_active = 1",
            [$token], 's'
        );
        if ($sess) {
            $_SESSION['user'] = ['id'=>$sess['uid'],'name'=>$sess['name'],'email'=>$sess['email'],'role'=>$sess['role'],'eco_score'=>$sess['eco_score'],'avatar'=>$sess['avatar']];
            return $_SESSION['user'];
        }
    }
    return null;
}

function requireLogin(string $redirect = '../login.php'): array {
    $user = currentUser();
    if (!$user) {
        header("Location: $redirect");
        exit;
    }
    return $user;
}

function requireAdmin(): array {
    $user = requireLogin('../login.php');
    if ($user['role'] !== 'admin') {
        header('Location: ../pages/dashboard.html');
        exit;
    }
    return $user;
}

function logout(): void {
    startSession();
    if (!empty($_COOKIE['sp_token'])) {
        DB::get()->q("DELETE FROM user_sessions WHERE token = ?", [$_COOKIE['sp_token']], 's');
        setcookie('sp_token', '', time()-3600, '/', '', false, true);
    }
    session_destroy();
}

// ─── Response Helpers ─────────────────────────────────────
function json(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError(string $msg, int $status = 400): never {
    json(['success' => false, 'error' => $msg], $status);
}

function jsonOk(mixed $data = []): never {
    json(array_merge(['success' => true], is_array($data) ? $data : ['data' => $data]));
}

function requestBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?: ($_POST ?: []);
}

// ─── CORS for API ─────────────────────────────────────────
function corsHeaders(): void {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
}
