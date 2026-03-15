<?php
/**
 * Admin Dashboard - MindSpark
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title = 'Dashboard - Admin Panel';
$stats = getStats();

try {
    $stmt = $pdo->prepare("
        SELECT e.*, u.name as student_name, c.title as course_title
        FROM enrollments e
        INNER JOIN users u ON e.user_id = u.id
        INNER JOIN courses c ON e.course_id = c.id
        ORDER BY e.created_at DESC LIMIT 6
    ");
    $stmt->execute();
    $recent_enrollments = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('[Admin Dashboard] recent_enrollments query failed: ' . $e->getMessage());
    $recent_enrollments = [];
}

try {
    $stmt = $pdo->prepare("SELECT * FROM posts ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $recent_posts = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('[Admin Dashboard] recent_posts query failed: ' . $e->getMessage());
    $recent_posts = [];
}

try {
    $stmt = $pdo->prepare("SELECT title, students_count, rating FROM courses ORDER BY students_count DESC LIMIT 5");
    $stmt->execute();
    $top_courses = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('[Admin Dashboard] top_courses query failed: ' . $e->getMessage());
    $top_courses = [];
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Greeting Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Dashboard</h2>
            <p class="text-muted mb-0">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></strong>! Here's what's happening today.</p>
        </div>
        <div class="text-muted small d-none d-md-block">
            <i class="fas fa-calendar-alt me-2 text-primary"></i><?php echo date('l, F d, Y'); ?>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <?php
        $stat_items = [
            ['label'=>'Total Courses','value'=>$stats['total_courses'],'icon'=>'fa-book','color'=>'primary','link'=>'courses.php'],
            ['label'=>'Total Students','value'=>number_format($stats['total_students']),'icon'=>'fa-users','color'=>'success','link'=>'students.php'],
            ['label'=>'Enrollments','value'=>number_format($stats['total_enrollments']),'icon'=>'fa-clipboard-list','color'=>'info','link'=>'enrollments.php'],
            ['label'=>'Revenue','value'=>formatPrice($stats['total_revenue']),'icon'=>'fa-dollar-sign','color'=>'warning','link'=>'enrollments.php'],
        ];
        foreach($stat_items as $s): ?>
        <div class="col-sm-6 col-xl-3">
            <a href="<?php echo $s['link']; ?>" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100 hover-elevate" style="transition: transform .2s; cursor:pointer;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted text-uppercase fw-bold small mb-1" style="letter-spacing:.5px;"><?php echo $s['label']; ?></p>
                                <h2 class="fw-bold mb-0 text-dark"><?php echo $s['value']; ?></h2>
                            </div>
                            <div class="bg-<?php echo $s['color']; ?> bg-opacity-10 text-<?php echo $s['color']; ?> rounded-3 p-3">
                                <i class="fas <?php echo $s['icon']; ?> fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Quick Actions -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h6 class="fw-bold text-muted text-uppercase small mb-3" style="letter-spacing:.5px;">Quick Actions</h6>
            <div class="d-flex flex-wrap gap-2">
                <a href="course-form.php" class="btn btn-primary shadow-sm"><i class="fas fa-plus me-2"></i>New Course</a>
                <a href="blog-form.php" class="btn btn-outline-primary shadow-sm"><i class="fas fa-pen me-2"></i>New Blog Post</a>
                <a href="event-form.php" class="btn btn-outline-info shadow-sm"><i class="fas fa-calendar-plus me-2"></i>New Event</a>
                <a href="gallery.php" class="btn btn-outline-secondary shadow-sm"><i class="fas fa-image me-2"></i>Gallery</a>
                <a href="hero.php" class="btn btn-outline-warning shadow-sm"><i class="fas fa-images me-2"></i>Hero Banners</a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Enrollments -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-clipboard-list text-info me-2"></i>Recent Enrollments</h6>
                    <a href="enrollments.php" class="btn btn-sm btn-light text-primary fw-semibold">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3 border-0">Student</th>
                                    <th class="py-3 border-0">Course</th>
                                    <th class="py-3 border-0 text-center">Progress</th>
                                    <th class="py-3 border-0 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_enrollments)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">No enrollments yet</td></tr>
                                <?php else: foreach ($recent_enrollments as $e): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold text-dark small"><?php echo htmlspecialchars($e['student_name']); ?></div>
                                        </td>
                                        <td class="py-3 small text-muted"><?php echo htmlspecialchars(mb_strimwidth($e['course_title'],0,30,'…')); ?></td>
                                        <td class="py-3 text-center">
                                            <div class="d-flex align-items-center gap-2 justify-content-center">
                                                <div class="progress flex-grow-1" style="height:5px;max-width:80px;">
                                                    <div class="progress-bar" style="width:<?php echo $e['progress_percentage'] ?? $e['progress'] ?? 0; ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?php echo $e['progress_percentage'] ?? $e['progress'] ?? 0; ?>%</small>
                                            </div>
                                        </td>
                                        <td class="py-3 text-center">
                                            <?php $st=$e['status']; ?>
                                            <span class="badge bg-<?php echo $st==='active'?'primary':($st==='completed'?'success':'secondary'); ?> bg-opacity-10 text-<?php echo $st==='active'?'primary':($st==='completed'?'success':'secondary'); ?> rounded-pill px-2"><?php echo ucfirst($st); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right panel -->
        <div class="col-lg-5">
            <!-- Top Courses -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-fire text-danger me-2"></i>Top Courses</h6>
                    <a href="courses.php" class="btn btn-sm btn-light text-primary fw-semibold">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($top_courses)): ?>
                        <p class="text-muted text-center py-4 small">No courses yet</p>
                    <?php else: foreach($top_courses as $c): ?>
                        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-semibold small text-dark text-truncate" style="max-width:180px;"><?php echo htmlspecialchars($c['title']); ?></div>
                            <div class="text-end">
                                <div class="small fw-bold text-primary"><?php echo number_format($c['students_count']); ?> students</div>
                                <div class="text-warning small"><i class="fas fa-star"></i> <?php echo $c['rating'] ?? '0.0'; ?></div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Recent Blog Posts -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-newspaper text-primary me-2"></i>Recent Posts</h6>
                    <a href="blog.php" class="btn btn-sm btn-light text-primary fw-semibold">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recent_posts)): ?>
                        <p class="text-muted text-center py-4 small">No posts yet. <a href="blog-form.php">Create one</a>.</p>
                    <?php else: foreach($recent_posts as $p): ?>
                        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                            <div class="text-truncate me-2" style="max-width:180px;">
                                <a href="blog-form.php?id=<?php echo $p['id']; ?>" class="text-dark text-decoration-none fw-semibold small"><?php echo htmlspecialchars($p['title']); ?></a>
                            </div>
                            <span class="badge bg-<?php echo $p['status']==='published'?'success':($p['status']==='draft'?'warning':'secondary'); ?> bg-opacity-10 text-<?php echo $p['status']==='published'?'success':($p['status']==='draft'?'warning':'secondary'); ?> rounded-pill px-2 small"><?php echo ucfirst($p['status']); ?></span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.hover-elevate:hover { transform: translateY(-3px); box-shadow: 0 .5rem 1.5rem rgba(0,0,0,.1) !important; }
</style>

<?php include 'includes/footer.php'; ?>