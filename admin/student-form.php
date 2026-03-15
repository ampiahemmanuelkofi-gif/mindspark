<?php
/**
 * Direct Student Registration & Edit - Admin Panel
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$is_edit = $student_id > 0;
$page_title = ($is_edit ? 'Edit Student' : 'Register Student') . ' - Admin Panel';
$error = '';
$success = '';

$student_data = [
    'name' => '',
    'email' => '',
    'phone' => ''
];

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ? AND role = 'student'");
    $stmt->execute([$student_id]);
    $student_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student_data) {
        header('Location: students.php');
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;

        if (empty($name) || empty($email)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!$is_edit && (empty($password) || strlen($password) < 8)) {
            $error = 'Password must be at least 8 characters long.';
        } elseif (!$is_edit && $password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            if ($is_edit) {
                // Update implementation
                $res = updateStudent($student_id, $name, $email, $phone);
                if ($res['success']) {
                    $success = 'Student updated successfully.';
                    $student_data['name'] = $name;
                    $student_data['email'] = $email;
                    $student_data['phone'] = $phone;
                } else {
                    $error = $res['message'];
                }
            } else {
                // Register user
                $result = registerUser($name, $email, $password, $phone);
                if ($result['success']) {
                    $user_id = $result['user_id'];
                    $enroll_msg = '';
                    if ($course_id > 0) {
                        $enroll_res = enrollStudent($user_id, $course_id);
                        if ($enroll_res['success']) $enroll_msg = ' and enrolled in course';
                    }
                    $success = 'Student registered' . $enroll_msg . '.';
                    header('Refresh: 2; URL=students.php');
                } else {
                    $error = $result['message'];
                }
            }
        }
    }
}

$courses = $pdo->query("SELECT id, title FROM courses WHERE status = 'published' ORDER BY title ASC")->fetchAll();
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="mb-4">
                <a href="students.php" class="text-decoration-none text-muted small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Student List
                </a>
                <h2 class="fw-bold mt-2"><?php echo $is_edit ? 'Edit Student' : 'Register New Student'; ?></h2>
                <p class="text-muted small"><?php echo $is_edit ? 'Update student account details.' : 'Directly add a student account to the platform.'; ?></p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div><?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST">
                        <?php echo getCsrfField(); ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? $student_data['name']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? $student_data['email']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? $student_data['phone']); ?>">
                        </div>

                        <?php if (!$is_edit): ?>
                        <hr class="my-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                        </div>
                        <hr class="my-4">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-uppercase">Direct Course Enrollment</label>
                            <select class="form-select" name="course_id">
                                <option value="">-- No Enrollment --</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold w-100">
                                <i class="fas fa-<?php echo $is_edit ? 'save' : 'user-plus'; ?> me-2"></i> <?php echo $is_edit ? 'Update Student' : 'Register Student'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
