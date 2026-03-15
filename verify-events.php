<?php
/**
 * Verify Events Table and Query
 */

try {
    $pdo = new PDO('mysql:host=localhost;dbname=mindspark_db', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Test the exact query from events.php line 38
    $events = $pdo->query("SELECT * FROM events ORDER BY start_time DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "✓ Events table query successful!\n";
    echo "✓ Found " . count($events) . " events\n";
    echo "\nTable structure verified:\n";
    
    // Get table columns
    $columns = $pdo->query("DESCRIBE events")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  • " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
