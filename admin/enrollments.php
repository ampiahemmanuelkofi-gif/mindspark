<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }
$page_title = 'Enrollments - Admin Panel';
$success_msg = '';
$error_msg = '';

// Handle actions
if (isset($_GET['action'], $_GET['user_id'], $_GET['course_id'])) {
    $uid = (int)$_GET['user_id'];
    $cid = (int)$_GET['course_id'];
    
    if ($_GET['action'] === 'delete') {
        $res = deleteEnrollment($uid, $cid);
        if ($res['success']) $success_msg = 'Enrollment deleted.';
        else $error_msg = 'Deletion failed: ' . $res['message'];
    } elseif ($_GET['action'] === 'update_status' && isset($_GET['status'])) {
        $res = updateEnrollmentStatus($uid, $cid, $_GET['status']);
        if ($res['success']) $success_msg = 'Enrollment status updated to ' . ucfirst($_GET['status']) . '.';
        else $error_msg = 'Update failed: ' . $res['message'];
    }
}

$filters = ['course_id' => $_GET['course_id'] ?? '', 'status' => $_GET['status'] ?? ''];
$enrollments = getAllEnrollments($filters);
$courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Enrollments</h2>
            <p class="text-muted mb-0 small">Track and manage all student course registrations</p>
        </div>
    </div>

    <?php if ($success_msg): ?><div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <!-- Stats -->
    <?php
    $all_e = getAllEnrollments([]);
    $active_e = count(array_filter($all_e, fn($e)=>$e['status']==='active'));
    $comp_e = count(array_filter($all_e, fn($e)=>$e['status']==='completed'));
    ?>
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm bg-info bg-opacity-10">
                <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                    <div><p class="small fw-bold mb-0 text-uppercase text-info">Total</p><h4 class="fw-bold mb-0 text-dark"><?php echo count($all_e); ?></h4></div>
                    <i class="fas fa-clipboard-list fa-2x text-info opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
                <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                    <div><p class="small fw-bold mb-0 text-uppercase text-primary">Active</p><h4 class="fw-bold mb-0 text-dark"><?php echo $active_e; ?></h4></div>
                    <i class="fas fa-play-circle fa-2x text-primary opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm bg-success bg-opacity-10">
                <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                    <div><p class="small fw-bold mb-0 text-uppercase text-success">Completed</p><h4 class="fw-bold mb-0 text-dark"><?php echo $comp_e; ?></h4></div>
                    <i class="fas fa-check-circle fa-2x text-success opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <select class="form-select" name="course_id">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $filters['course_id']==$c['id']?'selected':''; ?>><?php echo htmlspecialchars($c['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $filters['status']==='active'?'selected':''; ?>>Active</option>
                        <option value="completed" <?php echo $filters['status']==='completed'?'selected':''; ?>>Completed</option>
                        <option value="dropped" <?php echo $filters['status']==='dropped'?'selected':''; ?>>Dropped</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-filter me-2"></i>Filter</button>
                    <a href="enrollments.php" class="btn btn-light ms-2">Clear</a>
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
                            <th class="py-3 border-0">Course</th>
                            <th class="py-3 border-0 text-center">Progress</th>
                            <th class="py-3 border-0 text-center">Status</th>
                            <th class="py-3 border-0">Enrolled</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($enrollments)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-5">No enrollments match the criteria</td></tr>
                        <?php else: foreach ($enrollments as $e): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($e['student_name']); ?></div>
                                    <div class="text-muted small"><?php echo htmlspecialchars($e['email']); ?></div>
                                </td>
                                <td class="py-3 small"><?php echo htmlspecialchars(mb_strimwidth($e['course_title'],0,35,'…')); ?></td>
                                <td class="py-3 text-center">
                                    <div class="d-flex align-items-center gap-2 justify-content-center">
                                        <?php $prog = $e['progress_percentage'] ?? 0; ?>
                                        <div class="progress" style="height:6px;width:80px;"><div class="progress-bar" style="width:<?php echo $prog; ?>%"></div></div>
                                        <small class="text-muted"><?php echo $prog; ?>%</small>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <?php $st=$e['status']; ?>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-<?php echo $st==='active'?'primary':($st==='completed'?'success':'secondary'); ?> bg-opacity-10 text-<?php echo $st==='active'?'primary':($st==='completed'?'success':'secondary'); ?> rounded-pill px-3 dropdown-toggle shadow-none border-0" type="button" data-bs-toggle="dropdown">
                                            <?php echo ucfirst($st); ?>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li><h6 class="dropdown-header small text-uppercase">Change Status</h6></li>
                                            <li><a class="dropdown-item small d-flex align-items-center gap-2" href="?action=update_status&user_id=<?php echo $e['user_id']; ?>&course_id=<?php echo $e['course_id']; ?>&status=active"><i class="fas fa-play text-primary"></i> Active</a></li>
                                            <li><a class="dropdown-item small d-flex align-items-center gap-2" href="?action=update_status&user_id=<?php echo $e['user_id']; ?>&course_id=<?php echo $e['course_id']; ?>&status=completed"><i class="fas fa-check text-success"></i> Completed</a></li>
                                            <li><a class="dropdown-item small d-flex align-items-center gap-2" href="?action=update_status&user_id=<?php echo $e['user_id']; ?>&course_id=<?php echo $e['course_id']; ?>&status=dropped"><i class="fas fa-times text-danger"></i> Dropped</a></li>
                                        </ul>
                                    </div>
                                </td>
                                <td class="py-3 text-muted small"><?php echo formatDate($e['created_at']); ?></td>
                                <td class="py-3 text-end pe-4">
                                    <div class="btn-group">
                                        <a href="messages.php?user_id=<?php echo $e['user_id']; ?>&course_id=<?php echo $e['course_id']; ?>" class="btn btn-sm btn-outline-info" title="Message Student"><i class="fas fa-comment-alt"></i></a>
                                        <a href="?action=delete&user_id=<?php echo $e['user_id']; ?>&course_id=<?php echo $e['course_id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete Enrollment" onclick="return confirm('Are you sure you want to remove this student from this course? Progress will be lost.');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($enrollments)): ?>
            <div class="px-4 py-3 border-top text-muted small">Showing <strong><?php echo count($enrollments); ?></strong> enrollments</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>