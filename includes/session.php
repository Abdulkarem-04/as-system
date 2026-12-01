<?php
/**
 * Session Management System
 */

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Lax');
    
    session_start();
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role_id']);
}

// Get current user ID
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user role ID
function get_current_role_id() {
    return $_SESSION['role_id'] ?? null;
}

// Get current user role name
function get_current_role_name() {
    return $_SESSION['role_name'] ?? 'GUEST';
}

// Get remaining session time
function get_session_time_remaining() {
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
        return SESSION_TIMEOUT;
    }
    
    $elapsed = time() - $_SESSION['last_activity'];
    $remaining = SESSION_TIMEOUT - $elapsed;
    
    $_SESSION['last_activity'] = time();
    
    return max(0, $remaining);
}

// Format session time
function format_session_time_remaining() {
    $seconds = get_session_time_remaining();
    
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    
    if ($hours > 0) {
        return sprintf("%d hour%s %d min", $hours, $hours > 1 ? 's' : '', $minutes);
    } else {
        return sprintf("%d minute%s", $minutes, $minutes != 1 ? 's' : '');
    }
}

// Initialize session security
function init_session_security() {
    if (!isset($_SESSION['user_agent'])) {
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['last_activity'] = time();
    }
    return true;
}

// Check if session expiring soon
function is_session_expiring_soon($threshold_minutes = 15) {
    $remaining = get_session_time_remaining();
    return $remaining > 0 && $remaining < ($threshold_minutes * 60);
}
?>
