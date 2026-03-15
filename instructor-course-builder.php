<?php
/**
 * Instructor Course Builder - Root Level
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if (!$course_id) {
    header('Location: instructor-courses.php');
    exit;
}

// Fetch course details
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course || $course['instructor_id'] != $user_id) {
    header('Location: instructor-courses.php');
    exit;
}

// Handle AJAX requests for saving order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    if ($_GET['action'] === 'save_order') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data['type'] === 'modules') {
                foreach ($data['order'] as $index => $module_id) {
                    $stmt = $pdo->prepare("UPDATE modules SET `order` = ? WHERE id = ? AND course_id = ?");
                    $stmt->execute([$index, $module_id, $course_id]);
                }
                echo json_encode(['success' => true]);
            } elseif ($data['type'] === 'lessons') {
                $module_id = $data['module_id'];
                foreach ($data['order'] as $index => $lesson_id) {
                    $stmt = $pdo->prepare("UPDATE lessons SET `order` = ? WHERE id = ? AND module_id = ?");
                    $stmt->execute([$index, $lesson_id, $module_id]);
                }
                echo json_encode(['success' => true]);
            }
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'add_module') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $title = $data['title'] ?? 'New Module';
            $res = $pdo->query("SELECT MAX(`order`) as max_order FROM modules WHERE course_id = $course_id")->fetch();
            $order = ($res['max_order'] ?? -1) + 1;
            $stmt = $pdo->prepare("INSERT INTO modules (course_id, title, description, `order`) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, '', $order]);
            echo json_encode(['success' => true, 'module_id' => $pdo->lastInsertId()]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'add_lesson') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $mid = $data['module_id'] ?? 0;
            $title = $data['title'] ?? 'New Lesson';
            $res = $pdo->query("SELECT MAX(`order`) as max_order FROM lessons WHERE module_id = $mid")->fetch();
            $order = ($res['max_order'] ?? -1) + 1;
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
            $stmt = $pdo->prepare("INSERT INTO lessons (course_id, module_id, title, slug, description, `order`) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$course_id, $mid, $title, $slug, '', $order]);
            echo json_encode(['success' => true, 'lesson_id' => $pdo->lastInsertId()]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'delete_module') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $mid = $data['module_id'] ?? 0;
            $pdo->query("DELETE FROM lessons WHERE module_id = $mid");
            $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ? AND course_id = ?");
            $stmt->execute([$mid, $course_id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'delete_lesson') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $lid = $data['lesson_id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ? AND course_id = ?");
            $stmt->execute([$lid, $course_id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    exit;
}

// Fetch modules and lessons
$modules_stmt = $pdo->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY `order` ASC");
$modules_stmt->execute([$course_id]);
$modules = $modules_stmt->fetchAll();

$modules_with_lessons = [];
foreach ($modules as $module) {
    $l_stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? AND module_id = ? ORDER BY `order` ASC");
    $l_stmt->execute([$course_id, $module['id']]);
    $module['lessons'] = $l_stmt->fetchAll();
    $modules_with_lessons[] = $module;
}

$page_title = 'Course Builder - Instructor Portal';
include 'includes/header.php';
?>

<div class="dashboard-header bg-dark text-white py-5 mb-4 border-bottom">
    <div class="container">
        <h1 class="fw-bold mb-1">Course Builder</h1>
        <p class="lead text-white-50 mb-0"><?php echo htmlspecialchars($course['title']); ?></p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php include 'includes/instructor-sidebar.php'; ?>
        </div>

        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-dark mb-0">Manage Curriculum</h4>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm px-3 rounded-3" id="add-module-btn">
                        <i class="fas fa-plus me-1"></i> Add Module
                    </button>
                    <a href="instructor-courses.php" class="btn btn-outline-secondary btn-sm rounded-3">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <div id="modules-container">
                <?php if (empty($modules_with_lessons)): ?>
                    <div class="card border-0 shadow-sm rounded-4 text-center py-5">
                        <i class="fas fa-layer-group fa-3x text-muted opacity-25 mb-3"></i>
                        <p class="text-muted">Start by adding your first module.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($modules_with_lessons as $module): ?>
                        <div class="module-item card border-0 shadow-sm rounded-4 mb-4" data-module-id="<?php echo $module['id']; ?>">
                            <div class="card-header bg-light border-0 py-3 px-4 d-flex align-items-center justify-content-between" style="cursor: grab;">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-grip-vertical text-muted me-3"></i>
                                    <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($module['title']); ?></h6>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-link text-success add-lesson-btn" title="Add Lesson"><i class="fas fa-plus-circle"></i></button>
                                    <button class="btn btn-link text-danger delete-module-btn" title="Delete Module"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <div class="lessons-sortable" data-module-id="<?php echo $module['id']; ?>">
                                    <?php foreach ($module['lessons'] as $lesson): ?>
                                        <div class="lesson-item d-flex align-items-center justify-content-between p-3 mb-2 bg-light rounded-3 border" data-lesson-id="<?php echo $lesson['id']; ?>">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-grip-vertical text-muted me-3"></i>
                                                <span class="small fw-bold"><?php echo htmlspecialchars($lesson['title']); ?></span>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <a href="instructor-lesson-form.php?id=<?php echo $lesson['id']; ?>" class="btn btn-link text-primary"><i class="fas fa-edit"></i></a>
                                                <button class="btn btn-link text-danger delete-lesson-btn"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (empty($module['lessons'])): ?>
                                        <p class="text-muted small text-center mb-0">No lessons in this module.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal fade" id="moduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">Module Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control rounded-3" id="moduleName" placeholder="Module Name">
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-primary w-100 rounded-3" id="saveModuleBtn">Save Module</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="lessonModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">Add Lesson</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control rounded-3" id="lessonName" placeholder="Lesson Name">
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-primary w-100 rounded-3" id="saveLessonBtn">Create Lesson</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script>
const courseId = <?php echo $course_id; ?>;
let currentModuleId = null;

Sortable.create(document.getElementById('modules-container'), {
    handle: '.card-header',
    animation: 150,
    onEnd: () => saveOrder('modules')
});

document.querySelectorAll('.lessons-sortable').forEach(container => {
    Sortable.create(container, {
        handle: '.fa-grip-vertical',
        animation: 150,
        onEnd: () => saveOrder('lessons', container.dataset.moduleId)
    });
});

function saveOrder(type, moduleId = null) {
    const container = type === 'modules' ? document.getElementById('modules-container') : document.querySelector(`.lessons-sortable[data-module-id="${moduleId}"]`);
    const selector = type === 'modules' ? '.module-item' : '.lesson-item';
    const idKey = type === 'modules' ? 'moduleId' : 'lessonId';
    const order = Array.from(container.querySelectorAll(selector)).map(el => parseInt(el.dataset[idKey]));

    fetch(`instructor-course-builder.php?course_id=${courseId}&action=save_order`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type, module_id: moduleId, order })
    });
}

document.getElementById('add-module-btn').addEventListener('click', () => {
    document.getElementById('moduleName').value = '';
    new bootstrap.Modal(document.getElementById('moduleModal')).show();
});

document.getElementById('saveModuleBtn').addEventListener('click', () => {
    const title = document.getElementById('moduleName').value.trim();
    if (!title) return;
    fetch(`instructor-course-builder.php?course_id=${courseId}&action=add_module`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title })
    }).then(() => location.reload());
});

document.querySelectorAll('.add-lesson-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        currentModuleId = e.target.closest('.module-item').dataset.moduleId;
        document.getElementById('lessonName').value = '';
        new bootstrap.Modal(document.getElementById('lessonModal')).show();
    });
});

document.getElementById('saveLessonBtn').addEventListener('click', () => {
    const title = document.getElementById('lessonName').value.trim();
    if (!title) return;
    fetch(`instructor-course-builder.php?course_id=${courseId}&action=add_lesson`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ module_id: currentModuleId, title })
    }).then(() => location.reload());
});

document.querySelectorAll('.delete-module-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        if (!confirm('Delete module and all lessons?')) return;
        const mid = e.target.closest('.module-item').dataset.moduleId;
        fetch(`instructor-course-builder.php?course_id=${courseId}&action=delete_module`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ module_id: mid })
        }).then(() => location.reload());
    });
});

document.querySelectorAll('.delete-lesson-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        if (!confirm('Delete lesson?')) return;
        const lid = e.target.closest('.lesson-item').dataset.lessonId;
        fetch(`instructor-course-builder.php?course_id=${courseId}&action=delete_lesson`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ lesson_id: lid })
        }).then(() => location.reload());
    });
});
</script>

<?php include 'includes/footer.php'; ?>
