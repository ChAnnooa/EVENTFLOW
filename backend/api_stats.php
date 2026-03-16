<?php
// backend/api_stats.php
// Lightweight JSON endpoint for real-time dashboard polling.

require_once __DIR__ . '/config.php';

// Only allow logged-in admins
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/dashboard_stats.php';
require_once __DIR__ . '/events.php';

// Force an auto-archive on the database right before pulling stats in real-time 
auto_archive_past_events();

header('Content-Type: application/json');
header('Cache-Control: no-store');

echo json_encode(get_admin_kpis());
