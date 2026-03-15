<?php
/**
 * Admin Page Form - Create/Edit
 */
require_once '../config/db.php';
require_once '../includes/session.php';

if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$page_row = null;
$message = ''; $error = '';

$page_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if ($page_id) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ?");
    $stmt->execute([$page_id]);
    $page_row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$page_row) { $error = "Page not found."; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = trim($_POST['title'] ?? '');
    $slug      = trim($_POST['slug'] ?? '');
    $content   = $_POST['content'] ?? '';
    $published = isset($_POST['published']) ? 1 : 0;
    $meta_desc = trim($_POST['meta_description'] ?? '');

    if (empty($slug) && $title) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    }

    if (empty($title) || empty($slug)) {
        $error = "Title and slug are required.";
    } else {
        try {
            if ($page_id) {
                $stmt = $pdo->prepare("UPDATE pages SET title=?, slug=?, content=?, published=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([$title, $slug, $content, $published, $page_id]);
                $message = "Page updated successfully!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO pages (title, slug, content, published, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$title, $slug, $content, $published]);
                $page_id = $pdo->lastInsertId();
                $message = "Page created successfully!";
            }
            $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ?");
            $stmt->execute([$page_id]);
            $page_row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$page_title = ($page_id ? 'Edit Page' : 'New Page') . ' - Admin Panel';
include 'includes/header.php';
?>

<!-- TinyMCE -->
<script src="https://cdn.tiny.cloud/1/5vwcc3i13z4fyeo0c7q1lvujjglddnqdsoy1cq66lv6fk09r/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
<script>
tinymce.init({
    selector: '#pageContent',
    height: 480,
    menubar: true,
    plugins: ['anchor','autolink','charmap','codesample','link','lists','media','searchreplace','table','visualblocks','wordcount'],
    toolbar: 'undo redo | blocks fontsize | bold italic underline | link table | align numlist bullist | removeformat',
    content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif; font-size: 14px; line-height: 1.6; }'
});
</script>

<div class="container-fluid py-4">
    <?php if ($message): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?php echo $page_id ? 'Edit Page' : 'Create New Page'; ?></h2>
            <p class="text-muted mb-0 small">Build a static content page for your platform</p>
        </div>
        <a href="pages.php" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Pages
        </a>
    </div>

    <form method="POST">
        <div class="row g-4">

            <!-- Main Column -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-file-alt text-secondary me-2"></i>Page Content</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Page Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg fw-bold" id="pageTitle" name="title" placeholder="e.g. About Us" required
                                value="<?php echo htmlspecialchars($page_row['title'] ?? ''); ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">URL Slug <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted small">/page/</span>
                                <input type="text" class="form-control" id="pageSlug" name="slug" placeholder="about-us" required
                                    value="<?php echo htmlspecialchars($page_row['slug'] ?? ''); ?>">
                            </div>
                            <div class="form-text">Lowercase, hyphens only. Auto-generated from the title.</div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Page Content <span class="text-danger">*</span></label>
                            <textarea id="pageContent" name="content" rows="12"><?php
                                // Default template for new pages (only when not editing and no POST data)
                                if (!$page_id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
                                    echo htmlspecialchars(
                                        "<h2>Your Page Title</h2>\n" .
                                        "<p>Use this area to describe your page. You can add headings, paragraphs, images, and lists using the editor toolbar.</p>\n" .
                                        "<h3>Section Heading</h3>\n" .
                                        "<ul>\n" .
                                        "  <li>Key point one</li>\n" .
                                        "  <li>Key point two</li>\n" .
                                        "  <li>Key point three</li>\n" .
                                        "</ul>\n"
                                    );
                                } else {
                                    echo htmlspecialchars($page_row['content'] ?? '');
                                }
                            ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Publish Box -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-paper-plane text-primary me-2"></i>Publish Settings</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-4 bg-light p-3 rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="published" name="published" <?php echo ($page_row['published'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold small" for="published">
                                <i class="fas fa-globe me-1 text-success"></i> Published
                            </label>
                            <div class="form-text mt-1">Visible to public visitors when enabled.</div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                                <i class="fas fa-<?php echo $page_id ? 'save' : 'plus-circle'; ?> me-2"></i>
                                <?php echo $page_id ? 'Update Page' : 'Publish Page'; ?>
                            </button>
                            <a href="pages.php" class="btn btn-light py-2">Cancel</a>
                        </div>
                    </div>
                </div>

                <!-- Info box -->
                <div class="card border-0 shadow-sm bg-secondary bg-opacity-5">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3"><i class="fas fa-info-circle text-secondary me-2"></i>About Pages</h6>
                        <p class="text-muted small mb-0">Static pages are for standalone content like <em>About Us</em>, <em>Privacy Policy</em>, <em>Terms of Service</em>, and <em>Contact</em> that doesn't change frequently.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Auto-slug from page title
document.getElementById('pageTitle').addEventListener('input', function() {
    const slugField = document.getElementById('pageSlug');
    if (!slugField.dataset.edited) {
        slugField.value = this.value
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/\s+/g, '-');
    }
});
document.getElementById('pageSlug').addEventListener('input', function() {
    this.dataset.edited = 'true';
});
</script>

<?php include 'includes/footer.php'; ?>
