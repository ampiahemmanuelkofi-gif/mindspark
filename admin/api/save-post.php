<?php
/**
 * Save Blog Post API Handler
 * Handles saving/publishing posts via AJAX from blog-builder.php
 */

require_once '../../config/db.php';
require_once '../../includes/session.php';

// Check if admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

try {
    $post_id = isset($input['id']) && $input['id'] ? (int)$input['id'] : null;
    $title = trim($input['title'] ?? '');
    $slug = trim($input['slug'] ?? '');
    $sections = isset($input['sections']) ? $input['sections'] : [];
    $category_id = isset($input['category_id']) && $input['category_id'] ? (int)$input['category_id'] : null;
    $status = $input['status'] ?? 'draft';
    $featured_image = trim($input['featured_image'] ?? '');
    $meta_title = trim($input['meta_title'] ?? '');
    $meta_description = trim($input['meta_description'] ?? '');
    $action = $input['action'] ?? 'save'; // 'save' or 'publish'

    // Validate required fields
    if (empty($title) || empty($slug)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Title and slug are required']);
        exit;
    }

    // Generate content from sections (for backwards compatibility)
    $content = '';
    foreach ($sections as $section) {
        if ($section['type'] === 'text') {
            $content .= $section['content'] . "\n\n";
        } elseif ($section['type'] === 'heading') {
            $content .= str_repeat('#', $section['level']) . ' ' . $section['content'] . "\n\n";
        }
    }

    // Prepare sections JSON
    $sections_json = json_encode($sections);

    if ($post_id) {
        // Update existing post
        $stmt = $pdo->prepare("UPDATE posts 
                             SET title = ?, 
                                 slug = ?,
                                 content = ?,
                                 category_id = ?,
                                 featured_image = ?,
                                 meta_title = ?,
                                 meta_description = ?,
                                 sections = ?,
                                 status = ?,
                                 published_at = " . ($action === 'publish' ? "NOW()" : "published_at") . ",
                                 updated_at = NOW()
                             WHERE id = ?");
        
        $success = $stmt->execute([
            $title, 
            $slug, 
            $content, 
            $category_id,
            $featured_image,
            $meta_title,
            $meta_description,
            $sections_json,
            $action === 'publish' ? 'published' : 'draft',
            $post_id
        ]);

        if ($success) {
            // Fetch updated post
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $post = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $message = $action === 'publish' ? 'Post published successfully!' : 'Post saved successfully!';
            echo json_encode([
                'success' => true,
                'message' => $message,
                'post' => $post
            ]);
        } else {
            throw new Exception('Failed to update post');
        }
    } else {
        // Create new post
        $stmt = $pdo->prepare("INSERT INTO posts 
                             (title, slug, content, category_id, author_id, featured_image, 
                              meta_title, meta_description, sections, status, published_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $success = $stmt->execute([
            $title,
            $slug,
            $content,
            $category_id,
            $_SESSION['admin_id'],
            $featured_image,
            $meta_title,
            $meta_description,
            $sections_json,
            $action === 'publish' ? 'published' : 'draft',
            $action === 'publish' ? date('Y-m-d H:i:s') : null
        ]);

        if ($success) {
            $post_id = $pdo->lastInsertId();
            
            // Fetch created post
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $post = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $message = $action === 'publish' ? 'Post published successfully!' : 'Post saved successfully!';
            echo json_encode([
                'success' => true,
                'message' => $message,
                'post' => $post
            ]);
        } else {
            throw new Exception('Failed to create post');
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
