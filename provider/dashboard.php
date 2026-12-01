<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

// Only DOCTOR and MENTAL_HEALTH_PROVIDER can access
check_role([ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get provider info and provider_id
$sql_provider = "SELECT hp.*, u.email 
                 FROM healthcare_providers hp 
                 JOIN users u ON hp.user_id = u.user_id 
                 WHERE hp.user_id = ?";
$stmt_provider = $conn->prepare($sql_provider);

if (!$stmt_provider) {
    die('Database error (provider query): ' . $conn->error);
}

$stmt_provider->bind_param("i", $user_id);
$stmt_provider->execute();
$provider = $stmt_provider->get_result()->fetch_assoc();

if (!$provider) {
    die('Error: Provider profile not found. Please contact administrator.');
}

$provider_id = $provider['provider_id'];

// Get today's appointments
$sql_today = "SELECT a.*, 
                     pp.full_name as patient_name,
                     pp.phone as patient_phone
              FROM appointments a
              JOIN patient_profiles pp ON a.patient_id = pp.patient_id
              WHERE a.provider_id = ?
                AND DATE(a.appointment_datetime) = CURDATE()
                AND a.status NOT IN ('CANCELLED', 'NO_SHOW')
              ORDER BY a.appointment_datetime ASC";
$stmt_today = $conn->prepare($sql_today);
$stmt_today->bind_param("i", $provider_id);
$stmt_today->execute();
$today_appointments = $stmt_today->get_result();

// Get statistics
$sql_stats = "SELECT 
                COUNT(*) as total_appointments,
                SUM(CASE WHEN DATE(appointment_datetime) = CURDATE() THEN 1 ELSE 0 END) as today_count,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status IN ('CONFIRMED', 'CHECKED_IN') AND appointment_datetime >= NOW() THEN 1 ELSE 0 END) as upcoming
              FROM appointments 
              WHERE provider_id = ?";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("i", $provider_id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// Get consultation stats
$sql_consult_stats = "SELECT 
                        COUNT(*) as total_consultations,
                        SUM(CASE WHEN status = 'DRAFT' THEN 1 ELSE 0 END) as draft_count,
                        SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed_count
                      FROM consultation_records 
                      WHERE provider_id = ?";
$stmt_consult = $conn->prepare($sql_consult_stats);
$stmt_consult->bind_param("i", $provider_id);
$stmt_consult->execute();
$consult_stats = $stmt_consult->get_result()->fetch_assoc();

// Get pending consultations (appointments completed but no consultation record)
$sql_pending = "SELECT a.*, pp.full_name as patient_name
                FROM appointments a
                JOIN patient_profiles pp ON a.patient_id = pp.patient_id
                LEFT JOIN consultation_records cr ON a.appointment_id = cr.appointment_id
                WHERE a.provider_id = ?
                  AND a.status = 'COMPLETED'
                  AND cr.consultation_id IS NULL
                ORDER BY a.appointment_datetime DESC
                LIMIT 5";
$stmt_pending = $conn->prepare($sql_pending);
$stmt_pending->bind_param("i", $provider_id);
$stmt_pending->execute();
$pending_consultations = $stmt_pending->get_result();

// Get recent activity (last 5 actions)
$recent_activity = [];

// Add today's completed appointments
$today_appointments->data_seek(0);
while ($apt = $today_appointments->fetch_assoc()) {
    if ($apt['status'] === 'COMPLETED') {
        $recent_activity[] = [
            'type' => 'completed',
            'icon' => 'check-circle',
            'title' => 'Appointment Completed',
            'message' => $apt['patient_name'] . ' - ' . date('g:i A', strtotime($apt['appointment_datetime'])),
            'time' => time_ago(strtotime($apt['appointment_datetime']))
        ];
    }
}

// Add pending consultations to activity
$pending_consultations->data_seek(0);
if ($pending_consultations->num_rows > 0) {
    $pend = $pending_consultations->fetch_assoc();
    $recent_activity[] = [
        'type' => 'pending',
        'icon' => 'alert-circle',
        'title' => 'Pending Consultation',
        'message' => 'Complete notes for ' . $pend['patient_name'],
        'time' => time_ago(strtotime($pend['appointment_datetime']))
    ];
}

// Limit to 5 activities
$recent_activity = array_slice($recent_activity, 0, 5);

// Helper function for time ago
function time_ago($timestamp) {
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', $timestamp);
}

// NOW load header
$page_title = 'Provider Dashboard';
require_once '../includes/header.php';

// Get greeting
$hour = date('G');
$greeting = 'Good Evening';
if ($hour < 12) $greeting = 'Good Morning';
elseif ($hour < 18) $greeting = 'Good Afternoon';
?>

<!-- Dashboard Content -->
<div class="dashboard-container">
    
    <!-- Welcome Header -->
    <div class="dashboard-header">
        <h1 class="dashboard-title">
            <?php echo $greeting; ?>, Dr. <?php echo htmlspecialchars(explode(' ', $provider['full_name'])[count(explode(' ', $provider['full_name'])) - 1]); ?> 👋
        </h1>
        <p class="dashboard-subtitle">
            <?php echo htmlspecialchars($provider['specialization']); ?> • 
            <?php echo $provider['consultation_type'] === 'MEDICAL' ? 'Medical Services' : 'Mental Health Services'; ?>
        </p>
    </div>

    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <?php echo render_icon('calendar'); ?>
            </div>
            <div class="stat-value"><?php echo $stats['today_count']; ?></div>
            <div class="stat-label">Today's Appointments</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--warning);">
                <?php echo render_icon('alert-circle'); ?>
            </div>
            <div class="stat-value"><?php echo $pending_consultations->num_rows; ?></div>
            <div class="stat-label">Pending Consultations</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--success);">
                <?php echo render_icon('check-circle'); ?>
            </div>
            <div class="stat-value">
                <?php 
                $today_appointments->data_seek(0);
                $completed_today = 0;
                while ($apt = $today_appointments->fetch_assoc()) {
                    if ($apt['status'] === 'COMPLETED') $completed_today++;
                }
                echo $completed_today;
                ?>
            </div>
            <div class="stat-label">Completed Today</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--info);">
                <?php echo render_icon('users'); ?>
            </div>
            <div class="stat-value"><?php echo $stats['total_appointments']; ?></div>
            <div class="stat-label">Total Patients</div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-grid">
        
        <!-- Left Column: Today's Schedule -->
        <div>
            <div class="card">
                <div class="card-header-flex">
                    <h2 class="card-title">
                        <?php echo render_icon('calendar'); ?>
                        Today's Schedule
                    </h2>
                    <a href="schedule.php" class="btn btn-ghost btn-sm">
                        View Full Calendar
                        <?php echo render_icon('arrow-right'); ?>
                    </a>
                </div>

                <?php 
                $today_appointments->data_seek(0);
                if ($today_appointments->num_rows > 0): 
                ?>
                    <div class="schedule-timeline">
                        <?php while ($apt = $today_appointments->fetch_assoc()): ?>
                            <div class="schedule-item">
                                <div class="schedule-time">
                                    <?php echo date('h:i A', strtotime($apt['appointment_datetime'])); ?>
                                </div>
                                <div class="schedule-content">
                                    <div class="schedule-patient">
                                        <h3><?php echo htmlspecialchars($apt['patient_name']); ?></h3>
                                        <?php echo get_status_badge($apt['status']); ?>
                                    </div>
                                    <div class="schedule-details">
                                        <span class="schedule-detail-item">
                                            <?php echo render_icon('clock'); ?>
                                            <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?> Session
                                        </span>
                                        <span class="schedule-detail-item">
                                            <?php echo render_icon('timer'); ?>
                                            <?php echo $apt['duration_minutes']; ?> minutes
                                        </span>
                                    </div>
                                    <?php if ($apt['status'] === 'CHECKED_IN'): ?>
                                        <div class="schedule-actions">
                                            <a href="create_consultation.php?appointment_id=<?php echo $apt['appointment_id']; ?>" 
                                               class="btn btn-success btn-sm">
                                                <?php echo render_icon('clipboard'); ?>
                                                Start Consultation
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <?php echo render_icon('calendar'); ?>
                        </div>
                        <h3 class="empty-state-title">No Appointments Today</h3>
                        <p class="empty-state-text">
                            You have no scheduled appointments for today.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Quick Actions & Activity -->
        <div>
            
            <!-- Quick Actions -->
            <div class="card mb-xl">
                <h2 class="card-title mb-lg">
                    Quick Actions
                </h2>
                <div class="quick-actions">
                    <a href="appointments.php" class="btn btn-primary btn-block">
                        <?php echo render_icon('calendar'); ?>
                        View All Appointments
                    </a>
                    <a href="schedule.php" class="btn btn-outline-secondary btn-block">
                        <?php echo render_icon('clock'); ?>
                        My Schedule
                    </a>
                    <a href="consultations.php?filter=pending" class="btn btn-outline-secondary btn-block">
                        <?php echo render_icon('file-text'); ?>
                        Pending Consultations
                        <?php if ($pending_consultations->num_rows > 0): ?>
                            <span class="badge badge-danger" style="margin-left: auto;">
                                <?php echo $pending_consultations->num_rows; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="patient_records.php" class="btn btn-outline-secondary btn-block">
                        <?php echo render_icon('users'); ?>
                        Patient Records
                    </a>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card mb-xl">
                <h2 class="card-title mb-lg">
                    <?php echo render_icon('activity'); ?>
                    Recent Activity
                </h2>

                <?php if (!empty($recent_activity)): ?>
                    <div class="activity-feed">
                        <?php foreach ($recent_activity as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon activity-<?php echo $activity['type']; ?>">
                                    <?php echo render_icon($activity['icon']); ?>
                                </div>
                                <div class="activity-content">
                                    <p class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></p>
                                    <p class="activity-message"><?php echo htmlspecialchars($activity['message']); ?></p>
                                    <p class="activity-time"><?php echo htmlspecialchars($activity['time']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-secondary text-center py-lg">
                        No recent activity
                    </p>
                <?php endif; ?>
            </div>

            <!-- Provider Info -->
            <div class="card">
                <h2 class="card-title mb-lg">
                    <?php echo render_icon('user'); ?>
                    My Profile
                </h2>
                
                <div class="info-list">
                    <div class="info-item">
                        <span class="info-label">Specialization</span>
                        <span class="info-value"><?php echo htmlspecialchars($provider['specialization']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">License Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($provider['license_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Type</span>
                        <span class="info-value">
                            <span class="badge <?php echo $provider['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                <?php echo $provider['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                            </span>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="info-value">
                            <span class="badge <?php echo $provider['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $provider['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
