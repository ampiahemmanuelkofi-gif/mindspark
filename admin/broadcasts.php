<?php
/**
 * Admin Broadcast Center - MindSpark Academy
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin login
requireAdmin();

$admin_id = $_SESSION['admin_id'];
$success = '';
$error = '';

// Handle Broadcast Sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_broadcast'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        
        if (empty($subject) || empty($message)) {
            $error = 'All fields are required.';
        } else {
            // Get the user ID associated with this admin session
            // Assuming admin_id in tokens.php/session corresponds to a user.id or we use a dedicated system user
            // Let's check users table for an admin user or use a placeholder
            $sender_id = 1; // Default to first admin user for now or adjust based on schema
            
            if (sendBroadcast($sender_id, $message, $subject)) {
                $success = 'System broadcast sent successfully to all students!';
            } else {
                $error = 'Failed to send broadcast.';
            }
        }
    }
}

// Get recent broadcasts
$stmt = $pdo->query("SELECT b.*, u.name as admin_name FROM broadcasts b 
                    LEFT JOIN users u ON b.sender_id = u.id 
                    WHERE b.course_id IS NULL
                    ORDER BY b.created_at DESC LIMIT 10");
$recent_broadcasts = $stmt->fetchAll();

$page_title = 'System Broadcasts - Admin Panel';
include 'includes/admin-header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold">System Broadcasts</h2>
            <p class="text-muted">Send announcements to all registered students.</p>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success mt-3"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger mt-3"><?php echo $error; ?></div><?php endif; ?>

    <div class="row">
        <!-- New Broadcast Form -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4">New Announcement</h5>
                <form method="POST">
                    <?php echo getCsrfField(); ?>
                    <input type="hidden" name="send_broadcast" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. System Maintenance Update" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">Message Content</label>
                        <textarea name="message" class="form-control" rows="8" placeholder="Type your announcement here..." required></textarea>
                        <small class="text-muted">This message will appear in every student's inbox.</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">
                        <i class="fas fa-paper-plane me-2"></i>Send Broadcast
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent Broadcasts -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4">Recent Announcements</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Sender</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_broadcasts)): ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted">No broadcasts sent yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recent_broadcasts as $b): ?>
                                    <tr>
                                        <td><small><?php echo date('M d, Y', strtotime($b['created_at'])); ?></small></td>
                                        <td class="fw-bold"><?php echo htmlspecialchars($b['subject']); ?></td>
                                        <td><small><?php echo htmlspecialchars($b['admin_name'] ?: 'System'); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/admin-footer.php'; ?>
