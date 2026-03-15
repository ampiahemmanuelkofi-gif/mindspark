<?php
/**
 * Enrollment Processing - MindSpark Courses Platform
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

// Get course ID
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Get course details
$course = getCourseById($course_id);

if (!$course) {
    header('Location: /mind/courses.php');
    exit;
}

// Check if already enrolled
if (isEnrolled($_SESSION['user_id'], $course_id)) {
    header('Location: /mind/my-courses.php');
    exit;
}

$page_title = 'Enroll in ' . htmlspecialchars($course['title']);
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $terms = isset($_POST['terms']);

        // Validation
        if (empty($email)) {
            $error = 'Please confirm your email address.';
        } elseif ($email !== $_SESSION['user_email']) {
            $error = 'Email address does not match your account.';
        } elseif (!$terms) {
            $error = 'Please accept the terms and conditions.';
        } else {
            // Insert enrollment
            try {
                $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (:user_id, :course_id, 'pending')");
                $result = $stmt->execute([
                    ':user_id' => $_SESSION['user_id'],
                    ':course_id' => $course_id
                ]);

                if ($result) {
                    // Update students_count
                    $update_stmt = $pdo->prepare("UPDATE courses SET students_count = students_count + 1 WHERE id = :id");
                    $update_stmt->execute([':id' => $course_id]);

                    // Redirect to payment page
                    header('Location: /mind/payment.php?course_id=' . $course_id);
                    exit;
                }
            } catch (PDOException $e) {
                $error = 'Enrollment failed. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <!-- Course Summary -->
            <div class="card shadow-custom mb-4">
                <div class="card-body">
                    <h4 class="fw-bold mb-3">Course Summary</h4>
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="img-fluid rounded"
                                alt="<?php echo htmlspecialchars($course['title']); ?>">
                        </div>
                        <div class="col-md-8">
                            <h5 class="fw-bold mb-2">
                                <?php echo htmlspecialchars($course['title']); ?>
                            </h5>
                            <p class="text-muted mb-2">
                                <?php echo htmlspecialchars($course['description']); ?>
                            </p>
                            <div class="mb-2">
                                <span class="badge bg-light text-dark">
                                    <?php echo htmlspecialchars($course['category']); ?>
                                </span>
                                <span
                                    class="badge badge-<?php echo strtolower(str_replace(' ', '-', $course['level'])); ?>">
                                    <?php echo $course['level']; ?>
                                </span>
                            </div>
                            <h4 class="text-gradient mb-0">
                                <?php echo formatPrice($course['price']); ?>
                            </h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enrollment Form -->
            <div class="card shadow-custom">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-4">Complete Your Enrollment</h4>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="enrollForm">
                        <?php echo getCsrfField(); ?>

                        <div class="mb-3">
                            <label for="email" class="form-label">Confirm Email Address <span
                                    class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required
                                value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>">
                            <small class="text-muted">Please confirm your email address</small>
                        </div>

                        <div class="mb-3">
                            <label for="payment" class="form-label">Payment Method</label>
                            <select class="form-select" id="payment" name="payment">
                                <option value="demo">Demo Payment (Instant Enrollment)</option>
                            </select>
                            <small class="text-muted">This is a demo. No actual payment will be processed.</small>
                        </div>

                        <div class="alert alert-info">
                            <h6 class="fw-bold mb-2">What's Included:</h6>
                            <ul class="mb-0">
                                <li>Lifetime access to course materials</li>
                                <li>Certificate of completion</li>
                                <li>Access on mobile and desktop</li>
                                <li>Downloadable resources</li>
                            </ul>
                        </div>

                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" class="text-decoration-none">Terms and Conditions</a> and <a
                                    href="#" class="text-decoration-none">Privacy Policy</a>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-gradient w-100 py-2 mb-3">
                            <i class="fas fa-check-circle"></i> Complete Enrollment
                        </button>

                        <div class="text-center">
                            <a href="/mind/course-detail.php?id=<?php echo $course_id; ?>"
                                class="text-muted text-decoration-none">
                                <i class="fas fa-arrow-left"></i> Back to Course Details
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>