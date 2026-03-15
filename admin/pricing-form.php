<?php
/**
 * Admin Pricing Form - Create/Edit Plan
 */
require_once '../config/db.php';
require_once '../includes/session.php';

if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$plan_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$plan_row = null;
$plan_features = [];
$selected_courses = [];
$message = ''; $error = '';

// Get all courses for selection
$all_courses = $pdo->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($plan_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM pricing_plans WHERE id = ?");
        $stmt->execute([$plan_id]);
        $plan_row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan_row) {
            $error = "Pricing plan not found.";
        } else {
            // Fetch features
            $f_stmt = $pdo->prepare("SELECT * FROM pricing_features WHERE plan_id = ? ORDER BY id ASC");
            $f_stmt->execute([$plan_id]);
            $plan_features = $f_stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch linked courses
            $c_stmt = $pdo->prepare("SELECT course_id FROM plan_courses WHERE plan_id = ?");
            $c_stmt->execute([$plan_id]);
            $selected_courses = $c_stmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Exception $e) {
        $error = "Error loading plan: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $billing_period = trim($_POST['billing_period'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $button_text = trim($_POST['button_text'] ?? 'Get Started');
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    
    // Arrays for dynamic features
    $features = $_POST['features'] ?? [];
    $courses = $_POST['courses'] ?? [];
    
    // Remove empty feature rows immediately
    $filtered_features = array_filter(array_map('trim', $features), function($f) {
        return !empty($f);
    });

    if (empty($name) || $price === '' || empty($billing_period)) {
        $error = "Plan Name, Price, and Billing Period are required.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($is_popular) {
                 // Ensure only one popular plan exists across all
                 $pdo->exec("UPDATE pricing_plans SET is_popular = 0");
            }

            if ($plan_id) {
                // Update
                $stmt = $pdo->prepare("UPDATE pricing_plans SET name=?, price=?, billing_period=?, description=?, is_popular=?, button_text=? WHERE id=?");
                $stmt->execute([$name, $price, $billing_period, $description, $is_popular, $button_text, $plan_id]);
                $message = "Pricing plan updated successfully!";
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO pricing_plans (name, price, billing_period, description, is_popular, button_text) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $price, $billing_period, $description, $is_popular, $button_text]);
                $plan_id = $pdo->lastInsertId();
                $message = "Pricing plan created successfully!";
            }

            // Handle features: Delete existing for this plan and re-insert
            $pdo->prepare("DELETE FROM pricing_features WHERE plan_id = ?")->execute([$plan_id]);
            
            if (!empty($filtered_features)) {
                $f_stmt = $pdo->prepare("INSERT INTO pricing_features (plan_id, feature_text) VALUES (?, ?)");
                foreach ($filtered_features as $feature_text) {
                    $f_stmt->execute([$plan_id, $feature_text]);
                }
            }

            // Handle courses: Delete existing and re-insert
            $pdo->prepare("DELETE FROM plan_courses WHERE plan_id = ?")->execute([$plan_id]);
            if (!empty($courses)) {
                $c_stmt = $pdo->prepare("INSERT INTO plan_courses (plan_id, course_id) VALUES (?, ?)");
                foreach ($courses as $cid) {
                    $c_stmt->execute([$plan_id, $cid]);
                }
            }

            $pdo->commit();
            
            // Reload the plan data correctly after transaction
            $stmt = $pdo->prepare("SELECT * FROM pricing_plans WHERE id = ?");
            $stmt->execute([$plan_id]);
            $plan_row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $f_stmt = $pdo->prepare("SELECT * FROM pricing_features WHERE plan_id = ? ORDER BY id ASC");
            $f_stmt->execute([$plan_id]);
            $plan_features = $f_stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error saving plan details: " . $e->getMessage();
        }
    }
}

$page_title = ($plan_id ? 'Edit Plan' : 'New Plan') . ' - Admin Panel';
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($message): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?php echo $plan_id ? 'Edit Pricing Plan' : 'Create New Pricing Plan'; ?></h2>
            <p class="text-muted mb-0 small">Configure plan details and its features list</p>
        </div>
        <a href="pricing.php" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Plans
        </a>
    </div>

    <form method="POST">
        <div class="row g-4">
            <!-- Main Details -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-tag text-primary me-2"></i>Basic Configuration</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Plan Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-lg fw-bold" name="name" placeholder="e.g. Starter Plan, Pro Bundle" required value="<?php echo htmlspecialchars($plan_row['name'] ?? ''); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Price (AED) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted fw-bold">AED</span>
                                    <input type="number" step="0.01" class="form-control fw-bold" name="price" placeholder="199.00" required value="<?php echo isset($plan_row['price']) ? number_format((float)$plan_row['price'], 2, '.', '') : ''; ?>">
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Billing Period <span class="text-danger">*</span></label>
                                <select class="form-select" name="billing_period" required>
                                    <option value="one-time" <?php echo (($plan_row['billing_period'] ?? '') === 'one-time') ? 'selected' : ''; ?>>One-time</option>
                                    <option value="per course" <?php echo (($plan_row['billing_period'] ?? '') === 'per course') ? 'selected' : ''; ?>>Per Course</option>
                                    <option value="monthly" <?php echo (($plan_row['billing_period'] ?? '') === 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                                    <option value="yearly" <?php echo (($plan_row['billing_period'] ?? '') === 'yearly') ? 'selected' : ''; ?>>Yearly</option>
                                    <option value="all access" <?php echo (($plan_row['billing_period'] ?? '') === 'all access') ? 'selected' : ''; ?>>All Access</option>
                                </select>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Short Description</label>
                                <textarea class="form-control" name="description" rows="2" placeholder="Brief summary of who this plan is for..."><?php echo htmlspecialchars($plan_row['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Button Text</label>
                                <input type="text" class="form-control" name="button_text" placeholder="e.g. Get Started Now" value="<?php echo htmlspecialchars($plan_row['button_text'] ?? 'Get Started'); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Features Section -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="fas fa-list-check text-success me-2"></i>Features List</h6>
                        <button type="button" class="btn btn-sm btn-outline-success" id="addFeatureBtn">
                            <i class="fas fa-plus me-1"></i>Add Feature
                        </button>
                    </div>
                    <div class="card-body p-4 bg-light bg-opacity-50">
                        <div id="featuresContainer">
                            <?php if (empty($plan_features)): ?>
                                <!-- Empty state initial feature row -->
                                <div class="feature-row d-flex gap-2 mb-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-success"><i class="fas fa-check"></i></span>
                                        <input type="text" class="form-control border-start-0 ps-0" name="features[]" placeholder="e.g. 1 flagship course">
                                    </div>
                                    <button type="button" class="btn btn-light text-danger del-feature" tabindex="-1"><i class="fas fa-times"></i></button>
                                </div>
                            <?php else: ?>
                                <!-- Render existing features -->
                                <?php foreach ($plan_features as $f): ?>
                                    <div class="feature-row d-flex gap-2 mb-2">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0 text-success"><i class="fas fa-check"></i></span>
                                            <input type="text" class="form-control border-start-0 ps-0" name="features[]" value="<?php echo htmlspecialchars($f['feature_text']); ?>">
                                        </div>
                                        <button type="button" class="btn btn-light text-danger del-feature" tabindex="-1"><i class="fas fa-times"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="form-text mt-3">These features will appear with a checkmark <i class="fas fa-check text-success mx-1"></i> on the frontend pricing cards. Empty inputs will be ignored.</div>
                    </div>
                </div>

                <!-- Included Courses Section -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-graduation-cap text-indigo me-2"></i>Included Courses</h6>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted small mb-3">Select the courses that will be automatically unlocked when a student redeems a token for this plan.</p>
                        <div class="row row-cols-1 row-cols-md-2 g-3">
                            <?php foreach ($all_courses as $c): ?>
                                <div class="col">
                                    <div class="form-check p-2 border rounded hover-bg-light transition-all">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="courses[]" value="<?php echo $c['id']; ?>" id="course_<?php echo $c['id']; ?>" <?php echo in_array($c['id'], $selected_courses) ? 'checked' : ''; ?>>
                                        <label class="form-check-label small fw-semibold" for="course_<?php echo $c['id']; ?>">
                                            <?php echo htmlspecialchars($c['title']); ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (empty($all_courses)): ?>
                            <div class="text-center py-3 text-muted">
                                <i class="fas fa-book-open opacity-25 mb-2 d-block fa-2x"></i>
                                No courses available to add.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-paper-plane text-primary me-2"></i>Publish Settings</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check form-switch mb-4 p-3 rounded" style="background:#FFF9E6; border:1px solid #FFD452;">
                            <input class="form-check-input ms-0 me-2 mt-1" type="checkbox" role="switch" id="is_popular" name="is_popular" <?php echo ($plan_row['is_popular'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold small text-dark" for="is_popular">
                                <i class="fas fa-bolt text-warning me-1"></i> Mark as Most Popular
                            </label>
                            <div class="form-text mt-1 text-muted" style="font-size:0.75rem;">Highlights this plan to stand out.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary py-2 fw-bold shadow-sm">
                                <i class="fas fa-<?php echo $plan_id ? 'save' : 'plus-circle'; ?> me-2"></i>
                                <?php echo $plan_id ? 'Update Pricing Plan' : 'Save New Plan'; ?>
                            </button>
                            <a href="pricing.php" class="btn btn-light py-2">Cancel</a>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm bg-secondary bg-opacity-5">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3"><i class="fas fa-info-circle text-secondary me-2"></i>Tips</h6>
                        <p class="text-muted small mb-2"><strong>Price formatting:</strong> AED is assumed, but numbers should be entered fully (e.g. 199 or 199.99).</p>
                        <p class="text-muted small mb-0"><strong>Most Popular:</strong> Setting a plan as popular will automatically un-set any other popular plan.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('featuresContainer');
    const template = `
        <div class="feature-row d-flex gap-2 mb-2" style="display:none; opacity:0; transition:opacity 0.2s">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-success"><i class="fas fa-check"></i></span>
                <input type="text" class="form-control border-start-0 ps-0" name="features[]" placeholder="e.g. 1 flagship course">
            </div>
            <button type="button" class="btn btn-light text-danger del-feature" tabindex="-1"><i class="fas fa-times"></i></button>
        </div>
    `;

    // Add new feature
    document.getElementById('addFeatureBtn').addEventListener('click', function(e) {
        e.preventDefault();
        const div = document.createElement('div');
        div.innerHTML = template.trim();
        const row = div.firstChild;
        container.appendChild(row);
        
        // Trigger reflow & fade in
        row.style.display = 'flex';
        setTimeout(() => row.style.opacity = '1', 10);
        
        row.querySelector('input').focus();
    });

    // Delete feature delegation
    container.addEventListener('click', function(e) {
        if (e.target.closest('.del-feature')) {
            const row = e.target.closest('.feature-row');
            row.style.opacity = '0';
            setTimeout(() => row.remove(), 250);
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
