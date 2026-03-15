<?php
/**
 * Hero Section Management - Admin Panel
 * MindSpark Courses Platform
 */

require_once '../config/db.php';
require_once '../includes/session.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title = 'Hero Sections - Admin Panel';

$success_msg = '';
$error_msg = '';

// Ensure upload directory exists
$upload_dir = '../uploads/hero/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Form Submission (Create/Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $cta_text = trim($_POST['cta_text'] ?? '');
    $cta_link = trim($_POST['cta_link'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    
    // Existing image if updating
    $background_image = trim($_POST['existing_image'] ?? '');

    if (empty($title)) {
        $error_msg = 'Title is required.';
    } else {
        // Handle Image Upload
        if (isset($_FILES['background_upload']) && $_FILES['background_upload']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['background_upload'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($ext, $allowed)) {
                $filename = uniqid('hero_') . '.' . $ext;
                $dest = $upload_dir . $filename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    // Update image path
                    $background_image = '/mind/uploads/hero/' . $filename;
                } else {
                    $error_msg = "Failed to upload image.";
                }
            } else {
                $error_msg = "Invalid file type. Allowed: JPG, PNG, GIF, WEBP.";
            }
        } elseif (!empty($_POST['background_url'])) {
            // Allow them to still provide an external URL natively if preferred
            $background_image = trim($_POST['background_url']);
        }

        if (!$error_msg) {
            try {
                if ($id > 0) {
                    // If marking this as active, optionally deactivate others if you only want 1 active hero (optional business logic):
                    // if ($active) { $pdo->exec("UPDATE hero_sections SET active = 0"); }
                    
                    $stmt = $pdo->prepare("UPDATE hero_sections SET title=?, subtitle=?, background_image=?, cta_text=?, cta_link=?, active=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
                    $stmt->execute([$title, $subtitle, $background_image, $cta_text, $cta_link, $active, $id]);
                    $success_msg = "Hero section updated successfully.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO hero_sections (title, subtitle, background_image, cta_text, cta_link, active) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $subtitle, $background_image, $cta_text, $cta_link, $active]);
                    $success_msg = "Hero section created successfully.";
                }
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)$_POST['delete_id'];
    try {
        // Find existing image to clean up file system
        $stmt = $pdo->prepare("SELECT background_image FROM hero_sections WHERE id = ?");
        $stmt->execute([$del_id]);
        $img = $stmt->fetchColumn();
        
        if ($img && strpos($img, '/mind/uploads/') === 0 && file_exists('..' . str_replace('/mind', '', $img))) {
            @unlink('..' . str_replace('/mind', '', $img));
        }
        
        $pdo->prepare("DELETE FROM hero_sections WHERE id = ?")->execute([$del_id]);
        $success_msg = "Hero section deleted forever.";
    } catch (PDOException $e) {
        $error_msg = "Could not delete: " . $e->getMessage();
    }
}

// Fetch existing sections
$sections = $pdo->query("SELECT * FROM hero_sections ORDER BY id DESC")->fetchAll();

// Determine if we are editing
$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM hero_sections WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-images me-2 text-primary"></i> Hero Manager</h2>
            <p class="text-muted small mb-0 mt-1">Design the impressive first look your visitors see.</p>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0 d-none d-md-block">
            <?php if ($edit): ?>
            <a href="hero.php" class="btn btn-outline-secondary shadow-sm hover-elevate">
                <i class="fas fa-arrow-left me-2"></i> Back to List
            </a>
            <?php else: ?>
            <a href="#heroFormCard" class="btn btn-primary shadow-sm hover-elevate">
                <i class="fas fa-plus me-2"></i> Create New Hero
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Main Form Column (Displays on Left) -->
        <div class="col-lg-5 mb-4 order-lg-2">
            <div class="card shadow-sm border-0" id="heroFormCard">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-0">
                        <?php echo $edit ? '<i class="fas fa-pen text-warning me-2"></i> Edit Hero Banner' : '<i class="fas fa-magic text-primary me-2"></i> Create Banner'; ?>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo $edit['id'] ?? '0'; ?>">
                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit['background_image'] ?? ''); ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Title</label>
                            <input type="text" class="form-control form-control-lg fw-bold" name="title" placeholder="e.g. Master Your Potential" value="<?php echo htmlspecialchars($edit['title'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Subtitle</label>
                            <textarea class="form-control" name="subtitle" rows="3" placeholder="A compelling description beneath the title..."><?php echo htmlspecialchars($edit['subtitle'] ?? ''); ?></textarea>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-muted small text-uppercase">Button Text</label>
                                <input type="text" class="form-control" name="cta_text" placeholder="e.g. Start Learning" value="<?php echo htmlspecialchars($edit['cta_text'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-muted small text-uppercase">Button Link</label>
                                <input type="text" class="form-control" name="cta_link" placeholder="e.g. /courses" value="<?php echo htmlspecialchars($edit['cta_link'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Background Image</label>
                            
                            <?php if (!empty($edit['background_image'])): ?>
                                <div class="mb-3 position-relative rounded overflow-hidden shadow-sm" style="height: 140px;">
                                    <img src="<?php echo htmlspecialchars($edit['background_image']); ?>" class="w-100 h-100 object-fit-cover" alt="Current Background">
                                    <div class="position-absolute bottom-0 start-0 w-100 bg-dark bg-opacity-75 text-white p-2 small">
                                        <i class="fas fa-image me-1"></i> Current Image
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="input-group mb-2">
                                <span class="input-group-text bg-light"><i class="fas fa-upload text-muted"></i></span>
                                <input type="file" class="form-control" name="background_upload" accept="image/*">
                            </div>
                            <div class="text-center text-muted small mb-2">- OR -</div>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-link text-muted"></i></span>
                                <input type="text" class="form-control" name="background_url" placeholder="Paste image URL here...">
                            </div>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" role="switch" id="activeSwitch" name="active" <?php echo (!empty($edit['active']) || !isset($edit)) ? 'checked' : ''; ?>>
                            <label class="form-check-label ms-2" for="activeSwitch">Set as Active Banner</label>
                            <div class="form-text mt-0">Active banners are displayed on the public homepage.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm hover-elevate">
                                <?php echo $edit ? '<i class="fas fa-save me-2"></i> Update Settings' : '<i class="fas fa-plus-circle me-2"></i> Publish Hero'; ?>
                            </button>
                            <?php if ($edit): ?>
                            <a href="hero.php" class="btn btn-light py-2">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Existings Records Column -->
        <div class="col-lg-7 mb-4 order-lg-1">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Library</h5>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2"><?php echo count($sections); ?> Total</span>
                </div>
                <div class="card-body p-0 mt-3">
                    <?php if (empty($sections)): ?>
                        <div class="text-center py-5">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-images fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-muted">No Hero Sections Yet</h5>
                            <p class="text-muted small">Create your first massive banner layout using the form to grab attention.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4 py-3" style="width: 50%">Preview & Title</th>
                                        <th class="py-3 text-center">Status</th>
                                        <th class="py-3 text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sections as $sec): ?>
                                    <tr class="<?php echo (isset($edit['id']) && $edit['id'] == $sec['id']) ? 'table-primary bg-opacity-10' : ''; ?>">
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded shadow-sm overflow-hidden me-3 position-relative" style="width: 80px; height: 50px; flex-shrink: 0; background-color: #f8f9fa;">
                                                    <?php if (!empty($sec['background_image'])): ?>
                                                        <img src="<?php echo htmlspecialchars($sec['background_image']); ?>" class="w-100 h-100 object-fit-cover" alt="Hero background">
                                                    <?php else: ?>
                                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted border">
                                                            <i class="fas fa-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1 fw-bold text-dark text-truncate" style="max-width: 200px;">
                                                        <?php echo htmlspecialchars($sec['title']); ?>
                                                    </h6>
                                                    <?php if (!empty($sec['cta_text']) || !empty($sec['cta_link'])): ?>
                                                    <div class="small text-muted d-flex align-items-center">
                                                        <i class="fas fa-mouse-pointer me-1" style="font-size: 10px;"></i> 
                                                        <?php echo htmlspecialchars($sec['cta_text'] ?: 'Button'); ?>
                                                        <span class="mx-1">&rarr;</span>
                                                        <span class="text-primary text-truncate" style="max-width: 80px;">
                                                            <?php echo htmlspecialchars($sec['cta_link'] ?: '#'); ?>
                                                        </span>
                                                    </div>
                                                    <?php else: ?>
                                                    <span class="small text-muted">No button configured</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 text-center">
                                            <?php if ($sec['active']): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">
                                                    <i class="fas fa-star me-1 small"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1 rounded-pill">
                                                    Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-end pe-4">
                                            <div class="btn-group shadow-sm">
                                                <a href="?edit=<?php echo $sec['id']; ?>#heroFormCard" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip">
                                                    <i class="fas fa-edit text-primary"></i>
                                                </a>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to completely delete this hero section?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="delete_id" value="<?php echo $sec['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-light text-danger rounded-end" title="Delete" data-bs-toggle="tooltip" <?php echo ($sec['active'] ? 'disabled' : ''); ?>>
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                            <?php if ($sec['active']): ?>
                                                <div class="mt-1 small text-muted text-end" style="font-size: 10px;">Cannot delete active</div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>

<?php include 'includes/footer.php'; ?>