<?php
// backend/rsvps.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user'])) {
        header("Location: ../index.php");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $event_id = (int)$_POST['eventId'];
    $user_email = $_SESSION['user']['email'];
    $conn = get_db_connection();

    if ($action === 'join') {
        if ($_SESSION['user']['role'] !== 'joiner') {
            set_flash_message("Only Joiner accounts can participate in events.", "warning");
            header("Location: ../index.php?view=events");
            exit();
        }
        $sql = "INSERT IGNORE INTO rsvps (event_id, user_email) VALUES ($event_id, '$user_email')";
        if ($conn->query($sql)) {
            $rsvpSuccess = true;
            
            // Notification for organizer and admins
            $eventResult = $conn->query("SELECT title, organizer_email FROM events WHERE id = $event_id");
            if ($eventResult && $event = $eventResult->fetch_assoc()) {
                $orgEmail = $event['organizer_email'];
                $userName = htmlspecialchars($_SESSION['user']['name']);
                $eventTitle = htmlspecialchars($event['title']);
                $msg = $conn->real_escape_string("<strong>$userName</strong> joined the event: <strong>$eventTitle</strong>");
                
                // Notify organizer
                $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$orgEmail', '$msg', $event_id)");
                
                // Notify all admins (if they are not already the organizer)
                $adminResult = $conn->query("SELECT email FROM users WHERE role = 'admin'");
                while ($admin = $adminResult->fetch_assoc()) {
                    if ($admin['email'] !== $orgEmail) {
                        $adminEmail = $admin['email'];
                        $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$adminEmail', '$msg', $event_id)");
                    }
                }
            }

            dispatch_background_task('rsvp_join', ['event_id' => $event_id, 'email' => $user_email]);
        }
    } 
    elseif ($action === 'leave') {
        $sql = "DELETE FROM rsvps WHERE event_id = $event_id AND user_email = '$user_email'";
        if ($conn->query($sql)) {
            $rsvpLeft = true;
            dispatch_background_task('rsvp_leave', ['event_id' => $event_id, 'email' => $user_email]);
        }
    }

    $conn->close();
    $targetView = $_POST['currentView'] ?? 'events';
    $redirectURL = "../index.php?view=$targetView";
    if (isset($rsvpSuccess)) {
        set_flash_message("You have successfully joined the event!", "success");
    } elseif (isset($rsvpLeft)) {
        set_flash_message("You have successfully left the event.", "info");
    }
    header("Location: $redirectURL");
    exit();
}

function get_rsvp_count($event_id) {
    $conn = get_db_connection();
    $result = $conn->query("SELECT COUNT(*) as count FROM rsvps WHERE event_id = $event_id");
    $row = $result->fetch_assoc();
    $conn->close();
    return $row['count'] ?? 0;
}

function is_user_rsvped($event_id, $user_email) {
    if (!$user_email) return false;
    $conn = get_db_connection();
    $user_email = $conn->real_escape_string($user_email);
    $result = $conn->query("SELECT id FROM rsvps WHERE event_id = $event_id AND user_email = '$user_email'");
    $exists = $result && $result->num_rows > 0;
    $conn->close();
    return $exists;
}

function get_user_rsvps($email) {
    $conn = get_db_connection();
    $email = $conn->real_escape_string($email);
    $sql = "SELECT e.* FROM events e JOIN rsvps r ON e.id = r.event_id WHERE r.user_email = '$email' ORDER BY e.date ASC";
    $result = $conn->query($sql);
    $events = [];
    if ($result) {
        $eventIds = [];
        $eventsById = [];
        while ($row = $result->fetch_assoc()) {
            $row['gallery'] = [];
            $eventsById[$row['id']] = $row;
            $eventIds[] = $row['id'];
        }
        if (!empty($eventIds)) {
            $ids = implode(',', $eventIds);
            $imgResult = $conn->query("SELECT event_id, image_url FROM event_images WHERE event_id IN ($ids)");
            if ($imgResult) {
                while ($imgRow = $imgResult->fetch_assoc()) {
                    $eventsById[$imgRow['event_id']]['gallery'][] = $imgRow['image_url'];
                }
            }
        }
        $events = array_values($eventsById);
    }
    $conn->close();
    return $events;
}

function get_user_notifications($email, $unread_only = false) {
    $conn = get_db_connection();
    $email = $conn->real_escape_string($email);
    $where = $unread_only ? "AND is_read = FALSE" : "";
    $sql = "SELECT id, user_email, message, is_read, event_id, created_at FROM notifications WHERE user_email = '$email' $where ORDER BY created_at DESC";
    $result = $conn->query($sql);
    $notifs = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $notifs[] = $row;
        }
    }
    $conn->close();
    return $notifs;
}

function mark_notifications_read($email) {
    $conn = get_db_connection();
    $email = $conn->real_escape_string($email);
    $conn->query("UPDATE notifications SET is_read = TRUE WHERE user_email = '$email'");
    $conn->close();
}
function mark_notification_as_read($notif_id, $email) {
    $conn = get_db_connection();
    $notif_id = (int)$notif_id;
    $email = $conn->real_escape_string($email);
    $conn->query("UPDATE notifications SET is_read = TRUE WHERE id = $notif_id AND user_email = '$email'");
    $conn->close();
}
function dismiss_notification($notif_id, $email) {
    $conn = get_db_connection();
    $notif_id = (int)$notif_id;
    $email = $conn->real_escape_string($email);
    $conn->query("DELETE FROM notifications WHERE id = $notif_id AND user_email = '$email'");
    $conn->close();
}
?>
