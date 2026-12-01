<?php
/**
 * Header Component - AS System v2.0
 * Clean, minimal, Perplexity-inspired design
 * Separated CLINIC_STAFF and CLINIC_ADMIN navigation
 */

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/../config/constants.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role_name'] ?? 'GUEST';
$user_email = $_SESSION['email'] ?? '';

// Get user initials for avatar
$user_initials = 'ST';
if ($user_email) {
    $email_parts = explode('@', $user_email);
    $name_part = $email_parts[0];
    $user_initials = strtoupper(substr($name_part, 0, 2));
}

// Get current page for active nav
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AIU Healthcare Appointment System">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/styles.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23F59E0B' stroke-width='2'><polyline points='22 12 18 12 15 21 9 3 6 12 2 12'/></svg>">
</head>
<body>
    <!-- Skip to main content -->
    <a href="#main-content" class="skip-to-main">Skip to main content</a>

    <!-- Header -->
    <header class="header">
        <div class="header-content">
            
            <!-- Brand -->
            <a href="<?php echo BASE_URL; ?>/index.php" class="header-brand">
                <?php echo render_icon('activity'); ?>
                <span>AiU Healthcare</span>
            </a>

            <?php if ($is_logged_in): ?>
                <!-- Desktop Navigation -->
                <nav class="header-nav">
                    <?php if (in_array($user_role, ['STUDENT', 'STAFF'])): ?>
                        <!-- Patient Nav -->
                        <a href="<?php echo BASE_URL; ?>/patient/dashboard.php" 
                           class="header-nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('home'); ?>
                            <span>Dashboard</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/patient/browse_slots.php" 
                           class="header-nav-link <?php echo ($current_page === 'browse_slots.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('calendar'); ?>
                            <span>Book</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/patient/appointments.php" 
                           class="header-nav-link <?php echo ($current_page === 'appointments.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('clipboard'); ?>
                            <span>Appointments</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/patient/medical_records.php" 
                           class="header-nav-link <?php echo ($current_page === 'medical_records.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('file-text'); ?>
                            <span>Records</span>
                        </a>

                    <?php elseif (in_array($user_role, ['DOCTOR', 'MENTAL_HEALTH_PROVIDER'])): ?>
                        <!-- Provider Nav -->
                        <a href="<?php echo BASE_URL; ?>/provider/dashboard.php" 
                           class="header-nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('home'); ?>
                            <span>Dashboard</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/provider/appointments.php" 
                           class="header-nav-link <?php echo ($current_page === 'appointments.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('calendar'); ?>
                            <span>Appointments</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/provider/schedule.php" 
                           class="header-nav-link <?php echo ($current_page === 'schedule.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('clock'); ?>
                            <span>Schedule</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/provider/consultations.php" 
                           class="header-nav-link <?php echo ($current_page === 'consultations.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('clipboard'); ?>
                            <span>Consultations</span>
                        </a>

                    <?php elseif ($user_role === 'CLINIC_STAFF'): ?>
                        <!-- Clinic Staff Nav (Front Desk) -->
                        <a href="<?php echo BASE_URL; ?>/admin/staff_dashboard.php" 
                           class="header-nav-link <?php echo ($current_page === 'staff_dashboard.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('clipboard-check'); ?>
                            <span>Check-in Queue</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/walk_in.php" 
                           class="header-nav-link <?php echo ($current_page === 'walk_in.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('user-plus'); ?>
                            <span>Walk-in</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/appointment_management.php" 
                           class="header-nav-link <?php echo ($current_page === 'appointment_management.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('calendar'); ?>
                            <span>Appointments</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/admin_dashboard.php" 
                           class="header-nav-link <?php echo ($current_page === 'admin_dashboard.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('home'); ?>
                            <span>Overview</span>
                        </a>

                    <?php elseif ($user_role === 'CLINIC_ADMIN'): ?>
                        <!-- Clinic Admin Nav (Full Access) -->
                        <a href="<?php echo BASE_URL; ?>/admin/admin_dashboard.php" 
                           class="header-nav-link <?php echo ($current_page === 'admin_dashboard.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('home'); ?>
                            <span>Dashboard</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/appointment_management.php" 
                           class="header-nav-link <?php echo ($current_page === 'appointment_management.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('calendar'); ?>
                            <span>Appointments</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/users.php" 
                           class="header-nav-link <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('users'); ?>
                            <span>Users</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/reports.php" 
                           class="header-nav-link <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('bar-chart'); ?>
                            <span>Reports</span>
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/audit_logs.php" 
                           class="header-nav-link <?php echo ($current_page === 'audit_logs.php') ? 'active' : ''; ?>">
                            <?php echo render_icon('file-text'); ?>
                            <span>Logs</span>
                        </a>
                    <?php endif; ?>
                </nav>

                <!-- Right Actions -->
                <div class="header-actions">
                    <!-- User Dropdown -->
                    <div class="dropdown" id="userDropdown">
                        <button class="user-profile dropdown-toggle" type="button">
                            <div class="user-avatar"><?php echo $user_initials; ?></div>
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars(explode('@', $user_email)[0]); ?></div>
                                <div class="user-role"><?php echo htmlspecialchars(str_replace('_', ' ', $user_role)); ?></div>
                            </div>
                            <?php echo render_icon('chevron-down'); ?>
                        </button>
                        
                        <div class="dropdown-menu">
                            <div class="dropdown-item" style="opacity: 0.7; pointer-events: none;">
                                <small>Signed in as</small><br>
                                <strong><?php echo htmlspecialchars($user_email); ?></strong>
                            </div>
                            <div class="dropdown-divider"></div>
                            
                            <?php if (in_array($user_role, ['STUDENT', 'STAFF'])): ?>
                                <a class="dropdown-item" href="<?php echo BASE_URL; ?>/patient/profile.php">
                                    <?php echo render_icon('user'); ?>
                                    <span>My Profile</span>
                                </a>
                            <?php endif; ?>
                            
                            <a class="dropdown-item" href="<?php echo BASE_URL; ?>/auth/password_reset.php">
                                <?php echo render_icon('lock'); ?>
                                <span>Change Password</span>
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item danger" href="<?php echo BASE_URL; ?>/auth/logout.php">
                                <?php echo render_icon('log-out'); ?>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>

                    <!-- Mobile Menu Toggle -->
                    <button class="menu-toggle" id="mobileMenuToggle" type="button">
                        <?php echo render_icon('menu'); ?>
                    </button>
                </div>

            <?php else: ?>
                <!-- Guest Actions -->
                <div class="header-actions">
                    <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-ghost">
                        <?php echo render_icon('log-in'); ?>
                        <span>Login</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/auth/register.php" class="btn btn-primary">
                        <?php echo render_icon('user-plus'); ?>
                        <span>Register</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($is_logged_in): ?>
        <!-- Mobile Sidebar -->
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <aside class="mobile-sidebar" id="mobileSidebar">
            <div class="mobile-sidebar-header">
                <h3>Navigation</h3>
                <button class="btn-icon" id="closeMobileSidebar" type="button">
                    <?php echo render_icon('x'); ?>
                </button>
            </div>
            
            <nav class="mobile-nav">
                <?php if (in_array($user_role, ['STUDENT', 'STAFF'])): ?>
                    <!-- Patient Mobile Nav -->
                    <a href="<?php echo BASE_URL; ?>/patient/dashboard.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('home'); ?>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/patient/browse_slots.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'browse_slots.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('calendar'); ?>
                        <span>Book Appointment</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/patient/appointments.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'appointments.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('clipboard'); ?>
                        <span>My Appointments</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/patient/medical_records.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'medical_records.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('file-text'); ?>
                        <span>Medical Records</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/patient/profile.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'profile.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('user'); ?>
                        <span>My Profile</span>
                    </a>

                <?php elseif (in_array($user_role, ['DOCTOR', 'MENTAL_HEALTH_PROVIDER'])): ?>
                    <!-- Provider Mobile Nav -->
                    <a href="<?php echo BASE_URL; ?>/provider/dashboard.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('home'); ?>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/provider/appointments.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'appointments.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('calendar'); ?>
                        <span>Appointments</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/provider/schedule.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'schedule.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('clock'); ?>
                        <span>My Schedule</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/provider/consultations.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'consultations.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('clipboard'); ?>
                        <span>Consultations</span>
                    </a>

                <?php elseif ($user_role === 'CLINIC_STAFF'): ?>
                    <!-- Clinic Staff Mobile Nav -->
                    <a href="<?php echo BASE_URL; ?>/admin/staff_dashboard.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'staff_dashboard.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('clipboard-check'); ?>
                        <span>Check-in Queue</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/walk_in.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'walk_in.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('user-plus'); ?>
                        <span>Walk-in Registration</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/appointment_management.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'appointment_management.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('calendar'); ?>
                        <span>All Appointments</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/admin_dashboard.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'admin_dashboard.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('home'); ?>
                        <span>Overview</span>
                    </a>

                <?php elseif ($user_role === 'CLINIC_ADMIN'): ?>
                    <!-- Clinic Admin Mobile Nav -->
                    <a href="<?php echo BASE_URL; ?>/admin/admin_dashboard.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'admin_dashboard.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('home'); ?>
                        <span>Admin Dashboard</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/appointment_management.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'appointment_management.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('calendar'); ?>
                        <span>Appointments</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/users.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('users'); ?>
                        <span>User Management</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/reports.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('bar-chart'); ?>
                        <span>Reports</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/audit_logs.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'audit_logs.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('file-text'); ?>
                        <span>Audit Logs</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/walk_in.php" 
                       class="mobile-nav-link <?php echo ($current_page === 'walk_in.php') ? 'active' : ''; ?>">
                        <?php echo render_icon('user-plus'); ?>
                        <span>Walk-in Registration</span>
                    </a>
                <?php endif; ?>
            </nav>
        </aside>
    <?php endif; ?>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="container" style="padding-top: calc(64px + var(--space-lg));">
            <?php echo display_flash_message(); ?>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <main id="main-content" class="<?php echo $is_logged_in ? 'main-wrapper' : 'container'; ?>">
        <?php if ($is_logged_in): ?>
        <div class="main-content">
        <?php endif; ?>
