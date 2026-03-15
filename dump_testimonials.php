<?php
require_once 'config/db.php';
$rows = $pdo->query("SELECT * FROM testimonials")->fetchAll();
echo json_encode($rows, JSON_PRETTY_PRINT);
?>
