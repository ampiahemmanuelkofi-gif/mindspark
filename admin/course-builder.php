<?php
/**
 * Course Builder - Drag & Drop Module/Lesson Management
 * Admin Panel - MindSpark Courses Platform
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require instructor login
requireInstructor('/mind/admin/login.php');

$is_admin = isset($_SESSION['admin_id']);
$user_id = $_SESSION['user_id'] ?? 0;

$page_title = 'Course Builder - Admin Panel';
$success = '';
$error = '';

// Get course ID from query parameter
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if (!$course_id) {
    header('Location: /mind/admin/courses.php');
    exit;
}

// Fetch course details
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: /mind/admin/courses.php');
    exit;
}

// Ownership check for instructors
if (!$is_admin && $course['instructor_id'] != $user_id) {
    header('Location: /mind/instructor-dashboard.php');
    exit;
}

// Fetch all modules for this course with lessons
$modules_stmt = $pdo->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY `order` ASC");
$modules_stmt->execute([$course_id]);
$modules = $modules_stmt->fetchAll();

// Fetch lessons for each module
$modules_with_lessons = [];
foreach ($modules as $module) {
    $lessons_stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? AND module_id = ? ORDER BY `order` ASC");
    $lessons_stmt->execute([$course_id, $module['id']]);
    $module['lessons'] = $lessons_stmt->fetchAll();
    $modules_with_lessons[] = $module;
}

// Handle AJAX requests for saving order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    if ($_GET['action'] === 'save_order') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            
            if ($data['type'] === 'modules') {
                // Save module order
                foreach ($data['order'] as $index => $module_id) {
                    $stmt = $pdo->prepare("UPDATE modules SET `order` = ? WHERE id = ? AND course_id = ?");
                    $stmt->execute([$index, $module_id, $course_id]);
                }
                echo json_encode(['success' => true, 'message' => 'Module order updated']);
            } elseif ($data['type'] === 'lessons') {
                // Save lesson order within a module
                $module_id = $data['module_id'];
                foreach ($data['order'] as $index => $lesson_id) {
                    $stmt = $pdo->prepare("UPDATE lessons SET `order` = ? WHERE id = ? AND module_id = ?");
                    $stmt->execute([$index, $lesson_id, $module_id]);
                }
                echo json_encode(['success' => true, 'message' => 'Lesson order updated']);
            }
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'add_module') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $title = $data['title'] ?? 'New Module';
            
            // Get max order
            $result = $pdo->query("SELECT MAX(`order`) as max_order FROM modules WHERE course_id = $course_id")->fetch();
            $order = ($result['max_order'] ?? -1) + 1;
            
            $stmt = $pdo->prepare("INSERT INTO modules (course_id, title, description, `order`) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, '', $order]);
            
            $module_id = $pdo->lastInsertId();
            echo json_encode(['success' => true, 'module_id' => $module_id, 'message' => 'Module added']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'add_lesson') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $module_id = $data['module_id'] ?? 0;
            $title = $data['title'] ?? 'New Lesson';
            
            // Get max order
            $result = $pdo->query("SELECT MAX(`order`) as max_order FROM lessons WHERE module_id = $module_id")->fetch();
            $order = ($result['max_order'] ?? -1) + 1;
            
            $stmt = $pdo->prepare("INSERT INTO lessons (course_id, module_id, title, slug, description, `order`) VALUES (?, ?, ?, ?, ?, ?)");
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
            $stmt->execute([$course_id, $module_id, $title, $slug, '', $order]);
            
            $lesson_id = $pdo->lastInsertId();
            echo json_encode(['success' => true, 'lesson_id' => $lesson_id, 'message' => 'Lesson added']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'delete_module') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $module_id = $data['module_id'] ?? 0;
            
            // Delete lessons first
            $pdo->query("DELETE FROM lessons WHERE module_id = $module_id");
            // Delete module
            $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ? AND course_id = ?");
            $stmt->execute([$module_id, $course_id]);
            
            echo json_encode(['success' => true, 'message' => 'Module deleted']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($_GET['action'] === 'delete_lesson') {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $lesson_id = $data['lesson_id'] ?? 0;
            
            $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ? AND course_id = ?");
            $stmt->execute([$lesson_id, $course_id]);
            
            echo json_encode(['success' => true, 'message' => 'Lesson deleted']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    exit;
}

include 'includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="fw-bold mb-1">
            <i class="fas fa-cube me-2"></i> Course Builder
        </h2>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($course['title']); ?></p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <a href="<?php echo $is_admin ? '/mind/admin/courses.php' : '/mind/instructor-courses.php'; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Courses
        </a>
    </div>
</div>

<!-- Alerts -->
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fas fa-check-circle me-1"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fas fa-exclamation-circle me-1"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Modules List -->
    <div class="col-lg-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">
                        <i class="fas fa-layer-group text-primary me-2"></i> Course Modules & Lessons
                    </h5>
                    <button class="btn btn-sm btn-primary" id="add-module-btn">
                        <i class="fas fa-plus me-1"></i> Add Module
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <?php if (empty($modules_with_lessons)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                        <p>No modules added yet. Click "Add Module" to get started.</p>
                    </div>
                <?php else: ?>
                    <div id="modules-container" class="modules-sortable">
                        <?php foreach ($modules_with_lessons as $module): ?>
                            <div class="module-item card mb-3 border" data-module-id="<?php echo $module['id']; ?>">
                                <div class="card-header bg-gradient bg-primary bg-opacity-10 border-0 d-flex align-items-center justify-content-between p-3" style="cursor: grab;">
                                    <div class="d-flex align-items-center flex-grow-1">
                                        <i class="fas fa-grip-vertical text-muted me-2"></i>
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($module['title']); ?></h6>
                                            <small class="text-muted"><?php echo count($module['lessons']); ?> lessons</small>
                                        </div>
                                    </div>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary edit-module-btn" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-success add-lesson-btn" title="Add Lesson">
                                            <i class="fas fa-file-plus"></i>
                                        </button>
                                        <button class="btn btn-outline-danger delete-module-btn" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="card-body p-3">
                                    <div class="lessons-sortable" data-module-id="<?php echo $module['id']; ?>">
                                        <?php if (empty($module['lessons'])): ?>
                                            <p class="text-muted small mb-0">No lessons yet. Click the + button above to add a lesson.</p>
                                        <?php else: ?>
                                            <?php foreach ($module['lessons'] as $lesson): ?>
                                                <div class="lesson-item d-flex align-items-center justify-content-between p-2 mb-2 border rounded bg-light" data-lesson-id="<?php echo $lesson['id']; ?>">
                                                    <div class="d-flex align-items-center flex-grow-1">
                                                        <i class="fas fa-grip-vertical text-muted me-2"></i>
                                                        <div class="flex-grow-1">
                                                            <strong class="small"><?php echo htmlspecialchars($lesson['title']); ?></strong>
                                                            <?php if ($lesson['video_url']): ?>
                                                                <div class="badge bg-info ms-2" title="Has video">
                                                                    <i class="fas fa-video"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="btn-group btn-group-sm gap-1">
                                                        <a href="/mind/admin/lesson-form.php?id=<?php echo $lesson['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button class="btn btn-sm btn-outline-danger delete-lesson-btn" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Module Modal -->
<div class="modal fade" id="moduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Module Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="moduleName" class="form-label">Module Name *</label>
                    <input type="text" class="form-control" id="moduleName" placeholder="e.g., Introduction to Design">
                </div>
                <div class="mb-3">
                    <label for="moduleDesc" class="form-label">Description</label>
                    <textarea class="form-control" id="moduleDesc" rows="3" placeholder="Module description..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveModuleBtn">Save Module</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Lesson Modal -->
<div class="modal fade" id="lessonModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Lesson</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="lessonName" class="form-label">Lesson Name *</label>
                    <input type="text" class="form-control" id="lessonName" placeholder="e.g., Getting Started">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveLessonBtn">Create Lesson</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Sortable JS Library -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<style>
    .modules-sortable {
        position: relative;
    }

    .module-item {
        transition: all 0.2s ease;
    }

    .module-item.sortable-ghost {
        opacity: 0.5;
        background-color: #f0f0f0;
    }

    .lesson-item {
        cursor: grab;
        transition: all 0.2s ease;
    }

    .lesson-item:active {
        cursor: grabbing;
    }

    .lesson-item.sortable-ghost {
        opacity: 0.5;
        background-color: #e9ecef !important;
    }

    .lessons-sortable {
        min-height: 60px;
    }

    .card-header {
        cursor: grab;
    }

    .card-header:active {
        cursor: grabbing;
    }
</style>

<script>
const courseId = <?php echo $course_id; ?>;
const modulesContainer = document.getElementById('modules-container');
let currentModuleId = null;

// Initialize module sorting
if (modulesContainer) {
    Sortable.create(modulesContainer, {
        handle: '.card-header',
        ghostClass: 'sortable-ghost',
        animation: 150,
        onEnd: saveModuleOrder
    });
}

// Initialize lesson sorting for each module
function initializeLessonSorting() {
    document.querySelectorAll('.lessons-sortable').forEach(container => {
        Sortable.create(container, {
            handle: '.fa-grip-vertical',
            ghostClass: 'sortable-ghost',
            animation: 150,
            onEnd: function() {
                saveLessonOrder(container.dataset.moduleId);
            }
        });
    });
}

initializeLessonSorting();

// Save module order
function saveModuleOrder() {
    const order = Array.from(modulesContainer.querySelectorAll('.module-item')).map(el => 
        parseInt(el.dataset.moduleId)
    );

    fetch(`/mind/admin/course-builder.php?course_id=${courseId}&action=save_order`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'modules', order: order })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) console.error(data.error);
    })
    .catch(e => console.error('Error:', e));
}

// Save lesson order
function saveLessonOrder(moduleId) {
    const container = document.querySelector(`.lessons-sortable[data-module-id="${moduleId}"]`);
    const order = Array.from(container.querySelectorAll('.lesson-item')).map(el => 
        parseInt(el.dataset.lessonId)
    );

    fetch(`/mind/admin/course-builder.php?course_id=${courseId}&action=save_order`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'lessons', module_id: moduleId, order: order })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) console.error(data.error);
    })
    .catch(e => console.error('Error:', e));
}

// Add module
document.getElementById('add-module-btn').addEventListener('click', () => {
    document.getElementById('moduleName').value = '';
    document.getElementById('moduleDesc').value = '';
    currentModuleId = null;
    bootstrap.Modal.getInstance(document.getElementById('moduleModal'))?.hide();
    new bootstrap.Modal(document.getElementById('moduleModal')).show();
});

document.getElementById('saveModuleBtn').addEventListener('click', () => {
    const title = document.getElementById('moduleName').value.trim();
    if (!title) {
        alert('Please enter a module name');
        return;
    }

    fetch(`/mind/admin/course-builder.php?course_id=${courseId}&action=add_module`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title: title })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(e => {
        alert('Error adding module: ' + e);
    });
});

// Add lesson
document.querySelectorAll('.add-lesson-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        currentModuleId = e.target.closest('.module-item').dataset.moduleId;
        document.getElementById('lessonName').value = '';
        bootstrap.Modal.getInstance(document.getElementById('lessonModal'))?.hide();
        new bootstrap.Modal(document.getElementById('lessonModal')).show();
    });
});

document.getElementById('saveLessonBtn').addEventListener('click', () => {
    const title = document.getElementById('lessonName').value.trim();
    if (!title) {
        alert('Please enter a lesson name');
        return;
    }

    fetch(`/mind/admin/course-builder.php?course_id=${courseId}&action=add_lesson`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ module_id: currentModuleId, title: title })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(e => {
        alert('Error adding lesson: ' + e);
    });
});

// Delete module
document.querySelectorAll('.delete-module-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        if (!confirm('Are you sure? This will delete all lessons in this module.')) return;
        
        const moduleId = e.target.closest('.module-item').dataset.moduleId;
        fetch(`/mind/admin/course-builder.php?course_id=${courseId}&action=delete_module`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ module_id: moduleId })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(e => alert('Error: ' + e));
    });
});

// Delete lesson
document.querySelectorAll('.delete-lesson-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        if (!confirm('Are you sure you want to delete this lesson?')) return;
        
        const lessonId = e.target.closest('.lesson-item').dataset.lessonId;
        fetch(`/mind/admin/course-builder.php?course_id=${courseId}&action=delete_lesson`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ lesson_id: lessonId })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(e => alert('Error: ' + e));
    });
});
</script>
