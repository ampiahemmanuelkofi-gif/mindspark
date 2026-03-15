<?php
require_once 'config/db.php';

try {
    // Check if table exists
    $stmt = $pdo->query("DESC admin_users");
    echo "<h3>✓ admin_users table exists</h3>";
    
    // Get all admins
    $stmt = $pdo->query("SELECT id, username, email FROM admin_users");
    $admins = $stmt->fetchAll();
    
    if (empty($admins)) {
        echo "<h3>✗ No admin users found!</h3>";
        echo "<p>The table exists but is empty. Need to insert default admin.</p>";
        
        // Insert default admin
        $password = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password, email) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $password, 'admin@mindsparkcourses.com']);
        echo "<h3>✓ Default admin created!</h3>";
        echo "<pre>Username: admin\nPassword: admin123\nEmail: admin@mindsparkcourses.com</pre>";
    } else {
        echo "<h3>✓ Admin users found:</h3>";
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th></tr>";
        foreach ($admins as $admin) {
            echo "<tr><td>{$admin['id']}</td><td>{$admin['username']}</td><td>{$admin['email']}</td></tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<h3>✗ Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
    echo "<p>The admin_users table may not exist. Run database.sql to create it.</p>";
}
?>
