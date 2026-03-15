<?php
/**
 * User Logout - MindSpark Courses Platform
 */

require_once 'config/db.php';
require_once 'includes/session.php';

// Revoke remember-me token if present
if (isset($_COOKIE['remember_me_token'])) {
    $parts = explode(':', $_COOKIE['remember_me_token'], 2);
    if (count($parts) === 2) {
        $selector = $parts[0];
        // Delete the token row using the selector (no need to hash-verify, just revoke)
        $pdo->prepare("DELETE FROM auth_tokens WHERE selector = ?")->execute([$selector]);
    }

    // Expire the cookie immediately
    setcookie('remember_me_token', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to homepage
header('Location: /mind/index.php');
exit;
