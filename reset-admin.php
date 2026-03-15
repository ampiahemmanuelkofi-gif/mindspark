<?php
/**
 * Admin User Reset
 * Creates or resets the default admin account
 * Access: http://localhost/mind/reset-admin.php
 */

require_once 'config/db.php';

$username = 'admin';
$password = 'admin123';
$email = 'admin@mindsparkcourses.com';

try {
    // Check if table exists, if not create it
    $tableExists = false;
    try {
        $pdo->query("DESC admin_users");
        $tableExists = true;
    } catch (Exception $e) {
        // Table doesn't exist, create it
        $sql = "CREATE TABLE IF NOT EXISTS admin_users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $pdo->exec($sql);
        $tableExists = true;
    }

    if ($tableExists) {
        // Check if updated_at column exists
        $columns = $pdo->query("DESC admin_users")->fetchAll();
        $hasUpdatedAt = false;
        foreach ($columns as $col) {
            if ($col['Field'] === 'updated_at') {
                $hasUpdatedAt = true;
                break;
            }
        }

        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Try to update existing admin
        if ($hasUpdatedAt) {
            $stmt = $pdo->prepare("UPDATE admin_users SET password = ?, email = ?, updated_at = NOW() WHERE username = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE admin_users SET password = ?, email = ? WHERE username = ?");
        }
        $stmt->execute([$hashedPassword, $email, $username]);

        if ($stmt->rowCount() === 0) {
            // No existing admin, insert new one
            $stmt = $pdo->prepare("INSERT INTO admin_users (username, password, email) VALUES (?, ?, ?)");
            $stmt->execute([$username, $hashedPassword, $email]);
        }

        echo "<html>";
        echo "<head><title>Admin Reset</title><style>";
        echo "body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px; }";
        echo ".success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 20px; border-radius: 5px; max-width: 600px; }";
        echo ".creds { background: #e7f3ff; border: 1px solid #b3d9ff; color: #004085; padding: 15px; border-radius: 5px; margin: 20px 0; font-family: monospace; }";
        echo ".links { margin-top: 20px; }";
        echo ".links a { display: inline-block; margin-right: 10px; padding: 10px 15px; background: #0073aa; color: white; text-decoration: none; border-radius: 5px; }";
        echo ".links a:hover { background: #005a87; }";
        echo "</style></head>";
        echo "<body>";
        
        echo "<div class='success'>";
        echo "<h2>✅ Admin Account Reset Successfully!</h2>";
        echo "<p>The admin account has been created/reset with the following credentials:</p>";
        
        echo "<div class='creds'>";
        echo "Username: <strong>admin</strong><br>";
        echo "Password: <strong>admin123</strong><br>";
        echo "Email: <strong>admin@mindsparkcourses.com</strong>";
        echo "</div>";

        echo "<p><strong>Password hash:</strong> " . substr($hashedPassword, 0, 20) . "...</p>";
        echo "<p style='color: #666; font-size: 0.9em;'>Note: Change this password immediately in production!</p>";

        echo "<div class='links'>";
        echo "<a href='/mind/admin/login.php'>→ Go to Admin Login</a>";
        echo "<a href='/mind/'>← Back to Home</a>";
        echo "</div>";
        
        echo "</div>";
        echo "</body></html>";
    }
} catch (Exception $e) {
    echo "<html><head><title>Error</title><style>";
    echo "body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px; }";
    echo ".error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 20px; border-radius: 5px; max-width: 600px; }";
    echo "</style></head><body>";
    echo "<div class='error'>";
    echo "<h2>❌ Error</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Check:</strong></p>";
    echo "<ul>";
    echo "<li>Database connection in config/db.php</li>";
    echo "<li>Database server is running</li>";
    echo "<li>mindspark_db database exists</li>";
    echo "</ul>";
    echo "</div>";
    echo "</body></html>";
}
?>
