<?php
/**
 * Course Certificate Generator
 * MindSpark Academy
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$user_id = $_SESSION['user_id'];

// Verify enrollment and completion
$stmt = $pdo->prepare("SELECT e.*, c.title as course_title, u.name as student_name 
                      FROM enrollments e 
                      JOIN courses c ON e.course_id = c.id 
                      JOIN users u ON e.user_id = u.id 
                      WHERE e.user_id = ? AND e.course_id = ?");
$stmt->execute([$user_id, $course_id]);
$enrollment = $stmt->fetch();

if (!$enrollment || ($enrollment['progress_percentage'] < 100 && $enrollment['status'] !== 'completed')) {
    $page_title = 'Access Denied - MindSpark Academy';
    include 'includes/header.php';
    ?>
    <section class="section-py text-center">
        <div class="container">
            <div class="bg-white p-5 rounded-4 shadow-sm">
                <i class="fas fa-lock fa-4x text-muted mb-4"></i>
                <h2 class="fw-bold mb-3">Course Not Completed</h2>
                <p class="text-muted mb-4 mara-well">You must complete all lessons and reach 100% progress before your certificate is issued.</p>
                <a href="/mind/my-courses.php" class="btn btn-primary px-4">Back to Workspace</a>
            </div>
        </div>
    </section>
    <?php
    include 'includes/footer.php';
    exit;
}

$page_title = 'Certificate of Completion - ' . htmlspecialchars($enrollment['course_title']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Inter:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-blue: #0072ce;
            --dark-navy: #002d5b;
            --gold: #c5a059;
        }
        body {
            background: #f0f2f5;
            font-family: 'Inter', sans-serif;
            padding: 40px 0;
        }
        .certificate-container {
            background: #fff;
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            box-shadow: 0 30px 60px rgba(0,0,0,0.12);
            border-radius: 4px;
            padding: 80px;
            text-align: center;
            border: 20px solid #fff;
            outline: 2px solid var(--gold);
            outline-offset: -10px;
        }
        .certificate-container::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            border: 1px solid rgba(197, 160, 89, 0.3);
            margin: 15px;
            pointer-events: none;
        }
        .cert-header img {
            height: 60px;
            margin-bottom: 30px;
        }
        .cert-title {
            font-family: 'Cinzel', serif;
            color: var(--dark-navy);
            font-weight: 700;
            font-size: 3.5rem;
            margin-bottom: 20px;
            letter-spacing: 2px;
        }
        .cert-subtitle {
            font-family: 'Inter', sans-serif;
            font-size: 1.25rem;
            color: #666;
            margin-bottom: 40px;
            text-transform: uppercase;
            letter-spacing: 4px;
        }
        .student-name {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            color: var(--primary-blue);
            margin-bottom: 20px;
            border-bottom: 2px solid #eee;
            display: inline-block;
            padding: 0 40px 10px;
        }
        .cert-text {
            font-size: 1.1rem;
            color: #555;
            max-width: 600px;
            margin: 0 auto 40px;
            line-height: 1.8;
        }
        .course-title {
            font-weight: 700;
            color: var(--dark-navy);
            display: block;
            font-size: 1.5rem;
            margin-top: 10px;
        }
        .cert-footer {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 40px;
        }
        .signature {
            border-top: 1px solid #ccc;
            padding-top: 10px;
            width: 200px;
        }
        .signature-img {
            height: 50px;
            margin-bottom: 5px;
            font-family: 'Playfair Display', serif;
            font-style: italic;
            font-weight: bold;
            color: #333;
        }
        .cert-seal {
            width: 120px;
            height: 120px;
            background: var(--gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 2.5rem;
            box-shadow: 0 10px 20px rgba(197, 160, 89, 0.4);
            border: 4px double #fff;
            position: relative;
        }
        .cert-seal::after {
            content: 'OFFICIAL';
            position: absolute;
            bottom: -25px;
            font-size: 0.7rem;
            font-weight: bold;
            color: var(--gold);
            letter-spacing: 2px;
        }
        .btn-print {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary-blue);
            color: #fff;
            padding: 12px 25px;
            border-radius: 50px;
            border: none;
            box-shadow: 0 10px 25px rgba(0,114,206,0.3);
            font-weight: 600;
            z-index: 1000;
        }
        .btn-print:hover {
            background: var(--dark-navy);
            color: #fff;
            transform: translateY(-2px);
        }
        @media print {
            @page {
                size: A4 landscape;
                margin: 0;
            }
            body { 
                background: #fff; 
                padding: 0;
                margin: 0;
            }
            .certificate-container {
                box-shadow: none;
                border: 15px solid #fff;
                margin: 0;
                width: 297mm;
                height: 210mm;
                padding: 60px 80px;
                page-break-after: always;
            }
            .btn-print, .announce-bar, .ms-navbar, .text-center.mb-4.d-print-none { 
                display: none !important; 
            }
        }
    </style>
</head>
<body>

<div class="container text-center mb-4 d-print-none">
    <a href="/mind/my-courses.php" class="text-muted text-decoration-none">
        <i class="fas fa-arrow-left me-2"></i>Back to My Workspace
    </a>
</div>

<div class="certificate-container">
    <div class="cert-header text-center">
        <img src="/mind/assets/img/logo.png" alt="MindSpark Academy">
    </div>

    <h1 class="cert-title">CERTIFICATE</h1>
    <div class="cert-subtitle">OF COMPLETION</div>

    <p class="mb-2">This is to certify that</p>
    <div class="student-name"><?php echo htmlspecialchars($enrollment['student_name']); ?></div>

    <p class="cert-text">
        has successfully completed the professional development course
        <span class="course-title"><?php echo htmlspecialchars($enrollment['course_title']); ?></span>
        on <span class="fw-bold"><?php echo formatDate($enrollment['date_completed'] ?? $enrollment['updated_at']); ?></span>
    </p>

    <div class="cert-footer">
        <div class="signature-box">
            <div class="signature-img">Founder</div>
            <div class="signature text-center">
                <small class="text-muted">Academic Director</small>
            </div>
        </div>

        <div class="cert-seal">
            <i class="fas fa-award"></i>
        </div>

        <div class="signature-box">
            <div class="signature-img">MindSpark</div>
            <div class="signature text-center">
                <small class="text-muted">MindSpark Academy Dubai</small>
            </div>
        </div>
    </div>
    
    <div class="mt-5 text-muted d-print-none">
        <small>Verify this certificate at mindspark.ae/verify/<?php echo md5($enrollment['id']); ?></small>
    </div>
</div>

<button class="btn-print d-print-none" onclick="window.print()">
    <i class="fas fa-print me-2"></i>Print Certificate
</button>

</body>
</html>
