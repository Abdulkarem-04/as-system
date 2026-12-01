<?php
session_start();
require_once '../config/db.php';
require_once '../includes/audit_log.php';

// Log logout event before destroying session
if (isset($_SESSION['user_id'])) {
    log_audit(
        $_SESSION['user_id'], 
        'AUTH_LOGOUT', 
        'users', 
        $_SESSION['user_id'], 
        'User logged out'
    );
}

// Destroy all session data
$_SESSION = [];

// Delete session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to login with success message
session_start();
$_SESSION['flash_message'] = 'You have been successfully logged out.';
$_SESSION['flash_type'] = 'success';
header('Location: login.php');
exit();
?>
