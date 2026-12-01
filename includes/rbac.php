<?php
/**
 * Role-Based Access Control (RBAC) System
 * Enhanced with proper routing and role-specific navigation
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/constants.php';

// Check if user is authenticated
function check_auth($redirect = true) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id'])) {
        if ($redirect) {
            $_SESSION['flash_message'] = 'Please log in to access this page.';
            $_SESSION['flash_type'] = 'warning';
            header('Location: ' . BASE_URL . '/auth/login.php');
            exit();
        }
        return false;
    }
    
    return true;
}

// Check if user has one of the allowed roles
function check_role($allowed_roles, $redirect = true) {
    if (!check_auth($redirect)) {
        return false;
    }
    
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    $current_role = $_SESSION['role_id'] ?? null;
    
    if (!in_array($current_role, $allowed_roles)) {
        if ($redirect) {
            $_SESSION['flash_message'] = 'You do not have permission to access this page.';
            $_SESSION['flash_type'] = 'danger';
            
            // Redirect to their correct dashboard instead of index
            redirect_to_dashboard();
        }
        return false;
    }
    
    return true;
}

// Get the dashboard URL for a specific role
function get_dashboard_url($role_id = null) {
    if ($role_id === null) {
        $role_id = $_SESSION['role_id'] ?? null;
    }
    
    switch ($role_id) {
        case ROLE_STUDENT:
        case ROLE_STAFF:
            return BASE_URL . '/patient/dashboard.php';
        
        case ROLE_DOCTOR:
        case ROLE_MENTAL_HEALTH_PROVIDER:
            return BASE_URL . '/provider/dashboard.php';
        
        case ROLE_CLINIC_STAFF:
            return BASE_URL . '/admin/staff_dashboard.php'; // Staff go to check-in queue
        
        case ROLE_CLINIC_ADMIN:
            return BASE_URL . '/admin/admin_dashboard.php'; // Admin go to admin dashboard
        
        default:
            return BASE_URL . '/index.php';
    }
}

// Redirect to appropriate dashboard
function redirect_to_dashboard() {
    $role_id = $_SESSION['role_id'] ?? null;
    
    if ($role_id === null) {
        // No role, redirect to landing page
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
    
    $dashboard_url = get_dashboard_url($role_id);
    header('Location: ' . $dashboard_url);
    exit();
}

// Get role-specific welcome message
function get_role_welcome_message($role_id = null) {
    if ($role_id === null) {
        $role_id = $_SESSION['role_id'] ?? null;
    }
    
    $user_name = $_SESSION['email'] ?? 'User';
    $name_part = explode('@', $user_name)[0];
    $friendly_name = ucfirst($name_part);
    
    switch ($role_id) {
        case ROLE_STUDENT:
            return "Welcome back, {$friendly_name}! Ready to manage your health appointments?";
        
        case ROLE_STAFF:
            return "Welcome back, {$friendly_name}! Your health is our priority.";
        
        case ROLE_DOCTOR:
            return "Welcome, Dr. {$friendly_name}! You have patients waiting for your care.";
        
        case ROLE_MENTAL_HEALTH_PROVIDER:
            return "Welcome, {$friendly_name}! Ready to support your clients today?";
        
        case ROLE_CLINIC_STAFF:
            return "Welcome, {$friendly_name}! Let's ensure smooth patient check-ins today.";
        
        case ROLE_CLINIC_ADMIN:
            return "Welcome, Admin {$friendly_name}! System overview at your fingertips.";
        
        default:
            return "Welcome to AIU Healthcare System!";
    }
}

// Get friendly role name
function get_friendly_role_name($role_id = null) {
    if ($role_id === null) {
        $role_id = $_SESSION['role_id'] ?? null;
    }
    
    switch ($role_id) {
        case ROLE_STUDENT:
            return 'Student';
        
        case ROLE_STAFF:
            return 'Staff Member';
        
        case ROLE_DOCTOR:
            return 'Doctor';
        
        case ROLE_MENTAL_HEALTH_PROVIDER:
            return 'Mental Health Provider';
        
        case ROLE_CLINIC_STAFF:
            return 'Clinic Staff';
        
        case ROLE_CLINIC_ADMIN:
            return 'Clinic Administrator';
        
        default:
            return 'Guest';
    }
}

// Check if user is accessing their correct dashboard area
function is_in_correct_area() {
    if (!check_auth(false)) {
        return false;
    }
    
    $role_id = $_SESSION['role_id'] ?? null;
    $current_path = $_SERVER['PHP_SELF'];
    
    switch ($role_id) {
        case ROLE_STUDENT:
        case ROLE_STAFF:
            return strpos($current_path, '/patient/') !== false;
        
        case ROLE_DOCTOR:
        case ROLE_MENTAL_HEALTH_PROVIDER:
            return strpos($current_path, '/provider/') !== false;
        
        case ROLE_CLINIC_STAFF:
        case ROLE_CLINIC_ADMIN:
            return strpos($current_path, '/admin/') !== false;
        
        default:
            return false;
    }
}

// Redirect if user is in wrong area
function enforce_correct_area() {
    if (!is_in_correct_area()) {
        $_SESSION['flash_message'] = 'Redirected to your dashboard.';
        $_SESSION['flash_type'] = 'info';
        redirect_to_dashboard();
    }
}

// Get role capabilities description
function get_role_capabilities($role_id = null) {
    if ($role_id === null) {
        $role_id = $_SESSION['role_id'] ?? null;
    }
    
    switch ($role_id) {
        case ROLE_STUDENT:
        case ROLE_STAFF:
            return [
                'Book and manage appointments',
                'View medical records',
                'Update profile information',
                'Receive appointment reminders'
            ];
        
        case ROLE_DOCTOR:
        case ROLE_MENTAL_HEALTH_PROVIDER:
            return [
                'Manage appointment schedule',
                'View patient records',
                'Create consultation notes',
                'Update availability'
            ];
        
        case ROLE_CLINIC_STAFF:
            return [
                'Check-in patients',
                'Register walk-in patients',
                'View and manage appointments',
                'Front desk operations'
            ];
        
        case ROLE_CLINIC_ADMIN:
            return [
                'Full user management',
                'Create and edit users',
                'System configuration',
                'Advanced reporting',
                'Audit log access',
                'All appointment management',
                'Walk-in registration'
            ];
        
        default:
            return [];
    }
}

// Get navigation items for role
function get_role_navigation($role_id = null) {
    if ($role_id === null) {
        $role_id = $_SESSION['role_id'] ?? null;
    }
    
    switch ($role_id) {
        case ROLE_STUDENT:
        case ROLE_STAFF:
            return [
                ['url' => BASE_URL . '/patient/dashboard.php', 'label' => 'Dashboard', 'icon' => 'home'],
                ['url' => BASE_URL . '/patient/browse_slots.php', 'label' => 'Book Appointment', 'icon' => 'calendar'],
                ['url' => BASE_URL . '/patient/appointments.php', 'label' => 'My Appointments', 'icon' => 'clipboard'],
                ['url' => BASE_URL . '/patient/medical_records.php', 'label' => 'Medical Records', 'icon' => 'file-text'],
                ['url' => BASE_URL . '/patient/profile.php', 'label' => 'My Profile', 'icon' => 'user']
            ];
        
        case ROLE_DOCTOR:
        case ROLE_MENTAL_HEALTH_PROVIDER:
            return [
                ['url' => BASE_URL . '/provider/dashboard.php', 'label' => 'Dashboard', 'icon' => 'home'],
                ['url' => BASE_URL . '/provider/appointments.php', 'label' => 'Appointments', 'icon' => 'calendar'],
                ['url' => BASE_URL . '/provider/schedule.php', 'label' => 'My Schedule', 'icon' => 'clock'],
                ['url' => BASE_URL . '/provider/consultations.php', 'label' => 'Consultations', 'icon' => 'clipboard']
            ];
        
        case ROLE_CLINIC_STAFF:
            // Front desk staff - focused on patient check-in and walk-ins
            return [
                ['url' => BASE_URL . '/admin/staff_dashboard.php', 'label' => 'Check-in Queue', 'icon' => 'clipboard-check'],
                ['url' => BASE_URL . '/admin/walk_in.php', 'label' => 'Walk-in Registration', 'icon' => 'user-plus'],
                ['url' => BASE_URL . '/admin/appointment_management.php', 'label' => 'All Appointments', 'icon' => 'calendar'],
                ['url' => BASE_URL . '/admin/admin_dashboard.php', 'label' => 'Overview', 'icon' => 'home']
            ];
        
        case ROLE_CLINIC_ADMIN:
            // Clinic administrators - full system access
            return [
                ['url' => BASE_URL . '/admin/admin_dashboard.php', 'label' => 'Admin Dashboard', 'icon' => 'home'],
                ['url' => BASE_URL . '/admin/appointment_management.php', 'label' => 'Appointments', 'icon' => 'calendar'],
                ['url' => BASE_URL . '/admin/users.php', 'label' => 'User Management', 'icon' => 'users'],
                ['url' => BASE_URL . '/admin/reports.php', 'label' => 'Reports', 'icon' => 'bar-chart'],
                ['url' => BASE_URL . '/admin/audit_logs.php', 'label' => 'Audit Logs', 'icon' => 'file-text'],
                ['url' => BASE_URL . '/admin/walk_in.php', 'label' => 'Walk-in Registration', 'icon' => 'user-plus']
            ];
        
        default:
            return [];
    }
}
?>
