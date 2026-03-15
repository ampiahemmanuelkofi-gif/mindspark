<?php
require_once 'config/db.php';
$pdo->exec("INSERT INTO testimonials (student_name, student_role, testimonial_text, rating, avatar_initials, featured, is_active) VALUES 
('Ahmed Al-Mansouri', 'Marketing Manager', 'MindSpark is great.', 5, 'A', 1, 1),
('Sarah Johnson', 'Designer', 'Loved the course.', 5, 'S', 1, 1),
('Michael Chen', 'Developer', 'Highly recommend.', 5, 'M', 1, 1)");
echo "SAMPLES_ADDED";
?>
