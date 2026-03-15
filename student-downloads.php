<?php
/**
 * Student Downloads - Student Portal
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$page_title = 'My Downloads - MindSpark Academy';

include 'includes/header.php';
?>

<div class="dashboard-header bg-light py-5 mb-4 border-bottom">
    <div class="container">
        <h1 class="fw-bold text-dark mb-0">Course Resources</h1>
        <p class="lead text-muted">Downloadable files, guides, and assets from your courses.</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include 'includes/student-sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 bg-light bg-opacity-50">
                <div class="py-5">
                    <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 80px; height: 80px;">
                        <i class="fas fa-cloud-download-alt fa-2x text-primary opacity-50"></i>
                    </div>
                    <h3 class="fw-bold mb-3">No Downloads Found</h3>
                    <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">
                        Resources attached to your enrolled courses will appear here.
                    </p>
                    <a href="my-courses.php" class="btn btn-primary px-4 py-2 fw-bold">Explore My Courses</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
