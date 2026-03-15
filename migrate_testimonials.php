<?php
require_once 'config/db.php';
try {
    $sql = file_get_contents('testimonials-table.sql');
    $pdo->exec($sql);
    echo "SQL executed successfully!";
} catch (PDOException $e) {
    echo "Error executing SQL: " . $e->getMessage();
}
?>
