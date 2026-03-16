<?php
require_once 'config.php';
require_once 'rsvps.php'; // contains notification functions

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user'])) {
        header("Location: ../index.php");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $user_email = $_SESSION['user']['email'];

    if ($action === 'dismiss') {
        $notif_id = (int)$_POST['notificationId'];
        dismiss_notification($notif_id, $user_email);
    } elseif ($action === 'mark_all_read') {
        mark_notifications_read($user_email);
    } elseif ($action === 'read') {
        $notif_id = (int)$_POST['notificationId'];
        mark_notification_as_read($notif_id, $user_email);
        
        if (isset($_POST['eventId'])) {
            $eventId = (int)$_POST['eventId'];
            $userRole = $_SESSION['user']['role'];
            
            if ($userRole === 'joiner') {
                // Redirect joiners to events page
                header("Location: ../index.php?view=events");
            } else {
                // Redirect organizers/admins to edit modal
                $currentView = $_POST['currentView'] ?? 'home';
                header("Location: ../index.php?view=$currentView&modal=edit_event&eventId=$eventId");
            }
            exit();
        }
    }

    $currentView = $_POST['currentView'] ?? 'home';
    $targetModal = ($action === 'read') ? '' : 'notificationCenter';
    $redirectURL = "../index.php?view=$currentView";
    if ($targetModal) {
        $redirectURL .= "&modal=$targetModal";
    }
    header("Location: $redirectURL");
    exit();
}
?>
