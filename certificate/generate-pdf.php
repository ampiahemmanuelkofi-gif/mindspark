<?php
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Generate certificate PDF using Dompdf.
 *
 * Requires:
 *   composer require dompdf/dompdf
 * and vendor/autoload.php accessible from this script.
 */

require_once '../config/db.php';
require_once '../includes/session.php';

// Protect this in real app (e.g. require login / check permissions)

// Example inputs – normally from DB / request
$student_name     = $_GET['name']  ?? 'John Doe';
$course_title     = $_GET['course'] ?? 'Web Development Fundamentals';
$issued_date      = $_GET['date']  ?? date('F j, Y');
$certificate_code = $_GET['code']  ?? 'CERT-' . date('Y') . '-000123';
$verification_url = '/mind/certificate/verify.php?code=' . urlencode($certificate_code);

// Render the certificate HTML into a variable
ob_start();
include __DIR__ . '/template.php';
$html = ob_get_clean();

// Load Dompdf
require_once __DIR__ . '/../vendor/autoload.php';

$options = new Options();
$options->set('isRemoteEnabled', true); // allow external QR image

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

// Stream to browser
$filename = 'certificate-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $certificate_code) . '.pdf';
$dompdf->stream($filename, ['Attachment' => false]); // true to force download

exit;

