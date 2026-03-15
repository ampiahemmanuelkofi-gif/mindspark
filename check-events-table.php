<?php
/**
 * Check Events Table Structure
 */

try {
    $pdo = new PDO('mysql:host=localhost;dbname=mindspark_db', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "Checking if events table exists...\n";
    
    $columns = $pdo->query("DESCRIBE events")->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($columns)) {
        echo "✗ Events table is empty or doesn't exist\n";
    } else {
        echo "✓ Events table exists with the following columns:\n";
        foreach ($columns as $col) {
            echo "  • " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
