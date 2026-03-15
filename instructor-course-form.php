<?php
/**
 * Instructor Course Form - Root Level
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$user_id = $_SESSION['user_id'];
$is_edit = false;
$course = null;
$error = '';
$success = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $course_id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id");
    $stmt->execute([':id' => $course_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        header('Location: instructor-courses.php');
        exit;
    }
    
    // Ownership check
    if ($course['instructor_id'] != $user_id) {
        header('Location: instructor-dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $title       = sanitize($_POST['title'] ?? '');
        $short_desc  = sanitize($_POST['short_description'] ?? '');
        $full_desc   = sanitize($_POST['description'] ?? '');
        $price       = floatval($_POST['price'] ?? 0);
        $duration_in = sanitize($_POST['duration'] ?? '');
        $level       = sanitize($_POST['level'] ?? '');
        $category    = sanitize($_POST['category'] ?? '');
        $video_url   = sanitize($_POST['video_preview_url'] ?? '');

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $status    = $is_active ? 'published' : 'draft';

        $duration_hours = 0;
        if ($duration_in !== '') {
            $num = filter_var($duration_in, FILTER_SANITIZE_NUMBER_INT);
            $duration_hours = max(0, (int)$num);
        }

        $instructor_id = $user_id;
        $image_url = sanitize($_POST['existing_image'] ?? '');

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $file  = $_FILES['image_file'];
            $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP.';
            } else {
                $upload_dir = 'uploads/courses/';
                if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
                $filename   = uniqid('course_') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $image_url = '/mind/uploads/courses/' . $filename;
                } else {
                    $error = 'Failed to upload image.';
                }
            }
        }

        if (!$error) {
            $data = [
                ':title'            => $title,
                ':slug'             => $slug,
                ':description'      => $short_desc,
                ':long_description' => $full_desc,
                ':price'            => $price,
                ':duration_hours'   => $duration_hours,
                ':level'            => $level,
                ':image_url'        => $image_url,
                ':video_preview_url'=> $video_url,
                ':category'         => $category,
                ':status'           => $status,
                ':instructor_id'    => $instructor_id,
            ];

            if (empty($data[':title']) || empty($data[':description']) || empty($full_desc)) {
                $error = 'Please fill in all required fields.';
            } else {
                try {
                    if ($is_edit) {
                        if (updateCourse($course_id, $data)) {
                            $success = 'Course updated successfully!';
                            $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id");
                            $stmt->execute([':id' => $course_id]);
                            $course = $stmt->fetch();
                        }
                    } else {
                        if (addCourse($data)) {
                            $success = 'Course added successfully!';
                            $_POST = [];
                        }
                    }
                } catch (Exception $e) {
                    $error = 'An error occurred: ' . $e->getMessage();
                }
            }
        }
    }
}

$page_title = $is_edit ? 'Edit Course - Instructor Portal' : 'Add New Course - Instructor Portal';
include 'includes/header.php';
?>

<div class="dashboard-header bg-dark text-white py-5 mb-4 border-bottom">
    <div class="container">
        <h1 class="fw-bold mb-1"><?php echo $is_edit ? 'Edit Course' : 'Create New Course'; ?></h1>
        <p class="lead text-white-50 mb-0"><?php echo $is_edit ? 'Update your course details and curriculum.' : 'Share your knowledge with the world.'; ?></p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include 'includes/instructor-sidebar.php'; ?>
        </div>

        <div class="col-lg-9">
            <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show shadow-sm mb-4"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <?php echo getCsrfField(); ?>
                <div class="row g-4">
                    <div class="col-12 text-end mb-2">
                        <a href="instructor-courses.php" class="btn btn-outline-secondary btn-sm rounded-3">
                            <i class="fas fa-arrow-left me-1"></i> Back to Courses
                        </a>
                    </div>

                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-4">Basic Information</h5>
                                <div class="mb-4">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Course Title *</label>
                                    <input type="text" class="form-control form-control-lg rounded-3" name="title" required value="<?php echo htmlspecialchars($course['title'] ?? $_POST['title'] ?? ''); ?>">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Short Description *</label>
                                    <input type="text" class="form-control rounded-3" name="short_description" required value="<?php echo htmlspecialchars($course['short_description'] ?? $_POST['short_description'] ?? ''); ?>">
                                </div>
                                <div class="mb-0">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Full Description *</label>
                                    <textarea class="form-control rounded-3" name="description" rows="10" required><?php echo htmlspecialchars($course['description'] ?? $_POST['description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-4">Course Details</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-muted text-uppercase">Price (AED) *</label>
                                        <input type="number" class="form-control rounded-3" name="price" step="0.01" required value="<?php echo $course['price'] ?? $_POST['price'] ?? ''; ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-muted text-uppercase">Duration *</label>
                                        <input type="text" class="form-control rounded-3" name="duration" placeholder="e.g. 10 hours" required value="<?php echo htmlspecialchars($course['duration'] ?? $_POST['duration'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-muted text-uppercase">Level *</label>
                                        <select class="form-select rounded-3" name="level" required>
                                            <?php foreach(['Beginner','Intermediate','Advanced','All Levels'] as $lvl): ?>
                                                <option value="<?php echo $lvl; ?>" <?php echo ($course['level'] ?? $_POST['level'] ?? '') === $lvl ? 'selected' : ''; ?>><?php echo $lvl; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-muted text-uppercase">Category *</label>
                                        <input type="text" class="form-control rounded-3" name="category" required value="<?php echo htmlspecialchars($course['category'] ?? $_POST['category'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-4">Course Media</h5>
                                <div class="mb-4">
                                    <div id="imagePreviewWrap" class="mb-3 rounded-3 overflow-hidden bg-light border d-flex align-items-center justify-content-center" style="height:160px;">
                                        <?php if (!empty($course['image_url'])): ?>
                                            <img id="imagePreview" src="<?php echo htmlspecialchars($course['image_url']); ?>" class="w-100 h-100 object-fit-cover">
                                        <?php else: ?>
                                            <i class="fas fa-image fa-2x text-muted opacity-25"></i>
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($course['image_url'] ?? ''); ?>">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Thumbnail *</label>
                                    <input type="file" class="form-control btn-sm" name="image_file" id="imageFileInput" accept="image/*" <?php echo $is_edit ? '' : 'required'; ?>>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Preview Video URL</label>
                                    <input type="url" class="form-control form-control-sm rounded-3" name="video_preview_url" placeholder="https://..." value="<?php echo htmlspecialchars($course['video_preview_url'] ?? $_POST['video_preview_url'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-body p-4 text-center">
                                <div class="form-check form-switch d-inline-block mb-3">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?php echo ($course['status'] ?? 'draft') === 'published' ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-bold" for="is_active">Live</label>
                                </div>
                                <button type="submit" class="btn btn-success w-100 py-3 fw-bold rounded-3 shadow-sm mb-2">
                                    <i class="fas fa-save me-2"></i><?php echo $is_edit ? 'Update Course' : 'Publish Course'; ?>
                                </button>
                                <a href="instructor-courses.php" class="btn btn-light w-100 py-2 rounded-3">Cancel</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('imageFileInput').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const wrap = document.getElementById('imagePreviewWrap');
        wrap.innerHTML = '<img src="' + e.target.result + '" class="w-100 h-100 object-fit-cover">';
    };
    reader.readAsDataURL(file);
});
</script>

<?php include 'includes/footer.php'; ?>
