<?php
/**
 * Admin Pricing Management
 */
require_once '../config/db.php';
require_once '../includes/session.php';

if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$page_title = 'Pricing Plans - Admin Panel';
$success_msg = ''; $error_msg = '';

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $plan_id = (int)$_POST['plan_id'];
    try {
        $pdo->prepare("DELETE FROM pricing_plans WHERE id = ?")->execute([$plan_id]);
        $success_msg = "Plan deleted successfully.";
    } catch (Exception $e) { 
        $error_msg = "Error deleting plan: " . $e->getMessage(); 
    }
}

// Handle Popular Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_popular') {
    $plan_id = (int)$_POST['plan_id'];
    $is_popular = (int)$_POST['is_popular'];
    try {
        if ($is_popular) {
            // First unset all others if we only want one popular plan. 
            // The prompt says "If is_popular = true, show a badge". Usually there's only one.
            $pdo->query("UPDATE pricing_plans SET is_popular = 0");
        }
        $pdo->prepare("UPDATE pricing_plans SET is_popular = ? WHERE id = ?")->execute([$is_popular, $plan_id]);
        header("Location: pricing.php"); exit;
    } catch (Exception $e) {
        $error_msg = "Error updating popular status: " . $e->getMessage();
    }
}

try {
    $plans = $pdo->query("
        SELECT p.*, 
        (SELECT COUNT(*) FROM plan_courses pc WHERE pc.plan_id = p.id) as course_count 
        FROM pricing_plans p 
        ORDER BY p.price ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { 
    $plans = []; 
    $error_msg = "Could not load pricing plans. Make sure tables are created."; 
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-warning alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Pricing Plans</h2>
            <p class="text-muted mb-0 small">Manage pricing plans and features for the frontend pricing section</p>
        </div>
        <a href="pricing-form.php" class="btn btn-primary shadow-sm"><i class="fas fa-plus me-2"></i>New Plan</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($plans)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-tags fa-3x text-muted mb-3 d-block opacity-25"></i>
                    <p class="text-muted mb-2">No pricing plans yet.</p>
                    <a href="pricing-form.php" class="btn btn-sm btn-outline-primary">Create first plan</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0">Plan Name</th>
                            <th class="py-3 border-0">Price</th>
                            <th class="py-3 border-0 text-center">Billing Period</th>
                            <th class="py-3 border-0 text-center">Popular</th>
                            <th class="py-3 border-0">Date Created</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plans as $plan): ?>
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center me-3" style="width:38px;height:38px;flex-shrink:0;">
                                        <i class="fas fa-box"></i>
                                    </div>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($plan['name']); ?></span>
                                    <?php if ($plan['course_count'] > 0): ?>
                                        <span class="badge bg-info-soft text-info ms-2 small">
                                            <i class="fas fa-layer-group me-1"></i><?php echo $plan['course_count']; ?> Courses
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="py-3">
                                <span class="fw-bold text-dark"><?php echo number_format($plan['price'], 2); ?></span>
                            </td>
                            <td class="py-3 text-center">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2">
                                    <?php echo htmlspecialchars($plan['billing_period']); ?>
                                </span>
                            </td>
                            <td class="py-3 text-center">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_popular">
                                    <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                    <input type="hidden" name="is_popular" value="<?php echo $plan['is_popular'] ? '0' : '1'; ?>">
                                    <?php if ($plan['is_popular']): ?>
                                        <button type="submit" class="btn btn-sm btn-link p-0 text-warning" title="Remove popular status"><i class="fas fa-star fa-lg"></i></button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-sm btn-link p-0 text-muted" title="Make popular"><i class="far fa-star fa-lg"></i></button>
                                    <?php endif; ?>
                                </form>
                            </td>
                            <td class="py-3 text-muted small"><?php echo date('M d, Y', strtotime($plan['created_at'])); ?></td>
                            <td class="py-3 text-end pe-4">
                                <div class="btn-group shadow-sm">
                                    <a href="pricing-form.php?id=<?php echo $plan['id']; ?>" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip"><i class="fas fa-edit text-primary"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this plan? All associated features will also be deleted.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                        <button class="btn btn-sm btn-light text-danger rounded-end" title="Delete" data-bs-toggle="tooltip"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-top text-muted small">Total: <strong><?php echo count($plans); ?></strong> plans</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>document.addEventListener('DOMContentLoaded',function(){[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el=>new bootstrap.Tooltip(el));});</script>

<?php include 'includes/footer.php'; ?>
