<?php
/**
 * Instructor Management - Admin Panel
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }

$page_title = 'Manage Instructors - Admin Panel';
$success_msg = '';
$error_msg = '';

// Handle actions
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'delete') {
        $res = deleteInstructor($id);
        if ($res['success']) $success_msg = 'Instructor removed successfully.';
        else $error_msg = 'Operation failed: ' . $res['message'];
    }
}

$search = $_GET['search'] ?? '';
$instructors = getAllInstructors();
if (!empty($search)) {
    $instructors = array_filter($instructors, fn($i) =>
        stripos($i['name'], $search) !== false || stripos($i['email'], $search) !== false
    );
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Instructors</h2>
            <p class="text-muted mb-0 small"><?php echo count($instructors); ?> registered faculty members</p>
        </div>
        <a href="instructor-form.php" class="btn btn-primary d-flex align-items-center gap-2">
            <i class="fas fa-user-plus"></i>
            <span>Register New Instructor</span>
        </a>
    </div>

    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <!-- Search -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control bg-light border-start-0" name="search" placeholder="Search by name or email…" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary px-4">Search</button>
                    <?php if($search): ?><a href="instructors.php" class="btn btn-light ms-2">Clear</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0">Instructor</th>
                            <th class="py-3 border-0">Contact</th>
                            <th class="py-3 border-0 text-center">Courses</th>
                            <th class="py-3 border-0">Role</th>
                            <th class="py-3 border-0">Joined</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($instructors)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-5">No instructors found</td></tr>
                        <?php else: foreach ($instructors as $i): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width:40px;height:40px;flex-shrink:0;">
                                            <?php echo strtoupper(mb_substr($i['name'],0,1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($i['name']); ?></div>
                                            <small class="text-muted">ID: #<?php echo $i['id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <div class="small text-dark fw-semibold"><?php echo htmlspecialchars($i['email']); ?></div>
                                    <div class="small text-muted"><?php echo htmlspecialchars($i['phone'] ?? 'No phone'); ?></div>
                                </td>
                                <td class="py-3 text-center">
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 fw-bold"><?php echo $i['assigned_courses']; ?></span>
                                </td>
                                <td class="py-3">
                                    <?php if ($i['role'] === 'admin'): ?>
                                        <span class="badge bg-primary bg-opacity-10 text-primary small">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-dark bg-opacity-10 text-dark small">Instructor</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-muted small"><?php echo formatDate($i['created_at']); ?></td>
                                <td class="py-3 text-end pe-4">
                                    <div class="btn-group">
                                        <a href="instructor-form.php?id=<?php echo $i['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="?action=delete&id=<?php echo $i['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to remove this instructor? They will no longer be assigned to their courses.');"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
