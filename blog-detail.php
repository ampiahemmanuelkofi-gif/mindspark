<?php
/**
 * Blog Post Detail Page
 */

require_once 'config/db.php';
require_once 'includes/session.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$post = null;
$error = '';

if ($slug) {
    // Get post by slug with category name and increment views
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.id AS category_id, c.slug AS category_slug 
                           FROM posts p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.slug = ? AND p.status = 'published'");
    $stmt->execute([$slug]);
    $post = $stmt->fetch();
    
    if ($post) {
        // Increment views
        $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?")->execute([$post['id']]);
        $page_title = htmlspecialchars($post['title']) . ' - MindSpark Blog';
    } else {
        $error = "Post not found";
    }
} else {
    $error = "Invalid post";
}

include 'includes/header.php';
?>

<main class="main-content">
    <?php if ($post): ?>
        <!-- Post Header -->
        <section class="py-5" style="background: linear-gradient(135deg, #0072CE 0%, #1A8CB8 100%); color: white;">
            <div class="container">
                <div class="mb-3">
                    <span class="badge bg-light text-primary">
                    <a href="blog.php?category=<?php echo urlencode($post['category_slug'] ?? ''); ?>" class="text-decoration-none text-primary">
                        <?php echo htmlspecialchars($post['category_name']); ?>
                    </a>
                </span>
                </div>
                <h1 class="display-4 fw-bold mb-3"><?php echo htmlspecialchars($post['title']); ?></h1>
                <div class="d-flex gap-3">
                    <small><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($post['published_at'])); ?></small>
                    <small><i class="fas fa-eye"></i> <?php echo $post['views']; ?> views</small>
                </div>
            </div>
        </section>

        <!-- Post Content -->
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-8">
                    <article class="post-content">
                        <?php if ($post['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" class="img-fluid rounded mb-4" alt="<?php echo htmlspecialchars($post['title']); ?>">
                        <?php endif; ?>
                        
                        <div class="post-body">
                            <?php echo $post['content']; ?>
                        </div>

                        <!-- Share Section -->
                        <div class="mt-5 pt-4 border-top">
                            <h6 class="fw-bold mb-3">Share this post:</h6>
                            <div class="d-flex gap-2">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fab fa-facebook"></i> Facebook
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($post['title']); ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fab fa-twitter"></i> Twitter
                                </a>
                                <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fab fa-linkedin"></i> LinkedIn
                                </a>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Related Posts -->
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">📚 Related Posts</h5>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php
                            $related = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug 
                                                     FROM posts p 
                                                     LEFT JOIN categories c ON p.category_id = c.id 
                                                     WHERE p.status = 'published' AND p.category_id = ? AND p.id != ? 
                                                     ORDER BY p.published_at DESC LIMIT 3");
                            $related->execute([$post['category_id'], $post['id']]);
                            $related_posts = $related->fetchAll();
                            
                            if (count($related_posts) > 0):
                                foreach ($related_posts as $rel):
                            ?>
                                <a href="blog-detail.php?slug=<?php echo htmlspecialchars($rel['slug']); ?>" class="list-group-item list-group-item-action">
                                    <h6 class="mb-1"><?php echo htmlspecialchars(substr($rel['title'], 0, 40)); ?></h6>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($rel['published_at'])); ?></small>
                                </a>
                            <?php 
                                endforeach;
                            else:
                            ?>
                                <div class="p-3 text-center text-muted">
                                    No related posts
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Back to Blog -->
                    <a href="blog.php" class="btn btn-outline-primary w-100 mb-4">
                        <i class="fas fa-arrow-left"></i> Back to Blog
                    </a>

                    <!-- Newsletter -->
                    <div class="card shadow-sm border-0 bg-light">
                        <div class="card-body">
                            <h5 class="card-title mb-3">📧 Get Updates</h5>
                            <form>
                                <div class="mb-2">
                                    <input type="email" class="form-control" placeholder="Your email" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 btn-sm">
                                    Subscribe
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="container py-5">
            <div class="alert alert-danger">
                <h4><?php echo htmlspecialchars($error); ?></h4>
                <p><a href="blog.php">Back to blog</a></p>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
.post-content {
    font-size: 1.05rem;
    line-height: 1.8;
}
.post-content h2, .post-content h3 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
    color: #003366;
}
.post-content p {
    margin-bottom: 1rem;
}
.post-content a {
    color: #0072CE;
    text-decoration: none;
}
.post-content a:hover {
    text-decoration: underline;
}
</style>

<?php include 'includes/footer.php'; ?>
