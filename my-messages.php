<?php
/**
 * Student Messages - MindSpark Academy
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$user_id = $_SESSION['user_id'];
$message_id = isset($_GET['id']) ? intval($_GET['id']) : null;
$folder = isset($_GET['folder']) ? $_GET['folder'] : 'inbox';

$success = '';
$error = '';

// Handle Reply Sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $msg_text = trim($_POST['message'] ?? '');
        $receiver_id = intval($_POST['receiver_id']);
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : null;
        $subject = trim($_POST['subject'] ?? 'Re: Message');
        
        if (empty($msg_text)) {
            $error = 'Message cannot be empty.';
        } else {
            if (sendMessage($user_id, $receiver_id, $msg_text, $subject, $course_id)) {
                $success = 'Your message has been sent!';
            } else {
                $error = 'Failed to send message.';
            }
        }
    }
}

// Get messages or broadcasts
if ($folder == 'broadcast') {
    $messages = getBroadcastsForUser($user_id);
} else {
    $messages = getMessages($user_id, $folder);
}

// Get specific content if selected
$current_msg = null;
if ($message_id) {
    if ($folder == 'broadcast') {
        $stmt = $pdo->prepare("SELECT b.*, u.name as sender_name, c.title as course_title FROM broadcasts b 
                              LEFT JOIN users u ON b.sender_id = u.id 
                              LEFT JOIN courses c ON b.course_id = c.id 
                              WHERE b.id = ?");
        $stmt->execute([$message_id]);
        $current_msg = $stmt->fetch();
        if ($current_msg) {
            markBroadcastRead($message_id, $user_id);
        }
    } else {
        $current_msg = getMessage($message_id, $user_id);
    }
}

$page_title = 'My Messages - MindSpark Academy';
include 'includes/header.php';
?>

<div class="container py-5 mt-5">
    <div class="row align-items-center mb-5">
        <div class="col-lg-6">
            <h1 class="display-6 fw-bold mb-1">My Messages</h1>
            <p class="text-muted mb-0">Communicating with your instructors.</p>
        </div>
        <div class="col-lg-6 text-lg-end mt-4 mt-lg-0">
            <div class="btn-group shadow-sm rounded-pill overflow-hidden">
                <a href="?folder=inbox" class="btn btn-<?php echo $folder == 'inbox' ? 'primary' : 'light'; ?> px-4">Inbox</a>
                <a href="?folder=sent" class="btn btn-<?php echo $folder == 'sent' ? 'primary' : 'light'; ?> px-4">Sent</a>
                <a href="?folder=broadcast" class="btn btn-<?php echo $folder == 'broadcast' ? 'primary' : 'light'; ?> px-4">Broadcasts</a>
            </div>
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success border-0 shadow-sm mb-4"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div><?php endif; ?>

    <div class="card border-0 shadow rounded-4 overflow-hidden mb-5">
        <div class="row g-0">
            <!-- Sidebar: Message List -->
            <div class="col-lg-4 border-end" style="max-height: 600px; overflow-y: auto;">
                <div class="list-group list-group-flush">
                    <?php if (empty($messages)): ?>
                        <div class="p-5 text-center text-muted">
                            <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                            <p class="mb-0">No messages found in <?php echo $folder; ?>.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <a href="?id=<?php echo $m['id']; ?>&folder=<?php echo $folder; ?>" 
                               class="list-group-item list-group-item-action p-4 border-0 border-bottom <?php echo ($message_id == $m['id']) ? 'bg-primary bg-opacity-10' : ''; ?> <?php echo (!$m['is_read'] && $folder == 'inbox') ? 'fw-bold border-start border-primary border-4' : ''; ?>">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="small text-muted fw-bold text-uppercase" style="letter-spacing: 0.5px;">
                                        <?php echo htmlspecialchars($folder == 'inbox' ? $m['sender_name'] : $m['receiver_name']); ?>
                                    </span>
                                    <span class="text-muted small"><?php echo date('M d', strtotime($m['created_at'])); ?></span>
                                </div>
                                <h6 class="mb-1 fw-bold text-dark text-truncate"><?php echo htmlspecialchars($m['subject'] ?: '(No Subject)'); ?></h6>
                                <p class="text-muted small mb-0 text-truncate"><?php echo htmlspecialchars(substr($m['message'], 0, 80)); ?>...</p>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Content: Message View -->
            <div class="col-lg-8 bg-light bg-opacity-25" style="min-height: 500px;">
                <?php if ($current_msg): ?>
                    <div class="p-4 p-lg-5">
                        <div class="mb-4">
                            <h3 class="fw-bold mb-2"><?php echo htmlspecialchars($current_msg['subject'] ?: '(No Subject)'); ?></h3>
                            <div class="d-flex align-items-center gap-3 text-muted small">
                                <span class="d-flex align-items-center gap-1">
                                    <i class="fas fa-user-circle"></i> 
                                    <strong><?php echo htmlspecialchars($current_msg['sender_name']); ?></strong>
                                </span>
                                <span>&bull;</span>
                                <span class="d-flex align-items-center gap-1">
                                    <i class="far fa-clock"></i>
                                    <?php echo date('M d, Y H:i', strtotime($current_msg['created_at'])); ?>
                                </span>
                            </div>
                            <?php if ($current_msg['course_title']): ?>
                                <div class="mt-3">
                                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2">
                                        <i class="fas fa-book-open me-1"></i> <?php echo htmlspecialchars($current_msg['course_title']); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-5 bg-white">
                            <div style="white-space: pre-wrap; line-height: 1.6;"><?php echo htmlspecialchars($current_msg['message']); ?></div>
                        </div>

                        <!-- Reply Box -->
                        <?php if ($folder == 'inbox'): ?>
                        <div class="mt-5 border-top pt-5">
                            <h5 class="fw-bold mb-4"><i class="fas fa-reply me-2 text-primary"></i>Reply to Instructor</h5>
                            <form method="POST">
                                <?php echo getCsrfField(); ?>
                                <input type="hidden" name="send_reply" value="1">
                                <input type="hidden" name="receiver_id" value="<?php echo $current_msg['sender_id']; ?>">
                                <input type="hidden" name="course_id" value="<?php echo $current_msg['course_id']; ?>">
                                <input type="hidden" name="subject" value="Re: <?php echo htmlspecialchars($current_msg['subject']); ?>">
                                
                                <div class="mb-4">
                                    <textarea name="message" class="form-control border-0 shadow-sm p-4" rows="6" placeholder="Type your reply here..." required></textarea>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow">
                                        <i class="fas fa-paper-plane me-2"></i>Send Message
                                    </button>
                                </div>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center p-5">
                        <div class="bg-white rounded-circle shadow-sm d-flex align-items-center justify-content-center mb-4" style="width: 120px; height: 120px;">
                            <i class="fas fa-comment-dots fa-4x text-primary opacity-25"></i>
                        </div>
                        <h4 class="fw-bold">Select a message</h4>
                        <p class="text-muted" style="max-width: 300px;">Click on a message from the list to view the conversation and reply to your instructor.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
