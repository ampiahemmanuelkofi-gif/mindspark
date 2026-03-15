<?php
/**
 * Instructor Registration & Edit - Admin Panel
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $id > 0;
$page_title = ($is_edit ? 'Edit Instructor' : 'Register Instructor') . ' - Admin Panel';
$error = '';
$success = '';

$instructor_data = [
    'name' => '',
    'email' => '',
    'phone' => ''
];

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ? AND (is_instructor = 1 OR is_admin = 1)");
    $stmt->execute([$id]);
    $instructor_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$instructor_data) {
        header('Location: instructors.php');
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email)) {
            $error = 'Name and Email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (!$is_edit && (empty($password) || strlen($password) < 8)) {
            $error = 'Password must be at least 8 characters.';
        } elseif (!$is_edit && $password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            if ($is_edit) {
                $res = updateInstructor($id, $name, $email, $phone);
                if ($res['success']) {
                    $success = 'Instructor updated successfully.';
                    $instructor_data = ['name' => $name, 'email' => $email, 'phone' => $phone];
                } else $error = $res['message'];
            } else {
                // Register as instructor
                try {
                    // Check email
                    $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                    $check->execute([$email]);
                    if ($check->fetchColumn() > 0) {
                        $error = 'Email already registered.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'instructor')");
                        $stmt->execute([$name, $email, $hash, $phone]);
                        $success = 'Instructor registered successfully.';
                        header('Refresh: 2; URL=instructors.php');
                    }
                } catch (PDOException $e) { $error = $e->getMessage(); }
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="mb-4">
                <a href="instructors.php" class="text-decoration-none text-muted small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Instructors
                </a>
                <h2 class="fw-bold mt-2"><?php echo $is_edit ? 'Edit Instructor' : 'Register New Instructor'; ?></h2>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div><?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST">
                        <?php echo getCsrfField(); ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? $instructor_data['name']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? $instructor_data['email']); ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-uppercase">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? $instructor_data['phone']); ?>">
                        </div>

                        <?php if (!$is_edit): ?>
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
                        <?php endif; ?>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold w-100">
                                <i class="fas fa-save me-2"></i> <?php echo $is_edit ? 'Update Instructor' : 'Save Instructor'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
