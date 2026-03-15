<?php
/**
 * Tool Logos Manager — Admin Panel
 * Manage the AI tool logos shown in the infinite marquee on the homepage.
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title  = 'Tool Logos — Admin Panel';
$success_msg = '';
$error_msg   = '';

// Ensure upload directory exists
$upload_dir = '../uploads/tools/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid request token.';
    } else {
        $id         = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name       = sanitize($_POST['name'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active  = isset($_POST['is_active']) ? 1 : 0;
        $logo_url   = $_POST['existing_logo'] ?? '';

        if (empty($name)) {
            $error_msg = 'Tool name is required.';
        } else {
            // Handle Image Upload
            if (isset($_FILES['logo_upload']) && $_FILES['logo_upload']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['logo_upload'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'svg', 'webp'];
                
                if (in_array($ext, $allowed)) {
                    $filename = uniqid('tool_') . '.' . $ext;
                    $dest = $upload_dir . $filename;
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        // Delete old file if updating
                        if ($id > 0 && !empty($logo_url) && strpos($logo_url, '/mind/uploads/tools/') === 0) {
                            @unlink('..' . str_replace('/mind', '', $logo_url));
                        }
                        $logo_url = '/mind/uploads/tools/' . $filename;
                    } else {
                        $error_msg = "Failed to upload logo.";
                    }
                } else {
                    $error_msg = "Invalid file type. Allowed: JPG, PNG, SVG, WEBP.";
                }
            }

            if (!$error_msg) {
                if (empty($logo_url)) {
                    $error_msg = 'Logo image is required.';
                } else {
                    try {
                        if ($id > 0) {
                            $stmt = $pdo->prepare("UPDATE tool_logos SET name=?, logo_url=?, sort_order=?, is_active=? WHERE id=?");
                            $stmt->execute([$name, $logo_url, $sort_order, $is_active, $id]);
                            $success_msg = "Tool logo updated successfully.";
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO tool_logos (name, logo_url, sort_order, is_active) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$name, $logo_url, $sort_order, $is_active]);
                            $success_msg = "Tool logo added successfully.";
                        }
                        header('Location: tool-logos.php?saved=1');
                        exit;
                    } catch (PDOException $e) {
                        $error_msg = "Database Error: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $del_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT logo_url FROM tool_logos WHERE id = ?");
        $stmt->execute([$del_id]);
        $img = $stmt->fetchColumn();
        
        if ($img && strpos($img, '/mind/uploads/tools/') === 0 && file_exists('..' . str_replace('/mind', '', $img))) {
            @unlink('..' . str_replace('/mind', '', $img));
        }
        
        $pdo->prepare("DELETE FROM tool_logos WHERE id = ?")->execute([$del_id]);
        $success_msg = "Tool logo deleted.";
    } catch (PDOException $e) {
        $error_msg = "Could not delete: " . $e->getMessage();
    }
}

if (isset($_GET['saved'])) $success_msg = 'Saved successfully.';

// Fetch logos
$logos = $pdo->query("SELECT * FROM tool_logos ORDER BY sort_order ASC, id ASC")->fetchAll();

// Edit mode
$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tool_logos WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-microchip text-primary me-2"></i>AI Tool Logos</h2>
            <p class="text-muted mb-0">Manage logos for the infinite marquee slider on the homepage.</p>
        </div>
        <a href="/mind/index.php" target="_blank" class="btn btn-outline-primary shadow-sm">
            <i class="fas fa-external-link-alt me-2"></i>View Homepage
        </a>
    </div>

    <?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-1">
                        <?php echo $edit ? '<i class="fas fa-pen text-warning me-2"></i>Edit Tool' : '<i class="fas fa-plus text-primary me-2"></i>Add AI Tool'; ?>
                    </h5>
                    <p class="text-muted small">Upload a transparent logo (SVG or PNG preferred).</p>
                </div>
                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data" id="logoForm">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo $edit['id'] ?? 0; ?>">
                        <input type="hidden" name="existing_logo" value="<?php echo htmlspecialchars($edit['logo_url'] ?? ''); ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Tool Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. ChatGPT"
                                   value="<?php echo htmlspecialchars($edit['name'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Logo File <span class="text-danger">*</span></label>
                            <?php if (!empty($edit['logo_url'])): ?>
                                <div class="mb-2 p-2 bg-light rounded text-center">
                                    <img src="<?php echo htmlspecialchars($edit['logo_url']); ?>" style="max-height: 40px;" alt="Preview">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="logo_upload" class="form-control" <?php echo $edit ? '' : 'required'; ?> accept="image/*">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="<?php echo (int)($edit['sort_order'] ?? count($logos)); ?>">
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" id="activeSwitch" name="is_active"
                                   <?php echo (!isset($edit) || !empty($edit['is_active'])) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="activeSwitch">Active in Slider</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i><?php echo $edit ? 'Update Logo' : 'Add Logo'; ?>
                            </button>
                            <?php if ($edit): ?>
                            <a href="tool-logos.php" class="btn btn-light">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Logo Gallery</h5>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2"><?php echo count($logos); ?> Total</span>
                </div>
                <div class="card-body p-0 mt-3">
                    <?php if (empty($logos)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-images fa-3x text-light mb-3"></i>
                        <h5 class="text-muted">No logos added yet</h5>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3">Logo</th>
                                    <th class="py-3">Name</th>
                                    <th class="py-3 text-center">Order</th>
                                    <th class="py-3 text-center">Status</th>
                                    <th class="py-3 text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($logos as $logo): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="p-2 bg-light rounded d-inline-block" style="width: 80px; text-align: center;">
                                        <img src="<?php echo htmlspecialchars($logo['logo_url']); ?>" style="max-height: 30px; max-width: 60px;" alt="Logo">
                                    </div>
                                </td>
                                <td class="py-3 fw-bold"><?php echo htmlspecialchars($logo['name']); ?></td>
                                <td class="py-3 text-center"><?php echo $logo['sort_order']; ?></td>
                                <td class="py-3 text-center">
                                    <?php if ($logo['is_active']): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2 py-1">Hidden</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-end pe-4">
                                    <div class="btn-group shadow-sm">
                                        <a href="?edit=<?php echo $logo['id']; ?>" class="btn btn-sm btn-light"><i class="fas fa-edit text-primary"></i></a>
                                        <a href="?action=delete&id=<?php echo $logo['id']; ?>" class="btn btn-sm btn-light text-danger" onclick="return confirm('Delete this logo?');"><i class="fas fa-trash"></i></a>
                                    </div>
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

<?php include 'includes/footer.php'; ?>
