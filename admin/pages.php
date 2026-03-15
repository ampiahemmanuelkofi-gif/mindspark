<?php
require_once '../config/db.php';
require_once '../includes/session.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
$page_title = 'Pages - Admin Panel';

$success_msg = ''; $error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $page_id = (int)$_POST['page_id'];
    try {
        $pdo->prepare("DELETE FROM pages WHERE id = ?")->execute([$page_id]);
        $success_msg = "Page deleted.";
    } catch (Exception $e) { $error_msg = "Error: " . $e->getMessage(); }
}

try {
    $pages = $pdo->query("SELECT * FROM pages ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $pages = []; $error_msg = "Could not load pages."; }

include 'includes/header.php';
?>
<div class="container-fluid py-4">
    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-warning alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Pages</h2>
            <p class="text-muted mb-0 small">Manage static content pages on your platform</p>
        </div>
        <a href="page-form.php" class="btn btn-primary shadow-sm"><i class="fas fa-plus me-2"></i>New Page</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($pages)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-alt fa-3x text-muted mb-3 d-block opacity-25"></i>
                    <p class="text-muted mb-2">No pages yet.</p>
                    <a href="page-form.php" class="btn btn-sm btn-outline-primary">Create first page</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0">Page Title</th>
                            <th class="py-3 border-0">Slug</th>
                            <th class="py-3 border-0 text-center">Status</th>
                            <th class="py-3 border-0">Date</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pages as $page):
                            $pub = ($page['status'] ?? $page['published'] ?? 'published') === 'published' || $page['published'] ?? false;
                        ?>
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-3 d-flex align-items-center justify-content-center me-3" style="width:38px;height:38px;flex-shrink:0;">
                                        <i class="fas fa-file"></i>
                                    </div>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($page['title']); ?></span>
                                </div>
                            </td>
                            <td class="py-3"><code class="bg-light px-2 py-1 rounded small border">/<?php echo htmlspecialchars($page['slug']); ?></code></td>
                            <td class="py-3 text-center">
                                <?php if ($pub): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2">Published</span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 rounded-pill px-2">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 text-muted small"><?php echo date('M d, Y', strtotime($page['created_at'])); ?></td>
                            <td class="py-3 text-end pe-4">
                                <div class="btn-group shadow-sm">
                                    <a href="page-form.php?id=<?php echo $page['id']; ?>" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip"><i class="fas fa-edit text-primary"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this page?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="page_id" value="<?php echo $page['id']; ?>">
                                        <button class="btn btn-sm btn-light text-danger rounded-end" title="Delete" data-bs-toggle="tooltip"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-top text-muted small">Total: <strong><?php echo count($pages); ?></strong> pages</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',function(){[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el=>new bootstrap.Tooltip(el));});</script>
<?php include 'includes/footer.php'; ?>
