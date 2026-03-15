<?php
/**
 * Database Update Script - Adds missing columns and tables
 */

try {
    $pdo = new PDO('mysql:host=localhost;dbname=mindspark_db', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // 1. Create the events table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS events (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        event_date DATETIME NOT NULL,
        location VARCHAR(255),
        capacity INT,
        registration_link TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_event_date (event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    echo "✓ Events table ready\n";
    
    // 2. Add missing columns to posts table for blog builder
    $columnsToAdd = [
        'meta_title' => "ALTER TABLE posts ADD COLUMN meta_title VARCHAR(255) DEFAULT '' AFTER featured_image",
        'meta_description' => "ALTER TABLE posts ADD COLUMN meta_description TEXT DEFAULT '' AFTER meta_title"
    ];
    
    $result = $pdo->query("DESCRIBE posts");
    $existingColumns = [];
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['Field'];
    }
    
    foreach ($columnsToAdd as $colName => $alterSql) {
        if (!in_array($colName, $existingColumns)) {
            $pdo->exec($alterSql);
            echo "✓ Added column: {$colName}\n";
        } else {
            echo "✓ Column already exists: {$colName}\n";
        }
    }
    
    echo "\n✓ Database updated successfully!\n";
    echo "✓ Blog builder is ready to use!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
