<?php
/**
 * Token Management - MindSpark Admin
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require Admin Login
requireAdmin();

$page_title = 'Token Management';
$success = '';
$error = '';

// Handle Token Generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_token'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $course_id = !empty($_POST['course_id']) ? intval($_POST['course_id']) : null;
        $plan_id = !empty($_POST['plan_id']) ? intval($_POST['plan_id']) : null;
        $count = !empty($_POST['count']) ? intval($_POST['count']) : 1;
        
        try {
            for ($i = 0; $i < $count; $i++) {
                generateRegistrationToken($course_id, $plan_id);
            }
            $success = "Successfully generated $count token(s).";
        } catch (Exception $e) {
            $error = 'Error generating tokens: ' . $e->getMessage();
        }
    }
}

// Handle Token Deletion
if (isset($_GET['delete_token'])) {
    $token_id = intval($_GET['delete_token']);
    $stmt = $pdo->prepare("DELETE FROM registration_tokens WHERE id = ? AND is_used = 0");
    if ($stmt->execute([$token_id])) {
        $success = 'Token deleted successfully.';
    } else {
        $error = 'Failed to delete token.';
    }
}

// Get all courses for the dropdown
$courses = $pdo->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll();

// Get all pricing plans for the dropdown
$plans = $pdo->query("SELECT id, name FROM pricing_plans ORDER BY name ASC")->fetchAll();

// Get tokens with course, plan, and user info
$tokens = $pdo->query("
    SELECT t.*, c.title as course_title, p.name as plan_name, u.name as used_by_name, a.name as generated_by_name 
    FROM registration_tokens t
    LEFT JOIN courses c ON t.course_id = c.id
    LEFT JOIN pricing_plans p ON t.plan_id = p.id
    LEFT JOIN users u ON t.used_by = u.id
    LEFT JOIN users a ON t.generated_by = a.id
    ORDER BY t.created_at DESC
")->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="page-title-box d-flex align-items-center justify-content-between mb-4">
            <h4 class="mb-0">Token Management</h4>
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Tokens</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Generate Tokens -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="card-title mb-0">Generate New Tokens</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo getCsrfField(); ?>
                    <input type="hidden" name="generate_token" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Course Association</label>
                        <select name="course_id" class="form-select">
                            <option value="">None (Individual Course Not Selected)</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Direct link to a single course.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pricing Plan / Bundle Association</label>
                        <select name="plan_id" class="form-select">
                            <option value="">None (Pricing Plan Not Selected)</option>
                            <?php foreach ($plans as $plan): ?>
                                <option value="<?php echo $plan['id']; ?>"><?php echo htmlspecialchars($plan['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Link to a bundle of courses defined in a pricing plan.</small>
                    </div>

                    <div class="alert alert-info py-2 small">
                        <i class="fas fa-info-circle me-1"></i> If both are left empty, the token becomes a "Generic" credit.
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Quantity</label>
                        <input type="number" name="count" class="form-control" value="1" min="1" max="50">
                        <small class="text-muted">Generate multiple tokens at once (max 50).</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-plus-circle me-1"></i> Generate Tokens
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Token List -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0">Existing Tokens</h5>
                <span class="badge bg-info"><?php echo count($tokens); ?> Total</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Token</th>
                                <th>Course</th>
                                <th>Status</th>
                                <th>Used By</th>
                                <th>Created</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tokens)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        No tokens found. Generate some in the sidebar!
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($tokens as $t): ?>
                                <tr>
                                    <td class="ps-4">
                                        <code class="bg-light text-primary px-2 py-1 rounded"><?php echo $t['token']; ?></code>
                                    </td>
                                    <td>
                                        <?php if ($t['course_title']): ?>
                                            <span class="text-dark small fw-semibold"><i class="fas fa-book-open me-1 text-primary"></i><?php echo htmlspecialchars($t['course_title']); ?></span>
                                        <?php elseif ($t['plan_name']): ?>
                                            <span class="text-indigo small fw-bold"><i class="fas fa-box-open me-1"></i><?php echo htmlspecialchars($t['plan_name']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted small italic">General Credit</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t['is_used']): ?>
                                            <span class="badge bg-success-soft text-success">
                                                <i class="fas fa-check-circle me-1"></i> Used
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-soft text-warning">
                                                <i class="fas fa-clock me-1"></i> Available
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t['used_by_name']): ?>
                                            <div class="small fw-semibold"><?php echo htmlspecialchars($t['used_by_name']); ?></div>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small text-muted"><?php echo date('M d, Y', strtotime($t['created_at'])); ?></div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if (!$t['is_used']): ?>
                                            <a href="?delete_token=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Archive this token?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light disabled"><i class="fas fa-lock"></i></button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
