<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="MindSpark Academy — Expert-led graphic design, AI tools & career courses in Dubai. Earn verified certificates and transform your creative future.">
    <meta name="keywords" content="online courses, Dubai, graphic design, AI tools, Photoshop, Canva, career development, Sharjah">
    <title><?php echo $page_title ?? 'MindSpark Academy — Transform Your Creative Career'; ?></title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/mind/assets/css/style.css">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/mind/assets/img/cropped-logo.png">

    <style>
        /* ── NAVBAR PREMIUM ── */
        .ms-navbar {
            padding: 0;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,.06);
            transition: box-shadow .3s;
        }
        .ms-navbar.scrolled { box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .ms-navbar .navbar-brand img { height: 46px; }
        .ms-navbar .nav-link {
            font-weight: 500;
            font-size: .9rem;
            color: #333 !important;
            padding: 28px 14px !important;
            position: relative;
            transition: color .2s;
        }
        @media (max-width: 991.98px) {
            .ms-navbar .nav-link { 
                padding: 12px 0 !important;
                border-bottom: 1px solid rgba(0,0,0,.04);
            }
            .ms-navbar .nav-link::after { display: none; }
            .ms-navbar .btn-nav-cta { margin: 15px 0; text-align: center; }
            .navbar-collapse {
                background: #fff;
                margin: 0 -12px;
                padding: 15px 24px;
                max-height: 85vh;
                overflow-y: auto;
            }
        }
        .ms-navbar .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0; left: 14px; right: 14px;
            height: 2px;
            background: var(--primary-blue);
            transform: scaleX(0);
            transition: transform .25s ease;
            border-radius: 2px 2px 0 0;
        }
        .ms-navbar .nav-link:hover,
        .ms-navbar .nav-link.active-link { color: var(--primary-blue) !important; }
        .ms-navbar .nav-link:hover::after,
        .ms-navbar .nav-link.active-link::after { transform: scaleX(1); }
        .ms-navbar .btn-nav-cta {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-blue-alt));
            color: #fff !important;
            border-radius: 8px;
            padding: 9px 22px !important;
            font-weight: 600;
            font-size: .875rem;
            transition: transform .2s, box-shadow .2s;
            margin-left: 8px;
        }
        .ms-navbar .btn-nav-cta:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,114,206,.3); }
        .ms-navbar .btn-nav-cta::after { display:none; }
        .ms-navbar .user-avatar {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-blue-alt));
            color: #fff; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .8rem; margin-right: 6px;
        }
        /* Announcement bar */
        .announce-bar {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-navy));
            color: #fff;
            text-align: center;
            font-size: .8rem;
            font-weight: 400;
            padding: 8px 30px;
            letter-spacing: .2px;
            line-height: 1.4;
        }
        .announce-bar a { color: #fff; font-weight: 700; text-decoration: underline; }
        .announce-bar .close-btn { position: absolute; right: 12px; top: 8px; cursor: pointer; opacity: .7; }
        .announce-bar .close-btn:hover { opacity: 1; }

        @media (max-width: 576px) {
            .ms-navbar .navbar-brand img { height: 38px; }
            .announce-bar { font-size: .72rem; padding: 10px 35px 10px 15px; text-align: left; }
        }
    </style>
</head>
<body>

<!-- Announcement bar -->
<div class="announce-bar position-relative" id="announceBar">
    🎉 <strong>Launch Offer:</strong> 50% OFF for the first 100 students &mdash; Use code <strong>SPARK50</strong> &nbsp;·&nbsp;
    <a href="/mind/courses.php">Explore Courses</a>
    <span class="close-btn" onclick="document.getElementById('announceBar').remove()"><i class="fas fa-times"></i></span>
</div>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg ms-navbar fixed-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href="/mind/index.php">
            <img src="/mind/assets/img/logo.png" alt="MindSpark Academy">
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <i class="fas fa-bars" style="font-size:1.1rem;color:#333;"></i>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <?php
                $cur = basename($_SERVER['PHP_SELF']);
                function navItem($href, $label, $cur, $match, $slug = null) {
                    $current_slug = $_GET['slug'] ?? '';
                    $is_active = ($cur === $match);
                    
                    // If it's page.php, also check the slug
                    if ($is_active && $match === 'page.php' && $slug !== null) {
                        $is_active = ($current_slug === $slug);
                    }
                    
                    $active_class = $is_active ? 'active-link' : '';
                    echo "<li class='nav-item'><a class='nav-link $active_class' href='$href'>$label</a></li>";
                }
                navItem('/mind/index.php',   'Home',    $cur, 'index.php');
                navItem('/mind/courses.php', 'Courses', $cur, 'courses.php');
                navItem('/mind/events.php',  'Events',  $cur, 'events.php');
                navItem('/mind/page.php?slug=pricing', 'Pricing', $cur, 'page.php', 'pricing');
                navItem('/mind/gallery.php', 'Gallery', $cur, 'gallery.php');
                navItem('/mind/page.php?slug=about',   'About Us', $cur, 'page.php', 'about');
                navItem('/mind/blog.php',    'Blog',    $cur, 'blog.php');
                navItem('/mind/page.php?slug=contact', 'Contact', $cur, 'page.php', 'contact');
                ?>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if (isLoggedIn()): ?>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/mind/admin/index.php">
                                <i class="fas fa-shield-alt me-1"></i>Admin Panel
                            </a>
                        </li>
                    <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'instructor'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/mind/instructor-dashboard.php">
                                <i class="fas fa-chalkboard-teacher me-1"></i>Instructor Panel
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/mind/my-courses.php">
                                <i class="fas fa-play-circle me-1"></i>My Courses
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php 
                    $unread_total = getTotalUnreadCount($_SESSION['user_id']);
                    $user_role = $_SESSION['user_role'] ?? 'student';
                    $messages_url = ($user_role === 'instructor') ? '/mind/instructor-messages.php' : '/mind/my-messages.php';
                    ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?php echo $messages_url; ?>">
                            <i class="fas fa-envelope me-1"></i>
                            <?php if ($unread_total > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; margin-top: 15px; margin-left: -5px;">
                                    <?php echo $unread_total; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                            <span class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?></span>
                            <?php echo htmlspecialchars(sanitize($_SESSION['user_name'] ?? '')); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-1">
                            <?php if (($user_role ?? $_SESSION['user_role'] ?? 'student') === 'student'): ?>
                                <li><a class="dropdown-item py-2" href="/mind/my-courses.php"><i class="fas fa-book me-2 text-muted"></i>My Courses</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item py-2" href="<?php echo $messages_url; ?>"><i class="fas fa-comment-alt me-2 text-muted"></i>Messages <?php echo ($unread_total > 0) ? "($unread_total)" : ""; ?></a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="/mind/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/mind/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn-nav-cta nav-link" href="/mind/register.php">
                            <i class="fas fa-rocket me-1"></i>Get Started
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Push content below fixed navbar (76px nav + 37px announce) -->
<main class="main-content">

<script>
// Navbar scroll effect
window.addEventListener('scroll', () => {
    document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 20);
});
</script>