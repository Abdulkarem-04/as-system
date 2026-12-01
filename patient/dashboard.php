<?php
$page_title = 'Dashboard';
require_once '../includes/header.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

// Only STUDENT and STAFF can access
check_role([ROLE_STUDENT, ROLE_STAFF]);
enforce_correct_area();

$user_id = get_current_user_id();
$welcome_message = get_role_welcome_message();

// Get patient profile AND patient_id
$sql_profile = "SELECT pp.*, u.email 
                FROM patient_profiles pp 
                JOIN users u ON pp.user_id = u.user_id 
                WHERE pp.user_id = ?";
$stmt_profile = $conn->prepare($sql_profile);

if (!$stmt_profile) {
    die('Database error (profile query): ' . $conn->error);
}

$stmt_profile->bind_param("i", $user_id);
$stmt_profile->execute();
$profile = $stmt_profile->get_result()->fetch_assoc();

if (!$profile) {
    die('Error: Patient profile not found. Please contact administrator.');
}

$patient_id = $profile['patient_id'];

// Get THE NEXT appointment (for hero card)
$sql_next = "SELECT a.*, 
                    hp.full_name AS provider_name,
                    hp.specialization
             FROM appointments a
             JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
             WHERE a.patient_id = ?
               AND a.appointment_datetime >= NOW()
               AND a.status NOT IN ('CANCELLED', 'NO_SHOW')
             ORDER BY a.appointment_datetime ASC
             LIMIT 1";
$stmt_next = $conn->prepare($sql_next);
$stmt_next->bind_param("i", $patient_id);
$stmt_next->execute();
$next_appointment = $stmt_next->get_result()->fetch_assoc();

// Get upcoming appointments (AFTER the next one, for the list)
$sql_upcoming = "SELECT a.*, 
                        hp.full_name AS provider_name,
                        hp.specialization
                 FROM appointments a
                 JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
                 WHERE a.patient_id = ?
                   AND a.appointment_datetime >= NOW()
                   AND a.appointment_datetime <= DATE_ADD(NOW(), INTERVAL 30 DAY)
                   AND a.status NOT IN ('CANCELLED', 'NO_SHOW')
                 ORDER BY a.appointment_datetime ASC
                 LIMIT 1, 3";
$stmt_upcoming = $conn->prepare($sql_upcoming);
$stmt_upcoming->bind_param("i", $patient_id);
$stmt_upcoming->execute();
$upcoming_appointments = $stmt_upcoming->get_result();

// Get appointment statistics
$sql_stats = "SELECT 
                COUNT(*) as total_appointments,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status IN ('CONFIRMED', 'PENDING') AND appointment_datetime >= NOW() THEN 1 ELSE 0 END) as upcoming
              FROM appointments 
              WHERE patient_id = ?";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("i", $patient_id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// Get recent consultations (last 3)
$sql_consultations = "SELECT cr.*, 
                             a.appointment_datetime,
                             hp.full_name AS provider_name
                      FROM consultation_records cr
                      JOIN appointments a ON cr.appointment_id = a.appointment_id
                      JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
                      WHERE a.patient_id = ?
                        AND cr.status = 'COMPLETED'
                      ORDER BY a.appointment_datetime DESC
                      LIMIT 3";
$stmt_consultations = $conn->prepare($sql_consultations);
$stmt_consultations->bind_param("i", $patient_id);
$stmt_consultations->execute();
$consultations = $stmt_consultations->get_result();

// Generate Recent Notifications (mock data based on appointments)
$notifications = [];

// Add notification for next appointment (if exists)
if ($next_appointment) {
    $days_until = ceil((strtotime($next_appointment['appointment_datetime']) - time()) / 86400);
    $notifications[] = [
        'type' => 'reminder',
        'icon' => 'bell',
        'title' => 'Upcoming Appointment',
        'message' => 'Your appointment with ' . $next_appointment['provider_name'] . ' is in ' . $days_until . ' day' . ($days_until != 1 ? 's' : ''),
        'time' => '1 day ago'
    ];
}

// Add notification for recent completed consultations
$consultations_temp = $consultations;
$consultations->data_seek(0);
if ($consultations->num_rows > 0) {
    $recent = $consultations->fetch_assoc();
    $notifications[] = [
        'type' => 'success',
        'icon' => 'check-circle',
        'title' => 'Consultation Complete',
        'message' => 'Dr. ' . explode(' ', $recent['provider_name'])[1] . ' completed your consultation on ' . date('M j', strtotime($recent['appointment_datetime'])),
        'time' => '3 days ago'
    ];
    $consultations->data_seek(0); // Reset pointer
}

// Add generic notification
$notifications[] = [
    'type' => 'info',
    'icon' => 'info',
    'title' => 'System Update',
    'message' => 'New features available in the patient portal',
    'time' => '1 week ago'
];
?>

<!-- Dashboard Content -->
<div class="dashboard-container">
    
    <!-- Welcome Header -->
    <div class="dashboard-header">
        <h1 class="dashboard-title">
            <?php echo htmlspecialchars($welcome_message); ?>
        </h1>
        <p class="dashboard-subtitle">
            <?php echo date('l, F j, Y'); ?>
        </p>
    </div>

    <!-- HERO: Your Next Appointment -->
    <?php if ($next_appointment): ?>
        <div class="next-appointment-hero mb-xl">
            <div class="next-appointment-header">
                <h2>Your Next Appointment</h2>
                <span class="badge badge-success">
                    <?php echo htmlspecialchars($next_appointment['status']); ?>
                </span>
            </div>
            
            <div class="next-appointment-content">
                <div class="next-appointment-provider">
                    <div class="provider-avatar">
                        <?php 
                        $names = explode(' ', $next_appointment['provider_name']);
                        echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                        ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($next_appointment['provider_name']); ?></h3>
                        <p><?php echo htmlspecialchars($next_appointment['specialization']); ?></p>
                    </div>
                </div>
                
                <div class="next-appointment-details">
                    <div class="appointment-detail-item">
                        <?php echo render_icon('calendar'); ?>
                        <div>
                            <span class="detail-label">Date</span>
                            <span class="detail-value"><?php echo date('l, F j, Y', strtotime($next_appointment['appointment_datetime'])); ?></span>
                        </div>
                    </div>
                    <div class="appointment-detail-item">
                        <?php echo render_icon('clock'); ?>
                        <div>
                            <span class="detail-label">Time</span>
                            <span class="detail-value"><?php echo date('g:i A', strtotime($next_appointment['appointment_datetime'])); ?> (<?php echo $next_appointment['duration_minutes']; ?> min)</span>
                        </div>
                    </div>
                    <div class="appointment-detail-item">
                        <?php echo render_icon('map-pin'); ?>
                        <div>
                            <span class="detail-label">Location</span>
                            <span class="detail-value">AIU Health Clinic</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="next-appointment-actions">
                <a href="appointments.php" class="btn btn-outline-primary">
                    <?php echo render_icon('calendar'); ?>
                    View Details
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <?php echo render_icon('calendar'); ?>
            </div>
            <div class="stat-value"><?php echo $stats['total_appointments']; ?></div>
            <div class="stat-label">Total Appointments</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--warning);">
                <?php echo render_icon('clock'); ?>
            </div>
            <div class="stat-value"><?php echo $stats['upcoming']; ?></div>
            <div class="stat-label">Upcoming</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--success);">
                <?php echo render_icon('check-circle'); ?>
            </div>
            <div class="stat-value"><?php echo $stats['completed']; ?></div>
            <div class="stat-label">Completed</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--danger);">
                <?php echo render_icon('x-circle'); ?>
            </div>
            <div class="stat-value"><?php echo $stats['cancelled']; ?></div>
            <div class="stat-label">Cancelled</div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-grid">
        
        <!-- Left Column: Other Upcoming Appointments -->
        <div>
            <div class="card">
                <div class="card-header-flex">
                    <h2 class="card-title">
                        <?php echo render_icon('calendar'); ?>
                        Upcoming Appointments (<?php echo $stats['upcoming']; ?>)
                    </h2>
                    <a href="browse_slots.php" class="btn btn-primary btn-sm">
                        <?php echo render_icon('plus'); ?>
                        Book New
                    </a>
                </div>

                <?php if ($upcoming_appointments->num_rows > 0): ?>
                    <div class="appointment-list">
                        <?php while ($apt = $upcoming_appointments->fetch_assoc()): ?>
                            <div class="appointment-item">
                                <div class="appointment-header">
                                    <div style="flex: 1;">
                                        <h3 class="appointment-provider">
                                            <?php echo htmlspecialchars($apt['provider_name']); ?>
                                        </h3>
                                        <div class="appointment-specialization">
                                            <?php echo render_icon('briefcase'); ?>
                                            <span><?php echo htmlspecialchars($apt['specialization']); ?></span>
                                        </div>
                                        <div class="appointment-datetime">
                                            <?php echo render_icon('clock'); ?>
                                            <span><?php echo date('l, F j, Y - g:i A', strtotime($apt['appointment_datetime'])); ?></span>
                                        </div>
                                    </div>
                                    <div>
                                        <?php
                                        $badge_class = 'badge-warning';
                                        if ($apt['status'] === 'CONFIRMED') $badge_class = 'badge-success';
                                        if ($apt['status'] === 'CHECKED_IN') $badge_class = 'badge-info';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($apt['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <div class="section-divider">
                        <a href="appointments.php" class="btn btn-outline-secondary btn-block">
                            View All Appointments
                            <?php echo render_icon('arrow-right'); ?>
                        </a>
                    </div>
                <?php else: ?>
                    <?php if (!$next_appointment): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <?php echo render_icon('calendar'); ?>
                            </div>
                            <p class="empty-state-text">
                                No upcoming appointments
                            </p>
                            <a href="browse_slots.php" class="btn btn-primary">
                                <?php echo render_icon('plus'); ?>
                                Book Your First Appointment
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="text-secondary text-center py-lg">
                            No other upcoming appointments
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Quick Actions & Recent Activity -->
        <div>
            
            <!-- Quick Actions -->
            <div class="card mb-xl">
                <h2 class="card-title mb-lg">
                    Quick Actions
                </h2>
                <div class="quick-actions">
                    <a href="browse_slots.php" class="btn btn-primary btn-block">
                        <?php echo render_icon('calendar'); ?>
                        Book Appointment
                    </a>
                    <a href="appointments.php" class="btn btn-outline-secondary btn-block">
                        <?php echo render_icon('clipboard'); ?>
                        My Appointments
                    </a>
                    <a href="medical_records.php" class="btn btn-outline-secondary btn-block">
                        <?php echo render_icon('file-text'); ?>
                        Medical Records
                    </a>
                    <a href="profile.php" class="btn btn-outline-secondary btn-block">
                        <?php echo render_icon('user'); ?>
                        My Profile
                    </a>
                </div>
            </div>

            <!-- Recent Notifications -->
            <div class="card mb-xl">
                <h2 class="card-title mb-lg">
                    <?php echo render_icon('bell'); ?>
                    Recent Notifications
                </h2>

                <?php if (!empty($notifications)): ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $notif): ?>
                            <div class="notification-item">
                                <div class="notification-icon notification-<?php echo $notif['type']; ?>">
                                    <?php echo render_icon($notif['icon']); ?>
                                </div>
                                <div class="notification-content">
                                    <p class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></p>
                                    <p class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></p>
                                    <p class="notification-time"><?php echo htmlspecialchars($notif['time']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-secondary text-center py-lg">
                        No new notifications
                    </p>
                <?php endif; ?>
            </div>

            <!-- Recent Consultations -->
            <div class="card">
                <h2 class="card-title mb-lg">
                    <?php echo render_icon('file-text'); ?>
                    Recent Consultations
                </h2>

                <?php if ($consultations->num_rows > 0): ?>
                    <div>
                        <?php while ($consult = $consultations->fetch_assoc()): ?>
                            <div class="consultation-item">
                                <p class="consultation-provider">
                                    <?php echo htmlspecialchars($consult['provider_name']); ?>
                                </p>
                                <p class="consultation-date">
                                    <?php echo render_icon('calendar'); ?>
                                    <?php echo date('M j, Y', strtotime($consult['appointment_datetime'])); ?>
                                </p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <div class="section-divider">
                        <a href="medical_records.php" class="btn btn-outline-secondary btn-block btn-sm">
                            View All Records
                        </a>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding: var(--space-xl) var(--space-md);">
                        <div class="empty-state-icon">
                            <?php echo render_icon('file-text'); ?>
                        </div>
                        <p class="empty-state-text">
                            No consultation records yet
                        </p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
