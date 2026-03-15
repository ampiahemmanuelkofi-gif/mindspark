<?php
/**
 * Instructor Lesson Form - Root Level
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';
$lesson = null;
$lesson_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($lesson_id) {
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
    $stmt->execute([$lesson_id]);
    $lesson = $stmt->fetch();

    if (!$lesson) {
        header('Location: instructor-courses.php');
        exit;
    }

    $module = $pdo->query("SELECT * FROM modules WHERE id = " . $lesson['module_id'])->fetch();
    $course = $pdo->query("SELECT * FROM courses WHERE id = " . $lesson['course_id'])->fetch();

    if ($course['instructor_id'] != $user_id) {
        header('Location: instructor-dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $description = $_POST['description'] ?? '';
    $video_url = sanitize($_POST['video_url'] ?? '');
    $duration_minutes = intval($_POST['duration_minutes'] ?? 0);

    if (empty($title)) {
        $error = 'Please enter a lesson title.';
    } else {
        try {
            if ($lesson_id) {
                $stmt = $pdo->prepare("UPDATE lessons SET title = ?, description = ?, video_url = ?, duration_minutes = ?, updated_at = NOW() WHERE id = ?");
                if ($stmt->execute([$title, $description, $video_url, $duration_minutes, $lesson_id])) {
                    $success = 'Lesson updated successfully!';
                    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
                    $stmt->execute([$lesson_id]);
                    $lesson = $stmt->fetch();
                } else {
                    $error = 'Error updating lesson.';
                }
            }
        } catch (Exception $e) {
            $error = 'An error occurred: ' . $e->getMessage();
        }
    }
}

$page_title = 'Lesson Details - Instructor Portal';
include 'includes/header.php';
?>

<div class="dashboard-header bg-dark text-white py-5 mb-4 border-bottom">
    <div class="container">
        <h1 class="fw-bold mb-1">Lesson Editor</h1>
        <p class="lead text-white-50 mb-0"><?php echo htmlspecialchars($lesson['title'] ?? 'Lesson Details'); ?></p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include 'includes/instructor-sidebar.php'; ?>
        </div>

        <div class="col-lg-9">
            <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show shadow-sm mb-4"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

            <?php if ($lesson): ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-0">Edit Lesson</h4>
                        <nav aria-label="breadcrumb" class="small">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="instructor-course-builder.php?course_id=<?php echo $course['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($course['title']); ?></a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($module['title']); ?></li>
                            </ol>
                        </nav>
                    </div>
                    <a href="instructor-course-builder.php?course_id=<?php echo $course['id']; ?>" class="btn btn-outline-secondary btn-sm rounded-3">
                        <i class="fas fa-arrow-left me-1"></i> Back to Builder
                    </a>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <form method="POST">
                                    <div class="mb-4">
                                        <label class="form-label fw-bold small text-muted text-uppercase">Lesson Title *</label>
                                        <input type="text" class="form-control rounded-3" name="title" value="<?php echo htmlspecialchars($lesson['title']); ?>" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label fw-bold small text-muted text-uppercase">Description</label>
                                        <textarea class="form-control rounded-3" name="description" rows="10"><?php echo htmlspecialchars($lesson['description']); ?></textarea>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-8">
                                            <label class="form-label fw-bold small text-muted text-uppercase">Video URL</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light rounded-start-3"><i class="fas fa-video"></i></span>
                                                <input type="url" class="form-control rounded-end-3" name="video_url" placeholder="YouTube URL" value="<?php echo htmlspecialchars($lesson['video_url'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold small text-muted text-uppercase">Duration (min)</label>
                                            <input type="number" class="form-control rounded-3" name="duration_minutes" value="<?php echo htmlspecialchars($lesson['duration_minutes'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="mt-4 pt-3 border-top">
                                        <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-3 shadow-sm">
                                            <i class="fas fa-save me-2"></i> Save Changes
                                        </button>
                                        <a href="instructor-course-builder.php?course_id=<?php echo $course['id']; ?>" class="btn btn-light px-4 py-2 rounded-3">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 bg-light bg-opacity-50">
                            <div class="card-body p-4">
                                <h6 class="fw-bold mb-3">Lesson Info</h6>
                                <div class="d-flex flex-column gap-2 small">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Slug:</span>
                                        <code class="text-dark"><?php echo htmlspecialchars($lesson['slug']); ?></code>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Order Index:</span>
                                        <span class="fw-bold"><?php echo $lesson['order']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Created:</span>
                                        <span><?php echo date('M d, Y', strtotime($lesson['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5">
                    <i class="fas fa-search fa-3x text-muted opacity-25 mb-3"></i>
                    <p class="text-muted">Lesson not found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
