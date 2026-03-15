<?php
/**
 * Admin Gallery Management - MindSpark
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin login
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title  = 'Gallery - Admin Panel';
$success_msg = '';
$error_msg   = '';

// Load item for editing (if any)
$edit_item = null;
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM gallery_items WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error_msg = 'Gallery item not found.';
    }
}

// Handle POST actions (create/update/delete/toggle)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid or expired request. Please try again.';
    } else {
        try {
            // CREATE or UPDATE
            if ($action === 'save') {
                $id          = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
                $title       = sanitize($_POST['title'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $featured    = isset($_POST['featured']) ? 1 : 0;
                $is_active   = isset($_POST['is_active']) ? 1 : 0;

                if ($title === '') {
                    $error_msg = 'Title is required.';
                } else {
                    // Handle image upload
                    $image_url = sanitize($_POST['existing_image'] ?? '');

                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $file    = $_FILES['image'];
                        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                        if (!in_array($ext, $allowed, true)) {
                            $error_msg = 'Invalid image type. Allowed: JPG, JPEG, PNG, GIF, WEBP.';
                        } else {
                            $upload_dir = '../uploads/gallery/';
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0777, true);
                            }
                            $filename = uniqid('gal_') . '.' . $ext;
                            $fullPath = $upload_dir . $filename;

                            if (move_uploaded_file($file['tmp_name'], $fullPath)) {
                                $image_url = '/mind/uploads/gallery/' . $filename;
                            } else {
                                $error_msg = 'Failed to upload image. Check file permissions.';
                            }
                        }
                    }

                    if (!$error_msg) {
                        if ($id > 0) {
                            // Update existing
                            $stmt = $pdo->prepare("
                                UPDATE gallery_items
                                SET title = ?, image_url = ?, description = ?, featured = ?, is_active = ?, updated_at = NOW()
                                WHERE id = ?
                            ");
                            $stmt->execute([$title, $image_url, $description, $featured, $is_active, $id]);
                            $success_msg = 'Gallery item updated successfully.';

                            // Refresh edit item
                            $stmt = $pdo->prepare('SELECT * FROM gallery_items WHERE id = ?');
                            $stmt->execute([$id]);
                            $edit_item = $stmt->fetch();
                        } else {
                            // Create new
                            $stmt = $pdo->prepare("
                                INSERT INTO gallery_items (title, image_url, description, featured, is_active, created_at, updated_at)
                                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                            ");
                            $stmt->execute([$title, $image_url, $description, $featured, $is_active]);
                            $success_msg = 'Gallery item created successfully.';
                            $_POST      = [];
                            $edit_item  = null;
                        }
                    }
                }
            }

            // DELETE
            if ($action === 'delete' && isset($_POST['id']) && ctype_digit($_POST['id'])) {
                $id = (int)$_POST['id'];

                // Remove file if local
                $stmt = $pdo->prepare('SELECT image_url FROM gallery_items WHERE id = ?');
                $stmt->execute([$id]);
                $img = $stmt->fetchColumn();
                if ($img && strpos($img, '/mind/uploads/') === 0) {
                    $localPath = '..' . str_replace('/mind', '', $img);
                    if (file_exists($localPath)) {
                        @unlink($localPath);
                    }
                }

                $del = $pdo->prepare('DELETE FROM gallery_items WHERE id = ?');
                $del->execute([$id]);
                $success_msg = 'Gallery item deleted successfully.';

                // If we were editing this item, reset the form
                if ($edit_item && (int)$edit_item['id'] === $id) {
                    $edit_item = null;
                }
            }

            // TOGGLE FEATURED
            if ($action === 'toggle_featured' && isset($_POST['id']) && ctype_digit($_POST['id'])) {
                $id   = (int)$_POST['id'];
                $stmt = $pdo->prepare('SELECT featured FROM gallery_items WHERE id = ?');
                $stmt->execute([$id]);
                $current = (int)$stmt->fetchColumn();
                $newVal  = $current ? 0 : 1;
                $upd     = $pdo->prepare('UPDATE gallery_items SET featured = ?, updated_at = NOW() WHERE id = ?');
                $upd->execute([$newVal, $id]);
                $success_msg = 'Featured status updated.';
            }

            // TOGGLE ACTIVE
            if ($action === 'toggle_active' && isset($_POST['id']) && ctype_digit($_POST['id'])) {
                $id   = (int)$_POST['id'];
                $stmt = $pdo->prepare('SELECT is_active FROM gallery_items WHERE id = ?');
                $stmt->execute([$id]);
                $current = (int)$stmt->fetchColumn();
                $newVal  = $current ? 0 : 1;
                $upd     = $pdo->prepare('UPDATE gallery_items SET is_active = ?, updated_at = NOW() WHERE id = ?');
                $upd->execute([$newVal, $id]);
                $success_msg = 'Visibility updated.';
            }
        } catch (Exception $e) {
            $error_msg = 'An error occurred: ' . $e->getMessage();
        }
    }
}

// Fetch all items for listing
try {
    $gallery_items = $pdo->query('SELECT * FROM gallery_items ORDER BY created_at DESC')->fetchAll();
} catch (Exception $e) {
    $gallery_items = [];
    if (!$error_msg) {
        $error_msg = 'Could not load gallery items: ' . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h2 class="fw-bold mb-0 text-dark">
                <i class="fas fa-camera-retro me-2 text-primary"></i>
                Gallery
            </h2>
            <p class="text-muted small mb-0 mt-1">
                Manage and organize visual assets across your platform.
            </p>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0">
            <?php if ($edit_item): ?>
                <a href="gallery.php" class="btn btn-outline-secondary shadow-sm hover-elevate">
                    <i class="fas fa-plus me-2"></i>New Upload
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Metrics -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-primary bg-opacity-10 text-primary">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="fw-bold text-uppercase mb-1 small text-primary">Total Items</h6>
                        <h2 class="fw-bold mb-0"><?php echo count($gallery_items); ?></h2>
                    </div>
                    <div class="bg-white rounded p-3 shadow-sm">
                        <i class="fas fa-images fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-warning bg-opacity-10 text-warning">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="fw-bold text-uppercase mb-1 small text-warning">Featured</h6>
                        <h2 class="fw-bold mb-0 text-dark">
                            <?php echo count(array_filter($gallery_items, fn($i) => (int)$i['featured'] === 1)); ?>
                        </h2>
                    </div>
                    <div class="bg-white rounded p-3 shadow-sm text-warning">
                        <i class="fas fa-star fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-success bg-opacity-10 text-success">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="fw-bold text-uppercase mb-1 small text-success">Visible</h6>
                        <h2 class="fw-bold mb-0 text-dark">
                            <?php echo count(array_filter($gallery_items, fn($i) => (int)$i['is_active'] === 1)); ?>
                        </h2>
                    </div>
                    <div class="bg-white rounded p-3 shadow-sm text-success">
                        <i class="fas fa-eye fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- List -->
        <div class="col-lg-7 order-lg-1">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">All Media</h5>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                        <?php echo count($gallery_items); ?> Total
                    </span>
                </div>
                <div class="card-body p-0 mt-3">
                    <?php if (empty($gallery_items)): ?>
                        <div class="text-center py-5">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-camera-retro fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-muted">No Media Found</h5>
                            <p class="text-muted small">Upload your first image to build your gallery.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4 py-3 border-0">Media</th>
                                        <th class="py-3 border-0 text-center">Status</th>
                                        <th class="py-3 border-0 text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($gallery_items as $item): ?>
                                        <tr class="<?php echo ($edit_item && $edit_item['id'] == $item['id']) ? 'table-primary bg-opacity-10' : ''; ?>">
                                            <td class="ps-4 py-3">
                                                <div class="d-flex align-items-center">
                                                    <div class="rounded shadow-sm overflow-hidden me-3" style="width: 80px; height: 60px; background-color: #f8f9fa; flex-shrink: 0;">
                                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                                                             alt="Gallery Image"
                                                             class="w-100 h-100 object-fit-cover">
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-1 fw-bold text-dark">
                                                            <?php echo htmlspecialchars($item['title'] ?? 'Untitled'); ?>
                                                        </h6>
                                                        <div class="small text-muted">
                                                            <i class="fas fa-clock me-1 text-muted"></i>
                                                            <?php echo $item['created_at'] ? date('M d, Y', strtotime($item['created_at'])) : '-'; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 text-center">
                                                <?php if ((int)$item['is_active'] === 1): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">
                                                        Visible
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">
                                                        Hidden
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ((int)$item['featured'] === 1): ?>
                                                    <div class="mt-1 small text-warning">
                                                        <i class="fas fa-star me-1"></i>Featured
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 text-end pe-4">
                                                <div class="btn-group shadow-sm">
                                                    <a href="<?php echo htmlspecialchars($item['image_url']); ?>"
                                                       target="_blank"
                                                       class="btn btn-sm btn-light"
                                                       title="View Full Image"
                                                       data-bs-toggle="tooltip">
                                                        <i class="fas fa-expand text-info"></i>
                                                    </a>

                                                    <a href="gallery.php?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-light"
                                                       title="Edit"
                                                       data-bs-toggle="tooltip">
                                                        <i class="fas fa-edit text-primary"></i>
                                                    </a>

                                                    <form method="POST" class="d-inline">
                                                        <?php echo getCsrfField(); ?>
                                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                        <input type="hidden" name="action" value="toggle_featured">
                                                        <button type="submit"
                                                                class="btn btn-sm <?php echo (int)$item['featured'] ? 'btn-warning text-white' : 'btn-light text-muted border'; ?>"
                                                                title="Toggle Featured"
                                                                data-bs-toggle="tooltip">
                                                            <i class="fas fa-star<?php echo (int)$item['featured'] ? '' : ' text-muted'; ?>"></i>
                                                        </button>
                                                    </form>

                                                    <form method="POST" class="d-inline">
                                                        <?php echo getCsrfField(); ?>
                                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                        <input type="hidden" name="action" value="toggle_active">
                                                        <button type="submit"
                                                                class="btn btn-sm btn-light"
                                                                title="Toggle Visibility"
                                                                data-bs-toggle="tooltip">
                                                            <i class="fas fa-eye<?php echo (int)$item['is_active'] ? '' : '-slash'; ?> text-secondary"></i>
                                                        </button>
                                                    </form>

                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this media permanently?');">
                                                        <?php echo getCsrfField(); ?>
                                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <button type="submit"
                                                                class="btn btn-sm btn-light text-danger rounded-end"
                                                                title="Delete"
                                                                data-bs-toggle="tooltip">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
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

        <!-- Form (Create / Edit) -->
        <div class="col-lg-5 order-lg-2">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-0">
                        <?php echo $edit_item ? '<i class="fas fa-pen text-warning me-2"></i>Edit Media' : '<i class="fas fa-cloud-upload-alt text-primary me-2"></i>Upload Media'; ?>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo $edit_item['id'] ?? 0; ?>">
                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit_item['image_url'] ?? ''); ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase">
                                Image <span class="text-danger"><?php echo $edit_item ? '' : '*'; ?></span>
                            </label>
                            <div class="mb-2">
                                <?php if (!empty($edit_item['image_url'])): ?>
                                    <div class="rounded overflow-hidden border bg-light" style="height: 160px; display:flex;align-items:center;justify-content:center;">
                                        <img src="<?php echo htmlspecialchars($edit_item['image_url']); ?>"
                                             alt="Current image"
                                             class="w-100 h-100 object-fit-cover">
                                    </div>
                                    <div class="form-text">Upload a new image only if you want to replace the current one.</div>
                                <?php endif; ?>
                            </div>
                            <input type="file"
                                   name="image"
                                   class="form-control"
                                   accept="image/*"
                                   <?php echo $edit_item ? '' : 'required'; ?>>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase">
                                Title <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="title"
                                   class="form-control"
                                   placeholder="A descriptive title"
                                   required
                                   value="<?php echo htmlspecialchars($edit_item['title'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase">Description</label>
                            <textarea name="description"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Optional details about this image..."><?php echo htmlspecialchars($edit_item['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-check form-switch mb-3 bg-light p-3 rounded border">
                            <input class="form-check-input ms-0 me-2"
                                   type="checkbox"
                                   role="switch"
                                   id="featuredSwitch"
                                   name="featured"
                                   <?php echo ($edit_item['featured'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold small" for="featuredSwitch">
                                <i class="fas fa-star text-warning me-1"></i>Feature on Homepage
                            </label>
                        </div>

                        <div class="form-check form-switch mb-4 bg-light p-3 rounded border">
                            <input class="form-check-input ms-0 me-2"
                                   type="checkbox"
                                   role="switch"
                                   id="activeSwitch"
                                   name="is_active"
                                   <?php echo (!isset($edit_item) || ($edit_item['is_active'] ?? 1)) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold small" for="activeSwitch">
                                <i class="fas fa-eye me-1 text-success"></i>Visible on Site
                            </label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i>
                                <?php echo $edit_item ? 'Update Media' : 'Upload & Save'; ?>
                            </button>
                            <?php if ($edit_item): ?>
                                <a href="gallery.php" class="btn btn-light py-2">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include 'includes/footer.php'; ?>

<?php
/**
 * Admin Gallery Management
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$page_title = 'Gallery - Admin Panel';

// Handle delete
$success_msg = '';
$error_msg = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') $success_msg = 'Gallery item deleted forever.';
    if ($_GET['msg'] === 'updated') $success_msg = 'Gallery item featured status updated.';
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    try {
        // Attempt to delete file (if it exists locally)
        $stmt = $pdo->prepare("SELECT image_url FROM gallery_items WHERE id = ?");
        $stmt->execute([$id]);
        $img = $stmt->fetchColumn();
        if ($img && strpos($img, '/mind/uploads/') === 0) {
            $localPath = '..' . str_replace('/mind', '', $img);
            if (file_exists($localPath)) {
                @unlink($localPath);
            }
        }

        // Delete row using a prepared statement
        $delStmt = $pdo->prepare("DELETE FROM gallery_items WHERE id = ?");
        $delStmt->execute([$id]);

        header("Location: gallery.php?msg=deleted");
        exit;
    } catch (Exception $e) {
        $error_msg = 'Failed to delete gallery item: ' . $e->getMessage();
    }
}

// Handle status toggle (featured)
if (isset($_GET['toggle_featured']) && is_numeric($_GET['toggle_featured'])) {
    $id = (int)$_GET['toggle_featured'];
    try {
        $stmt = $pdo->prepare("SELECT featured FROM gallery_items WHERE id = ?");
        $stmt->execute([$id]);
        $current = (int)$stmt->fetchColumn();

        $newVal = $current ? 0 : 1;
        $upd = $pdo->prepare("UPDATE gallery_items SET featured = ? WHERE id = ?");
        $upd->execute([$newVal, $id]);

        header("Location: gallery.php?msg=updated");
        exit;
    } catch (Exception $e) {
        $error_msg = 'Failed to update featured status: ' . $e->getMessage();
    }
}

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_gallery'])) {
    $type = $_POST['type'] ?? 'image';
    $title = sanitize($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $featured = isset($_POST['featured']) ? 1 : 0;

    // Validate inputs
    if (empty($title)) {
        $error_msg = 'Title is required';
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        $error_msg = 'Image is required';
    } else {
        // Handle file upload
        $file = $_FILES['image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($ext, $allowed)) {
            $filename = uniqid('gal_') . '.' . $ext;
            $upload_dir = '../uploads/gallery/';
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $full_path = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $full_path)) {
                $image_url = '/mind/uploads/gallery/' . $filename;
                
                // Insert into database
                $stmt = $pdo->prepare("INSERT INTO gallery_items (type, title, description, image_url, category, featured, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$type, $title, $description, $image_url, $category, $featured]);
                
                // If event, also save event details
                if ($type === 'event' && !empty($_POST['event_date'])) {
                    $event_date = $_POST['event_date'];
                    $event_location = $_POST['event_location'] ?? '';
                    
                    $last_id = $pdo->lastInsertId();
                    
                    // Check if event columns exist
                    try {
                        $update_stmt = $pdo->prepare("UPDATE gallery_items SET event_date = ?, event_location = ? WHERE id = ?");
                        $update_stmt->execute([$event_date, $event_location, $last_id]);
                    } catch (Exception $e) {
                        // ignore column error if schema doesn't have it
                    }
                }
                
                $success_msg = 'Gallery item uploaded successfully!';
            } else {
                $error_msg = 'Failed to upload image. Please check file permissions.';
            }
        } else {
            $error_msg = 'Invalid file type. Only images are allowed.';
        }
    }
}

// Get all gallery items
$gallery_items = $pdo->query("SELECT * FROM gallery_items WHERE is_active = 1 ORDER BY created_at DESC")->fetchAll();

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
            <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-camera-retro me-2 text-primary"></i> Gallery</h2>
            <p class="text-muted small mb-0 mt-1">Manage and organize visual assets across your platform.</p>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0 d-none d-md-block">
            <button class="btn btn-primary shadow-sm hover-elevate" type="button" data-bs-toggle="offcanvas" data-bs-target="#uploadCanvas">
                <i class="fas fa-cloud-upload-alt me-2"></i> Upload Media
            </button>
        </div>
    </div>

    <!-- Gallery Metrics -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-primary bg-opacity-10 text-primary">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="fw-bold text-uppercase mb-1 small text-primary">Total Items</h6>
                        <h2 class="fw-bold mb-0"><?php echo count($gallery_items); ?></h2>
                    </div>
                    <div class="bg-white rounded p-3 shadow-sm">
                        <i class="fas fa-images fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-warning bg-opacity-10 text-warning">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="fw-bold text-uppercase mb-1 small text-warning">Featured</h6>
                        <h2 class="fw-bold mb-0 text-dark"><?php echo count(array_filter($gallery_items, fn($item) => $item['featured'])); ?></h2>
                    </div>
                    <div class="bg-white rounded p-3 shadow-sm text-warning">
                        <i class="fas fa-star fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 bg-info bg-opacity-10 text-info">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <div>
                        <h6 class="fw-bold text-uppercase mb-1 small text-info">Events</h6>
                        <h2 class="fw-bold mb-0 text-dark"><?php echo count(array_filter($gallery_items, fn($item) => $item['type'] === 'event')); ?></h2>
                    </div>
                    <div class="bg-white rounded p-3 shadow-sm text-info">
                        <i class="fas fa-calendar-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if (empty($gallery_items)): ?>
                <div class="text-center py-5">
                    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-camera-retro fa-2x text-muted"></i>
                    </div>
                    <h5 class="text-muted">No Media Found</h5>
                    <p class="text-muted small">Upload your first image to build your gallery.</p>
                    <button class="btn btn-outline-primary shadow-sm" data-bs-toggle="offcanvas" data-bs-target="#uploadCanvas">Upload Media</button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4 py-3 border-0">Media Details</th>
                                <th class="py-3 border-0 text-center">Type/Category</th>
                                <th class="py-3 border-0 text-center">Featured</th>
                                <th class="text-end pe-4 py-3 border-0">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($gallery_items as $item): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="rounded shadow-sm overflow-hidden me-3" style="width: 80px; height: 60px; background-color: #f8f9fa; flex-shrink: 0;">
                                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="Gallery Image" class="w-100 h-100 object-fit-cover">
                                            </div>
                                            <div>
                                                <h6 class="mb-1 fw-bold text-dark"><?php echo htmlspecialchars($item['title']); ?></h6>
                                                <span class="text-muted small"><i class="fas fa-clock me-1 text-muted"></i> <?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge bg-<?php echo $item['type'] === 'event' ? 'info' : 'primary'; ?> bg-opacity-10 text-<?php echo $item['type'] === 'event' ? 'info' : 'primary'; ?> px-2 py-1 rounded-pill mb-1 d-inline-block">
                                            <?php echo ucfirst($item['type']); ?>
                                        </span>
                                        <?php if ($item['category']): ?>
                                            <div class="small fw-semibold text-secondary"><?php echo htmlspecialchars($item['category']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 text-center">
                                        <a href="?toggle_featured=<?php echo $item['id']; ?>" class="btn btn-sm <?php echo $item['featured'] ? 'btn-warning text-white' : 'btn-light text-muted border'; ?> rounded-pill shadow-sm" title="Toggle Featured" data-bs-toggle="tooltip">
                                            <i class="fas fa-star <?php echo $item['featured'] ? '' : 'text-muted'; ?>"></i>
                                        </a>
                                    </td>
                                    <td class="text-end pe-4 py-3">
                                        <div class="btn-group shadow-sm">
                                            <a href="<?php echo htmlspecialchars($item['image_url']); ?>" target="_blank" class="btn btn-sm btn-light" title="View Full Image" data-bs-toggle="tooltip">
                                                <i class="fas fa-expand text-info"></i>
                                            </a>
                                            <a href="?delete=<?php echo $item['id']; ?>" class="btn btn-sm btn-light text-danger rounded-end" onclick="return confirm('Are you sure you want to delete this media?');" title="Delete" data-bs-toggle="tooltip">
                                                <i class="fas fa-trash"></i>
                                            </a>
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

<!-- Upload Offcanvas -->
<div class="offcanvas offcanvas-end border-0 shadow" tabindex="-1" id="uploadCanvas" aria-labelledby="uploadCanvasLabel">
    <div class="offcanvas-header bg-light border-bottom">
        <h5 class="offcanvas-title fw-bold" id="uploadCanvasLabel"><i class="fas fa-cloud-upload-alt text-primary me-2"></i> Upload Media</h5>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-4 text-center">
                <div class="border border-dashed rounded p-4 bg-light position-relative">
                    <i class="fas fa-image fa-3x text-muted mb-2"></i>
                    <p class="mb-0 text-muted small fw-bold">Select image file</p>
                    <input type="file" name="image" class="form-control mt-3" accept="image/*" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small text-muted text-uppercase">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" placeholder="A descriptive title" required>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-bold small text-muted text-uppercase">Type</label>
                    <select name="type" class="form-select" id="gallery-type">
                        <option value="image">Standard Image</option>
                        <option value="event">Event Image</option>
                    </select>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-bold small text-muted text-uppercase">Category</label>
                    <input type="text" name="category" class="form-control" placeholder="e.g. Workshop">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small text-muted text-uppercase">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Additional details..."></textarea>
            </div>

            <!-- Event fields -->
            <div id="event-fields" class="bg-light p-3 rounded mb-3 border d-none">
                <h6 class="fw-bold small text-muted mb-2"><i class="fas fa-calendar-alt text-info me-1"></i> Event Details</h6>
                <div class="mb-2">
                    <label class="small text-muted">Date & Time</label>
                    <input type="datetime-local" name="event_date" class="form-control form-control-sm">
                </div>
                <div>
                    <label class="small text-muted">Location</label>
                    <input type="text" name="event_location" class="form-control form-control-sm" placeholder="e.g. Center Stage">
                </div>
            </div>

            <div class="form-check form-switch mb-4 bg-light p-3 rounded border">
                <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="featuredSwitch" name="featured">
                <label class="form-check-label fw-bold small" for="featuredSwitch">Feature on Homepage</label>
            </div>

            <button type="submit" name="upload_gallery" class="btn btn-primary w-100 py-2 fw-bold shadow-sm hover-elevate">
                <i class="fas fa-upload me-2"></i> Upload & Save
            </button>
        </form>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Event fields toggle
        const typeSelect = document.getElementById('gallery-type');
        const eventFields = document.getElementById('event-fields');
        if(typeSelect && eventFields) {
            typeSelect.addEventListener('change', function() {
                if (this.value === 'event') {
                    eventFields.classList.remove('d-none');
                } else {
                    eventFields.classList.add('d-none');
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
