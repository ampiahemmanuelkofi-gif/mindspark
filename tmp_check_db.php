<?php
require_once 'config/db.php';
$stmt = $pdo->query("DESCRIBE users");
$cols = $stmt->fetchAll();
foreach($cols as $col) {
    echo $col['Field'] . "\n";
}
?>
