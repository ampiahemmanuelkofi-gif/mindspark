<?php
require_once '../config/db.php';
require_once '../includes/session.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
$page_title = 'Settings - Admin Panel';

$success_msg = ''; $error_msg = '';

// Fetch current settings from DB (key-value table)
$settings = [];
try {
    $rows = $pdo->query("SELECT `key`, `value` FROM settings")->fetchAll();
    foreach ($rows as $r) { $settings[$r['key']] = $r['value']; }
} catch (Exception $e) {}

// Handle settings save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    $fields = [
        'site_name','site_tagline','site_email','site_phone',
        'facebook_url','twitter_url','instagram_url','linkedin_url',
        'google_analytics_id','footer_text'
    ];
    try {
        foreach ($fields as $field) {
            $val = trim($_POST[$field] ?? '');
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
            $stmt->execute([$field, $val]);
        }
        $success_msg = "Settings saved successfully.";
        // Refresh
        $rows = $pdo->query("SELECT `key`, `value` FROM settings")->fetchAll();
        foreach ($rows as $r) { $settings[$r['key']] = $r['value']; }
    } catch (Exception $e) {
        $error_msg = "Error saving settings: " . $e->getMessage();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (empty($current) || empty($new) || empty($confirm)) {
        $error_msg = "All password fields are required.";
    } elseif ($new !== $confirm) {
        $error_msg = "New passwords do not match.";
    } elseif (strlen($new) < 8) {
        $error_msg = "Password must be at least 8 characters.";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM admin_users WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $hash = $stmt->fetchColumn();
        
        if (password_verify($current, $hash)) {
            $new_hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admin_users SET password = ? WHERE id = ?")->execute([$new_hash, $_SESSION['admin_id']]);
            $success_msg = "Password changed successfully.";
        } else {
            $error_msg = "Current password is incorrect.";
        }
    }
}

include 'includes/header.php';
?>
<div class="container-fluid py-4">
    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Settings</h2>
        <p class="text-muted mb-0 small">Configure platform preferences, branding, and integrations</p>
    </div>

    <!-- Nav Tabs -->
    <ul class="nav nav-pills mb-4 gap-2" id="settingsTabs">
        <li class="nav-item"><button class="nav-link active px-4" data-bs-toggle="pill" data-bs-target="#tab-general"><i class="fas fa-cog me-2"></i>General</button></li>
        <li class="nav-item"><button class="nav-link px-4" data-bs-toggle="pill" data-bs-target="#tab-social"><i class="fas fa-share-alt me-2"></i>Social Media</button></li>
        <li class="nav-item"><button class="nav-link px-4" data-bs-toggle="pill" data-bs-target="#tab-integrations"><i class="fas fa-plug me-2"></i>Integrations</button></li>
        <li class="nav-item"><button class="nav-link px-4" data-bs-toggle="pill" data-bs-target="#tab-security"><i class="fas fa-shield-alt me-2"></i>Security</button></li>
    </ul>

    <div class="tab-content">
        <!-- General Settings -->
        <div class="tab-pane fade show active" id="tab-general">
            <form method="POST">
                <input type="hidden" name="action" value="save_settings">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3 border-bottom">
                                <h6 class="fw-bold mb-0"><i class="fas fa-building text-primary me-2"></i>Site Identity</h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-muted text-uppercase">Site Name</label>
                                        <input type="text" class="form-control" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'MindSpark'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-muted text-uppercase">Tagline</label>
                                        <input type="text" class="form-control" name="site_tagline" value="<?php echo htmlspecialchars($settings['site_tagline'] ?? ''); ?>" placeholder="e.g. Learn Without Limits">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-muted text-uppercase">Contact Email</label>
                                        <input type="email" class="form-control" name="site_email" value="<?php echo htmlspecialchars($settings['site_email'] ?? ''); ?>" placeholder="hello@yourdomain.com">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small text-muted text-uppercase">Phone Number</label>
                                        <input type="text" class="form-control" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?>" placeholder="+1 (000) 000-0000">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold small text-muted text-uppercase">Footer Text</label>
                                        <textarea class="form-control" name="footer_text" rows="2" placeholder="e.g. © 2026 MindSpark. All rights reserved."><?php echo htmlspecialchars($settings['footer_text'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm bg-primary bg-opacity-5 border border-primary border-opacity-10">
                            <div class="card-body p-4">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-info-circle me-2"></i>About Settings</h6>
                                <p class="text-muted small mb-3">These settings control how your platform appears to visitors, including branding and contact details.</p>
                                <ul class="text-muted small ps-3 mb-0">
                                    <li class="mb-1">Site name appears in browser tabs and emails</li>
                                    <li class="mb-1">Footer text shows at the bottom of every public page</li>
                                    <li>Contact info is used in automated notifications</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-5 py-2 shadow-sm"><i class="fas fa-save me-2"></i>Save General Settings</button>
                </div>
            </form>
        </div>

        <!-- Social Media -->
        <div class="tab-pane fade" id="tab-social">
            <form method="POST">
                <input type="hidden" name="action" value="save_settings">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0"><i class="fas fa-share-alt text-info me-2"></i>Social Media Links</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <?php $socials = [
                                ['facebook_url','Facebook','fa-facebook-f','primary'],
                                ['twitter_url','Twitter / X','fa-twitter','info'],
                                ['instagram_url','Instagram','fa-instagram','danger'],
                                ['linkedin_url','LinkedIn','fa-linkedin-in','primary'],
                            ]; foreach($socials as [$key,$label,$icon,$col]): ?>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase"><?php echo $label; ?></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-<?php echo $col; ?> bg-opacity-10 text-<?php echo $col; ?> border-end-0"><i class="fab <?php echo $icon; ?>"></i></span>
                                    <input type="url" class="form-control border-start-0" name="<?php echo $key; ?>" value="<?php echo htmlspecialchars($settings[$key] ?? ''); ?>" placeholder="https://...">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-5 py-2 shadow-sm"><i class="fas fa-save me-2"></i>Save Social Links</button>
                </div>
            </form>
        </div>

        <!-- Integrations -->
        <div class="tab-pane fade" id="tab-integrations">
            <form method="POST">
                <input type="hidden" name="action" value="save_settings">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0"><i class="fas fa-plug text-warning me-2"></i>Third-party Integrations</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Google Analytics ID</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-warning bg-opacity-10 border-end-0"><i class="fab fa-google text-warning"></i></span>
                                    <input type="text" class="form-control border-start-0" name="google_analytics_id" value="<?php echo htmlspecialchars($settings['google_analytics_id'] ?? ''); ?>" placeholder="G-XXXXXXXXXX">
                                </div>
                                <div class="form-text">Paste your GA4 Measurement ID here to enable analytics tracking.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-5 py-2 shadow-sm"><i class="fas fa-save me-2"></i>Save Integrations</button>
                </div>
            </form>
        </div>

        <!-- Security -->
        <div class="tab-pane fade" id="tab-security">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="fw-bold mb-0"><i class="fas fa-key text-danger me-2"></i>Change Admin Password</h6>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small text-muted text-uppercase">Current Password</label>
                                    <input type="password" class="form-control" name="current_password" required placeholder="Enter current password">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small text-muted text-uppercase">New Password</label>
                                    <input type="password" class="form-control" name="new_password" required placeholder="Min. 8 characters">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small text-muted text-uppercase">Confirm New Password</label>
                                    <input type="password" class="form-control" name="confirm_password" required placeholder="Repeat new password">
                                </div>
                                <button type="submit" class="btn btn-danger px-4 py-2 shadow-sm"><i class="fas fa-lock me-2"></i>Update Password</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm bg-light">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3"><i class="fas fa-user-shield text-primary me-2"></i>Session Info</h6>
                            <div class="mb-3 d-flex justify-content-between border-bottom pb-2">
                                <span class="text-muted small">Logged in as</span>
                                <span class="fw-bold small"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></span>
                            </div>
                            <div class="mb-3 d-flex justify-content-between border-bottom pb-2">
                                <span class="text-muted small">Admin ID</span>
                                <span class="fw-bold small">#<?php echo $_SESSION['admin_id']; ?></span>
                            </div>
                            <div class="mb-4 d-flex justify-content-between">
                                <span class="text-muted small">Server Time</span>
                                <span class="fw-bold small"><?php echo date('M d, Y H:i'); ?></span>
                            </div>
                            <a href="logout.php" class="btn btn-outline-danger w-100"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
