<?php
/**
 * Blog / News Page - Public
 */

require_once 'config/db.php';
require_once 'includes/session.php';

$page_title = 'Blog & News - MindSpark Courses';
$category_name = '';
if (isset($_GET['category']) && $_GET['category'] !== '') {
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE slug = ?");
    $stmt->execute([$_GET['category']]);
    $category_name = $stmt->fetchColumn() ?: '';
    if ($category_name) {
        $page_title = htmlspecialchars($category_name) . " - Blog & News";
    }
}

// Build base posts query
$filter_sql = '';
$params = [];
if (isset($_GET['category']) && $_GET['category'] !== '') {
    $filter_sql = 'AND c.slug = ?';
    $params[] = $_GET['category'];
}

// Get all published posts (new posts table)
$sql = "SELECT p.*, c.name as category_name FROM posts p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'published' $filter_sql 
        ORDER BY p.published_at DESC LIMIT 12";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Get featured posts
$featured = $pdo->query("SELECT p.*, c.name as category_name FROM posts p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'published' AND p.featured = 1 ORDER BY p.published_at DESC LIMIT 3")->fetchAll();

// Fetch categories with counts
$categories_list = $pdo->query("SELECT c.id, c.name, c.slug, COUNT(p.id) AS post_count 
                               FROM categories c 
                               LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published' 
                               GROUP BY c.id ORDER BY c.name")->fetchAll();

include 'includes/header.php';
?>

<main class="main-content">
    <!-- Hero Section -->
    <section class="py-5" style="background: linear-gradient(135deg, #0072CE 0%, #1A8CB8 100%); color: white;">
        <div class="container">
            <h1 class="display-4 fw-bold mb-3">Blog & News</h1>
            <p class="lead">Latest updates, tips, and insights from our community</p>
        </div>
    </section>

    <div class="container py-5">
        <div class="row g-4">
            <!-- Main Content -->
            <div class="col-lg-8">
                <?php if (count($posts) > 0): ?>
                    <div class="row g-4">
                        <?php foreach ($posts as $post): ?>
                            <div class="col-md-6">
                                <div class="card h-100 shadow-sm border-0 post-card">
                                    <?php if ($post['featured_image']): ?>
                                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($post['title']); ?>" style="height: 200px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <div class="mb-2">
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($post['category_name'] ?? ''); ?></span>
                                            <?php if ($post['featured']): ?>
                                                <span class="badge bg-warning text-dark">Featured</span>
                                            <?php endif; ?>
                                        </div>
                                        <h5 class="card-title">
                                            <a href="blog-detail.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars($post['title']); ?>
                                            </a>
                                        </h5>
                                        <p class="card-text text-muted">
                                            <?php echo htmlspecialchars(substr($post['excerpt'] ?? strip_tags($post['content']), 0, 100)); ?>...
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($post['published_at'])); ?>
                                                <i class="fas fa-eye ms-3"></i> <?php echo $post['views']; ?> views
                                            </small>
                                            <a href="blog-detail.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="btn btn-sm btn-primary">
                                                Read More
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <nav class="mt-5">
                        <ul class="pagination justify-content-center">
                            <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">Next</a></li>
                        </ul>
                    </nav>

                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <h5>No posts yet</h5>
                        <p>Check back soon for updates and news from MindSpark Academy!</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Featured Posts Widget -->
                <?php if (count($featured) > 0): ?>
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">⭐ Featured</h5>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($featured as $feat): ?>
                                <a href="blog-detail.php?slug=<?php echo htmlspecialchars($feat['slug']); ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars(substr($feat['title'], 0, 45)); ?></h6>
                                            <small class="text-muted"><?php echo date('M d, Y', strtotime($feat['published_at'])); ?></small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Categories Widget -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">📂 Categories</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (count($categories_list) > 0): ?>
                            <?php foreach ($categories_list as $cat): ?>
                                <a href="blog.php?category=<?php echo urlencode($cat['slug']); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $cat['post_count']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-3 text-center text-muted">No categories found</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Newsletter Widget -->
                <div class="card shadow-sm border-0 bg-light">
                    <div class="card-body">
                        <h5 class="card-title mb-3">📧 Subscribe to Updates</h5>
                        <form>
                            <div class="mb-2">
                                <input type="email" class="form-control" placeholder="Your email" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                Subscribe
                            </button>
                        </form>
                        <small class="text-muted d-block mt-2">Get weekly updates delivered to your inbox</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.post-card {
    transition: all 0.3s ease;
}
.post-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0, 114, 206, 0.15) !important;
}
</style>

<?php include 'includes/footer.php'; ?>
