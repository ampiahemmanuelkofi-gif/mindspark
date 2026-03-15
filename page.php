<?php
/**
 * Generic Static Page Renderer
 * Renders records from the `pages` table by slug.
 *
 * Example URLs:
 *  - /mind/page.php?slug=about-us
 *  - /mind/page/about-us   (if you add a rewrite rule)
 */

require_once 'config/db.php';
require_once 'includes/session.php';

// Try to get slug from query string first
$slug = trim($_GET['slug'] ?? '', '/');

// Fallback: try to derive from /page/{slug} style URL
if ($slug === '') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (preg_match('#/page/([^/]+)$#', $path, $m)) {
        $slug = $m[1];
    }
}

if ($slug === '') {
    http_response_code(404);
    $page_title = 'Page Not Found - MindSpark Academy';
    include 'includes/header.php';
    ?>
    <section class="section-py">
        <div class="container text-center">
            <h1 class="display-5 fw-bold mb-3">Page not found</h1>
            <p class="text-muted mb-4">We couldn&apos;t find the page you&apos;re looking for.</p>
            <a href="/mind/index.php" class="btn btn-gradient px-4">Back to Home</a>
        </div>
    </section>
    <?php
    include 'includes/footer.php';
    exit;
}

// Fetch page row
try {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $page = null;
}

// Handle missing or unpublished pages
if (!$page) {
    http_response_code(404);
    $page_title = 'Page Not Found - MindSpark Academy';
    include 'includes/header.php';
    ?>
    <section class="section-py">
        <div class="container text-center">
            <h1 class="display-5 fw-bold mb-3">Page not found</h1>
            <p class="text-muted mb-4">We couldn&apos;t find any content for this URL.</p>
            <a href="/mind/index.php" class="btn btn-gradient px-4">Back to Home</a>
        </div>
    </section>
    <?php
    include 'includes/footer.php';
    exit;
}

// Determine publish status in a schema-tolerant way
$is_published = true;
if (array_key_exists('status', $page)) {
    $is_published = ($page['status'] === 'published');
} elseif (array_key_exists('published', $page)) {
    $is_published = (int)$page['published'] === 1;
}

if (!$is_published) {
    http_response_code(404);
    $page_title = 'Page Not Available - MindSpark Academy';
    include 'includes/header.php';
    ?>
    <section class="section-py">
        <div class="container text-center">
            <h1 class="display-5 fw-bold mb-3">Page not available</h1>
            <p class="text-muted mb-4">This page is currently in draft or unpublished state.</p>
            <a href="/mind/index.php" class="btn btn-gradient px-4">Back to Home</a>
        </div>
    </section>
    <?php
    include 'includes/footer.php';
    exit;
}

// Render the page
$page_title = htmlspecialchars($page['title']) . ' — MindSpark Academy';
include 'includes/header.php';
?>


<?php
// Slugs that have their own full-page components (skip generic hero + content)
$_custom_slugs = ['pricing', 'about', 'contact'];
$_slug_lower   = strtolower($slug);
?>

<?php if (!in_array($_slug_lower, $_custom_slugs)): ?>
<!-- STATIC PAGE HERO -->
<section class="page-hero-premium">
    <div class="container text-center text-white">
        <span class="badge bg-white bg-opacity-10 text-white mb-3 px-3 py-2" style="font-size:.78rem;letter-spacing:.8px;">
            <i class="fas fa-file-alt me-2"></i>Static Page
        </span>
        <h1 class="fw-bold display-5 mb-3">
            <?php echo htmlspecialchars($page['title']); ?>
        </h1>
    </div>
</section>

<!-- PAGE CONTENT -->
<section class="section-py">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <article class="static-page-content">
                    <?php echo $page['content'] ?? ''; ?>
                </article>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
// Include dedicated full-page components for custom slugs
$_component_map = [
    'pricing' => __DIR__ . '/components/pricing-section.php',
    'about'   => __DIR__ . '/components/about-section.php',
    'contact' => __DIR__ . '/components/contact-section.php',
];
if (isset($_component_map[$_slug_lower]) && file_exists($_component_map[$_slug_lower])) {
    include $_component_map[$_slug_lower];
}
?>

<?php include 'includes/footer.php'; ?>
