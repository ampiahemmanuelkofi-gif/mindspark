<?php
/**
 * Load Blog Post API Handler
 * Fetches a post's data including sections for editing
 */

require_once '../../config/db.php';
require_once '../../includes/session.php';

// Check if admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only accept GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $post_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    if (!$post_id) {
        echo json_encode([
            'success' => true,
            'post' => null
        ]);
        exit;
    }

    // Fetch post
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit;
    }

    // Parse sections if they exist as JSON
    if ($post['sections']) {
        $post['sections'] = json_decode($post['sections'], true);
    } else {
        $post['sections'] = [];
    }

    echo json_encode([
        'success' => true,
        'post' => $post
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
