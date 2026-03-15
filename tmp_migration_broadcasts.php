<?php
/**
 * Migration - Broadcast System
 */
require 'config/db.php';
global $pdo;

try {
    $pdo->beginTransaction();

    // 1. Broadcasts table
    $sql1 = "CREATE TABLE IF NOT EXISTS broadcasts (
        id BIGINT(20) UNSIGNED PRIMARY KEY AUTO_INCREMENT,
        sender_id BIGINT(20) UNSIGNED NOT NULL,
        course_id BIGINT(20) UNSIGNED NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql1);

    // 2. Broadcast Reads table (to track who saw what)
    $sql2 = "CREATE TABLE IF NOT EXISTS broadcast_reads (
        broadcast_id BIGINT(20) UNSIGNED NOT NULL,
        user_id BIGINT(20) UNSIGNED NOT NULL,
        read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (broadcast_id, user_id),
        FOREIGN KEY (broadcast_id) REFERENCES broadcasts(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql2);

    $pdo->commit();
    echo "SUCCESS: Broadcast tables created.\n";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
