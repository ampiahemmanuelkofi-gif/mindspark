<?php
require_once 'config/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM testimonials");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "--- TABLE CONTENT ---\n";
    foreach ($rows as $row) {
        print_r($row);
    }
    echo "--- END CONTENT ---\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
