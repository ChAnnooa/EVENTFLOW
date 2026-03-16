<?php
// views/dashboard_admin.php
if (!$user || $user['role'] !== 'admin') {
    // Already handled by index.php
    return;
}

mark_notifications_read($user['email']);
$pendingEvents = get_pending_events();
?>
<div class="animate slideIn">
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-0">
                <h4 class="fw-bold mb-0 d-flex align-items-center text-white">
                    <i class="bi bi-shield-lock me-2 text-primary"></i> Administrative Center <?= date('Y') ?>
            </div>
        </div>
    </div>
    <?php if (!empty($pendingEvents)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-primary bg-primary bg-opacity-10 border-primary border-opacity-25 text-white d-flex align-items-center animate slideIn" role="alert">
                <i class="bi bi-info-circle-fill fs-4 me-3 text-primary"></i>
                <div>
                    <strong>Attention Admin:</strong> You have pending event submissions. Please use your exclusive power to <strong>Approve</strong> or <strong>Decline</strong> these requests to manage the platform's content.
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php 
    require_once 'backend/dashboard_stats.php';
    $stats = get_admin_kpis();
    ?>

    <div class="row g-4 text-white">
        <!-- KPI Summary Cards -->
        <div class="col-md-4 col-lg-4 animate slideIn" style="animation-delay: 0.1s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-calendar-event text-primary fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-total-events"><?= $stats['total_events'] ?></h3>
                    <p class="text-secondary small mb-0">Total Events</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 col-lg-4 animate slideIn" style="animation-delay: 0.2s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-success bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-activity text-success fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-active-events"><?= $stats['active_events'] ?></h3>
                    <p class="text-secondary small mb-0">Active Events</p>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-4 animate slideIn" style="animation-delay: 0.3s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-warning bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-hourglass-split text-warning fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-pending-approvals"><?= $stats['pending_approvals'] ?></h3>
                    <p class="text-secondary small mb-0">Pending Approvals</p>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-4 animate slideIn" style="animation-delay: 0.4s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-info bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-people text-info fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-total-participants"><?= $stats['total_participants'] ?></h3>
                    <p class="text-secondary small mb-0">Total Registered</p>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-4 animate slideIn" style="animation-delay: 0.5s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-danger bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-calendar3-range text-danger fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-ongoing-today"><?= $stats['ongoing_today'] ?></h3>
                    <p class="text-secondary small mb-0">Ongoing Today</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-lg-4 animate slideIn" style="animation-delay: 0.6s">
            <div class="glass-card p-4 d-flex align-items-center">
                <div class="bg-secondary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-clock-history text-secondary fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0" id="stat-past-events"><?= $stats['past_events'] ?></h3>
                    <p class="text-secondary small mb-0">Past Events</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    function updateStats() {
        fetch('backend/api_stats.php')
            .then(r => r.json())
            .then(function(data) {
                if (data.total_events       !== undefined) document.getElementById('stat-total-events').textContent       = data.total_events;
                if (data.active_events      !== undefined) document.getElementById('stat-active-events').textContent      = data.active_events;
                if (data.pending_approvals  !== undefined) document.getElementById('stat-pending-approvals').textContent  = data.pending_approvals;
                if (data.total_participants !== undefined) document.getElementById('stat-total-participants').textContent = data.total_participants;
                if (data.ongoing_today      !== undefined) document.getElementById('stat-ongoing-today').textContent      = data.ongoing_today;
                if (data.past_events        !== undefined) document.getElementById('stat-past-events').textContent        = data.past_events;
            })
            .catch(function() { /* silently ignore network errors */ });
    }

    // Poll every 10 seconds for real-time synchronization
    setInterval(updateStats, 10000);
})();
</script>
