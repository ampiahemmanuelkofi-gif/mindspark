<?php
/**
 * Token Redemption - MindSpark Courses Platform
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

// Check if enrolled (any status)
$stmt = $pdo->prepare("SELECT status FROM enrollments WHERE user_id = :user_id AND course_id = :course_id");
$stmt->execute([':user_id' => $_SESSION['user_id'], ':course_id' => $course_id]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    header('Location: /mind/enroll.php?course_id=' . $course_id);
    exit;
}

if ($enrollment['status'] === 'active' || $enrollment['status'] === 'completed') {
    header('Location: /mind/watch.php?course_id=' . $course_id);
    exit;
}

$page_title = 'Unlock Course - ' . htmlspecialchars($course['title']);
$error = '';
$success = '';

// Handle Token Redemption
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem_token'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $token = trim($_POST['token_code']);
        if (redeemRegistrationToken($token, $_SESSION['user_id'], $course_id)) {
            $_SESSION['payment_success'] = 'Token redeemed successfully! Course unlocked.';
            header('Location: /mind/watch.php?course_id=' . $course_id);
            exit;
        } else {
            $error = 'Invalid or expired token code. Please contact support or your administrator.';
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-6">
            <div class="card shadow-custom border-0 rounded-4 overflow-hidden">
                <div class="bg-primary bg-gradient p-4 text-white text-center">
                    <h3 class="fw-bold mb-1">Unlock Your Course</h3>
                    <p class="mb-0 opacity-75 text-uppercase small" style="letter-spacing: 1px;">Redeem your access token</p>
                </div>
                <div class="card-body p-4 p-lg-5">
                    <?php if ($error): ?>
                        <div class="alert alert-danger rounded-3 border-0 bg-danger bg-opacity-10 text-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex align-items-center mb-5 p-3 bg-light rounded-4 border">
                        <?php if (!empty($course['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="" class="rounded-3 shadow-sm" style="width: 100px; height: 75px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-secondary bg-opacity-10 rounded-3 d-flex align-items-center justify-content-center" style="width: 100px; height: 75px;">
                                <i class="fas fa-book text-secondary"></i>
                            </div>
                        <?php endif; ?>
                        <div class="ms-3">
                            <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($course['title']); ?></h6>
                            <h5 class="text-primary fw-bold mb-0 mt-1"><?php echo formatPrice($course['price']); ?></h5>
                        </div>
                    </div>

                    <div class="alert alert-info border-0 bg-info bg-opacity-10 mb-4 p-3 rounded-4 shadow-sm">
                        <div class="d-flex">
                            <i class="fas fa-info-circle mt-1 me-3 text-info"></i>
                            <div>
                                <h6 class="fw-bold text-info mb-1">How to unlock?</h6>
                                <p class="mb-0 small text-dark">Enter the access token code provided to you after your offline payment (Cash, Transfer, etc.) to start learning immediately.</p>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" class="mt-4">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="redeem_token" value="1">
                        <div class="mb-4 text-center">
                            <label class="form-label fw-bold mb-3">Access Token Code</label>
                            <input type="text" name="token_code" class="form-control form-control-lg rounded-3 text-center fw-bold letter-spacing-2" 
                                   placeholder="MS-XXXX-XXXX" required autofocus style="font-size: 1.5rem; border-width: 2px;">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold py-3 shadow-sm hover-elevate">
                            <i class="fas fa-unlock-alt me-2"></i> Unlock Course Now
                        </button>
                    </form>

                    <div class="text-center mt-5">
                        <a href="/mind/course-detail.php?id=<?php echo $course_id; ?>" class="text-muted text-decoration-none small">
                            <i class="fas fa-arrow-left me-1"></i> Back to course details
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-4 text-center">
                <p class="text-muted small">Need a token? <a href="#" class="text-primary fw-semibold">Contact your instructor</a></p>
            </div>
        </div>
    </div>
</div>

<style>
.letter-spacing-2 { letter-spacing: 2px; }
.hover-elevate:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); transition: all 0.3s ease; }
</style>

<?php include 'includes/footer.php'; ?>
