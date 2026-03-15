<?php
/**
 * Student Certificates - Student Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$page_title = 'My Certificates - MindSpark Academy';

// Get enrolled courses (used for certificates)
$enrolled_courses = getEnrolledCourses($_SESSION['user_id']);
$completed_courses = array_filter($enrolled_courses, function ($course) {
    return (int)$course['progress'] == 100 || $course['status'] === 'completed';
});

include 'includes/header.php';
?>

<div class="dashboard-header bg-light py-5 mb-4 border-bottom">
    <div class="container">
        <h1 class="fw-bold text-dark mb-0">Certificates & Awards</h1>
        <p class="lead text-muted">A record of your professional achievements.</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include 'includes/student-sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <?php if (empty($completed_courses)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 bg-light bg-opacity-50">
                    <div class="py-5">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 80px; height: 80px;">
                            <i class="fas fa-award fa-2x text-primary opacity-50"></i>
                        </div>
                        <h3 class="fw-bold mb-3">No Certificates Yet</h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">
                            Complete a course to 100% to unlock your professional certification.
                        </p>
                        <a href="my-courses.php" class="btn btn-primary px-4 py-2 fw-bold">View My Courses</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($completed_courses as $course): ?>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                                <div class="p-4 d-flex align-items-start gap-3">
                                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; flex-shrink: 0;">
                                        <i class="fas fa-certificate fa-lg"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($course['title']); ?></h5>
                                        <p class="small text-muted mb-3">Issued on <?php echo formatDate($course['date_completed'] ?? $course['updated_at']); ?></p>
                                        <div class="d-flex gap-2">
                                            <a href="certificate.php?course_id=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm rounded-3 px-3">
                                                <i class="fas fa-eye me-1"></i> View
                                            </a>
                                            <a href="certificate.php?course_id=<?php echo $course['id']; ?>" class="btn btn-outline-primary btn-sm rounded-3 px-3" target="_blank">
                                                <i class="fas fa-print me-1"></i> Print
                                            </a>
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

<?php include 'includes/footer.php'; ?>
