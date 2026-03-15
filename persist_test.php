<?php
require_once 'config/db.php';
$stmt = $pdo->prepare("INSERT INTO testimonials (student_name, student_role, testimonial_text, rating, avatar_initials, featured, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
$stmt->execute(['STAY_TEST', 'Tester', 'Persistence check', 5, 'S', 1]);
echo "INSERTED STAY_TEST. ID: " . $pdo->lastInsertId() . "\n";

$s = $pdo->query("SELECT id, student_name FROM testimonials");
while($r = $s->fetch()) {
    echo "ID:" . $r['id'] . " NAME:" . $r['student_name'] . "\n";
}
?>
