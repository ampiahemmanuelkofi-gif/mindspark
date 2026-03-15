<?php
/**
 * Instructor Students - Instructor Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$instructor_id = $_SESSION['user_id'];

// Get students enrolled in instructor's courses
$stmt = $pdo->prepare("SELECT 
    u.id, u.name, u.email, u.phone,
    c.title as course_title,
    e.status, e.progress_percentage as progress, e.created_at as enrolled_at
FROM enrollments e
JOIN users u ON e.user_id = u.id
JOIN courses c ON e.course_id = c.id
WHERE c.instructor_id = ?
ORDER BY e.created_at DESC");
$stmt->execute([$instructor_id]);
$students = $stmt->fetchAll();

$page_title = 'My Students - Instructor Portal';

include 'includes/header.php';
?>

<div class="dashboard-header bg-dark text-white py-4 mb-4 border-bottom">
    <div class="container">
        <h3 class="fw-bold mb-1">My Students</h3>
        <p class="text-white-50 small mb-0">Monitor student progress and engagement.</p>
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
            <h4 class="fw-bold text-dark mb-4">Enrolled Students</h4>

            <?php if (empty($students)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 bg-light bg-opacity-50">
                    <div class="py-5">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 80px; height: 80px;">
                            <i class="fas fa-user-graduate fa-2x text-success opacity-50"></i>
                        </div>
                        <h3 class="fw-bold mb-3">No Students Yet</h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">
                            Enrollments will appear here once students start joining your courses.
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-responsive bg-white rounded-4 shadow-sm">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="px-4 py-3 border-0 small text-uppercase fw-bold text-muted">Student</th>
                                <th class="py-3 border-0 small text-uppercase fw-bold text-muted">Course</th>
                                <th class="py-3 border-0 small text-uppercase fw-bold text-muted">Progress</th>
                                <th class="py-3 border-0 small text-uppercase fw-bold text-muted">Date</th>
                                <th class="px-4 py-3 border-0 small text-uppercase fw-bold text-muted text-end">Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center fw-bold small" style="width: 36px; height: 36px;">
                                                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($student['name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($student['email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="small fw-bold text-dark line-clamp-1" style="max-width: 150px;">
                                            <?php echo htmlspecialchars($student['course_title']); ?>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div style="width: 100px;">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span class="small fw-bold text-dark" style="font-size: 0.65rem;"><?php echo (int)$student['progress']; ?>%</span>
                                            </div>
                                            <div class="progress" style="height: 4px;">
                                                <div class="progress-bar bg-success" style="width: <?php echo $student['progress']; ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <small class="text-muted"><?php echo formatDate($student['enrolled_at']); ?></small>
                                    </td>
                                    <td class="px-4 py-3 text-end">
                                        <a href="mailto:<?php echo $student['email']; ?>" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                            <i class="fas fa-envelope"></i> Message
                                        </a>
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

<style>
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;  
    overflow: hidden;
}
</style>
<?php include 'includes/footer.php'; ?>
