<?php
/**
 * Helper Functions
 * MindSpark Courses Platform
 */

// ==================== DATABASE QUERIES ====================

/**
 * Get all courses with optional filters
 */
function getAllCourses($filters = [])
{
    global $pdo;

    $sql = "SELECT c.*, u.name as instructor_name FROM courses c
            LEFT JOIN users u ON c.instructor_id = u.id
            WHERE c.status = 'published'";
    $params = [];

    // Apply filters
    if (!empty($filters['search'])) {
        $sql .= " AND (title LIKE :search OR description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }

    if (!empty($filters['category'])) {
        $sql .= " AND category = :category";
        $params[':category'] = $filters['category'];
    }

    if (!empty($filters['level'])) {
        $sql .= " AND level = :level";
        $params[':level'] = $filters['level'];
    }

    if (!empty($filters['min_price'])) {
        $sql .= " AND price >= :min_price";
        $params[':min_price'] = $filters['min_price'];
    }

    if (!empty($filters['max_price'])) {
        $sql .= " AND price <= :max_price";
        $params[':max_price'] = $filters['max_price'];
    }

    if (!empty($filters['min_rating'])) {
        $sql .= " AND rating >= :min_rating";
        $params[':min_rating'] = $filters['min_rating'];
    }

    // Apply sorting
    $sort = $filters['sort'] ?? 'popular';
    switch ($sort) {
        case 'newest':
            $sql .= " ORDER BY created_at DESC";
            break;
        case 'price_low':
            $sql .= " ORDER BY price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY price DESC";
            break;
        default:
            $sql .= " ORDER BY students_count DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getCourseById($id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT c.*, u.name as instructor_name FROM courses c
                          LEFT JOIN users u ON c.instructor_id = u.id
                          WHERE c.id = :id AND c.status = 'published'");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

/**
 * Get course curriculum (modules and lessons)
 */
function getCourseCurriculum($course_id)
{
    global $pdo;

    // Query 1: Get all modules for the course
    $stmt = $pdo->prepare("SELECT * FROM modules WHERE course_id = :course_id ORDER BY `order` ASC");
    $stmt->execute([':course_id' => $course_id]);
    $modules = $stmt->fetchAll();

    if (empty($modules)) {
        return [];
    }

    // Query 2: Get ALL lessons for ALL modules in one query (eliminates N+1)
    $module_ids  = array_column($modules, 'id');
    $placeholders = implode(',', array_fill(0, count($module_ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE module_id IN ($placeholders) ORDER BY module_id, `order` ASC");
    $stmt->execute($module_ids);
    $all_lessons = $stmt->fetchAll();

    // Group lessons by module_id using PHP (no extra DB round-trips)
    $lessons_by_module = [];
    foreach ($all_lessons as $lesson) {
        $lessons_by_module[$lesson['module_id']][] = $lesson;
    }

    // Attach the pre-grouped lessons to each module
    foreach ($modules as &$module) {
        $module['lessons'] = $lessons_by_module[$module['id']] ?? [];
    }

    return $modules;
}

/**
 * Get enrolled courses for a user
 */
function getEnrolledCourses($user_id)
{
    global $pdo;
    $sql = "SELECT c.*, e.progress_percentage as progress, e.status, e.created_at as enrolled_at, e.has_certificate, e.date_completed 
            FROM courses c 
            INNER JOIN enrollments e ON c.id = e.course_id 
            WHERE e.user_id = :user_id 
            ORDER BY e.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * Get user by ID
 */
function getUserById($id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

/**
 * Check if user is enrolled in a course
 */
function isEnrolled($user_id, $course_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = :user_id AND course_id = :course_id");
    $stmt->execute([':user_id' => $user_id, ':course_id' => $course_id]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Check if user has a verified (active) enrollment
 */
function isEnrollmentVerified($user_id, $course_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = :user_id AND course_id = :course_id AND status IN ('active', 'completed')");
    $stmt->execute([':user_id' => $user_id, ':course_id' => $course_id]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Generate a unique registration token
 */
function generateRegistrationToken($course_id = null, $plan_id = null)
{
    global $pdo;
    $token = 'MS-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    
    $stmt = $pdo->prepare("INSERT INTO registration_tokens (token, course_id, plan_id, generated_by) VALUES (:token, :course_id, :plan_id, :admin_id)");
    $stmt->execute([
        ':token' => $token,
        ':course_id' => $course_id,
        ':plan_id' => $plan_id,
        ':admin_id' => $_SESSION['admin_id'] ?? null
    ]);
    
    return $token;
}

/**
 * Validate a registration token
 */
function validateRegistrationToken($token, $course_id = null)
{
    global $pdo;
    $sql = "SELECT * FROM registration_tokens WHERE token = :token AND is_used = 0";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':token' => $token]);
    $token_data = $stmt->fetch();

    if (!$token_data) return false;

    // If token is restricted to a specific course, it must match the current course
    if ($token_data['course_id'] && $course_id && $token_data['course_id'] != $course_id) {
        return false;
    }

    return $token_data;
}

/**
 * Redeem a registration token
 */
function redeemRegistrationToken($token, $user_id, $course_id = null)
{
    global $pdo;
    $token_data = validateRegistrationToken($token, $course_id);
    
    if (!$token_data) return false;
    
    try {
        $pdo->beginTransaction();
        
        // 1. Mark token as used
        $stmt = $pdo->prepare("UPDATE registration_tokens SET is_used = 1, used_by = :user_id WHERE id = :id");
        $stmt->execute([':user_id' => $user_id, ':id' => $token_data['id']]);
        
        // 2. Identify which courses to unlock
        $courses_to_unlock = [];
        
        if ($token_data['plan_id']) {
            // Plan token: Unlock all courses in plan
            $stmt = $pdo->prepare("SELECT course_id FROM plan_courses WHERE plan_id = ?");
            $stmt->execute([$token_data['plan_id']]);
            $courses_to_unlock = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($token_data['course_id']) {
            // Specific course token
            $courses_to_unlock = [$token_data['course_id']];
        } elseif ($course_id) {
            // General token used on a specific course page
            $courses_to_unlock = [$course_id];
        }

        // 3. Process enrollments for all target courses
        foreach ($courses_to_unlock as $cid) {
            // Check if enrollment already exists
            $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
            $stmt->execute([$user_id, $cid]);
            $existing = $stmt->fetch();

            if ($existing) {
                // Update existing to active
                $stmt = $pdo->prepare("UPDATE enrollments SET status = 'active' WHERE id = ?");
                $stmt->execute([$existing['id']]);
            } else {
                // Create new active enrollment
                $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'active')");
                $stmt->execute([$user_id, $cid]);
            }
        }
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}





/**
 * Register a new user
 */
function registerUser($name, $email, $password, $phone = null)
{
    global $pdo;

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetchColumn() > 0) {
        return ['success' => false, 'message' => 'Email already registered'];
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone) VALUES (:name, :email, :password, :phone)");
    $result = $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password' => $hashed_password,
        ':phone' => $phone
    ]);

    if ($result) {
        return ['success' => true, 'user_id' => $pdo->lastInsertId()];
    }

    return ['success' => false, 'message' => 'Registration failed'];
}

/**
 * Enroll a student in a course
 */
function enrollStudent($user_id, $course_id) {
    global $pdo;
    try {
        if (isEnrolled($user_id, $course_id)) {
            return ['success' => false, 'message' => 'Student is already enrolled in this course.'];
        }
        $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$user_id, $course_id]);
        $pdo->prepare("UPDATE courses SET students_count = students_count + 1 WHERE id = ?")->execute([$course_id]);
        return ['success' => true];
    } catch (PDOException $e) { return ['success' => false, 'message' => 'Enrollment failed: ' . $e->getMessage()]; }
}

/**
 * Update student information
 */
function updateStudent($id, $name, $email, $phone = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ? AND is_admin = 0 AND is_instructor = 0");
        $stmt->execute([$name, $email, $phone, $id]);
        return ['success' => true];
    } catch (PDOException $e) { return ['success' => false, 'message' => $e->getMessage()]; }
}

/**
 * Delete a student and all related data
 */
function deleteStudent($id) {
    global $pdo;
    try {
        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM enrollments WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM lesson_progress WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM course_reviews WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM certificates WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$id, $id]);
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$id]);

        $pdo->commit();
        return ['success' => true];
    } catch (PDOException $e) { $pdo->rollBack(); return ['success' => false, 'message' => $e->getMessage()]; }
}

/**
 * Update enrollment status
 */
function updateEnrollmentStatus($user_id, $course_id, $status) {
    global $pdo;
    try {
        $date_completed = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        $progress = ($status === 'completed') ? 100 : null;
        
        $sql = "UPDATE enrollments SET status = ?, date_completed = ?" . ($progress !== null ? ", progress_percentage = ?" : "") . " WHERE user_id = ? AND course_id = ?";
        $params = [$status, $date_completed];
        if ($progress !== null) $params[] = $progress;
        $params[] = $user_id;
        $params[] = $course_id;
        
        $pdo->prepare($sql)->execute($params);
        return ['success' => true];
    } catch (PDOException $e) { return ['success' => false, 'message' => $e->getMessage()]; }
}

/**
 * Delete an enrollment
 */
function deleteEnrollment($user_id, $course_id) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM enrollments WHERE user_id = ? AND course_id = ?")->execute([$user_id, $course_id]);
        $pdo->prepare("UPDATE courses SET students_count = GREATEST(0, students_count - 1) WHERE id = ?")->execute([$course_id]);
        $pdo->commit();
        return ['success' => true];
    } catch (PDOException $e) { $pdo->rollBack(); return ['success' => false, 'message' => $e->getMessage()]; }
}

/**
 * Login user
 */
function loginUser($email, $password)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Update last login
        $update = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $update->execute([':id' => $user['id']]);

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role']; // 'student', 'instructor', or 'admin'

        return ['success' => true, 'user' => $user];
    }

    return ['success' => false, 'message' => 'Invalid email or password'];
}

/**
 * Check if user is logged in
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

/**
 * Get dashboard URL based on user role
 */
function getUserDashboard()
{
    if (!isset($_SESSION['user_role'])) return '/mind/my-courses.php';
    
    switch ($_SESSION['user_role']) {
        case 'admin':
            return '/mind/admin/index.php';
        case 'instructor':
            return '/mind/instructor-dashboard.php';
        default:
            return '/mind/my-courses.php';
    }
}

/**
 * Require login (redirect if not logged in)
 */
function requireLogin($redirect = '/mind/login.php')
{
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit;
    }
}

/**
 * Require admin role (redirect if not admin)
 */
function requireAdmin($redirect = '/mind/admin/login.php')
{
    if (!isset($_SESSION['admin_id'])) {
        header("Location: $redirect");
        exit;
    }
}

/**
 * Require instructor role (redirect if not instructor or admin)
 */
function requireInstructor($redirect = '/mind/login.php')
{
    requireLogin($redirect);
    if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'instructor' && $_SESSION['user_role'] !== 'admin')) {
        header("Location: $redirect");
        exit;
    }
}

// ==================== ADMIN FUNCTIONS ====================

/**
 * Add a new course
 */
function addCourse($data)
{
    global $pdo;

    $sql = "INSERT INTO courses (title, slug, description, long_description, price, duration_hours, level, 
            image_url, video_preview_url, category, status, instructor_id) 
            VALUES (:title, :slug, :description, :long_description, :price, :duration_hours, :level, 
            :image_url, :video_preview_url, :category, :status, :instructor_id)";

    $stmt = $pdo->prepare($sql);
    return $stmt->execute($data);
}

/**
 * Update a course
 */
function updateCourse($id, $data)
{
    global $pdo;

    $sql = "UPDATE courses SET 
            title = :title, 
            slug = :slug, 
            description = :description, 
            long_description = :long_description, 
            price = :price, 
            duration_hours = :duration_hours, 
            level = :level, 
            image_url = :image_url, 
            video_preview_url = :video_preview_url, 
            category = :category, 
            status = :status,
            instructor_id = :instructor_id
            WHERE id = :id";

    $data[':id'] = $id;
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($data);
}

/**
 * Delete (deactivate) a course
 */
function deleteCourse($id)
{
    global $pdo;
    try {
        $pdo->beginTransaction();

        // 1. Remove all lesson progress for this course
        $pdo->prepare(
            "DELETE up FROM lesson_progress up
             INNER JOIN lessons l ON up.lesson_id = l.id
             INNER JOIN modules m ON l.module_id = m.id
             WHERE m.course_id = ?"
        )->execute([$id]);

        // 2. Remove all course reviews
        $pdo->prepare("DELETE FROM course_reviews WHERE course_id = ?")->execute([$id]);

        // 3. Remove all certificates for this course
        $pdo->prepare("DELETE FROM certificates WHERE course_id = ?")->execute([$id]);

        // 4. Remove from plan_courses
        $pdo->prepare("DELETE FROM plan_courses WHERE course_id = ?")->execute([$id]);

        // 5. Remove all lessons (via modules)
        $pdo->prepare(
            "DELETE l FROM lessons l
             INNER JOIN modules m ON l.module_id = m.id
             WHERE m.course_id = ?"
        )->execute([$id]);

        // 6. Remove all modules
        $pdo->prepare("DELETE FROM modules WHERE course_id = ?")->execute([$id]);

        // 7. Remove all enrollments
        $pdo->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$id]);

        // 8. Delete the course itself
        $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[deleteCourse] Failed for id=' . $id . ': ' . $e->getMessage());
        return false;
    }
}

/**
 * Get all students
 */
function getAllStudents()
{
    global $pdo;
    $sql = "SELECT u.*, 
            COUNT(e.id) as courses_enrolled 
            FROM users u 
            LEFT JOIN enrollments e ON u.id = e.user_id 
            WHERE u.role = 'student' 
            GROUP BY u.id 
            ORDER BY u.created_at DESC";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * Get all instructors
 */
function getAllInstructors()
{
    global $pdo;
    $sql = "SELECT u.*, 
            (SELECT COUNT(*) FROM courses c WHERE c.instructor_id = u.id) as assigned_courses 
            FROM users u 
            WHERE u.role IN ('instructor', 'admin')
            ORDER BY u.created_at DESC";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * Update instructor information
 */
function updateInstructor($id, $name, $email, $phone = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ? AND role IN ('instructor', 'admin')");
        $stmt->execute([$name, $email, $phone, $id]);
        return ['success' => true];
    } catch (PDOException $e) { return ['success' => false, 'message' => $e->getMessage()]; }
}

/**
 * Delete an instructor safely
 */
function deleteInstructor($id) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // 1. Get all courses by this instructor
        $stmt = $pdo->prepare("SELECT id FROM courses WHERE instructor_id = ?");
        $stmt->execute([$id]);
        $course_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // 2. Cascade delete all courses by this instructor
        foreach ($course_ids as $course_id) {
            deleteCourse($course_id);
        }
        
        // 3. Delete any messages from/to this instructor
        $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$id, $id]);
        
        // 4. Delete broadcasts by this instructor
        $pdo->prepare("DELETE FROM broadcasts WHERE instructor_id = ?")->execute([$id]);
        
        // 5. Delete the user
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role IN ('instructor', 'admin')")->execute([$id]);
        
        $pdo->commit();
        return ['success' => true];
    } catch (PDOException $e) { 
        if ($pdo->inTransaction()) $pdo->rollBack(); 
        return ['success' => false, 'message' => $e->getMessage()]; 
    }
}

/**
 * Get all enrollments with filters
 */
function getAllEnrollments($filters = [])
{
    global $pdo;

    $sql = "SELECT e.*, u.name as student_name, u.email, c.title as course_title 
            FROM enrollments e 
            INNER JOIN users u ON e.user_id = u.id 
            INNER JOIN courses c ON e.course_id = c.id 
            WHERE 1=1";

    $params = [];

    if (!empty($filters['course_id'])) {
        $sql .= " AND e.course_id = :course_id";
        $params[':course_id'] = $filters['course_id'];
    }

    if (!empty($filters['status'])) {
        $sql .= " AND e.status = :status";
        $params[':status'] = $filters['status'];
    }

    $sql .= " ORDER BY e.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ==================== UTILITY FUNCTIONS ====================

/**
 * Sanitize input data
 */
function sanitize($data)
{
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format price in AED
 */
function formatPrice($price)
{
    return 'AED ' . number_format($price, 2);
}

/**
 * Format date
 */
function formatDate($date)
{
    return date('M d, Y', strtotime($date));
}

/**
 * Calculate course progress (placeholder - would be based on completed lessons)
 */
function calculateProgress($user_id, $course_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT progress_percentage FROM enrollments WHERE user_id = :user_id AND course_id = :course_id");
    $stmt->execute([':user_id' => $user_id, ':course_id' => $course_id]);
    $result = $stmt->fetch();
    return $result ? (int)$result['progress_percentage'] : 0;
}

/**
 * Get dashboard statistics
 */
function getStats()
{
    global $pdo;

    $stats = [];

    // Total courses
    $stmt = $pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'published'");
    $stats['total_courses'] = $stmt->fetchColumn();

    // Total students
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 0 AND is_instructor = 0");
    $stats['total_students'] = $stmt->fetchColumn();

    // Total enrollments
    $stmt = $pdo->query("SELECT COUNT(*) FROM enrollments");
    $stats['total_enrollments'] = $stmt->fetchColumn();

    // Total revenue
    $stmt = $pdo->query("SELECT SUM(c.price) FROM enrollments e INNER JOIN courses c ON e.course_id = c.id");
    $stats['total_revenue'] = $stmt->fetchColumn() ?? 0;

    // Average rating
    $stmt = $pdo->query("SELECT AVG(rating) FROM courses WHERE status = 'published'");
    $stats['avg_rating'] = round($stmt->fetchColumn(), 1);

    return $stats;
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token input field
 */
function getCsrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

/**
 * Display star rating
 */
function displayStars($rating)
{
    $stars = '';
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;

    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $fullStars) {
            $stars .= '<i class="fas fa-star text-warning"></i>';
        } elseif ($i == $fullStars + 1 && $halfStar) {
            $stars .= '<i class="fas fa-star-half-alt text-warning"></i>';
        } else {
            $stars .= '<i class="far fa-star text-warning"></i>';
        }
    }

    return $stars;
}

/**
 * Get unique categories
 */
function getCategories()
{
    global $pdo;
    $stmt = $pdo->query("SELECT DISTINCT category FROM courses WHERE status = 'published' ORDER BY category");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ==================== MESSAGING FUNCTIONS ====================

/**
 * Send a message
 */
function sendMessage($sender_id, $receiver_id, $message, $subject = null, $course_id = null)
{
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, course_id, subject, message) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$sender_id, $receiver_id, $course_id, $subject, $message]);
}

/**
 * Get messages for a user (Inbox/Sent)
 */
function getMessages($user_id, $folder = 'inbox')
{
    global $pdo;
    if ($folder === 'sent') {
        $sql = "SELECT m.*, u.name as receiver_name, c.title as course_title 
                FROM messages m 
                LEFT JOIN users u ON m.receiver_id = u.id 
                LEFT JOIN courses c ON m.course_id = c.id 
                WHERE m.sender_id = ? 
                ORDER BY m.created_at DESC";
    } else {
        $sql = "SELECT m.*, u.name as sender_name, c.title as course_title 
                FROM messages m 
                LEFT JOIN users u ON m.sender_id = u.id 
                LEFT JOIN courses c ON m.course_id = c.id 
                WHERE m.receiver_id = ? 
                ORDER BY m.created_at DESC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

/**
 * Get a specific message and mark as read
 */
function getMessage($message_id, $user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT m.*, s.name as sender_name, r.name as receiver_name, c.title as course_title 
                          FROM messages m 
                          LEFT JOIN users s ON m.sender_id = s.id 
                          LEFT JOIN users r ON m.receiver_id = r.id 
                          LEFT JOIN courses c ON m.course_id = c.id 
                          WHERE m.id = ? AND (m.receiver_id = ? OR m.sender_id = ?)");
    $stmt->execute([$message_id, $user_id, $user_id]);
    $message = $stmt->fetch();
    
    if ($message && $message['receiver_id'] == $user_id && !$message['is_read']) {
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?")->execute([$message_id]);
    }
    
    return $message;
}

/**
 * Get unread message count
 */
function getUnreadMessageCount($user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

/**
 * Get conversation between two users
 */
function getConversation($user1_id, $user2_id, $course_id = null)
{
    global $pdo;
    $sql = "SELECT m.*, u.name as sender_name 
            FROM messages m 
            JOIN users u ON m.sender_id = u.id 
            WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))";
    
    $params = [$user1_id, $user2_id, $user2_id, $user1_id];
    
    if ($course_id) {
        $sql .= " AND m.course_id = ?";
        $params[] = $course_id;
    }
    
    $sql .= " ORDER BY m.created_at ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Send a broadcast message
 */
function sendBroadcast($sender_id, $message, $subject, $course_id = null)
{
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO broadcasts (sender_id, course_id, subject, message) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$sender_id, $course_id, $subject, $message]);
}

/**
 * Get broadcasts for a user (System-wide + Enrolled courses)
 */
function getBroadcastsForUser($user_id)
{
    global $pdo;
    $sql = "SELECT b.*, u.name as sender_name, c.title as course_title,
                   (SELECT 1 FROM broadcast_reads br WHERE br.broadcast_id = b.id AND br.user_id = ?) as is_read
            FROM broadcasts b
            LEFT JOIN users u ON b.sender_id = u.id
            LEFT JOIN courses c ON b.course_id = c.id
            WHERE b.course_id IS NULL 
               OR b.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ? AND status IN ('active', 'completed'))
            ORDER BY b.created_at DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $user_id]);
    return $stmt->fetchAll();
}

/**
 * Mark a broadcast as read
 */
function markBroadcastRead($broadcast_id, $user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("INSERT IGNORE INTO broadcast_reads (broadcast_id, user_id) VALUES (?, ?)");
    return $stmt->execute([$broadcast_id, $user_id]);
}

/**
 * Get total unread count (Messages + Broadcasts)
 */
function getTotalUnreadCount($user_id)
{
    global $pdo;
    $msg_count = getUnreadMessageCount($user_id);
    
    $broadcast_sql = "SELECT COUNT(*) FROM broadcasts b
                     WHERE (b.course_id IS NULL OR b.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ? AND status IN ('active', 'completed')))
                     AND b.id NOT IN (SELECT broadcast_id FROM broadcast_reads WHERE user_id = ?)";
    
    $stmt = $pdo->prepare($broadcast_sql);
    $stmt->execute([$user_id, $user_id]);
    $broadcast_count = $stmt->fetchColumn();
    
    return (int)$msg_count + (int)$broadcast_count;
}
