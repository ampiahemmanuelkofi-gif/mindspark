<?php
/**
 * Instructor Dashboard - Instructor Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$instructor_id = $_SESSION['user_id'];

// Get instructor stats
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_courses,
    SUM(students_count) as total_students,
    AVG(rating) as avg_rating
FROM courses WHERE instructor_id = ?");
$stmt->execute([$instructor_id]);
$stats = $stmt->fetch();

$page_title = 'Instructor Dashboard - MindSpark Academy';

include 'includes/header.php';
?>

<div class="dashboard-header bg-dark text-white py-4 mb-4 border-bottom">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-success bg-opacity-25 text-success mb-2 px-2 py-1 fw-bold text-uppercase" style="letter-spacing:1px; font-size: 0.65rem;">Instructor Workspace</span>
                <h3 class="fw-bold mb-1">Hello, Coach <?php echo explode(' ', htmlspecialchars($_SESSION['user_name']))[0]; ?>!</h3>
                <p class="text-white-50 small mb-0">Manage your courses and help your students excel.</p>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include 'includes/instructor-sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Stats Cards -->
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-book fa-lg"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1"><?php echo $stats['total_courses'] ?? 0; ?></h3>
                        <p class="text-muted text-uppercase fw-bold small mb-0">Total Courses</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1"><?php echo $stats['total_students'] ?? 0; ?></h3>
                        <p class="text-muted text-uppercase fw-bold small mb-0">Total Students</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-star fa-lg"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?></h3>
                        <p class="text-muted text-uppercase fw-bold small mb-0">Avg Rating</p>
                    </div>
                </div>
            </div>

            <!-- Welcome/Action Section -->
            <div class="card border-0 shadow-sm rounded-4 p-5 bg-primary text-white mb-5 overflow-hidden position-relative">
                <div class="position-relative z-index-1">
                    <h2 class="fw-bold mb-3">Ready to share your knowledge?</h2>
                    <p class="mb-4 opacity-75 lead" style="max-width: 500px;">Create amazing content and reach students globally. Your expertise is what drives MindSpark Academy.</p>
                    <a href="admin/course-form.php" class="btn btn-light px-4 py-2 fw-bold text-primary rounded-3 shadow-sm">
                        <i class="fas fa-plus me-2"></i>Create New Course
                    </a>
                </div>
                <i class="fas fa-graduation-cap position-absolute bottom-0 end-0 me-n4 mb-n4 opacity-10" style="font-size: 20rem;"></i>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
