<?php
require_once 'config/db.php';
try {
    // Drop and recreate to be absolutely sure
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

    // Insert samples
    $pdo->exec("INSERT INTO testimonials (student_name, student_role, testimonial_text, rating, avatar_initials, featured) VALUES 
    ('Ahmed Al-Mansouri', 'Marketing Manager, Dubai', 'The AI Tools course completely transformed how I work.', 5, 'A', 1),
    ('Sarah Johnson', 'Freelance Designer', 'MindSpark\'s Graphic Design course gave me the skills.', 5, 'S', 1),
    ('Michael Chen', 'Software Developer', 'World-class instructors, always up-to-date content.', 5, 'M', 1)");
    
    echo "TABLE RE-INITIALIZED SUCCESSFULLY";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
