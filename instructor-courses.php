<?php
/**
 * Instructor Courses - Instructor Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$instructor_id = $_SESSION['user_id'];

// Handle course deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $course_id = intval($_GET['id']);
    // Verify ownership before deleting
    $check = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
    $check->execute([$course_id, $instructor_id]);
    if ($check->fetch()) {
        if (deleteCourse($course_id)) {
            $success_msg = 'Course deleted successfully.';
        } else {
            $error_msg = 'Failed to delete course.';
        }
    } else {
        $error_msg = 'Unauthorized to delete this course.';
    }
}

// Get instructor courses
$stmt = $pdo->prepare("SELECT * FROM courses WHERE instructor_id = ? ORDER BY created_at DESC");
$stmt->execute([$instructor_id]);
$courses = $stmt->fetchAll();

$page_title = 'My Courses - Instructor Portal';

include 'includes/header.php';
?>

<div class="dashboard-header bg-dark text-white py-4 mb-4 border-bottom">
    <div class="container">
        <h3 class="fw-bold mb-1">My Courses</h3>
        <p class="text-white-50 small mb-0">Manage and update your curriculum.</p>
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-dark mb-0">Manage Courses</h4>
                <a href="instructor-course-form.php" class="btn btn-success btn-sm px-3 rounded-3 shadow-sm">
                    <i class="fas fa-plus me-1"></i> Add New Course
                </a>
            </div>

            <?php if (isset($success_msg)): ?><div class="alert alert-success alert-dismissible fade show shadow-sm mb-4"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
            <?php if (isset($error_msg)): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

            <?php if (empty($courses)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 bg-light bg-opacity-50">
                    <div class="py-5">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 80px; height: 80px;">
                            <i class="fas fa-book fa-2x text-success opacity-50"></i>
                        </div>
                        <h3 class="fw-bold mb-3">No Courses Created</h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">
                            You haven't created any courses yet. Start by adding your first course to the platform.
                        </p>
                        <a href="instructor-course-form.php" class="btn btn-success px-4 py-2 fw-bold">Create My First Course</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-responsive bg-white rounded-4 shadow-sm">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="px-4 py-3 border-0 small text-uppercase fw-bold text-muted">Course</th>
                                <th class="py-3 border-0 small text-uppercase fw-bold text-muted">Students</th>
                                <th class="py-3 border-0 small text-uppercase fw-bold text-muted">Status</th>
                                <th class="py-3 border-0 small text-uppercase fw-bold text-muted">Rating</th>
                                <th class="px-4 py-3 border-0 small text-uppercase fw-bold text-muted text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="" class="rounded-3" style="width: 48px; height: 32px; object-fit: cover;">
                                            <div>
                                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($course['title']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($course['category']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="d-flex align-items-center gap-1">
                                            <i class="fas fa-users text-muted small"></i>
                                            <span class="fw-bold"><?php echo $course['students_count']; ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <?php if ($course['status'] === 'published'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Live</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill px-3">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3">
                                        <div class="text-warning small">
                                            <?php echo displayStars($course['rating']); ?>
                                            <span class="text-muted ms-1">(<?php echo $course['reviews_count']; ?>)</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light rounded-circle shadow-sm" type="button" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-3">
                                                <li><a class="dropdown-item py-2" href="course-detail.php?id=<?php echo $course['id']; ?>"><i class="fas fa-eye me-2 text-primary"></i> View Page</a></li>
                                                <li><a class="dropdown-item py-2" href="instructor-course-form.php?id=<?php echo $course['id']; ?>"><i class="fas fa-edit me-2 text-success"></i> Edit Course</a></li>
                                                <li><a class="dropdown-item py-2" href="instructor-course-builder.php?course_id=<?php echo $course['id']; ?>"><i class="fas fa-cube me-2 text-info"></i> Course Builder</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item py-2 text-danger" href="?action=delete&id=<?php echo $course['id']; ?>" onclick="return confirm('Are you sure you want to delete this course and all its content?');"><i class="fas fa-trash-alt me-2"></i> Delete</a></li>
                                            </ul>
                                        </div>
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

<?php include 'includes/footer.php'; ?>
