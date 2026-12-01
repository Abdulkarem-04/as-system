<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get date range filter
$filter_from = isset($_GET['from']) ? clean_input($_GET['from']) : date('Y-m-01'); // First day of current month
$filter_to = isset($_GET['to']) ? clean_input($_GET['to']) : date('Y-m-d'); // Today

// 1. APPOINTMENT SUMMARY
$sql_apt_summary = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled,
                        SUM(CASE WHEN status = 'NO_SHOW' THEN 1 ELSE 0 END) as no_show,
                        SUM(CASE WHEN consultation_type = 'MEDICAL' THEN 1 ELSE 0 END) as medical,
                        SUM(CASE WHEN consultation_type = 'MENTAL_HEALTH' THEN 1 ELSE 0 END) as mental_health
                    FROM appointments
                    WHERE DATE(appointment_datetime) BETWEEN ? AND ?";
$stmt_apt_summary = $conn->prepare($sql_apt_summary);
$stmt_apt_summary->bind_param("ss", $filter_from, $filter_to);
$stmt_apt_summary->execute();
$apt_summary = $stmt_apt_summary->get_result()->fetch_assoc();

// Calculate completion rate
$completion_rate = $apt_summary['total'] > 0 
    ? round(($apt_summary['completed'] / $apt_summary['total']) * 100, 1) 
    : 0;

// 2. APPOINTMENTS BY MONTH (Last 6 months)
$sql_monthly = "SELECT 
                    DATE_FORMAT(appointment_datetime, '%Y-%m') as month,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed
                FROM appointments
                WHERE appointment_datetime >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(appointment_datetime, '%Y-%m')
                ORDER BY month ASC";
$stmt_monthly = $conn->prepare($sql_monthly);
$stmt_monthly->execute();
$monthly_data = $stmt_monthly->get_result();

// 3. APPOINTMENTS BY PROVIDER
$sql_by_provider = "SELECT 
                        hp.full_name,
                        hp.specialization,
                        COUNT(a.appointment_id) as total_appointments,
                        SUM(CASE WHEN a.status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN a.status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled,
                        SUM(CASE WHEN a.status = 'NO_SHOW' THEN 1 ELSE 0 END) as no_show
                    FROM healthcare_providers hp
                    LEFT JOIN appointments a ON hp.provider_id = a.provider_id 
                        AND DATE(a.appointment_datetime) BETWEEN ? AND ?
                    WHERE hp.is_active = 1
                    GROUP BY hp.provider_id
                    ORDER BY total_appointments DESC";
$stmt_by_provider = $conn->prepare($sql_by_provider);
$stmt_by_provider->bind_param("ss", $filter_from, $filter_to);
$stmt_by_provider->execute();
$provider_data = $stmt_by_provider->get_result();

// 4. APPOINTMENTS BY DAY OF WEEK
$sql_by_dow = "SELECT 
                    DAYNAME(appointment_datetime) as day_name,
                    DAYOFWEEK(appointment_datetime) as day_num,
                    COUNT(*) as total
               FROM appointments
               WHERE DATE(appointment_datetime) BETWEEN ? AND ?
               GROUP BY day_name, day_num
               ORDER BY day_num";
$stmt_by_dow = $conn->prepare($sql_by_dow);
$stmt_by_dow->bind_param("ss", $filter_from, $filter_to);
$stmt_by_dow->execute();
$dow_data = $stmt_by_dow->get_result();

// 5. CONSULTATION DOCUMENTATION RATE
$sql_consult_rate = "SELECT 
                        COUNT(DISTINCT a.appointment_id) as completed_appointments,
                        COUNT(DISTINCT cr.consultation_id) as documented
                     FROM appointments a
                     LEFT JOIN consultation_records cr ON a.appointment_id = cr.appointment_id
                     WHERE a.status = 'COMPLETED'
                       AND DATE(a.appointment_datetime) BETWEEN ? AND ?";
$stmt_consult_rate = $conn->prepare($sql_consult_rate);
$stmt_consult_rate->bind_param("ss", $filter_from, $filter_to);
$stmt_consult_rate->execute();
$consult_rate = $stmt_consult_rate->get_result()->fetch_assoc();

$documentation_rate = $consult_rate['completed_appointments'] > 0 
    ? round(($consult_rate['documented'] / $consult_rate['completed_appointments']) * 100, 1) 
    : 0;

// 6. TOP DIAGNOSES (from consultation records)
$sql_diagnoses = "SELECT 
                    SUBSTRING_INDEX(diagnosis, ',', 1) as primary_diagnosis,
                    COUNT(*) as count
                  FROM consultation_records
                  WHERE status = 'COMPLETED'
                    AND created_at BETWEEN ? AND ?
                    AND diagnosis IS NOT NULL
                    AND diagnosis != ''
                  GROUP BY primary_diagnosis
                  ORDER BY count DESC
                  LIMIT 10";
$stmt_diagnoses = $conn->prepare($sql_diagnoses);
$stmt_diagnoses->bind_param("ss", $filter_from, $filter_to);
$stmt_diagnoses->execute();
$diagnoses_data = $stmt_diagnoses->get_result();

// 7. PATIENT DEMOGRAPHICS
$sql_demographics = "SELECT 
                        COUNT(*) as total_patients,
                        COUNT(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 18 AND 25 THEN 1 END) as age_18_25,
                        COUNT(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 26 AND 35 THEN 1 END) as age_26_35,
                        COUNT(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 36 AND 50 THEN 1 END) as age_36_50,
                        COUNT(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) > 50 THEN 1 END) as age_50_plus
                     FROM patient_profiles
                     WHERE date_of_birth IS NOT NULL";
$stmt_demographics = $conn->prepare($sql_demographics);
$stmt_demographics->execute();
$demographics = $stmt_demographics->get_result()->fetch_assoc();

// NOW load header
$page_title = 'Reports';
require_once '../includes/header.php';
?>

<!-- Back Button -->
<div class="mb-md">
    <a href="admin_dashboard.php" class="btn btn-ghost btn-sm">
        <?php echo render_icon('arrow-left'); ?>
        Back to Dashboard
    </a>
</div>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('bar-chart'); ?>
        System Reports
    </h1>
    <p class="dashboard-subtitle">
        Analytics and insights
    </p>
</div>

<!-- Date Range Filter -->
<div class="card mb-xl">
    <form method="GET" class="report-filters">
        <div class="filter-row-report">
            <div class="form-group">
                <label for="from" class="form-label">From Date</label>
                <input type="date" name="from" id="from" class="form-control" value="<?php echo htmlspecialchars($filter_from); ?>">
            </div>
            <div class="form-group">
                <label for="to" class="form-label">To Date</label>
                <input type="date" name="to" id="to" class="form-control" value="<?php echo htmlspecialchars($filter_to); ?>">
            </div>
            <div class="form-group" style="align-self: flex-end;">
                <button type="submit" class="btn btn-primary">
                    <?php echo render_icon('filter'); ?>
                    Apply
                </button>
            </div>
        </div>
        <div class="report-period">
            <strong>Report Period:</strong>
            <?php echo date('M j, Y', strtotime($filter_from)); ?> - 
            <?php echo date('M j, Y', strtotime($filter_to)); ?>
        </div>
    </form>
</div>

<!-- Key Metrics -->
<div class="stats-grid mb-xl">
    <div class="stat-card stat-card-primary">
        <div class="stat-icon">
            <?php echo render_icon('calendar'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo number_format($apt_summary['total']); ?></div>
            <div class="stat-label">Total Appointments</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-success">
        <div class="stat-icon">
            <?php echo render_icon('check-circle'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $completion_rate; ?>%</div>
            <div class="stat-label">Completion Rate</div>
            <div class="stat-meta"><?php echo $apt_summary['completed']; ?> completed</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-info">
        <div class="stat-icon">
            <?php echo render_icon('file-text'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $documentation_rate; ?>%</div>
            <div class="stat-label">Documentation Rate</div>
            <div class="stat-meta"><?php echo $consult_rate['documented']; ?> of <?php echo $consult_rate['completed_appointments']; ?></div>
        </div>
    </div>
    
    <div class="stat-card stat-card-warning">
        <div class="stat-icon">
            <?php echo render_icon('alert-triangle'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $apt_summary['cancelled'] + $apt_summary['no_show']; ?></div>
            <div class="stat-label">Cancellations & No-Shows</div>
            <div class="stat-meta"><?php echo $apt_summary['cancelled']; ?> cancelled, <?php echo $apt_summary['no_show']; ?> no-show</div>
        </div>
    </div>
</div>

<!-- Two Column Layout -->
<div class="dashboard-two-col mb-xl">
    
    <!-- Monthly Trends -->
    <div class="card">
        <div class="card-header-primary">
            <h2>
                <?php echo render_icon('trending-up'); ?>
                Monthly Trends (Last 6 Months)
            </h2>
        </div>
        
        <?php if ($monthly_data->num_rows > 0): ?>
            <div class="reports-table">
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Total</th>
                            <th>Completed</th>
                            <th>Rate</th>
                            <th>Trend</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $prev_total = 0;
                        while ($month = $monthly_data->fetch_assoc()): 
                            $rate = $month['total'] > 0 ? round(($month['completed'] / $month['total']) * 100) : 0;
                            $change = $prev_total > 0 ? round((($month['total'] - $prev_total) / $prev_total) * 100) : 0;
                            $prev_total = $month['total'];
                        ?>
                            <tr>
                                <td><strong><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></strong></td>
                                <td><?php echo $month['total']; ?></td>
                                <td><?php echo $month['completed']; ?></td>
                                <td>
                                    <span class="badge badge-success"><?php echo $rate; ?>%</span>
                                </td>
                                <td>
                                    <?php if ($change > 0): ?>
                                        <span class="trend-up">
                                            <?php echo render_icon('arrow-up'); ?>
                                            +<?php echo $change; ?>%
                                        </span>
                                    <?php elseif ($change < 0): ?>
                                        <span class="trend-down">
                                            <?php echo render_icon('arrow-down'); ?>
                                            <?php echo $change; ?>%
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
        <?php else: ?>
            <div class="empty-state-small">
                <p class="text-secondary">No data available</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Consultation Types & Days -->
    <div>
        <!-- Consultation Types -->
        <div class="card mb-xl">
            <div class="card-header-info">
                <h2>
                    <?php echo render_icon('pie-chart'); ?>
                    Consultation Types
                </h2>
            </div>
            
            <div class="consultation-breakdown">
                <div class="consultation-type">
                    <div class="consultation-type-header">
                        <span class="consultation-type-label">Medical</span>
                        <span class="consultation-type-count"><?php echo $apt_summary['medical']; ?></span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar progress-bar-info" 
                             style="width: <?php echo $apt_summary['total'] > 0 ? ($apt_summary['medical'] / $apt_summary['total']) * 100 : 0; ?>%">
                            <?php echo $apt_summary['total'] > 0 ? round(($apt_summary['medical'] / $apt_summary['total']) * 100) : 0; ?>%
                        </div>
                    </div>
                </div>
                
                <div class="consultation-type">
                    <div class="consultation-type-header">
                        <span class="consultation-type-label">Mental Health</span>
                        <span class="consultation-type-count"><?php echo $apt_summary['mental_health']; ?></span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar progress-bar-warning" 
                             style="width: <?php echo $apt_summary['total'] > 0 ? ($apt_summary['mental_health'] / $apt_summary['total']) * 100 : 0; ?>%">
                            <?php echo $apt_summary['total'] > 0 ? round(($apt_summary['mental_health'] / $apt_summary['total']) * 100) : 0; ?>%
                        </div>
                    </div>
                </div>
                
                <div class="consultation-total">
                    <strong>Total:</strong> <?php echo $apt_summary['total']; ?> appointments
                </div>
            </div>
        </div>
        
        <!-- Busiest Days -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('calendar'); ?>
                Busiest Days
            </h3>
            
            <?php if ($dow_data->num_rows > 0): ?>
                <div class="busiest-days">
                    <?php while ($day = $dow_data->fetch_assoc()): ?>
                        <div class="day-item">
                            <span class="day-name"><?php echo $day['day_name']; ?></span>
                            <span class="day-count"><?php echo $day['total']; ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-secondary text-center">No data</p>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<!-- Provider Performance & Diagnoses -->
<div class="dashboard-two-col mb-xl">
    
    <!-- Provider Performance -->
    <div class="card">
        <div class="card-header-success">
            <h2>
                <?php echo render_icon('user-check'); ?>
                Provider Performance
            </h2>
        </div>
        
        <?php if ($provider_data->num_rows > 0): ?>
            <div class="provider-performance-table">
                <table>
                    <thead>
                        <tr>
                            <th>Provider</th>
                            <th>Total</th>
                            <th>Completed</th>
                            <th>Cancelled</th>
                            <th>No-Show</th>
                            <th>Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($provider = $provider_data->fetch_assoc()): 
                            $p_rate = $provider['total_appointments'] > 0 
                                ? round(($provider['completed'] / $provider['total_appointments']) * 100) 
                                : 0;
                        ?>
                            <tr>
                                <td>
                                    <div class="provider-cell">
                                        <div class="provider-cell-name"><?php echo htmlspecialchars($provider['full_name']); ?></div>
                                        <div class="provider-cell-spec"><?php echo htmlspecialchars($provider['specialization']); ?></div>
                                    </div>
                                </td>
                                <td><?php echo $provider['total_appointments']; ?></td>
                                <td class="text-success"><?php echo $provider['completed']; ?></td>
                                <td class="text-warning"><?php echo $provider['cancelled']; ?></td>
                                <td class="text-danger"><?php echo $provider['no_show']; ?></td>
                                <td>
                                    <span class="badge <?php echo $p_rate >= 80 ? 'badge-success' : ($p_rate >= 60 ? 'badge-warning' : 'badge-danger'); ?>">
                                        <?php echo $p_rate; ?>%
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state-small">
                <p class="text-secondary">No provider data available</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Top Diagnoses -->
    <div class="card">
        <div class="card-header-warning">
            <h2>
                <?php echo render_icon('file-text'); ?>
                Top Diagnoses
            </h2>
        </div>
        
        <?php if ($diagnoses_data->num_rows > 0): ?>
            <div class="diagnoses-list">
                <?php $rank = 1; ?>
                <?php while ($diagnosis = $diagnoses_data->fetch_assoc()): ?>
                    <div class="diagnosis-item">
                        <div class="diagnosis-rank"><?php echo $rank++; ?></div>
                        <div class="diagnosis-name"><?php echo htmlspecialchars(trim($diagnosis['primary_diagnosis'])); ?></div>
                        <div class="diagnosis-count"><?php echo $diagnosis['count']; ?></div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state-small">
                <p class="text-secondary">No diagnosis data available</p>
            </div>
        <?php endif; ?>
    </div>
    
</div>

<!-- Patient Demographics -->
<div class="card">
    <h2 class="card-title">
        <?php echo render_icon('users'); ?>
        Patient Demographics (Age Distribution)
    </h2>
    
    <div class="demographics-grid">
        <div class="demographics-total">
            <div class="demographics-total-value"><?php echo number_format($demographics['total_patients']); ?></div>
            <div class="demographics-total-label">Total Patients</div>
        </div>
        
        <div class="demographics-breakdown">
            <div class="demo-card">
                <div class="demo-value"><?php echo $demographics['age_18_25']; ?></div>
                <div class="demo-label">18-25 years</div>
            </div>
            <div class="demo-card">
                <div class="demo-value"><?php echo $demographics['age_26_35']; ?></div>
                <div class="demo-label">26-35 years</div>
            </div>
            <div class="demo-card">
                <div class="demo-value"><?php echo $demographics['age_36_50']; ?></div>
                <div class="demo-label">36-50 years</div>
            </div>
            <div class="demo-card">
                <div class="demo-value"><?php echo $demographics['age_50_plus']; ?></div>
                <div class="demo-label">50+ years</div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
