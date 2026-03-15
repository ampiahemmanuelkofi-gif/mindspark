<?php
/**
 * Gallery Database Setup
 * Run this once to create the gallery_items table
 */

require_once 'config/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS gallery_items (
        id INT PRIMARY KEY AUTO_INCREMENT,
        type ENUM('image', 'event') NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        image_url TEXT NOT NULL,
        category VARCHAR(100),
        event_date DATETIME,
        event_location VARCHAR(255),
        featured TINYINT(1) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_type (type),
        INDEX idx_featured (featured),
        INDEX idx_active (is_active),
        INDEX idx_category (category)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $pdo->exec($sql);
    
    echo "<div style='padding: 20px; background: #d4edda; color: #155724; border-radius: 5px; margin: 20px;'>";
    echo "<h4>✓ Gallery Database Setup Complete</h4>";
    echo "<p>The <strong>gallery_items</strong> table has been created successfully!</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to <a href='/mind/admin/gallery.php' style='color: #0c5460;'>/mind/admin/gallery.php</a> to upload gallery items</li>";
    echo "<li>View the public gallery at <a href='/mind/gallery.php' style='color: #0c5460;'>/mind/gallery.php</a></li>";
    echo "<li>This setup file can be deleted after use</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='padding: 20px; background: #f8d7da; color: #721c24; border-radius: 5px; margin: 20px;'>";
    echo "<h4>✗ Error Creating Table</h4>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Gallery Database Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background: #f8f9fa; font-family: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8"></div>
        </div>
    </div>
</body>
</html>
