<?php
require_once 'config/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM testimonials");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "COUNT: " . count($rows) . "\n";
    foreach ($rows as $row) {
        echo "ID: " . $row['id'] . " | Name: " . $row['student_name'] . " | Featured: " . $row['featured'] . " | Active: " . $row['is_active'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
