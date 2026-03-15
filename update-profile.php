<?php
/**
 * Update Profile Logic
 */

require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $bio = $_POST['bio'] ?? '';
    $expertise = $_POST['expertise'] ?? '';
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Determine redirect target based on user role
    $redirect_url = 'student-profile.php';
    if (isset($_SESSION['user_role'])) {
        if ($_SESSION['user_role'] === 'instructor') {
            $redirect_url = 'instructor-profile.php';
        } elseif ($_SESSION['user_role'] === 'admin') {
            $redirect_url = '/mind/admin/index.php';
        }
    }

    // Basic validation
    if (empty($name) || empty($email)) {
        $_SESSION['error'] = "Name and email are required.";
        header("Location: " . $redirect_url);
        exit;
    }

    try {
        // Email uniqueness check
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = "This email is already registered by another user.";
            header("Location: " . $redirect_url);
            exit;
        }

        // Update name, email, phone, bio, and expertise
        $sql = "UPDATE users SET name = :name, email = :email, phone = :phone, bio = :bio, expertise = :expertise WHERE id = :id";
        $params = [
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':bio' => $bio,
            ':expertise' => $expertise,
            ':id' => $user_id
        ];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Update session name and email
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;

        // Update password if provided
        if (!empty($password)) {
            if ($password !== $confirm_password) {
                $_SESSION['error'] = "Passwords do not match.";
                header("Location: " . $redirect_url);
                exit;
            }
            
            if (strlen($password) < 6) {
                $_SESSION['error'] = "Password must be at least 6 characters.";
                header("Location: " . $redirect_url);
                exit;
            }

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmt->execute([':password' => $hashed_password, ':id' => $user_id]);
        }

        $_SESSION['success'] = "Profile updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
    }

    header("Location: " . $redirect_url);
    exit;
} else {
    // Default fallback if not POST
    $redirect_url = 'student-profile.php';
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'instructor') {
        $redirect_url = 'instructor-profile.php';
    }
    header("Location: " . $redirect_url);
    exit;
}
