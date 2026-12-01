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

// Handle status updates (BEFORE header.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_no_show'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    
    // Verify appointment belongs to this provider
    $sql_verify = "SELECT * FROM appointments WHERE appointment_id = ? AND provider_id = ?";
    $stmt_verify = $conn->prepare($sql_verify);
    $stmt_verify->bind_param("ii", $appointment_id, $provider_id);
    $stmt_verify->execute();
    $appointment = $stmt_verify->get_result()->fetch_assoc();
    
    if ($appointment) {
        $sql_update = "UPDATE appointments SET status = 'NO_SHOW' WHERE appointment_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("i", $appointment_id);
        
        if ($stmt_update->execute()) {
            // Log status change
            $sql_history = "INSERT INTO appointment_status_history 
                           (appointment_id, old_status, new_status, changed_by, reason, changed_at)
                           VALUES (?, ?, 'NO_SHOW', ?, 'Patient did not show up', NOW())";
            $stmt_history = $conn->prepare($sql_history);
            $stmt_history->bind_param("isi", $appointment_id, $appointment['status'], $user_id);
            $stmt_history->execute();
            
            log_audit($user_id, 'APPOINTMENT_NO_SHOW', 'appointments', $appointment_id, 'Marked as no-show');
            
            set_flash_message('Appointment marked as no-show.', 'success');
            header('Location: appointments.php?filter=' . ($_GET['filter'] ?? 'all'));
            exit;
        } else {
            set_flash_message('Failed to update appointment status.', 'danger');
        }
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query based on filter
$sql_appointments = "SELECT a.*, 
                            pp.full_name as patient_name,
                            pp.phone as patient_phone,
                            pp.date_of_birth
                     FROM appointments a
                     JOIN patient_profiles pp ON a.patient_id = pp.patient_id
                     WHERE a.provider_id = ?";

switch ($filter) {
    case 'today':
        $sql_appointments .= " AND DATE(a.appointment_datetime) = CURDATE() AND a.status NOT IN ('CANCELLED', 'NO_SHOW')";
        break;
    case 'upcoming':
        $sql_appointments .= " AND a.appointment_datetime > NOW() AND a.status NOT IN ('CANCELLED', 'COMPLETED', 'NO_SHOW')";
        break;
    case 'completed':
        $sql_appointments .= " AND a.status = 'COMPLETED'";
        break;
    case 'cancelled':
        $sql_appointments .= " AND a.status IN ('CANCELLED', 'NO_SHOW')";
        break;
}

$sql_appointments .= " ORDER BY a.appointment_datetime DESC";

$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->bind_param("i", $provider_id);
$stmt_appointments->execute();
$appointments = $stmt_appointments->get_result();

// Get counts for filter badges
$sql_counts = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN DATE(appointment_datetime) = CURDATE() AND status NOT IN ('CANCELLED', 'NO_SHOW') THEN 1 ELSE 0 END) as today,
                SUM(CASE WHEN appointment_datetime > NOW() AND status NOT IN ('CANCELLED', 'COMPLETED', 'NO_SHOW') THEN 1 ELSE 0 END) as upcoming,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status IN ('CANCELLED', 'NO_SHOW') THEN 1 ELSE 0 END) as cancelled
               FROM appointments WHERE provider_id = ?";
$stmt_counts = $conn->prepare($sql_counts);
$stmt_counts->bind_param("i", $provider_id);
$stmt_counts->execute();
$counts = $stmt_counts->get_result()->fetch_assoc();

// NOW load header
$page_title = 'My Appointments';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('calendar'); ?>
        My Appointments
    </h1>
    <p class="dashboard-subtitle">
        View and manage your patient appointments
    </p>
</div>

<!-- Filter Tabs -->
<div class="filter-tabs mb-xl">
    <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
        All
        <span class="filter-tab-badge"><?php echo $counts['total']; ?></span>
    </a>
    <a href="?filter=today" class="filter-tab <?php echo $filter === 'today' ? 'active' : ''; ?>">
        Today
        <span class="filter-tab-badge"><?php echo $counts['today']; ?></span>
    </a>
    <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
        Upcoming
        <span class="filter-tab-badge"><?php echo $counts['upcoming']; ?></span>
    </a>
    <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">
        Completed
        <span class="filter-tab-badge"><?php echo $counts['completed']; ?></span>
    </a>
    <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">
        Cancelled
        <span class="filter-tab-badge"><?php echo $counts['cancelled']; ?></span>
    </a>
</div>

<!-- Appointments List -->
<?php if ($appointments->num_rows > 0): ?>
    <div class="appointments-list">
        <?php while ($apt = $appointments->fetch_assoc()): ?>
            <?php 
            $is_today = date('Y-m-d', strtotime($apt['appointment_datetime'])) === date('Y-m-d');
            $is_past = strtotime($apt['appointment_datetime']) < time();
            $is_upcoming = strtotime($apt['appointment_datetime']) >= time() && !in_array($apt['status'], ['CANCELLED', 'COMPLETED', 'NO_SHOW']);
            $can_start = $apt['status'] === 'CHECKED_IN';
            $can_mark_no_show = $is_past && !in_array($apt['status'], ['COMPLETED', 'NO_SHOW', 'CANCELLED']);
            
            // Calculate age
            $age = null;
            if ($apt['date_of_birth']) {
                $dob = new DateTime($apt['date_of_birth']);
                $now = new DateTime();
                $age = $dob->diff($now)->y;
            }
            ?>
            
            <div class="appointment-card <?php echo $is_today && $is_upcoming ? 'appointment-card-today' : ''; ?>">
                <div class="appointment-card-date">
                    <div class="date-day"><?php echo date('d', strtotime($apt['appointment_datetime'])); ?></div>
                    <div class="date-month"><?php echo date('M Y', strtotime($apt['appointment_datetime'])); ?></div>
                    <?php if ($is_today): ?>
                        <span class="badge badge-warning">Today</span>
                    <?php endif; ?>
                </div>
                
                <div class="appointment-card-content">
                    <div class="appointment-card-header">
                        <div>
                            <h3 class="appointment-card-patient">
                                <?php echo htmlspecialchars($apt['patient_name']); ?>
                                <?php if ($age): ?>
                                    <span class="text-tertiary" style="font-size: var(--font-size-sm); font-weight: var(--font-weight-normal);">
                                        (<?php echo $age; ?> years)
                                    </span>
                                <?php endif; ?>
                            </h3>
                            <div class="appointment-card-meta">
                                <span>
                                    <?php echo render_icon('clock'); ?>
                                    <?php echo date('l, F j, Y - g:i A', strtotime($apt['appointment_datetime'])); ?>
                                </span>
                                <span>
                                    <?php echo render_icon('phone'); ?>
                                    <?php echo htmlspecialchars($apt['patient_phone']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="appointment-card-status">
                            <?php echo get_status_badge($apt['status']); ?>
                            <span class="badge <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($apt['notes']): ?>
                        <div class="appointment-card-notes">
                            <?php echo render_icon('file-text'); ?>
                            <div>
                                <strong>Patient Notes:</strong>
                                <p><?php echo nl2br(htmlspecialchars($apt['notes'])); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="appointment-card-actions">
                        <?php if ($can_start): ?>
                            <a href="create_consultation.php?appointment_id=<?php echo $apt['appointment_id']; ?>" 
                               class="btn btn-success btn-sm">
                                <?php echo render_icon('clipboard'); ?>
                                Start Consultation
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($apt['status'] === 'COMPLETED'): ?>
                            <?php
                            // Check if consultation exists
                            $sql_consult = "SELECT consultation_id FROM consultation_records WHERE appointment_id = ?";
                            $stmt_consult = $conn->prepare($sql_consult);
                            $stmt_consult->bind_param("i", $apt['appointment_id']);
                            $stmt_consult->execute();
                            $consult_result = $stmt_consult->get_result()->fetch_assoc();
                            ?>
                            <?php if ($consult_result): ?>
                                <a href="create_consultation.php?appointment_id=<?php echo $apt['appointment_id']; ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    <?php echo render_icon('eye'); ?>
                                    View Consultation
                                </a>
                            <?php else: ?>
                                <a href="create_consultation.php?appointment_id=<?php echo $apt['appointment_id']; ?>" 
                                   class="btn btn-outline-warning btn-sm">
                                    <?php echo render_icon('alert-circle'); ?>
                                    Add Consultation Notes
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <a href="view_patient.php?patient_id=<?php echo $apt['patient_id']; ?>" 
                           class="btn btn-outline-secondary btn-sm">
                            <?php echo render_icon('user'); ?>
                            Patient Profile
                        </a>
                        
                        <?php if ($can_mark_no_show): ?>
                            <button type="button" 
                                    class="btn btn-outline-danger btn-sm"
                                    onclick="openNoShowModal<?php echo $apt['appointment_id']; ?>()">
                                <?php echo render_icon('user-x'); ?>
                                Mark No-Show
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($can_mark_no_show): ?>
                <!-- No-Show Modal -->
                <div id="noShowModal<?php echo $apt['appointment_id']; ?>" class="modal-overlay" onclick="closeNoShowModal<?php echo $apt['appointment_id']; ?>()">
                    <div class="modal-content" onclick="event.stopPropagation()">
                        <div class="modal-header">
                            <h3>Mark as No-Show</h3>
                            <button type="button" class="modal-close" onclick="closeNoShowModal<?php echo $apt['appointment_id']; ?>()">
                                <?php echo render_icon('x'); ?>
                            </button>
                        </div>
                        <form method="POST">
                            <div class="modal-body">
                                <p>Are you sure you want to mark this appointment as no-show?</p>
                                <div class="info-box">
                                    <p><strong><?php echo htmlspecialchars($apt['patient_name']); ?></strong></p>
                                    <p><?php echo date('l, F j, Y - g:i A', strtotime($apt['appointment_datetime'])); ?></p>
                                </div>
                                <input type="hidden" name="appointment_id" value="<?php echo $apt['appointment_id']; ?>">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" onclick="closeNoShowModal<?php echo $apt['appointment_id']; ?>()">
                                    Cancel
                                </button>
                                <button type="submit" name="mark_no_show" class="btn btn-danger">
                                    Mark No-Show
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <script>
                function openNoShowModal<?php echo $apt['appointment_id']; ?>() {
                    document.getElementById('noShowModal<?php echo $apt['appointment_id']; ?>').classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
                
                function closeNoShowModal<?php echo $apt['appointment_id']; ?>() {
                    document.getElementById('noShowModal<?php echo $apt['appointment_id']; ?>').classList.remove('active');
                    document.body.style.overflow = '';
                }
                </script>
            <?php endif; ?>
            
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">
            <?php echo render_icon('calendar'); ?>
        </div>
        <h3 class="empty-state-title">No Appointments Found</h3>
        <p class="empty-state-text">
            <?php 
            if ($filter === 'today') {
                echo "You don't have any appointments scheduled for today.";
            } elseif ($filter === 'upcoming') {
                echo "You don't have any upcoming appointments.";
            } elseif ($filter === 'completed') {
                echo "You haven't completed any appointments yet.";
            } elseif ($filter === 'cancelled') {
                echo "No cancelled appointments.";
            } else {
                echo "You don't have any appointments yet.";
            }
            ?>
        </p>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
