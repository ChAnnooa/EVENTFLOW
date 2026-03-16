<?php
// views/analytics_admin.php
if (!$user || $user['role'] !== 'admin') {
    return;
}

require_once 'backend/analytics_data.php';
$analytics = get_analytics_summary();
?>

<div class="animate slideIn">
    <div class="row mb-3">
        <div class="col-12">
            <h4 class="fw-bold mb-0 d-flex align-items-center text-white">
                <i class="bi bi-graph-up-arrow me-2 text-primary"></i> Data Analytics & Insights
            </h4>
            <div class="d-flex align-items-center mt-2">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-20 px-3 py-2 rounded-pill x-small fw-bold">
                    <i class="bi bi-check-circle-fill me-1"></i> Live Metrics
                </span>
                <p class="text-secondary small mb-0 ms-3">Performance trends and participation insights</p>
            </div>
        </div>
    </div>

    <!-- Redesigned Row Layout with Brand Identity -->
    <div class="row g-4 text-white">
        <!-- Monthly Events (Brand Chart Card) -->
        <div class="col-md-7 col-lg-8 animate slideIn" style="animation-delay: 0.1s">
            <div class="glass-card p-4 h-100 border-0 shadow-lg" style="background: rgba(15, 23, 42, 0.4);">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3 border border-primary border-opacity-20">
                            <i class="bi bi-bar-chart-fill text-primary fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-white">Events per Month</h5>
                            <p class="text-secondary x-small mb-0">Monthly scheduling distribution</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-3 rounded-4" style="background: rgba(2, 6, 23, 0.4); border: 1px solid rgba(255,255,255,0.05);">
                    <canvas id="monthlyEventsChart" height="120"></canvas>
                </div>
                <div class="mt-4 p-3 rounded-3 bg-white bg-opacity-5 border border-white border-opacity-5 d-flex align-items-center">
                    <i class="bi bi-lightbulb text-warning me-2 fs-5"></i>
                    <span class="text-secondary x-small">Analyze monthly spikes to optimize next year's event calendar strategy.</span>
                </div>
            </div>
        </div>

        <!-- Most Attended (Brand Ranking Card) -->
        <div class="col-md-5 col-lg-4 animate slideIn" style="animation-delay: 0.2s">
            <div class="glass-card p-4 h-100 border-0 shadow-lg" style="background: rgba(15, 23, 42, 0.4);">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-accent bg-opacity-10 p-2 rounded-circle me-3 border border-accent border-opacity-20">
                        <i class="bi bi-fire text-accent fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-white">High Impact</h5>
                        <p class="text-secondary x-small mb-0">Events with highest registration</p>
                    </div>
                </div>
                
                <div class="ranking-list custom-scrollbar pe-1" style="max-height: 300px; overflow-y: auto;">
                    <?php if (empty($analytics['most_attended'])): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-clipboard-x text-secondary fs-3 mb-2 d-block"></i>
                            <p class="text-secondary small">No participation data captured.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($analytics['most_attended'] as $index => $item): ?>
                            <div class="d-flex align-items-center mb-3 p-3 rounded-4 bg-white hover-scale transition border border-white border-opacity-20 shadow-sm" style="box-shadow: 0 4px 15px rgba(0,0,0,0.1) !important;">
                                <div class="bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 28px; height: 28px; font-size: 0.75rem; flex-shrink: 0;">
                                    <?= $index + 1 ?>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <h6 class="mb-0 text-truncate text-dark fw-bold small"><?= htmlspecialchars($item['title']) ?></h6>
                                    <div class="d-flex align-items-center mt-1">
                                        <span class="badge bg-dark bg-opacity-5 text-muted x-xs px-2"><?= date('M j', strtotime($item['date'] ?? 'today')) ?></span>
                                    </div>
                                </div>
                                <div class="ms-3 text-end">
                                    <div class="text-primary fw-bold font-outfit" style="font-size: 1.1rem; line-height: 1;"><?= $item['count'] ?></div>
                                    <small class="text-muted" style="font-size: 0.55rem; text-transform: uppercase; font-weight: 700;">Joins</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Events Modal (Premium Brand Style) -->
<div class="modal fade" id="monthEventsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-0 shadow-2xl overflow-hidden" style="background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(30px);">
            <div class="modal-header border-bottom border-white border-opacity-5 p-4 d-flex align-items-center">
                <button type="button" class="btn-close btn-close-white ms-0 me-3 shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3 border border-primary border-opacity-20">
                        <i class="bi bi-calendar-event-fill text-primary fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-white fw-bold mb-0" id="monthEventsTitle">Month Outlook</h5>
                        <p class="text-secondary x-small mb-0">Scheduled events for this period</p>
                    </div>
                </div>
            </div>
            <div class="modal-body p-4 custom-scrollbar" style="max-height: 500px; overflow-y: auto;">
                <div id="monthEventsContent" class="d-flex flex-column gap-3">
                    <!-- Dynamic Content -->
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Brand Harmonized Chart.js Defaults
    Chart.defaults.color = 'rgba(255, 255, 255, 0.4)';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.05)';
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    
    Chart.defaults.plugins.tooltip = {
        enabled: true,
        backgroundColor: '#0f172a',
        titleFont: { size: 12, weight: 'bold', family: "'Outfit', sans-serif" },
        bodyFont: { size: 12 },
        padding: 12,
        cornerRadius: 12,
        displayColors: false,
        borderWidth: 1,
        borderColor: 'rgba(255, 255, 255, 0.1)'
    };

    // Monthly Events Chart (Brand Indigo)
    const monthlyCtx = document.getElementById('monthlyEventsChart');
    const monthlyChart = new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($analytics['events_per_month']['labels']) ?>,
            datasets: [{
                label: 'Events',
                data: <?= json_encode($analytics['events_per_month']['counts']) ?>,
                backgroundColor: '#6366f1', // Direct Brand Primary
                hoverBackgroundColor: '#4f46e5', // Brand Primary Dark
                borderWidth: 0,
                borderRadius: 8,
                barPercentage: 0.5,
                categoryPercentage: 0.7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: (e, activeEls) => {
                if (activeEls.length > 0) {
                    const index = activeEls[0].index;
                    const monthYear = monthlyChart.data.labels[index];
                    showMonthEvents(monthYear);
                }
            },
            plugins: { legend: { display: false } },
            scales: { 
                y: { 
                    beginAtZero: true, 
                    ticks: { stepSize: 1, padding: 10 },
                    grid: { color: 'rgba(255, 255, 255, 0.05)' }
                },
                x: {
                    ticks: { padding: 10 },
                    grid: { display: false }
                }
            }
        }
    });

    // Drill-down Logic: High Contrast Premium Cards
    function showMonthEvents(monthYear) {
        document.getElementById('monthEventsTitle').innerText = monthYear;
        const content = document.getElementById('monthEventsContent');
        content.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status" style="width: 2rem; height: 2rem;"></div>
                <p class="text-secondary small mt-2">Retrieving data...</p>
            </div>`;
        
        const modal = new bootstrap.Modal(document.getElementById('monthEventsModal'));
        modal.show();

        fetch(`backend/get_month_events.php?monthYear=${encodeURIComponent(monthYear)}`)
            .then(res => res.json())
            .then(events => {
                if (events.length === 0) {
                    content.innerHTML = `
                        <div class="text-center py-5 bg-white bg-opacity-5 rounded-4 border border-dashed border-white border-opacity-10">
                            <i class="bi bi-inbox text-secondary fs-2 mb-2 d-block"></i>
                            <p class="text-secondary small mb-0">No records found for ${monthYear}.</p>
                        </div>`;
                    return;
                }
                
                content.innerHTML = events.map(ev => `
                    <div class="d-flex align-items-center p-3 rounded-4 bg-white shadow-sm border border-light border-opacity-10 transition hover-scale">
                        <div class="position-relative me-3">
                            <img src="${ev.image_url}" class="rounded-3 shadow-md" width="48" height="48" style="object-fit: cover;">
                            <div class="position-absolute -top-1 -right-1 bg-success p-1 rounded-circle border-2 border-white shadow-sm" style="width: 14px; height: 14px;"></div>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <h6 class="mb-0 text-dark text-truncate fw-bold small">${ev.title}</h6>
                            <p class="mb-0 text-muted x-small d-flex align-items-center mt-1">
                                <i class="bi bi-calendar-check me-1"></i> ${ev.date}
                            </p>
                        </div>
                        <div class="ms-2">
                             <a href="index.php?view=analytics_admin&modal=edit_event&eventId=${ev.id}" class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1 x-small fw-bold border border-primary border-opacity-10 text-decoration-none shadow-sm hover-scale transition">Edit</a>
                        </div>
                    </div>
                `).join('');
            })
            .catch(err => {
                content.innerHTML = '<p class="text-danger text-center x-small py-4">System error: Unable to load event data.</p>';
            });
    }
</script>
