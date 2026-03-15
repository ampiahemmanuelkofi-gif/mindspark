<?php
/**
 * Course Add/Edit Form - Admin Panel
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require instructor login
requireInstructor('/mind/admin/login.php');

$is_admin = isset($_SESSION['admin_id']);
$user_id = $_SESSION['user_id'] ?? 0;

$page_title = 'Course Form - Admin Panel';
$error = ''; $success = '';
$is_edit = false; $course = null;

if (isset($_GET['id'])) {
    $is_edit = true;
    $course_id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id");
    $stmt->execute([':id' => $course_id]);
    $course = $stmt->fetch();
    if (!$course) { header('Location: /mind/admin/courses.php'); exit; }
    
    // Ownership check for instructors
    if (!$is_admin && $course['instructor_id'] != $user_id) {
        header('Location: /mind/instructor-dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Basic field values
        $title       = sanitize($_POST['title'] ?? '');
        $short_desc  = sanitize($_POST['short_description'] ?? '');
        $full_desc   = sanitize($_POST['description'] ?? '');
        $price       = floatval($_POST['price'] ?? 0);
        $duration_in = sanitize($_POST['duration'] ?? '');
        $level       = sanitize($_POST['level'] ?? '');
        $category    = sanitize($_POST['category'] ?? '');
        $video_url   = sanitize($_POST['video_preview_url'] ?? '');

        // Generate a URL-friendly slug from the title
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));

        // Map "Visible to Students" to status enum
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $status    = $is_active ? 'published' : 'draft';

        // Derive numeric duration_hours from the duration input
        $duration_hours = 0;
        if ($duration_in !== '') {
            $num = filter_var($duration_in, FILTER_SANITIZE_NUMBER_INT);
            $duration_hours = max(0, (int)$num);
        }

        // Instructor assignment: admins pick from dropdown, instructors use their own ID
        if ($is_admin) {
            // Use posted value first, or fall back to the existing course value (edit mode)
            $raw_id = (int)($_POST['instructor_id'] ?? 0);
            if ($raw_id <= 0 && $is_edit) {
                // Keep the already-assigned instructor when editing and no new one selected
                $raw_id = (int)($course['instructor_id'] ?? 0);
            }

            if ($raw_id > 0) {
                // Confirm this user actually exists and is an instructor or admin
                $chk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND (is_instructor = 1 OR is_admin = 1)");
                $chk->execute([$raw_id]);
                if ($chk->fetch()) {
                    $instructor_id = $raw_id;
                } else {
                    $error = 'The selected instructor does not exist. Please choose a valid instructor.';
                    $instructor_id = 0;
                }
            } else {
                $error = 'Please select an instructor for this course.';
                $instructor_id = 0;
            }
        } else {
            // Instructors always use their own session user_id
            $instructor_id = $user_id;
        }

        // Handle image file upload
        $image_url = sanitize($_POST['existing_image'] ?? ''); // keep existing if no new upload

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $file  = $_FILES['image_file'];
            $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP.';
            } else {
                $upload_dir = '../uploads/courses/';
                if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
                $filename   = uniqid('course_') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    $image_url = '/mind/uploads/courses/' . $filename;
                } else {
                    $error = 'Failed to upload image. Check file permissions.';
                }
            }
        }

        if (!$error) {
            $data = [
                ':title'            => $title,
                ':slug'             => $slug,
                // Use short description for the main description and keep full text separately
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

// Load list of instructors for the dropdown (admins and instructors)
$_stmt = $pdo->prepare("SELECT id, name FROM users WHERE is_instructor = 1 OR is_admin = 1 ORDER BY name ASC");
$_stmt->execute();
$instructors = $_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?php echo $is_edit ? 'Edit Course' : 'Add New Course'; ?></h2>
            <p class="text-muted mb-0 small"><?php echo $is_edit ? 'Update the details for this course' : 'Fill in the information to publish a new course'; ?></p>
        </div>
        <a href="<?php echo $is_admin ? '/mind/admin/courses.php' : '/mind/instructor-courses.php'; ?>" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Courses
        </a>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <?php echo getCsrfField(); ?>
        <div class="row g-4">

            <!-- Main Column -->
            <div class="col-lg-8">

                <!-- Basic Info -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-book text-primary me-2"></i>Course Information</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Course Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg fw-bold" name="title" placeholder="e.g. Advanced Web Development Bootcamp" required
                                value="<?php echo htmlspecialchars($course['title'] ?? $_POST['title'] ?? ''); ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Short Description <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="short_description" maxlength="500" placeholder="A one-liner that sells the course..." required
                                value="<?php echo htmlspecialchars($course['short_description'] ?? $_POST['short_description'] ?? ''); ?>">
                            <div class="form-text">Displayed in course cards. Max 500 characters.</div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Full Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="description" rows="7" placeholder="Detailed course description, what students will learn, prerequisites..." required><?php echo htmlspecialchars($course['description'] ?? $_POST['description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Details -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-sliders-h text-info me-2"></i>Course Details</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Price (AED) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">AED</span>
                                    <input type="number" class="form-control" name="price" step="0.01" min="0" placeholder="0.00" required
                                        value="<?php echo $course['price'] ?? $_POST['price'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Duration <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="duration" placeholder="e.g. 8 weeks, 40 hours" required
                                    value="<?php echo htmlspecialchars($course['duration'] ?? $_POST['duration'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Level <span class="text-danger">*</span></label>
                                <select class="form-select" name="level" required>
                                    <option value="">Choose level…</option>
                                    <?php foreach(['Beginner','Intermediate','Advanced','All Levels'] as $lvl): ?>
                                        <option value="<?php echo $lvl; ?>" <?php echo ($course['level'] ?? $_POST['level'] ?? '') === $lvl ? 'selected' : ''; ?>><?php echo $lvl; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Category <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="category" placeholder="e.g. Graphic Design" required
                                    value="<?php echo htmlspecialchars($course['category'] ?? $_POST['category'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Instructor <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-chalkboard-teacher text-muted"></i></span>
                                    <?php if ($is_admin): ?>
                                    <select class="form-select" name="instructor_id" required>
                                        <option value="">-- Select Instructor --</option>
                                        <?php foreach ($instructors as $inst): ?>
                                            <option value="<?php echo $inst['id']; ?>"
                                                <?php echo ($course['instructor_id'] ?? $_POST['instructor_id'] ?? '') == $inst['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($inst['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php else: ?>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" disabled>
                                    <input type="hidden" name="instructor_id" value="<?php echo $user_id; ?>">
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Media -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-photo-video text-warning me-2"></i>Media</h6>
                    </div>
                    <div class="card-body p-4">
                        <!-- Current / preview banner -->
                        <div id="imagePreviewWrap" class="mb-3 rounded-3 overflow-hidden bg-light border d-flex align-items-center justify-content-center" style="height:160px;">
                            <?php if (!empty($course['image_url'])): ?>
                                <img id="imagePreview" src="<?php echo htmlspecialchars($course['image_url']); ?>" class="w-100 h-100 object-fit-cover" alt="Thumbnail">
                            <?php else: ?>
                                <div id="imagePreviewPlaceholder" class="text-center text-muted">
                                    <i class="fas fa-image fa-3x d-block mb-2 opacity-25"></i>
                                    <small>No image selected</small>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Hidden field to preserve existing image on edit -->
                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($course['image_url'] ?? ''); ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Course Thumbnail <?php echo $is_edit ? '' : '<span class="text-danger">*</span>'; ?></label>
                            <input type="file" class="form-control" name="image_file" id="imageFileInput" accept="image/*" <?php echo $is_edit ? '' : 'required'; ?>>
                            <div class="form-text">JPG, PNG, WEBP or GIF &mdash; recommended 1280&times;720 (16:9)</div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Video Preview URL <span class="text-muted small">(optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-play text-muted"></i></span>
                                <input type="url" class="form-control" name="video_preview_url" placeholder="https://...video.mp4"
                                    value="<?php echo htmlspecialchars($course['video_preview_url'] ?? $_POST['video_preview_url'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">

                <!-- Publish Box -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-paper-plane text-primary me-2"></i>Publish</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" <?php echo ($course['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-semibold ms-2" for="is_active">Visible to Students</label>
                            <div class="form-text mt-1">When enabled, students can find and enroll in this course.</div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i><?php echo $is_edit ? 'Update Course' : 'Publish Course'; ?>
                            </button>
                            <a href="<?php echo $is_admin ? '/mind/admin/courses.php' : '/mind/instructor-courses.php'; ?>" class="btn btn-light py-2">Cancel</a>
                        </div>
                    </div>
                </div>

                <!-- Tips Card -->
                <div class="card border-0 shadow-sm bg-primary bg-opacity-5 border border-primary border-opacity-10">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-primary mb-3"><i class="fas fa-lightbulb me-2"></i>Tips for a Great Course</h6>
                        <ul class="text-muted small ps-3 mb-0">
                            <li class="mb-2">Use a clear, benefit-driven title</li>
                            <li class="mb-2">Write a short description that hooks students in one sentence</li>
                            <li class="mb-2">Use a high-quality 16:9 thumbnail image</li>
                            <li class="mb-2">Set a realistic duration to build trust</li>
                            <li>Choose the right level to attract the right audience</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Live image preview when a file is selected
document.getElementById('imageFileInput').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const wrap = document.getElementById('imagePreviewWrap');
        wrap.innerHTML = '<img id="imagePreview" src="' + e.target.result + '" class="w-100 h-100 object-fit-cover" alt="Preview">';
    };
    reader.readAsDataURL(file);
});
</script>

<?php include 'includes/footer.php'; ?>