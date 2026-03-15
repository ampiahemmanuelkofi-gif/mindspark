<?php
require_once 'config/db.php';
$stmt = $pdo->query("DESCRIBE courses");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "COURSES COLUMNS:\n";
print_r($columns);

$stmt = $pdo->query("DESCRIBE gallery_items");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "\nGALLERY_ITEMS COLUMNS:\n";
print_r($columns);

$stmt = $pdo->query("DESCRIBE hero_sections");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "\nHERO_SECTIONS COLUMNS:\n";
print_r($columns);
?>
