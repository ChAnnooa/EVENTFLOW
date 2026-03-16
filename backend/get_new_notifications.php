<?php
// backend/get_new_notifications.php
require_once 'config.php';
require_once 'rsvps.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode([]);
    exit();
}

$user_email = $_SESSION['user']['email'];
$notifs = get_user_notifications($user_email, true); // true for unread only

// Optional: You might want to mark them as 'sent' but keep them as 'unread' 
// so They stay in the notification dropdown until the user opens the center.
// For simplicity in this demo, we'll just return them. 
// The JS side will handle not showing the same toast twice.

echo json_encode($notifs);
?>
