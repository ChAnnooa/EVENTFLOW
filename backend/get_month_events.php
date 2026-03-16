<?php
// backend/get_month_events.php
header('Content-Type: application/json');
require_once 'config.php';

$monthYear = $_GET['monthYear'] ?? ''; // Format expected: "Mar 2026"

if (empty($monthYear)) {
    echo json_encode([]);
    exit();
}

$conn = get_db_connection();

// Convert "Mar 2026" to "2026-03" for logic
$date = DateTime::createFromFormat('M Y', $monthYear);
if (!$date) {
    echo json_encode([]);
    $conn->close();
    exit();
}

$start = $date->format('Y-m-01');
$end = $date->format('Y-m-t');

$sql = "SELECT id, title, date, image_url, location 
        FROM events 
        WHERE date BETWEEN '$start' AND '$end' 
        ORDER BY date ASC";

$result = $conn->query($sql);
$events = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

$conn->close();
echo json_encode($events);
?>
