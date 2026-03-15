<?php
require_once 'config/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM gallery_items LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    file_put_contents("c:/xampp/htdocs/mind/gallery_sample.txt", print_r($row, true));
} catch (Exception $e) {
    file_put_contents("c:/xampp/htdocs/mind/gallery_sample_error.txt", $e->getMessage());
}
?>
