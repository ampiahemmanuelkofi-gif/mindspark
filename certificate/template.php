<?php
/**
 * Certificate HTML template (A4 landscape-style layout)
 *
 * Expects the following variables to be defined:
 * $student_name, $course_title, $issued_date, $certificate_code, $verification_url
 *
 * Template text and assets are controlled via settings (cert_* keys) from the admin UI.
 */

// Default values
if (!isset($student_name))      { $student_name = 'John Doe'; }
if (!isset($course_title))     { $course_title = 'Web Development Fundamentals'; }
if (!isset($issued_date))      { $issued_date  = 'March 12, 2026'; }
if (!isset($certificate_code)) { $certificate_code = 'CERT-2026-000123'; }
if (!isset($verification_url)) { $verification_url = '/mind/certificate/verify.php?code=' . urlencode($certificate_code); }

// Load certificate-related settings if PDO is available
$cert_settings = [
    'cert_title'            => 'Certificate of Completion',
    'cert_presented_text'   => 'This certificate is proudly presented to',
    'cert_completion_text'  => 'has successfully completed the course',
    'cert_footer_text'      => '',
    'cert_instructor_name'  => 'Instructor Name',
    'cert_director_name'    => 'Director Name',
    'cert_bg'               => '',
    'cert_logo'             => '',
    'cert_instructor_sig'   => '',
    'cert_director_sig'     => '',
];

if (isset($pdo)) {
    try {
        $rows = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'cert_%'")->fetchAll();
        foreach ($rows as $r) {
            if (array_key_exists($r['key'], $cert_settings)) {
                $cert_settings[$r['key']] = $r['value'];
            }
        }
    } catch (Exception $e) {
        // ignore if settings are not available
    }
}

// Simple external QR generator so we don't need extra libraries
$absVerificationUrl = (isset($_SERVER['HTTP_HOST'])
    ? (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $verification_url
    : $verification_url
);

$qr_src = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($absVerificationUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($cert_settings['cert_title']); ?></title>
    <link rel="stylesheet" href="/mind/assets/css/certificate.css">
</head>
<body>
<div class="cert-page"<?php if (!empty($cert_settings['cert_bg'])): ?>
     style="background-image:url('<?php echo htmlspecialchars($cert_settings['cert_bg']); ?>');background-size:cover;background-position:center;"
<?php endif; ?>>
    <div class="cert-border"></div>
    <div class="cert-inner">
        <div class="cert-header-logo" style="margin-top: 20px;">
            <img src="<?php echo htmlspecialchars($cert_settings['cert_logo'] ?: '/mind/assets/img/logo.png'); ?>" alt="Platform Logo">
        </div>
        <div class="cert-title"><?php echo htmlspecialchars($cert_settings['cert_title']); ?></div>
        <div class="cert-subtitle"><?php echo htmlspecialchars($cert_settings['cert_presented_text']); ?></div>

        <div class="cert-student-name">
            <?php echo htmlspecialchars($student_name); ?>
        </div>

        <div class="cert-completion-text">
            <?php echo htmlspecialchars($cert_settings['cert_completion_text']); ?>
        </div>

        <div class="cert-course-title">
            <?php echo htmlspecialchars($course_title); ?>
        </div>

        <div class="cert-issued-date">
            Issued on: <?php echo htmlspecialchars($issued_date); ?>
        </div>

        <div class="cert-bottom-row">
            <div class="cert-signature-block">
                <div class="cert-signature-line"></div>
                <?php if (!empty($cert_settings['cert_instructor_sig'])): ?>
                    <div style="margin:4px 0;">
                        <img src="<?php echo htmlspecialchars($cert_settings['cert_instructor_sig']); ?>" alt="Instructor Signature" style="max-height:50px;">
                    </div>
                <?php endif; ?>
                <div class="cert-signature-label">Instructor Signature</div>
                <div class="cert-signature-name"><?php echo htmlspecialchars($cert_settings['cert_instructor_name']); ?></div>
            </div>

            <div class="cert-code-block">
                <div>Certificate Code:</div>
                <div class="cert-code"><?php echo htmlspecialchars($certificate_code); ?></div>
                <div class="cert-qr">
                    <img src="<?php echo htmlspecialchars($qr_src); ?>" alt="QR Code" width="90" height="90">
                </div>
                <div style="margin-top:4px;font-size:10px;">
                    Scan to verify: <?php echo htmlspecialchars($certificate_code); ?>
                </div>
            </div>

            <div class="cert-signature-block" style="text-align:right;">
                <div class="cert-signature-line" style="margin-left:auto;"></div>
                <?php if (!empty($cert_settings['cert_director_sig'])): ?>
                    <div style="margin:4px 0;">
                        <img src="<?php echo htmlspecialchars($cert_settings['cert_director_sig']); ?>" alt="Director Signature" style="max-height:50px;">
                    </div>
                <?php endif; ?>
                <div class="cert-signature-label">Platform Director Signature</div>
                <div class="cert-signature-name"><?php echo htmlspecialchars($cert_settings['cert_director_name']); ?></div>
            </div>
        </div>
        <?php if (!empty($cert_settings['cert_footer_text'])): ?>
            <div style="position:absolute;bottom:24px;left:0;right:0;text-align:center;font-size:11px;color:#777;">
                <?php echo htmlspecialchars($cert_settings['cert_footer_text']); ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

