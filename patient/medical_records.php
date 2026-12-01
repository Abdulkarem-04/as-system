<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

check_role([ROLE_STUDENT, ROLE_STAFF]);

$user_id = get_current_user_id();

// Get patient_id
$sql_patient = "SELECT patient_id, full_name FROM patient_profiles WHERE user_id = ?";
$stmt_patient = $conn->prepare($sql_patient);
$stmt_patient->bind_param("i", $user_id);
$stmt_patient->execute();
$patient = $stmt_patient->get_result()->fetch_assoc();

if (!$patient) {
    die('Error: Patient profile not found.');
}

$patient_id = $patient['patient_id'];

// Get selected consultation if viewing details
$selected_consultation = null;
$view_details = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;

if ($view_details) {
    $sql_detail = "SELECT cr.*, 
                          a.appointment_datetime, a.consultation_type,
                          hp.full_name as provider_name,
                          hp.specialization
                   FROM consultation_records cr
                   JOIN appointments a ON cr.appointment_id = a.appointment_id
                   JOIN healthcare_providers hp ON cr.provider_id = hp.provider_id
                   WHERE cr.appointment_id = ? AND a.patient_id = ? AND cr.status = 'COMPLETED'";
    $stmt_detail = $conn->prepare($sql_detail);
    $stmt_detail->bind_param("ii", $view_details, $patient_id);
    $stmt_detail->execute();
    $selected_consultation = $stmt_detail->get_result()->fetch_assoc();
}

// Get all consultation records
$sql_records = "SELECT cr.*, 
                       a.appointment_datetime, a.consultation_type,
                       hp.full_name as provider_name,
                       hp.specialization
                FROM consultation_records cr
                JOIN appointments a ON cr.appointment_id = a.appointment_id
                JOIN healthcare_providers hp ON cr.provider_id = hp.provider_id
                WHERE a.patient_id = ? AND cr.status = 'COMPLETED'
                ORDER BY a.appointment_datetime DESC";
$stmt_records = $conn->prepare($sql_records);
$stmt_records->bind_param("i", $patient_id);
$stmt_records->execute();
$records = $stmt_records->get_result();

// Get medical history summary
$sql_history = "SELECT * FROM patient_medical_history 
                WHERE patient_id = ? 
                ORDER BY diagnosis_date DESC";
$stmt_history = $conn->prepare($sql_history);
$stmt_history->bind_param("i", $patient_id);
$stmt_history->execute();
$medical_history = $stmt_history->get_result();

// Count records
$total_records = $records->num_rows;

// NOW load header
$page_title = 'Medical Records';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <?php if ($selected_consultation): ?>
        <a href="medical_records.php" class="btn btn-ghost btn-sm mb-md">
            <?php echo render_icon('arrow-left'); ?>
            Back to All Records
        </a>
    <?php endif; ?>
    <h1 class="dashboard-title">
        <?php echo render_icon('file-text'); ?>
        Medical Records
    </h1>
    <p class="dashboard-subtitle">
        Your healthcare consultation history and medical information
    </p>
</div>

<?php if ($selected_consultation): ?>
    <!-- DETAILED CONSULTATION VIEW -->
    
    <!-- Consultation Details Card -->
    <div class="detail-section mb-xl">
        <div class="detail-section-header">
            <?php echo render_icon('file-text'); ?>
            Consultation Details
        </div>
        <div class="detail-section-body">
            <!-- Basic Info -->
            <div class="info-list mb-xl">
                <div class="info-item">
                    <span class="info-label">Provider</span>
                    <span class="info-value"><?php echo htmlspecialchars($selected_consultation['provider_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Specialization</span>
                    <span class="info-value"><?php echo htmlspecialchars($selected_consultation['specialization']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date</span>
                    <span class="info-value">
                        <strong><?php echo date('l, F j, Y', strtotime($selected_consultation['appointment_datetime'])); ?></strong>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Time</span>
                    <span class="info-value">
                        <strong><?php echo date('g:i A', strtotime($selected_consultation['appointment_datetime'])); ?></strong>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Type</span>
                    <span class="info-value">
                        <span class="badge <?php echo $selected_consultation['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                            <?php echo $selected_consultation['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                        </span>
                    </span>
                </div>
            </div>

            <!-- Chief Complaint -->
            <?php if ($selected_consultation['chief_complaint']): ?>
                <div class="detail-group">
                    <h3 class="detail-group-title">
                        <?php echo render_icon('alert-circle'); ?>
                        Chief Complaint
                    </h3>
                    <div class="detail-group-content">
                        <?php echo nl2br(htmlspecialchars($selected_consultation['chief_complaint'])); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Assessment -->
            <?php if ($selected_consultation['assessment']): ?>
                <div class="detail-group">
                    <h3 class="detail-group-title">
                        <?php echo render_icon('clipboard'); ?>
                        Assessment
                    </h3>
                    <div class="detail-group-content">
                        <?php echo nl2br(htmlspecialchars($selected_consultation['assessment'])); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Diagnosis -->
            <?php if ($selected_consultation['diagnosis']): ?>
                <div class="detail-group">
                    <h3 class="detail-group-title">
                        <?php echo render_icon('activity'); ?>
                        Diagnosis
                    </h3>
                    <div class="detail-group-content">
                        <?php echo nl2br(htmlspecialchars($selected_consultation['diagnosis'])); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Treatment Plan -->
            <?php if ($selected_consultation['treatment_plan']): ?>
                <div class="detail-group">
                    <h3 class="detail-group-title">
                        <?php echo render_icon('heart'); ?>
                        Treatment Plan
                    </h3>
                    <div class="detail-group-content">
                        <?php echo nl2br(htmlspecialchars($selected_consultation['treatment_plan'])); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Follow-up -->
            <?php if ($selected_consultation['follow_up']): ?>
                <div class="detail-group">
                    <h3 class="detail-group-title">
                        <?php echo render_icon('calendar'); ?>
                        Follow-up Instructions
                    </h3>
                    <div class="detail-group-content">
                        <?php echo nl2br(htmlspecialchars($selected_consultation['follow_up'])); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Record Metadata -->
            <div class="section-divider"></div>
            <p class="text-tertiary" style="font-size: var(--font-size-sm); margin: 0;">
                <strong>Record Created:</strong> <?php echo date('F j, Y, g:i A', strtotime($selected_consultation['created_at'])); ?>
            </p>
        </div>
    </div>

<?php else: ?>
    <!-- LIST VIEW -->
    
    <!-- Stats Row -->
    <div class="stats-grid mb-xl" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
        <div class="stat-card">
            <div class="stat-icon">
                <?php echo render_icon('file-text'); ?>
            </div>
            <div class="stat-value"><?php echo $total_records; ?></div>
            <div class="stat-label">Total Consultations</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--info);">
                <?php echo render_icon('activity'); ?>
            </div>
            <div class="stat-value">
                <?php 
                $records->data_seek(0);
                $medical_count = 0;
                while ($r = $records->fetch_assoc()) {
                    if ($r['consultation_type'] === 'MEDICAL') $medical_count++;
                }
                echo $medical_count;
                ?>
            </div>
            <div class="stat-label">Medical</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--warning);">
                <?php echo render_icon('heart'); ?>
            </div>
            <div class="stat-value"><?php echo $total_records - $medical_count; ?></div>
            <div class="stat-label">Mental Health</div>
        </div>
    </div>

    <!-- Medical History (if any) -->
    <?php if ($medical_history->num_rows > 0): ?>
        <div class="card mb-xl">
            <h2 class="card-title mb-lg">
                <?php echo render_icon('alert-circle'); ?>
                Ongoing Medical Conditions
            </h2>
            
            <div class="medical-conditions-list">
                <?php while ($history = $medical_history->fetch_assoc()): ?>
                    <div class="medical-condition-item">
                        <div class="medical-condition-header">
                            <h3 class="medical-condition-name">
                                <?php echo htmlspecialchars($history['condition_name']); ?>
                            </h3>
                            <?php 
                            $status_class = [
                                'ACTIVE' => 'badge-danger',
                                'RESOLVED' => 'badge-success',
                                'CHRONIC' => 'badge-warning'
                            ];
                            $class = $status_class[$history['status']] ?? 'badge-secondary';
                            ?>
                            <span class="badge <?php echo $class; ?>">
                                <?php echo htmlspecialchars($history['status']); ?>
                            </span>
                        </div>
                        <div class="medical-condition-meta">
                            <span>
                                <?php echo render_icon('calendar'); ?>
                                Diagnosed: <?php echo $history['diagnosis_date'] ? date('M j, Y', strtotime($history['diagnosis_date'])) : 'N/A'; ?>
                            </span>
                        </div>
                        <?php if ($history['notes']): ?>
                            <p class="medical-condition-notes">
                                <?php echo htmlspecialchars($history['notes']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Consultation Records -->
    <div class="card">
        <h2 class="card-title mb-lg">
            <?php echo render_icon('clipboard'); ?>
            Consultation History
        </h2>

        <?php if ($total_records > 0): ?>
            <?php 
            // Reset pointer
            $records->data_seek(0);
            ?>
            <div class="consultation-records-list">
                <?php while ($record = $records->fetch_assoc()): ?>
                    <div class="consultation-record-card">
                        <div class="consultation-record-date">
                            <div class="date-day"><?php echo date('d', strtotime($record['appointment_datetime'])); ?></div>
                            <div class="date-month"><?php echo date('M Y', strtotime($record['appointment_datetime'])); ?></div>
                        </div>
                        
                        <div class="consultation-record-content">
                            <div class="consultation-record-header">
                                <div>
                                    <h3 class="consultation-record-provider">
                                        <?php echo htmlspecialchars($record['provider_name']); ?>
                                    </h3>
                                    <div class="consultation-record-meta">
                                        <?php echo render_icon('briefcase'); ?>
                                        <span><?php echo htmlspecialchars($record['specialization']); ?></span>
                                    </div>
                                </div>
                                <span class="badge <?php echo $record['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                    <?php echo $record['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                                </span>
                            </div>
                            
                            <?php if ($record['diagnosis']): ?>
                                <div class="consultation-record-diagnosis">
                                    <?php echo render_icon('activity'); ?>
                                    <span><strong>Diagnosis:</strong> <?php echo htmlspecialchars(substr($record['diagnosis'], 0, 100)); ?><?php echo strlen($record['diagnosis']) > 100 ? '...' : ''; ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="consultation-record-actions">
                                <a href="?appointment_id=<?php echo $record['appointment_id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <?php echo render_icon('eye'); ?>
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <?php echo render_icon('file-text'); ?>
                </div>
                <h3 class="empty-state-title">No Consultation Records</h3>
                <p class="empty-state-text">
                    You don't have any completed consultations yet.
                </p>
                <a href="browse_slots.php" class="btn btn-primary">
                    <?php echo render_icon('calendar'); ?>
                    Book an Appointment
                </a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
