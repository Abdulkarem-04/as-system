<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get provider_id
$sql_provider = "SELECT provider_id, full_name FROM healthcare_providers WHERE user_id = ?";
$stmt_provider = $conn->prepare($sql_provider);
$stmt_provider->bind_param("i", $user_id);
$stmt_provider->execute();
$provider = $stmt_provider->get_result()->fetch_assoc();

if (!$provider) {
    die('Error: Provider profile not found.');
}

$provider_id = $provider['provider_id'];

// Get appointment_id
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;

if (!$appointment_id) {
    die('Error: No appointment specified.');
}

// Get appointment details
$sql_appointment = "SELECT a.*, 
                           pp.full_name as patient_name,
                           pp.date_of_birth,
                           pp.phone as patient_phone,
                           pp.allergies,
                           pp.medical_history_summary,
                           u.email as patient_email
                    FROM appointments a
                    JOIN patient_profiles pp ON a.patient_id = pp.patient_id
                    JOIN users u ON pp.user_id = u.user_id
                    WHERE a.appointment_id = ? AND a.provider_id = ?";
$stmt_appointment = $conn->prepare($sql_appointment);
$stmt_appointment->bind_param("ii", $appointment_id, $provider_id);
$stmt_appointment->execute();
$appointment = $stmt_appointment->get_result()->fetch_assoc();

if (!$appointment) {
    die('Error: Appointment not found or you do not have permission to access it.');
}

// Check if consultation already exists
$sql_check_consult = "SELECT * FROM consultation_records WHERE appointment_id = ?";
$stmt_check = $conn->prepare($sql_check_consult);
$stmt_check->bind_param("i", $appointment_id);
$stmt_check->execute();
$existing_consultation = $stmt_check->get_result()->fetch_assoc();

// Determine if read-only (completed consultations)
$is_readonly = $existing_consultation && $existing_consultation['status'] === 'COMPLETED';

// Handle form submission (BEFORE header)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_readonly) {
    $chief_complaint = clean_input($_POST['chief_complaint']);
    $assessment = clean_input($_POST['assessment']);
    $diagnosis = clean_input($_POST['diagnosis']);
    $treatment_plan = clean_input($_POST['treatment_plan']);
    $follow_up = clean_input($_POST['follow_up']);
    $action = $_POST['action']; // 'save_draft' or 'complete'
    
    $status = ($action === 'complete') ? 'COMPLETED' : 'DRAFT';
    
    // Validation for completion
    $errors = [];
    if ($action === 'complete') {
        if (empty($chief_complaint)) $errors[] = 'Chief complaint is required';
        if (empty($assessment)) $errors[] = 'Assessment is required';
        if (empty($diagnosis)) $errors[] = 'Diagnosis is required';
        if (empty($treatment_plan)) $errors[] = 'Treatment plan is required';
    }
    
    if (empty($errors)) {
        if ($existing_consultation) {
            // Update existing
            $sql_update = "UPDATE consultation_records 
                          SET chief_complaint = ?, 
                              assessment = ?, 
                              diagnosis = ?, 
                              treatment_plan = ?, 
                              follow_up = ?,
                              status = ?
                          WHERE consultation_id = ? AND provider_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("ssssssii", 
                $chief_complaint, $assessment, $diagnosis, $treatment_plan, $follow_up, $status,
                $existing_consultation['consultation_id'], $provider_id
            );
            
            if ($stmt_update->execute()) {
                // If completing, also update appointment status
                if ($status === 'COMPLETED') {
                    $sql_update_apt = "UPDATE appointments SET status = 'COMPLETED' WHERE appointment_id = ?";
                    $stmt_update_apt = $conn->prepare($sql_update_apt);
                    $stmt_update_apt->bind_param("i", $appointment_id);
                    $stmt_update_apt->execute();
                    
                    log_audit($user_id, 'CONSULTATION_COMPLETED', 'consultation_records', 
                             $existing_consultation['consultation_id'], 
                             "Completed consultation for appointment $appointment_id");
                    
                    set_flash_message('Consultation completed successfully!', 'success');
                } else {
                    log_audit($user_id, 'CONSULTATION_UPDATED', 'consultation_records', 
                             $existing_consultation['consultation_id'], 
                             "Updated consultation draft");
                    
                    set_flash_message('Draft saved successfully.', 'success');
                }
                
                // Refresh
                header('Location: create_consultation.php?appointment_id=' . $appointment_id);
                exit;
            } else {
                set_flash_message('Failed to update consultation.', 'danger');
            }
        } else {
            // Create new
            $sql_insert = "INSERT INTO consultation_records 
                          (appointment_id, patient_id, provider_id, 
                           chief_complaint, assessment, diagnosis, treatment_plan, follow_up,
                           status, created_at)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iiissssss", 
                $appointment_id, $appointment['patient_id'], $provider_id,
                $chief_complaint, $assessment, $diagnosis, $treatment_plan, $follow_up, $status
            );
            
            if ($stmt_insert->execute()) {
                $consultation_id = $conn->insert_id;
                
                // If completing, also update appointment status
                if ($status === 'COMPLETED') {
                    $sql_update_apt = "UPDATE appointments SET status = 'COMPLETED' WHERE appointment_id = ?";
                    $stmt_update_apt = $conn->prepare($sql_update_apt);
                    $stmt_update_apt->bind_param("i", $appointment_id);
                    $stmt_update_apt->execute();
                    
                    log_audit($user_id, 'CONSULTATION_COMPLETED', 'consultation_records', 
                             $consultation_id, 
                             "Completed consultation for appointment $appointment_id");
                    
                    set_flash_message('Consultation completed successfully!', 'success');
                } else {
                    log_audit($user_id, 'CONSULTATION_CREATED', 'consultation_records', 
                             $consultation_id, 
                             "Created consultation draft");
                    
                    set_flash_message('Draft saved successfully.', 'success');
                }
                
                // Refresh
                header('Location: create_consultation.php?appointment_id=' . $appointment_id);
                exit;
            } else {
                set_flash_message('Failed to create consultation.', 'danger');
            }
        }
    } else {
        set_flash_message(implode(', ', $errors), 'danger');
    }
    
    // Refresh consultation data if errors
    $stmt_check->execute();
    $existing_consultation = $stmt_check->get_result()->fetch_assoc();
    $is_readonly = $existing_consultation && $existing_consultation['status'] === 'COMPLETED';
}

// Calculate age
$age = null;
if ($appointment['date_of_birth']) {
    $dob = new DateTime($appointment['date_of_birth']);
    $now = new DateTime();
    $age = $dob->diff($now)->y;
}

// NOW load header
$page_title = $is_readonly ? 'View Consultation' : 'Consultation Record';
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
        <?php echo render_icon('clipboard'); ?>
        <?php echo $is_readonly ? 'View Consultation Record' : 'Consultation Record'; ?>
    </h1>
    <p class="dashboard-subtitle">
        <?php echo htmlspecialchars($appointment['patient_name']); ?> - 
        <?php echo date('F j, Y', strtotime($appointment['appointment_datetime'])); ?>
    </p>
</div>

<?php if ($is_readonly): ?>
    <div class="alert alert-info mb-xl">
        <?php echo render_icon('info'); ?>
        <span>This consultation has been completed and cannot be edited.</span>
    </div>
<?php endif; ?>

<div class="consultation-form-layout">
    <!-- Main Form Column -->
    <div class="consultation-form-main">
        <div class="card">
            <div class="card-header-primary">
                <h2>Consultation Details</h2>
            </div>
            
            <form method="POST" class="consultation-form">
                <div class="form-group">
                    <label for="chief_complaint" class="form-label required">
                        <?php echo render_icon('alert-circle'); ?>
                        Chief Complaint
                    </label>
                    <textarea name="chief_complaint" 
                              id="chief_complaint" 
                              class="form-control" 
                              rows="3" 
                              <?php echo $is_readonly ? 'readonly' : 'required'; ?>
                              placeholder="What is the patient's main concern or reason for visit?"><?php echo $existing_consultation ? htmlspecialchars($existing_consultation['chief_complaint']) : ''; ?></textarea>
                    <small class="form-text">Patient's primary symptoms or concerns</small>
                </div>

                <div class="form-group">
                    <label for="assessment" class="form-label required">
                        <?php echo render_icon('clipboard'); ?>
                        Clinical Assessment
                    </label>
                    <textarea name="assessment" 
                              id="assessment" 
                              class="form-control" 
                              rows="5" 
                              <?php echo $is_readonly ? 'readonly' : 'required'; ?>
                              placeholder="Clinical observations, vital signs, physical examination findings..."><?php echo $existing_consultation ? htmlspecialchars($existing_consultation['assessment']) : ''; ?></textarea>
                    <small class="form-text">Your clinical findings and observations</small>
                </div>

                <div class="form-group">
                    <label for="diagnosis" class="form-label required">
                        <?php echo render_icon('activity'); ?>
                        Diagnosis
                    </label>
                    <textarea name="diagnosis" 
                              id="diagnosis" 
                              class="form-control" 
                              rows="3" 
                              <?php echo $is_readonly ? 'readonly' : 'required'; ?>
                              placeholder="Medical diagnosis or condition identified..."><?php echo $existing_consultation ? htmlspecialchars($existing_consultation['diagnosis']) : ''; ?></textarea>
                    <small class="form-text">Clinical diagnosis based on assessment</small>
                </div>

                <div class="form-group">
                    <label for="treatment_plan" class="form-label required">
                        <?php echo render_icon('heart'); ?>
                        Treatment Plan
                    </label>
                    <textarea name="treatment_plan" 
                              id="treatment_plan" 
                              class="form-control" 
                              rows="5" 
                              <?php echo $is_readonly ? 'readonly' : 'required'; ?>
                              placeholder="Medications, procedures, lifestyle changes, therapy recommendations..."><?php echo $existing_consultation ? htmlspecialchars($existing_consultation['treatment_plan']) : ''; ?></textarea>
                    <small class="form-text">Prescribed treatment, medications, and care plan</small>
                </div>

                <div class="form-group">
                    <label for="follow_up" class="form-label">
                        <?php echo render_icon('calendar'); ?>
                        Follow-up Instructions
                    </label>
                    <textarea name="follow_up" 
                              id="follow_up" 
                              class="form-control" 
                              rows="3" 
                              <?php echo $is_readonly ? 'readonly' : ''; ?>
                              placeholder="When should patient return? What to monitor? Warning signs to watch for..."><?php echo $existing_consultation ? htmlspecialchars($existing_consultation['follow_up']) : ''; ?></textarea>
                    <small class="form-text">Next steps and follow-up care instructions</small>
                </div>

                <?php if (!$is_readonly): ?>
                    <div class="form-actions">
                        <button type="submit" name="action" value="complete" class="btn btn-success">
                            <?php echo render_icon('check-circle'); ?>
                            Complete & Submit
                        </button>
                        <button type="submit" name="action" value="save_draft" class="btn btn-outline-secondary">
                            <?php echo render_icon('save'); ?>
                            Save as Draft
                        </button>
                        <a href="appointments.php" class="btn btn-ghost">
                            Cancel
                        </a>
                    </div>
                    
                    <div class="alert alert-warning">
                        <?php echo render_icon('alert-circle'); ?>
                        <span><strong>Note:</strong> All fields marked with * are required to complete the consultation. You can save as draft to continue later.</span>
                    </div>
                <?php else: ?>
                    <div class="form-actions">
                        <a href="appointments.php" class="btn btn-primary">
                            <?php echo render_icon('arrow-left'); ?>
                            Back to Appointments
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Sidebar Column -->
    <div class="consultation-form-sidebar">
        
        <!-- Patient Info -->
        <div class="card mb-lg">
            <div class="card-title">
                <?php echo render_icon('user'); ?>
                Patient Information
            </div>
            
            <div class="info-list">
                <div class="info-item">
                    <span class="info-label">Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($appointment['patient_name']); ?></span>
                </div>
                <?php if ($age): ?>
                    <div class="info-item">
                        <span class="info-label">Age</span>
                        <span class="info-value"><?php echo $age; ?> years old</span>
                    </div>
                <?php endif; ?>
                <div class="info-item">
                    <span class="info-label">Phone</span>
                    <span class="info-value"><?php echo htmlspecialchars($appointment['patient_phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($appointment['patient_email']); ?></span>
                </div>
            </div>
            
            <?php if ($appointment['allergies']): ?>
                <div class="section-divider"></div>
                <div class="alert alert-danger" style="margin: 0;">
                    <?php echo render_icon('alert-triangle'); ?>
                    <div>
                        <strong>Allergies:</strong>
                        <p style="margin: var(--space-xs) 0 0 0; font-size: var(--font-size-sm);">
                            <?php echo nl2br(htmlspecialchars($appointment['allergies'])); ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="section-divider"></div>
            
            <a href="view_patient.php?patient_id=<?php echo $appointment['patient_id']; ?>" 
               class="btn btn-outline-primary btn-sm btn-block">
                <?php echo render_icon('file-text'); ?>
                View Full Medical History
            </a>
        </div>

        <!-- Appointment Info -->
        <div class="card mb-lg">
            <div class="card-title">
                <?php echo render_icon('calendar'); ?>
                Appointment Details
            </div>
            
            <div class="info-list">
                <div class="info-item">
                    <span class="info-label">Date</span>
                    <span class="info-value"><?php echo date('F j, Y', strtotime($appointment['appointment_datetime'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Time</span>
                    <span class="info-value"><?php echo date('g:i A', strtotime($appointment['appointment_datetime'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Type</span>
                    <span class="info-value">
                        <span class="badge <?php echo $appointment['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                            <?php echo $appointment['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                        </span>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="info-value"><?php echo get_status_badge($appointment['status']); ?></span>
                </div>
            </div>
            
            <?php if ($appointment['notes']): ?>
                <div class="section-divider"></div>
                <div>
                    <strong class="text-primary" style="font-size: var(--font-size-sm); display: block; margin-bottom: var(--space-xs);">Patient Notes:</strong>
                    <p class="text-secondary" style="font-size: var(--font-size-sm); margin: 0; line-height: var(--line-height-relaxed);">
                        <?php echo nl2br(htmlspecialchars($appointment['notes'])); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Record Status -->
        <?php if ($existing_consultation): ?>
            <div class="card">
                <div style="text-align: center;">
                    <p style="margin-bottom: var(--space-sm); color: var(--text-secondary); font-size: var(--font-size-sm);">
                        <strong>Record Status</strong>
                    </p>
                    <span class="badge <?php echo $existing_consultation['status'] === 'COMPLETED' ? 'badge-success' : 'badge-warning'; ?>" 
                          style="font-size: var(--font-size-base); padding: var(--space-sm) var(--space-md);">
                        <?php echo $existing_consultation['status']; ?>
                    </span>
                    <p style="margin-top: var(--space-md); margin-bottom: 0; color: var(--text-tertiary); font-size: var(--font-size-xs);">
                        Created: <?php echo date('M j, Y g:i A', strtotime($existing_consultation['created_at'])); ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
