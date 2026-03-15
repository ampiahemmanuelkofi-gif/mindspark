<?php
require_once 'config/db.php';
$tables = ['courses', 'gallery_items', 'hero_sections'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        file_put_contents("c:/xampp/htdocs/mind/{$table}_cols.txt", implode("\n", $cols));
    } catch (Exception $e) {
        file_put_contents("c:/xampp/htdocs/mind/{$table}_error.txt", $e->getMessage());
    }
}
?>
