<?php
/**
 * Public Events Page - MindSpark Academy
 */
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

$page_title = 'Events & Webinars - MindSpark Academy';

// Fetch upcoming events
$upcoming_stmt = $pdo->query("SELECT * FROM events WHERE status = 'upcoming' AND start_time >= NOW() ORDER BY start_time ASC");
$upcoming_events = $upcoming_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch past events
$past_stmt = $pdo->query("SELECT * FROM events WHERE status IN ('past', 'cancelled') OR start_time < NOW() ORDER BY start_time DESC LIMIT 12");
$past_events = $past_stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="events-hero pt-5 pb-5 bg-light position-relative overflow-hidden" style="margin-top: 76px;">
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(0,114,206,0.05) 0%, rgba(20,108,67,0.05) 100%);"></div>
    <div class="container position-relative z-1 py-5 text-center">
        <h1 class="display-4 fw-black mb-3 text-dark">MindSpark <span class="text-gradient">Events</span></h1>
        <p class="lead text-muted mb-0 mx-auto" style="max-width: 600px;">
            Join our expert-led webinars, live QA sessions, and exclusive masterclasses to accelerate your career.
        </p>
    </div>
</section>

<!-- Content Section -->
<section class="py-5 my-3">
    <div class="container">
        <!-- Upcoming Events -->
        <div class="mb-5 pb-3">
            <h2 class="fw-bold mb-4 d-flex align-items-center">
                <i class="fas fa-calendar-alt text-primary me-3"></i> Upcoming Events
            </h2>
            
            <?php if (empty($upcoming_events)): ?>
                <div class="card border-0 shadow-sm rounded-4 bg-light text-center p-5">
                    <div class="text-muted">
                        <i class="fas fa-calendar-times fa-3x mb-3 opacity-25"></i>
                        <h5 class="fw-bold">No upcoming events right now.</h5>
                        <p class="mb-0">Check back later or subscribe to our newsletter for updates.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($upcoming_events as $event): ?>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm rounded-4 h-100 event-card transition-hover overflow-hidden">
                                <div class="row g-0 h-100">
                                    <div class="col-md-4 bg-primary bg-opacity-10 d-flex flex-column justify-content-center align-items-center p-4 text-center border-end">
                                        <div class="fw-bold text-primary display-6 mb-0"><?php echo date('d', strtotime($event['start_time'])); ?></div>
                                        <div class="text-uppercase fw-bold text-muted small"><?php echo date('M', strtotime($event['start_time'])); ?></div>
                                        <div class="mt-2 text-dark small fw-semibold">
                                            <i class="fas fa-clock text-muted me-1"></i> <?php echo date('H:i', strtotime($event['start_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-8 p-4 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <?php if ($event['is_virtual']): ?>
                                                <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3"><i class="fas fa-wifi me-1"></i> Virtual</span>
                                            <?php else: ?>
                                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3"><i class="fas fa-map-marker-alt me-1"></i> In-person</span>
                                            <?php endif; ?>
                                        </div>
                                        <h4 class="fw-bold mb-2 text-dark"><?php echo htmlspecialchars($event['title']); ?></h4>
                                        <p class="text-muted small flex-grow-1 mb-3">
                                            <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top">
                                            <div class="text-muted small fw-semibold">
                                                <?php if (!$event['is_virtual'] && !empty($event['location'])): ?>
                                                    <i class="fas fa-map-pin me-1"></i> <?php echo htmlspecialchars($event['location']); ?>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($event['external_link'])): ?>
                                                <a href="<?php echo htmlspecialchars($event['external_link']); ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">
                                                    Register <i class="fas fa-arrow-right ms-1"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Past Events -->
        <?php if (!empty($past_events)): ?>
            <div class="mt-5 pt-4">
                <h3 class="fw-bold mb-4 d-flex align-items-center text-muted">
                    <i class="fas fa-history me-3"></i> Past Events
                </h3>
                
                <div class="row g-4">
                    <?php foreach ($past_events as $event): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 bg-light bg-opacity-50">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted small fw-bold"><i class="fas fa-calendar-alt me-1"></i> <?php echo date('M d, Y', strtotime($event['start_time'])); ?></span>
                                        <?php if ($event['status'] === 'cancelled'): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill">Cancelled</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill">Completed</span>
                                        <?php endif; ?>
                                    </div>
                                    <h5 class="fw-bold mb-2 text-dark opacity-75"><?php echo htmlspecialchars($event['title']); ?></h5>
                                    <p class="text-muted small mb-0 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 3; line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?php echo htmlspecialchars($event['description']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<style>
.event-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.event-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.08) !important;
}
.text-gradient {
    background: linear-gradient(135deg, var(--primary-blue), var(--primary-blue-alt));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
</style>

<?php include 'includes/footer.php'; ?>
