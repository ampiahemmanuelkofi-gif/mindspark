<?php
/**
 * Student Profile - Student Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

$page_title = 'My Profile - MindSpark Academy';

include 'includes/header.php';
?>

<div class="dashboard-header bg-light py-5 mb-4 border-bottom">
    <div class="container">
        <h1 class="fw-bold text-dark mb-0">Account Settings</h1>
        <p class="lead text-muted">Manage your personal information and preferences.</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include 'includes/student-sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-body p-5">
                    <div class="d-flex align-items-center gap-4 mb-5">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 100px; height: 100px; font-size: 2.5rem;">
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h3 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($user['name']); ?></h3>
                            <p class="text-muted mb-0">Student since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>

                    <form action="update-profile.php" method="POST" class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">Full Name</label>
                            <input type="text" name="name" class="form-control rounded-3 py-2" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">Email Address</label>
                            <input type="email" class="form-control rounded-3 py-2 bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                            <small class="text-muted">Email cannot be changed.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">Phone Number</label>
                            <input type="text" name="phone" class="form-control rounded-3 py-2" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-12 mt-5 border-top pt-4">
                            <h5 class="fw-bold text-dark mb-4">Security</h5>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">New Password</label>
                            <input type="password" name="password" class="form-control rounded-3 py-2" placeholder="Leave blank to keep current">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control rounded-3 py-2" placeholder="Confirm new password">
                        </div>
                        
                        <div class="col-12 mt-5">
                            <button type="submit" class="btn btn-primary px-5 py-2 rounded-3 fw-bold shadow-sm">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
