<?php
/**
 * Admin Event Form - Create/Edit
 */
require_once '../config/db.php';
require_once '../includes/session.php';

if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$event = null;
$message = ''; $error = '';

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if ($event_id) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$event) { $error = "Event not found."; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = trim($_POST['title'] ?? '');
    $description   = $_POST['description'] ?? '';
    $start_time    = $_POST['start_time'] ?? '';
    $end_time      = $_POST['end_time'] ?? '';
    $location      = trim($_POST['location'] ?? '');
    $is_virtual    = isset($_POST['is_virtual']) ? 1 : 0;
    $external_link = trim($_POST['external_link'] ?? '');
    $status        = $_POST['status'] ?? 'upcoming';

    if (empty($title) || empty($start_time)) {
        $error = "Title and start time are required.";
    } else {
        try {
            if ($event_id) {
                $stmt = $pdo->prepare("UPDATE events SET title=?, description=?, start_time=?, end_time=?, location=?, is_virtual=?, external_link=?, status=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([$title, $description, $start_time, $end_time, $location, $is_virtual, $external_link, $status, $event_id]);
                $message = "Event updated successfully!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO events (title, description, start_time, end_time, location, is_virtual, external_link, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$title, $description, $start_time, $end_time, $location, $is_virtual, $external_link, $status]);
                $event_id = $pdo->lastInsertId();
                $message = "Event created successfully!";
            }
            $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
            $stmt->execute([$event_id]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$page_title = ($event_id ? 'Edit Event' : 'New Event') . ' - Admin Panel';
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($message): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?php echo $event_id ? 'Edit Event' : 'Create New Event'; ?></h2>
            <p class="text-muted mb-0 small"><?php echo $event_id ? 'Update this event\'s details' : 'Schedule a new event on the platform'; ?></p>
        </div>
        <a href="events.php" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Events
        </a>
    </div>

    <form method="POST">
        <div class="row g-4">

            <!-- Main Column -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-calendar-alt text-info me-2"></i>Event Information</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Event Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg fw-bold" name="title" placeholder="e.g. Annual Leadership Summit 2026" required
                                value="<?php echo htmlspecialchars($event['title'] ?? ''); ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Description</label>
                            <textarea class="form-control" name="description" rows="6" placeholder="What will happen at this event? Who should attend?"><?php echo htmlspecialchars($event['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small text-muted text-uppercase">External Link <span class="text-muted small">(optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-external-link-alt text-muted"></i></span>
                                <input type="url" class="form-control" name="external_link" placeholder="https://eventbrite.com/…"
                                    value="<?php echo htmlspecialchars($event['external_link'] ?? ''); ?>">
                            </div>
                            <div class="form-text">Link to registration page, livestream, or event website</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Scheduling -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-clock text-warning me-2"></i>Scheduling</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Start Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="start_time" required
                                value="<?php echo $event ? substr($event['start_time'], 0, 16) : ''; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">End Date & Time</label>
                            <input type="datetime-local" class="form-control" name="end_time"
                                value="<?php echo $event ? substr($event['end_time'] ?? '', 0, 16) : ''; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Location</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-map-marker-alt text-muted"></i></span>
                                <input type="text" class="form-control" name="location" placeholder="e.g. DIFC, Dubai"
                                    value="<?php echo htmlspecialchars($event['location'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Status</label>
                            <select class="form-select" name="status">
                                <?php foreach(['upcoming'=>'Upcoming','past'=>'Past','cancelled'=>'Cancelled'] as $val=>$lbl): ?>
                                    <option value="<?php echo $val; ?>" <?php echo ($event['status'] ?? 'upcoming') === $val ? 'selected' : ''; ?>><?php echo $lbl; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-check form-switch mb-0 bg-light p-3 rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="is_virtual" name="is_virtual" <?php echo ($event['is_virtual'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold small" for="is_virtual"><i class="fas fa-wifi me-1 text-info"></i> Virtual Event</label>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                                <i class="fas fa-<?php echo $event_id ? 'save' : 'calendar-plus'; ?> me-2"></i>
                                <?php echo $event_id ? 'Update Event' : 'Schedule Event'; ?>
                            </button>
                            <a href="events.php" class="btn btn-light py-2">Cancel</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
