<?php
require_once 'backend/config.php';
require_once 'backend/events.php';
require_once 'backend/rsvps.php';

$currentView = $_GET['view'] ?? 'home';
$user = $_SESSION['user'] ?? null;

// Session Role Synchronization (Ensures real-time permission updates)
if ($user) {
    try {
        $conn = get_db_connection();
        $uid = intval($user['id']);
        $res = $conn->query("SELECT role FROM users WHERE id = $uid");
        if ($res && $row = $res->fetch_assoc()) {
            if ($row['role'] !== $user['role']) {
                $_SESSION['user']['role'] = $row['role'];
                $user['role'] = $row['role']; // Update local variable
                
                // If the user's role changed, force a redirect to re-evaluate dashboard permissions
                $currentView = 'dashboard';
                set_flash_message("Your account permissions have been updated.", "info");
            }
        }
        $conn->close();
    } catch (Exception $e) {
        // Silently fail to avoid breaking the app if DB is briefly unreachable
    }
}

$flash = get_flash_message();

// Auto-archive events whose end time has passed — updates DB status to 'past' on every request
auto_archive_past_events();

// Role-based redirects must happen before ANY output
if ($currentView === 'dashboard') {
    if ($user) {
        if ($user['role'] === 'joiner') $target = 'dashboard_joiner';
        elseif ($user['role'] === 'admin') $target = 'dashboard_admin';
        else $target = 'dashboard_organizer';
    } else {
        $target = 'home';
    }
    $ajaxParam = isset($_GET['ajax']) ? '&ajax=1' : '';
    header("Location: index.php?view=$target$ajaxParam");
    exit();
}

if ($currentView === 'dashboard_joiner' && (!$user || $user['role'] !== 'joiner')) {
    header("Location: index.php?view=dashboard");
    exit();
}

if ($currentView === 'dashboard_organizer' && (!$user || $user['role'] !== 'organizer')) {
    header("Location: index.php?view=dashboard");
    exit();
}

if (in_array($currentView, ['dashboard_admin', 'analytics_admin', 'admin_users', 'admin_past_events']) && (!$user || $user['role'] !== 'admin')) {
    header("Location: index.php?view=dashboard");
    exit();
}

$notifications = $user ? get_user_notifications($user['email']) : [];
$unreadCount = 0;
foreach ($notifications as $n) if (!$n['is_read']) $unreadCount++;
$pendingEventsCount = ($user && $user['role'] === 'admin') ? count(get_pending_events()) : 0;
$totalAlerts = $unreadCount + $pendingEventsCount;

// Global User Avatar Helper
$userAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($user['name'] ?? 'User') . '&background=6366f1&color=fff&size=128';
if ($user && !empty($user['profile_pic'])) {
    $userAvatar = $user['profile_pic'];
}

// AJAX detection for smooth transitions
if (isset($_GET['ajax'])) {
    switch ($currentView) {
        case 'home': include 'views/home.php'; break;
        case 'events': include 'views/events.php'; break;
        case 'calendar': include 'views/calendar.php'; break;
        case 'dashboard_joiner': include 'views/dashboard_joiner.php'; break;
        case 'dashboard_organizer': include 'views/dashboard_organizer.php'; break;
        case 'dashboard_admin': include 'views/dashboard_admin.php'; break;
        case 'analytics_admin': include 'views/analytics_admin.php'; break;
        case 'admin_users': include 'views/admin_users.php'; break;
        case 'admin_past_events': include 'views/admin_past_events.php'; break;
        default: include 'views/home.php';
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventFlow | Premium Event Management (Pure PHP)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Correct Modal Layering */
        .modal-logic { display: block !important; opacity: 1 !important; visibility: visible !important; z-index: 3000 !important; pointer-events: none !important; }
        .navbar { z-index: 5000 !important; pointer-events: auto !important; }
        .dropdown-menu { z-index: 5100 !important; }
        .modal-logic .modal-dialog { pointer-events: auto !important; }
        .modal-backdrop-custom { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.8); z-index: 2000; backdrop-filter: blur(5px); pointer-events: auto; }
        .btn-link-form { border: none; background: none; padding: 0; text-align: left; width: 100%; color: inherit; font: inherit; }
        .btn-link-form:hover { color: inherit; }
        .toast-container-custom { 
            z-index: 9999 !important; 
            pointer-events: none !important; 
            position: fixed !important;
            top: 1rem !important;
            right: 1rem !important;
            left: auto !important;
        }
        .toast-container-custom .toast { 
            pointer-events: auto !important; 
            margin-bottom: 0.5rem !important;
            min-height: auto !important;
        }
        .notification-event-link { color: #6366f1 !important; text-decoration: none !important; font-weight: bold !important; }
        .notification-event-link:hover { color: #4f46e5 !important; text-decoration: underline !important; }
        
        /* Slide-Out Sidebar Drawer Styles */
        .collapsible-sidebar {
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 5050; /* Above navbar */
            transform: translateX(-100%);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Invisible trigger area on the right edge */
        .collapsible-sidebar::after {
            content: '';
            position: absolute;
            top: 0;
            right: -20px;
            width: 20px;
            height: 100%;
            cursor: pointer;
        }
        
        .collapsible-sidebar:hover {
            transform: translateX(0);
        }
        
        /* Keep content visible since the whole sidebar is moving */
        .collapsible-sidebar .sidebar-text,
        .collapsible-sidebar .sidebar-label {
            opacity: 1;
            visibility: visible;
            transform: translateX(0);
        }
        
        .collapsible-sidebar .sidebar-avatar {
            margin-right: 1rem;
        }
        
        .collapsible-sidebar .nav-icon {
            min-width: 20px;
            text-align: center;
            color: rgba(255, 255, 255, 0.8) !important;
            opacity: 1 !important;
            visibility: visible !important;
            font-size: 1.2rem !important;
            margin-right: 0.75rem;
        }
        
        .collapsible-sidebar .nav-link {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0.75rem 1rem;
        }
        
        .collapsible-sidebar .sidebar-content {
            justify-content: flex-start;
        }
        

        /* Animated Icons Styles - Dancing Human Style */
        .sortable-nav-items .nav-link .nav-icon {
            transition: all 0.3s ease;
            animation: humanDance 4s ease-in-out infinite;
            animation-delay: calc(var(--icon-index) * 0.3s);
            transform-origin: center bottom;
        }
        
        @keyframes humanDance {
            0%, 100% {
                transform: translateY(0px) rotate(0deg) scale(1);
            }
            10% {
                transform: translateY(-2px) rotate(-2deg) scale(1.02);
            }
            20% {
                transform: translateY(-4px) rotate(2deg) scale(1.04);
            }
            30% {
                transform: translateY(-2px) rotate(-1deg) scale(1.02);
            }
            40% {
                transform: translateY(-6px) rotate(3deg) scale(1.06);
            }
            50% {
                transform: translateY(-8px) rotate(-3deg) scale(1.08);
            }
            60% {
                transform: translateY(-6px) rotate(2deg) scale(1.06);
            }
            70% {
                transform: translateY(-4px) rotate(-2deg) scale(1.04);
            }
            80% {
                transform: translateY(-2px) rotate(1deg) scale(1.02);
            }
            90% {
                transform: translateY(-1px) rotate(-1deg) scale(1.01);
            }
        }
        
        @keyframes humanBounce {
            0%, 100% {
                transform: translateY(0px) scaleY(1);
            }
            25% {
                transform: translateY(-10px) scaleY(0.95);
            }
            50% {
                transform: translateY(-15px) scaleY(1.05);
            }
            75% {
                transform: translateY(-10px) scaleY(0.95);
            }
        }
        
        @keyframes humanSway {
            0%, 100% {
                transform: rotate(0deg);
            }
            25% {
                transform: rotate(-8deg);
            }
            75% {
                transform: rotate(8deg);
            }
        }
        
        @keyframes humanPulse {
            0%, 100% {
                opacity: 0.8;
                transform: scale(1);
            }
            50% {
                opacity: 1;
                transform: scale(1.15);
            }
        }
        
        .sortable-nav-items .nav-link:hover .nav-icon {
            animation: humanBounce 1s ease-in-out infinite, humanSway 2s ease-in-out infinite;
            color: #6366f1 !important;
            filter: drop-shadow(0 0 8px rgba(99, 102, 241, 0.6));
        }
        
        .sortable-nav-items .nav-link.active .nav-icon {
            animation: humanDance 3s ease-in-out infinite, humanPulse 2s ease-in-out infinite;
            color: #6366f1 !important;
            filter: drop-shadow(0 0 10px rgba(99, 102, 241, 0.8));
        }
        
        @keyframes humanJump {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0) rotate(0deg) scaleY(1);
            }
            10% {
                transform: translateY(-8px) rotate(-5deg) scaleY(0.9);
            }
            30% {
                transform: translateY(-20px) rotate(5deg) scaleY(1.1);
            }
            40% {
                transform: translateY(-15px) rotate(-3deg) scaleY(1.05);
            }
            60% {
                transform: translateY(-10px) rotate(3deg) scaleY(0.95);
            }
        }
        
        .sortable-nav-items .nav-link.dragging .nav-icon {
            animation: humanJump 0.8s ease-in-out infinite;
            color: #6366f1 !important;
            filter: drop-shadow(0 0 12px rgba(99, 102, 241, 1));
        }
        
        /* Breathing dance for collapsed sidebar */
        .collapsible-sidebar:not(:hover) .nav-icon {
            animation: humanBreathingDance 5s ease-in-out infinite;
            animation-delay: calc(var(--icon-index) * 0.4s);
        }
        
        @keyframes humanBreathingDance {
            0%, 100% {
                opacity: 0.7;
                transform: scale(1) rotate(0deg);
            }
            25% {
                opacity: 0.9;
                transform: scale(1.1) rotate(3deg);
            }
            50% {
                opacity: 1;
                transform: scale(1.2) rotate(-3deg);
            }
            75% {
                opacity: 0.9;
                transform: scale(1.1) rotate(2deg);
            }
        }
        
        /* Funky dance for loading state */
        @keyframes humanFunkyDance {
            0% {
                transform: rotate(0deg) scale(1);
            }
            25% {
                transform: rotate(-15deg) scale(1.1);
            }
            50% {
                transform: rotate(15deg) scale(0.9);
            }
            75% {
                transform: rotate(-10deg) scale(1.05);
            }
            100% {
                transform: rotate(0deg) scale(1);
            }
        }
        
        .sortable-nav-items .nav-link.loading .nav-icon {
            animation: humanFunkyDance 1.5s ease-in-out infinite;
            color: #6366f1 !important;
        }
        
        /* Drag and Drop Styles */
        .sortable-nav-items {
            position: relative;
        }
        
        .sortable-nav-items .nav-link {
            cursor: grab;
            position: relative;
            user-select: none;
        }
        
        .sortable-nav-items .nav-link:active {
            cursor: grabbing;
        }
        
        .sortable-nav-items .nav-link.dragging {
            opacity: 0.5;
            transform: scale(1.05);
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .sortable-nav-items .nav-link.drag-over {
            border-top: 2px solid rgba(255, 255, 255, 0.5);
            margin-top: 2px;
        }

        /* =====================================================
           MOBILE / TABLET: Disable hover-collapse sidebar
           ===================================================== */
        @media (max-width: 991px) {
            /* Kill the collapse — sidebar becomes a compact top bar */
            .collapsible-sidebar,
            .collapsible-sidebar:hover,
            .collapsible-sidebar:not(:hover) {
                width: 100% !important;
                height: auto !important;
                position: relative !important;
                flex-shrink: 0 !important;
                overflow: visible !important;
                transition: none !important;
            }

            /* Always show sidebar text and labels */
            .collapsible-sidebar .sidebar-text,
            .collapsible-sidebar .sidebar-label,
            .collapsible-sidebar:not(:hover) .sidebar-text,
            .collapsible-sidebar:not(:hover) .sidebar-label {
                opacity: 1 !important;
                visibility: visible !important;
                transform: none !important;
                transition: none !important;
            }

            /* Keep sidebar as compact top-nav on mobile */
            .collapsible-sidebar,
            .collapsible-sidebar:hover {
                width: 100% !important;
                height: auto !important;
                position: relative !important;
                flex-shrink: 0 !important;
                overflow: visible !important;
                transition: none !important;
                transform: translateX(0) !important;
                z-index: 100 !important;
            }

            /* Always show sidebar text and labels */
            .collapsible-sidebar .sidebar-text,
            .collapsible-sidebar .sidebar-label {
                opacity: 1 !important;
                visibility: visible !important;
                transform: none !important;
                transition: none !important;
            }

            /* Hide the trigger area */
            .collapsible-sidebar::after {
                display: none !important;
            }

            /* Nav links: always left-aligned with icon + text */
            .collapsible-sidebar .nav-link,
            .collapsible-sidebar:hover .nav-link {
                justify-content: flex-start !important;
                padding: 0.5rem 0.75rem !important;
            }

            /* Icons: always show margin */
            .collapsible-sidebar .nav-icon,
            .collapsible-sidebar:hover .nav-icon {
                margin-right: 0.6rem !important;
                animation: none !important;
                font-size: 1rem !important;
            }

            /* Avatar: always show margin */
            .collapsible-sidebar .sidebar-avatar,
            .collapsible-sidebar:hover .sidebar-avatar {
                margin-right: 0.75rem !important;
            }

            /* Sidebar content row: flex-start */
            .collapsible-sidebar .sidebar-content,
            .collapsible-sidebar:hover .sidebar-content {
                justify-content: flex-start !important;
            }

            /* Nav items: horizontal scrollable strip */
            .sortable-nav-items {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                gap: 0.25rem !important;
                padding-bottom: 0.25rem !important;
            }

            .sortable-nav-items .nav-link {
                flex: 0 0 auto !important;
                white-space: nowrap !important;
                padding: 0.4rem 0.75rem !important;
                font-size: 0.85rem !important;
                border-radius: 8px !important;
            }

            /* Disable ALL nav icon animations on touch */
            .sortable-nav-items .nav-link .nav-icon,
            .sortable-nav-items .nav-link:hover .nav-icon,
            .sortable-nav-items .nav-link.active .nav-icon {
                animation: none !important;
                transform: none !important;
                filter: none !important;
            }

            /* Sidebar header: more compact layout */
            .sidebar-header {
                margin-bottom: 0.5rem !important;
            }

            .sidebar-header .d-flex.mb-4 {
                margin-bottom: 0.5rem !important;
            }
        }

        @media (max-width: 576px) {
            /* On phones, hide the sidebar header name/role to save space */
            .sidebar-header .sidebar-text h2,
            .sidebar-header .sidebar-text p {
                display: none !important;
            }

            /* Sidebar section labels */
            .sidebar-nav .sidebar-label {
                font-size: 0.65rem !important;
                margin-top: 0.25rem !important;
                margin-bottom: 0.1rem !important;
                padding-left: 0 !important;
            }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100 position-relative" data-user-role="<?= $user['role'] ?? '' ?>">
    <?php if (isset($_GET['modal'])): ?>
    <div class="modal-backdrop-custom"></div>
    <?php endif; ?>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php?view=home">
                <i class="bi bi-intersect me-2 text-primary"></i>
                <span class="fw-bold">EventFlow</span>
            </a>
            <button class="navbar-toggler border-0" type="button" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link px-3 <?= $currentView === 'home' ? 'active' : '' ?>" href="index.php?view=home">Home</a>
                    </li>
                    <?php if (!$user): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="index.php?view=home#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3" href="index.php?view=home#contact">Contact</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0 d-flex align-items-center gap-2 flex-wrap">
                        <a href="index.php?view=<?= $currentView ?>&modal=login" class="btn btn-outline-light btn-sm px-3 rounded-pill">Login</a>
                        <a href="index.php?view=<?= $currentView ?>&modal=register" class="btn btn-primary btn-sm px-3 rounded-pill">Sign Up</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item dropdown px-2">
                        <a class="nav-link position-relative dropdown-toggle hide-caret" href="#" role="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="event.preventDefault(); bootstrap.Dropdown.getOrCreateInstance(this).toggle();">
                            <i class="bi bi-bell fs-5"></i>
                            <?php if ($totalAlerts > 0): ?>
                                <span class="position-absolute top-1 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.5rem; padding: 0.25rem 0.4rem;">
                                    <?= $totalAlerts ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 bg-dark py-0 overflow-hidden notif-dropdown" aria-labelledby="notifDropdown">
                            <li class="p-3 border-bottom border-secondary border-opacity-25 bg-secondary bg-opacity-10">
                                <div class="d-flex align-items-center justify-content-between">
                                    <h6 class="mb-0 fw-bold text-white d-flex align-items-center">
                                        <i class="bi bi-bell-fill me-2 text-primary"></i> Notifications Center
                                    </h6>
                                    <form action="backend/notifications.php" method="POST" class="m-0">
                                        <input type="hidden" name="action" value="mark_all_read">
                                        <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                        <button type="submit" class="btn btn-link p-0 text-primary x-small text-decoration-none hover-white fw-bold">Mark all read</button>
                                    </form>
                                </div>
                            </li>
                            <li class="p-0">
                                <div class="custom-scrollbar" style="max-height: 400px; overflow-y: auto;">
                                    <?php if ($user['role'] === 'admin'): 
                                        $pendingEvents = get_pending_events();
                                        if (!empty($pendingEvents)):
                                    ?>
                                        <div class="p-3 bg-primary bg-opacity-5 border-bottom border-secondary border-opacity-10">
                                            <div class="d-flex flex-column gap-2">
                                                <?php foreach ($pendingEvents as $event): ?>
                                                    <div class="glass-card p-2 border-primary border-opacity-25 mb-1">
                                                        <a href="index.php?view=<?= $currentView ?>&modal=edit_event&eventId=<?= $event['id'] ?>" class="text-decoration-none d-block hover-scale transition mb-2">
                                                            <div class="d-flex align-items-center">
                                                                <img src="<?= htmlspecialchars($event['image_url']) ?>" class="rounded-2 me-2" width="35" height="35" style="object-fit:cover">
                                                                <div class="overflow-hidden">
                                                                    <h6 class="mb-0 fw-bold x-small text-truncate text-white"><?= htmlspecialchars($event['title']) ?></h6>
                                                                    <span class="x-small text-secondary" style="font-size: 0.6rem;">From: <?= explode('@', $event['organizer_email'])[0] ?></span>
                                                                </div>
                                                            </div>
                                                        </a>
                                                        <div class="d-flex gap-1">
                                                            <form action="backend/events.php" method="POST" class="flex-grow-1">
                                                                <input type="hidden" name="action" value="approve">
                                                                <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                                                <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                                                <button type="submit" class="btn btn-xs btn-success w-100 py-1 fw-bold" style="font-size: 0.65rem;">Approve</button>
                                                            </form>
                                                            <form action="backend/events.php" method="POST" class="flex-grow-1">
                                                                <input type="hidden" name="action" value="decline">
                                                                <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                                                <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                                                <button type="submit" class="btn btn-xs btn-outline-danger w-100 py-1 fw-bold" style="font-size: 0.65rem;">Decline</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; endif; ?>

                                    <?php if (empty($notifications)): ?>
                                        <div class="text-center py-4 px-3">
                                            <i class="bi bi-mailbox fs-2 text-secondary opacity-25 mb-2 d-block"></i>
                                            <p class="text-secondary x-small mb-0">No new alerts yet.</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($notifications as $notif): 
                                            $notifLink = '#';
                                            if (!empty($notif['event_id'])) {
                                                $view = ($user['role'] === 'admin') ? 'analytics_admin' : $currentView;
                                                $mType = ($user['role'] === 'joiner') ? 'view_event' : 'edit_event';
                                                $notifLink = "index.php?view=$view&modal=$mType&eventId=" . $notif['event_id'];
                                            }
                                        ?>
                                            <div class="dropdown-item bg-transparent border-bottom border-secondary border-opacity-10 p-3 white-space-normal">
                                                <div class="d-flex align-items-start justify-content-between">
                                                    <div class="pe-3 overflow-hidden flex-grow-1">
                                                        <form action="backend/notifications.php" method="POST" class="m-0">
                                                            <input type="hidden" name="action" value="<?= !empty($notif['event_id']) ? 'read' : 'dismiss' ?>">
                                                            <input type="hidden" name="notificationId" value="<?= $notif['id'] ?>">
                                                            <input type="hidden" name="eventId" value="<?= $notif['event_id'] ?? '' ?>">
                                                            <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                                            <a href="<?= $notifLink ?>" class="text-decoration-none d-block w-100 hover-scale transition">
                                                                <p class="mb-1 x-small <?= !$notif['is_read'] ? 'text-white fw-bold' : 'text-secondary' ?> fw-normal lh-sm"><?= $notif['message'] ?></p>
                                                                <span class="text-secondary opacity-50" style="font-size: 0.6rem;"><?= date('M d, H:i', strtotime($notif['created_at'])) ?></span>
                                                            </a>
                                                        </form>
                                                    </div>
                                                    <form action="backend/notifications.php" method="POST">
                                                        <input type="hidden" name="action" value="dismiss">
                                                        <input type="hidden" name="notificationId" value="<?= $notif['id'] ?>">
                                                        <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                                        <button type="submit" class="btn btn-link text-secondary p-0 shadow-none hover-white"><i class="bi bi-x-lg x-small"></i></button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <hr class="dropdown-divider border-secondary border-opacity-10">
                                    <div class="p-2 text-center">
                                        <a href="index.php?view=<?= $currentView ?>&modal=notificationCenter" class="btn btn-sm btn-link text-primary text-decoration-none fw-bold small">
                                            <i class="bi bi-view-list me-1"></i> View all alerts
                                        </a>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="event.preventDefault(); bootstrap.Dropdown.getOrCreateInstance(this).toggle();">
                            <img src="<?= $userAvatar ?>" class="rounded-circle me-2 object-fit-cover" width="32" height="32" style="border: 1px solid rgba(255,255,255,0.2);">
                            <span><?= htmlspecialchars($user['name']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0" aria-labelledby="profileDropdown">
                            <li><a class="dropdown-item" href="index.php?view=<?= $currentView ?>&modal=profile"><i class="bi bi-person-gear me-2"></i>Profile Settings</a></li>
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li><a class="dropdown-item text-danger" href="backend/auth.php?action=logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Global Toast notification will be triggered by JS if flash exists -->

    <!-- Main Content Area -->
    <main id="app-container">
        <?php 
        $isDashboard = strpos($currentView, 'dashboard') !== false || ($user && in_array($currentView, ['events', 'calendar', 'analytics_admin', 'admin_users', 'admin_past_events']));
        
        if ($isDashboard): ?>
            <div class="dashboard-layout">
                <aside class="dashboard-sidebar collapsible-sidebar">
                    <div class="sidebar-header mb-5">
                        <div class="d-flex align-items-center mb-4 pb-2 px-2 cursor-pointer sidebar-content" onclick="window.location.href='index.php?view=<?= $currentView ?>&modal=profile'">
                            <img src="<?= $userAvatar ?>" class="rounded-circle me-3 object-fit-cover sidebar-avatar" width="48" height="48" style="border: 2px solid rgba(255,255,255,0.1);">
                            <div class="overflow-hidden sidebar-text">
                                <?php if ($user['role'] === 'joiner'): ?>
                                    <h2 class="fw-bold fs-5 mb-0">Hi, <span><?= explode(' ', $user['name'])[0] ?>!</span></h2>
                                    <p class="text-secondary small mb-0">Joiner Dashboard</p>
                                <?php elseif ($user['role'] === 'organizer'): ?>
                                    <h2 class="fw-bold fs-5 mb-0">Organizer Hub</h2>
                                    <p class="text-secondary small mb-0"><?= htmlspecialchars($user['name']) ?></p>
                                <?php elseif ($user['role'] === 'admin'): ?>
                                    <h2 class="fw-bold fs-5 mb-0">Admin Console</h2>
                                    <p class="text-secondary small mb-0">System Oversight</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <nav class="sidebar-nav">
                        <div class="sidebar-label sidebar-text">Main Menu</div>
                        <div class="sortable-nav-items">
                            <a href="index.php?view=home" class="nav-link <?= $currentView === 'home' ? 'active' : '' ?>" draggable="true" data-order="1" style="--icon-index: 0;">
                                <i class="bi bi-house-door nav-icon"></i> 
                                <span class="sidebar-text">Home</span>
                            </a>
                            <a href="index.php?view=events" class="nav-link <?= $currentView === 'events' ? 'active' : '' ?>" draggable="true" data-order="2" style="--icon-index: 1;">
                                <i class="bi bi-compass nav-icon"></i> 
                                <span class="sidebar-text">Explore Events</span>
                            </a>
                            <a href="index.php?view=calendar" class="nav-link <?= $currentView === 'calendar' ? 'active' : '' ?>" draggable="true" data-order="3" style="--icon-index: 2;">
                                <i class="bi bi-calendar3 nav-icon"></i> 
                                <span class="sidebar-text">Calendar</span>
                            </a>
                            <a href="index.php?view=<?= $user['role'] === 'admin' ? 'dashboard_admin' : ($user['role'] === 'organizer' ? 'dashboard_organizer' : 'dashboard_joiner') ?>" class="nav-link <?= strpos($currentView, 'dashboard') !== false ? 'active' : '' ?>" draggable="true" data-order="4" style="--icon-index: 3;">
                                <i class="bi bi-grid-1x2 nav-icon"></i> 
                                <span class="sidebar-text">Dashboard</span>
                            </a>
                            
                            <?php if ($user && $user['role'] === 'admin'): ?>
                            <a href="index.php?view=analytics_admin" class="nav-link <?= $currentView === 'analytics_admin' ? 'active' : '' ?>" draggable="true" data-order="5" style="--icon-index: 4;">
                                <i class="bi bi-graph-up-arrow nav-icon"></i> 
                                <span class="sidebar-text">Analytics</span>
                            </a>
                            <a href="index.php?view=admin_users" class="nav-link <?= $currentView === 'admin_users' ? 'active' : '' ?>" draggable="true" data-order="6" style="--icon-index: 5;">
                                <i class="bi bi-people nav-icon"></i> 
                                <span class="sidebar-text">Users</span>
                            </a>
                            <a href="index.php?view=admin_past_events" class="nav-link <?= $currentView === 'admin_past_events' ? 'active' : '' ?>" draggable="true" data-order="7" style="--icon-index: 6;">
                                <i class="bi bi-archive nav-icon"></i> 
                                <span class="sidebar-text">Past Events</span>
                            </a>
                            <?php endif; ?>
                        </div>

                        <div class="sidebar-label sidebar-text">Account</div>
                        <div class="sortable-nav-items">
                            <a href="backend/auth.php?action=logout" class="nav-link text-danger" draggable="true" data-order="10" style="--icon-index: 0;">
                                <i class="bi bi-box-arrow-right nav-icon"></i> 
                                <span class="sidebar-text">Logout</span>
                            </a>
                        </div>
                    </nav>
                </aside>
                <div class="dashboard-content">
        <?php endif; ?>

        <?php 
        switch ($currentView) {
            case 'home': include 'views/home.php'; break;
            case 'events': include 'views/events.php'; break;
            case 'calendar': include 'views/calendar.php'; break;
            case 'dashboard_joiner':
                include 'views/dashboard_joiner.php';
                break;
            case 'dashboard_organizer':
                include 'views/dashboard_organizer.php';
                break;
            case 'dashboard_admin':
                include 'views/dashboard_admin.php';
                break;
            case 'analytics_admin':
                include 'views/analytics_admin.php';
                break;
            case 'admin_users':
                include 'views/admin_users.php';
                break;
            case 'admin_past_events':
                include 'views/admin_past_events.php';
                break;
            default: include 'views/home.php';
        }
        ?>

        <?php if ($isDashboard): ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="py-5 mt-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <div class="d-flex align-items-center justify-content-center justify-content-md-start mb-3">
                        <i class="bi bi-intersect me-2 text-primary fs-3"></i>
                        <span class="fw-bold fs-4 text-white">EventFlow</span>
                    </div>
                    <p class="text-secondary small">Revolutionizing event management with seamless experiences.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <div class="social-links mb-3">
                        <a href="#" class="text-secondary me-3 fs-5"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="text-secondary me-3 fs-5"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-secondary fs-5"><i class="bi bi-linkedin"></i></a>
                    </div>
                    <p class="text-secondary small mb-0">&copy; <?= date('Y') ?> EventFlow. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Auth Modal (Logic-driven Overlay) -->
    <?php if (isset($_GET['modal']) && in_array($_GET['modal'], ['login', 'register'])): 
        $modalMode = $_GET['modal'];
        $isLogin = $modalMode === 'login';
    ?>
    <div class="modal modal-logic fade show" style="display: block;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content overflow-hidden border-0 bg-dark text-white">
                <div class="modal-header border-0 pb-0 d-flex align-items-center">
                    <a href="index.php?view=<?= $currentView ?>" class="btn-close btn-close-white ms-0 me-auto"></a>
                </div>
                <div class="modal-body p-4 p-md-5 pt-2">
                    <div class="text-center mb-4">
                        <i class="bi bi-intersect text-primary fs-1 mb-2"></i>
                        <h3 class="fw-bold"><?= $isLogin ? 'Welcome' : 'Create Account' ?></h3>
                        <p class="text-secondary"><?= $isLogin ? 'Sign in to your account' : 'Join our event community' ?></p>
                    </div>

                    <!-- Flash alerts within modals removed in favor of global toasts -->
                    <form action="backend/auth.php" method="POST" id="authForm" onsubmit="return validateForm()">
                        <input type="hidden" name="action" id="authAction" value="<?= $modalMode ?>">
                        <?php if (!$isLogin): ?>
                        <div id="fullNameGroup" class="mb-3">
                            <label class="form-label small text-secondary">Full Name</label>
                            <input type="text" name="fullName" id="registerFullName" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" placeholder="John Doe" required>
                        </div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Email Address</label>
                            <input type="email" name="email" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" placeholder="name@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Password</label>
                            <div class="input-group overflow-hidden" style="border-radius: 12px;">
                                <input type="password" name="password" id="loginPassword" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" placeholder="••••••••" required>
                                <button type="button" class="password-toggle" onclick="togglePasswordVisibility('loginPassword', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <?php if (!$isLogin): ?>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Confirm Password</label>
                            <div class="input-group overflow-hidden" style="border-radius: 12px;">
                                <input type="password" name="confirmPassword" id="registerConfirmPassword" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" placeholder="••••••••" required>
                                <button type="button" class="password-toggle" onclick="togglePasswordVisibility('registerConfirmPassword', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div id="passwordMatchFeedback" class="form-text mt-1 x-small fw-bold" style="display: none;"></div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small text-secondary">Sign up as</label>
                            <select name="role" id="registerRole" class="form-select bg-secondary bg-opacity-10 border-0 text-white p-3 shadow-none" onchange="toggleRegistrationFields()">
                                <option value="joiner" class="bg-dark" selected>Joiner</option>
                                <option value="admin" class="bg-dark">Admin/Organizer</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-pill mb-3"><?= $isLogin ? 'Login' : 'Register' ?></button>
                        <div class="text-center">
                            <p class="small text-secondary mb-0">
                                <?= $isLogin ? "Don't have an account?" : "Already have an account?" ?> 
                                <a href="index.php?view=<?= $currentView ?>&modal=<?= $isLogin ? 'register' : 'login' ?>" class="text-primary text-decoration-none fw-bold">
                                    <?= $isLogin ? "Register" : "Login" ?>
                                </a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Profile Settings Modal -->
    <?php if (isset($_GET['modal']) && $_GET['modal'] === 'profile' && $user): ?>
    <div class="modal modal-logic fade show" style="display: block;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content overflow-hidden border-0 bg-dark text-white shadow-lg" style="border-radius: 20px; border: 1px solid rgba(255,255,255,0.1) !important;">
                <div class="modal-header border-0 pb-0 d-flex align-items-center">
                    <a href="index.php?view=<?= $currentView ?>" class="btn-close btn-close-white ms-0 me-auto"></a>
                </div>
                <div class="modal-body p-4 p-md-5 pt-2">
                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block mb-3 profile-avatar-container">
                            <img src="<?= $userAvatar ?>" id="profilePreview" class="rounded-circle shadow-lg object-fit-cover" width="120" height="120" style="border: 4px solid var(--primary);">
                            
                            <?php if ($user['role'] === 'joiner'): ?>
                            <label for="profilePicInput" class="position-absolute bottom-0 end-0 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-lg border border-3 border-dark cursor-pointer animate-alert-pop" style="width: 40px; height: 40px; transform: translate(10%, 10%);">
                                <i class="bi bi-camera-fill fs-5"></i>
                            </label>
                            <?php endif; ?>
                        </div>
                        <h3 class="fw-bold">Profile Settings</h3>
                        <?php if ($user['role'] !== 'joiner'): ?>
                        <p class="text-secondary small">Keep your information up to date</p>
                        <?php endif; ?>
                    </div>

                    <?php 
                    $isRestricted = false; // Restored editing for all roles as per user feedback
                    $inputsReadOnly = $isRestricted; 
                    $inputClass = $inputsReadOnly ? 'bg-secondary bg-opacity-5 text-white cursor-not-allowed' : 'bg-secondary bg-opacity-10 text-white';
                    ?>
                    <form action="backend/auth.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="currentView" value="<?= $currentView ?>">
                        
                        <?php if (!$isRestricted): ?>
                        <input type="file" name="profilePic" id="profilePicInput" class="d-none" accept="image/*" onchange="previewImage(this)">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-bold text-uppercase">Full Name</label>
                            <input type="text" name="fullName" class="form-control <?= $inputClass ?> border-0 p-3" value="<?= htmlspecialchars($user['name']) ?>" <?= $inputsReadOnly ? 'readonly' : 'required' ?>>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-bold text-uppercase">Email Address</label>
                            <input type="email" name="email" class="form-control <?= $inputClass ?> border-0 p-3" value="<?= htmlspecialchars($user['email']) ?>" <?= $inputsReadOnly ? 'readonly' : 'required' ?>>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary fw-bold text-uppercase">Password</label>
                            <div class="input-group overflow-hidden" style="border-radius: 12px;">
                                <input type="password" id="profilePassword" class="form-control <?= $inputClass ?> border-0 p-3" value="••••••••" readonly>
                                <button type="button" class="password-toggle" onclick="togglePasswordVisibility('profilePassword', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <?php if ($user['role'] === 'joiner'): ?>
                            <!-- Informational alert removed by user request -->
                        <?php elseif (!$isRestricted): ?>
                            <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold mb-3 shadow-lg">Save Changes</button>
                        <?php else: ?>
                            <div class="alert alert-info bg-primary bg-opacity-10 border-0 text-primary small py-2 px-3 rounded-3 mb-3">
                                <i class="bi bi-info-circle me-2"></i>Profile editing is restricted for <?= ucfirst($user['role']) ?> role.
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Create/Edit Event Modal -->
    <?php 
    $modalType = $_GET['modal'] ?? '';
    $eventId = $_GET['eventId'] ?? null;
    $editEvent = ($eventId) ? get_event_by_id($eventId) : null;
    
    // Role-Based Access Control (RBAC) Logic
    $canEdit = $user && (($user['role'] === 'admin') || ($user['role'] === 'organizer' && $editEvent && $editEvent['organizer_email'] === $user['email']));
    
    $isEdit = ($modalType === 'edit_event' && $canEdit);
    $isView = ($modalType === 'view_event' || ($modalType === 'edit_event' && !$canEdit));
    $isCreate = ($modalType === 'create_event' && $user['role'] !== 'joiner');
    
    if (($isCreate || (($isEdit || $isView) && $editEvent)) && $user): 
        $actionTitle = $isView ? 'Event Details' : ($isEdit ? 'Edit Event' : 'Create New Event');
        $submitText = $isEdit ? 'Save Changes' : 'Create Event';
        $formAction = $isEdit ? 'update' : ($isCreate ? 'create' : '');
    ?>
        <div class="modal modal-logic fade show" style="display: block;" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <?php if (!$isView): ?>
                <form action="backend/events.php" method="POST" enctype="multipart/form-data" style="display:contents;">
                <?php endif; ?>
                <div class="modal-content bg-dark text-white border-0 shadow-lg">
                    <div class="modal-header border-secondary border-opacity-25 d-flex align-items-center justify-content-between p-3">
                        <div class="d-flex align-items-center">
                            <a href="index.php?view=<?= $currentView ?>" class="btn btn-dark bg-opacity-50 rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm hover-scale" style="width: 40px; height: 40px; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="bi bi-arrow-left text-white fs-5"></i>
                            </a>
                            <h5 class="modal-title fw-bold mb-0 text-white"><?= $actionTitle ?></h5>
                        </div>
                        <a href="index.php?view=<?= $currentView ?>" class="btn-close btn-close-white shadow-none" title="Close"></a>
                    </div>
                    <div class="modal-body p-4">
                        <?php if (!$isView): ?>
                        <input type="hidden" name="action" value="<?= $formAction ?>">
                        <input type="hidden" name="currentView" value="<?= $currentView ?>">
                        <?php if ($isEdit): ?>
                            <input type="hidden" name="eventId" value="<?= $editEvent['id'] ?>">
                            <div id="removedImagesContainer"></div>
                        <?php endif; ?>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label small text-secondary">Event Title</label>
                                <input type="text" name="eventTitle" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" placeholder="The Next Big Thing" value="<?= $isEdit || $isView ? htmlspecialchars($editEvent['title']) : '' ?>" <?= $isView ? 'readonly' : 'required' ?>>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small text-secondary">Date</label>
                                <input type="date" name="eventDate" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" value="<?= $isEdit || $isView ? $editEvent['date'] : date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" max="9999-12-31" <?= $isView ? 'readonly' : 'required' ?>>
                                <div class="form-text text-secondary x-small mt-1">Please use a 4-digit year format (YYYY).</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small text-secondary">Location</label>
                                <input type="text" name="eventLocation" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" placeholder="Virtual or City, Venue" value="<?= $isEdit || $isView ? htmlspecialchars($editEvent['location']) : '' ?>" <?= $isView ? 'readonly' : 'required' ?>>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label small text-secondary">Description</label>
                                <textarea name="eventDescription" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" rows="3" placeholder="Tell us about your event..." <?= $isView ? 'readonly' : 'required' ?>><?= $isEdit || $isView ? htmlspecialchars($editEvent['description']) : '' ?></textarea>
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="row gx-3">
                                    <?php if (!$isView): ?>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small text-secondary fw-bold text-uppercase">Event Logo</label>
                                        <input type="file" id="eventLogoInput" name="eventLogo" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-2" accept="image/*" onchange="previewLogo(this)">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small text-secondary fw-bold text-uppercase">Event Gallery</label>
                                        <input type="file" id="eventImagesInput" name="eventImages[]" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-2" accept="image/*" multiple onchange="previewGallery(this)" <?= $isCreate ? 'required' : '' ?>>
                                    </div>
                                    <?php endif; ?>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small text-secondary fw-bold text-uppercase">Start Time</label>
                                        <input type="time" name="eventTime" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" value="<?= $isEdit || $isView ? ($editEvent['event_time'] ?? '00:00') : '00:00' ?>" <?= $isView ? 'readonly' : 'required' ?>>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small text-secondary fw-bold text-uppercase">End Time</label>
                                        <input type="time" name="eventFinishedTime" class="form-control bg-secondary bg-opacity-10 border-0 text-white p-3" value="<?= $isEdit || $isView ? ($editEvent['event_finished_time'] ?? '00:00') : '00:00' ?>" <?= $isView ? 'readonly' : 'required' ?>>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small text-secondary fw-bold text-uppercase">Target Participants</label>
                                        <select name="targetParticipants" class="form-select bg-secondary bg-opacity-10 border-0 text-white p-3" <?= $isView ? 'disabled' : '' ?>>
                                            <?php 
                                            $currentVal = $isEdit || $isView ? ($editEvent['target_participants'] ?? '') : '';
                                            $options = ['10', '25', '50', '100', '250', '500', '1000', 'Unlimited'];
                                            foreach($options as $opt): ?>
                                                <option value="<?= $opt ?>" <?= $currentVal == $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div id="mainImagePreviewContainer" class="mt-3 d-none">
                                    <h6 class="small text-secondary mb-2">Selected Logo:</h6>
                                    <div id="mainLogoPreview" class="mb-3"></div>
                                    <h6 class="small text-secondary mb-2">Selected Gallery (<span id="galleryCount">0</span> images):</h6>
                                    <div id="mainGalleryPreviewGrid" class="d-flex flex-wrap gap-2"></div>
                                </div>
                                <?php if ($isEdit && !empty($editEvent['gallery'])): ?>
                                <div class="mt-3">
                                    <label class="form-label small text-secondary d-block mb-2">Current Event Gallery</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php 
                                        $currentLogo = $editEvent['image_url'] ?? '';
                                        if ($currentLogo && !in_array($currentLogo, $editEvent['gallery'])) {
                                            $galleryWithLogo = array_merge([$currentLogo], $editEvent['gallery']);
                                        } else {
                                            $galleryWithLogo = $editEvent['gallery'];
                                        }
                                        foreach ($galleryWithLogo as $img): ?>
                                            <div class="position-relative d-inline-block shadow-sm" style="width:60px; height:60px;">
                                                <img src="<?= htmlspecialchars($img) ?>" class="rounded-3 border border-secondary border-opacity-25 w-100 h-100" style="object-fit: cover; cursor:pointer;" onclick="openLightbox('<?= htmlspecialchars($img) ?>')">
                                                <?php if (!$isView): ?>
                                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 18px; height: 18px; z-index: 10;" onclick="removeExistingImage('<?= htmlspecialchars($img) ?>', this.parentElement)">
                                                    <i class="bi bi-x" style="font-size: 0.7rem;"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="form-text text-secondary x-small mt-1">Click any image to view it.</div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary border-opacity-10 d-flex align-items-center justify-content-between p-4">
                        <a href="index.php?view=<?= $currentView ?>" class="btn btn-outline-secondary px-4 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-arrow-left me-2"></i>Back
                        </a>
                        <?php if (!$isView): ?>
                        <button type="submit" class="btn btn-primary px-5 py-3 rounded-pill fw-bold shadow-lg">
                            <i class="bi bi-floppy me-2"></i><?= $submitText ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$isView): ?>
                </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['modal']) && $_GET['modal'] === 'notificationCenter' && $user): ?>
    <div class="modal modal-logic fade show" style="display: block;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content bg-dark text-white border-0 shadow-lg" style="border-radius: 20px; border: 1px solid rgba(255,255,255,0.1) !important;">
                <div class="modal-header border-secondary border-opacity-10 p-4 d-flex align-items-center">
                    <a href="index.php?view=<?= $currentView ?>" class="btn-close btn-close-white ms-0 me-3"></a>
                    <h5 class="modal-title fw-bold d-flex align-items-center mb-0">
                        <i class="bi bi-bell-fill me-2 text-primary"></i> Notification Center
                    </h5>
                    <div class="d-flex align-items-center gap-3 ms-auto">
                        <form action="backend/notifications.php" method="POST" class="m-0">
                            <input type="hidden" name="action" value="mark_all_read">
                            <input type="hidden" name="currentView" value="<?= $currentView ?>">
                            <button type="submit" class="btn btn-sm btn-link text-primary text-decoration-none p-0 fw-bold small">Mark all as read</button>
                        </form>
                    </div>
                </div>
                <div class="modal-body p-0">
                    <div class="custom-scrollbar" style="max-height: 60vh; overflow-y: auto;">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-5 px-4">
                                <i class="bi bi-mailbox2 fs-1 text-secondary opacity-25 mb-3 d-block"></i>
                                <h5 class="text-secondary fw-bold">All caught up!</h5>
                                <p class="text-secondary small mb-0">You don't have any notifications at the moment.</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush bg-transparent">
                                <?php foreach ($notifications as $n): 
                                    $n_link = !empty($n['event_id']) ? 
                                        (($user['role'] === 'joiner') ? "index.php?view=events" : "index.php?view=$currentView&modal=edit_event&eventId=" . $n['event_id']) : 
                                        "javascript:void(0)";
                                ?>
                                    <div class="list-group-item bg-transparent border-secondary border-opacity-10 p-4 hover-bg-white-5 transition position-relative <?= !$n['is_read'] ? 'bg-primary bg-opacity-5' : '' ?>">
                                        <div class="d-flex align-items-start justify-content-between">
                                            <div class="pe-4 flex-grow-1">
                                                <form action="backend/notifications.php" method="POST" class="m-0">
                                                    <input type="hidden" name="action" value="<?= !empty($n['event_id']) ? 'read' : 'dismiss' ?>">
                                                    <input type="hidden" name="notificationId" value="<?= $n['id'] ?>">
                                                    <input type="hidden" name="eventId" value="<?= $n['event_id'] ?? '' ?>">
                                                    <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                                    <button type="submit" class="btn btn-link p-0 text-start text-decoration-none d-block w-100 shadow-none">
                                                        <p class="mb-1 <?= !$n['is_read'] ? 'text-white fw-bold' : 'text-secondary' ?>"><?= $n['message'] ?></p>
                                                        <span class="text-secondary opacity-50 small"><?= date('M d, Y • H:i', strtotime($n['created_at'])) ?></span>
                                                    </button>
                                                </form>
                                            </div>
                                            <form action="backend/notifications.php" method="POST" class="m-0">
                                                <input type="hidden" name="action" value="dismiss">
                                                <input type="hidden" name="notificationId" value="<?= $n['id'] ?>">
                                                <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                                <button type="submit" class="btn btn-link text-secondary p-0 shadow-none hover-white" title="Dismiss">
                                                    <i class="bi bi-x-circle-fill fs-5"></i>
                                                </button>
                                            </form>
                                        </div>
                                        <?php if (!$n['is_read']): ?>
                                            <div class="position-absolute top-0 start-0 h-100 bg-primary shadow-lg" style="width: 4px;"></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-10 p-4">
                    <p class="text-secondary small mb-0 me-auto">Stay updated with your latest event activities.</p>
                    <a href="index.php?view=<?= $currentView ?>" class="btn btn-secondary px-4 rounded-pill fw-bold">Close</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="toast-container toast-container-custom position-fixed end-0 p-3" style="z-index: 9999 !important; max-width: 350px;">
        <div id="authToast" class="toast align-items-center border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" style="min-width: 300px; border-radius: 0.5rem;">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-info-circle me-2"></i> <span id="toastMessage"></span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // --- Navbar Hamburger Toggle (open/close) ---
        document.addEventListener('DOMContentLoaded', function () {
            const toggler = document.querySelector('.navbar-toggler');
            const navbarCollapse = document.getElementById('navbarNav');
            if (!toggler || !navbarCollapse) return;

            // Bootstrap Collapse instance — don't auto-toggle on init
            const bsCollapse = new bootstrap.Collapse(navbarCollapse, { toggle: false });

            // Toggle on hamburger click
            toggler.addEventListener('click', function (e) {
                e.stopPropagation();
                bsCollapse.toggle();
            });

            // Sync aria-expanded with Bootstrap collapse events
            navbarCollapse.addEventListener('show.bs.collapse', function () {
                toggler.setAttribute('aria-expanded', 'true');
            });
            navbarCollapse.addEventListener('hide.bs.collapse', function () {
                toggler.setAttribute('aria-expanded', 'false');
            });

            // Close when clicking outside the navbar
            document.addEventListener('click', function (e) {
                if (navbarCollapse.classList.contains('show') &&
                    !navbarCollapse.contains(e.target) &&
                    !toggler.contains(e.target)) {
                    bsCollapse.hide();
                }
            });

            // Close when a nav-link is clicked on mobile
            navbarCollapse.querySelectorAll('.nav-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 992 && navbarCollapse.classList.contains('show')) {
                        bsCollapse.hide();
                    }
                });
            });
        });

        // Smooth Dashboard Transitions
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarLinks = document.querySelectorAll('.dashboard-sidebar .nav-link:not([href*="auth.php"])');
            const contentArea = document.querySelector('.dashboard-content');
            
            if (!contentArea) return;

            sidebarLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const url = new URL(this.href);
                    const view = url.searchParams.get('view');
                    
                    // Only intercept if we are staying in dashboard
                    if (view && (view.includes('dashboard') || view === 'events' || view === 'calendar' || view === 'analytics_admin' || view === 'admin_users' || view === 'admin_past_events')) {
                        e.preventDefault();
                        
                        // Update active state
                        sidebarLinks.forEach(l => l.classList.remove('active'));
                        this.classList.add('active');
                        
                        // Push to history
                        window.history.pushState({view: view}, '', this.href);
                        
                        // Fetch content
                        loadDashboardContent(this.href);
                    }
                });
            });

            async function loadDashboardContent(url) {
                contentArea.style.opacity = '0.5';
                contentArea.style.transition = 'opacity 0.2s ease';
                
                try {
                    const response = await fetch(url + '&ajax=1');
                    const html = await response.text();
                    
                    // Parse and extract the inner content
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.dashboard-content') || doc.querySelector('#app-container') || doc.body;
                    
                    if (newContent) {
                        contentArea.innerHTML = newContent.innerHTML;
                    }
                    contentArea.style.opacity = '1';
                    
                    // Re-initialize scripts if they were inside the AJAX content
                    const scripts = doc.querySelectorAll('script');
                    scripts.forEach(s => {
                        const newScript = document.createElement('script');
                        if (s.src) {
                            newScript.src = s.src;
                        } else {
                            newScript.textContent = s.textContent;
                        }
                        document.body.appendChild(newScript);
                    });
                } catch (error) {
                    console.error('Failed to load content:', error);
                    window.location.href = url;
                }
            }

            window.addEventListener('popstate', function(e) {
                if (e.state && e.state.view) {
                    loadDashboardContent(window.location.href);
                }
            });
        });

        // --- Real-Time Notifications Polling ---
        let seenNotifications = new Set();
        
        function showNotificationToast(msg) {
            const toastEl = document.getElementById('authToast');
            const toastMsg = document.getElementById('toastMessage');
            if (!toastEl || !toastMsg) return;
            
            toastMsg.innerHTML = msg;
            toastEl.classList.add('bg-primary');
            const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
            toast.show();
        }

        async function checkNewNotifications() {
            try {
                const response = await fetch('backend/get_new_notifications.php');
                if (!response.ok) return;
                
                const notifs = await response.json();
                if (notifs.length > 0) {
                    let hasNew = false;
                    const notifList = document.querySelector('.dropdown-menu div.custom-scrollbar');
                    const emptyState = notifList ? notifList.querySelector('.text-center.py-4') : null;
                    const userRole = document.body.dataset.userRole;

                    notifs.forEach(n => {
                        if (!seenNotifications.has(n.id)) {
                            seenNotifications.add(n.id);
                            
                            // Contextual link building
                            let notifLink = '#';
                            if (n.event_id) {
                                const view = (userRole === 'admin') ? 'analytics_admin' : (new URLSearchParams(window.location.search).get('view') || 'home');
                                const modalParam = (userRole === 'joiner') ? 'view_event' : 'edit_event';
                                notifLink = `index.php?view=${view}&modal=${modalParam}&eventId=${n.event_id}`;
                            }

                            // Show clickable Toast
                            const toastEl = document.getElementById('authToast');
                            const toastMsg = document.getElementById('toastMessage');
                            if (toastEl && toastMsg) {
                                if (n.event_id) {
                                    toastMsg.innerHTML = `
                                        <form action="backend/notifications.php" method="POST" class="m-0">
                                            <input type="hidden" name="action" value="read">
                                            <input type="hidden" name="notificationId" value="${n.id}">
                                            <input type="hidden" name="eventId" value="${n.event_id}">
                                            <input type="hidden" name="currentView" value="${new URLSearchParams(window.location.search).get('view') || 'home'}">
                                            <button type="submit" class="btn-link-form text-white text-decoration-none">${n.message}</button>
                                        </form>`;
                                } else {
                                    toastMsg.innerHTML = n.message;
                                }
                                toastEl.classList.add('bg-primary');
                                const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
                                toast.show();
                            }
                            
                            hasNew = true;

                            // Dynamically add to the notification dropdown list
                            if (notifList) {
                                if (emptyState) emptyState.remove();
                                
                                const li = document.createElement('li');
                                li.className = 'dropdown-item bg-transparent border-bottom border-secondary border-opacity-10 p-3 white-space-normal animate slideIn';
                                const currentViewParam = new URLSearchParams(window.location.search).get('view') || 'home';
                                li.innerHTML = `
                                    <div class="d-flex align-items-start justify-content-between">
                                        <div class="pe-3 overflow-hidden flex-grow-1">
                                            <form action="backend/notifications.php" method="POST" class="m-0">
                                                <input type="hidden" name="action" value="${n.event_id ? 'read' : 'dismiss'}">
                                                <input type="hidden" name="notificationId" value="${n.id}">
                                                <input type="hidden" name="eventId" value="${n.event_id || ''}">
                                                <input type="hidden" name="currentView" value="${currentViewParam}">
                                                <button type="submit" class="btn-link-form d-block hover-scale transition shadow-none">
                                                    <p class="mb-1 x-small text-white fw-bold fw-normal lh-sm">${n.message}</p>
                                                    <span class="text-secondary opacity-50" style="font-size: 0.6rem;">Just now</span>
                                                </button>
                                            </form>
                                        </div>
                                        <form action="backend/notifications.php" method="POST">
                                            <input type="hidden" name="action" value="dismiss">
                                            <input type="hidden" name="notificationId" value="${n.id}">
                                            <input type="hidden" name="currentView" value="${new URLSearchParams(window.location.search).get('view') || 'home'}">
                                            <button type="submit" class="btn btn-link text-secondary p-0 shadow-none hover-white"><i class="bi bi-x-lg x-small"></i></button>
                                        </form>
                                    </div>
                                `;
                                notifList.prepend(li); // Show newest first
                            }
                        }
                    });

                    if (hasNew) {
                        const badge = document.querySelector('.nav-link .badge.bg-danger');
                        if (badge) {
                            let currentTotal = parseInt(badge.innerText) || 0;
                            badge.innerText = currentTotal + 1;
                            badge.classList.remove('d-none');
                        }
                    }
                }
            } catch (err) {
                console.warn('Polling error:', err);
            }
        }

        // Initialize polling if user is logged in
        if (document.body.dataset.userRole !== '') {
            // Initial load of existing unread IDs to prevent double-toast on first check
            fetch('backend/get_new_notifications.php')
                .then(res => res.json())
                .then(notifs => notifs.forEach(n => seenNotifications.add(n.id)));
                
            setInterval(checkNewNotifications, 10000); // Check every 10 seconds
        }
    </script>

    <!-- Global Lightbox Modal -->
    <div class="modal fade" id="globalLightbox" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-header border-0 position-absolute w-100 z-index-1" style="z-index: 1055;">
                    <button type="button" class="btn-close btn-close-white ms-0 me-auto shadow-none" data-bs-dismiss="modal" aria-label="Close" style="background-color: rgba(0,0,0,0.5); padding: 1rem; border-radius: 50%;"></button>
                </div>
                <div class="modal-body p-0 text-center position-relative">
                    <button id="lightboxPrev" class="btn btn-link link-light position-absolute top-50 start-0 translate-middle-y ms-3 d-none shadow-none" style="z-index: 1056; background: rgba(0,0,0,0.3); border-radius: 50%; padding: 0.5rem 0.8rem;" onclick="navigateLightbox(-1)">
                        <i class="bi bi-chevron-left fs-2"></i>
                    </button>
                    
                    <img id="lightboxImage" src="" class="img-fluid rounded-3 shadow-lg" alt="Gallery Image" style="max-height: 90vh;">
                    
                    <button id="lightboxNext" class="btn btn-link link-light position-absolute top-50 end-0 translate-middle-y me-3 d-none shadow-none" style="z-index: 1056; background: rgba(0,0,0,0.3); border-radius: 50%; padding: 0.5rem 0.8rem;" onclick="navigateLightbox(1)">
                        <i class="bi bi-chevron-right fs-2"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global Image Viewer Navigation State
        let currentGallery = [];
        let currentIndex = -1;

        function openLightbox(element) {
            let imageSrc = typeof element === 'string' ? element : element.src;
            const lightboxImg = document.getElementById('lightboxImage');
            
            // Re-detect gallery every time because content might be AJAX loaded
            const galleryId = element.dataset ? element.dataset.gallery : null;
            if (galleryId) {
                currentGallery = Array.from(document.querySelectorAll(`img[data-gallery="${galleryId}"]`));
                currentIndex = currentGallery.indexOf(element);
            } else {
                currentGallery = [];
                currentIndex = -1;
            }

            updateLightboxUI(imageSrc);
            const lightbox = new bootstrap.Modal(document.getElementById('globalLightbox'));
            lightbox.show();
        }

        function navigateLightbox(dir) {
            if (currentGallery.length === 0) return;
            
            currentIndex += dir;
            if (currentIndex < 0) currentIndex = currentGallery.length - 1;
            if (currentIndex >= currentGallery.length) currentIndex = 0;
            
            updateLightboxUI(currentGallery[currentIndex].src);
        }

        function updateLightboxUI(src) {
            document.getElementById('lightboxImage').src = src;
            
            const prevBtn = document.getElementById('lightboxPrev');
            const nextBtn = document.getElementById('lightboxNext');
            
            if (currentGallery.length > 1) {
                prevBtn.classList.remove('d-none');
                nextBtn.classList.remove('d-none');
            } else {
                prevBtn.classList.add('d-none');
                nextBtn.classList.add('d-none');
            }
        }

        // Keyboard Navigation
        document.addEventListener('keydown', function(e) {
            const modal = document.getElementById('globalLightbox');
            if (modal.classList.contains('show')) {
                if (e.key === 'ArrowLeft') navigateLightbox(-1);
                if (e.key === 'ArrowRight') navigateLightbox(1);
            }
        });
        function openPreviewLightbox(element) {
            const img = element.querySelector('img');
            if (img && img.src) {
                openLightbox(img.src);
            }
        }

        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

        function showToast(message, type = 'danger') {
            const toastEl = document.getElementById('authToast');
            const toastMsg = document.getElementById('toastMessage');
            const icon = toastEl.querySelector('.bi');
            
            toastMsg.innerText = message;
            toastEl.classList.remove('bg-danger', 'bg-success');
            toastEl.classList.add('bg-' + type);
            
            icon.className = 'bi me-2 ' + (type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill');
            
            const toast = new bootstrap.Toast(toastEl);
            toast.show();
        }

        function validateForm() {
            const action = document.getElementById('authAction').value;
            if (action === 'register') {
                const password = document.getElementById('loginPassword').value;
                const confirmPassword = document.getElementById('registerConfirmPassword').value;
                
                if (password !== confirmPassword) {
                    showToast('Passwords do not match. Please check and try again.');
                    return false;
                }
            }
            return true;
        }

        // Trigger toast on page load if PHP flash exists
        <?php if ($flash): ?>
        window.addEventListener('DOMContentLoaded', () => {
            showToast("<?= addslashes($flash['message']) ?>", "<?= $flash['type'] ?>");
        });
        <?php endif; ?>

        function previewLogo(input) {
            const mainContainer = document.getElementById('mainImagePreviewContainer');
            const mainPreview = document.getElementById('mainLogoPreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    mainContainer.classList.remove('d-none');
                    mainPreview.innerHTML = `
                        <div class="position-relative d-inline-block" style="width: 80px; height: 80px;">
                            <img src="${e.target.result}" class="rounded-3 shadow-sm border border-secondary border-opacity-25 w-100 h-100" style="object-fit: cover; cursor: pointer;" onclick="openLightbox('${e.target.result}')">
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle p-0 d-flex align-items-center justify-content-center shadow" style="width: 20px; height: 20px; z-index: 10;" onclick="removeLogo(event)">
                                <i class="bi bi-x" style="font-size: 0.8rem;"></i>
                            </button>
                        </div>`;
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                mainPreview.innerHTML = '';
                checkMainContainerEmpty();
            }
        }

        function removeLogo(e) {
            if (e) e.stopPropagation();
            const input = document.getElementById('eventLogoInput');
            input.value = '';
            previewLogo(input);
        }

        function previewGallery(input) {
            const mainContainer = document.getElementById('mainImagePreviewContainer');
            const mainGrid = document.getElementById('mainGalleryPreviewGrid');
            const countSpan = document.getElementById('galleryCount');
            
            mainGrid.innerHTML = '';
            
            if (input.files && input.files.length > 0) {
                mainContainer.classList.remove('d-none');
                countSpan.textContent = input.files.length;
                
                Array.from(input.files).forEach((file, index) => {
                    if (!file.type.startsWith('image/')) return;
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const html = `
                            <div class="position-relative d-inline-block" style="width: 80px; height: 80px;">
                                <img src="${e.target.result}" class="rounded-3 shadow-sm border border-secondary border-opacity-25 w-100 h-100" style="object-fit: cover; cursor: pointer;" onclick="openLightbox('${e.target.result}')">
                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle p-0 d-flex align-items-center justify-content-center shadow" style="width: 20px; height: 20px; z-index: 10;" onclick="removeGalleryImage(event, ${index})">
                                    <i class="bi bi-x" style="font-size: 0.8rem;"></i>
                                </button>
                            </div>`;
                        mainGrid.insertAdjacentHTML('beforeend', html);
                    }
                    reader.readAsDataURL(file);
                });
            } else {
                countSpan.textContent = '0';
                checkMainContainerEmpty();
            }
        }

        function removeGalleryImage(e, indexToRemove) {
            if (e) e.stopPropagation();
            const input = document.getElementById('eventImagesInput');
            const dt = new DataTransfer();
            
            Array.from(input.files).forEach((file, index) => {
                if (index !== indexToRemove) {
                    dt.items.add(file);
                }
            });
            
            input.files = dt.files;
            previewGallery(input);
        }

        function checkMainContainerEmpty() {
            const mainContainer = document.getElementById('mainImagePreviewContainer');
            const logoPreview = document.getElementById('mainLogoPreview');
            const galleryPreview = document.getElementById('mainGalleryPreviewGrid');
            
            if (logoPreview.innerHTML.trim() === '' && galleryPreview.innerHTML.trim() === '') {
                mainContainer.classList.add('d-none');
            }
        }

        function removeExistingImage(imgUrl, element) {
            const container = document.getElementById('removedImagesContainer');
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'removedImages[]';
            input.value = imgUrl;
            container.appendChild(input);
            
            element.remove();
        }

        // Handle AJAX-based navigation
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarLinks = document.querySelectorAll('.sidebar-link');
            const dashboardContent = document.getElementById('dashboard-content');

            if (sidebarLinks.length && dashboardContent) {
                sidebarLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        if (this.getAttribute('href').startsWith('?view=')) {
                            e.preventDefault();
                            const view = new URLSearchParams(this.getAttribute('href')).get('view');
                            
                            // Update active state
                            sidebarLinks.forEach(l => l.classList.remove('active'));
                            this.classList.add('active');

                            // Fetch new content
                            fetch('index.php?view=' + view + '&ajax=1')
                                .then(response => response.text())
                                .then(html => {
                                    dashboardContent.innerHTML = html;
                                    // Clear any stale modals or backdrops from previous PHP render
                                    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
                                    document.querySelectorAll('.modal-logic').forEach(m => {
                                        m.style.setProperty('display', 'none', 'important');
                                    });
                                    document.body.classList.remove('modal-open');
                                    document.body.style.overflow = '';
                                    document.body.style.paddingRight = '';
                                    
                                    // Update URL without reload
                                    history.pushState(null, '', '?view=' + view);
                                });
                        }
                    });
                });
            }
        });

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePreview').src = e.target.result;
                    // Auto-submit for joiners since their save button is removed
                    if (document.body.getAttribute('data-user-role') === 'joiner') {
                         input.closest('form').submit();
                    }
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Real-time password matching
        document.addEventListener('input', function(e) {
            if (e.target.id === 'loginPassword' || e.target.id === 'registerConfirmPassword') {
                const action = document.getElementById('authAction')?.value;
                if (action === 'register') {
                    checkPasswordMatch();
                }
            }
        });

        function checkPasswordMatch() {
            const password = document.getElementById('loginPassword').value;
            const confirmPassword = document.getElementById('registerConfirmPassword').value;
            const feedback = document.getElementById('passwordMatchFeedback');
            
            if (!confirmPassword) {
                feedback.style.display = 'none';
                return;
            }

            feedback.style.display = 'block';
            if (password === confirmPassword) {
                feedback.textContent = 'Passwords match';
                feedback.classList.remove('text-danger');
                feedback.classList.add('text-success');
            } else {
                feedback.textContent = 'Passwords do not match';
                feedback.classList.remove('text-success');
                feedback.classList.add('text-danger');
            }
        }

        function toggleRegistrationFields() {
            const role = document.getElementById('registerRole')?.value;
            const fullNameGroup = document.getElementById('fullNameGroup');
            const fullNameInput = document.getElementById('registerFullName');
            
            if (role === 'admin') {
                if (fullNameGroup) fullNameGroup.style.display = 'none';
                if (fullNameInput) fullNameInput.required = false;
            } else {
                if (fullNameGroup) fullNameGroup.style.display = 'block';
                if (fullNameInput) fullNameInput.required = true;
            }
        }

        
        // Drag and Drop functionality for sidebar navigation
        document.addEventListener('DOMContentLoaded', function() {
            const sortableContainers = document.querySelectorAll('.sortable-nav-items');
            
            sortableContainers.forEach(container => {
                const navItems = container.querySelectorAll('.nav-link[draggable="true"]');
                
                navItems.forEach(item => {
                    item.addEventListener('dragstart', handleDragStart);
                    item.addEventListener('dragend', handleDragEnd);
                    item.addEventListener('dragover', handleDragOver);
                    item.addEventListener('drop', handleDrop);
                    item.addEventListener('dragenter', handleDragEnter);
                    item.addEventListener('dragleave', handleDragLeave);
                });
            });
            
            let draggedElement = null;
            
            function handleDragStart(e) {
                draggedElement = this;
                this.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', this.innerHTML);
                
                // Store the order for reordering
                e.dataTransfer.setData('text/plain', this.dataset.order);
            }
            
            function handleDragEnd(e) {
                this.classList.remove('dragging');
                
                // Remove all drag-over classes
                const allItems = document.querySelectorAll('.sortable-nav-items .nav-link');
                allItems.forEach(item => {
                    item.classList.remove('drag-over');
                });
            }
            
            function handleDragOver(e) {
                if (e.preventDefault) {
                    e.preventDefault();
                }
                e.dataTransfer.dropEffect = 'move';
                return false;
            }
            
            function handleDragEnter(e) {
                if (this !== draggedElement) {
                    this.classList.add('drag-over');
                }
            }
            
            function handleDragLeave(e) {
                this.classList.remove('drag-over');
            }
            
            function handleDrop(e) {
                if (e.stopPropagation) {
                    e.stopPropagation();
                }
                
                if (draggedElement !== this) {
                    // Get the container
                    const container = this.parentNode;
                    
                    // Get all items in the container
                    const allItems = Array.from(container.querySelectorAll('.nav-link[draggable="true"]'));
                    
                    // Get the positions
                    const draggedIndex = allItems.indexOf(draggedElement);
                    const targetIndex = allItems.indexOf(this);
                    
                    // Reorder the items
                    if (draggedIndex < targetIndex) {
                        this.parentNode.insertBefore(draggedElement, this.nextSibling);
                    } else {
                        this.parentNode.insertBefore(draggedElement, this);
                    }
                    
                    // Save the new order to localStorage
                    saveNavOrder(container);
                    
                    // Show success feedback
                    const icon = draggedElement.querySelector('.nav-icon');
                    if (icon) {
                        icon.style.color = '#4ade80';
                        setTimeout(() => {
                            icon.style.color = '';
                        }, 1000);
                    }
                }
                
                return false;
            }
            
            function saveNavOrder(container) {
                const items = container.querySelectorAll('.nav-link[draggable="true"]');
                const order = Array.from(items).map(item => item.dataset.order);
                const containerId = container.classList.contains('sortable-nav-items') ? 'main-menu' : 'account-menu';
                localStorage.setItem(`nav-order-${containerId}`, JSON.stringify(order));
                
                // Update icon indexes after reordering
                items.forEach((item, index) => {
                    item.style.setProperty('--icon-index', index);
                });
            }
            
            function loadNavOrder() {
                const containers = document.querySelectorAll('.sortable-nav-items');
                containers.forEach((container, index) => {
                    const containerId = index === 0 ? 'main-menu' : 'account-menu';
                    const savedOrder = localStorage.getItem(`nav-order-${containerId}`);
                    
                    if (savedOrder) {
                        const order = JSON.parse(savedOrder);
                        const items = Array.from(container.querySelectorAll('.nav-link[draggable="true"]'));
                        
                        // Sort items based on saved order
                        items.sort((a, b) => {
                            const aOrder = order.indexOf(a.dataset.order);
                            const bOrder = order.indexOf(b.dataset.order);
                            return aOrder - bOrder;
                        });
                        
                        // Re-append items in the new order
                        items.forEach((item, index) => {
                            item.style.setProperty('--icon-index', index);
                            container.appendChild(item);
                        });
                    } else {
                        // Set initial icon indexes if no saved order
                        const items = container.querySelectorAll('.nav-link[draggable="true"]');
                        items.forEach((item, index) => {
                            item.style.setProperty('--icon-index', index);
                        });
                    }
                });
            }
            
            // Load saved order on page load
            loadNavOrder();
        });
    </script>
</body>

</html>
