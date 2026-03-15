<?php
/**
 * Session Management
 * MindSpark Courses Platform
 */

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    session_start();
}

// Load helper functions
require_once dirname(__FILE__) . '/functions.php';

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check for inactivity timeout (10 minutes = 600 seconds)
$timeout_duration = 600;

if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
        // Last request was more than 10 minutes ago
        session_unset();
        session_destroy();
        
        // Redirect to login page with timeout flag
        header('Location: /mind/login.php?timeout=1');
        exit;
    }
    
    // Update last activity time stamp
    $_SESSION['last_activity'] = time();
} elseif (isset($_SESSION['user_id']) && !isset($_SESSION['user_role'])) {
    // Invalid session state (e.g. half-logged in or leftover session data)
    session_unset();
    session_destroy();
}
