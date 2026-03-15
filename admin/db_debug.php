<?php
/**
 * Deep Database & Session Debug
 */
// 1. Check path resolving
$db_path = dirname(__DIR__) . '/config/db.php';
echo "Trying to load DB config from: " . $db_path . "<br>";

if (!file_exists($db_path)) {
    die("FATAL: db.php not found at that path!");
}

require_once $db_path;

echo "Connected to Database: " . DB_NAME . "<br>";
echo "User: " . DB_USER . "<br>";

// 2. Check Table and Data
try {
    $stmt = $pdo->query("SELECT * FROM testimonials");
    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($all) . " rows in 'testimonials' table.<br>";
    
    if (count($all) > 0) {
        echo "<pre>";
        print_r($all);
        echo "</pre>";
    } else {
        echo "The table is EMPTY.<br>";
        
        // Try a test insert if empty
        echo "Attempting a temporary test insert...<br>";
        $pdo->exec("INSERT INTO testimonials (student_name, testimonial_text) VALUES ('DEBUG_TEST', 'This is a debug entry to check persistence.')");
        echo "Insert command finished. Refreshing...<br>";
        
        $new_stmt = $pdo->query("SELECT * FROM testimonials");
        $new_all = $new_stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Now found " . count($new_all) . " rows.<br>";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "<br>";
}

// 3. Check Session
session_start();
echo "--- Session Debug ---<br>";
echo "Session Status: " . session_status() . "<br>";
echo "Admin ID in Session: " . ($_SESSION['admin_id'] ?? 'NOT SET') . "<br>";
?>
