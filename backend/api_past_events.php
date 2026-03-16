<?php
// backend/api_past_events.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/events.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-store');

// Force auto-archive right before we count the past events
auto_archive_past_events();

// Re-use logic to get all past events
$events = get_past_events();

echo json_encode(['events' => $events]);
