<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
if (!isset($_SESSION['admin_id'])) { header('Location: /mind/admin/login.php'); exit; }
$page_title = 'Certificates - Admin Panel';

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$success_message = '';
$error_message = '';

// Handle manual issue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'issue_manual') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'Invalid request. Please refresh and try again.';
    } else {
        $user_id   = (int)($_POST['user_id'] ?? 0);
        $course_id = (int)($_POST['course_id'] ?? 0);
        $issued_at = $_POST['issued_at'] ?? date('Y-m-d H:i:s');

        if ($user_id <= 0 || $course_id <= 0) {
            $error_message = 'Please select both a student and a course.';
        } else {
            try {
                // Find or create enrollment
                $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
                $stmt->execute([$user_id, $course_id]);
                $enrollment_id = $stmt->fetchColumn();

                if (!$enrollment_id) {
                    $ins = $pdo->prepare("
                        INSERT INTO enrollments (user_id, course_id, price_paid, payment_method, status, progress_percentage, has_certificate, date_started, date_completed, created_at, updated_at)
                        VALUES (?, ?, 0, 'manual', 'completed', 100, 1, ?, ?, NOW(), NOW())
                    ");
                    $ins->execute([$user_id, $course_id, $issued_at, $issued_at]);
                    $enrollment_id = $pdo->lastInsertId();
                } else {
                    // Mark existing enrollment as completed and with certificate
                    $upd = $pdo->prepare("UPDATE enrollments SET status = 'completed', has_certificate = 1, date_completed = COALESCE(date_completed, ?), updated_at = NOW() WHERE id = ?");
                    $upd->execute([$issued_at, $enrollment_id]);
                }

                // Generate a unique certificate number
                do {
                    $candidate = 'CERT-' . date('Y') . '-' . str_pad((string)random_int(1, 999999), 6, '0', STR_PAD_LEFT);
                    $check = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE certificate_number = ?");
                    $check->execute([$candidate]);
                    $exists = (int)$check->fetchColumn() > 0;
                } while ($exists);

                $certificate_number = $candidate;

                // Insert certificate
                $insCert = $pdo->prepare("
                    INSERT INTO certificates (user_id, enrollment_id, course_id, certificate_number, pdf_url, qr_code, issued_at, is_verified, created_at, updated_at)
                    VALUES (?, ?, ?, ?, NULL, NULL, ?, 1, NOW(), NOW())
                ");
                $insCert->execute([$user_id, $enrollment_id, $course_id, $certificate_number, $issued_at]);

                $success_message = 'Certificate issued successfully.';
            } catch (Exception $e) {
                $error_message = 'Error issuing certificate: ' . $e->getMessage();
            }
        }
    }
}

// Handle revoke via GET (kept for now)
if (isset($_GET['action']) && $_GET['action'] === 'revoke' && isset($_GET['id'])) {
    $pdo->prepare("DELETE FROM certificates WHERE id = :id")->execute([':id' => $_GET['id']]);
    $success_message = "Certificate revoked.";
}

// Fetch certificates
$sql = "SELECT c.id, c.user_id, c.course_id, c.certificate_number, c.issued_at, c.is_verified,
               u.name as student_name, u.email, co.title as course_title
        FROM certificates c
        INNER JOIN users u ON c.user_id = u.id
        INNER JOIN courses co ON c.course_id = co.id
        WHERE 1=1";
$params = [];
if (!empty($search)) { $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR c.certificate_number LIKE :search)"; $params[':search']='%'.$search.'%'; }
if (!empty($status_filter)) { $sql .= " AND c.is_verified = :ver"; $params[':ver'] = $status_filter==='verified'?1:0; }
$sql .= " ORDER BY c.issued_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$certificates = $stmt->fetchAll();

// Data for manual issue form
$students = $pdo->query("SELECT id, name, email FROM users WHERE is_admin = 0 AND is_instructor = 0 ORDER BY name")->fetchAll();
$courses  = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

include 'includes/header.php';
?>
<div class="container-fluid py-4">
    <?php if ($success_message): ?><div class="alert alert-success alert-dismissible fade show shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error_message): ?><div class="alert alert-danger alert-dismissible fade show shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Certificates</h2>
            <p class="text-muted mb-0 small">Search, issue, and manage student certificates</p>
        </div>
        <div>
            <a href="/mind/admin/certificate-template.php" class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="fas fa-paint-brush me-1"></i> Certificate Template
            </a>
        </div>
    </div>

    <!-- Manual Issue Form -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="fas fa-plus-circle text-primary me-2"></i>Manually Issue Certificate</h6>
            </div>
            <form method="POST" class="row g-3 align-items-end">
                <?php echo getCsrfField(); ?>
                <input type="hidden" name="action" value="issue_manual">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-muted text-uppercase">Student</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">Select student…</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo htmlspecialchars($s['name']) . ' — ' . htmlspecialchars($s['email']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-muted text-uppercase">Course</label>
                    <select name="course_id" class="form-select" required>
                        <option value="">Select course…</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>">
                                <?php echo htmlspecialchars($c['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-muted text-uppercase">Issue Date</label>
                    <input type="datetime-local" name="issued_at" class="form-control" value="<?php echo htmlspecialchars(date('Y-m-d\TH:i')); ?>">
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary fw-bold">
                        Issue
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control bg-light border-start-0" name="search" placeholder="Search by student, email or cert number…" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Certificates</option>
                        <option value="verified" <?php echo $status_filter==='verified'?'selected':''; ?>>Verified</option>
                        <option value="unverified" <?php echo $status_filter==='unverified'?'selected':''; ?>>Unverified</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary px-4">Search</button>
                    <a href="certificates.php" class="btn btn-light ms-2">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 border-0">Student</th>
                            <th class="py-3 border-0">Course</th>
                            <th class="py-3 border-0">Certificate #</th>
                            <th class="py-3 border-0">Issued On</th>
                            <th class="py-3 border-0 text-center">Status</th>
                            <th class="py-3 border-0 text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($certificates)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="fas fa-certificate fa-3x text-muted mb-3 d-block opacity-25"></i>
                                    <p class="text-muted mb-0">No certificates found</p>
                                </td>
                            </tr>
                        <?php else: foreach ($certificates as $cert): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width:40px;height:40px;flex-shrink:0;">
                                            <?php echo strtoupper(mb_substr($cert['student_name'],0,1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark small"><?php echo htmlspecialchars($cert['student_name']); ?></div>
                                            <div class="text-muted small"><?php echo htmlspecialchars($cert['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 small"><?php echo htmlspecialchars(mb_strimwidth($cert['course_title'],0,35,'…')); ?></td>
                                <td class="py-3">
                                    <code class="bg-light px-2 py-1 rounded small border"><?php echo htmlspecialchars($cert['certificate_number']); ?></code>
                                </td>
                                <td class="py-3 text-muted small"><?php echo formatDate($cert['issued_at']); ?></td>
                                <td class="py-3 text-center">
                                    <?php if ($cert['is_verified']): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2"><i class="fas fa-shield-alt me-1"></i>Verified</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 rounded-pill px-2">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-end pe-4">
                                    <a href="?action=revoke&id=<?php echo $cert['id']; ?>" class="btn btn-sm btn-light text-danger shadow-sm" onclick="return confirm('Revoke and permanently delete this certificate?');" title="Revoke" data-bs-toggle="tooltip">
                                        <i class="fas fa-ban me-1"></i> Revoke
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($certificates)): ?>
            <div class="px-4 py-3 border-top text-muted small"><strong><?php echo count($certificates); ?></strong> certificate<?php echo count($certificates)!==1?'s':''; ?> found</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',function(){[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el=>new bootstrap.Tooltip(el));});</script>
<?php include 'includes/footer.php'; ?>