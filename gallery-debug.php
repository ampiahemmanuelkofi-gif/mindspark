<?php
/**
 * Gallery Upload Debug Tool
 */

require_once 'config/db.php';

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.box { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #8B5CF6; }
.success { border-left-color: #10B981; background: #ecfdf5; }
.error { border-left-color: #EF4444; background: #fef2f2; }
.warning { border-left-color: #F59E0B; background: #fffbeb; }
code { background: #f0f0f0; padding: 5px 10px; border-radius: 3px; }
h2 { color: #333; }
</style>";

echo "<h2>Gallery Debug Information</h2>";

// Check 1: Database Table
echo "<div class='box'>";
echo "<h4>1. Database Table Check</h4>";
try {
    $result = $pdo->query("DESC gallery_items")->fetchAll();
    echo "<p style='color: green;'>✓ <strong>gallery_items table EXISTS</strong></p>";
    echo "<pre>";
    foreach ($result as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }
    echo "</pre>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ <strong>gallery_items table NOT FOUND</strong></p>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p><a href='setup-gallery.php' style='color: #8B5CF6;'>Click here to create the table</a></p>";
}
echo "</div>";

// Check 2: Gallery Directory
echo "<div class='box'>";
echo "<h4>2. Upload Directory Check</h4>";
$gallery_dir = __DIR__ . '/assets/img/gallery/';
if (is_dir($gallery_dir)) {
    echo "<p style='color: green;'>✓ <strong>Directory exists:</strong> " . $gallery_dir . "</p>";
    
    // Check if writable
    if (is_writable($gallery_dir)) {
        echo "<p style='color: green;'>✓ <strong>Directory is WRITABLE</strong></p>";
    } else {
        echo "<p style='color: red;'>✗ <strong>Directory is NOT WRITABLE</strong></p>";
        echo "<p>Need to fix permissions!</p>";
    }
    
    // Count existing images
    $files = scandir($gallery_dir);
    $images = array_filter($files, fn($f) => !in_array($f, ['.', '..']));
    echo "<p>Files in directory: " . count($images) . "</p>";
    if (count($images) > 0) {
        echo "<ul>";
        foreach ($images as $file) {
            echo "<li>" . htmlspecialchars($file) . "</li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p style='color: red;'>✗ <strong>Directory DOES NOT EXIST:</strong> " . $gallery_dir . "</p>";
    echo "<p>Creating directory...</p>";
    if (mkdir($gallery_dir, 0777, true)) {
        echo "<p style='color: green;'>✓ Directory created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Failed to create directory</p>";
    }
}
echo "</div>";

// Check 3: Gallery Items in Database
echo "<div class='box'>";
echo "<h4>3. Gallery Items Check</h4>";
try {
    $items = $pdo->query("SELECT id, title, image_url, featured, created_at FROM gallery_items ORDER BY created_at DESC")->fetchAll();
    if (count($items) > 0) {
        echo "<p><strong>Found " . count($items) . " gallery items:</strong></p>";
        echo "<table style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th style='padding: 10px; text-align: left;'>ID</th><th style='padding: 10px; text-align: left;'>Title</th><th style='padding: 10px; text-align: left;'>Uploaded</th><th style='padding: 10px; text-align: left;'>Featured</th></tr>";
        foreach ($items as $item) {
            echo "<tr style='border-bottom: 1px solid #eee;'>";
            echo "<td style='padding: 10px;'>" . $item['id'] . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($item['title']) . "</td>";
            echo "<td style='padding: 10px;'>" . date('M d, Y H:i', strtotime($item['created_at'])) . "</td>";
            echo "<td style='padding: 10px;'>" . ($item['featured'] ? '✓ Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠ No gallery items found yet</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Check 4: PHP Configuration
echo "<div class='box'>";
echo "<h4>4. PHP Upload Configuration</h4>";
echo "<ul>";
echo "<li><strong>Max Upload Size:</strong> " . ini_get('upload_max_filesize') . "</li>";
echo "<li><strong>Post Max Size:</strong> " . ini_get('post_max_size') . "</li>";
echo "<li><strong>File Uploads Enabled:</strong> " . (ini_get('file_uploads') ? 'Yes' : 'No') . "</li>";
echo "<li><strong>Temp Upload Dir:</strong> " . (ini_get('upload_tmp_dir') ?: 'Default (system temp)') . "</li>";
echo "</ul>";
echo "</div>";

// Check 5: Test Upload
echo "<div class='box warning'>";
echo "<h4>5. Test File Upload</h4>";
echo "<form method='POST' enctype='multipart/form-data'>";
echo "<input type='file' name='test_image' accept='image/*' required>";
echo "<button type='submit' name='test_upload' style='padding: 10px 20px; background: #8B5CF6; color: white; border: none; border-radius: 5px; cursor: pointer;'>Test Upload</button>";
echo "</form>";

if (isset($_POST['test_upload']) && isset($_FILES['test_image'])) {
    $file = $_FILES['test_image'];
    echo "<h5>Upload Result:</h5>";
    
    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
        ];
        
        echo "<p style='color: red;'>✗ Upload Error: " . ($error_messages[$file['error']] ?? 'Unknown error') . "</p>";
    } else {
        echo "<p><strong>File Info:</strong></p>";
        echo "<ul>";
        echo "<li>Name: " . htmlspecialchars($file['name']) . "</li>";
        echo "<li>Size: " . ($file['size'] / 1024) . " KB</li>";
        echo "<li>Type: " . $file['type'] . "</li>";
        echo "<li>Temp Path: " . $file['tmp_name'] . "</li>";
        echo "</ul>";
        
        // Try to move file
        $test_filename = time() . '_test_' . basename($file['name']);
        $test_path = $gallery_dir . $test_filename;
        
        if (move_uploaded_file($file['tmp_name'], $test_path)) {
            echo "<p style='color: green;'>✓ <strong>Test upload SUCCESSFUL!</strong></p>";
            echo "<p>File saved to: " . $test_path . "</p>";
            
            // Try to insert into database
            try {
                $stmt = $pdo->prepare("INSERT INTO gallery_items (type, title, description, image_url, category, featured, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $image_url = '/mind/assets/img/gallery/' . $test_filename;
                $stmt->execute(['image', 'Test Image', 'Test upload', $image_url, 'Test', 0]);
                echo "<p style='color: green;'>✓ <strong>Database insert SUCCESSFUL!</strong></p>";
                echo "<p>Item ID: " . $pdo->lastInsertId() . "</p>";
            } catch (Exception $e) {
                echo "<p style='color: red;'>✗ Database insert FAILED: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: red;'>✗ <strong>Failed to save file!</strong></p>";
            echo "<p>Check directory permissions: " . $gallery_dir . "</p>";
        }
    }
}

echo "</div>";

// Summary
echo "<div class='box' style='border-left-color: #3B82F6;'>";
echo "<h4>What to do next:</h4>";
echo "<ol>";
if (is_dir($gallery_dir) && is_writable($gallery_dir)) {
    echo "<li>✓ Upload directory is ready</li>";
} else {
    echo "<li>✗ Fix upload directory permissions or create it</li>";
}
echo "<li>Use the test upload above to verify everything works</li>";
echo "<li>Then try uploading from <a href='/mind/admin/gallery.php'>/mind/admin/gallery.php</a></li>";
echo "</ol>";
echo "</div>";

?>
