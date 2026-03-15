<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }

$page_title = 'Courses - Admin Panel';
$success = ''; $error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $course_id = intval($_GET['id']);
    if (deleteCourse($course_id)) { $success = 'Course deleted.'; } else { $error = 'Failed to delete course.'; }
}
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    $course_id = intval($_GET['id']);
    $current = $pdo->query("SELECT status FROM courses WHERE id = $course_id")->fetchColumn();
    $new_status = $current === 'published' ? 'draft' : 'published';
    $pdo->prepare("UPDATE courses SET status = ? WHERE id = ?")->execute([$new_status, $course_id]);
    $success = 'Course status updated.';
}

$search = $_GET['search'] ?? '';
$sql = "SELECT c.*, u.name as instructor_name FROM courses c LEFT JOIN users u ON c.instructor_id = u.id WHERE 1=1";
$params = [];
if (!empty($search)) { $sql .= " AND (c.title LIKE :search OR c.category LIKE :search)"; $params[':search']='%'.$search.'%'; }
$sql .= " ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$courses = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Courses</h2>
            <p class="text-muted mb-0 small">Manage all published and draft courses</p>
        </div>
        <a href="course-form.php" class="btn btn-primary shadow-sm"><i class="fas fa-plus me-2"></i>Add New Course</a>
    </div>

    <!-- Stats bar -->
    <div class="row g-3 mb-4">
        <?php
        $total = count($courses);
        $pub = count(array_filter($courses, fn($c)=>$c['status']==='published'));
        $draft = $total - $pub;
        $items = [['Total',$total,'primary','fa-book'],['Published',$pub,'success','fa-check-circle'],['Drafts',$draft,'warning','fa-edit']];
        foreach($items as [$lbl,$val,$col,$icon]): ?>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm bg-<?php echo $col; ?> bg-opacity-10 text-<?php echo $col; ?>">
                <div class="card-body d-flex align-items-center justify-content-between py-3 px-4">
                    <div><p class="small fw-bold mb-0 text-uppercase"><?php echo $lbl; ?></p><h4 class="fw-bold mb-0 text-dark"><?php echo $val; ?></h4></div>
                    <i class="fas <?php echo $icon; ?> fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Search -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control bg-light border-start-0" name="search" placeholder="Search by title or category…" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary px-4">Search</button>
                    <?php if($search): ?><a href="courses.php" class="btn btn-light ms-2">Clear</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0" style="width:40%">Course</th>
                            <th class="py-3 border-0">Category</th>
                            <th class="py-3 border-0">Price</th>
                            <th class="py-3 border-0">Level</th>
                            <th class="py-3 border-0 text-center">Status</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($courses)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-5">No courses found.<br><a href="course-form.php" class="btn btn-sm btn-outline-primary mt-2">Add your first course</a></td></tr>
                        <?php else: foreach ($courses as $course): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center me-3" style="width:48px;height:48px;flex-shrink:0;">
                                            <?php if(!empty($course['image_url'])): ?>
                                                <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="w-100 h-100 object-fit-cover rounded-3" alt="">
                                            <?php else: ?>
                                                <i class="fas fa-book"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($course['title']); ?></div>
                                            <small class="text-muted"><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($course['instructor_name'] ?? 'Unassigned'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3"><span class="badge bg-light text-dark border fw-medium px-2"><?php echo htmlspecialchars($course['category']); ?></span></td>
                                <td class="py-3 fw-bold"><?php echo formatPrice($course['price']); ?></td>
                                <td class="py-3 text-muted small"><?php echo ucfirst($course['level'] ?? '-'); ?></td>
                                <td class="py-3 text-center">
                                    <?php if ($course['status'] === 'published'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2">Live</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 rounded-pill px-2">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-end pe-4">
                                    <div class="btn-group shadow-sm">
                                        <a href="course-builder.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-light" title="Course Builder" data-bs-toggle="tooltip"><i class="fas fa-cube text-info"></i></a>
                                        <a href="course-form.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip"><i class="fas fa-edit text-primary"></i></a>
                                        <a href="?action=toggle&id=<?php echo $course['id']; ?>" class="btn btn-sm btn-light" title="Toggle Status" data-bs-toggle="tooltip"><i class="fas fa-toggle-on text-warning"></i></a>
                                        <a href="?action=delete&id=<?php echo $course['id']; ?>" class="btn btn-sm btn-light text-danger rounded-end" onclick="return confirm('Delete this course permanently?');" title="Delete" data-bs-toggle="tooltip"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($courses)): ?>
            <div class="px-4 py-3 border-top text-muted small">Total: <strong><?php echo count($courses); ?></strong> courses</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded',function(){[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el=>new bootstrap.Tooltip(el));});
</script>
<?php include 'includes/footer.php'; ?>