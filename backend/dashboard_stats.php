<?php
// backend/dashboard_stats.php
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

function get_admin_kpis() {
    $conn = get_db_connection();
    $stats = [
        'total_events' => 0,
        'active_events' => 0,
        'pending_approvals' => 0,
        'total_participants' => 0,
        'ongoing_today' => 0,
        'past_events' => 0
    ];

    $today = date('Y-m-d');
    $now = date('H:i:s');

    // Total Events
    $result = $conn->query("SELECT COUNT(*) as count FROM events");
    if ($result) $stats['total_events'] = (int)$result->fetch_assoc()['count'];

    // Active Events (Approved and strictly hasn't passed)
    $result = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'approved' AND (date > '$today' OR (date = '$today' AND (event_finished_time IS NULL OR event_finished_time > '$now')))");
    if ($result) $stats['active_events'] = (int)$result->fetch_assoc()['count'];

    // Pending Approvals
    $result = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'pending'");
    if ($result) $stats['pending_approvals'] = (int)$result->fetch_assoc()['count'];

    // Total Registered Participants (Total RSVPs)
    $result = $conn->query("SELECT COUNT(*) as count FROM rsvps");
    if ($result) $stats['total_participants'] = (int)$result->fetch_assoc()['count'];

    // Ongoing Events Today (Happening today, not passed yet, approved)
    $result = $conn->query("SELECT COUNT(*) as count FROM events WHERE date = '$today' AND status = 'approved' AND (event_finished_time IS NULL OR event_finished_time > '$now')");
    if ($result) $stats['ongoing_today'] = (int)$result->fetch_assoc()['count'];

    // Past Events (Status is 'past', or time has passed)
    // Synchronized to perfectly match get_past_events() in events.php
    $result = $conn->query("SELECT COUNT(*) as count FROM events WHERE 
                status = 'past' 
                OR (
                    status = 'approved' 
                    AND (date < '$today' OR (date = '$today' AND event_finished_time IS NOT NULL AND event_finished_time <= '$now'))
                )");
    if ($result) $stats['past_events'] = (int)$result->fetch_assoc()['count'];

    $conn->close();
    return $stats;
}
?>
