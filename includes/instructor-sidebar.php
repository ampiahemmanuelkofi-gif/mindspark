<?php
/**
 * Instructor Portal Sidebar Component
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden sticky-top" style="top: 100px;">
    <div class="card-body p-0">
        <div class="p-4 bg-success bg-opacity-10 border-bottom border-success border-opacity-10">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 48px; height: 48px; font-size: 1.2rem;">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h6>
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.6rem; letter-spacing: 0.5px;">Instructor Portal</small>
                </div>
            </div>
        </div>
        
        <div class="list-group list-group-flush py-2">
            <a href="instructor-dashboard.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'instructor-dashboard.php') ? 'active bg-success text-white' : 'text-muted'; ?>">
                <i class="fas fa-th-large <?php echo ($current_page == 'instructor-dashboard.php') ? '' : 'text-success'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Dashboard</span>
            </a>
            
            <a href="instructor-courses.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'instructor-courses.php') ? 'active bg-success text-white' : 'text-muted'; ?>">
                <i class="fas fa-book <?php echo ($current_page == 'instructor-courses.php') ? '' : 'text-success'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">My Courses</span>
            </a>
            
            <a href="instructor-students.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'instructor-students.php') ? 'active bg-success text-white' : 'text-muted'; ?>">
                <i class="fas fa-users <?php echo ($current_page == 'instructor-students.php') ? '' : 'text-success'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">My Students</span>
            </a>

            <a href="instructor-messages.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'instructor-messages.php') ? 'active bg-success text-white' : 'text-muted'; ?>">
                <i class="fas fa-comment-dots <?php echo ($current_page == 'instructor-messages.php') ? '' : 'text-success'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Messages</span>
                <?php 
                $unread_count = getUnreadMessageCount($_SESSION['user_id']);
                if ($unread_count > 0): 
                ?>
                    <span class="badge bg-danger rounded-pill ms-auto"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="instructor-profile.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'instructor-profile.php') ? 'active bg-success text-white' : 'text-muted'; ?>">
                <i class="fas fa-user-tie <?php echo ($current_page == 'instructor-profile.php') ? '' : 'text-success'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Profile Settings</span>
            </a>
        </div>
        
        <div class="p-4 mt-2 border-top">

            <a href="logout.php" class="btn btn-outline-danger w-100 rounded-3 d-flex align-items-center justify-content-center gap-2">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</div>

<style>
    .list-group-item-action.active {
        box-shadow: 0 4px 12px rgba(25, 135, 84, 0.2);
    }
    .list-group-item-action:not(.active):hover {
        background-color: rgba(25, 135, 84, 0.05);
        color: #198754 !important;
    }
</style>
