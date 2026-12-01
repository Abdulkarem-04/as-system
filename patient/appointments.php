<?php
// $page_title = 'My Appointments';
// require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_STUDENT, ROLE_STAFF]);

$user_id = get_current_user_id();

// Get patient_id
$sql_patient = "SELECT patient_id FROM patient_profiles WHERE user_id = ?";
$stmt_patient = $conn->prepare($sql_patient);
$stmt_patient->bind_param("i", $user_id);
$stmt_patient->execute();
$patient = $stmt_patient->get_result()->fetch_assoc();

if (!$patient) {
    die('Error: Patient profile not found.');
}

$patient_id = $patient['patient_id'];

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_appointment'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $cancel_reason = isset($_POST['cancel_reason']) ? clean_input($_POST['cancel_reason']) : 'Patient requested cancellation';
    
    // Verify appointment belongs to this patient
    $sql_verify = "SELECT a.*, hp.full_name as provider_name
                   FROM appointments a
                   JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
                   WHERE a.appointment_id = ? AND a.patient_id = ?";
    $stmt_verify = $conn->prepare($sql_verify);
    $stmt_verify->bind_param("ii", $appointment_id, $patient_id);
    $stmt_verify->execute();
    $appointment = $stmt_verify->get_result()->fetch_assoc();
    
    if ($appointment && $appointment['status'] !== 'CANCELLED') {
        // Update appointment status
        $sql_cancel = "UPDATE appointments 
                       SET status = 'CANCELLED', 
                           notes = CONCAT(COALESCE(notes, ''), '\n[CANCELLED]: ', ?)
                       WHERE appointment_id = ?";
        $stmt_cancel = $conn->prepare($sql_cancel);
        $stmt_cancel->bind_param("si", $cancel_reason, $appointment_id);
        
        if ($stmt_cancel->execute()) {
            // Log status change in history
            $sql_history = "INSERT INTO appointment_status_history 
                           (appointment_id, old_status, new_status, changed_by, reason, changed_at)
                           VALUES (?, ?, 'CANCELLED', ?, ?, NOW())";
            $stmt_history = $conn->prepare($sql_history);
            $stmt_history->bind_param("isis", $appointment_id, $appointment['status'], $user_id, $cancel_reason);
            $stmt_history->execute();
            
            // Audit log
            log_audit($user_id, 'APPOINTMENT_CANCELLED', 'appointments', $appointment_id, 
                     "Cancelled appointment with " . $appointment['provider_name']);
            
            set_flash_message('Appointment cancelled successfully.', 'success');
        } else {
            set_flash_message('Failed to cancel appointment. Please try again.', 'danger');
        }
        
        // Redirect to prevent form resubmission (BEFORE ANY OUTPUT)
        header('Location: appointments.php?filter=' . ($_GET['filter'] ?? 'all'));
        exit;
    }
}

// 4. NOW load the header (which outputs HTML)
$page_title = 'My Appointments';
require_once '../includes/header.php';

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query based on filter
$sql_appointments = "SELECT a.*, 
                            hp.full_name as provider_name,
                            hp.specialization
                     FROM appointments a
                     JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
                     WHERE a.patient_id = ?";

switch ($filter) {
    case 'upcoming':
        $sql_appointments .= " AND a.appointment_datetime >= NOW() AND a.status NOT IN ('CANCELLED', 'COMPLETED', 'NO_SHOW')";
        break;
    case 'past':
        $sql_appointments .= " AND (a.appointment_datetime < NOW() OR a.status IN ('COMPLETED', 'CANCELLED', 'NO_SHOW'))";
        break;
    case 'cancelled':
        $sql_appointments .= " AND a.status = 'CANCELLED'";
        break;
}

$sql_appointments .= " ORDER BY a.appointment_datetime DESC";

$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->bind_param("i", $patient_id);
$stmt_appointments->execute();
$appointments = $stmt_appointments->get_result();

// Get counts for filter badges
$sql_counts = "SELECT 
                SUM(CASE WHEN appointment_datetime >= NOW() AND status NOT IN ('CANCELLED', 'COMPLETED', 'NO_SHOW') THEN 1 ELSE 0 END) as upcoming,
                SUM(CASE WHEN appointment_datetime < NOW() OR status IN ('COMPLETED', 'CANCELLED', 'NO_SHOW') THEN 1 ELSE 0 END) as past,
                SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled,
                COUNT(*) as total
               FROM appointments WHERE patient_id = ?";
$stmt_counts = $conn->prepare($sql_counts);
$stmt_counts->bind_param("i", $patient_id);
$stmt_counts->execute();
$counts = $stmt_counts->get_result()->fetch_assoc();
?>

<!-- Page Header -->
<div class="dashboard-header">
    <h1 class="dashboard-title">
        <?php echo render_icon('calendar'); ?>
        My Appointments
    </h1>
    <p class="dashboard-subtitle">
        View and manage your healthcare appointments
    </p>
</div>

<!-- Filter Tabs -->
<div class="card mb-xl">
    <div class="d-flex flex-wrap gap-md align-items-center justify-between">
        <div class="filter-tabs">
            <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                All
                <span class="badge badge-secondary"><?php echo $counts['total']; ?></span>
            </a>
            <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
                Upcoming
                <span class="badge badge-secondary"><?php echo $counts['upcoming']; ?></span>
            </a>
            <a href="?filter=past" class="filter-tab <?php echo $filter === 'past' ? 'active' : ''; ?>">
                Past
                <span class="badge badge-secondary"><?php echo $counts['past']; ?></span>
            </a>
            <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">
                Cancelled
                <span class="badge badge-secondary"><?php echo $counts['cancelled']; ?></span>
            </a>
        </div>
        
        <a href="browse_slots.php" class="btn btn-success">
            <?php echo render_icon('plus'); ?>
            Book New
        </a>
    </div>
</div>

<!-- Appointments List -->
<?php if ($appointments->num_rows > 0): ?>
    <div class="appointments-list">
        <?php while ($apt = $appointments->fetch_assoc()): ?>
            <?php 
            $is_upcoming = strtotime($apt['appointment_datetime']) >= time() && !in_array($apt['status'], ['CANCELLED', 'COMPLETED', 'NO_SHOW']);
            $can_cancel = $is_upcoming && $apt['status'] !== 'CANCELLED';
            ?>
            <div class="appointment-card <?php echo $is_upcoming ? 'upcoming' : ''; ?>">
                <div class="appointment-card-date">
                    <div class="date-day"><?php echo date('d', strtotime($apt['appointment_datetime'])); ?></div>
                    <div class="date-month"><?php echo date('M Y', strtotime($apt['appointment_datetime'])); ?></div>
                </div>
                
                <div class="appointment-card-content">
                    <div class="appointment-card-header">
                        <div>
                            <h3 class="appointment-card-provider">
                                <?php echo htmlspecialchars($apt['provider_name']); ?>
                            </h3>
                            <div class="appointment-card-meta">
                                <?php echo render_icon('briefcase'); ?>
                                <span><?php echo htmlspecialchars($apt['specialization']); ?></span>
                            </div>
                        </div>
                        <div class="appointment-card-badge">
                            <?php echo get_status_badge($apt['status']); ?>
                        </div>
                    </div>
                    
                    <div class="appointment-card-details">
                        <div class="appointment-card-info">
                            <?php echo render_icon('clock'); ?>
                            <span>
                                <strong><?php echo date('l, F j, Y', strtotime($apt['appointment_datetime'])); ?></strong>
                                at <strong><?php echo date('g:i A', strtotime($apt['appointment_datetime'])); ?></strong>
                            </span>
                        </div>
                        
                        <div class="appointment-card-info">
                            <?php echo render_icon('tag'); ?>
                            <span class="badge <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                            </span>
                        </div>
                        
                        <?php if ($apt['notes'] && !str_contains($apt['notes'], '[CANCELLED]')): ?>
                            <div class="appointment-card-notes">
                                <?php echo render_icon('file-text'); ?>
                                <span><?php echo htmlspecialchars(substr($apt['notes'], 0, 100)); ?><?php echo strlen($apt['notes']) > 100 ? '...' : ''; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="appointment-card-actions">
                        <?php if ($can_cancel): ?>
                            <button type="button" 
                                    class="btn btn-outline-danger btn-sm"
                                    onclick="showCancelModal(<?php echo $apt['appointment_id']; ?>, '<?php echo htmlspecialchars($apt['provider_name'], ENT_QUOTES); ?>', '<?php echo date('l, F j, Y - g:i A', strtotime($apt['appointment_datetime'])); ?>')">
                                <?php echo render_icon('x-circle'); ?>
                                Cancel
                            </button>
                        <?php elseif ($apt['status'] === 'COMPLETED'): ?>
                            <a href="medical_records.php?appointment_id=<?php echo $apt['appointment_id']; ?>" 
                               class="btn btn-outline-primary btn-sm">
                                <?php echo render_icon('file-text'); ?>
                                View Record
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">
            <?php echo render_icon('calendar'); ?>
        </div>
        <h3 class="empty-state-title">No appointments found</h3>
        <p class="empty-state-text">
            <?php 
            if ($filter === 'upcoming') {
                echo "You don't have any upcoming appointments.";
            } elseif ($filter === 'past') {
                echo "You don't have any past appointments.";
            } elseif ($filter === 'cancelled') {
                echo "You haven't cancelled any appointments.";
            } else {
                echo "You haven't booked any appointments yet.";
            }
            ?>
        </p>
        <a href="browse_slots.php" class="btn btn-primary">
            <?php echo render_icon('plus'); ?>
            Book Your First Appointment
        </a>
    </div>
<?php endif; ?>

<!-- Cancel Modal (Hidden by default) -->
<div class="modal" id="cancelModal">
    <div class="modal-overlay" onclick="hideCancelModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Cancel Appointment</h3>
            <button type="button" class="btn-icon" onclick="hideCancelModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <form method="POST" id="cancelForm">
            <div class="modal-body">
                <p>Are you sure you want to cancel this appointment?</p>
                <div class="alert alert-warning">
                    <div id="cancelAppointmentDetails"></div>
                </div>
                
                <input type="hidden" name="appointment_id" id="cancelAppointmentId">
                
                <div class="form-group">
                    <label for="cancel_reason" class="form-label">
                        Reason for cancellation (optional)
                    </label>
                    <textarea name="cancel_reason" 
                              id="cancel_reason"
                              class="form-control" 
                              rows="3"
                              placeholder="e.g., Schedule conflict, feeling better, etc."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideCancelModal()">
                    Keep Appointment
                </button>
                <button type="submit" name="cancel_appointment" class="btn btn-danger">
                    <?php echo render_icon('x-circle'); ?>
                    Yes, Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showCancelModal(appointmentId, providerName, appointmentDateTime) {
    document.getElementById('cancelAppointmentId').value = appointmentId;
    document.getElementById('cancelAppointmentDetails').innerHTML = 
        '<strong>' + providerName + '</strong><br>' + appointmentDateTime;
    document.getElementById('cancelModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function hideCancelModal() {
    document.getElementById('cancelModal').classList.remove('active');
    document.body.style.overflow = '';
    document.getElementById('cancelForm').reset();
}

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideCancelModal();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
