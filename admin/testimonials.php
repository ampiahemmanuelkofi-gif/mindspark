<?php
/**
 * Testimonials Manager - Admin Panel
 * Allows admin to add, edit and manage homepage testimonials.
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin login
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title = 'Testimonials - Admin Panel';

$success_msg = '';
$error_msg   = '';

// Handle simple actions from list (toggle / delete)
if (isset($_GET['action'], $_GET['id']) && ctype_digit($_GET['id'])) {
    $id = (int)$_GET['id'];

    try {
        if ($_GET['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
            $stmt->execute([$id]);
            $success_msg = 'Testimonial deleted successfully.';
        } elseif ($_GET['action'] === 'toggle_active') {
            $stmt = $pdo->prepare("UPDATE testimonials SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?");
            $stmt->execute([$id]);
            $success_msg = 'Testimonial visibility updated.';
        } elseif ($_GET['action'] === 'toggle_featured') {
            $stmt = $pdo->prepare("UPDATE testimonials SET featured = CASE WHEN featured = 1 THEN 0 ELSE 1 END WHERE id = ?");
            $stmt->execute([$id]);
            $success_msg = 'Testimonial featured flag updated.';
        }
    } catch (Exception $e) {
        $error_msg = 'Action failed: ' . $e->getMessage();
    }
}

// Handle Create / Update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid request. Please refresh the page and try again.';
    } else {
        $edit_id        = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
        $student_name   = sanitize($_POST['student_name'] ?? '');
        $student_role   = sanitize($_POST['student_role'] ?? '');
        $testimonial    = trim($_POST['testimonial_text'] ?? '');
        $rating         = (int)($_POST['rating'] ?? 5);
        $is_active      = isset($_POST['is_active']) ? 1 : 0;
        $is_featured    = isset($_POST['featured']) ? 1 : 0;

        if ($rating < 1 || $rating > 5) {
            $rating = 5;
        }

        if ($student_name === '' || $testimonial === '') {
            $error_msg = 'Please fill in at least the student name and testimonial text.';
        } else {
            try {
                if ($edit_id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE testimonials
                        SET student_name = :name,
                            student_role = :role,
                            testimonial_text = :text,
                            rating = :rating,
                            is_active = :active,
                            featured = :featured
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':name'     => $student_name,
                        ':role'     => $student_role,
                        ':text'     => $testimonial,
                        ':rating'   => $rating,
                        ':active'   => $is_active,
                        ':featured' => $is_featured,
                        ':id'       => $edit_id,
                    ]);
                    $success_msg = 'Testimonial updated successfully.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO testimonials (student_name, student_role, testimonial_text, rating, is_active, featured, created_at)
                        VALUES (:name, :role, :text, :rating, :active, :featured, NOW())
                    ");
                    $stmt->execute([
                        ':name'     => $student_name,
                        ':role'     => $student_role,
                        ':text'     => $testimonial,
                        ':rating'   => $rating,
                        ':active'   => $is_active,
                        ':featured' => $is_featured,
                    ]);
                    $success_msg = 'Testimonial added successfully.';
                }
            } catch (Exception $e) {
                $error_msg = 'Failed to save testimonial: ' . $e->getMessage();
            }
        }
    }
}

// Load record for editing, if requested
$edit = null;
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// Fetch all testimonials for listing
try {
    $testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY featured DESC, is_active DESC, created_at DESC")->fetchAll();
} catch (Exception $e) {
    $testimonials = [];
    if (!$error_msg) {
        $error_msg = 'Could not load testimonials: ' . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row align-items-start g-4">
        <!-- Form Column -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-1">
                        <?php echo $edit ? '<i class="fas fa-pen text-warning me-2"></i>Edit Testimonial' : '<i class="fas fa-comment-dots text-primary me-2"></i>Add Testimonial'; ?>
                    </h5>
                    <p class="text-muted small mb-3">
                        These testimonials appear in the "What Our Students Say" section on the homepage.
                    </p>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="id" value="<?php echo $edit['id'] ?? 0; ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Student Name <span class="text-danger">*</span></label>
                            <input type="text" name="student_name" class="form-control" required
                                   placeholder="e.g. Ahmed Al-Mansouri"
                                   value="<?php echo htmlspecialchars($edit['student_name'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Role / Title</label>
                            <input type="text" name="student_role" class="form-control"
                                   placeholder="e.g. Marketing Manager, Dubai"
                                   value="<?php echo htmlspecialchars($edit['student_role'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Rating</label>
                            <select name="rating" class="form-select">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>" <?php echo (($edit['rating'] ?? 5) == $i) ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> Star<?php echo $i > 1 ? 's' : ''; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <div class="form-text">Number of stars to show (1–5).</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Testimonial Text <span class="text-danger">*</span></label>
                            <textarea name="testimonial_text" class="form-control" rows="4" required
                                      placeholder="What did this student achieve or love about MindSpark?"><?php echo htmlspecialchars($edit['testimonial_text'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="isActiveSwitch" name="is_active"
                                   <?php echo (!isset($edit) || !empty($edit['is_active'])) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="isActiveSwitch">Visible on site</label>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" id="featuredSwitch" name="featured"
                                   <?php echo (!empty($edit['featured'])) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featuredSwitch">Mark as featured</label>
                            <div class="form-text">Featured testimonials appear first on the homepage.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i><?php echo $edit ? 'Update Testimonial' : 'Add Testimonial'; ?>
                            </button>
                            <?php if ($edit): ?>
                                <a href="/mind/admin/testimonials.php" class="btn btn-light">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- List Column -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">All Testimonials</h5>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                        <?php echo count($testimonials); ?> Total
                    </span>
                </div>
                <div class="card-body p-0 mt-3">
                    <?php if (empty($testimonials)): ?>
                        <div class="text-center py-5">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;">
                                <i class="fas fa-comment-dots fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-muted">No testimonials yet</h5>
                            <p class="text-muted small mb-0">Use the form to add your first student success story.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4 py-3" style="width:45%;">Student</th>
                                        <th class="py-3 text-center">Rating</th>
                                        <th class="py-3 text-center">Status</th>
                                        <th class="py-3 text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($testimonials as $t): ?>
                                        <tr class="<?php echo (isset($edit['id']) && $edit['id'] == $t['id']) ? 'table-primary bg-opacity-10' : ''; ?>">
                                            <td class="ps-4 py-3">
                                                <div class="d-flex align-items-start">
                                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-3"
                                                         style="width:40px;height:40px;font-weight:700;">
                                                        <?php echo strtoupper(substr($t['student_name'] ?? 'S', 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold small text-dark">
                                                            <?php echo htmlspecialchars($t['student_name']); ?>
                                                        </div>
                                                        <?php if (!empty($t['student_role'])): ?>
                                                            <div class="text-muted small">
                                                                <?php echo htmlspecialchars($t['student_role']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="text-muted small mt-1" style="max-width:360px;">
                                                            "<?php echo htmlspecialchars(mb_strimwidth($t['testimonial_text'], 0, 120, '…')); ?>"
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 text-center">
                                                <span class="text-warning">
                                                    <?php for ($i = 0; $i < (int)$t['rating']; $i++) echo '<i class="fas fa-star me-1"></i>'; ?>
                                                </span>
                                            </td>
                                            <td class="py-3 text-center">
                                                <?php if (!empty($t['is_active'])): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">
                                                        Active
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">
                                                        Hidden
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($t['featured'])): ?>
                                                    <div class="mt-1 small text-warning">
                                                        <i class="fas fa-star me-1"></i>Featured
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 text-end pe-4">
                                                <div class="btn-group shadow-sm">
                                                    <a href="?edit=<?php echo $t['id']; ?>#top" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip">
                                                        <i class="fas fa-edit text-primary"></i>
                                                    </a>
                                                    <a href="?action=toggle_active&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-light" title="Toggle visibility" data-bs-toggle="tooltip">
                                                        <i class="fas fa-eye<?php echo empty($t['is_active']) ? '-slash' : ''; ?> text-secondary"></i>
                                                    </a>
                                                    <a href="?action=toggle_featured&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-light" title="Toggle featured" data-bs-toggle="tooltip">
                                                        <i class="fas fa-star <?php echo !empty($t['featured']) ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-light text-danger rounded-end"
                                                       onclick="return confirm('Delete this testimonial permanently?');"
                                                       title="Delete" data-bs-toggle="tooltip">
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
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>

<?php include 'includes/footer.php'; ?>

