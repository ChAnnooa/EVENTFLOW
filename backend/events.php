<?php
// backend/events.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user'])) {
        header("Location: ../index.php");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $conn = get_db_connection();

    if ($action === 'create') {
        if ($_SESSION['user']['role'] === 'joiner') {
            set_flash_message("Joiners cannot create events.", "danger");
            header("Location: ../index.php?view=events");
            exit();
        }

        $title = $conn->real_escape_string($_POST['eventTitle']);
        $date = $conn->real_escape_string($_POST['eventDate']);
        $location = $conn->real_escape_string($_POST['eventLocation']);
        $description = $conn->real_escape_string($_POST['eventDescription']);
        $eventTime = $conn->real_escape_string($_POST['eventTime']);
        $eventFinishedTime = $conn->real_escape_string($_POST['eventFinishedTime']);
        $targetParticipants = $conn->real_escape_string($_POST['targetParticipants']);
        $organizer = $_SESSION['user']['email'];
        
        $mainImage = "https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&q=80&w=1000&random=" . time();
        $uploadedImages = [];
        $uploadFileDir = '../uploads/';
        
        // Handle Event Logo Upload
        if (isset($_FILES['eventLogo']) && $_FILES['eventLogo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['eventLogo']['tmp_name'];
            $fileName = $_FILES['eventLogo']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $newFileName = md5(time() . $fileName . 'logo') . '.' . $fileExtension;
            $dest_path = $uploadFileDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $mainImage = 'uploads/' . $newFileName;
            }
        }

        // Handle Multiple Image Uploads
        if (isset($_FILES['eventImages']) && !empty($_FILES['eventImages']['name'][0])) {
            $files = $_FILES['eventImages'];
            
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $fileTmpPath = $files['tmp_name'][$i];
                    $fileName = $files['name'][$i];
                    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $newFileName = md5(time() . $fileName . $i) . '.' . $fileExtension;
                    $dest_path = $uploadFileDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        $imagePath = 'uploads/' . $newFileName;
                        $uploadedImages[] = $imagePath;
                        // If no main image was uploaded via logo, use the first gallery image as fallback
                        if ($mainImage === "https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&q=80&w=1000&random=" . time() && empty($_FILES['eventLogo']['name'])) {
                            if ($i === 0) {
                                $mainImage = $imagePath;
                            }
                        }
                    }
                }
            }
        }

        $sql = "INSERT INTO events (title, date, location, description, organizer_email, image_url, event_time, event_finished_time, target_participants, status) 
                VALUES ('$title', '$date', '$location', '$description', '$organizer', '$mainImage', '$eventTime', '$eventFinishedTime', '$targetParticipants', 'pending')";
        
        if ($conn->query($sql)) {
            $eventId = $conn->insert_id;
            
            // Insert all uploaded images into event_images table
            foreach ($uploadedImages as $imgUrl) {
                $imgUrlEsc = $conn->real_escape_string($imgUrl);
                $conn->query("INSERT INTO event_images (event_id, image_url) VALUES ($eventId, '$imgUrlEsc')");
            }

            // Notify ALL joiners about the new event
            $joinerRes = $conn->query("SELECT email FROM users WHERE role = 'joiner'");
            if ($joinerRes) {
                while ($joiner = $joinerRes->fetch_assoc()) {
                    $joinerEmail = $joiner['email'];
                    $notifMsg = $conn->real_escape_string("New Event Alert: <a href='index.php?view=events' class='notification-event-link'>$title</a> is now available! Check it out and join.");
                    $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$joinerEmail', '$notifMsg', $eventId)");
                }
            }

            set_flash_message("Event submitted for approval with " . count($uploadedImages) . " images!", "success");
            dispatch_background_task('event_created', ['title' => $title]);
        } else {
            set_flash_message("Error: " . $conn->error, "danger");
        }
    }
    elseif ($action === 'update') {
        $eventId = (int)$_POST['eventId'];
        $userRole = $_SESSION['user']['role'];
        $userEmail = $_SESSION['user']['email'];

        // Check ownership or admin status
        $checkSql = ($userRole === 'admin') ? "SELECT id FROM events WHERE id = $eventId" : "SELECT id FROM events WHERE id = $eventId AND organizer_email = '$userEmail'";
        $checkResult = $conn->query($checkSql);

        if ($checkResult && $checkResult->num_rows > 0) {
            $title = $conn->real_escape_string($_POST['eventTitle']);
            $date = $conn->real_escape_string($_POST['eventDate']);
            $location = $conn->real_escape_string($_POST['eventLocation']);
            $description = $conn->real_escape_string($_POST['eventDescription']);
            $eventTime = $conn->real_escape_string($_POST['eventTime']);
            $eventFinishedTime = $conn->real_escape_string($_POST['eventFinishedTime']);
            $targetParticipants = $conn->real_escape_string($_POST['targetParticipants']);
            
            $uploadedImages = [];
            $uploadFileDir = '../uploads/';
            $newMainImage = null;

            // Handle Event Logo Upload (Update)
            if (isset($_FILES['eventLogo']) && $_FILES['eventLogo']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['eventLogo']['tmp_name'];
                $fileName = $_FILES['eventLogo']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $newFileName = md5(time() . $fileName . 'logo') . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $newMainImage = 'uploads/' . $newFileName;
                }
            }
            
            // Handle Multiple Image Uploads (Append)
            if (isset($_FILES['eventImages']) && !empty($_FILES['eventImages']['name'][0])) {
                $files = $_FILES['eventImages'];
                
                for ($i = 0; $i < count($files['name']); $i++) {
                    if ($files['error'][$i] === UPLOAD_ERR_OK) {
                        $fileTmpPath = $files['tmp_name'][$i];
                        $fileName = $files['name'][$i];
                        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        $newFileName = md5(time() . $fileName . $i) . '.' . $fileExtension;
                        $dest_path = $uploadFileDir . $newFileName;

                        if (move_uploaded_file($fileTmpPath, $dest_path)) {
                            $imagePath = 'uploads/' . $newFileName;
                            $uploadedImages[] = $imagePath;
                        }
                    }
                }
            }

            // Update main event details (keep existing status)
            $updateSql = "UPDATE events SET title = '$title', date = '$date', location = '$location', description = '$description', event_time = '$eventTime', event_finished_time = '$eventFinishedTime', target_participants = '$targetParticipants'";
            
            // If new logo was uploaded, update the main image_url
            if ($newMainImage) {
                $updateSql .= ", image_url = '$newMainImage'";
            }
            
            $updateSql .= " WHERE id = $eventId";

            if ($conn->query($updateSql)) {
                // Process removed images
                if (isset($_POST['removedImages']) && is_array($_POST['removedImages'])) {
                    foreach ($_POST['removedImages'] as $imgUrl) {
                        $imgUrlEsc = $conn->real_escape_string($imgUrl);
                        // Delete from gallery table
                        $conn->query("DELETE FROM event_images WHERE event_id = $eventId AND image_url = '$imgUrlEsc'");
                        
                        // If this was the logo, we need a new logo
                        $eventData = get_event_by_id($eventId);
                        if ($eventData && $eventData['image_url'] === $imgUrl) {
                            $fallbackLogo = !empty($eventData['gallery']) ? $eventData['gallery'][0] : "https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&q=80&w=1000&random=" . time();
                            $conn->query("UPDATE events SET image_url = '$fallbackLogo' WHERE id = $eventId");
                        }
                    }
                }

                // Insert new images into event_images
                foreach ($uploadedImages as $imgUrl) {
                    $imgUrlEsc = $conn->real_escape_string($imgUrl);
                    $conn->query("INSERT INTO event_images (event_id, image_url) VALUES ($eventId, '$imgUrlEsc')");
                }

                set_flash_message("Event updated successfully!", "success");
                
                // 1. Notify Support/Admins (excluding the performer)
                $adminRes = $conn->query("SELECT email FROM users WHERE role = 'admin' AND email != '$userEmail'");
                if ($adminRes) {
                    while ($admin = $adminRes->fetch_assoc()) {
                        $adminEmail = $admin['email'];
                        $notifMsg = $conn->real_escape_string("Admin Alert: Event <strong>$title</strong> has been updated.");
                        $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$adminEmail', '$notifMsg', $eventId)");
                    }
                }

                // 2. Notify ALL Joiners about the event update
                $joinerRes = $conn->query("SELECT email FROM users WHERE role = 'joiner'");
                if ($joinerRes) {
                    while ($joiner = $joinerRes->fetch_assoc()) {
                        $joinerEmail = $joiner['email'];
                        $notifMsg = $conn->real_escape_string("Event Update: <a href='index.php?view=events' class='notification-event-link'>$title</a> has been updated. Check out the new changes!");
                        $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$joinerEmail', '$notifMsg', $eventId)");
                    }
                }
                // --------------------------

                dispatch_background_task('event_updated', ['id' => $eventId]);
            } else {
                set_flash_message("Error updating event: " . $conn->error, "danger");
            }
        } else {
            set_flash_message("Permission denied or event not found.", "danger");
        }
    }
    elseif ($action === 'approve') {
        if ($_SESSION['user']['role'] !== 'admin') {
            set_flash_message("Only Admins can approve events.", "danger");
            header("Location: ../index.php?view=dashboard");
            exit();
        }

        $eventId = (int)$_POST['eventId'];
        $sql = "UPDATE events SET status = 'approved' WHERE id = $eventId";
        
        if ($conn->query($sql)) {
            // Notify organizer
            $eventResult = $conn->query("SELECT title, organizer_email FROM events WHERE id = $eventId");
            if ($eventResult && $event = $eventResult->fetch_assoc()) {
                $title = $event['title'];
                $orgEmail = $event['organizer_email'];
                $msg = $conn->real_escape_string("Great news! Your event <strong>$title</strong> has been approved and is now live.");
                $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$orgEmail', '$msg', $eventId)");
                
                // Notify ALL joiners that a new event is now available
                $joinerRes = $conn->query("SELECT email FROM users WHERE role = 'joiner'");
                if ($joinerRes) {
                    while ($joiner = $joinerRes->fetch_assoc()) {
                        $joinerEmail = $joiner['email'];
                        $notifMsg = $conn->real_escape_string("New Event Available: <a href='index.php?view=events' class='notification-event-link'>$title</a> is now live! Join this exciting event.");
                        $conn->query("INSERT INTO notifications (user_email, message, event_id) VALUES ('$joinerEmail', '$notifMsg', $eventId)");
                    }
                }
            }
            
            set_flash_message("Event approved!", "success");
            dispatch_background_task('event_approved', ['id' => $eventId]);
        } else {
            set_flash_message("Error approving event.", "danger");
        }
    }
    elseif ($action === 'decline') {
        if ($_SESSION['user']['role'] !== 'admin') {
            set_flash_message("Only Admins can decline events.", "danger");
            header("Location: ../index.php?view=dashboard");
            exit();
        }

        $eventId = (int)$_POST['eventId'];
        
        // Notify organizer before deleting
        $eventResult = $conn->query("SELECT title, organizer_email FROM events WHERE id = $eventId");
        if ($eventResult && $event = $eventResult->fetch_assoc()) {
            $title = $event['title'];
            $orgEmail = $event['organizer_email'];
            $msg = $conn->real_escape_string("Your event '$title' has been declined by the system administrator.");
            $conn->query("INSERT INTO notifications (user_email, message) VALUES ('$orgEmail', '$msg')");
        }

        $sql = "DELETE FROM events WHERE id = $eventId";
        
        if ($conn->query($sql)) {
            set_flash_message("Event declined and removed.", "info");
            dispatch_background_task('event_declined', ['id' => $eventId]);
        } else {
            set_flash_message("Error declining event.", "danger");
        }
    }
    elseif ($action === 'delete') {
        $eventId = (int)$_POST['eventId'];
        $userRole = $_SESSION['user']['role'];
        $userEmail = $_SESSION['user']['email'];

        if ($userRole === 'admin') {
            $sql = "DELETE FROM events WHERE id = $eventId";
        } else {
            $sql = "DELETE FROM events WHERE id = $eventId AND organizer_email = '$userEmail'";
        }

        if ($conn->query($sql)) {
            set_flash_message("Event deleted successfully.", "info");
            dispatch_background_task('event_deleted', ['id' => $eventId]);
        } else {
            set_flash_message("Error deleting event.", "danger");
        }
    }

    $conn->close();
    
    if (isset($_POST['currentView'])) {
        $target = filter_var($_POST['currentView'], FILTER_SANITIZE_STRING);
        // Clean up URL potentially having &modal=... attached by using only the base view
        $target = explode('&', $target)[0];
    } else {
        $role = $_SESSION['user']['role'] ?? '';
        if ($role === 'joiner') $target = 'dashboard_joiner';
        elseif ($role === 'admin') $target = 'dashboard_admin';
        else $target = 'dashboard_organizer';
    }

    header("Location: ../index.php?view=$target");
    exit();
}

function attach_galleries($conn, $events) {
    if (empty($events)) return [];
    $eventIds = [];
    $eventsById = [];
    foreach ($events as $row) {
        $row['gallery'] = [];
        $eventsById[$row['id']] = $row;
        $eventIds[] = $row['id'];
    }
    $ids = implode(',', $eventIds);
    $imgResult = $conn->query("SELECT event_id, image_url FROM event_images WHERE event_id IN ($ids)");
    if ($imgResult) {
        while ($imgRow = $imgResult->fetch_assoc()) {
            $eventsById[$imgRow['event_id']]['gallery'][] = $imgRow['image_url'];
        }
    }
    return array_values($eventsById);
}

/**
 * Auto-archive: mark all approved events whose end datetime has passed as 'past' in the DB.
 * Called on every page load so the DB stays in sync without a cron job.
 */
function auto_archive_past_events() {
    $conn = get_db_connection();
    $today = date('Y-m-d');
    $now   = date('H:i:s');

    // Events on a past date (any time), OR today but whose end time has passed
    $sql = "UPDATE events
            SET status = 'past'
            WHERE status = 'approved'
              AND (
                date < '$today'
                OR (date = '$today' AND event_finished_time IS NOT NULL AND event_finished_time <= '$now')
              )";
    $conn->query($sql);
    $conn->close();
}

function get_all_events($only_approved = true, $include_past = false) {
    // Synchronize DB state before fetching
    auto_archive_past_events();
    
    $conn = get_db_connection();

    // Base: only show approved (active) events; never show 'past' ones in active listings
    $conditions = ["status = 'approved'"];

    if (!$include_past) {
        // Extra guard: exclude any that slipped through before archive ran
        $today = date('Y-m-d');
        $now   = date('H:i:s');
        $conditions[] = "(date > '$today' OR (date = '$today' AND (event_finished_time IS NULL OR event_finished_time > '$now')))";
    }

    $where  = 'WHERE ' . implode(' AND ', $conditions);
    $result = $conn->query("SELECT * FROM events $where ORDER BY date DESC, event_time DESC");
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    $events = attach_galleries($conn, $events);
    $conn->close();
    return $events;
}

function get_past_events() {
    $conn = get_db_connection();
    $today = date('Y-m-d');
    $now   = date('H:i:s');

    // Fetch events explicitly marked 'past' OR still-approved ones whose time has passed
    // (belt-and-suspenders in case auto_archive ran just before this call)
    $sql = "SELECT * FROM events
            WHERE (
                status = 'past'
                OR (
                    status = 'approved'
                    AND (date < '$today' OR (date = '$today' AND event_finished_time IS NOT NULL AND event_finished_time <= '$now'))
                )
            )
            ORDER BY date DESC, event_time DESC";

    $result = $conn->query($sql);
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    $events = attach_galleries($conn, $events);
    $conn->close();
    return $events;
}

function get_pending_events() {
    $conn = get_db_connection();
    $result = $conn->query("SELECT * FROM events WHERE status = 'pending' ORDER BY created_at DESC");
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    $events = attach_galleries($conn, $events);
    $conn->close();
    return $events;
}

function get_my_events($email) {
    $conn = get_db_connection();
    $email = $conn->real_escape_string($email);
    // Only show active events (approved or pending), not past ones
    $result = $conn->query("SELECT * FROM events WHERE organizer_email = '$email' AND status != 'past' ORDER BY date ASC");
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    $events = attach_galleries($conn, $events);
    $conn->close();
    return $events;
}

function get_event_by_id($id) {
    $conn = get_db_connection();
    $id = (int)$id;
    $result = $conn->query("SELECT * FROM events WHERE id = $id");
    $event = $result ? $result->fetch_assoc() : null;
    
    if ($event) {
        $imgResult = $conn->query("SELECT image_url FROM event_images WHERE event_id = $id");
        $event['gallery'] = [];
        while ($imgRow = $imgResult->fetch_assoc()) {
            $event['gallery'][] = $imgRow['image_url'];
        }
    }
    
    $conn->close();
    return $event;
}

function get_filtered_events($search = '', $location = '', $page = 1, $limit = 6, $only_approved = true) {
    // Synchronize DB state before fetching
    auto_archive_past_events();

    $conn = get_db_connection();

    $whereConditions = [];
    if ($only_approved) {
        // Only active approved events — exclude 'past' and 'pending'
        $whereConditions[] = "status = 'approved'";
        // Extra guard: exclude events whose time has already passed
        $today = date('Y-m-d');
        $now   = date('H:i:s');
        $whereConditions[] = "(date > '$today' OR (date = '$today' AND (event_finished_time IS NULL OR event_finished_time > '$now')))";
    }

    if (!empty($search)) {
        $searchEsc = $conn->real_escape_string($search);
        $whereConditions[] = "(title LIKE '%$searchEsc%' OR description LIKE '%$searchEsc%')";
    }

    if (!empty($location)) {
        $locationEsc = $conn->real_escape_string($location);
        $whereConditions[] = "location LIKE '%$locationEsc%'";
    }

    $whereClause = count($whereConditions) > 0 ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    $offset      = ($page - 1) * $limit;

    $sql    = "SELECT * FROM events $whereClause ORDER BY date ASC LIMIT $limit OFFSET $offset";
    $result = $conn->query($sql);

    $events = [];
    if ($result) {
        $eventIds  = [];
        $eventsById = [];
        while ($row = $result->fetch_assoc()) {
            $row['gallery']            = [];
            $eventsById[$row['id']]    = $row;
            $eventIds[]                = $row['id'];
        }

        if (!empty($eventIds)) {
            $ids      = implode(',', $eventIds);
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

function get_filtered_events_count($search = '', $location = '', $only_approved = true) {
    // Synchronize DB state before fetching
    auto_archive_past_events();

    $conn = get_db_connection();

    $whereConditions = [];
    if ($only_approved) {
        $whereConditions[] = "status = 'approved'";
        $today = date('Y-m-d');
        $now   = date('H:i:s');
        $whereConditions[] = "(date > '$today' OR (date = '$today' AND (event_finished_time IS NULL OR event_finished_time > '$now')))";
    }

    if (!empty($search)) {
        $searchEsc = $conn->real_escape_string($search);
        $whereConditions[] = "(title LIKE '%$searchEsc%' OR description LIKE '%$searchEsc%')";
    }

    if (!empty($location)) {
        $locationEsc = $conn->real_escape_string($location);
        $whereConditions[] = "location LIKE '%$locationEsc%'";
    }

    $whereClause = count($whereConditions) > 0 ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    $sql    = "SELECT COUNT(*) as total FROM events $whereClause";
    $result = $conn->query($sql);

    $count = 0;
    if ($result && $row = $result->fetch_assoc()) {
        $count = (int)$row['total'];
    }

    $conn->close();
    return $count;
}
?>
