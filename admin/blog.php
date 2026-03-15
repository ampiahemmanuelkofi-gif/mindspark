<?php
/**
 * Blog Management - MindSpark
 */
require_once '../config/db.php';
require_once '../includes/session.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title = 'Blog Posts - Admin Panel';

$success_msg = '';
$error_msg = '';

if (isset($_GET['success'])) {
    $success_msg = "Post saved successfully.";
} elseif (isset($_GET['deleted'])) {
    $success_msg = "Post moved to trash/deleted successfully.";
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $post_id = (int)$_GET['delete'];
    
    try {
        // Get featured image to remove file
        $stmt = $pdo->prepare("SELECT featured_image FROM posts WHERE id = ?");
        $stmt->execute([$post_id]);
        $image = $stmt->fetchColumn();
        
        if ($image && file_exists('..' . str_replace('/mind', '', $image))) {
            @unlink('..' . str_replace('/mind', '', $image));
        }
        
        $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$post_id]);
        header('Location: /mind/admin/blog.php?deleted=1');
        exit;
    } catch (Exception $e) {
        $error_msg = "Failed to delete post: " . $e->getMessage();
    }
}

// Fetch posts
try {
    // Attempting to join with admin_users for author.
    // However, if author_id is missing or author doesn't exist, we use LEFT JOIN
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as author_name 
        FROM posts p
        LEFT JOIN admin_users u ON p.author_id = u.id
        ORDER BY p.created_at DESC
    ");
    $stmt->execute();
    $posts = $stmt->fetchAll();
} catch (Exception $e) {
    // Fallback if admin_users left join fails due to schema
    $stmt = $pdo->prepare("SELECT * FROM posts ORDER BY created_at DESC");
    $stmt->execute();
    $posts = $stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Blog Posts</h2>
        <a href="blog-form.php" class="btn btn-primary shadow-sm hover-elevate">
            <i class="fas fa-plus me-2"></i> Add New Post
        </a>
    </div>

    <!-- Posts List -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3" style="width: 40%">Title</th>
                            <th class="py-3">Status</th>
                            <th class="py-3">Author</th>
                            <th class="py-3">Date</th>
                            <th class="text-end pe-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($posts)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <div class="mb-3">
                                        <i class="fas fa-newspaper fa-3x text-light"></i>
                                    </div>
                                    <p class="mb-0">No blog posts found. <a href="blog-form.php" class="text-primary text-decoration-none border-bottom border-primary">Create your first post</a>.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <?php if ($post['featured_image']): ?>
                                                <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="Featured" class="rounded object-fit-cover me-3" style="width: 50px; height: 50px; flex-shrink: 0;">
                                            <?php else: ?>
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center me-3 text-muted" style="width: 50px; height: 50px; flex-shrink: 0;">
                                                    <i class="fas fa-image"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-1 fw-bold text-dark">
                                                    <a href="blog-form.php?id=<?php echo $post['id']; ?>" class="text-dark text-decoration-none">
                                                        <?php echo htmlspecialchars($post['title']); ?>
                                                    </a>
                                                </h6>
                                                <span class="text-muted small">/mind/blog-detail.php?slug=<?php echo htmlspecialchars($post['slug']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="py-3">
                                        <?php if ($post['status'] === 'published'): ?>
                                            <span class="badge bg-success-subtle text-success px-2 py-1 rounded-pill">
                                                <i class="fas fa-check-circle me-1"></i> Published
                                            </span>
                                        <?php elseif ($post['status'] === 'scheduled'): ?>
                                            <span class="badge bg-info-subtle text-info px-2 py-1 rounded-pill">
                                                <i class="fas fa-clock me-1"></i> Scheduled
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill">
                                                <i class="fas fa-edit me-1"></i> Draft
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td class="py-3 text-muted small">
                                        <?php echo htmlspecialchars($post['author_name'] ?? 'Admin'); ?>
                                    </td>
                                    
                                    <td class="py-3">
                                        <?php if ($post['status'] === 'published' && $post['published_at']): ?>
                                            <div class="fw-medium text-dark small">Published</div>
                                            <div class="text-muted small"><?php echo date('M d, Y', strtotime($post['published_at'])); ?></div>
                                        <?php else: ?>
                                            <div class="fw-medium text-dark small">Last Modified</div>
                                            <div class="text-muted small"><?php echo date('M d, Y', strtotime($post['updated_at'] ?? $post['created_at'])); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td class="text-end pe-4 py-3">
                                        <div class="btn-group shadow-sm">
                                            <a href="/mind/blog-detail.php?slug=<?php echo $post['slug']; ?>" target="_blank" class="btn btn-sm btn-light" title="Preview" data-bs-toggle="tooltip">
                                                <i class="fas fa-external-link-alt text-secondary"></i>
                                            </a>
                                            <a href="blog-form.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip">
                                                <i class="fas fa-edit text-primary"></i>
                                            </a>
                                            <a href="?delete=<?php echo $post['id']; ?>" class="btn btn-sm btn-light text-danger" title="Delete" data-bs-toggle="tooltip" onclick="return confirm('Are you sure you want to delete this post? This action cannot be undone.');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (!empty($posts)): ?>
            <div class="card-footer bg-white py-3 border-top-0 d-flex align-items-center justify-content-between text-muted small">
                <span>Total Posts: <strong><?php echo count($posts); ?></strong></span>
                
                <!-- Pagination could go here -->
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item disabled"><a class="page-link border-0 text-muted" href="#">Previous</a></li>
                        <li class="page-item active"><a class="page-link bg-primary border-primary rounded" href="#">1</a></li>
                        <li class="page-item disabled"><a class="page-link border-0 text-muted" href="#">Next</a></li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Initialize tooltips
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
