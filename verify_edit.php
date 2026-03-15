<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT student_name FROM testimonials WHERE id=3");
$name = $stmt->fetchColumn();
echo "NAME_IN_DB: " . $name . "\n";
?>
