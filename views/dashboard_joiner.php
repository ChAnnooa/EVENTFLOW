<?php
// views/dashboard_joiner.php
if (!$user || $user['role'] !== 'joiner') {
    return;
}

mark_notifications_read($user['email']);
$rsvpEvents = get_user_rsvps($user['email']);
$allEvents = get_all_events();

// Pagination for My Attending Events
$eventsPerPage = 4;
$currentEventPage = isset($_GET['event_page']) ? (int)$_GET['event_page'] : 1;
$totalEvents = count($rsvpEvents);
$totalEventPages = ceil($totalEvents / $eventsPerPage);
$offset = ($currentEventPage - 1) * $eventsPerPage;
$paginatedRsvpEvents = array_slice($rsvpEvents, $offset, $eventsPerPage);

// Filter for discovery (events not joined yet)
$discoveryEvents = array_filter($allEvents, function($e) use ($rsvpEvents) {
    foreach ($rsvpEvents as $r) if ($r['id'] == $e['id']) return false;
    return true;
});
$discoveryEvents = array_slice($discoveryEvents, 0, 3); // Just show top 3

// Calculate stats
$totalJoined = count($rsvpEvents);
$unreadNotifs = count(get_user_notifications($user['email'], true));
$nextEventDate = !empty($rsvpEvents) ? date('M d, Y', strtotime($rsvpEvents[0]['date'])) : 'No upcoming events';
?>

<div class="animate slideIn">
    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-calendar-check text-primary fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $totalJoined ?></h3>
                    <p class="text-secondary small mb-0">Events Joined</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-success bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-clock-history text-success fs-3"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0"><?= $nextEventDate ?></h6>
                    <p class="text-secondary small mb-0">Next Event</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-accent bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-bell text-accent fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $unreadNotifs ?></h3>
                    <p class="text-secondary small mb-0">New Alerts</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content & Discovery -->
    <div class="row">
        <!-- Attending Events -->
        <div class="col-lg-8">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h4 class="fw-bold mb-0 d-flex align-items-center">
                    <i class="bi bi-bookmark-heart me-2 text-accent"></i> My Attending Events <?= date('Y') ?>
                </h4>
            </div>
            
            <?php if (empty($rsvpEvents)): ?>
                <div class="glass-card p-5 text-center">
                    <i class="bi bi-calendar-x fs-1 text-secondary mb-3"></i>
                    <p class="text-secondary">No events joined yet. <a href="index.php?view=events" class="text-primary fw-bold">Explore events</a></p>
                </div>
            <?php else: ?>
                <div class="row g-4" id="joinerRsvpGrid">
                    <?php foreach ($paginatedRsvpEvents as $event): 
                        $endTimeStr = $event['event_finished_time'] ? $event['event_finished_time'] : '23:59:59';
                        $eventEndTimestamp = strtotime($event['date'] . ' ' . $endTimeStr);
                    ?>
                        <div class="col-md-6 joiner-rsvp-card" data-endtime="<?= $eventEndTimestamp ?>">
                            <div class="glass-card p-0 overflow-hidden h-100 border-opacity-10">
                                <img src="<?= htmlspecialchars($event['image_url']) ?>" class="w-100" style="height: 120px; object-fit: cover; cursor: pointer;" onclick="openLightbox(this)" data-gallery="rsvp-<?= $event['id'] ?>" alt="Event Logo">
                                <div class="p-3">
                                    <h6 class="fw-bold mb-1 text-truncate"><?= htmlspecialchars($event['title']) ?></h6>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small text-secondary"><i class="bi bi-calendar-event me-1"></i><?= date('M d, Y', strtotime($event['date'])) ?></span>
                                        <form action="backend/rsvps.php" method="POST">
                                            <input type="hidden" name="action" value="leave">
                                            <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                            <input type="hidden" name="currentView" value="dashboard_joiner">
                                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0">Leave</button>
                                        </form>
                                    </div>
                                    <?php if (!empty($event['gallery'])): ?>
                                    <div class="mt-3">
                                        <label class="small text-secondary fw-bold d-block mb-1" style="font-size: 0.7rem;">Event Gallery</label>
                                        <div class="d-flex gap-2 custom-scrollbar pb-1" style="overflow-x: auto;">
                                            <?php foreach ($event['gallery'] as $img): ?>
                                                <img src="<?= htmlspecialchars($img) ?>" 
                                                     class="rounded-2 border border-secondary border-opacity-25 shadow-sm" 
                                                     style="width: 40px; height: 40px; object-fit: cover; flex-shrink: 0; cursor: pointer;" 
                                                     onclick="openLightbox(this)" 
                                                     data-gallery="rsvp-<?= $event['id'] ?>"
                                                     alt="Gallery Image">
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination Controls -->
                <?php if ($totalEventPages > 1): ?>
                <div class="d-flex justify-content-center mt-4">
                    <nav aria-label="Events pagination">
                        <ul class="pagination pagination-sm mb-0 custom-pagination">
                            <?php if ($currentEventPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link custom-page-link" href="index.php?view=dashboard_joiner&event_page=<?= $currentEventPage - 1 ?>" aria-label="Previous">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($page = 1; $page <= $totalEventPages; $page++): ?>
                                <li class="page-item <?= $page === $currentEventPage ? 'active' : '' ?>">
                                    <a class="page-link custom-page-link" href="index.php?view=dashboard_joiner&event_page=<?= $page ?>"><?= $page ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($currentEventPage < $totalEventPages): ?>
                                <li class="page-item">
                                    <a class="page-link custom-page-link" href="index.php?view=dashboard_joiner&event_page=<?= $currentEventPage + 1 ?>" aria-label="Next">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                
                <style>
                .custom-pagination .page-link {
                    background: rgba(255, 255, 255, 0.1) !important;
                    border: 1px solid rgba(255, 255, 255, 0.2) !important;
                    color: rgba(255, 255, 255, 0.8) !important;
                    padding: 0.5rem 0.75rem !important;
                    margin: 0 0.125rem !important;
                    border-radius: 0.5rem !important;
                    transition: all 0.3s ease !important;
                    backdrop-filter: blur(10px) !important;
                }
                
                .custom-pagination .page-link:hover {
                    background: var(--primary) !important;
                    border-color: var(--primary) !important;
                    color: white !important;
                    transform: translateY(-2px) !important;
                    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3) !important;
                }
                
                .custom-pagination .page-item.active .page-link {
                    background: var(--primary) !important;
                    border-color: var(--primary) !important;
                    color: white !important;
                    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4) !important;
                }
                
                .custom-pagination .page-item.disabled .page-link {
                    background: rgba(255, 255, 255, 0.05) !important;
                    border-color: rgba(255, 255, 255, 0.1) !important;
                    color: rgba(255, 255, 255, 0.3) !important;
                    cursor: not-allowed !important;
                }
                
                .custom-pagination .page-link i {
                    font-size: 0.875rem;
                    font-weight: bold;
                }
                </style>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Discovery Sidebar -->
        <div class="col-lg-4 mt-5 mt-lg-0">
            <h4 class="fw-bold mb-4 d-flex align-items-center">
                <i class="bi bi-compass me-2 text-primary"></i> Discover
            </h4>
            <div class="d-flex flex-column gap-3">
                <?php if (empty($discoveryEvents)): ?>
                    <p class="text-secondary small">No new events found.</p>
                <?php else: ?>
                    <?php foreach ($discoveryEvents as $event): ?>
                        <div class="glass-card p-3 border-primary border-opacity-10">
                            <div class="d-flex align-items-center mb-2">
                                <img src="<?= htmlspecialchars($event['image_url']) ?>" class="rounded-3 me-3" width="40" height="40" style="object-fit:cover; cursor: pointer;" onclick="openLightbox(this.src)" alt="Event Logo">
                                <div class="overflow-hidden">
                                    <h6 class="mb-0 fw-bold small text-truncate"><?= htmlspecialchars($event['title']) ?></h6>
                                    <span class="text-secondary" style="font-size: 0.7rem;"><?= date('M d', strtotime($event['date'])) ?></span>
                                </div>
                            </div>
                            <?php if (!empty($event['gallery'])): ?>
                            <div class="mb-2">
                                <div class="d-flex gap-1 custom-scrollbar pb-1" style="overflow-x: auto;">
                                    <?php foreach ($event['gallery'] as $img): ?>
                                        <img src="<?= htmlspecialchars($img) ?>" 
                                             class="rounded-1 border border-secondary border-opacity-25" 
                                             style="width: 24px; height: 24px; object-fit: cover; flex-shrink: 0; cursor: pointer;" 
                                             onclick="openLightbox(this)" 
                                             data-gallery="discover-<?= $event['id'] ?>"
                                             alt="Gallery Image">
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <form action="backend/rsvps.php" method="POST">
                                <input type="hidden" name="action" value="join">
                                <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                <input type="hidden" name="currentView" value="dashboard_joiner">
                                <button type="submit" class="btn btn-sm btn-outline-primary w-100 rounded-pill py-1 fw-bold">Join Now</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    <a href="index.php?view=events" class="btn btn-link text-primary text-decoration-none small p-0 mt-2">See more events <i class="bi bi-arrow-right"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    function purgeExpiredRsvps() {
        const now = Math.floor(Date.now() / 1000);
        const cards = document.querySelectorAll('.joiner-rsvp-card');
        
        cards.forEach(card => {
            const endTime = parseInt(card.getAttribute('data-endtime'), 10);
            if (endTime && now > endTime) {
                if (card.style.display !== 'none' && !card.classList.contains('fading-out')) {
                    card.classList.add('fading-out');
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.9)';
                    setTimeout(() => { 
                        card.style.display = 'none'; 
                        
                        // Check if all are hidden now
                        const visibleCards = Array.from(cards).filter(c => c.style.display !== 'none');
                        if (visibleCards.length === 0) {
                            const grid = document.getElementById('joinerRsvpGrid');
                            if (grid) {
                                grid.innerHTML = `
                                    <div class="glass-card p-5 text-center w-100">
                                        <i class="bi bi-calendar-x fs-1 text-secondary mb-3"></i>
                                        <p class="text-secondary">No events joined yet. <a href="index.php?view=events" class="text-primary fw-bold">Explore events</a></p>
                                    </div>
                                `;
                            }
                        }
                    }, 500);
                }
            }
        });
    }

    // Check every 10 seconds
    setInterval(purgeExpiredRsvps, 10000);
})();
</script>
