<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }

$page_title = 'Students - Admin Panel';
$success_msg = '';
$error_msg = '';

// Handle actions
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'delete') {
        $res = deleteStudent($id);
        if ($res['success']) $success_msg = 'Student and all related data deleted.';
        else $error_msg = 'Deletion failed: ' . $res['message'];
    }
}

$search = $_GET['search'] ?? '';
$students = getAllStudents();
if (!empty($search)) {
    $students = array_filter($students, fn($s) =>
        stripos($s['name'], $search) !== false || stripos($s['email'], $search) !== false
    );
}

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Students</h2>
            <p class="text-muted mb-0 small"><?php echo count($students); ?> registered learners on the platform</p>
        </div>
        <a href="student-form.php" class="btn btn-primary d-flex align-items-center gap-2">
            <i class="fas fa-user-plus"></i>
            <span>Register New Student</span>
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
                    <?php if($search): ?><a href="students.php" class="btn btn-light ms-2">Clear</a><?php endif; ?>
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
                            <th class="ps-4 py-3 border-0">Student</th>
                            <th class="py-3 border-0">Email</th>
                            <th class="py-3 border-0 text-center">Enrolled Courses</th>
                            <th class="py-3 border-0">Joined</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-5">No students found</td></tr>
                        <?php else: foreach ($students as $s): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width:40px;height:40px;flex-shrink:0;">
                                            <?php echo strtoupper(mb_substr($s['name'],0,1)); ?>
                                        </div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($s['name']); ?></div>
                                    </div>
                                </td>
                                <td class="py-3 text-muted small"><?php echo htmlspecialchars($s['email']); ?></td>
                                <td class="py-3 text-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 fw-bold"><?php echo $s['courses_enrolled']; ?></span>
                                </td>
                                <td class="py-3 text-muted small"><?php echo formatDate($s['created_at']); ?></td>
                                <td class="py-3 text-end pe-4">
                                    <div class="btn-group">
                                        <a href="messages.php?user_id=<?php echo $s['id']; ?>" class="btn btn-sm btn-outline-info" title="Message Student"><i class="fas fa-comment-alt"></i></a>
                                        <a href="student-form.php?student_id=<?php echo $s['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="?action=delete&id=<?php echo $s['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('WARNING: Are you sure you want to delete this student? All their enrollments and progress will be PERMANENTLY removed.');"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($students)): ?>
            <div class="px-4 py-3 border-top text-muted small">Total Students: <strong><?php echo count($students); ?></strong></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>