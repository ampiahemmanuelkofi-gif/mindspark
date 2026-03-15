<?php
require_once 'c:/xampp/htdocs/mind/config/db.php';
$pdo->exec("DROP TABLE IF EXISTS testimonials");
$pdo->exec("CREATE TABLE testimonials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_name VARCHAR(255) NOT NULL,
    student_role VARCHAR(255) DEFAULT 'Student',
    testimonial_text TEXT NOT NULL,
    rating INT DEFAULT 5,
    avatar_initials VARCHAR(5),
    is_active TINYINT(1) DEFAULT 1,
    featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "TABLE_RECREATED_CLEANLY";
?>
