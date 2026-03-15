<?php
// admin/api/upload-image.php
require_once '../../config/db.php';
require_once '../../includes/session.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$upload_dir = '../../uploads/blog/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['file'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check if image
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($file_extension, $allowed_extensions)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type']);
        exit;
    }
    
    $filename = uniqid('blog_') . '.' . $file_extension;
    $destination = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Return URL for TinyMCE
        echo json_encode(['location' => '/mind/uploads/blog/' . $filename]);
        exit;
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to move uploaded file']);
        exit;
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded or upload error : ' . ($_FILES['file']['error'] ?? 'unknown')]);
    exit;
}
