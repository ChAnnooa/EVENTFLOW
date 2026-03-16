<?php
$searchQuery = $_GET['search'] ?? '';
$locationQuery = $_GET['location'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 6;

$events = get_filtered_events($searchQuery, $locationQuery, $page, $limit);
$totalEvents = get_filtered_events_count($searchQuery, $locationQuery);
$totalPages = ceil($totalEvents / $limit);
?>
<section class="<?= $isDashboard ? 'animate slideIn' : 'container pt-0 pb-4 mt-0' ?>">
    <div class="d-flex justify-content-between align-items-center mb-4 <?= $isDashboard ? '' : 'text-white' ?>">
        <div>
            <h2 class="fw-bold fs-1">Explore <span class="text-primary">Events</span></h2>
            <p class="text-secondary">Discover trending gatherings around the world.</p>
        </div>
        <?php if ($user && $user['role'] !== 'joiner'): ?>
            <a href="index.php?view=<?= $currentView ?>&modal=create_event" class="btn btn-primary rounded-pill px-4">
                <i class="bi bi-plus-lg me-2"></i>Create Event
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Filter Bar -->
    <div class="glass-card mb-5 p-3">
        <form action="index.php" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="view" value="<?= $currentView ?>">
            
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary border-opacity-25 text-primary border-end-0 rounded-start-pill ps-4">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="search" class="form-control bg-dark border-secondary border-opacity-25 text-white border-start-0 shadow-none ps-2" placeholder="Search events..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary border-opacity-25 text-primary border-end-0 ps-4">
                        <i class="bi bi-geo-alt"></i>
                    </span>
                    <input type="text" name="location" class="form-control bg-dark border-secondary border-opacity-25 text-white border-start-0 shadow-none ps-2" placeholder="Location..." value="<?= htmlspecialchars($locationQuery) ?>">
                </div>
            </div>
            
            <div class="col-md-3 text-end">
                <button type="submit" class="btn btn-primary rounded-pill w-100 fw-bold">Apply Filters</button>
            </div>
        </form>
    </div>
    
    <div class="row g-4" id="eventsGrid">
        <?php if (empty($events)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-calendar-x fs-1 text-secondary opacity-25 d-block mb-3"></i>
                <h4 class="text-secondary">No events found</h4>
                <p class="text-secondary small">Be the first to create one!</p>
            </div>
        <?php else: ?>
            <?php foreach ($events as $event): 
                $rsvpCount = get_rsvp_count($event['id']);
                $isJoined = $user ? is_user_rsvped($event['id'], $user['email']) : false;
                
                // Calculate strict end timestamp for JS checking 
                // Using 23:59:59 if no end time is specified
                $endTimeStr = $event['event_finished_time'] ? $event['event_finished_time'] : '23:59:59';
                $eventEndTimestamp = strtotime($event['date'] . ' ' . $endTimeStr);
            ?>
                <div class="col-md-6 col-lg-4 animate slideIn event-grid-card" data-endtime="<?= $eventEndTimestamp ?>">
                    <div class="card event-card h-100 overflow-hidden bg-dark text-white border-secondary border-opacity-25 shadow">
                        <img src="<?= htmlspecialchars($event['image_url']) ?>" class="card-img-top" alt="<?= htmlspecialchars($event['title']) ?>" style="height: 200px; object-fit: cover; cursor: pointer;" onclick="openLightbox(this)" data-gallery="event-<?= $event['id'] ?>">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 small fw-bold">
                                    <i class="bi bi-calendar3 me-2"></i><?= date('M d, Y', strtotime($event['date'])) ?>
                                </span>
                                <span class="text-secondary small"><i class="bi bi-people me-1"></i> <?= $rsvpCount ?></span>
                            </div>
                            <h5 class="card-title fw-bold mb-2"><?= htmlspecialchars($event['title']) ?></h5>
                            <p class="text-secondary small mb-4 line-clamp-2"><?= htmlspecialchars($event['description']) ?></p>
                            <div class="row g-2 mb-4">
                                <div class="col-6 d-flex align-items-center">
                                    <i class="bi bi-geo-alt text-primary me-2"></i>
                                    <span class="small text-secondary"><?= htmlspecialchars($event['location']) ?></span>
                                </div>
                                <div class="col-6 d-flex align-items-center">
                                    <i class="bi bi-clock text-primary me-2"></i>
                                    <span class="small text-secondary">
                                        <?= $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'TBA' ?>
                                        <?= $event['event_finished_time'] ? ' - ' . date('h:i A', strtotime($event['event_finished_time'])) : '' ?>
                                    </span>
                                </div>
                                <?php if (!empty($event['target_participants'])): ?>
                                <div class="col-12 d-flex align-items-center mt-2">
                                    <i class="bi bi-people text-primary me-2"></i>
                                    <span class="small text-secondary"><?= htmlspecialchars($event['target_participants']) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($event['gallery'])): ?>
                            <div class="mb-4">
                                <label class="small text-secondary fw-bold d-block mb-2">Event Gallery</label>
                                <div class="d-flex gap-2 custom-scrollbar pb-2" style="overflow-x: auto;">
                                    <?php foreach ($event['gallery'] as $img): ?>
                                        <img src="<?= htmlspecialchars($img) ?>" 
                                             class="rounded-3 border border-secondary border-opacity-25 shadow-sm" 
                                             style="width: 60px; height: 60px; object-fit: cover; flex-shrink: 0; cursor: pointer;" 
                                             onclick="openLightbox(this)" 
                                             data-gallery="event-<?= $event['id'] ?>"
                                             alt="Event image">
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid mt-auto">
                                <?php if (!$user): ?>
                                    <a href="index.php?view=events&modal=login" class="btn btn-primary rounded-pill py-2 text-white w-100">Login to Join</a>
                                <?php elseif ($user['role'] === 'admin' || $user['email'] === $event['organizer_email']): ?>
                                    <div class="d-flex gap-2">
                                        <a href="index.php?view=<?= $currentView ?>&modal=edit_event&eventId=<?= $event['id'] ?>" class="btn btn-primary rounded-pill py-2 flex-grow-1" title="Edit Event">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="backend/events.php" method="POST" class="flex-grow-1">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                            <input type="hidden" name="currentView" value="<?= $currentView ?>">
                                            <button type="submit" class="btn btn-outline-danger rounded-pill py-2 w-100" title="Delete Event">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php elseif ($user['role'] !== 'joiner'): ?>
                                    <button class="btn btn-outline-secondary rounded-pill py-2 w-100" disabled>
                                        <i class="bi bi-info-circle me-2"></i>Admin View
                                    </button>
                                <?php elseif ($isJoined): ?>
                                    <form action="backend/rsvps.php" method="POST">
                                        <input type="hidden" name="action" value="leave">
                                        <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                        <input type="hidden" name="currentView" value="events">
                                        <button type="submit" class="btn btn-success rounded-pill py-2 w-100"><i class="bi bi-check-circle me-2"></i>Going</button>
                                    </form>
                                <?php else: ?>
                                    <form action="backend/rsvps.php" method="POST">
                                        <input type="hidden" name="action" value="join">
                                        <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                        <input type="hidden" name="currentView" value="events">
                                        <button type="submit" class="btn btn-primary rounded-pill py-2 text-white w-100">Join Event</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): 
        // Build base URL for pagination links, preserving search parameters
        $queryParams = $_GET;
        unset($queryParams['page']);
        $baseUrl = 'index.php?' . http_build_query($queryParams) . '&page=';
    ?>
    <div class="d-flex justify-content-center mt-5">
        <nav aria-label="Events pagination">
            <ul class="pagination pagination-sm gap-2">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link bg-dark border-secondary border-opacity-25 text-white rounded-pill px-3 shadow-none <?= ($page <= 1) ? 'opacity-50' : 'hover-primary' ?>" href="<?= $baseUrl . ($page - 1) ?>">Previous</a>
                </li>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= ($i === $page) ? 'active' : '' ?>">
                        <a class="page-link rounded-circle d-flex align-items-center justify-content-center shadow-none <?= ($i === $page) ? 'bg-primary border-primary text-white hover-white' : 'bg-dark border-secondary border-opacity-25 text-white hover-primary' ?>" href="<?= $baseUrl . $i ?>" style="width: 36px; height: 36px;"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                
                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                    <a class="page-link bg-dark border-secondary border-opacity-25 text-white rounded-pill px-3 shadow-none <?= ($page >= $totalPages) ? 'opacity-50' : 'hover-primary' ?>" href="<?= $baseUrl . ($page + 1) ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</section>

<script>
(function() {
    function purgeExpiredEvents() {
        const now = Math.floor(Date.now() / 1000);
        const cards = document.querySelectorAll('.event-grid-card');
        
        cards.forEach(card => {
            const endTime = parseInt(card.getAttribute('data-endtime'), 10);
            if (endTime && now > endTime) {
                // Time has passed! Fade it out smoothly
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
                            const grid = document.getElementById('eventsGrid');
                            if (grid) {
                                grid.innerHTML = `
                                    <div class="col-12 text-center py-5">
                                        <i class="bi bi-calendar-x fs-1 text-secondary opacity-25 d-block mb-3"></i>
                                        <h4 class="text-secondary">No events found</h4>
                                        <p class="text-secondary small">Be the first to create one!</p>
                                    </div>
                                `;
                            }
                        }
                    }, 500);
                }
            }
        });
    }

    // Check every 10 seconds for expired events
    setInterval(purgeExpiredEvents, 10000);
})();
</script>
