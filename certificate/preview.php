<?php
require_once '../config/db.php';
require_once '../includes/session.php';

// Example data – in a real app, load from DB based on enrollment/certificate record
$student_name     = $_GET['name']  ?? 'John Doe';
$course_title     = $_GET['course'] ?? 'Web Development Fundamentals';
$issued_date      = $_GET['date']  ?? date('F j, Y');
$certificate_code = $_GET['code']  ?? 'CERT-' . date('Y') . '-000123';
$verification_url = '/mind/certificate/verify.php?code=' . urlencode($certificate_code);

// Render HTML certificate for browser preview
include __DIR__ . '/template.php';

