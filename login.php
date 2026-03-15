<?php
/**
 * User Login - MindSpark Courses Platform
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

$page_title = 'Login - MindSpark Courses';
$error = '';

if (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
    $error = 'You have been logged out due to inactivity. Please log in again.';
}

// Function to get remembered email from token
function getRememberedEmailFromToken() {
    if (isset($_COOKIE['remember_me_token'])) {
        list($selector, $token) = explode(':', $_COOKIE['remember_me_token']);
        if ($selector && $token) {
            global $pdo; // Assuming $pdo is available globally or passed
            $stmt = $pdo->prepare("SELECT at.user_id, at.hashed_token, at.expires, u.email FROM auth_tokens at JOIN users u ON at.user_id = u.id WHERE at.selector = ? AND at.expires > NOW()");
            $stmt->execute([$selector]);
            $auth_token = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($auth_token && password_verify($token, $auth_token['hashed_token'])) {
                // Token is valid, return the email
                return $auth_token['email'];
            } else {
                // Invalid or expired token, clear the cookie
                setcookie('remember_me_token', '', time() - 3600, '/');
            }
        }
    }
    return '';
}

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . getUserDashboard());
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            $result = loginUser($email, $password);

            if ($result['success']) {
                // Set remember me cookie if checked
                if ($remember) {
                    // Generate secure selector+token pair
                    $user_id = $result['user']['id'];
                    $selector      = bin2hex(random_bytes(16)); // 32 hex chars
                    $raw_token     = bin2hex(random_bytes(32)); // 64 hex chars
                    $hashed_token  = password_hash($raw_token, PASSWORD_DEFAULT);
                    $expiry_ts     = time() + (86400 * 30); // 30 days
                    $expiry_dt     = date('Y-m-d H:i:s', $expiry_ts);

                    // Purge old tokens for this user, then insert new one
                    $pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ?")->execute([$user_id]);
                    $stmt = $pdo->prepare(
                        "INSERT INTO auth_tokens (user_id, selector, hashed_token, expires, expires_at) VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([$user_id, $selector, $hashed_token, $expiry_dt, $expiry_dt]);

                    // Set httponly cookie — just selector:raw_token
                    setcookie('remember_me_token', $selector . ':' . $raw_token, [
                        'expires'  => $expiry_ts,
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Strict',
                    ]);
                } else {
                    // If remember me is not checked, ensure any existing cookie is cleared
                    setcookie('remember_me_token', '', time() - 3600, '/');
                }

                // Redirect to intended page or appropriate dashboard
                $redirect = $_GET['redirect'] ?? getUserDashboard();
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Get remembered email for pre-filling the form
$remembered_email = getRememberedEmailFromToken();

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-custom">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold mb-2">Welcome Back</h2>
                        <p class="text-muted">Login to continue your learning journey</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="loginForm">
                        <?php echo getCsrfField(); ?>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                value="<?php echo htmlspecialchars($_POST['email'] ?? $remembered_email ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>

                        <button type="submit" class="btn btn-gradient w-100 py-2 mb-3">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>

                        <div class="text-center">
                            <p class="mb-0">Don't have an account? <a href="/mind/register.php"
                                    class="text-decoration-none fw-bold">Sign up here</a></p>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>