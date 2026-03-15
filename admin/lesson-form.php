<?php
/**
 * Lesson Form - Create/Edit Lesson
 * Admin Panel - MindSpark Courses Platform
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require instructor login
requireInstructor('/mind/admin/login.php');

$is_admin = isset($_SESSION['admin_id']);
$user_id = $_SESSION['user_id'] ?? 0;

$page_title = 'Lesson Form - Admin Panel';
$error = '';
$success = '';
$lesson = null;
$lesson_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch lesson if editing
if ($lesson_id) {
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
    $stmt->execute([$lesson_id]);
    $lesson = $stmt->fetch();

    if (!$lesson) {
        header('Location: /mind/admin/courses.php');
        exit;
    }

    // Get module and course info
    $module = $pdo->query("SELECT * FROM modules WHERE id = " . $lesson['module_id'])->fetch();
    $course = $pdo->query("SELECT * FROM courses WHERE id = " . $lesson['course_id'])->fetch();

    // Ownership check for instructors
    if (!$is_admin && $course['instructor_id'] != $user_id) {
        header('Location: /mind/instructor-dashboard.php');
        exit;
    }
}

// Handle form submission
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
                // Update lesson
                $stmt = $pdo->prepare("UPDATE lessons SET title = ?, description = ?, video_url = ?, duration_minutes = ?, updated_at = NOW() WHERE id = ?");
                if ($stmt->execute([$title, $description, $video_url, $duration_minutes, $lesson_id])) {
                    $success = 'Lesson updated successfully!';
                    // Refresh lesson data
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

include 'includes/header.php';
?>

<!-- Header -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="fw-bold mb-1">
            <i class="fas fa-file-alt me-2"></i> Lesson Details
        </h2>
        <?php if ($lesson && $module && $course): ?>
            <p class="text-muted mb-0">
                <small>
                    <a href="/mind/admin/course-builder.php?course_id=<?php echo $course['id']; ?>" class="text-decoration-none">
                        <?php echo htmlspecialchars($course['title']); ?>
                    </a>
                    / <?php echo htmlspecialchars($module['title']); ?>
                </small>
            </p>
        <?php endif; ?>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($lesson && $module && $course): ?>
            <a href="/mind/admin/course-builder.php?course_id=<?php echo $course['id']; ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Course Builder
            </a>
        <?php else: ?>
            <a href="/mind/admin/courses.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Courses
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Alerts -->
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fas fa-check-circle me-1"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fas fa-exclamation-circle me-1"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($lesson): ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0 fw-bold">Lesson Information</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <!-- Title -->
                        <div class="mb-3">
                            <label for="title" class="form-label fw-bold">Lesson Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($lesson['title']); ?>" required>
                            <small class="text-muted">Enter a descriptive title for this lesson</small>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                      placeholder="Lesson overview and learning objectives..."><?php echo htmlspecialchars($lesson['description']); ?></textarea>
                        </div>

                        <!-- Video URL -->
                        <div class="mb-3">
                            <label for="video_url" class="form-label fw-bold">Video URL</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-video"></i></span>
                                <input type="url" class="form-control" id="video_url" name="video_url" 
                                       placeholder="https://www.youtube.com/embed/dQw4w9WgXcQ"
                                       value="<?php echo htmlspecialchars($lesson['video_url'] ?? ''); ?>">
                            </div>
                            <small class="text-muted">YouTube embed URL or video provider link</small>
                        </div>

                        <!-- Duration -->
                        <div class="mb-3">
                            <label for="duration_minutes" class="form-label fw-bold">Duration (minutes)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" 
                                       min="0" placeholder="30"
                                       value="<?php echo htmlspecialchars($lesson['duration_minutes'] ?? ''); ?>">
                                <span class="input-group-text bg-light">minutes</span>
                            </div>
                        </div>

                        <!-- Metadata -->
                        <div class="row text-muted small">
                            <div class="col-md-6">
                                <p>Created: <?php echo formatDate($lesson['created_at']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p>Updated: <?php echo formatDate($lesson['updated_at']); ?></p>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Changes
                            </button>
                            <?php if ($lesson && $module && $course): ?>
                                <a href="/mind/admin/course-builder.php?course_id=<?php echo $course['id']; ?>" class="btn btn-outline-secondary">
                                    Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0 fw-bold">Lesson Information</h5>
                </div>
                <div class="card-body p-3 small">
                    <dl class="row mb-0">
                        <dt class="col-6">Lesson ID:</dt>
                        <dd class="col-6"><?php echo $lesson['id']; ?></dd>

                        <?php if ($module): ?>
                            <dt class="col-6">Module:</dt>
                            <dd class="col-6"><?php echo htmlspecialchars($module['title']); ?></dd>
                        <?php endif; ?>

                        <dt class="col-6">Slug:</dt>
                        <dd class="col-6"><code><?php echo htmlspecialchars($lesson['slug']); ?></code></dd>

                        <dt class="col-6">Order:</dt>
                        <dd class="col-6"><?php echo $lesson['order']; ?></dd>

                        <dt class="col-6">Video:</dt>
                        <dd class="col-6">
                            <?php echo $lesson['video_url'] ? '✓ Yes' : '✗ No'; ?>
                        </dd>

                        <dt class="col-6">Status:</dt>
                        <dd class="col-6">
                            <span class="badge bg-success">Published</span>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-2"></i>
        Lesson not found. Please go back and select a lesson to edit.
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
