<?php
/**
 * Admin Messaging Center - MindSpark Academy
 */

require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin login
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

// Get the Admin's "User" identity for messaging
$stmt = $pdo->query("SELECT id FROM users WHERE is_admin = 1 LIMIT 1");
$admin_user = $stmt->fetch();
$user_id = $admin_user ? $admin_user['id'] : 1; // Fallback to 1

$message_id = isset($_GET['id']) ? intval($_GET['id']) : null;
$folder = isset($_GET['folder']) ? $_GET['folder'] : 'inbox';
$target_student_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
$target_course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : null;

$success = '';
$error = '';

// Handle New Message / Reply Sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $msg_text = trim($_POST['message'] ?? '');
    $receiver_id = intval($_POST['receiver_id']);
    $course_id = isset($_POST['course_id']) && !empty($_POST['course_id']) ? intval($_POST['course_id']) : null;
    $subject = trim($_POST['subject'] ?? 'Message from Admin');
    
    if (empty($msg_text)) {
        $error = 'Message cannot be empty.';
    } else {
        if (sendMessage($user_id, $receiver_id, $msg_text, $subject, $course_id)) {
            $success = 'Your message has been sent!';
            // If it was a new thread from the student list, stay on that conversation if possible
            // But getMessages will fetch it anyway.
        } else {
            $error = 'Failed to send message.';
        }
    }
}

// Get messages for the sidebar
$messages = getMessages($user_id, $folder);

// Get specific message if selected
$current_msg = null;
if ($message_id) {
    $current_msg = getMessage($message_id, $user_id);
} elseif ($target_student_id) {
    // Starting a new thread or finding existing
    $student_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $student_stmt->execute([$target_student_id]);
    $student = $student_stmt->fetch();
    
    if ($student) {
        $current_msg = [
            'is_new_thread' => true,
            'receiver_id' => $target_student_id,
            'receiver_name' => $student['name'],
            'course_id' => $target_course_id,
            'subject' => $target_course_id ? 'Course Inquiry' : 'Account Notification'
        ];
        
        // Try to find if there's already a course title
        if ($target_course_id) {
            $c_stmt = $pdo->prepare("SELECT title FROM courses WHERE id = ?");
            $c_stmt->execute([$target_course_id]);
            $course = $c_stmt->fetch();
            $current_msg['course_title'] = $course ? $course['title'] : null;
        }
    }
}

$page_title = 'Messaging Center - Admin Panel';
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Messaging Center</h2>
            <p class="text-muted mb-0 small">Communicate directly with students and resolve queries.</p>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success border-0 shadow-sm mb-4"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="row g-0">
            <!-- Sidebar: Message List -->
            <div class="col-md-4 border-end" style="min-height: 600px; max-height: 800px; overflow-y: auto;">
                <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Conversations</h6>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-white border shadow-sm dropdown-toggle" data-bs-toggle="dropdown">
                            <?php echo ucfirst($folder); ?>
                        </button>
                        <ul class="dropdown-menu shadow-sm border-0">
                            <li><a class="dropdown-item" href="?folder=inbox">Inbox</a></li>
                            <li><a class="dropdown-item" href="?folder=sent">Sent</a></li>
                        </ul>
                    </div>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($messages)): ?>
                        <div class="p-5 text-center text-muted small">
                            No messages found in <?php echo $folder; ?>.
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <a href="?id=<?php echo $m['id']; ?>&folder=<?php echo $folder; ?>" 
                               class="list-group-item list-group-item-action p-3 border-0 border-bottom <?php echo ($message_id == $m['id']) ? 'bg-primary bg-opacity-10' : ''; ?> <?php echo (!$m['is_read'] && $folder == 'inbox') ? 'fw-bold border-start border-primary border-4' : ''; ?>">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small text-truncate" style="max-width: 150px;">
                                        <?php echo htmlspecialchars($folder == 'inbox' ? $m['sender_name'] : $m['receiver_name']); ?>
                                    </span>
                                    <span class="text-muted small" style="font-size: 0.7rem;"><?php echo date('M d', strtotime($m['created_at'])); ?></span>
                                </div>
                                <div class="small fw-bold text-dark text-truncate"><?php echo htmlspecialchars($m['subject'] ?: '(No Subject)'); ?></div>
                                <div class="small text-muted text-truncate"><?php echo htmlspecialchars(substr($m['message'], 0, 60)); ?>...</div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Main: Message View -->
            <div class="col-md-8 d-flex flex-column" style="height: 800px;">
                <?php if ($current_msg): ?>
                    <div class="p-4 border-bottom bg-white sticky-top">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($current_msg['subject'] ?: '(No Subject)'); ?></h5>
                                <div class="d-flex align-items-center gap-2 small text-muted">
                                    <?php if (isset($current_msg['is_new_thread'])): ?>
                                        <span>To: <strong><?php echo htmlspecialchars($current_msg['receiver_name']); ?></strong></span>
                                        <span class="badge bg-warning text-dark ms-2">New Conversation</span>
                                    <?php else: ?>
                                        <span>From: <strong><?php echo htmlspecialchars($current_msg['sender_name']); ?></strong></span>
                                        <span>&bull;</span>
                                        <span><?php echo date('M d, Y H:i', strtotime($current_msg['created_at'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (isset($current_msg['course_title'])): ?>
                                <span class="badge bg-info bg-opacity-10 text-info px-3 py-2 rounded-pill">
                                    <i class="fas fa-book me-1"></i> <?php echo htmlspecialchars($current_msg['course_title']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="p-4 flex-grow-1 overflow-auto bg-light bg-opacity-50">
                        <?php if (!isset($current_msg['is_new_thread'])): ?>
                            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                    <span class="fw-bold text-primary">Message Content</span>
                                    <span class="text-muted small"><?php echo formatDate($current_msg['created_at']); ?></span>
                                </div>
                                <p class="mb-0" style="white-space: pre-wrap; font-size: 0.95rem; line-height: 1.6;"><?php echo htmlspecialchars($current_msg['message']); ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Compose/Reply Form -->
                        <div class="<?php echo isset($current_msg['is_new_thread']) ? '' : 'mt-4 pt-4 border-top'; ?>">
                            <h6 class="fw-bold mb-3">
                                <i class="fas <?php echo isset($current_msg['is_new_thread']) ? 'fa-pen' : 'fa-reply'; ?> me-2 text-primary"></i>
                                <?php echo isset($current_msg['is_new_thread']) ? 'Compose Message' : 'Send Reply'; ?>
                            </h6>
                            <form method="POST" class="bg-white p-4 rounded-4 shadow-sm">
                                <input type="hidden" name="send_message" value="1">
                                <input type="hidden" name="receiver_id" value="<?php echo isset($current_msg['is_new_thread']) ? $current_msg['receiver_id'] : $current_msg['sender_id']; ?>">
                                <input type="hidden" name="course_id" value="<?php echo $current_msg['course_id']; ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Subject</label>
                                    <input type="text" name="subject" class="form-control border-light shadow-none bg-light" 
                                           value="<?php echo isset($current_msg['is_new_thread']) ? $current_msg['subject'] : 'Re: ' . $current_msg['subject']; ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Message</label>
                                    <textarea name="message" class="form-control border-light shadow-none bg-light" rows="8" placeholder="Type your message here..." required></textarea>
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm">
                                        <i class="fas fa-paper-plane me-2"></i> Send Message
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="h-100 d-flex flex-column align-items-center justify-content-center text-muted p-5">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-4" style="width: 120px; height: 120px;">
                            <i class="fas fa-comments fa-4x opacity-25"></i>
                        </div>
                        <h4 class="fw-bold text-dark">Select a conversation</h4>
                        <p class="text-center" style="max-width: 300px;">Choose a message from the list to view its contents and reply, or message a student directly from the student list.</p>
                        <div class="mt-3">
                            <a href="students.php" class="btn btn-outline-primary btn-sm rounded-pill px-4">Go to Students <i class="fas fa-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
