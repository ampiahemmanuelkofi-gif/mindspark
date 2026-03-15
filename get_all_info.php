<?php
require_once 'config/db.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    file_put_contents("c:/xampp/htdocs/mind/all_tables.txt", implode("\n", $tables));
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("DESCRIBE $table");
        $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        file_put_contents("c:/xampp/htdocs/mind/{$table}_columns.txt", implode("\n", $cols));
    }
} catch (Exception $e) {
    file_put_contents("c:/xampp/htdocs/mind/db_error.txt", $e->getMessage());
}
?>
