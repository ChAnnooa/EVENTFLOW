<?php
// views/admin_past_events.php
if (!$user || $user['role'] !== 'admin') {
    return;
}

require_once 'backend/events.php';
$pastEvents = get_past_events();
$totalPast = count($pastEvents);
?>

<div class="animate slideIn">
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="fw-bold fs-1">Past <span class="text-primary">Events Archive</span></h2>
            <p class="text-secondary">Review and track metrics for completed events on the platform.</p>
        </div>
    </div>

    <!-- Stats Summary -->
    <div class="row g-4 mb-5 text-white">
        <div class="col-md-4 col-lg-3 animate slideIn" style="animation-delay: 0.1s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-archive text-primary fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-total-past"><?= $totalPast ?></h3>
                    <p class="text-secondary small mb-0">Total Archived</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Past Events List -->
    <div class="row" id="past-events-container">
        <?php if (empty($pastEvents)): ?>
            <div class="col-12 text-center py-5">
                <div class="glass-card p-5 border-dashed border-secondary border-opacity-25">
                    <i class="bi bi-calendar-x fs-1 text-secondary opacity-25 d-block mb-3"></i>
                    <h5 class="text-secondary fw-bold">No past events found.</h5>
                    <p class="text-secondary small mb-0">Events will appear here automatically once they are concluded.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($pastEvents as $index => $event): ?>
                <div class="col-md-6 col-xl-4 mb-4 animate slideIn" style="animation-delay: <?= 0.1 * ($index + 1) ?>s">
                    <div class="glass-card overflow-hidden h-100 border-0 shadow-lg hover-scale transition-all">
                        <div class="position-relative">
                            <img src="<?= htmlspecialchars($event['image_url']) ?>" class="w-100" style="height: 200px; object-fit: cover; opacity: 0.6; filter: grayscale(50%);">
                            <div class="position-absolute top-0 end-0 m-3">
                                <span class="badge bg-dark bg-opacity-75 border border-white border-opacity-25 px-3 py-2 rounded-pill small fw-bold">
                                    <i class="bi bi-check-circle-fill text-success me-1"></i> Concluded
                                </span>
                            </div>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2 text-white"><?= htmlspecialchars($event['title']) ?></h5>
                            <div class="d-flex flex-column gap-2 mb-4">
                                <div class="d-flex align-items-center text-secondary small">
                                    <i class="bi bi-calendar-check me-2 text-primary"></i>
                                    <?= date('M d, Y', strtotime($event['date'])) ?>
                                </div>
                                <div class="d-flex align-items-center text-secondary small">
                                    <i class="bi bi-geo-alt me-2 text-primary"></i>
                                    <?= htmlspecialchars($event['location']) ?>
                                </div>
                            </div>
                            <div class="pt-3 border-top border-white border-opacity-10 d-flex justify-content-between align-items-center">
                                <span class="text-secondary x-small fw-bold text-uppercase">Archived</span>
                                <button class="btn btn-sm btn-outline-primary rounded-pill px-4"
                                    onclick='openPastEventModal(<?= htmlspecialchars(json_encode($event), ENT_QUOTES) ?>)'>
                                    <i class="bi bi-eye me-1"></i> View Details
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Read-Only Event Detail Modal -->
<div class="modal fade" id="pastEventDetailModal" tabindex="-1" aria-labelledby="pastEventDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white border border-white border-opacity-10 shadow-lg">
            <div class="modal-header border-bottom border-white border-opacity-10 pb-3">
                <div>
                    <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-25 rounded-pill px-3 py-2 small fw-bold mb-2 d-inline-block">
                        <i class="bi bi-check-circle-fill me-1"></i> Concluded Event
                    </span>
                    <h5 class="modal-title fw-bold text-white mb-0" id="pastEventDetailModalLabel">Event Details</h5>
                </div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <img id="modal-event-img" src="" alt="Event Image" class="w-100 rounded-3" style="max-height: 280px; object-fit: cover; opacity: 0.7; filter: grayscale(40%);">
                </div>
                <h4 class="fw-bold text-white mb-3" id="modal-event-title"></h4>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="glass-card p-3">
                            <p class="text-secondary x-small fw-bold text-uppercase mb-1">Date</p>
                            <p class="text-white mb-0 fw-semibold" id="modal-event-date"></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="glass-card p-3">
                            <p class="text-secondary x-small fw-bold text-uppercase mb-1">Time</p>
                            <p class="text-white mb-0 fw-semibold" id="modal-event-time"></p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="glass-card p-3">
                            <p class="text-secondary x-small fw-bold text-uppercase mb-1">Location</p>
                            <p class="text-white mb-0 fw-semibold" id="modal-event-location"></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="glass-card p-3">
                            <p class="text-secondary x-small fw-bold text-uppercase mb-1">Organizer</p>
                            <p class="text-white mb-0 fw-semibold" id="modal-event-organizer"></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="glass-card p-3">
                            <p class="text-secondary x-small fw-bold text-uppercase mb-1">Target Participants</p>
                            <p class="text-white mb-0 fw-semibold" id="modal-event-participants"></p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="glass-card p-3">
                            <p class="text-secondary x-small fw-bold text-uppercase mb-1">Description</p>
                            <p class="text-secondary mb-0" id="modal-event-description"></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top border-white border-opacity-10">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function openPastEventModal(event) {
    document.getElementById('modal-event-img').src = event.image_url || '';
    document.getElementById('modal-event-title').textContent = event.title || '';
    document.getElementById('modal-event-location').textContent = event.location || '';
    document.getElementById('modal-event-organizer').textContent = event.organizer_email || '';
    document.getElementById('modal-event-participants').textContent = event.target_participants || 'N/A';
    document.getElementById('modal-event-description').textContent = event.description || '';

    // Format date
    const d = new Date(event.date + 'T00:00:00');
    document.getElementById('modal-event-date').textContent = d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });

    // Format time
    function fmtTime(t) {
        if (!t) return null;
        const parts = t.split(':');
        let h = parseInt(parts[0]), m = parseInt(parts[1]);
        const ampm = h >= 12 ? 'PM' : 'AM';
        return `${((h % 12) || 12)}:${String(m).padStart(2, '0')} ${ampm}`;
    }
    const start = fmtTime(event.event_time);
    const end = fmtTime(event.event_finished_time);
    document.getElementById('modal-event-time').textContent = start ? (end ? `${start} \u2013 ${end}` : start) : 'TBA';

    const modal = new bootstrap.Modal(document.getElementById('pastEventDetailModal'));
    modal.show();
}

(function() {
    function formatDate(dateStr) {
        const date = new Date(dateStr + 'T00:00:00');
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>'"]/g, tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag));
    }

    function updatePastEvents() {
        fetch('backend/api_past_events.php')
            .then(r => r.json())
            .then(data => {
                const events = data.events || [];
                document.getElementById('stat-total-past').textContent = events.length;

                const container = document.getElementById('past-events-container');

                if (events.length === 0) {
                    container.innerHTML = `
                        <div class="col-12 text-center py-5">
                            <div class="glass-card p-5 border-dashed border-secondary border-opacity-25">
                                <i class="bi bi-calendar-x fs-1 text-secondary opacity-25 d-block mb-3"></i>
                                <h5 class="text-secondary fw-bold">No past events found.</h5>
                                <p class="text-secondary small mb-0">Events will appear here automatically once they are concluded.</p>
                            </div>
                        </div>`;
                    return;
                }

                let html = '';
                events.forEach((event, index) => {
                    const safeJson = JSON.stringify(event).replace(/'/g, "&#39;");
                    html += `
                        <div class="col-md-6 col-xl-4 mb-4 animate slideIn" style="animation-delay: ${0.1 * (index + 1)}s">
                            <div class="glass-card overflow-hidden h-100 border-0 shadow-lg hover-scale transition-all">
                                <div class="position-relative">
                                    <img src="${escapeHtml(event.image_url)}" class="w-100" style="height: 200px; object-fit: cover; opacity: 0.6; filter: grayscale(50%);">
                                    <div class="position-absolute top-0 end-0 m-3">
                                        <span class="badge bg-dark bg-opacity-75 border border-white border-opacity-25 px-3 py-2 rounded-pill small fw-bold">
                                            <i class="bi bi-check-circle-fill text-success me-1"></i> Concluded
                                        </span>
                                    </div>
                                </div>
                                <div class="p-4">
                                    <h5 class="fw-bold mb-2 text-white">${escapeHtml(event.title)}</h5>
                                    <div class="d-flex flex-column gap-2 mb-4">
                                        <div class="d-flex align-items-center text-secondary small">
                                            <i class="bi bi-calendar-check me-2 text-primary"></i>
                                            ${formatDate(event.date)}
                                        </div>
                                        <div class="d-flex align-items-center text-secondary small">
                                            <i class="bi bi-geo-alt me-2 text-primary"></i>
                                            ${escapeHtml(event.location)}
                                        </div>
                                    </div>
                                    <div class="pt-3 border-top border-white border-opacity-10 d-flex justify-content-between align-items-center">
                                        <span class="text-secondary x-small fw-bold text-uppercase">Archived</span>
                                        <button class="btn btn-sm btn-outline-primary rounded-pill px-4" onclick='openPastEventModal(${safeJson})'>
                                            <i class="bi bi-eye me-1"></i> View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                });

                container.innerHTML = html;
            })
            .catch(error => console.error("Error polling events:", error));
    }

    // Poll every 10 seconds for real-time synchronization
    setInterval(updatePastEvents, 10000);
})();
</script>
