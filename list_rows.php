<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT id, student_name, is_active, featured FROM testimonials");
while ($row = $stmt->fetch()) {
    echo "ID:{$row['id']} | NAME:{$row['student_name']} | ACTIVE:{$row['is_active']} | FEAT:{$row['featured']}\n";
}
?>
