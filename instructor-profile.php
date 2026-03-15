<?php
/**
 * Instructor Profile - Instructor Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

$page_title = 'Instructor Profile - MindSpark Academy';

include 'includes/header.php';
?>

<!-- Premium Header -->
<div class="bg-dark text-white py-4 mb-4" style="background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);">
    <div class="container">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center border border-white border-opacity-25" style="width: 48px; height: 48px; backdrop-filter: blur(10px);">
                <i class="fas fa-user-tie fs-4 text-white"></i>
            </div>
            <div>
                <h3 class="fw-bold mb-1">Instructor Settings</h3>
                <p class="text-white-50 small mb-0">Manage your profile, expertise, and account security.</p>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar Navigation -->
        <div class="col-lg-3">
            <div class="sticky-top" style="top: 100px;">
                <?php include 'includes/instructor-sidebar.php'; ?>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Alert Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
                    <i class="fas fa-check-circle fs-4 me-3"></i>
                    <div><?php echo $_SESSION['success']; ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
                    <i class="fas fa-exclamation-circle fs-4 me-3"></i>
                    <div><?php echo $_SESSION['error']; ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                <!-- Profile Header Card -->
                <div class="card-header bg-light border-bottom p-4">
                    <div class="d-flex align-items-center gap-4">
                        <div class="bg-gradient-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow" style="width: 90px; height: 90px; font-size: 2.2rem; border: 4px solid white;">
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h3 class="fw-bold text-dark mb-1 d-flex align-items-center">
                                <?php echo htmlspecialchars($user['name']); ?>
                                <i class="fas fa-check-circle text-primary ms-2 fs-5" title="Verified Instructor"></i>
                            </h3>
                            <div class="text-muted d-flex align-items-center gap-3 small">
                                <span><i class="far fa-envelope me-1"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                                <span><i class="far fa-calendar-alt me-1"></i> Joined <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Form -->
                <div class="card-body p-4 p-md-5">
                    <form action="update-profile.php" method="POST">
                        <?php echo getCsrfField(); ?>
                        
                        <!-- Personal Information Section -->
                        <div class="d-flex align-items-center mb-4">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                <i class="fas fa-address-card"></i>
                            </div>
                            <h4 class="fw-bold mb-0">Personal Information</h4>
                        </div>
                        
                        <div class="row g-4 mb-5">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-user border-0"></i></span>
                                    <input type="text" name="name" class="form-control border-start-0 ps-0 text-dark bg-light" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Login & Contact Email <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-envelope border-0"></i></span>
                                    <input type="email" name="email" class="form-control border-start-0 ps-0 text-dark bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Professional Phone</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-phone border-0"></i></span>
                                    <input type="text" name="phone" class="form-control border-start-0 ps-0 text-dark bg-light" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+971 50 XXXXXXX">
                                </div>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark small">Professional Expertise</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-graduation-cap border-0"></i></span>
                                    <input type="text" name="expertise" class="form-control border-start-0 ps-0 text-dark bg-light" value="<?php echo htmlspecialchars($user['expertise'] ?? ''); ?>" placeholder="e.g. Senior Software Architect, Digital Marketing Expert">
                                </div>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark small">Biography</label>
                                <textarea name="bio" class="form-control bg-light shadow-sm rounded-3" rows="5" placeholder="Tell students about your professional journey and teaching philosophy..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                <div class="form-text mt-2"><i class="fas fa-info-circle me-1"></i> Your biography helps students get to know you better.</div>
                            </div>
                        </div>
                        
                        <!-- Security Section -->
                        <div class="d-flex align-items-center mb-4 mt-5 pt-4 border-top">
                            <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h4 class="fw-bold mb-0">Security Settings</h4>
                        </div>
                        
                        <div class="row g-4 mb-5">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">New Password</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-key border-0"></i></span>
                                    <input type="password" name="password" class="form-control border-start-0 ps-0 bg-light" placeholder="Leave empty to keep current">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Confirm New Password</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-key border-0"></i></span>
                                    <input type="password" name="confirm_password" class="form-control border-start-0 ps-0 bg-light" placeholder="Repeat the new password">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="d-flex align-items-center justify-content-between mt-5 pt-4 border-top">
                            <a href="instructor-dashboard.php" class="btn btn-light btn-lg px-4 border text-muted fw-bold rounded-pill">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg px-5 fw-bold rounded-pill shadow d-flex align-items-center gap-2">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
