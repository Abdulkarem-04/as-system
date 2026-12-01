<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_STAFF, ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Handle Check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkin'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    
    // Verify appointment exists and is CONFIRMED
    $sql_verify = "SELECT * FROM appointments WHERE appointment_id = ? AND status = 'CONFIRMED'";
    $stmt_verify = $conn->prepare($sql_verify);
    $stmt_verify->bind_param("i", $appointment_id);
    $stmt_verify->execute();
    $appointment = $stmt_verify->get_result()->fetch_assoc();
    
    if ($appointment) {
        // Update to CHECKED_IN
        $sql_update = "UPDATE appointments SET status = 'CHECKED_IN' WHERE appointment_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("i", $appointment_id);
        
        if ($stmt_update->execute()) {
            // Log status change
            $sql_history = "INSERT INTO appointment_status_history 
                           (appointment_id, old_status, new_status, changed_by, reason, changed_at)
                           VALUES (?, 'CONFIRMED', 'CHECKED_IN', ?, 'Patient checked in at front desk', NOW())";
            $stmt_history = $conn->prepare($sql_history);
            $stmt_history->bind_param("ii", $appointment_id, $user_id);
            $stmt_history->execute();
            
            log_audit($user_id, 'APPOINTMENT_CHECKIN', 'appointments', $appointment_id, 'Patient checked in');
            
            set_flash_message('Patient checked in successfully!', 'success');
        } else {
            set_flash_message('Failed to check in patient.', 'danger');
        }
    } else {
        set_flash_message('Appointment not found or already checked in.', 'warning');
    }
    header('Location: staff_dashboard.php');
    exit;
}

// Get today's appointments (all providers)
$sql_today = "SELECT a.*, 
                     pp.full_name as patient_name,
                     pp.phone as patient_phone,
                     hp.full_name as provider_name,
                     hp.specialization
              FROM appointments a
              JOIN patient_profiles pp ON a.patient_id = pp.patient_id
              JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
              WHERE DATE(a.appointment_datetime) = CURDATE()
              ORDER BY a.appointment_datetime ASC";
$stmt_today = $conn->prepare($sql_today);
$stmt_today->execute();
$today_appointments = $stmt_today->get_result();

// Get statistics
$sql_stats = "SELECT 
                COUNT(*) as total_today,
                SUM(CASE WHEN status = 'CONFIRMED' THEN 1 ELSE 0 END) as waiting,
                SUM(CASE WHEN status = 'CHECKED_IN' THEN 1 ELSE 0 END) as checked_in,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed
              FROM appointments 
              WHERE DATE(appointment_datetime) = CURDATE()";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// Get upcoming appointments (next 2 hours)
$sql_upcoming = "SELECT a.*, 
                        pp.full_name as patient_name,
                        hp.full_name as provider_name
                 FROM appointments a
                 JOIN patient_profiles pp ON a.patient_id = pp.patient_id
                 JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
                 WHERE a.appointment_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 2 HOUR)
                   AND a.status = 'CONFIRMED'
                 ORDER BY a.appointment_datetime ASC
                 LIMIT 10";
$stmt_upcoming = $conn->prepare($sql_upcoming);
$stmt_upcoming->execute();
$upcoming = $stmt_upcoming->get_result();

// NOW load header
$page_title = 'Staff Dashboard';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('clipboard-check'); ?>
        Staff Dashboard - Check-in Queue
    </h1>
    <p class="dashboard-subtitle">
        Manage patient check-ins and today's appointments
    </p>
    <div class="dashboard-date">
        <?php echo render_icon('calendar'); ?>
        <strong><?php echo date('l, F j, Y'); ?></strong>
        <span class="mx-sm">•</span>
        <?php echo render_icon('clock'); ?>
        <?php echo date('g:i A'); ?>
    </div>
</div>

<!-- Quick Stats -->
<div class="stats-grid mb-xl">
    <div class="stat-card stat-card-primary">
        <div class="stat-icon">
            <?php echo render_icon('calendar'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $stats['total_today']; ?></div>
            <div class="stat-label">Total Today</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-warning">
        <div class="stat-icon">
            <?php echo render_icon('user-check'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $stats['waiting']; ?></div>
            <div class="stat-label">Waiting Check-in</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-info">
        <div class="stat-icon">
            <?php echo render_icon('user-check'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $stats['checked_in']; ?></div>
            <div class="stat-label">Checked In</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-success">
        <div class="stat-icon">
            <?php echo render_icon('check-circle'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $stats['completed']; ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>
</div>

<!-- Main Content: Queue + Sidebar -->
<div class="staff-dashboard-layout">
    
    <!-- Left: Check-in Queue & All Appointments -->
    <div class="staff-main">
        
        <!-- Check-in Queue (Priority) -->
        <div class="card mb-xl">
            <div class="card-header-warning">
                <div class="queue-header">
                    <h2>
                        <?php echo render_icon('alert-circle'); ?>
                        Check-in Queue
                    </h2>
                    <span class="badge badge-dark"><?php echo $stats['waiting']; ?> waiting</span>
                </div>
            </div>
            
            <?php 
            // Reset pointer and filter for waiting patients
            $today_appointments->data_seek(0);
            $has_waiting = false;
            while ($apt = $today_appointments->fetch_assoc()) {
                if ($apt['status'] !== 'CONFIRMED') continue;
                $has_waiting = true;
                
                $is_overdue = strtotime($apt['appointment_datetime']) < time();
            ?>
                <div class="queue-item <?php echo $is_overdue ? 'queue-item-overdue' : ''; ?>">
                    <div class="queue-time">
                        <?php if ($is_overdue): ?>
                            <span class="badge badge-danger queue-overdue-badge">OVERDUE</span>
                        <?php endif; ?>
                        <div class="queue-time-value"><?php echo date('g:i', strtotime($apt['appointment_datetime'])); ?></div>
                        <div class="queue-time-period"><?php echo date('A', strtotime($apt['appointment_datetime'])); ?></div>
                    </div>
                    
                    <div class="queue-details">
                        <h4 class="queue-patient-name"><?php echo htmlspecialchars($apt['patient_name']); ?></h4>
                        <div class="queue-info-row">
                            <?php echo render_icon('user'); ?>
                            <strong>Provider:</strong> <?php echo htmlspecialchars($apt['provider_name']); ?>
                        </div>
                        <div class="queue-info-row">
                            <?php echo render_icon('tag'); ?>
                            <span class="badge <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                            </span>
                        </div>
                        <div class="queue-info-row">
                            <?php echo render_icon('phone'); ?>
                            <?php echo htmlspecialchars($apt['patient_phone']); ?>
                        </div>
                    </div>
                    
                    <div class="queue-action">
                        <form method="POST">
                            <input type="hidden" name="appointment_id" value="<?php echo $apt['appointment_id']; ?>">
                            <button type="submit" name="checkin" class="btn btn-success btn-lg btn-block">
                                <?php echo render_icon('check-circle'); ?>
                                Check In
                            </button>
                        </form>
                    </div>
                </div>
            <?php } ?>
            
            <?php if (!$has_waiting): ?>
                <div class="empty-state">
                    <div class="empty-state-icon success">
                        <?php echo render_icon('check-circle'); ?>
                    </div>
                    <h3 class="empty-state-title">All Caught Up!</h3>
                    <p class="empty-state-text">
                        No patients waiting for check-in
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- All Today's Appointments -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('list'); ?>
                All Today's Appointments
            </h3>
            
            <?php if ($today_appointments->num_rows > 0): ?>
                <div class="today-appointments-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Provider</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $today_appointments->data_seek(0);
                            while ($apt = $today_appointments->fetch_assoc()): 
                            ?>
                                <tr>
                                    <td><strong><?php echo date('g:i A', strtotime($apt['appointment_datetime'])); ?></strong></td>
                                    <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                    <td>
                                        <div><?php echo htmlspecialchars($apt['provider_name']); ?></div>
                                        <small class="text-secondary"><?php echo htmlspecialchars($apt['specialization']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                            <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo get_status_badge($apt['status']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state-small">
                    <p class="text-secondary">No appointments scheduled for today.</p>
                </div>
            <?php endif; ?>
        </div>
        
    </div>

    <!-- Right: Sidebar -->
    <div class="staff-sidebar">
        
        <!-- Quick Actions -->
        <div class="card mb-xl">
            <h3 class="card-title">
                <?php echo render_icon('zap'); ?>
                Quick Actions
            </h3>
            
            <div class="quick-actions">
                <a href="walk_in.php" class="btn btn-primary btn-block">
                    <?php echo render_icon('user-plus'); ?>
                    Register Walk-in
                </a>
                <a href="appointment_management.php" class="btn btn-secondary btn-block">
                    <?php echo render_icon('calendar'); ?>
                    View All Appointments
                </a>
                <button type="button" class="btn btn-outline-secondary btn-block" onclick="location.reload()">
                    <?php echo render_icon('refresh-cw'); ?>
                    Refresh Queue
                </button>
            </div>
        </div>

        <!-- Upcoming in Next 2 Hours -->
        <div class="card">
            <div class="card-header-info">
                <h2>
                    <?php echo render_icon('clock'); ?>
                    Upcoming (Next 2 Hours)
                </h2>
            </div>
            
            <?php if ($upcoming->num_rows > 0): ?>
                <div class="upcoming-list">
                    <?php while ($apt = $upcoming->fetch_assoc()): ?>
                        <div class="upcoming-item">
                            <div class="upcoming-time">
                                <?php echo date('g:i A', strtotime($apt['appointment_datetime'])); ?>
                            </div>
                            <div class="upcoming-details">
                                <div class="upcoming-patient"><?php echo htmlspecialchars($apt['patient_name']); ?></div>
                                <div class="upcoming-provider">Dr. <?php echo htmlspecialchars($apt['provider_name']); ?></div>
                            </div>
                            <div class="upcoming-countdown">
                                <?php 
                                $minutes = round((strtotime($apt['appointment_datetime']) - time()) / 60);
                                echo $minutes > 0 ? "In {$minutes}m" : "Now";
                                ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state-small">
                    <p class="text-secondary">No upcoming appointments in the next 2 hours.</p>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
    
</div>

<script>
// Auto-refresh every 2 minutes
setTimeout(function() {
    location.reload();
}, 120000); // 120000ms = 2 minutes
</script>

<?php require_once '../includes/footer.php'; ?>
