<?php
/**
 * Admin Category Form - Create/Edit
 */
require_once '../config/db.php';
require_once '../includes/session.php';

if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$category = null;
$message = ''; $error = '';

$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if ($cat_id) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$cat_id]);
    $category = $stmt->fetch();
    if (!$category) { $error = "Category not found."; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $slug        = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($slug) && $name) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
    }

    if (empty($name) || empty($slug)) {
        $error = "Name is required.";
    } else {
        try {
            if ($cat_id) {
                $stmt = $pdo->prepare("UPDATE categories SET name=?, slug=?, description=? WHERE id=?");
                $stmt->execute([$name, $slug, $description, $cat_id]);
                $message = "Category updated successfully!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
                $stmt->execute([$name, $slug, $description]);
                $cat_id = $pdo->lastInsertId();
                $message = "Category created successfully!";
            }
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$cat_id]);
            $category = $stmt->fetch();
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$page_title = ($cat_id ? 'Edit Category' : 'New Category') . ' - Admin Panel';
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($message): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?php echo $cat_id ? 'Edit Category' : 'Create Category'; ?></h2>
            <p class="text-muted mb-0 small">Organize your courses and blog posts with categories</p>
        </div>
        <a href="categories.php" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Categories
        </a>
    </div>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-folder text-warning me-2"></i>Category Details</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg fw-bold" id="catName" name="name" placeholder="e.g. Web Development" required
                                value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">URL Slug <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted small">/category/</span>
                                <input type="text" class="form-control" id="catSlug" name="slug" placeholder="web-development" required
                                    value="<?php echo htmlspecialchars($category['slug'] ?? ''); ?>">
                            </div>
                            <div class="form-text">Lowercase letters, numbers, and hyphens only. Auto-generated from the name.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Description <span class="text-muted small">(optional)</span></label>
                            <textarea class="form-control" name="description" rows="4" placeholder="Brief description of this category…"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
                                <i class="fas fa-<?php echo $cat_id ? 'save' : 'plus-circle'; ?> me-2"></i>
                                <?php echo $cat_id ? 'Update Category' : 'Create Category'; ?>
                            </button>
                            <a href="categories.php" class="btn btn-light px-4 py-2">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm bg-warning bg-opacity-5 border border-warning border-opacity-10">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-warning mb-3"><i class="fas fa-lightbulb me-2"></i>Category Best Practices</h6>
                    <ul class="text-muted small ps-3 mb-0">
                        <li class="mb-2">Use broad, recognizable terms</li>
                        <li class="mb-2">Keep names under 3 words</li>
                        <li class="mb-2">Slugs should always be lowercase with hyphens</li>
                        <li>A good description helps with SEO</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-generate slug from name
document.getElementById('catName').addEventListener('input', function() {
    const slugField = document.getElementById('catSlug');
    if (!slugField.dataset.edited) {
        slugField.value = this.value
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/\s+/g, '-');
    }
});
document.getElementById('catSlug').addEventListener('input', function() {
    this.dataset.edited = 'true';
});
</script>
<?php include 'includes/footer.php'; ?>
