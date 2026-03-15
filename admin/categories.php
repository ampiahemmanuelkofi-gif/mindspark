<?php
require_once '../config/db.php';
require_once '../includes/session.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
$page_title = 'Categories - Admin Panel';

$success_msg = ''; $error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $cat_id = (int)$_POST['category_id'];
    try {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$cat_id]);
        $success_msg = "Category deleted.";
    } catch (Exception $e) { $error_msg = "Error: " . $e->getMessage(); }
}

$categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM post_categories pc WHERE pc.category_id = c.id) as post_count FROM categories c ORDER BY c.name")->fetchAll();

include 'includes/header.php';
?>
<div class="container-fluid py-4">
    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Categories</h2>
            <p class="text-muted mb-0 small">Organize courses and blog posts into categories</p>
        </div>
        <a href="category-form.php" class="btn btn-primary shadow-sm"><i class="fas fa-plus me-2"></i>New Category</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($categories)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-folder-open fa-3x text-muted mb-3 d-block opacity-25"></i>
                    <p class="text-muted mb-2">No categories yet.</p>
                    <a href="category-form.php" class="btn btn-sm btn-outline-primary">Create first category</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0">Category</th>
                            <th class="py-3 border-0">Slug</th>
                            <th class="py-3 border-0">Description</th>
                            <th class="py-3 border-0 text-center">Posts</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-warning bg-opacity-10 text-warning rounded-3 d-flex align-items-center justify-content-center me-3" style="width:38px;height:38px;flex-shrink:0;">
                                        <i class="fas fa-folder"></i>
                                    </div>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($cat['name']); ?></span>
                                </div>
                            </td>
                            <td class="py-3"><code class="bg-light px-2 py-1 rounded small border"><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                            <td class="py-3 text-muted small"><?php echo htmlspecialchars(mb_strimwidth($cat['description'] ?? '',0,60,'…')); ?></td>
                            <td class="py-3 text-center">
                                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2"><?php echo $cat['post_count'] ?? 0; ?></span>
                            </td>
                            <td class="py-3 text-end pe-4">
                                <div class="btn-group shadow-sm">
                                    <a href="category-form.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip"><i class="fas fa-edit text-primary"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button class="btn btn-sm btn-light text-danger rounded-end" title="Delete" data-bs-toggle="tooltip"><i class="fas fa-trash"></i></button>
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
<script>document.addEventListener('DOMContentLoaded',function(){[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el=>new bootstrap.Tooltip(el));});</script>
<?php include 'includes/footer.php'; ?>
