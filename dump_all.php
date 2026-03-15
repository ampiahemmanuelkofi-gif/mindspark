<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT id, student_name FROM testimonials");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $r) {
    echo "ID:{$r['id']} | Name:{$r['student_name']}\n";
}
?>
