<?php
require_once '../config/db.php';
require_once '../includes/session.php';

$code = trim($_GET['code'] ?? '');
$page_title = 'Certificate Verification';

// Load verification toggle from settings
$verification_enabled = true;
try {
    $row = $pdo->query("SELECT `value` FROM settings WHERE `key` = 'cert_verification_enabled'")->fetchColumn();
    if ($row !== false) {
        $verification_enabled = ($row === '1');
    }
} catch (Exception $e) {
    $verification_enabled = true;
}

$cert = null;
if ($verification_enabled && $code !== '') {
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, u.name AS student_name, co.title AS course_title
            FROM certificates c
            INNER JOIN users u ON c.user_id = u.id
            INNER JOIN courses co ON c.course_id = co.id
            WHERE c.certificate_number = ?
            LIMIT 1
        ");
        $stmt->execute([$code]);
        $cert = $stmt->fetch();
    } catch (Exception $e) {
        $cert = null;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="/mind/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>

<section class="section-py">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 text-center">
                        <h2 class="fw-bold mb-3">Certificate Verification</h2>
                        <p class="text-muted mb-4">Code: <strong><?php echo htmlspecialchars($code); ?></strong></p>

                        <?php if (!$verification_enabled): ?>
                            <p class="text-warning fw-semibold mb-0">
                                Certificate verification is currently disabled by the administrator.
                            </p>
                        <?php elseif ($code === '' || !$cert): ?>
                            <p class="text-danger fw-semibold mb-2">
                                Invalid or missing certificate code.
                            </p>
                            <p class="text-muted small mb-0">
                                Please check the code on the certificate and try again.
                            </p>
                        <?php else: ?>
                            <p class="text-success fw-semibold mb-3">
                                This certificate is valid.
                            </p>
                            <div class="text-start small">
                                <p class="mb-1"><strong>Student:</strong> <?php echo htmlspecialchars($cert['student_name']); ?></p>
                                <p class="mb-1"><strong>Course:</strong> <?php echo htmlspecialchars($cert['course_title']); ?></p>
                                <p class="mb-1"><strong>Issued On:</strong> <?php echo htmlspecialchars(date('M d, Y', strtotime($cert['issued_at']))); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
</body>
</html>

