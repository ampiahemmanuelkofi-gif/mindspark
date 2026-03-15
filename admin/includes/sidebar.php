<?php
/**
 * Admin Sidebar Navigation — MindSpark
 */
$current = basename($_SERVER['PHP_SELF']);

// The original navLink function is generic and correctly used.
// The provided "Code Edit" for the navLink function definition seems to be a misunderstanding,
// as it would hardcode specific links into the function, breaking its reusability.
// We will keep the original navLink function and add the new "Token Management" link
// and modify the "Enrollments" link in the "Learning" section using the existing navLink function.
function navLink(string $icon, string $label, string $href, array $matches, string $current): string {
    $active = in_array($current, $matches) ? 'active' : '';
    return <<<HTML
    <li class="nav-item">
        <a class="nav-link {$active}" href="{$href}">
            <i class="fas {$icon}"></i>
            <span>{$label}</span>
        </a>
    </li>
    HTML;
}
?>
<aside class="sidebar" id="adminSidebar">

    <!-- Brand -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-brain me-2" style="font-size:1.1rem;opacity:.9;"></i>MindSpark
        </div>
        <small class="text-white-50 text-uppercase fw-bold" style="font-size:.58rem;letter-spacing:2px;">Admin Panel</small>
    </div>

    <div class="sidebar-nav-container">

        <!-- Overview -->
        <div class="nav-section">Overview</div>
        <ul class="nav flex-column">
            <?php echo navLink('fa-th-large', 'Dashboard', '/mind/admin/index.php', ['index.php'], $current); ?>
        </ul>

        <!-- Learning -->
        <div class="nav-section">Learning</div>
        <ul class="nav flex-column">
            <?php echo navLink('fa-book-open',    'Courses',      '/mind/admin/courses.php',     ['courses.php','course-form.php','course-builder.php'], $current); ?>
            <?php echo navLink('fa-user-graduate', 'Students',     '/mind/admin/students.php',    ['students.php'], $current); ?>
            <?php echo navLink('fa-user-tie',      'Instructors',  '/mind/admin/instructors.php', ['instructors.php','instructor-form.php'], $current); ?>
            <?php echo navLink('fa-receipt',       'Enrollments',  '/mind/admin/enrollments.php', ['enrollments.php'], $current); ?>
            <?php echo navLink('fa-ticket-alt',    'Token Management', '/mind/admin/tokens.php', ['tokens.php'], $current); ?>
            <?php echo navLink('fa-certificate',   'Certificates', '/mind/admin/certificates.php',['certificates.php'], $current); ?>
        </ul>

        <!-- Content -->
        <div class="nav-section">Content</div>
        <ul class="nav flex-column">
            <?php echo navLink('fa-image',       'Hero Section', '/mind/admin/hero.php',       ['hero.php'], $current); ?>
            <?php echo navLink('fa-images',      'Gallery',      '/mind/admin/gallery.php',    ['gallery.php'], $current); ?>
            <?php echo navLink('fa-newspaper',   'Blog Posts',   '/mind/admin/blog.php',       ['blog.php','blog-form.php'], $current); ?>
            <?php echo navLink('fa-comment-dots', 'Testimonials', '/mind/admin/testimonials.php', ['testimonials.php'], $current); ?>
            <?php echo navLink('fa-folder-open', 'Categories',   '/mind/admin/categories.php', ['categories.php','category-form.php'], $current); ?>
            <?php echo navLink('fa-file-alt',    'Pages',        '/mind/admin/pages.php',      ['pages.php','page-form.php'], $current); ?>
            <?php echo navLink('fa-calendar-alt','Events',       '/mind/admin/events.php',     ['events.php','event-form.php'], $current); ?>
            <?php echo navLink('fa-tags',        'Pricing Plans','/mind/admin/pricing.php',    ['pricing.php','pricing-form.php'], $current); ?>
            <?php echo navLink('fa-users',       'About Us',     '/mind/admin/about.php',      ['about.php'], $current); ?>
            <?php echo navLink('fa-envelope',    'Contact',      '/mind/admin/contact.php',    ['contact.php'], $current); ?>
            <?php echo navLink('fa-microchip',   'Tool Logos',   '/mind/admin/tool-logos.php', ['tool-logos.php'], $current); ?>
        </ul>

        <!-- System -->
        <div class="nav-section">System</div>
        <ul class="nav flex-column">
            <?php echo navLink('fa-cog',         'Settings', '/mind/admin/settings.php', ['settings.php'], $current); ?>
            <li class="nav-item">
                <a class="nav-link" href="/mind/admin/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>

    </div>

    <!-- Admin Profile card at bottom -->
    <div class="sidebar-profile mt-auto">
        <div class="sidebar-profile-card">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="profile-info">
                <div class="profile-name"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></div>
                <div class="profile-role">Administrator</div>
            </div>
            <a href="/mind/admin/settings.php" class="ms-auto text-white-50" title="Settings" style="font-size:.85rem;">
                <i class="fas fa-cog"></i>
            </a>
        </div>
    </div>

</aside>