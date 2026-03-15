<?php
/**
 * My Courses - Student Dashboard
 * MindSpark Courses Platform
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$page_title = 'My Workspace - MindSpark Academy';

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Get enrolled courses
$enrolled_courses = getEnrolledCourses($_SESSION['user_id']);

// Apply filter
if ($filter === 'in_progress') {
    $enrolled_courses = array_filter($enrolled_courses, function ($course) {
        return $course['status'] === 'active' && (int)$course['progress'] < 100;
    });
} elseif ($filter === 'completed') {
    $enrolled_courses = array_filter($enrolled_courses, function ($course) {
        return $course['status'] === 'completed' || (int)$course['progress'] === 100;
    });
}

include 'includes/header.php';
?>

<style>
    :root {
        --glass-bg: rgba(255, 255, 255, 0.7);
        --glass-border: rgba(255, 255, 255, 0.3);
    }
    .dashboard-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 60px 0;
        margin-bottom: 40px;
        border-bottom: 1px solid rgba(0,0,0,0.05);
    }
    .course-card-premium {
        border: 1px solid var(--glass-border);
        background: var(--glass-bg);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease;
        overflow: hidden;
    }
    .course-card-premium:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    .course-card-premium .card-img-wrapper {
        position: relative;
        overflow: hidden;
        aspect-ratio: 16/9;
    }
    .course-card-premium .card-img-top {
        transition: transform 0.5s ease;
        object-fit: cover;
        width: 100%;
        height: 100%;
    }
    .course-card-premium:hover .card-img-top {
        transform: scale(1.1);
    }
    .progress-premium {
        height: 8px;
        border-radius: 10px;
        background-color: rgba(0,114,206,0.1);
    }
    .progress-premium .progress-bar {
        background: linear-gradient(90deg, var(--primary-blue), var(--primary-blue-alt));
        border-radius: 10px;
    }
    .nav-pills-premium {
        background: rgba(0,0,0,0.03);
        padding: 5px;
        border-radius: 12px;
        display: inline-flex;
    }
    .nav-pills-premium .nav-link {
        border-radius: 10px;
        color: #6c757d;
        font-weight: 500;
        padding: 8px 20px;
        transition: all 0.2s;
    }
    .nav-pills-premium .nav-link.active {
        background: #fff;
        color: var(--primary-blue);
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .badge-premium {
        padding: 6px 12px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
</style>

<div class="dashboard-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-primary bg-opacity-10 text-primary mb-3 px-3 py-2 fw-bold text-uppercase" style="letter-spacing:1px; font-size: 0.7rem;">Student Dashboard</span>
                <h1 class="display-5 fw-bold text-dark mb-2">Welcome Back, <?php echo explode(' ', htmlspecialchars($_SESSION['user_name']))[0]; ?>!</h1>
                <p class="lead text-muted mb-0">You're making great progress. Keep up the momentum!</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <div class="d-flex justify-content-lg-end gap-3 text-center">
                    <div class="px-3">
                        <h3 class="fw-bold text-primary mb-0"><?php echo count(getEnrolledCourses($_SESSION['user_id'])); ?></h3>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Enrolled</small>
                    </div>
                    <div class="vr text-muted opacity-25"></div>
                    <div class="px-3">
                        <?php 
                        $total_completed = count(array_filter(getEnrolledCourses($_SESSION['user_id']), fn($c) => $c['status'] === 'completed' || $c['progress'] == 100));
                        ?>
                        <h3 class="fw-bold text-success mb-0"><?php echo $total_completed; ?></h3>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Completed</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar Column -->
        <div class="col-lg-3">
            <?php include 'includes/student-sidebar.php'; ?>
        </div>

        <!-- Main Content Column -->
        <div class="col-lg-9">
            <div class="row mb-4">
                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <ul class="nav nav-pills-premium">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">All Courses</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $filter === 'in_progress' ? 'active' : ''; ?>" href="?filter=in_progress">In Progress</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $filter === 'completed' ? 'active' : ''; ?>" href="?filter=completed">Completed</a>
                        </li>
                    </ul>
                    <a href="/mind/courses.php" class="btn btn-primary btn-sm px-4 py-2 rounded-3 fw-bold shadow-sm">
                        <i class="fas fa-plus me-2"></i>New Course
                    </a>
                </div>
            </div>

            <!-- Courses Grid -->
            <?php if (empty($enrolled_courses)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 bg-light bg-opacity-50">
                    <div class="py-5">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 80px; height: 80px;">
                            <i class="fas fa-book-open fa-2x text-primary opacity-50"></i>
                        </div>
                        <h3 class="fw-bold mb-3">No match found</h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">
                            <?php if ($filter === 'all'): ?>
                                It looks like you haven't started your learning journey yet. Dive into our curriculum and start growing today!
                            <?php elseif ($filter === 'in_progress'): ?>
                                You don't have any courses currently in progress. Ready to start something new?
                            <?php else: ?>
                                Finish a course to see it here and earn your certificate of achievement.
                            <?php endif; ?>
                        </p>
                        <a href="/mind/courses.php" class="btn btn-gradient px-4 py-2 fw-bold">Browse Catalog</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($enrolled_courses as $course): ?>
                        <div class="col-md-6">
                            <div class="card course-card-premium h-100 border-0">
                                <div class="card-img-wrapper">
                                    <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>">
                                    <div class="position-absolute top-0 end-0 p-3">
                                        <?php if ($course['progress'] == 100 || $course['status'] === 'completed'): ?>
                                            <span class="badge badge-premium bg-success border-0 px-3"><i class="fas fa-check-circle me-1"></i> Done</span>
                                        <?php else: ?>
                                            <span class="badge badge-premium bg-primary border-0 px-3"><i class="fas fa-play-circle me-1"></i> Active</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body p-4 d-flex flex-column">
                                    <small class="text-primary fw-bold text-uppercase mb-2" style="font-size: 0.65rem; letter-spacing: 1px;">
                                        <?php echo htmlspecialchars($course['category'] ?? 'Category'); ?>
                                    </small>
                                    <h5 class="fw-bold text-dark mb-3 line-clamp-2" style="font-size: 1.1rem;">
                                        <?php echo htmlspecialchars($course['title']); ?>
                                    </h5>
                                    
                                    <!-- Progress Section -->
                                    <div class="mt-auto pt-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-bold text-muted" style="font-size: 0.75rem;">Progress</span>
                                            <span class="small fw-bold text-dark" style="font-size: 0.75rem;"><?php echo (int)$course['progress']; ?>%</span>
                                        </div>
                                        <div class="progress progress-premium mb-4">
                                            <div class="progress-bar" role="progressbar" style="width: <?php echo $course['progress']; ?>%" aria-valuenow="<?php echo $course['progress']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        
                                        <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                            <small class="text-muted" style="font-size: 0.7rem;"><i class="far fa-calendar-alt me-1"></i> <?php echo formatDate($course['enrolled_at']); ?></small>
                                            <div class="d-flex gap-2">
                                                <?php if ($course['progress'] == 100 || $course['status'] === 'completed'): ?>
                                                    <a href="/mind/certificate.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-success border-0 fw-bold px-0" style="font-size: 0.75rem;">
                                                        <i class="fas fa-certificate me-1"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($course['status'] === 'pending'): ?>
                                                    <a href="/mind/payment.php?course_id=<?php echo $course['id']; ?>" class="btn btn-warning btn-sm fw-bold px-3 py-1 rounded-pill" style="font-size: 0.65rem;">
                                                        <i class="fas fa-credit-card me-1"></i> Pay Now
                                                    </a>
                                                <?php else: ?>
                                                    <a href="/mind/watch.php?course_id=<?php echo $course['id']; ?>" class="btn btn-link p-0 text-decoration-none fw-bold text-primary" style="font-size: 0.75rem;">
                                                        Continue <i class="fas fa-arrow-right ms-1" style="font-size: 0.7rem;"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;  
    overflow: hidden;
}
</style>

<?php include 'includes/footer.php'; ?>