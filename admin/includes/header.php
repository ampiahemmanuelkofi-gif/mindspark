<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Admin Panel - MindSpark'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/mind/assets/css/style.css">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/mind/assets/img/cropped-logo.png">
</head>

<body class="admin-panel">
    <div class="admin-wrapper">
        <?php 
        $is_admin_session = isset($_SESSION['admin_id']);
        if ($is_admin_session) {
            include 'includes/sidebar.php'; 
        } else {
            // For instructors in the admin area
            echo '<aside class="sidebar bg-success" id="adminSidebar" style="background: linear-gradient(180deg, #198754 0%, #146c43 100%) !important;">';
            include '../includes/instructor-sidebar.php';
            echo '</aside>';
            // Add custom style for instructor sidebar when inside admin
            echo '<style>.sidebar#adminSidebar .card { background: transparent !important; color: white !important; } .sidebar#adminSidebar .list-group-item { background: transparent !important; color: rgba(255,255,255,0.8) !important; border: 0 !important; } .sidebar#adminSidebar .list-group-item.active { background: rgba(255,255,255,0.2) !important; color: white !important; } .sidebar#adminSidebar .text-dark, .sidebar#adminSidebar .text-muted { color: white !important; opacity: 0.9; }</style>';
        }
        ?>

        <main class="admin-main">
            <!-- Top Bar -->
            <header class="admin-top-bar">
                <div class="d-flex align-items-center gap-3">
                    <!-- Mobile sidebar toggle -->
                    <button class="btn btn-light btn-sm d-lg-none" type="button"
                        onclick="document.getElementById('adminSidebar').classList.toggle('show')"
                        title="Toggle Menu">
                        <i class="fas fa-bars"></i>
                    </button>

                    <!-- Breadcrumb -->
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="<?php echo $is_admin_session ? '/mind/admin/index.php' : '/mind/instructor-dashboard.php'; ?>" class="text-decoration-none text-muted">
                                    <i class="fas <?php echo $is_admin_session ? 'fa-home' : 'fa-chalkboard-teacher'; ?> me-1"></i>
                                    <?php echo $is_admin_session ? 'Admin' : 'Instructor Portal'; ?>
                                </a>
                            </li>
                            <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">
                                <?php echo str_replace(' - Admin Panel', '', $page_title ?? 'Dashboard'); ?>
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- Top Bar Right Actions -->
                <div class="admin-actions d-flex align-items-center gap-2">

                    <!-- View Site -->
                    <a href="/mind/" target="_blank" class="btn btn-sm btn-light text-muted d-none d-md-inline-flex align-items-center gap-1" title="View live site">
                        <i class="fas fa-external-link-alt" style="font-size:.7rem;"></i>
                        <span class="small">View Site</span>
                    </a>

                    <!-- New Course shortcut -->
                    <a href="/mind/admin/course-form.php" class="btn btn-sm btn-outline-primary d-none d-md-inline-flex align-items-center gap-1" title="Add new course">
                        <i class="fas fa-plus" style="font-size:.7rem;"></i>
                        <span class="small">New Course</span>
                    </a>

                    <!-- Messages Notification -->
                    <?php 
                    $admin_user_id = 1; // Assuming primary admin user ID for system messages
                    $admin_unread = getTotalUnreadCount($admin_user_id);
                    ?>
                    <a href="/mind/admin/messages.php" class="btn btn-sm btn-light position-relative text-muted d-flex align-items-center justify-content-center" style="width:32px;height:32px;" title="Messages">
                        <i class="fas fa-envelope"></i>
                        <?php if ($admin_unread > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; margin-top: 5px; margin-left: -5px;">
                                <?php echo $admin_unread; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- User dropdown -->
                    <div class="dropdown">
                        <a href="#"
                            class="btn btn-sm btn-light d-flex align-items-center gap-2 text-dark"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="d-inline-flex align-items-center justify-content-center bg-<?php echo $is_admin_session ? 'primary' : 'success'; ?> text-white rounded-circle fw-bold"
                                style="width:28px;height:28px;font-size:.75rem;">
                                <?php echo strtoupper(substr($_SESSION[$is_admin_session ? 'admin_username' : 'user_name'] ?? 'U', 0, 1)); ?>
                            </span>
                            <span class="small fw-semibold d-none d-sm-inline"><?php echo htmlspecialchars($_SESSION[$is_admin_session ? 'admin_username' : 'user_name'] ?? 'User'); ?></span>
                            <i class="fas fa-chevron-down text-muted" style="font-size:.65rem;"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-1" style="min-width:180px;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold small text-dark"><?php echo htmlspecialchars($_SESSION[$is_admin_session ? 'admin_username' : 'user_name'] ?? 'User'); ?></div>
                                <div class="text-muted" style="font-size:.72rem;"><?php echo $is_admin_session ? 'Administrator' : 'Instructor'; ?></div>
                            </li>
                            <li><a class="dropdown-item py-2 small" href="/mind/admin/messages.php">
                                <i class="fas fa-comment-alt me-2 text-muted"></i>Messages <?php echo ($admin_unread > 0) ? "($admin_unread)" : ""; ?>
                            </a></li>
                            <?php if ($is_admin_session): ?>
                            <li><a class="dropdown-item py-2 small" href="/mind/admin/settings.php">
                                <i class="fas fa-cog me-2 text-muted"></i>Settings
                            </a></li>
                            <?php else: ?>
                            <li><a class="dropdown-item py-2 small" href="/mind/instructor-profile.php">
                                <i class="fas fa-user-circle me-2 text-muted"></i>Profile
                            </a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider my-1"></li>
                            <?php if ($is_admin_session): // Assuming these are admin-specific links ?>
                            <li>
                                <a class="dropdown-item py-2 small" href="/mind/admin/tokens.php">
                                    <i class="fas fa-key me-2 text-muted"></i>Tokens
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 small" href="/mind/admin/broadcasts.php">
                                    <i class="fas fa-bullhorn me-2 text-muted"></i>Broadcasts
                                </a>
                            </li>
                            <?php endif; ?>
                            <li><a class="dropdown-item py-2 small text-danger" href="/mind/<?php echo $is_admin_session ? 'admin/logout.php' : 'logout.php'; ?>">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <div class="admin-content">