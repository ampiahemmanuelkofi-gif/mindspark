<?php
/**
 * Course Detail - MindSpark Courses Platform
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Get course ID
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get course details
$course = getCourseById($course_id);

if (!$course) {
    header('Location: /mind/courses.php');
    exit;
}

$page_title = htmlspecialchars($course['title']) . ' - MindSpark Courses';

// Check enrollment and verification status
$is_enrolled = false;
$is_verified = false;
if (isLoggedIn()) {
    $is_enrolled = isEnrolled($_SESSION['user_id'], $course_id);
    $is_verified = isEnrollmentVerified($_SESSION['user_id'], $course_id);
}

// Get real curriculum
$curriculum = getCourseCurriculum($course_id);

// Get related courses (same category)
$related_stmt = $pdo->prepare("SELECT c.*, u.name as instructor_name FROM courses c
                              LEFT JOIN users u ON c.instructor_id = u.id
                              WHERE c.category = :category AND c.id != :id AND c.status = 'published' LIMIT 3");
$related_stmt->execute([':category' => $course['category'], ':id' => $course_id]);
$related_courses = $related_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container py-5">
    <!-- Course Hero -->
    <div class="row mb-5">
        <div class="col-lg-8">
            <div class="course-hero"
                style="background-image: url('<?php echo htmlspecialchars($course['image_url']); ?>');">
                <div class="course-hero-content">
                    <span class="badge badge-<?php echo strtolower(str_replace(' ', '-', $course['level'])); ?> mb-2">
                        <?php echo $course['level']; ?>
                    </span>
                    <h1 class="fw-bold mb-3">
                        <?php echo htmlspecialchars($course['title']); ?>
                    </h1>
                    <p class="mb-3">
                        <?php echo htmlspecialchars($course['description']); ?>
                    </p>
                    <div class="d-flex align-items-center gap-4">
                        <div>
                            <i class="fas fa-user-circle"></i>
                            <span class="ms-2">
                                <?php echo htmlspecialchars($course['instructor_name'] ?? 'TBA'); ?>
                            </span>
                        </div>
                        <div class="rating">
                            <?php echo displayStars($course['rating']); ?>
                            <span class="ms-1">
                                <?php echo $course['rating']; ?>
                            </span>
                        </div>
                        <div>
                            <i class="fas fa-users"></i>
                            <span class="ms-2">
                                <?php echo number_format($course['students_count']); ?> students
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Course Sidebar -->
        <div class="col-lg-4">
            <div class="card course-sidebar shadow-custom">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-3 text-gradient">
                        <?php echo formatPrice($course['price']); ?>
                    </h2>

                    <?php if ($is_enrolled): ?>
                        <?php if ($is_verified): ?>
                            <a href="/mind/watch.php?course_id=<?php echo $course_id; ?>" class="btn btn-primary w-100 mb-3 py-3 fw-bold">
                                <i class="fas fa-play-circle me-2"></i> Start Learning
                            </a>
                        <?php else: ?>
                            <div class="alert alert-warning small mb-3 border-0 shadow-sm">
                                <i class="fas fa-clock me-1"></i> Payment Pending
                            </div>
                            <a href="/mind/payment.php?course_id=<?php echo $course_id; ?>" class="btn btn-warning w-100 mb-3 py-3 fw-bold">
                                <i class="fas fa-credit-card me-2"></i> Complete Payment
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if (isLoggedIn()): ?>
                            <a href="/mind/enroll.php?course_id=<?php echo $course_id; ?>" class="btn btn-gradient w-100 mb-3 py-3 fw-bold">
                                <i class="fas fa-shopping-cart me-2"></i> Enroll Now
                            </a>
                        <?php else: ?>
                            <a href="/mind/login.php?redirect=<?php echo urlencode('/mind/course-detail.php?id=' . $course_id); ?>"
                                class="btn btn-gradient w-100 mb-3 py-3 fw-bold">
                                <i class="fas fa-sign-in-alt me-2"></i> Login to Enroll
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <hr>

                    <h6 class="fw-bold mb-3">This course includes:</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-infinity text-gradient me-2"></i> Lifetime access</li>
                        <li class="mb-2"><i class="fas fa-certificate text-gradient me-2"></i> Certificate of completion
                        </li>
                        <li class="mb-2"><i class="fas fa-clock text-gradient me-2"></i>
                            <?php echo htmlspecialchars($course['duration_hours']); ?> hours of content
                        </li>
                        <li class="mb-2"><i class="fas fa-mobile-alt text-gradient me-2"></i> Access on mobile and
                            desktop</li>
                        <li class="mb-2"><i class="fas fa-file-download text-gradient me-2"></i> Downloadable resources
                        </li>
                    </ul>

                    <hr>

                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary btn-sm flex-fill"
                            onclick="alert('Share functionality coming soon!')">
                            <i class="fas fa-share-alt"></i> Share
                        </button>
                        <button class="btn btn-outline-secondary btn-sm flex-fill"
                            onclick="alert('Wishlist functionality coming soon!')">
                            <i class="fas fa-heart"></i> Save
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Course Content Tabs -->
    <div class="row">
        <div class="col-lg-8">
            <ul class="nav nav-tabs mb-4" id="courseTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview"
                        type="button">
                        Overview
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="curriculum-tab" data-bs-toggle="tab" data-bs-target="#curriculum"
                        type="button">
                        Curriculum
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="instructor-tab" data-bs-toggle="tab" data-bs-target="#instructor"
                        type="button">
                        Instructor
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews"
                        type="button">
                        Reviews
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="courseTabsContent">
                <!-- Overview Tab -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <h4 class="fw-bold mb-3">Course Description</h4>
                    <p>
                        <?php echo nl2br(htmlspecialchars($course['description'])); ?>
                    </p>

                    <h5 class="fw-bold mt-4 mb-3">What You'll Learn</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Master the fundamentals
                            and advanced concepts</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Work on real-world
                            projects and case studies</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Build a professional
                            portfolio</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Learn industry best
                            practices and workflows</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Gain practical skills for
                            immediate application</li>
                    </ul>

                    <h5 class="fw-bold mt-4 mb-3">Course Details</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Duration:</strong>
                            <?php echo htmlspecialchars($course['duration_hours'] ?? '0'); ?> hours
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Level:</strong>
                            <?php echo htmlspecialchars($course['level']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Category:</strong>
                            <?php echo htmlspecialchars($course['category']); ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Students:</strong>
                            <?php echo number_format($course['students_count']); ?>
                        </div>
                    </div>
                </div>

                <!-- Curriculum Tab -->
                <div class="tab-pane fade" id="curriculum" role="tabpanel">
                    <h4 class="fw-bold mb-4">Course Curriculum</h4>
                    <div class="accordion" id="curriculumAccordion">
                        <?php if (empty($curriculum)): ?>
                            <p class="text-muted italic">Curriculum is currently being added. Check back soon!</p>
                        <?php else: ?>
                            <?php foreach ($curriculum as $index => $module): ?>
                                <div class="accordion-item border-0 shadow-sm mb-3 rounded-4 overflow-hidden">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button <?php echo $index === 0 ? '' : 'collapsed'; ?> fw-bold py-3" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#module<?php echo $module['id']; ?>">
                                            <div class="d-flex justify-content-between w-100 pe-3">
                                                <span>Module <?php echo $index + 1; ?>: <?php echo htmlspecialchars($module['title']); ?></span>
                                                <span class="badge bg-light text-dark fw-normal small"><?php echo count($module['lessons']); ?> Lessons</span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="module<?php echo $module['id']; ?>" class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>"
                                        data-bs-parent="#curriculumAccordion">
                                        <div class="accordion-body p-0">
                                            <div class="list-group list-group-flush">
                                                <?php foreach ($module['lessons'] as $lesson): ?>
                                                    <div class="list-group-item py-3 d-flex justify-content-between align-items-center bg-transparent border-0 border-bottom">
                                                        <div class="d-flex align-items-center">
                                                            <i class="fas <?php echo $lesson['video_url'] ? 'fa-play-circle' : 'fa-file-alt'; ?> text-primary me-3"></i>
                                                            <span class="text-dark"><?php echo htmlspecialchars($lesson['title']); ?></span>
                                                        </div>
                                                        <span class="text-muted small"><?php echo $lesson['duration_minutes']; ?> min</span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Instructor Tab -->
                <div class="tab-pane fade" id="instructor" role="tabpanel">
                    <h4 class="fw-bold mb-4">About the Instructor</h4>
                    <div class="d-flex align-items-start mb-4">
                        <div class="flex-shrink-0">
                            <div class="bg-gradient rounded-circle d-flex align-items-center justify-content-center text-white"
                                style="width: 80px; height: 80px; font-size: 2rem;">
                                <?php echo strtoupper(substr($course['instructor_name'] ?? 'I', 0, 1)); ?>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="fw-bold mb-1">
                                <?php echo htmlspecialchars($course['instructor_name'] ?? 'Instructor'); ?>
                            </h5>
                            <p class="text-muted mb-2">Expert
                                <?php echo htmlspecialchars($course['category']); ?> Instructor
                            </p>
                            <div class="mb-2">
                                <i class="fas fa-star text-warning"></i>
                                <span class="ms-1">
                                    <?php echo $course['rating']; ?> Instructor Rating
                                </span>
                            </div>
                            <div class="mb-2">
                                <i class="fas fa-users"></i>
                                <span class="ms-1">
                                    <?php echo number_format($course['students_count']); ?> Students
                                </span>
                            </div>
                        </div>
                    </div>
                    <p>
                        <?php echo htmlspecialchars($course['instructor_name'] ?? 'Instructor'); ?> is a seasoned professional with over
                        10 years of experience in
                        <?php echo htmlspecialchars($course['category']); ?>. They have worked with leading companies
                        and trained thousands of students worldwide. Their teaching style focuses on practical,
                        real-world applications and hands-on learning.
                    </p>
                </div>

                <!-- Reviews Tab -->
                <div class="tab-pane fade" id="reviews" role="tabpanel">
                    <h4 class="fw-bold mb-4">Student Reviews</h4>
                    <div class="mb-4">
                        <div class="d-flex align-items-center mb-3">
                            <h2 class="display-4 fw-bold mb-0 me-3">
                                <?php echo $course['rating']; ?>
                            </h2>
                            <div>
                                <div class="rating mb-1">
                                    <?php echo displayStars($course['rating']); ?>
                                </div>
                                <p class="text-muted mb-0">Course Rating</p>
                            </div>
                        </div>
                    </div>

                    <!-- Sample Reviews -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="fw-bold mb-0">John Doe</h6>
                                <div class="rating">
                                    <?php echo displayStars(5); ?>
                                </div>
                            </div>
                            <p class="text-muted small mb-2">2 weeks ago</p>
                            <p class="mb-0">Excellent course! The instructor explains everything clearly and the
                                projects are very practical. Highly recommended!</p>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="fw-bold mb-0">Jane Smith</h6>
                                <div class="rating">
                                    <?php echo displayStars(4.5); ?>
                                </div>
                            </div>
                            <p class="text-muted small mb-2">1 month ago</p>
                            <p class="mb-0">Great content and well-structured. I learned so much and can already apply
                                it to my work.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Courses -->
        <div class="col-lg-4">
            <h5 class="fw-bold mb-3">Related Courses</h5>
            <?php foreach ($related_courses as $related): ?>
                <div class="card mb-3">
                    <img src="<?php echo htmlspecialchars($related['image_url']); ?>" class="card-img-top"
                        alt="<?php echo htmlspecialchars($related['title']); ?>" style="height: 150px; object-fit: cover;">
                    <div class="card-body">
                        <h6 class="card-title">
                            <?php echo htmlspecialchars($related['title']); ?>
                        </h6>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-gradient">
                                <?php echo formatPrice($related['price']); ?>
                            </span>
                            <a href="/mind/course-detail.php?id=<?php echo $related['id']; ?>"
                                class="btn btn-sm btn-outline-gradient">View</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>