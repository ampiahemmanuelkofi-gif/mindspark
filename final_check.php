<?php
require_once 'config/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM testimonials");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "COUNT: " . count($rows) . "\n";
    foreach($rows as $r) {
        echo "ID: {$r['id']} | Name: {$r['student_name']} | Active: {$r['is_active']} | Featured: {$r['featured']}\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
