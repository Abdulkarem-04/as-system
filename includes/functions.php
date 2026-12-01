<?php
// Utility Functions for AS System

// Format datetime for display
function format_datetime($datetime, $format = 'F j, Y, g:i A') {
    if (!$datetime) return 'N/A';
    return date($format, strtotime($datetime));
}

// Format date only
function format_date($date, $format = 'F j, Y') {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}

// Format time only
function format_time($time, $format = 'g:i A') {
    if (!$time) return 'N/A';
    return date($format, strtotime($time));
}

// Get status badge HTML with icon
function get_status_badge($status) {
    $badges = [
        'CONFIRMED' => '<span class="badge badge-success">' . render_icon('check-circle', 'icon-sm') . ' Confirmed</span>',
        'PENDING' => '<span class="badge badge-warning">' . render_icon('clock', 'icon-sm') . ' Pending</span>',
        'CHECKED_IN' => '<span class="badge badge-info">' . render_icon('user-check', 'icon-sm') . ' Checked In</span>',
        'COMPLETED' => '<span class="badge badge-secondary">' . render_icon('check-square', 'icon-sm') . ' Completed</span>',
        'CANCELLED' => '<span class="badge badge-danger">' . render_icon('x-circle', 'icon-sm') . ' Cancelled</span>',
        'NO_SHOW' => '<span class="badge badge-dark">' . render_icon('user-x', 'icon-sm') . ' No Show</span>',
        'RESCHEDULED' => '<span class="badge badge-primary">' . render_icon('calendar', 'icon-sm') . ' Rescheduled</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge badge-light">' . $status . '</span>';
}

// Get role name from role ID
function get_role_name($role_id) {
    global $ROLE_NAMES;
    return $ROLE_NAMES[$role_id] ?? 'UNKNOWN';
}

// Calculate age from date of birth
function calculate_age($date_of_birth) {
    if (!$date_of_birth) return null;
    $dob = new DateTime($date_of_birth);
    $now = new DateTime();
    return $dob->diff($now)->y;
}

// Generate unique reference ID for appointments
function generate_reference_id($prefix = 'APT') {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// Redirect with message
function redirect_with_message($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit();
}


/**
 * Set a flash message to be displayed on next page load
 * 
 * @param string $message The message to display
 * @param string $type Message type: 'success', 'danger', 'warning', 'info'
 */
function set_flash_message($message, $type = 'info') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Display flash message (alert)
 * Flash messages are stored in session and displayed once
 * 
 * @return string HTML for the alert, or empty string if no message
 */
function display_flash_message() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['flash_message'])) {
        return '';
    }
    
    // Handle both old string format and new array format
    if (is_string($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = 'info';
    } else {
        $message = $_SESSION['flash_message']['message'] ?? '';
        $type = $_SESSION['flash_message']['type'] ?? 'info';
    }
    
    // Clear the flash message
    unset($_SESSION['flash_message']);
    
    // Map types to alert classes and icons
    $alert_classes = [
        'success' => 'alert-success',
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
        'secondary' => 'alert-secondary'
    ];
    
    $icons = [
        'success' => 'check-circle',
        'danger' => 'x-circle',
        'warning' => 'alert-triangle',
        'info' => 'info',
        'secondary' => 'info'
    ];
    
    $alert_class = $alert_classes[$type] ?? 'alert-info';
    $icon = $icons[$type] ?? 'info';
    
    // Build alert HTML
    $html = '<div class="alert ' . $alert_class . '">';
    $html .= render_icon($icon) . ' ';
    $html .= '<span>' . htmlspecialchars($message) . '</span>';
    $html .= '<button type="button" class="alert-close" onclick="this.parentElement.style.display=\'none\'">';
    $html .= render_icon('x');
    $html .= '</button>';
    $html .= '</div>';
    
    return $html;
}



// Check if booking window is valid (0-28 days)
function is_valid_booking_date($appointment_date) {
    $today = new DateTime();
    $appointment = new DateTime($appointment_date);
    $diff = $today->diff($appointment)->days;
    
    // Check if future date
    if ($appointment < $today) {
        return ['valid' => false, 'message' => 'Cannot book appointments in the past'];
    }
    
    // Check max booking window (28 days)
    if ($diff > BOOKING_MAX_DAYS) {
        return ['valid' => false, 'message' => 'Cannot book more than 4 weeks ahead'];
    }
    
    return ['valid' => true, 'message' => 'Valid booking date'];
}

// Format phone number (Malaysia format)
function format_phone($phone) {
    if (!$phone) return 'N/A';
    
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Format: +60 12-345-6789 or 012-345-6789
    if (strlen($phone) === 10) {
        return substr($phone, 0, 3) . '-' . substr($phone, 3, 3) . '-' . substr($phone, 6);
    }
    
    return $phone;
}

// Pagination helper
function generate_pagination($total_records, $records_per_page, $current_page, $base_url) {
    $total_pages = ceil($total_records / $records_per_page);
    
    if ($total_pages <= 1) return '';
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($current_page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page - 1) . '">' . render_icon('chevron-left', 'icon-sm') . ' Previous</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">' . render_icon('chevron-left', 'icon-sm') . ' Previous</span></li>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i == $current_page) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
        }
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page + 1) . '">Next ' . render_icon('chevron-right', 'icon-sm') . '</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Next ' . render_icon('chevron-right', 'icon-sm') . '</span></li>';
    }
    
    $html .= '</ul></nav>';
    return $html;
}

// Log activity (helper for audit_log.php)
function log_activity($user_id, $event_type, $table_name = null, $record_id = null, $details = null, $old_value = null, $new_value = null) {
    global $conn;
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    
    $sql = "INSERT INTO audit_logs (user_id, event_type, table_name, record_id, details, old_value, new_value, ip_address) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "issis sss",
        $user_id,
        $event_type,
        $table_name,
        $record_id,
        $details,
        $old_value,
        $new_value,
        $ip_address
    );
    
    return $stmt->execute();
}
?>
