<?php
// views/calendar.php
if (!$user) {
    echo "Please login to view the calendar.";
    return;
}

$allEvents = get_all_events();
$today = date('Y-m-d');
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
if ($year < 100) $year += 2000; // Handle 2-digit year inputs (e.g., 26 -> 2026)

$firstDayOfMonth = "$year-$month-01";
$daysInMonth = date('t', strtotime($firstDayOfMonth));
$startWeekday = date('w', strtotime($firstDayOfMonth));
$monthName = date('F Y', strtotime($firstDayOfMonth));

$happeningNow = [];
$upcoming = [];
$eventsByDay = [];

$now = date('H:i:s');
$pastCount = 0;

foreach ($allEvents as $event) {
    $eventDate = date('Y-m-d', strtotime($event['date']));
    $evYear = date('Y', strtotime($event['date']));
    $evMonth = date('m', strtotime($event['date']));
    $evDay = (int)date('d', strtotime($event['date']));

    if ($evYear == $year && $evMonth == $month) {
        $eventsByDay[$evDay][] = $event;
    }

    $isPast = ($eventDate < $today) || ($eventDate === $today && !empty($event['event_finished_time']) && $event['event_finished_time'] <= $now);

    // Happening now if it's today AND current time is >= start time AND not past
    $hasStarted = ($eventDate === $today) && (empty($event['event_time']) || $event['event_time'] <= $now);
    
    if ($isPast) {
        $pastCount++;
    } elseif ($hasStarted) {
        $happeningNow[] = $event;
    } else {
        $upcoming[] = $event;
    }
}

// Sort upcoming by date
usort($upcoming, function($a, $b) {
    return strtotime($a['date']) - strtotime($b['date']);
});

$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

?>

<div class="animate slideIn">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold fs-1">Event <span class="text-primary">Calendar</span></h2>
            <p class="text-secondary">Track upcoming events and what's happening right now.</p>
        </div>
        <div class="text-end">
            <div class="d-flex align-items-center gap-2">
                <a href="index.php?view=calendar&month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="btn btn-sm btn-outline-secondary rounded-circle"><i class="bi bi-chevron-left"></i></a>
                <h4 class="fw-bold mb-0 text-white mx-2"><?= $monthName ?></h4>
                <a href="index.php?view=calendar&month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="btn btn-sm btn-outline-secondary rounded-circle"><i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
    </div>

    <!-- Quick Links Row -->
    <div class="row g-4 mb-5">
        <div class="col-md-auto">
            <a href="index.php?view=admin_past_events" class="btn btn-dark bg-opacity-50 border border-white border-opacity-10 rounded-pill px-4 py-2 text-secondary d-flex align-items-center hover-scale transition">
                <i class="bi bi-archive me-2"></i> View Past Events
                <span class="badge bg-primary bg-opacity-25 text-primary ms-2 rounded-pill"><?= $pastCount ?></span>
            </a>
        </div>
    </div>

    <!-- Calendar Grid -->
    <div class="glass-card p-0 overflow-hidden mb-5 border-opacity-10">
        <div class="calendar-grid">
            <div class="calendar-header d-grid text-center py-3 bg-white bg-opacity-5 border-bottom border-white border-opacity-10" style="grid-template-columns: repeat(7, 1fr);">
                <?php foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName): ?>
                    <div class="small fw-bold text-secondary"><?= $dayName ?></div>
                <?php endforeach; ?>
            </div>
            <div class="calendar-body d-grid" style="grid-template-columns: repeat(7, 1fr);">
                <?php 
                // Fill empty slots at start
                for ($i = 0; $i < $startWeekday; $i++): ?>
                    <div class="calendar-day p-2 border-end border-bottom border-white border-opacity-5 opacity-25" style="min-height: 100px;"></div>
                <?php endfor;

                // Fill days
                for ($day = 1; $day <= $daysInMonth; $day++): 
                    $isToday = ($day == date('d') && $month == date('m') && $year == date('Y'));
                    $hasEvents = isset($eventsByDay[$day]);
                    
                    // Check if there is an event "happening now" on this specific day
                    $isHappeningNowDay = false;
                    if ($isToday && $hasEvents) {
                        foreach ($eventsByDay[$day] as $event) {
                            $isPast = !empty($event['event_finished_time']) && $event['event_finished_time'] <= $now;
                            $hasStarted = empty($event['event_time']) || $event['event_time'] <= $now;
                            if ($hasStarted && !$isPast) {
                                $isHappeningNowDay = true;
                                break;
                            }
                        }
                    }
                    
                    // Decide background
                    if ($isHappeningNowDay) {
                        $bgClass = 'bg-danger bg-opacity-10 border-danger border-opacity-50';
                        $textClass = 'text-danger animate-pulse';
                    } elseif ($isToday) {
                        $bgClass = 'bg-primary bg-opacity-10 border-primary border-opacity-50';
                        $textClass = 'text-primary';
                    } else {
                        $bgClass = '';
                        $textClass = 'text-secondary';
                    }
                ?>
                    <div class="calendar-day p-2 border-end border-bottom border-white border-opacity-5 position-relative <?= $bgClass ?>" style="min-height: 100px;">
                        <span class="small fw-bold <?= $textClass ?>"><?= $day ?></span>
                        <?php if ($hasEvents): ?>
                            <div class="mt-1 d-flex flex-column gap-1">
                                <?php foreach ($eventsByDay[$day] as $event): 
                                    // Highlight individual event pills if they are live
                                    $isLive = false;
                                    if ($isToday) {
                                        $isPast = !empty($event['event_finished_time']) && $event['event_finished_time'] <= $now;
                                        $hasStarted = empty($event['event_time']) || $event['event_time'] <= $now;
                                        if ($hasStarted && !$isPast) $isLive = true;
                                    }
                                    $pillBg = $isLive ? 'bg-danger bg-opacity-25 text-danger' : 'bg-primary bg-opacity-25 text-primary';
                                ?>
                                    <div class="event-dot-label small truncate px-2 py-1 rounded <?= $pillBg ?> text-truncate cursor-pointer" title="<?= htmlspecialchars($event['title']) ?>" onclick="window.location.href='index.php?view=events'">
                                        <?= htmlspecialchars($event['title']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endfor; 

                // Fill remaining slots
                $totalSlots = (ceil(($startWeekday + $daysInMonth) / 7) * 7);
                for ($i = ($startWeekday + $daysInMonth); $i < $totalSlots; $i++): ?>
                    <div class="calendar-day p-2 border-end border-bottom border-white border-opacity-5 opacity-25" style="min-height: 100px;"></div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Happening Now Section -->
        <div class="col-lg-5 mb-5 mb-lg-0">
            <h4 class="fw-bold mb-4 d-flex align-items-center">
                <span class="badge bg-danger rounded-circle p-1 me-2 animate-pulse" style="width: 12px; height: 12px;"></span>
                Happening Now
            </h4>
            <div class="d-flex flex-column gap-4">
                <?php if (empty($happeningNow)): ?>
                    <div class="glass-card p-4 text-center border-dashed border-secondary border-opacity-25">
                        <p class="text-secondary mb-0">No events scheduled for today.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($happeningNow as $event): 
                        $endTimeStr = $event['event_finished_time'] ? $event['event_finished_time'] : '23:59:59';
                        $eventEndTimestamp = strtotime($event['date'] . ' ' . $endTimeStr);
                    ?>
                        <div class="glass-card p-3 border-danger border-opacity-25 calendar-live-event" data-endtime="<?= $eventEndTimestamp ?>">
                            <div class="d-flex align-items-center">
                                <img src="<?= htmlspecialchars($event['image_url']) ?>" class="rounded-3 me-3" width="60" height="60" style="object-fit:cover">
                                <div class="overflow-hidden">
                                    <h6 class="fw-bold mb-1 text-truncate"><?= htmlspecialchars($event['title']) ?></h6>
                                    <div class="d-flex align-items-center text-secondary x-small gap-2">
                                        <span><i class="bi bi-geo-alt me-1 text-danger"></i><?= htmlspecialchars($event['location']) ?></span>
                                        <span>
                                            <i class="bi bi-clock me-1 text-danger"></i>
                                            <?= $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'TBA' ?>
                                            <?= $event['event_finished_time'] ? ' - ' . date('h:i A', strtotime($event['event_finished_time'])) : '' ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <a href="index.php?view=events" class="btn btn-xs btn-danger rounded-pill px-3 fw-bold">Live Now</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Highlights -->
        <div class="col-lg-7">
            <h4 class="fw-bold mb-4 d-flex align-items-center">
                <i class="bi bi-calendar-event me-2 text-primary"></i> Upcoming Highlights
            </h4>
            
            <?php if (empty($upcoming)): ?>
                <div class="glass-card p-5 text-center">
                    <i class="bi bi-calendar-x fs-1 text-secondary opacity-25 d-block mb-3"></i>
                    <p class="text-secondary">No upcoming events found.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3" id="upcomingCalendarGrid">
                    <?php foreach (array_slice($upcoming, 0, 5) as $event): 
                        $endTimeStr = $event['event_finished_time'] ? $event['event_finished_time'] : '23:59:59';
                        $eventEndTimestamp = strtotime($event['date'] . ' ' . $endTimeStr);
                    ?>
                        <div class="glass-card p-3 hover-border-primary transition-all calendar-upcoming-event" data-endtime="<?= $eventEndTimestamp ?>">
                            <div class="row align-items-center g-2">
                                <div class="col-auto">
                                    <div class="date-badge text-center bg-primary bg-opacity-10 rounded-3 p-1 px-2" style="min-width: 50px;">
                                        <span class="d-block fw-bold text-primary fs-5"><?= date('d', strtotime($event['date'])) ?></span>
                                        <span class="d-block text-secondary x-small text-uppercase"><?= date('M', strtotime($event['date'])) ?></span>
                                    </div>
                                </div>
                                <div class="col">
                                    <h6 class="fw-bold mb-0 text-truncate"><?= htmlspecialchars($event['title']) ?></h6>
                                    <div class="d-flex gap-2">
                                        <p class="text-secondary small mb-0"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($event['location']) ?></p>
                                        <p class="text-secondary small mb-0">
                                            <i class="bi bi-clock me-1"></i>
                                            <?= $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'TBA' ?>
                                            <?= $event['event_finished_time'] ? ' - ' . date('h:i A', strtotime($event['event_finished_time'])) : '' ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-auto text-end">
                                    <a href="index.php?view=events" class="btn btn-sm btn-outline-primary rounded-pill px-3">Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@keyframes pulse {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.5); opacity: 0.7; }
    100% { transform: scale(1); opacity: 1; }
}
.animate-pulse {
    animation: pulse 2s infinite;
}
.hover-border-primary:hover {
    border-color: var(--primary) !important;
    background: rgba(99, 102, 241, 0.03) !important;
}
.transition-all {
    transition: all 0.3s ease;
}
</style>

<script>
(function() {
    function purgeExpiredCalendarEvents() {
        const now = Math.floor(Date.now() / 1000);
        
        // Purge Happening Now
        const liveCards = document.querySelectorAll('.calendar-live-event');
        liveCards.forEach(card => {
            const endTime = parseInt(card.getAttribute('data-endtime'), 10);
            if (endTime && now > endTime) {
                if (card.style.display !== 'none' && !card.classList.contains('fading-out')) {
                    card.classList.add('fading-out');
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.9)';
                    setTimeout(() => { card.style.display = 'none'; }, 500);
                }
            }
        });

        // Purge Upcoming Highlights
        const upcomingCards = document.querySelectorAll('.calendar-upcoming-event');
        upcomingCards.forEach(card => {
            const endTime = parseInt(card.getAttribute('data-endtime'), 10);
            if (endTime && now > endTime) {
                if (card.style.display !== 'none' && !card.classList.contains('fading-out')) {
                    card.classList.add('fading-out');
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.9)';
                    setTimeout(() => { 
                        card.style.display = 'none'; 
                    }, 500);
                }
            }
        });
    }

    setInterval(purgeExpiredCalendarEvents, 10000);
})();
</script>
