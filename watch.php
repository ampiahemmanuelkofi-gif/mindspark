<?php
/**
 * Course Player - MindSpark Courses Platform
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

// Get parameters
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;

// Get course details
$course = getCourseById($course_id);

if (!$course) {
    header('Location: /mind/my-courses.php');
    exit;
}

// Verify enrollment (MUST BE PAID/ACTIVE)
if (!isEnrollmentVerified($_SESSION['user_id'], $course_id)) {
    // If enrolled but not paid, send to payment page
    if (isEnrolled($_SESSION['user_id'], $course_id)) {
         header('Location: /mind/payment.php?course_id=' . $course_id);
    } else {
         header('Location: /mind/course-detail.php?id=' . $course_id);
    }
    exit;
}

// Get curriculum
$curriculum = getCourseCurriculum($course_id);

// If no lesson specified, pick the first one
if ($lesson_id === 0) {
    foreach ($curriculum as $module) {
        if (!empty($module['lessons'])) {
            $current_lesson = $module['lessons'][0];
            $lesson_id = $current_lesson['id'];
            break;
        }
    }
} else {
    // Verify lesson belongs to this course
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = :id AND course_id = :course_id");
    $stmt->execute([':id' => $lesson_id, ':course_id' => $course_id]);
    $current_lesson = $stmt->fetch();
    
    if (!$current_lesson) {
        // Find first lesson instead
        foreach ($curriculum as $module) {
            if (!empty($module['lessons'])) {
                $current_lesson = $module['lessons'][0];
                $lesson_id = $current_lesson['id'];
                break;
            }
        }
    }
}

// Handle Message Sending
$message_success = '';
$message_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message_error = 'Invalid request.';
    } else {
        $msg_text = trim($_POST['message'] ?? '');
        $subject = 'Question about: ' . ($current_lesson['title'] ?? $course['title']);
        $instructor_id = $course['instructor_id'];
        
        if (empty($msg_text)) {
            $message_error = 'Message cannot be empty.';
        } elseif (!$instructor_id) {
            $message_error = 'No instructor assigned to this course.';
        } else {
            if (sendMessage($_SESSION['user_id'], $instructor_id, $msg_text, $subject, $course_id)) {
                $message_success = 'Your message has been sent to the instructor!';
            } else {
                $message_error = 'Failed to send message. Please try again.';
            }
        }
    }
}

$page_title = 'Learning: ' . htmlspecialchars($course['title']);
include 'includes/header.php';
?>

<style>
    .player-sidebar {
        height: calc(100vh - 70px);
        overflow-y: auto;
        background: #f8f9fa;
        border-right: 1px solid #dee2e6;
    }
    .lesson-item {
        padding: 12px 15px;
        border-bottom: 1px solid #eee;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        display: block;
        color: #333;
    }
    .lesson-item:hover {
        background: #e9ecef;
    }
    .lesson-item.active {
        background: #0d6efd;
        color: white;
    }
    .video-container {
        position: relative;
        padding-bottom: 56.25%; /* 16:9 */
        height: 0;
        overflow: hidden;
        border-radius: 12px;
        background: #000;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    .video-container iframe, .video-container video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }
    .module-header {
        background: #e2e3e5;
        padding: 10px 15px;
        font-weight: bold;
        font-size: 0.9rem;
    }
</style>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar: Curriculum -->
        <div class="col-lg-3 p-0 player-sidebar">
            <div class="p-3 border-bottom bg-white d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0">Course Content</h6>
                <a href="/mind/my-courses.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            </div>
            
            <?php foreach ($curriculum as $module): ?>
                <div class="module-header">
                    <?php echo htmlspecialchars($module['title']); ?>
                </div>
                <?php foreach ($module['lessons'] as $lesson): ?>
                    <a href="?course_id=<?php echo $course_id; ?>&lesson_id=<?php echo $lesson['id']; ?>" 
                       class="lesson-item <?php echo $lesson_id == $lesson['id'] ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <i class="fas <?php echo $lesson['video_url'] ? 'fa-play-circle' : 'fa-file-alt'; ?> me-2"></i>
                            <div class="small fw-semibold"><?php echo htmlspecialchars($lesson['title']); ?></div>
                        </div>
                        <div class="text-end mt-1">
                            <small class="opacity-75" style="font-size: 0.7rem;">
                                <i class="far fa-clock"></i> <?php echo $lesson['duration_minutes']; ?>m
                            </small>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <!-- Main Workspace -->
        <div class="col-lg-9 py-4 px-lg-5" style="height: calc(100vh - 70px); overflow-y: auto;">
            <?php if (isset($_SESSION['payment_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4 rounded-3 shadow-sm border-0" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fa-lg"></i>
                        <div><?php echo $_SESSION['payment_success']; unset($_SESSION['payment_success']); ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if ($message_success): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4 rounded-3 shadow-sm border-0" role="alert">
                    <i class="fas fa-paper-plane me-2"></i><?php echo $message_success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($message_error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4 rounded-3 shadow-sm border-0" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $message_error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($current_lesson)): ?>
                <div class="mb-4">
                    <div class="video-container mb-4">
                        <?php if (strpos($current_lesson['video_url'], 'youtube.com') !== false || strpos($current_lesson['video_url'], 'youtu.be') !== false): ?>
                            <?php 
                                $video_id = '';
                                if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $current_lesson['video_url'], $matches)) {
                                    $video_id = $matches[1];
                                }
                            ?>
                            <iframe src="https://www.youtube.com/embed/<?php echo $video_id; ?>" frameborder="0" allowfullscreen></iframe>
                        <?php else: ?>
                            <video controls poster="<?php echo htmlspecialchars($course['image_url']); ?>">
                                <source src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="fw-bold mb-0"><?php echo htmlspecialchars($current_lesson['title']); ?></h2>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#askInstructorModal">
                                <i class="fas fa-question-circle"></i> Ask Instructor
                            </button>
                            <button class="btn btn-outline-success btn-sm rounded-pill px-3">
                                <i class="fas fa-check"></i> Mark as Done
                            </button>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-5">
                        <div class="card-body p-4">
                            <ul class="nav nav-pills mb-4" id="lessonTabs" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc">Overview</button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="resources-tab" data-bs-toggle="tab" data-bs-target="#resources">Resources</button>
                                </li>
                            </ul>
                            <div class="tab-content" id="lessonTabsContent">
                                <div class="tab-pane fade show active" id="desc">
                                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($current_lesson['description'])); ?></p>
                                    <?php if ($current_lesson['transcript']): ?>
                                        <h6 class="fw-bold mt-4">Transcript</h6>
                                        <div class="bg-light p-3 rounded-3 small text-muted" style="max-height: 200px; overflow-y: auto;">
                                            <?php echo nl2br(htmlspecialchars($current_lesson['transcript'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="tab-pane fade" id="resources">
                                    <?php if ($current_lesson['downloadable_resources']): ?>
                                        <div class="list-group list-group-flush">
                                            <?php 
                                            $resources = json_decode($current_lesson['downloadable_resources'], true) ?: [];
                                            foreach ($resources as $res): 
                                            ?>
                                                <a href="<?php echo htmlspecialchars($res['url']); ?>" class="list-group-item list-group-item-action py-3">
                                                    <i class="fas fa-file-download text-primary me-2"></i> <?php echo htmlspecialchars($res['name'] ?? 'Resource'); ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted py-3">No resources available for this lesson.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-book-reader fa-4x text-muted mb-4"></i>
                    <h3>No lessons found</h3>
                    <p class="text-muted">This course doesn't have any lessons yet. Check back soon!</p>
                    <a href="/mind/my-courses.php" class="btn btn-primary">Back to Dashboard</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Ask Instructor Modal -->
<div class="modal fade" id="askInstructorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Ask Instructor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body py-4">
                    <?php echo getCsrfField(); ?>
                    <input type="hidden" name="send_message" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">To Instructor</label>
                        <div class="p-2 border rounded bg-light small fw-semibold">
                            <?php echo htmlspecialchars($course['instructor_name'] ?: 'Course Instructor'); ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Context</label>
                        <div class="p-2 border rounded bg-light small">
                            <?php echo htmlspecialchars($current_lesson['title']); ?>
                        </div>
                    </div>
                    
                    <div class="mb-0">
                        <label class="form-label small fw-bold text-muted text-uppercase">Message <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="5" placeholder="Type your question here..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">
                        <i class="fas fa-paper-plane me-1"></i> Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
