<?php
require_once 'config/db.php';
$stmt = $pdo->query("DESCRIBE users");
$cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
file_put_contents('tmp_cols_list.txt', implode("\n", $cols));
?>
