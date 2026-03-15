<?php
/**
 * Instructor Messaging Center - MindSpark Academy
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require instructor login
requireInstructor();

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
        $parent_msg_id = intval($_POST['parent_id']);
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : null;
        $subject = trim($_POST['subject'] ?? 'Re: Message');
        
        if (empty($msg_text)) {
            $error = 'Message cannot be empty.';
        } else {
            if (sendMessage($user_id, $receiver_id, $msg_text, $subject, $course_id)) {
                $success = 'Your reply has been sent!';
            } else {
                $error = 'Failed to send reply.';
            }
        }
    }
}

// Handle Instructor Broadcast
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_broadcast'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $msg_text = trim($_POST['message'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $course_id = intval($_POST['course_id']);
        
        if (empty($msg_text) || empty($subject) || !$course_id) {
            $error = 'All fields are required for a broadcast.';
        } else {
            if (sendBroadcast($user_id, $msg_text, $subject, $course_id)) {
                $success = 'Your broadcast has been sent to all students in the course!';
            } else {
                $error = 'Failed to send broadcast.';
            }
        }
    }
}

// Get messages for the sidebar
$messages = getMessages($user_id, $folder);

// Get specific message if selected
$current_msg = null;
if ($message_id) {
    $current_msg = getMessage($message_id, $user_id);
}

$page_title = 'Messaging Center - Instructor Portal';
include 'includes/header.php';
?>

<div class="bg-dark text-white py-4 mb-4" style="background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);">
    <div class="container">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center border border-white border-opacity-25" style="width: 48px; height: 48px; backdrop-filter: blur(10px);">
                <i class="fas fa-comments fs-4 text-white"></i>
            </div>
            <div>
                <h3 class="fw-bold mb-1">Messaging Center</h3>
                <p class="text-white-50 small mb-0">Communicate with your students and answer their queries.</p>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar Navigation -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="sticky-top" style="top: 100px;">
                <?php include 'includes/instructor-sidebar.php'; ?>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <?php if ($success): ?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
            <i class="fas fa-check-circle fs-4 me-3"></i>
            <div><?php echo $success; ?></div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
            <i class="fas fa-exclamation-circle fs-4 me-3"></i>
            <div><?php echo $error; ?></div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
        <div class="row g-0" style="min-height: 700px; height: 75vh;">
            
            <!-- Left Sidebar Navigation -->
            <div class="col-md-3 border-end bg-light d-flex flex-column">
                <div class="p-4 border-bottom bg-white d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 text-dark">Folders</h5>
                    <span class="badge bg-primary rounded-pill"><?php echo count($messages); ?></span>
                </div>
                
                <div class="p-3 flex-grow-1">
                    <div class="nav flex-column nav-pills gap-2" role="tablist" aria-orientation="vertical">
                        <a href="?folder=inbox" class="nav-link text-start text-dark fw-semibold <?php echo $folder == 'inbox' ? 'active bg-primary text-white shadow-sm' : ''; ?> p-3 rounded-3">
                            <i class="fas fa-inbox fa-fw me-2 <?php echo $folder == 'inbox' ? 'text-white' : 'text-primary'; ?>"></i> Inbox
                        </a>
                        <a href="?folder=sent" class="nav-link text-start text-dark fw-semibold <?php echo $folder == 'sent' ? 'active bg-primary text-white shadow-sm' : ''; ?> p-3 rounded-3">
                            <i class="fas fa-paper-plane fa-fw me-2 <?php echo $folder == 'sent' ? 'text-white' : 'text-success'; ?>"></i> Sent Messages
                        </a>
                        <div class="my-2 border-top"></div>
                        <a href="?folder=broadcast" class="nav-link text-start text-dark fw-semibold <?php echo $folder == 'broadcast' ? 'active bg-warning text-dark shadow-sm' : ''; ?> p-3 rounded-3">
                            <i class="fas fa-bullhorn fa-fw me-2 <?php echo $folder == 'broadcast' ? 'text-dark' : 'text-warning'; ?>"></i> Course Broadcast
                        </a>
                    </div>
                </div>
            </div>

            <!-- Middle Message List -->
            <?php if ($folder !== 'broadcast'): ?>
            <div class="col-md-4 border-end bg-white d-flex flex-column h-100">
                <div class="p-4 border-bottom sticky-top bg-white z-1">
                    <h5 class="fw-bold mb-0 text-dark"><?php echo $folder == 'inbox' ? 'Recent Messages' : 'Sent Messages'; ?></h5>
                </div>
                
                <div class="list-group list-group-flush flex-grow-1 overflow-auto custom-scrollbar">
                    <?php if (empty($messages)): ?>
                        <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted p-4">
                            <div class="bg-light rounded-circle p-4 mb-3">
                                <i class="fas fa-inbox fa-3x opacity-25"></i>
                            </div>
                            <h6 class="fw-bold text-dark">Empty <?php echo ucfirst($folder); ?></h6>
                            <p class="small text-center mb-0">You don't have any messages here yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <a href="?id=<?php echo $m['id']; ?>&folder=<?php echo $folder; ?>" 
                               class="list-group-item list-group-item-action p-4 border-bottom border-0 text-decoration-none message-item
                               <?php echo ($message_id == $m['id']) ? 'bg-primary bg-opacity-10 border-start border-primary border-4' : ''; ?> 
                               <?php echo (!$m['is_read'] && $folder == 'inbox' && $message_id != $m['id']) ? 'fw-bold bg-light' : ''; ?>">
                                
                                <div class="d-flex align-items-center mb-2">
                                    <div class="avatar-circle bg-gradient-primary text-white fw-bold me-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 50%; font-size: 1.1rem;">
                                        <?php 
                                        $display_name = $folder == 'inbox' ? $m['sender_name'] : $m['receiver_name'];
                                        echo strtoupper(substr($display_name, 0, 1)); 
                                        ?>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex justify-content-between align-items-baseline w-100">
                                            <h6 class="mb-0 text-truncate fw-bold text-dark" style="max-width: 130px;"><?php echo htmlspecialchars($display_name); ?></h6>
                                            <span class="small text-muted" style="font-size: 0.75rem;"><?php echo date('M d', strtotime($m['created_at'])); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="ps-5 ms-2">
                                    <div class="small fw-semibold text-dark text-truncate mb-1"><?php echo htmlspecialchars($m['subject'] ?: '(No Subject)'); ?></div>
                                    <p class="mb-0 small text-muted text-truncate" style="opacity: 0.8;"><?php echo htmlspecialchars($m['message']); ?></p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Detail Pane -->
            <div class="col-md-5 d-flex flex-column bg-light h-100 position-relative">
                <?php if ($current_msg): ?>
                    <!-- Message Header -->
                    <div class="p-4 border-bottom bg-white d-flex flex-column flex-shrink-0 shadow-sm z-1">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-bold text-dark mb-0 fs-5"><?php echo htmlspecialchars($current_msg['subject'] ?: '(No Subject)'); ?></h5>
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill"><i class="far fa-clock me-1 text-muted"></i> <?php echo date('M d, Y h:i A', strtotime($current_msg['created_at'])); ?></span>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle bg-secondary text-white fw-bold me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; border-radius: 50%; font-size: 1.2rem;">
                                <?php echo strtoupper(substr($current_msg['sender_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($current_msg['sender_name']); ?></div>
                                <div class="text-muted small">
                                    <?php if ($current_msg['course_title']): ?>
                                        <span class="text-primary fw-semibold"><i class="fas fa-book-open me-1"></i> <?php echo htmlspecialchars($current_msg['course_title']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Message Body -->
                    <div class="p-4 flex-grow-1 overflow-auto custom-scrollbar" style="background-color: #f8fafc;">
                        <!-- Reading pane bubble -->
                        <div class="d-flex mb-4">
                            <div class="card border-0 shadow-sm rounded-4 rounded-top-0 w-100 bg-white">
                                <div class="card-body p-4 text-dark" style="line-height: 1.7; font-size: 0.95rem; white-space: pre-wrap;"><?php echo htmlspecialchars($current_msg['message']); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Reply Area (Only for inbox) -->
                    <?php if ($folder == 'inbox'): ?>
                    <div class="p-4 bg-white border-top shadow-lg z-1">
                        <form method="POST">
                            <?php echo getCsrfField(); ?>
                            <input type="hidden" name="send_reply" value="1">
                            <input type="hidden" name="receiver_id" value="<?php echo $current_msg['sender_id']; ?>">
                            <input type="hidden" name="parent_id" value="<?php echo $current_msg['id']; ?>">
                            <input type="hidden" name="course_id" value="<?php echo $current_msg['course_id']; ?>">
                            <input type="hidden" name="subject" value="Re: <?php echo htmlspecialchars($current_msg['subject']); ?>">
                            
                             <div class="input-group">
                                <textarea name="message" class="form-control border-1 border-primary border-opacity-25 rounded-start-4 py-3 px-4 resize-none" rows="2" placeholder="Type your reply to <?php echo htmlspecialchars($current_msg['sender_name']); ?>..." required style="box-shadow: none;"></textarea>
                                <button type="submit" class="btn btn-primary px-4 fw-bold rounded-end-4">
                                    <i class="fas fa-paper-plane me-2"></i>Send
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Empty State for Detail Pane -->
                    <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted p-5 bg-white">
                        <img src="assets/img/illustrations/chat.svg" onerror="this.src=''" alt="" class="opacity-25 mb-4" style="max-width: 150px; display:none;"> <!-- Placeholder graphic -->
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-4 border" style="width: 120px; height: 120px;">
                            <i class="fas fa-comment-dots fa-4x text-muted opacity-50"></i>
                        </div>
                        <h4 class="fw-bold text-dark">Select a Conversation</h4>
                        <p class="text-center">Choose a message from the list to view its completely details or write a reply.</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php else: ?>
            <!-- Broadcast Full Form Pane -->
            <div class="col-md-9 bg-white p-0 h-100 d-flex flex-column">
                <div class="p-4 border-bottom bg-warning bg-opacity-10 d-flex align-items-center">
                    <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 50px; height: 50px;">
                        <i class="fas fa-bullhorn fs-4"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">Course Broadcast Panel</h4>
                        <p class="text-muted mb-0 small">Send important announcements to all enrolled students at once.</p>
                    </div>
                </div>
                
                <div class="p-5 flex-grow-1 overflow-auto custom-scrollbar bg-light bg-opacity-50">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden max-w-700 mx-auto bg-white">
                        <div class="card-body p-5">
                            <form method="POST">
                                <?php echo getCsrfField(); ?>
                                <input type="hidden" name="send_broadcast" value="1">
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark">Target Course <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                        <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-book"></i></span>
                                        <select name="course_id" class="form-select border-start-0 ps-0" style="box-shadow: none;" required>
                                            <option value="">-- Select the course to broadcast to --</option>
                                            <?php 
                                            $my_courses = $pdo->prepare("SELECT id, title FROM courses WHERE instructor_id = ?");
                                            $my_courses->execute([$user_id]);
                                            while($c = $my_courses->fetch()):
                                            ?>
                                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="form-text mt-2"><i class="fas fa-info-circle me-1"></i> The message will be securely delivered to the inboxes of all active students in this course.</div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-dark">Announcement Subject <span class="text-danger">*</span></label>
                                    <input type="text" name="subject" class="form-control form-control-lg border shadow-sm rounded-3" placeholder="e.g. Schedule Update, New Assignment Uploaded..." required>
                                </div>
                                
                                <div class="mb-5">
                                    <label class="form-label fw-bold text-dark">Broadcast Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control border shadow-sm rounded-3 p-3" rows="8" placeholder="Type your detailed announcement here. Students will see this in their inbox..." required></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-warning btn-lg fw-bold rounded-pill shadow py-3">
                                        <i class="fas fa-paper-plane me-2"></i> Deliver Broadcast Now
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
