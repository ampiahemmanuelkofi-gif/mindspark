<?php
require_once '../config/db.php';
require_once '../includes/session.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
$page_title = 'Events - Admin Panel';

$success_msg = ''; $error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $event_id = (int)$_POST['event_id'];
    try {
        $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$event_id]);
        $success_msg = "Event deleted.";
    } catch (Exception $e) { $error_msg = "Error: " . $e->getMessage(); }
}

try {
    $events = $pdo->query("SELECT * FROM events ORDER BY start_time DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $events = []; $error_msg = "Could not load events: " . $e->getMessage(); }

include 'includes/header.php';
?>
<div class="container-fluid py-4">
    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-warning alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Events</h2>
            <p class="text-muted mb-0 small">Publish and manage all platform events</p>
        </div>
        <a href="event-form.php" class="btn btn-primary shadow-sm"><i class="fas fa-calendar-plus me-2"></i>New Event</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($events)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3 d-block opacity-25"></i>
                    <p class="text-muted mb-2">No events yet.</p>
                    <a href="event-form.php" class="btn btn-sm btn-outline-primary">Create first event</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0">Event</th>
                            <th class="py-3 border-0">Date & Time</th>
                            <th class="py-3 border-0">Location</th>
                            <th class="py-3 border-0 text-center">Type</th>
                            <th class="py-3 border-0 text-center">Status</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event):
                            $status = $event['status'] ?? 'upcoming';
                            $status_color = match($status) {
                                'upcoming' => 'success', 'past' => 'secondary', 'cancelled' => 'danger', default => 'primary'
                            };
                        ?>
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-info bg-opacity-10 text-info rounded-3 d-flex align-items-center justify-content-center me-3" style="width:38px;height:38px;flex-shrink:0;">
                                        <i class="fas fa-<?php echo $event['is_virtual']?'video':'map-marker-alt'; ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($event['title']); ?></div>
                                        <?php if (!empty($event['description'])): ?>
                                        <div class="text-muted small"><?php echo htmlspecialchars(mb_strimwidth($event['description'],0,50,'…')); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3">
                                <div class="fw-bold small text-dark"><?php echo date('M d, Y', strtotime($event['start_time'])); ?></div>
                                <div class="text-muted small"><?php echo date('H:i', strtotime($event['start_time'])); ?></div>
                            </td>
                            <td class="py-3 text-muted small"><?php echo htmlspecialchars($event['location'] ?? 'TBA'); ?></td>
                            <td class="py-3 text-center">
                                <?php if ($event['is_virtual']): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-2"><i class="fas fa-wifi me-1"></i>Virtual</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2"><i class="fas fa-map-pin me-1"></i>In-person</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 text-center">
                                <span class="badge bg-<?php echo $status_color; ?> bg-opacity-10 text-<?php echo $status_color; ?> border border-<?php echo $status_color; ?> border-opacity-25 rounded-pill px-2"><?php echo ucfirst($status); ?></span>
                            </td>
                            <td class="py-3 text-end pe-4">
                                <div class="btn-group shadow-sm">
                                    <a href="event-form.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip"><i class="fas fa-edit text-primary"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this event?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                        <button class="btn btn-sm btn-light text-danger rounded-end" title="Delete" data-bs-toggle="tooltip"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-top text-muted small">Total: <strong><?php echo count($events); ?></strong> events</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',function(){[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el=>new bootstrap.Tooltip(el));});</script>
<?php include 'includes/footer.php'; ?>
