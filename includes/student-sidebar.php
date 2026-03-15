<?php
/**
 * Student Portal Sidebar Component
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden sticky-top" style="top: 100px;">
    <div class="card-body p-0">
        <div class="p-4 bg-primary bg-opacity-10 border-bottom border-primary border-opacity-10">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 48px; height: 48px; font-size: 1.2rem;">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h6>
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.6rem; letter-spacing: 0.5px;">Student Portal</small>
                </div>
            </div>
        </div>
        
        <div class="list-group list-group-flush py-2">
            <a href="my-courses.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'my-courses.php') ? 'active bg-primary text-white' : 'text-muted'; ?>">
                <i class="fas fa-graduation-cap <?php echo ($current_page == 'my-courses.php') ? '' : 'text-primary'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">My Courses</span>
            </a>
            
            <a href="student-certificates.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'student-certificates.php') ? 'active bg-primary text-white' : 'text-muted'; ?>">
                <i class="fas fa-certificate <?php echo ($current_page == 'student-certificates.php') ? '' : 'text-primary'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Certificates</span>
                <?php 
                $cert_count = count(array_filter($enrolled_courses ?? [], fn($c) => (int)$c['progress'] == 100));
                if ($cert_count > 0): ?>
                    <span class="badge rounded-pill bg-success ms-auto"><?php echo $cert_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="student-downloads.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'student-downloads.php') ? 'active bg-primary text-white' : 'text-muted'; ?>">
                <i class="fas fa-download <?php echo ($current_page == 'student-downloads.php') ? '' : 'text-primary'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Downloads</span>
            </a>
            
            <a href="student-wishlist.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'student-wishlist.php') ? 'active bg-primary text-white' : 'text-muted'; ?>">
                <i class="fas fa-heart <?php echo ($current_page == 'student-wishlist.php') ? '' : 'text-primary'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Wishlist</span>
            </a>
            
            <a href="student-messages.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'student-messages.php') ? 'active bg-primary text-white' : 'text-muted'; ?>">
                <i class="fas fa-comment-dots <?php echo ($current_page == 'student-messages.php') ? '' : 'text-primary'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Messages</span>
            </a>
            
            <a href="student-profile.php" class="list-group-item list-group-item-action border-0 px-4 py-3 d-flex align-items-center gap-3 <?php echo ($current_page == 'student-profile.php') ? 'active bg-primary text-white' : 'text-muted'; ?>">
                <i class="fas fa-user-circle <?php echo ($current_page == 'student-profile.php') ? '' : 'text-primary'; ?>" style="width: 20px;"></i>
                <span class="fw-bold">Profile</span>
            </a>
        </div>
        
        <div class="p-4 mt-2">
            <a href="logout.php" class="btn btn-outline-danger w-100 rounded-3 d-flex align-items-center justify-content-center gap-2">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</div>

<style>
    .list-group-item-action.active {
        box-shadow: 0 4px 12px rgba(0, 114, 206, 0.2);
    }
    .list-group-item-action:not(.active):hover {
        background-color: rgba(0, 114, 206, 0.05);
        color: var(--primary-blue) !important;
    }
</style>
