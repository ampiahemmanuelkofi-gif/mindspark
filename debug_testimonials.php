<?php
require_once 'config/db.php';
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM testimonials");
    $count = $stmt->fetchColumn();
    echo "Total testimonials in DB: " . $count . "\n";
    
    $stmt = $pdo->query("SELECT * FROM testimonials");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
