<?php
require_once 'config/db.php';

function table_info($pdo, $table) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "TABLE $table: " . implode(", ", $cols) . "\n";
    } catch (Exception $e) {
        echo "TABLE $table ERROR: " . $e->getMessage() . "\n";
    }
}

table_info($pdo, 'courses');
table_info($pdo, 'gallery_items');
table_info($pdo, 'hero_sections');
?>
