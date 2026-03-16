<?php
// ============================================================
// api/dashboard.php — Live data, charts, appliances
// ============================================================
require_once '../includes/config.php';
corsHeaders();

$user = currentUser();
if (!$user) jsonError('Not authenticated.', 401);

$db         = DB::get();
$action     = $_GET['action'] ?? 'summary';
$buildingId = (int)($_GET['building_id'] ?? 1);

switch ($action) {

// ── Live Summary ─────────────────────────────────────────
case 'summary':
    $appliances = $db->q(
        "SELECT * FROM appliances WHERE building_id = ? ORDER BY wattage DESC",
        [$buildingId], 'i'
    );

    $liveWatts = 0;
    foreach ($appliances as $a) {
        if ($a['status'] === 'on')   $liveWatts += $a['wattage'];
        if ($a['status'] === 'idle') $liveWatts += $a['wattage'] * 0.08;
    }
    $liveWatts = round($liveWatts + rand(-60, 60));

    $rate       = (float)getSetting('energy_rate', '8.50');
    $cf         = (float)getSetting('carbon_factor', '0.82');
    $todayKwh   = round($liveWatts * 0.008 * rand(8, 14), 3); // simulated

    $suggestions = $db->q(
        "SELECT * FROM suggestions WHERE user_id = ? AND is_dismissed = 0 ORDER BY priority DESC, created_at DESC LIMIT 6",
        [$user['id']], 'i'
    );

    json([
        'live_watts'   => $liveWatts,
        'today_kwh'    => $todayKwh,
        'today_cost'   => round($todayKwh * $rate, 2),
        'peak_watts'   => round($liveWatts * 1.35),
        'carbon_kg'    => round($todayKwh * $cf, 3),
        'status_level' => $liveWatts > 3500 ? 'critical' : ($liveWatts > 2000 ? 'high' : ($liveWatts > 1200 ? 'moderate' : 'normal')),
        'appliances'   => $appliances,
        'suggestions'  => $suggestions,
        'welcome'      => getSetting('welcome_message', 'Welcome back!'),
    ]);
    break;

// ── 7-Day Chart ──────────────────────────────────────────
case 'chart_daily':
    $rate = (float)getSetting('energy_rate', '8.50');
    $data = $db->q(
        "SELECT DATE(reading_time) as date, ROUND(SUM(energy_kwh),3) as kwh
         FROM power_readings WHERE building_id = ? AND reading_time >= DATE_SUB(CURDATE(),INTERVAL 7 DAY)
         GROUP BY DATE(reading_time) ORDER BY date ASC",
        [$buildingId], 'i'
    );
    if (empty($data)) {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $kwh = round(8 + lcg_value() * 18, 2);
            $data[] = ['date' => date('Y-m-d', strtotime("-{$i} days")), 'kwh' => $kwh, 'cost' => round($kwh * $rate, 2)];
        }
    }
    json($data);
    break;

// ── Monthly Chart ────────────────────────────────────────
case 'chart_monthly':
    $data = $db->q(
        "SELECT DATE_FORMAT(reading_time,'%Y-%m') as month, ROUND(SUM(energy_kwh),2) as kwh
         FROM power_readings WHERE building_id = ?
         AND reading_time >= DATE_SUB(CURDATE(),INTERVAL 6 MONTH)
         GROUP BY month ORDER BY month ASC",
        [$buildingId], 'i'
    );
    if (empty($data)) {
        $months = ['Oct','Nov','Dec','Jan','Feb','Mar'];
        $data = array_map(fn($m) => ['month' => $m, 'kwh' => 150 + rand(0, 280)], $months);
    }
    json($data);
    break;

// ── Appliance Breakdown ──────────────────────────────────
case 'appliances':
    $data = $db->q(
        "SELECT name, wattage, status, category, room, star_rating FROM appliances WHERE building_id = ? ORDER BY wattage DESC",
        [$buildingId], 'i'
    );
    json($data);
    break;

default:
    jsonError('Invalid action.', 404);
}
