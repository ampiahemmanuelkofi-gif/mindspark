<?php
require_once 'config/db.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $name = "Test User";
    $role = "Tester";
    $text = "This is a test testimonial.";
    $rating = 5;
    $featured = 1;
    $initials = "T";

    $stmt = $pdo->prepare("INSERT INTO testimonials (student_name, student_role, testimonial_text, rating, avatar_initials, featured) VALUES (?, ?, ?, ?, ?, ?)");
    $res = $stmt->execute([$name, $role, $text, $rating, $initials, $featured]);
    
    if ($res) {
        echo "Insert SUCCESS! New ID: " . $pdo->lastInsertId();
    } else {
        echo "Insert FAILED!";
        print_r($stmt->errorInfo());
    }
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage();
}
?>
