<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get system-wide statistics
$sql_users = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN role_id = 1 THEN 1 ELSE 0 END) as students,
                SUM(CASE WHEN role_id = 2 THEN 1 ELSE 0 END) as staff,
                SUM(CASE WHEN role_id = 3 THEN 1 ELSE 0 END) as doctors,
                SUM(CASE WHEN role_id = 4 THEN 1 ELSE 0 END) as mental_health,
                SUM(CASE WHEN role_id = 5 THEN 1 ELSE 0 END) as clinic_staff,
                SUM(CASE WHEN role_id = 6 THEN 1 ELSE 0 END) as clinic_admin,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
              FROM users";
$stmt_users = $conn->prepare($sql_users);
$stmt_users->execute();
$user_stats = $stmt_users->get_result()->fetch_assoc();

// Get appointment statistics
$sql_appointments = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'CONFIRMED' THEN 1 ELSE 0 END) as confirmed,
                        SUM(CASE WHEN status = 'CHECKED_IN' THEN 1 ELSE 0 END) as checked_in,
                        SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled,
                        SUM(CASE WHEN DATE(appointment_datetime) = CURDATE() THEN 1 ELSE 0 END) as today,
                        SUM(CASE WHEN DATE(appointment_datetime) = CURDATE() AND status = 'COMPLETED' THEN 1 ELSE 0 END) as completed_today
                     FROM appointments";
$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->execute();
$apt_stats = $stmt_appointments->get_result()->fetch_assoc();

// Get provider statistics
$sql_providers = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN consultation_type = 'MEDICAL' THEN 1 ELSE 0 END) as medical,
                    SUM(CASE WHEN consultation_type = 'MENTAL_HEALTH' THEN 1 ELSE 0 END) as mental_health,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
                  FROM healthcare_providers";
$stmt_providers = $conn->prepare($sql_providers);
$stmt_providers->execute();
$provider_stats = $stmt_providers->get_result()->fetch_assoc();

// Get recent appointments (today and upcoming)
$sql_recent = "SELECT a.*, 
                      pp.full_name as patient_name,
                      hp.full_name as provider_name
               FROM appointments a
               JOIN patient_profiles pp ON a.patient_id = pp.patient_id
               JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
               WHERE a.appointment_datetime >= CURDATE()
               ORDER BY a.appointment_datetime ASC
               LIMIT 10";
$stmt_recent = $conn->prepare($sql_recent);
$stmt_recent->execute();
$recent_appointments = $stmt_recent->get_result();

// Get recent audit logs (FIX: Handle NULL description)
$sql_audit = "SELECT al.*, u.email 
              FROM audit_logs al
              LEFT JOIN users u ON al.user_id = u.user_id
              ORDER BY al.created_at DESC
              LIMIT 10";
$stmt_audit = $conn->prepare($sql_audit);
$stmt_audit->execute();
$recent_logs = $stmt_audit->get_result();

// Get monthly appointment trends (last 6 months)
$sql_trends = "SELECT 
                DATE_FORMAT(appointment_datetime, '%Y-%m') as month,
                COUNT(*) as count
               FROM appointments
               WHERE appointment_datetime >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
               GROUP BY DATE_FORMAT(appointment_datetime, '%Y-%m')
               ORDER BY month ASC";
$stmt_trends = $conn->prepare($sql_trends);
$stmt_trends->execute();
$trends = $stmt_trends->get_result();

// Get consultation completion rate
$sql_completion = "SELECT 
                    COUNT(DISTINCT a.appointment_id) as total_appointments,
                    COUNT(DISTINCT cr.consultation_id) as with_consultations
                   FROM appointments a
                   LEFT JOIN consultation_records cr ON a.appointment_id = cr.appointment_id
                   WHERE a.status = 'COMPLETED'
                     AND a.appointment_datetime >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$stmt_completion = $conn->prepare($sql_completion);
$stmt_completion->execute();
$completion = $stmt_completion->get_result()->fetch_assoc();

$completion_rate = $completion['total_appointments'] > 0 
    ? round(($completion['with_consultations'] / $completion['total_appointments']) * 100) 
    : 0;

// NOW load header
$page_title = 'Admin Dashboard';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('settings'); ?>
        Admin Dashboard
    </h1>
    <p class="dashboard-subtitle">
        System overview and management
    </p>
    <div class="dashboard-date">
        <?php echo render_icon('calendar'); ?>
        <strong><?php echo date('l, F j, Y'); ?></strong>
        <span class="mx-sm">•</span>
        <?php echo render_icon('clock'); ?>
        <?php echo date('g:i A'); ?>
    </div>
</div>

<!-- Key Metrics -->
<div class="stats-grid mb-xl">
    <div class="stat-card stat-card-primary">
        <div class="stat-icon">
            <?php echo render_icon('users'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo number_format($user_stats['total']); ?></div>
            <div class="stat-label">Total Users</div>
            <div class="stat-meta"><?php echo $user_stats['active']; ?> active</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-success">
        <div class="stat-icon">
            <?php echo render_icon('calendar'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo number_format($apt_stats['total']); ?></div>
            <div class="stat-label">Total Appointments</div>
            <div class="stat-meta"><?php echo $apt_stats['completed']; ?> completed</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-info">
        <div class="stat-icon">
            <?php echo render_icon('user-check'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo number_format($provider_stats['total']); ?></div>
            <div class="stat-label">Healthcare Providers</div>
            <div class="stat-meta"><?php echo $provider_stats['active']; ?> active</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-warning">
        <div class="stat-icon">
            <?php echo render_icon('clock'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo number_format($apt_stats['today']); ?></div>
            <div class="stat-label">Today's Appointments</div>
            <div class="stat-meta"><?php echo $apt_stats['completed_today']; ?> completed</div>
        </div>
    </div>
</div>

<!-- Three Column Layout -->
<div class="admin-dashboard-grid mb-xl">
    
    <!-- Users by Role -->
    <div class="card">
        <h3 class="card-title">
            <?php echo render_icon('users'); ?>
            Users by Role
        </h3>
        
        <div class="role-stats-list">
            <div class="role-stat-item">
                <span class="role-stat-label">Students</span>
                <span class="role-stat-value"><?php echo $user_stats['students']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Staff</span>
                <span class="role-stat-value"><?php echo $user_stats['staff']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Doctors</span>
                <span class="role-stat-value"><?php echo $user_stats['doctors']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Mental Health Providers</span>
                <span class="role-stat-value"><?php echo $user_stats['mental_health']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Clinic Staff</span>
                <span class="role-stat-value"><?php echo $user_stats['clinic_staff']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Clinic Admins</span>
                <span class="role-stat-value"><?php echo $user_stats['clinic_admin']; ?></span>
            </div>
        </div>
        
        <div class="section-divider"></div>
        <a href="users.php" class="btn btn-outline-primary btn-block">
            <?php echo render_icon('settings'); ?>
            Manage Users
        </a>
    </div>
    
    <!-- Appointment Status -->
    <div class="card">
        <h3 class="card-title">
            <?php echo render_icon('activity'); ?>
            Appointment Status
        </h3>
        
        <div class="role-stats-list">
            <div class="role-stat-item">
                <span class="role-stat-label">Confirmed</span>
                <span class="role-stat-value text-primary"><?php echo $apt_stats['confirmed']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Checked In</span>
                <span class="role-stat-value text-info"><?php echo $apt_stats['checked_in']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Completed</span>
                <span class="role-stat-value text-success"><?php echo $apt_stats['completed']; ?></span>
            </div>
            <div class="role-stat-item">
                <span class="role-stat-label">Cancelled</span>
                <span class="role-stat-value text-danger"><?php echo $apt_stats['cancelled']; ?></span>
            </div>
        </div>
        
        <div class="section-divider"></div>
        
        <div class="completion-rate">
            <div class="completion-rate-label">Documentation Rate (30 days)</div>
            <div class="completion-rate-value"><?php echo $completion_rate; ?>%</div>
            <div class="completion-rate-meta">
                <?php echo $completion['with_consultations']; ?> of <?php echo $completion['total_appointments']; ?> documented
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <h3 class="card-title">
            <?php echo render_icon('zap'); ?>
            Quick Actions
        </h3>
        
        <div class="quick-actions">
            <a href="create_user.php" class="btn btn-primary btn-block">
                <?php echo render_icon('user-plus'); ?>
                Create New User
            </a>
            <a href="users.php" class="btn btn-secondary btn-block">
                <?php echo render_icon('users'); ?>
                Manage Users
            </a>
            <a href="audit_logs.php" class="btn btn-secondary btn-block">
                <?php echo render_icon('list'); ?>
                View Audit Logs
            </a>
            <a href="reports.php" class="btn btn-secondary btn-block">
                <?php echo render_icon('bar-chart'); ?>
                View Reports
            </a>
            <a href="staff_dashboard.php" class="btn btn-outline-secondary btn-block">
                <?php echo render_icon('clipboard-check'); ?>
                Staff Dashboard
            </a>
        </div>
    </div>
    
</div>

<!-- Two Column Layout: Appointments & Activity -->
<div class="dashboard-two-col mb-xl">
    
    <!-- Upcoming Appointments -->
    <div class="card">
        <div class="card-header-primary">
            <h2>
                <?php echo render_icon('calendar'); ?>
                Upcoming Appointments
            </h2>
        </div>
        
        <?php if ($recent_appointments->num_rows > 0): ?>
            <div class="appointments-table">
                <table>
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Patient</th>
                            <th>Provider</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($apt = $recent_appointments->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div><?php echo date('M j', strtotime($apt['appointment_datetime'])); ?></div>
                                    <strong><?php echo date('g:i A', strtotime($apt['appointment_datetime'])); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                                <td><?php echo htmlspecialchars($apt['provider_name']); ?></td>
                                <td><?php echo get_status_badge($apt['status']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer-link">
                <a href="appointment_management.php" class="btn btn-ghost">
                    View All Appointments
                    <?php echo render_icon('chevron-right'); ?>
                </a>
            </div>
        <?php else: ?>
            <div class="empty-state-small">
                <p class="text-secondary">No upcoming appointments</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Activity -->
    <div class="card">
        <div class="card-header-info">
            <h2>
                <?php echo render_icon('activity'); ?>
                Recent System Activity
            </h2>
        </div>
        
        <?php if ($recent_logs->num_rows > 0): ?>
            <div class="activity-list">
                <?php while ($log = $recent_logs->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-time">
                            <?php echo date('M j, g:i A', strtotime($log['created_at'])); ?>
                        </div>
                        <div class="activity-content">
                            <strong><?php echo htmlspecialchars($log['email'] ?? 'System'); ?>:</strong>
                            <?php echo htmlspecialchars($log['event_type']); ?>
                        </div>
                        <?php if (!empty($log['description'])): ?>
                            <div class="activity-description">
                                <?php echo htmlspecialchars(substr($log['description'], 0, 60)); ?>
                                <?php echo strlen($log['description']) > 60 ? '...' : ''; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
            <div class="card-footer-link">
                <a href="audit_logs.php" class="btn btn-ghost">
                    View All Logs
                    <?php echo render_icon('chevron-right'); ?>
                </a>
            </div>
        <?php else: ?>
            <div class="empty-state-small">
                <p class="text-secondary">No recent activity</p>
            </div>
        <?php endif; ?>
    </div>
    
</div>

<!-- Appointment Trends -->
<?php if ($trends->num_rows > 0): ?>
    <div class="card">
        <h2 class="card-title">
            <?php echo render_icon('bar-chart'); ?>
            Appointment Trends (Last 6 Months)
        </h2>
        
        <div class="trends-table">
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Appointments</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $prev_count = 0;
                    while ($trend = $trends->fetch_assoc()): 
                        $change = $prev_count > 0 ? (($trend['count'] - $prev_count) / $prev_count) * 100 : 0;
                        $prev_count = $trend['count'];
                    ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($trend['month'] . '-01')); ?></td>
                            <td><strong><?php echo $trend['count']; ?></strong></td>
                            <td>
                                <?php if ($change > 0): ?>
                                    <span class="trend-up">
                                        <?php echo render_icon('trending-up'); ?>
                                        +<?php echo round($change, 1); ?>%
                                    </span>
                                <?php elseif ($change < 0): ?>
                                    <span class="trend-down">
                                        <?php echo render_icon('trending-down'); ?>
                                        <?php echo round($change, 1); ?>%
                                    </span>
                                <?php else: ?>
                                    <span class="text-tertiary">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
