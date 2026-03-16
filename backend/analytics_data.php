<?php
// backend/analytics_data.php
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

function get_analytics_summary() {
    $conn = get_db_connection();
    $data = [
        'events_per_month' => [
            'labels' => [],
            'counts' => []
        ],
        'registration_trend' => [
            'labels' => [],
            'counts' => []
        ],
        'most_attended' => [],
        'dept_distribution' => [
            'labels' => [],
            'counts' => []
        ]
    ];

    // Events per month (Last 6 Months)
    $sql = "SELECT DATE_FORMAT(date, '%b %Y') as month_year, COUNT(*) as count 
            FROM events 
            GROUP BY month_year 
            ORDER BY MIN(date) DESC 
            LIMIT 6";
    $result = $conn->query($sql);
    if ($result) {
        $temp = [];
        while ($row = $result->fetch_assoc()) {
            $temp[] = $row;
        }
        $temp = array_reverse($temp);
        foreach ($temp as $row) {
            $data['events_per_month']['labels'][] = $row['month_year'];
            $data['events_per_month']['counts'][] = (int)$row['count'];
        }
    }

    // Registration trend (Last 7 Days)
    $sql = "SELECT DATE(created_at) as reg_date, COUNT(*) as count 
            FROM rsvps 
            GROUP BY reg_date 
            ORDER BY reg_date DESC 
            LIMIT 7";
    $result = $conn->query($sql);
    if ($result) {
        $temp = [];
        while ($row = $result->fetch_assoc()) {
            $temp[] = $row;
        }
        $temp = array_reverse($temp);
        foreach ($temp as $row) {
            $data['registration_trend']['labels'][] = date('M d', strtotime($row['reg_date']));
            $data['registration_trend']['counts'][] = (int)$row['count'];
        }
    }

    // Most attended events (Top 5)
    $sql = "SELECT e.title, COUNT(r.id) as rsvp_count 
            FROM events e 
            LEFT JOIN rsvps r ON e.id = r.event_id 
            WHERE e.status = 'approved' 
            GROUP BY e.id 
            ORDER BY rsvp_count DESC 
            LIMIT 5";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data['most_attended'][] = [
                'title' => $row['title'],
                'count' => (int)$row['rsvp_count']
            ];
        }
    }

    // Department participation
    $sql = "SELECT u.department, COUNT(r.id) as count 
            FROM users u 
            JOIN rsvps r ON u.email = r.user_email 
            GROUP BY u.department 
            LIMIT 8";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data['dept_distribution']['labels'][] = $row['department'];
            $data['dept_distribution']['counts'][] = (int)$row['count'];
        }
    }

    $conn->close();
    return $data;
}
?>
