<?php
require_once 'config/db.php';
$cols = ['name', 'email', 'phone', 'role', 'is_admin', 'is_instructor'];
foreach ($cols as $col) {
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE '$col'");
    echo "$col: " . ($stmt->rowCount() > 0 ? "EXISTS" : "MISSING") . "\n";
}
?>
