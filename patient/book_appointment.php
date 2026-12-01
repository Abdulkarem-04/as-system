<?php
// 1. FIRST: Load functions (before any function calls!)
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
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

// Get booking parameters
$provider_id = isset($_GET['provider_id']) ? (int)$_GET['provider_id'] : null;
$date = isset($_GET['date']) ? $_GET['date'] : null;
$time = isset($_GET['time']) ? $_GET['time'] : null;
$consultation_type = isset($_GET['type']) ? $_GET['type'] : 'MEDICAL';

$errors = [];

// Validate parameters
if (!$provider_id || !$date || !$time) {
    $errors[] = 'Missing booking information. Please go back and select a time slot.';
}

// Get provider info
$provider = null;
if ($provider_id) {
    $sql_provider = "SELECT * FROM healthcare_providers WHERE provider_id = ?";
    $stmt_provider = $conn->prepare($sql_provider);
    $stmt_provider->bind_param("i", $provider_id);
    $stmt_provider->execute();
    $provider = $stmt_provider->get_result()->fetch_assoc();
    
    if (!$provider) {
        $errors[] = 'Provider not found.';
    }
}

$appointment_datetime = "$date $time";

// 2. Handle POST BEFORE header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $notes = isset($_POST['notes']) ? clean_input($_POST['notes']) : '';
    
    // Double-check slot is still available
    $sql_check = "SELECT appointment_id FROM appointments 
                  WHERE provider_id = ? 
                    AND appointment_datetime = ?
                    AND status NOT IN ('CANCELLED', 'NO_SHOW')";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("is", $provider_id, $appointment_datetime);
    $stmt_check->execute();
    
    if ($stmt_check->get_result()->num_rows > 0) {
        set_flash_message('This time slot has just been booked by someone else. Please select another slot.', 'danger');
        header('Location: browse_slots.php?type=' . $consultation_type);
        exit;
    } else {
        // Create appointment
        $sql_insert = "INSERT INTO appointments 
                       (patient_id, provider_id, appointment_datetime, duration_minutes, consultation_type, status, notes, created_at) 
                       VALUES (?, ?, ?, 30, ?, 'CONFIRMED', ?, NOW())";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iisss", $patient_id, $provider_id, $appointment_datetime, $consultation_type, $notes);
        
        if ($stmt_insert->execute()) {
            $appointment_id = $conn->insert_id;
            
            // Log audit
            log_audit($user_id, 'APPOINTMENT_CREATED', 'appointments', $appointment_id, 
                     "Patient booked appointment with provider $provider_id");
            
            set_flash_message('Appointment confirmed successfully!', 'success');
            header('Location: appointments.php?filter=upcoming');
            exit;
        } else {
            set_flash_message('Failed to create appointment. Please try again.', 'danger');
        }
    }
}

// 3. NOW load header
$page_title = 'Confirm Booking';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <a href="browse_slots.php" class="btn btn-ghost btn-sm mb-md">
        <?php echo render_icon('arrow-left'); ?>
        Back to Browse Slots
    </a>
    <h1 class="dashboard-title">
        <?php echo render_icon('check-circle'); ?>
        Confirm Appointment
    </h1>
    <p class="dashboard-subtitle">
        Review and confirm your appointment details
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-xl">
        <?php echo render_icon('alert-circle'); ?>
        <div>
            <strong>Unable to proceed:</strong>
            <ul class="mb-0 mt-sm">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    
    <div class="text-center">
        <a href="browse_slots.php" class="btn btn-primary">
            <?php echo render_icon('calendar'); ?>
            Back to Booking
        </a>
    </div>
<?php elseif ($provider): ?>
    <div style="max-width: 800px; margin: 0 auto;">
        <!-- Appointment Details Card -->
        <div class="card mb-xl">
            <h2 class="card-title mb-lg">
                <?php echo render_icon('calendar'); ?>
                Appointment Details
            </h2>
            
            <div class="info-list">
                <div class="info-item">
                    <span class="info-label">Provider</span>
                    <span class="info-value"><?php echo htmlspecialchars($provider['full_name']); ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Specialization</span>
                    <span class="info-value"><?php echo htmlspecialchars($provider['specialization']); ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">License Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($provider['license_number']); ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Consultation Type</span>
                    <span class="info-value">
                        <span class="badge <?php echo $consultation_type === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                            <?php echo $consultation_type === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                        </span>
                    </span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Date</span>
                    <span class="info-value">
                        <strong><?php echo date('l, F j, Y', strtotime($date)); ?></strong>
                    </span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Time</span>
                    <span class="info-value">
                        <strong><?php echo date('g:i A', strtotime($time)); ?></strong>
                    </span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Duration</span>
                    <span class="info-value">30 minutes</span>
                </div>
            </div>
        </div>

        <!-- Confirmation Form -->
        <div class="card">
            <h2 class="card-title mb-lg">
                <?php echo render_icon('file-text'); ?>
                Additional Information
            </h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="notes" class="form-label">
                        Notes (Optional)
                    </label>
                    <textarea name="notes" 
                              id="notes" 
                              class="form-control" 
                              rows="4" 
                              placeholder="Any specific concerns or symptoms you'd like to mention..."></textarea>
                    <small class="form-text">
                        This information will help the provider prepare for your consultation.
                    </small>
                </div>

                <div class="section-divider"></div>

                <div class="d-flex flex-column gap-sm">
                    <button type="submit" class="btn btn-success btn-lg">
                        <?php echo render_icon('check'); ?>
                        Confirm Appointment
                    </button>
                    <a href="browse_slots.php?type=<?php echo $consultation_type; ?>" class="btn btn-outline-secondary">
                        <?php echo render_icon('x'); ?>
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
