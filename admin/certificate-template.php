<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }

$page_title   = 'Certificate Template - Admin Panel';
$success_msg  = '';
$error_msg    = '';
$settings     = [];

// Load existing cert_* settings
try {
    $rows = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'cert_%'")->fetchAll();
    foreach ($rows as $r) { $settings[$r['key']] = $r['value']; }
} catch (Exception $e) {}

// Helper to save a single setting
function save_setting($pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
    $stmt->execute([$key, $value]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_template') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid request. Please refresh and try again.';
    } else {
        try {
            // Text settings
            save_setting($pdo, 'cert_title', trim($_POST['cert_title'] ?? 'Certificate of Completion'));
            save_setting($pdo, 'cert_presented_text', trim($_POST['cert_presented_text'] ?? 'This certificate is proudly presented to'));
            save_setting($pdo, 'cert_completion_text', trim($_POST['cert_completion_text'] ?? 'has successfully completed the course'));
            save_setting($pdo, 'cert_footer_text', trim($_POST['cert_footer_text'] ?? ''));
            save_setting($pdo, 'cert_instructor_name', trim($_POST['cert_instructor_name'] ?? 'Instructor Name'));
            save_setting($pdo, 'cert_director_name', trim($_POST['cert_director_name'] ?? 'Director Name'));

            // Verification toggle
            $verify_enabled = isset($_POST['cert_verification_enabled']) ? '1' : '0';
            save_setting($pdo, 'cert_verification_enabled', $verify_enabled);

            // File uploads: background, logo, signatures
            $upload_dir = '../uploads/certificates/';
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

            $files = [
                'cert_bg'            => 'cert_background',
                'cert_logo'          => 'cert_logo',
                'cert_instructor_sig'=> 'cert_instructor_signature',
                'cert_director_sig'  => 'cert_director_signature',
            ];

            foreach ($files as $setting_key => $field) {
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES[$field];
                    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $allowed = ['jpg','jpeg','png','gif','webp'];
                    if (!in_array($ext, $allowed, true)) {
                        $error_msg = 'Invalid file type for ' . $field . '. Allowed: JPG, PNG, GIF, WEBP.';
                        continue;
                    }
                    $filename = $setting_key . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                        $public_path = '/mind/uploads/certificates/' . $filename;
                        save_setting($pdo, $setting_key, $public_path);
                        $settings[$setting_key] = $public_path;
                    }
                }
            }

            // Reload settings
            $rows = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'cert_%'")->fetchAll();
            $settings = [];
            foreach ($rows as $r) { $settings[$r['key']] = $r['value']; }

            if (!$error_msg) {
                $success_msg = 'Certificate template settings saved.';
            }
        } catch (Exception $e) {
            $error_msg = 'Error saving template: ' . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Certificate Template</h2>
            <p class="text-muted mb-0 small">Configure the look and text for issued certificates</p>
        </div>
        <a href="/mind/certificate/preview.php" class="btn btn-outline-primary shadow-sm" target="_blank">
            <i class="fas fa-eye me-2"></i>Preview Sample Certificate
        </a>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <?php echo getCsrfField(); ?>
        <input type="hidden" name="action" value="save_template">

        <div class="row g-4">
            <div class="col-lg-7">
                <!-- Text settings -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-font text-primary me-2"></i>Text Settings</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Certificate Title</label>
                            <input type="text" name="cert_title" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['cert_title'] ?? 'Certificate of Completion'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Presented Text</label>
                            <input type="text" name="cert_presented_text" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['cert_presented_text'] ?? 'This certificate is proudly presented to'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Completion Text</label>
                            <input type="text" name="cert_completion_text" class="form-control"
                                   value="<?php echo htmlspecialchars($settings['cert_completion_text'] ?? 'has successfully completed the course'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Footer Text</label>
                            <textarea name="cert_footer_text" class="form-control" rows="2"
                                      placeholder="Optional footer line shown at bottom of certificate"><?php echo htmlspecialchars($settings['cert_footer_text'] ?? ''); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Instructor Name</label>
                                <input type="text" name="cert_instructor_name" class="form-control"
                                       value="<?php echo htmlspecialchars($settings['cert_instructor_name'] ?? 'Instructor Name'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Director Name</label>
                                <input type="text" name="cert_director_name" class="form-control"
                                       value="<?php echo htmlspecialchars($settings['cert_director_name'] ?? 'Director Name'); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Verification -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-shield-alt text-success me-2"></i>Verification Settings</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="certVerificationEnabled" name="cert_verification_enabled"
                                <?php echo ($settings['cert_verification_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="certVerificationEnabled">
                                Enable public certificate verification page
                            </label>
                        </div>
                        <p class="text-muted small mb-0">
                            When enabled, anyone with a certificate code or QR scan can verify it at
                            <code>/mind/certificate/verify.php</code>.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <!-- Assets -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-image text-warning me-2"></i>Visual Assets</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Background Image</label>
                            <?php if (!empty($settings['cert_bg'])): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($settings['cert_bg']); ?>" alt="Background" class="img-fluid rounded border">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="cert_background" class="form-control" accept="image/*">
                            <div class="form-text">Optional A4 landscape backdrop; light pattern recommended.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Logo Override</label>
                            <?php if (!empty($settings['cert_logo'])): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($settings['cert_logo']); ?>" alt="Certificate Logo" class="img-fluid" style="max-height:60px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="cert_logo" class="form-control" accept="image/*">
                            <div class="form-text">If set, this logo is used instead of the default site logo.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Instructor Signature</label>
                            <?php if (!empty($settings['cert_instructor_sig'])): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($settings['cert_instructor_sig']); ?>" alt="Instructor Signature" class="img-fluid" style="max-height:50px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="cert_instructor_signature" class="form-control" accept="image/*">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Director Signature</label>
                            <?php if (!empty($settings['cert_director_sig'])): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($settings['cert_director_sig']); ?>" alt="Director Signature" class="img-fluid" style="max-height:50px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="cert_director_signature" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                        <i class="fas fa-save me-2"></i>Save Certificate Template
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>

