<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

check_role([ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get provider_id
$sql_provider = "SELECT provider_id FROM healthcare_providers WHERE user_id = ?";
$stmt_provider = $conn->prepare($sql_provider);
$stmt_provider->bind_param("i", $user_id);
$stmt_provider->execute();
$provider = $stmt_provider->get_result()->fetch_assoc();

if (!$provider) {
    die('Error: Provider profile not found.');
}

$provider_id = $provider['provider_id'];

// Get patient_id from URL
$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : null;

if (!$patient_id) {
    die('Error: No patient specified.');
}

// Verify provider has appointment with this patient (PDPA compliance)
$sql_verify = "SELECT COUNT(*) as count 
               FROM appointments 
               WHERE patient_id = ? AND provider_id = ?";
$stmt_verify = $conn->prepare($sql_verify);
$stmt_verify->bind_param("ii", $patient_id, $provider_id);
$stmt_verify->execute();
$verify_result = $stmt_verify->get_result()->fetch_assoc();

if ($verify_result['count'] == 0) {
    die('Error: You do not have permission to view this patient profile. You can only view patients you have appointments with.');
}

// Get patient profile
$sql_patient = "SELECT pp.*, u.email, u.created_at as registration_date
                FROM patient_profiles pp
                JOIN users u ON pp.user_id = u.user_id
                WHERE pp.patient_id = ?";
$stmt_patient = $conn->prepare($sql_patient);
$stmt_patient->bind_param("i", $patient_id);
$stmt_patient->execute();
$patient = $stmt_patient->get_result()->fetch_assoc();

if (!$patient) {
    die('Error: Patient not found.');
}

// Calculate age
$age = null;
if ($patient['date_of_birth']) {
    $dob = new DateTime($patient['date_of_birth']);
    $now = new DateTime();
    $age = $dob->diff($now)->y;
}

// Get medical history
$sql_history = "SELECT * FROM patient_medical_history 
                WHERE patient_id = ? 
                ORDER BY diagnosis_date DESC";
$stmt_history = $conn->prepare($sql_history);
$stmt_history->bind_param("i", $patient_id);
$stmt_history->execute();
$medical_history = $stmt_history->get_result();

// Get all appointments with this provider
$sql_appointments = "SELECT * FROM appointments 
                     WHERE patient_id = ? AND provider_id = ?
                     ORDER BY appointment_datetime DESC";
$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->bind_param("ii", $patient_id, $provider_id);
$stmt_appointments->execute();
$appointments = $stmt_appointments->get_result();

// Get all consultation records (from any provider for comprehensive view)
$sql_consultations = "SELECT cr.*, 
                             a.appointment_datetime,
                             hp.full_name as provider_name,
                             hp.specialization
                      FROM consultation_records cr
                      JOIN appointments a ON cr.appointment_id = a.appointment_id
                      JOIN healthcare_providers hp ON cr.provider_id = hp.provider_id
                      WHERE cr.patient_id = ? AND cr.status = 'COMPLETED'
                      ORDER BY a.appointment_datetime DESC
                      LIMIT 10";
$stmt_consultations = $conn->prepare($sql_consultations);
$stmt_consultations->bind_param("i", $patient_id);
$stmt_consultations->execute();
$consultations = $stmt_consultations->get_result();

// Get appointment statistics
$sql_stats = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status IN ('CONFIRMED', 'CHECKED_IN') AND appointment_datetime >= NOW() THEN 1 ELSE 0 END) as upcoming
              FROM appointments 
              WHERE patient_id = ? AND provider_id = ?";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("ii", $patient_id, $provider_id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// NOW load header
$page_title = 'Patient Profile';
require_once '../includes/header.php';
?>

<!-- Back Button -->
<div class="mb-md">
    <a href="appointments.php" class="btn btn-ghost btn-sm">
        <?php echo render_icon('arrow-left'); ?>
        Back to Appointments
    </a>
</div>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('user'); ?>
        Patient Medical Record
    </h1>
    <p class="dashboard-subtitle">
        Complete medical history and consultation records
    </p>
</div>

<div class="patient-profile-layout">
    <!-- Sidebar: Patient Info -->
    <div class="patient-profile-sidebar">
        
        <!-- Patient Demographics -->
        <div class="card mb-lg">
            <div class="patient-avatar">
                <div class="patient-avatar-icon">
                    <?php 
                    $names = explode(' ', $patient['full_name']);
                    echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                    ?>
                </div>
            </div>
            
            <div class="patient-info-header">
                <h3><?php echo htmlspecialchars($patient['full_name']); ?></h3>
                <?php if ($age): ?>
                    <p class="text-secondary"><?php echo $age; ?> years old</p>
                <?php endif; ?>
            </div>
            
            <div class="info-list">
                <div class="info-item">
                    <span class="info-label">
                        <?php echo render_icon('calendar'); ?>
                        Date of Birth
                    </span>
                    <span class="info-value">
                        <?php echo $patient['date_of_birth'] ? date('F j, Y', strtotime($patient['date_of_birth'])) : 'Not provided'; ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">
                        <?php echo render_icon('phone'); ?>
                        Phone
                    </span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">
                        <?php echo render_icon('mail'); ?>
                        Email
                    </span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">
                        <?php echo render_icon('map-pin'); ?>
                        Address
                    </span>
                    <span class="info-value">
                        <?php echo $patient['address'] ? htmlspecialchars($patient['address']) : 'Not provided'; ?>
                    </span>
                </div>
            </div>
            
            <?php if ($patient['allergies']): ?>
                <div class="section-divider"></div>
                <div class="alert alert-danger" style="margin: 0;">
                    <?php echo render_icon('alert-triangle'); ?>
                    <div>
                        <strong>Known Allergies:</strong>
                        <p style="margin: var(--space-xs) 0 0 0; font-size: var(--font-size-sm);">
                            <?php echo nl2br(htmlspecialchars($patient['allergies'])); ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Appointment Statistics -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('activity'); ?>
                Statistics
            </h3>
            
            <div class="stats-list">
                <div class="stat-item">
                    <span class="stat-label">Total Visits</span>
                    <span class="stat-value"><?php echo $stats['total']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Completed</span>
                    <span class="stat-value text-success"><?php echo $stats['completed']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Upcoming</span>
                    <span class="stat-value text-warning"><?php echo $stats['upcoming']; ?></span>
                </div>
            </div>
        </div>
        
    </div>

    <!-- Main Content -->
    <div class="patient-profile-main">
        
        <!-- Medical History Alert -->
        <?php if ($medical_history->num_rows > 0): ?>
            <div class="card mb-xl">
                <div class="card-header-warning">
                    <h2>
                        <?php echo render_icon('alert-circle'); ?>
                        Medical History
                    </h2>
                </div>
                
                <div class="medical-history-list">
                    <?php while ($history = $medical_history->fetch_assoc()): ?>
                        <div class="medical-history-item">
                            <div class="medical-history-header">
                                <h4><?php echo htmlspecialchars($history['condition_name']); ?></h4>
                                <?php 
                                $status_class = [
                                    'ACTIVE' => 'badge-danger',
                                    'RESOLVED' => 'badge-success',
                                    'CHRONIC' => 'badge-warning'
                                ];
                                $class = $status_class[$history['status']] ?? 'badge-secondary';
                                ?>
                                <span class="badge <?php echo $class; ?>"><?php echo $history['status']; ?></span>
                            </div>
                            <p class="medical-history-date">
                                Diagnosed: <?php echo $history['diagnosis_date'] ? date('F j, Y', strtotime($history['diagnosis_date'])) : 'N/A'; ?>
                            </p>
                            <?php if ($history['notes']): ?>
                                <p class="medical-history-notes">
                                    <?php echo htmlspecialchars($history['notes']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Past Consultations -->
        <div class="card mb-xl">
            <div class="card-header-flex">
                <h2 class="card-title">
                    <?php echo render_icon('file-text'); ?>
                    Past Consultation Records
                </h2>
            </div>
            
            <?php if ($consultations->num_rows > 0): ?>
                <div class="consultations-accordion">
                    <?php 
                    $index = 0;
                    while ($consult = $consultations->fetch_assoc()): 
                        $index++;
                        $is_open = ($index === 1);
                    ?>
                        <div class="accordion-item">
                            <button class="accordion-header" onclick="toggleAccordion(this)">
                                <div class="accordion-title">
                                    <strong><?php echo date('F j, Y', strtotime($consult['appointment_datetime'])); ?></strong>
                                    <span class="text-secondary"> - <?php echo htmlspecialchars($consult['provider_name']); ?></span>
                                    <?php if ($consult['provider_id'] == $provider_id): ?>
                                        <span class="badge badge-info">Your Consultation</span>
                                    <?php endif; ?>
                                </div>
                                <span class="accordion-icon">
                                    <?php echo render_icon('chevron-down'); ?>
                                </span>
                            </button>
                            
                            <div class="accordion-content <?php echo $is_open ? 'active' : ''; ?>">
                                <div class="consultation-detail">
                                    <p class="text-secondary mb-md">
                                        <strong>Provider:</strong> <?php echo htmlspecialchars($consult['provider_name']); ?> 
                                        (<?php echo htmlspecialchars($consult['specialization']); ?>)
                                    </p>
                                    
                                    <?php if ($consult['chief_complaint']): ?>
                                        <div class="consultation-section">
                                            <h4><?php echo render_icon('alert-circle'); ?> Chief Complaint</h4>
                                            <p><?php echo nl2br(htmlspecialchars($consult['chief_complaint'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($consult['assessment']): ?>
                                        <div class="consultation-section">
                                            <h4><?php echo render_icon('clipboard'); ?> Assessment</h4>
                                            <p><?php echo nl2br(htmlspecialchars($consult['assessment'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($consult['diagnosis']): ?>
                                        <div class="consultation-section">
                                            <h4><?php echo render_icon('activity'); ?> Diagnosis</h4>
                                            <p><strong><?php echo nl2br(htmlspecialchars($consult['diagnosis'])); ?></strong></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($consult['treatment_plan']): ?>
                                        <div class="consultation-section">
                                            <h4><?php echo render_icon('heart'); ?> Treatment Plan</h4>
                                            <p><?php echo nl2br(htmlspecialchars($consult['treatment_plan'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($consult['follow_up']): ?>
                                        <div class="consultation-section">
                                            <h4><?php echo render_icon('calendar'); ?> Follow-up Instructions</h4>
                                            <p><?php echo nl2br(htmlspecialchars($consult['follow_up'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="consultation-footer">
                                        <em>Recorded on <?php echo date('F j, Y g:i A', strtotime($consult['created_at'])); ?></em>
                                    </div>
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
                    <p class="empty-state-text">No consultation records available yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Appointment History -->
        <div class="card">
            <div class="card-header-flex">
                <h2 class="card-title">
                    <?php echo render_icon('calendar'); ?>
                    Appointment History
                </h2>
            </div>
            
            <?php if ($appointments->num_rows > 0): ?>
                <div class="appointments-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($apt = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div><?php echo date('F j, Y', strtotime($apt['appointment_datetime'])); ?></div>
                                        <small class="text-secondary"><?php echo date('g:i A', strtotime($apt['appointment_datetime'])); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                            <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo get_status_badge($apt['status']); ?></td>
                                    <td>
                                        <?php if ($apt['status'] === 'COMPLETED'): ?>
                                            <a href="create_consultation.php?appointment_id=<?php echo $apt['appointment_id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <?php echo render_icon('eye'); ?>
                                                View
                                            </a>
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
                <p class="text-secondary text-center py-lg">No appointment history.</p>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<script>
function toggleAccordion(button) {
    const content = button.nextElementSibling;
    const icon = button.querySelector('.accordion-icon svg');
    
    // Close all other accordions
    document.querySelectorAll('.accordion-content').forEach(c => {
        if (c !== content) {
            c.classList.remove('active');
            c.previousElementSibling.querySelector('.accordion-icon svg').style.transform = 'rotate(0deg)';
        }
    });
    
    // Toggle current accordion
    content.classList.toggle('active');
    
    if (content.classList.contains('active')) {
        icon.style.transform = 'rotate(180deg)';
    } else {
        icon.style.transform = 'rotate(0deg)';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
