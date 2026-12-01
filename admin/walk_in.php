<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_STAFF, ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get all patients for selection
$sql_patients = "SELECT pp.patient_id, pp.full_name, pp.phone, u.email 
                 FROM patient_profiles pp
                 JOIN users u ON pp.user_id = u.user_id
                 WHERE u.is_active = 1
                 ORDER BY pp.full_name ASC";
$stmt_patients = $conn->prepare($sql_patients);
$stmt_patients->execute();
$patients = $stmt_patients->get_result();

// Get all active providers
$sql_providers = "SELECT provider_id, full_name, specialization, consultation_type 
                  FROM healthcare_providers 
                  WHERE is_active = 1
                  ORDER BY full_name ASC";
$stmt_providers = $conn->prepare($sql_providers);
$stmt_providers->execute();
$providers = $stmt_providers->get_result();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_walkin'])) {
    $patient_id = (int)$_POST['patient_id'];
    $provider_id = (int)$_POST['provider_id'];
    $consultation_type = clean_input($_POST['consultation_type']);
    $appointment_date = clean_input($_POST['appointment_date']);
    $appointment_time = clean_input($_POST['appointment_time']);
    $notes = clean_input($_POST['notes']);
    
    // Combine date and time
    $appointment_datetime = $appointment_date . ' ' . $appointment_time . ':00';
    
    // Validate datetime is not in the past
    if (strtotime($appointment_datetime) < time()) {
        set_flash_message('Cannot create appointment in the past.', 'danger');
    } else {
        // Check for conflicts
        $sql_conflict = "SELECT appointment_id FROM appointments 
                        WHERE provider_id = ? 
                          AND appointment_datetime = ?
                          AND status NOT IN ('CANCELLED', 'NO_SHOW')";
        $stmt_conflict = $conn->prepare($sql_conflict);
        $stmt_conflict->bind_param("is", $provider_id, $appointment_datetime);
        $stmt_conflict->execute();
        
        if ($stmt_conflict->get_result()->num_rows > 0) {
            set_flash_message('Time slot already booked. Please select another time.', 'warning');
        } else {
            // Create walk-in appointment
            $duration = 30; // Default 30 minutes
            
            $sql_insert = "INSERT INTO appointments 
                          (patient_id, provider_id, appointment_datetime, duration_minutes, 
                           consultation_type, status, notes, created_at)
                          VALUES (?, ?, ?, ?, ?, 'CONFIRMED', ?, NOW())";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iisiss", 
                $patient_id, $provider_id, $appointment_datetime, $duration, 
                $consultation_type, $notes
            );
            
            if ($stmt_insert->execute()) {
                $appointment_id = $conn->insert_id;
                
                log_audit($user_id, 'WALK_IN_CREATED', 'appointments', $appointment_id, 
                         "Walk-in appointment created for patient $patient_id");
                
                set_flash_message('Walk-in appointment created successfully!', 'success');
                header('Location: staff_dashboard.php');
                exit;
            } else {
                set_flash_message('Failed to create appointment: ' . $conn->error, 'danger');
            }
        }
    }
}

// Get today's available providers
$today_dow = date('N'); // 1 = Monday, 7 = Sunday
$sql_available = "SELECT DISTINCT hp.full_name, hp.specialization, hp.consultation_type
                 FROM healthcare_providers hp
                 JOIN provider_schedules ps ON hp.provider_id = ps.provider_id
                 WHERE hp.is_active = 1 
                   AND ps.day_of_week = ?
                   AND ps.is_active = 1
                 ORDER BY hp.full_name";
$stmt_available = $conn->prepare($sql_available);
$stmt_available->bind_param("i", $today_dow);
$stmt_available->execute();
$available = $stmt_available->get_result();

// NOW load header
$page_title = 'Walk-in Registration';
require_once '../includes/header.php';
?>

<!-- Back Button -->
<div class="mb-md">
    <a href="staff_dashboard.php" class="btn btn-ghost btn-sm">
        <?php echo render_icon('arrow-left'); ?>
        Back to Dashboard
    </a>
</div>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('user-plus'); ?>
        Walk-in Registration
    </h1>
    <p class="dashboard-subtitle">
        Register a patient who arrived without an appointment
    </p>
</div>

<!-- Main Layout -->
<div class="create-user-layout">
    
    <!-- Main Form -->
    <div class="create-user-main">
        <div class="card">
            <form method="POST" id="walkInForm">
                
                <!-- Step Indicator -->
                <div class="form-section">
                    <div class="step-indicator">
                        <div class="step-item">
                            <div class="step-number">1</div>
                            <div class="step-label">Patient</div>
                        </div>
                        <div class="step-item">
                            <div class="step-number">2</div>
                            <div class="step-label">Provider</div>
                        </div>
                        <div class="step-item">
                            <div class="step-number">3</div>
                            <div class="step-label">Time Slot</div>
                        </div>
                    </div>
                </div>

                <!-- Patient Selection -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <?php echo render_icon('user'); ?>
                        Select Patient
                    </h3>
                    
                    <div class="form-group">
                        <label for="patient_id" class="form-label required">Patient</label>
                        <select name="patient_id" id="patient_id" class="form-control form-control-lg" required>
                            <option value="">-- Search and Select Patient --</option>
                            <?php while ($patient = $patients->fetch_assoc()): ?>
                                <option value="<?php echo $patient['patient_id']; ?>"
                                        data-phone="<?php echo htmlspecialchars($patient['phone']); ?>"
                                        data-email="<?php echo htmlspecialchars($patient['email']); ?>">
                                    <?php echo htmlspecialchars($patient['full_name']); ?> - 
                                    <?php echo htmlspecialchars($patient['phone']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="form-text">Search by patient name or phone number</small>
                    </div>
                    
                    <!-- Selected Patient Info -->
                    <div id="selectedPatientInfo" class="info-card" style="display: none;">
                        <h4>Selected Patient:</h4>
                        <div class="info-item">
                            <strong>Phone:</strong> <span id="patientPhone"></span>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong> <span id="patientEmail"></span>
                        </div>
                    </div>
                </div>

                <!-- Provider Selection -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <?php echo render_icon('user-check'); ?>
                        Select Provider
                    </h3>
                    
                    <div class="form-group">
                        <label for="provider_id" class="form-label required">Healthcare Provider</label>
                        <select name="provider_id" id="provider_id" class="form-control form-control-lg" required>
                            <option value="">-- Select Healthcare Provider --</option>
                            <?php 
                            $providers->data_seek(0);
                            while ($provider = $providers->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $provider['provider_id']; ?>"
                                        data-type="<?php echo $provider['consultation_type']; ?>"
                                        data-specialization="<?php echo htmlspecialchars($provider['specialization']); ?>">
                                    <?php echo htmlspecialchars($provider['full_name']); ?> - 
                                    <?php echo htmlspecialchars($provider['specialization']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <!-- Selected Provider Info -->
                    <div id="selectedProviderInfo" class="info-card" style="display: none;">
                        <h4>Specialization:</h4>
                        <p id="providerSpecialization"></p>
                    </div>
                    
                    <!-- Consultation Type (auto-populated) -->
                    <input type="hidden" name="consultation_type" id="consultation_type" value="">
                </div>

                <!-- Date & Time Selection -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <?php echo render_icon('calendar'); ?>
                        Appointment Time
                    </h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date" class="form-label required">Appointment Date</label>
                            <input type="date" 
                                   name="appointment_date" 
                                   id="appointment_date" 
                                   class="form-control form-control-lg" 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   max="<?php echo date('Y-m-d', strtotime('+7 days')); ?>"
                                   value="<?php echo date('Y-m-d'); ?>"
                                   required>
                            <small class="form-text">Walk-ins can be scheduled today or up to 7 days ahead</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="appointment_time" class="form-label required">Appointment Time</label>
                            <input type="time" 
                                   name="appointment_time" 
                                   id="appointment_time" 
                                   class="form-control form-control-lg" 
                                   required>
                            <small class="form-text">Select available time slot (30-minute appointments)</small>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <?php echo render_icon('file-text'); ?>
                        Additional Notes
                    </h3>
                    
                    <div class="form-group">
                        <label for="notes" class="form-label">Notes (Optional)</label>
                        <textarea name="notes" 
                                  id="notes" 
                                  class="form-control" 
                                  rows="3" 
                                  placeholder="Any special notes or instructions..."></textarea>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="form-section">
                    <div class="alert alert-info">
                        <?php echo render_icon('info'); ?>
                        <div>
                            <strong>Note:</strong> Walk-in appointments are created with CONFIRMED status and bypass normal booking restrictions.
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="create_walkin" class="btn btn-success btn-lg btn-block">
                            <?php echo render_icon('check-circle'); ?>
                            Create Walk-in Appointment
                        </button>
                        <a href="staff_dashboard.php" class="btn btn-outline-secondary btn-block">
                            Cancel
                        </a>
                    </div>
                </div>
                
            </form>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="create-user-sidebar">
        
        <!-- Walk-in Guidelines -->
        <div class="card mb-xl">
            <h3 class="card-title">
                <?php echo render_icon('help-circle'); ?>
                Walk-in Guidelines
            </h3>
            
            <ul class="requirements-list">
                <li>Patient must be registered in the system</li>
                <li>Select appropriate provider based on patient's needs</li>
                <li>Check provider availability before scheduling</li>
                <li>Walk-ins can be scheduled today or up to 7 days ahead</li>
                <li>Default appointment duration is 30 minutes</li>
                <li>Status is automatically set to CONFIRMED</li>
                <li>Patient will be ready for immediate check-in</li>
            </ul>
        </div>

        <!-- Today's Available Providers -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('calendar'); ?>
                Today's Available Providers
            </h3>
            
            <?php if ($available->num_rows > 0): ?>
                <div class="provider-availability-list">
                    <?php while ($prov = $available->fetch_assoc()): ?>
                        <div class="provider-availability-item">
                            <div class="provider-name"><?php echo htmlspecialchars($prov['full_name']); ?></div>
                            <div class="provider-spec"><?php echo htmlspecialchars($prov['specialization']); ?></div>
                            <span class="badge <?php echo $prov['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                <?php echo $prov['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-secondary text-center">No providers scheduled for today.</p>
            <?php endif; ?>
        </div>
        
    </div>
    
</div>

<script>
// Patient selection handler
document.getElementById('patient_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const infoDiv = document.getElementById('selectedPatientInfo');
    
    if (this.value) {
        document.getElementById('patientPhone').textContent = selectedOption.dataset.phone;
        document.getElementById('patientEmail').textContent = selectedOption.dataset.email;
        infoDiv.style.display = 'block';
    } else {
        infoDiv.style.display = 'none';
    }
});

// Provider selection handler
document.getElementById('provider_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const infoDiv = document.getElementById('selectedProviderInfo');
    
    if (this.value) {
        // Auto-populate consultation type based on provider
        document.getElementById('consultation_type').value = selectedOption.dataset.type;
        document.getElementById('providerSpecialization').textContent = selectedOption.dataset.specialization;
        infoDiv.style.display = 'block';
    } else {
        infoDiv.style.display = 'none';
        document.getElementById('consultation_type').value = '';
    }
});

// Form validation
document.getElementById('walkInForm').addEventListener('submit', function(e) {
    const patientId = document.getElementById('patient_id').value;
    const providerId = document.getElementById('provider_id').value;
    const appointmentDate = document.getElementById('appointment_date').value;
    const appointmentTime = document.getElementById('appointment_time').value;
    
    if (!patientId || !providerId || !appointmentDate || !appointmentTime) {
        e.preventDefault();
        alert('Please fill in all required fields.');
        return false;
    }
    
    return confirm('Create walk-in appointment for this patient?');
});
</script>

<?php require_once '../includes/footer.php'; ?>
