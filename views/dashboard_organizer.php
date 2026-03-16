<?php
// views/dashboard_organizer.php
if (!$user || $user['role'] !== 'organizer') {
    // Already handled by index.php
    return;
}

mark_notifications_read($user['email']);
$myEvents = get_my_events($user['email']);
?>
<div class="animate slideIn">
    <div class="row mb-3 text-white">
        <div class="col-lg-12">
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="fw-bold mb-0 d-flex align-items-center">
                            <i class="bi bi-calendar-check me-2 text-primary"></i> Events I Organized <?= date('Y') ?>
                        </h4>
                        <a href="index.php?view=dashboard_organizer&modal=create_event" class="btn btn-primary rounded-pill px-4 shadow-sm">
                            <i class="bi bi-plus-lg me-2"></i>New Event
                        </a>
                    </div>
                    <div class="row g-3">
                        <?php if (empty($myEvents)): ?>
                            <div class="col-12">
                                <div class="glass-card p-5 text-center">
                                    <i class="bi bi-calendar-x fs-1 text-secondary mb-3"></i>
                                    <p class="text-secondary mb-0">No events created yet. Start by creating your first event!</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($myEvents as $event): ?>
                                <div class="col-md-6 col-lg-4 animate slideIn">
                                    <div class="glass-card p-3 mb-2">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center">
                                                <img src="<?= htmlspecialchars($event['image_url']) ?>" class="rounded-3 me-3" width="40" height="40" style="object-fit:cover; cursor: pointer;" onclick="openLightbox(this)" data-gallery="org-event-<?= $event['id'] ?>" alt="Event Logo">
                                                <div>
                                                    <h6 class="mb-0 fw-bold small text-truncate" style="max-width: 150px;"><?= htmlspecialchars($event['title']) ?></h6>
                                                    <div class="d-flex align-items-center gap-2 mt-1">
                                                        <span class="text-secondary" style="font-size: 0.65rem;"><i class="bi bi-calendar3 me-1"></i><?= date('M d, Y', strtotime($event['date'])) ?></span>
                                                        <span class="badge bg-<?= $event['status'] === 'approved' ? 'success' : 'warning' ?> opacity-75" style="font-size: 0.6rem;"><?= $event['status'] ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <a href="index.php?view=dashboard_organizer&modal=edit_event&eventId=<?= $event['id'] ?>" class="btn btn-sm btn-primary rounded-circle me-3 shadow-sm hover-scale d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Edit Event"><i class="bi bi-pencil" style="font-size: 0.8rem;"></i></a>
                                                <form action="backend/events.php" method="POST">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="eventId" value="<?= $event['id'] ?>">
                                                    <input type="hidden" name="currentView" value="dashboard_organizer">
                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0 me-2"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                        <?php if (!empty($event['gallery'])): ?>
                                        <div class="mt-3 pt-2 border-top border-secondary border-opacity-10">
                                            <label class="small text-secondary fw-bold d-block mb-1" style="font-size: 0.7rem;">Event Gallery</label>
                                            <div class="d-flex gap-2 custom-scrollbar pb-1" style="overflow-x: auto;">
                                                <?php foreach ($event['gallery'] as $img): ?>
                                                    <img src="<?= htmlspecialchars($img) ?>" 
                                                         class="rounded-2 border border-secondary border-opacity-25 shadow-sm" 
                                                         style="width: 36px; height: 36px; object-fit: cover; flex-shrink: 0; cursor: pointer;" 
                                                         onclick="openLightbox(this)" 
                                                         data-gallery="org-event-<?= $event['id'] ?>"
                                                         alt="Gallery Image">
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
