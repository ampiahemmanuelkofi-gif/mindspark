<?php
/**
 * Contact Manager — Admin Panel
 * Manage the contact page FAQs and contact channel details.
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title  = 'Contact — Admin Panel';
$success_msg = '';
$error_msg   = '';

// Ensure contact_faqs table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_faqs (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        question   VARCHAR(300) NOT NULL,
        answer     TEXT NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active  TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) { /* table exists */ }

// Ensure contact_settings table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_settings (
        `key`    VARCHAR(80) PRIMARY KEY,
        `value`  TEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (Exception $e) { /* table exists */ }

// Defaults for contact info
$defaults = [
    'hero_title'  => 'Let’s Spark a Conversation',
    'hero_subtitle' => 'Have a question or ready to start your creative journey? We’re here to help you every step of the way.',
    'whatsapp'    => '+971000000000',
    'email'       => 'info@mindsparkacademy.ae',
    'phone'       => '+971000000000',
    'location'    => 'Dubai, United Arab Emirates',
    'office_hours'=> 'Mon–Fri, 9am–6pm GST',
];

// ── Handle Contact Info form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'contact_info') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid token.';
    } else {
        try {
            foreach ($defaults as $key => $_) {
                $val = trim($_POST[$key] ?? '');
                $pdo->prepare("INSERT INTO contact_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$key, $val]);
            }
            $success_msg = 'Contact information saved.';
        } catch (Exception $e) { $error_msg = 'Save failed: ' . $e->getMessage(); }
    }
}

// ── Handle FAQ form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'faq') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid token.';
    } else {
        $faq_id   = isset($_POST['faq_id']) && ctype_digit($_POST['faq_id']) ? (int)$_POST['faq_id'] : 0;
        $question = trim($_POST['question'] ?? '');
        $answer   = trim($_POST['answer'] ?? '');
        $sort     = (int)($_POST['sort_order'] ?? 0);
        $active   = isset($_POST['is_active']) ? 1 : 0;
        if ($question === '' || $answer === '') {
            $error_msg = 'Question and answer are required.';
        } else {
            try {
                if ($faq_id > 0) {
                    $pdo->prepare("UPDATE contact_faqs SET question=?,answer=?,sort_order=?,is_active=? WHERE id=?")->execute([$question,$answer,$sort,$active,$faq_id]);
                    $success_msg = 'FAQ updated.';
                } else {
                    $pdo->prepare("INSERT INTO contact_faqs (question,answer,sort_order,is_active) VALUES (?,?,?,?)")->execute([$question,$answer,$sort,$active]);
                    $success_msg = 'FAQ added.';
                }
                header('Location: contact.php?saved=1'); exit;
            } catch (Exception $e) { $error_msg = 'Save failed: ' . $e->getMessage(); }
        }
    }
}

// ── Handle quick actions on FAQs
if (isset($_GET['action'], $_GET['id']) && ctype_digit($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        if ($_GET['action'] === 'delete_faq') {
            $pdo->prepare("DELETE FROM contact_faqs WHERE id=?")->execute([$id]);
            $success_msg = 'FAQ deleted.';
        } elseif ($_GET['action'] === 'toggle_faq') {
            $pdo->prepare("UPDATE contact_faqs SET is_active=CASE WHEN is_active=1 THEN 0 ELSE 1 END WHERE id=?")->execute([$id]);
            $success_msg = 'FAQ visibility updated.';
        }
    } catch (Exception $e) { $error_msg = 'Action failed: ' . $e->getMessage(); }
}

$edit_faq = null;
if (isset($_GET['edit_faq']) && ctype_digit($_GET['edit_faq'])) {
    $s = $pdo->prepare("SELECT * FROM contact_faqs WHERE id=?"); $s->execute([(int)$_GET['edit_faq']]); $edit_faq = $s->fetch();
}
if (isset($_GET['saved'])) $success_msg = 'Saved successfully.';

// Load current contact settings
try {
    $rows = $pdo->query("SELECT `key`,`value` FROM contact_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    $settings = array_merge($defaults, $rows);
} catch (Exception $e) { $settings = $defaults; }

// Load FAQs
try {
    $faqs = $pdo->query("SELECT * FROM contact_faqs ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Exception $e) { $faqs = []; }

include 'includes/header.php';
?>

<div class="container-fluid py-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-envelope text-primary me-2"></i>Contact Page Manager</h2>
            <p class="text-muted mb-0">Update contact details and manage FAQs shown on <a href="/mind/page.php?slug=contact" target="_blank" class="text-primary">the Contact page</a>.</p>
        </div>
        <a href="/mind/page.php?slug=contact" target="_blank" class="btn btn-outline-primary shadow-sm">
            <i class="fas fa-external-link-alt me-2"></i>View Page
        </a>
    </div>

    <?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- ─── LEFT col: Contact Info + FAQ form ─── -->
        <div class="col-lg-4">

            <!-- Contact Info Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-1"><i class="fas fa-address-card text-primary me-2"></i>Contact Details</h5>
                    <p class="text-muted small mb-3">These appear in the channel cards on the Contact page.</p>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="form_type" value="contact_info">
                        <?php 
                        $icons = [
                            'hero_title'=>'fas fa-heading',
                            'hero_subtitle'=>'fas fa-paragraph',
                            'whatsapp'=>'fab fa-whatsapp',
                            'email'=>'fas fa-envelope',
                            'phone'=>'fas fa-phone',
                            'location'=>'fas fa-map-marker-alt',
                            'office_hours'=>'fas fa-clock'
                        ];
                        $labels = [
                            'hero_title'=>'Hero Title',
                            'hero_subtitle'=>'Hero Subtitle',
                            'whatsapp'=>'WhatsApp Number',
                            'email'=>'Email Address',
                            'phone'=>'Phone / Call Number',
                            'location'=>'Location',
                            'office_hours'=>'Office Hours'
                        ];
                        foreach ($defaults as $key => $_): ?>
                        <?php if($key === 'hero_subtitle'): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">
                                <i class="<?php echo $icons[$key]; ?> me-1"></i><?php echo $labels[$key]; ?>
                            </label>
                            <textarea name="<?php echo $key; ?>" class="form-control" rows="2"><?php echo htmlspecialchars($settings[$key]); ?></textarea>
                        </div>
                        <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">
                                <i class="<?php echo $icons[$key]; ?> me-1"></i><?php echo $labels[$key]; ?>
                            </label>
                            <input type="text" name="<?php echo $key; ?>" class="form-control"
                                   value="<?php echo htmlspecialchars($settings[$key]); ?>">
                        </div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
                            <i class="fas fa-save me-2"></i>Save Contact Info
                        </button>
                    </form>
                </div>
            </div>

            <!-- FAQ Form Card -->
            <div class="card shadow-sm border-0" id="faq-form">
                <div class="card-header bg-white border-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-1">
                        <?php echo $edit_faq
                            ? '<i class="fas fa-pen text-warning me-2"></i>Edit FAQ'
                            : '<i class="fas fa-question-circle text-success me-2"></i>Add FAQ'; ?>
                    </h5>
                    <p class="text-muted small mb-3">FAQs appear in the accordion at the bottom of the Contact page.</p>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="form_type" value="faq">
                        <input type="hidden" name="faq_id" value="<?php echo $edit_faq['id'] ?? 0; ?>">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Question <span class="text-danger">*</span></label>
                            <input type="text" name="question" class="form-control" required placeholder="e.g. Do you offer free trials?"
                                   value="<?php echo htmlspecialchars($edit_faq['question'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-muted small text-uppercase">Answer <span class="text-danger">*</span></label>
                            <textarea name="answer" class="form-control" rows="4" required
                                      placeholder="Provide a clear, helpful answer..."><?php echo htmlspecialchars($edit_faq['answer'] ?? ''); ?></textarea>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold text-muted small text-uppercase">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="<?php echo (int)($edit_faq['sort_order'] ?? count($faqs)); ?>">
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="faqActive" name="is_active"
                                           <?php echo (!isset($edit_faq) || !empty($edit_faq['is_active'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="faqActive">Visible</label>
                                </div>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i><?php echo $edit_faq ? 'Update FAQ' : 'Add FAQ'; ?>
                            </button>
                            <?php if ($edit_faq): ?>
                            <a href="contact.php" class="btn btn-light">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <!-- ─── RIGHT col: FAQ list ─── -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Contact Page FAQs</h5>
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2"><?php echo count($faqs); ?> Total</span>
                </div>
                <div class="card-body p-0 mt-3">
                    <?php if (empty($faqs)): ?>
                    <div class="text-center py-5">
                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;">
                            <i class="fas fa-question fa-2x text-muted"></i>
                        </div>
                        <h5 class="text-muted">No FAQs yet</h5>
                        <p class="text-muted small">Add your first FAQ using the form on the left.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3" style="width:55%;">Question</th>
                                    <th class="py-3 text-center">Order</th>
                                    <th class="py-3 text-center">Status</th>
                                    <th class="py-3 text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($faqs as $faq): ?>
                            <tr class="<?php echo (isset($edit_faq['id']) && $edit_faq['id'] == $faq['id']) ? 'table-warning bg-opacity-10' : ''; ?>">
                                <td class="ps-4 py-3">
                                    <div class="fw-semibold small text-dark"><?php echo htmlspecialchars($faq['question']); ?></div>
                                    <div class="text-muted small mt-1"><?php echo htmlspecialchars(mb_strimwidth($faq['answer'],0,100,'…')); ?></div>
                                </td>
                                <td class="py-3 text-center">
                                    <span class="badge bg-light text-muted border"><?php echo $faq['sort_order']; ?></span>
                                </td>
                                <td class="py-3 text-center">
                                    <?php if (!empty($faq['is_active'])): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">Active</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">Hidden</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-end pe-4">
                                    <div class="btn-group shadow-sm">
                                        <a href="?edit_faq=<?php echo $faq['id']; ?>#faq-form" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="tooltip"><i class="fas fa-edit text-primary"></i></a>
                                        <a href="?action=toggle_faq&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-light" title="Toggle visibility" data-bs-toggle="tooltip">
                                            <i class="fas fa-eye<?php echo empty($faq['is_active']) ? '-slash' : ''; ?> text-secondary"></i>
                                        </a>
                                        <a href="?action=delete_faq&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-light text-danger"
                                           onclick="return confirm('Delete this FAQ?');" title="Delete" data-bs-toggle="tooltip">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Contact info summary card -->
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-address-card text-primary me-2"></i>Current Contact Details</h6>
                </div>
                <div class="card-body p-0">
                    <?php
                    $detail_icons = ['whatsapp'=>'fab fa-whatsapp text-success','email'=>'fas fa-envelope text-primary','phone'=>'fas fa-phone text-purple','location'=>'fas fa-map-marker-alt text-danger','office_hours'=>'fas fa-clock text-warning'];
                    foreach ($settings as $k => $v): ?>
                    <div class="px-4 py-3 border-bottom d-flex align-items-center gap-3">
                        <i class="<?php echo $detail_icons[$k] ?? 'fas fa-info-circle text-muted'; ?>" style="width:18px;"></i>
                        <div>
                            <div class="text-muted small text-uppercase fw-bold" style="font-size:.7rem;letter-spacing:.5px;"><?php echo $labels[$k]; ?></div>
                            <div class="fw-semibold small"><?php echo htmlspecialchars($v); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
});
</script>

<?php include 'includes/footer.php'; ?>
