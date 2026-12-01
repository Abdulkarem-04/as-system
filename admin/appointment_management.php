<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_STAFF, ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_status = clean_input($_POST['new_status']);
    $reason = clean_input($_POST['reason']);
    
    // Get current appointment
    $sql_get = "SELECT * FROM appointments WHERE appointment_id = ?";
    $stmt_get = $conn->prepare($sql_get);
    $stmt_get->bind_param("i", $appointment_id);
    $stmt_get->execute();
    $current = $stmt_get->get_result()->fetch_assoc();
    
    if ($current) {
        // Update status
        $sql_update = "UPDATE appointments SET status = ? WHERE appointment_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $new_status, $appointment_id);
        
        if ($stmt_update->execute()) {
            // Log status history
            $sql_history = "INSERT INTO appointment_status_history 
                           (appointment_id, old_status, new_status, changed_by, reason, changed_at)
                           VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt_history = $conn->prepare($sql_history);
            $stmt_history->bind_param("issis", $appointment_id, $current['status'], $new_status, $user_id, $reason);
            $stmt_history->execute();
            
            log_audit($user_id, 'APPOINTMENT_STATUS_UPDATED', 'appointments', $appointment_id, 
                     "Status changed from {$current['status']} to $new_status");
            
            set_flash_message('Appointment status updated successfully!', 'success');
        } else {
            set_flash_message('Failed to update appointment status.', 'danger');
        }
    }
    header('Location: appointment_management.php?' . http_build_query($_GET));
    exit;
}

// Handle appointment cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_appointment'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $reason = clean_input($_POST['cancel_reason']);
    
    // Get current status first
    $sql_get_status = "SELECT status FROM appointments WHERE appointment_id = ?";
    $stmt_get_status = $conn->prepare($sql_get_status);
    $stmt_get_status->bind_param("i", $appointment_id);
    $stmt_get_status->execute();
    $current_status_result = $stmt_get_status->get_result()->fetch_assoc();
    $old_status = $current_status_result['status'];
    
    $sql_cancel = "UPDATE appointments SET status = 'CANCELLED' WHERE appointment_id = ?";
    $stmt_cancel = $conn->prepare($sql_cancel);
    $stmt_cancel->bind_param("i", $appointment_id);
    
    if ($stmt_cancel->execute()) {
        // Log cancellation
        $sql_history = "INSERT INTO appointment_status_history 
                       (appointment_id, old_status, new_status, changed_by, reason, changed_at)
                       VALUES (?, ?, 'CANCELLED', ?, ?, NOW())";
        $stmt_history = $conn->prepare($sql_history);
        $stmt_history->bind_param("isis", $appointment_id, $old_status, $user_id, $reason);
        $stmt_history->execute();
        
        log_audit($user_id, 'APPOINTMENT_CANCELLED_BY_STAFF', 'appointments', $appointment_id, 
                 "Cancelled by staff: $reason");
        
        set_flash_message('Appointment cancelled successfully!', 'success');
    } else {
        set_flash_message('Failed to cancel appointment.', 'danger');
    }
    header('Location: appointment_management.php?' . http_build_query($_GET));
    exit;
}

// Get filters
$filter_status = isset($_GET['status']) ? clean_input($_GET['status']) : 'all';
$filter_date_from = isset($_GET['date_from']) ? clean_input($_GET['date_from']) : date('Y-m-d', strtotime('-7 days'));
$filter_date_to = isset($_GET['date_to']) ? clean_input($_GET['date_to']) : date('Y-m-d', strtotime('+30 days'));
$filter_provider = isset($_GET['provider']) ? (int)$_GET['provider'] : 0;
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Build query
$sql_appointments = "SELECT a.*, 
                            pp.full_name as patient_name,
                            pp.phone as patient_phone,
                            hp.full_name as provider_name,
                            hp.specialization,
                            u.email as patient_email
                     FROM appointments a
                     JOIN patient_profiles pp ON a.patient_id = pp.patient_id
                     JOIN users u ON pp.user_id = u.user_id
                     JOIN healthcare_providers hp ON a.provider_id = hp.provider_id
                     WHERE DATE(a.appointment_datetime) BETWEEN ? AND ?";

$params = [$filter_date_from, $filter_date_to];
$types = "ss";

if ($filter_status !== 'all') {
    $sql_appointments .= " AND a.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($filter_provider > 0) {
    $sql_appointments .= " AND a.provider_id = ?";
    $params[] = $filter_provider;
    $types .= "i";
}

if (!empty($search)) {
    $sql_appointments .= " AND (pp.full_name LIKE ? OR hp.full_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$sql_appointments .= " ORDER BY a.appointment_datetime DESC LIMIT 100";

$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->bind_param($types, ...$params);
$stmt_appointments->execute();
$appointments = $stmt_appointments->get_result();

// Get all providers for filter dropdown
$sql_providers = "SELECT provider_id, full_name, specialization FROM healthcare_providers ORDER BY full_name";
$stmt_providers = $conn->prepare($sql_providers);
$stmt_providers->execute();
$providers = $stmt_providers->get_result();

// Get statistics
$sql_stats = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'CONFIRMED' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status = 'CHECKED_IN' THEN 1 ELSE 0 END) as checked_in,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled
              FROM appointments 
              WHERE DATE(appointment_datetime) BETWEEN ? AND ?";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("ss", $filter_date_from, $filter_date_to);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// NOW load header
$page_title = 'Appointment Management';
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
        <?php echo render_icon('calendar'); ?>
        Appointment Management
    </h1>
    <p class="dashboard-subtitle">
        View and manage all appointments
    </p>
</div>

<!-- Statistics -->
<div class="stats-grid-6 mb-xl">
    <div class="stat-card-mini">
        <div class="stat-mini-value"><?php echo $stats['total']; ?></div>
        <div class="stat-mini-label">Total</div>
    </div>
    <div class="stat-card-mini stat-primary">
        <div class="stat-mini-value"><?php echo $stats['confirmed']; ?></div>
        <div class="stat-mini-label">Confirmed</div>
    </div>
    <div class="stat-card-mini stat-info">
        <div class="stat-mini-value"><?php echo $stats['checked_in']; ?></div>
        <div class="stat-mini-label">Checked In</div>
    </div>
    <div class="stat-card-mini stat-success">
        <div class="stat-mini-value"><?php echo $stats['completed']; ?></div>
        <div class="stat-mini-label">Completed</div>
    </div>
    <div class="stat-card-mini stat-danger">
        <div class="stat-mini-value"><?php echo $stats['cancelled']; ?></div>
        <div class="stat-mini-label">Cancelled</div>
    </div>
    <div class="stat-card-mini">
        <div class="stat-mini-label">Showing</div>
        <div class="stat-mini-value"><?php echo $appointments->num_rows; ?></div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-xl">
    <form method="GET" class="appointment-filters">
        <div class="filter-grid-5">
            <div class="form-group">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo htmlspecialchars($filter_date_from); ?>">
            </div>
            
            <div class="form-group">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo htmlspecialchars($filter_date_to); ?>">
            </div>
            
            <div class="form-group">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="CONFIRMED" <?php echo $filter_status === 'CONFIRMED' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="CHECKED_IN" <?php echo $filter_status === 'CHECKED_IN' ? 'selected' : ''; ?>>Checked In</option>
                    <option value="COMPLETED" <?php echo $filter_status === 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                    <option value="CANCELLED" <?php echo $filter_status === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="NO_SHOW" <?php echo $filter_status === 'NO_SHOW' ? 'selected' : ''; ?>>No Show</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="provider" class="form-label">Provider</label>
                <select name="provider" id="provider" class="form-control">
                    <option value="0">All Providers</option>
                    <?php while ($prov = $providers->fetch_assoc()): ?>
                        <option value="<?php echo $prov['provider_id']; ?>" <?php echo $filter_provider == $prov['provider_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($prov['full_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Patient/Provider" value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <?php echo render_icon('filter'); ?>
                Apply Filters
            </button>
            <a href="appointment_management.php" class="btn btn-ghost">
                <?php echo render_icon('x'); ?>
                Clear
            </a>
        </div>
    </form>
</div>

<!-- Appointments Table -->
<div class="card">
    <?php if ($appointments->num_rows > 0): ?>
        <div class="appointments-management-table">
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Patient</th>
                        <th>Provider</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($apt = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="appointment-datetime">
                                    <div class="appointment-date"><?php echo date('M j, Y', strtotime($apt['appointment_datetime'])); ?></div>
                                    <div class="appointment-time"><?php echo date('g:i A', strtotime($apt['appointment_datetime'])); ?></div>
                                </div>
                            </td>
                            <td>
                                <div class="patient-info">
                                    <div class="patient-name"><?php echo htmlspecialchars($apt['patient_name']); ?></div>
                                    <div class="patient-contact">
                                        <?php echo render_icon('phone'); ?>
                                        <?php echo htmlspecialchars($apt['patient_phone']); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="provider-info">
                                    <div class="provider-name"><?php echo htmlspecialchars($apt['provider_name']); ?></div>
                                    <div class="provider-spec"><?php echo htmlspecialchars($apt['specialization']); ?></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                    <?php echo $apt['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                                </span>
                            </td>
                            <td><?php echo get_status_badge($apt['status']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($apt['status'] === 'CONFIRMED'): ?>
                                        <button type="button" 
                                                class="btn btn-success btn-sm"
                                                onclick="openStatusModal(<?php echo $apt['appointment_id']; ?>)">
                                            <?php echo render_icon('user-check'); ?>
                                            Check In
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if (!in_array($apt['status'], ['COMPLETED', 'CANCELLED', 'NO_SHOW'])): ?>
                                        <button type="button" 
                                                class="btn btn-danger btn-sm"
                                                onclick="openCancelModal(<?php echo $apt['appointment_id']; ?>, '<?php echo htmlspecialchars($apt['patient_name'], ENT_QUOTES); ?>')">
                                            <?php echo render_icon('x'); ?>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button type="button" 
                                            class="btn btn-outline-primary btn-sm"
                                            onclick='openDetailsModal(<?php echo json_encode($apt); ?>)'>
                                        <?php echo render_icon('eye'); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($appointments->num_rows >= 100): ?>
            <div class="alert alert-info" style="margin: var(--space-lg); margin-top: 0;">
                <?php echo render_icon('info'); ?>
                Showing first 100 results. Use filters to narrow down your search.
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <?php echo render_icon('calendar'); ?>
            </div>
            <h3 class="empty-state-title">No Appointments Found</h3>
            <p class="empty-state-text">
                Try adjusting your filters or date range
            </p>
        </div>
    <?php endif; ?>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="modal-overlay" onclick="closeStatusModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3>Update Appointment Status</h3>
            <button type="button" class="modal-close" onclick="closeStatusModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <form method="POST" id="statusForm">
            <div class="modal-body">
                <input type="hidden" name="appointment_id" id="status_appointment_id">
                
                <div class="form-group">
                    <label for="new_status" class="form-label required">New Status</label>
                    <select name="new_status" id="new_status" class="form-control" required>
                        <option value="CHECKED_IN">Checked In</option>
                        <option value="NO_SHOW">No Show</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="reason" class="form-label">Reason (Optional)</label>
                    <input type="text" name="reason" id="reason" class="form-control" placeholder="Status change reason">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeStatusModal()">
                    Cancel
                </button>
                <button type="submit" name="update_status" class="btn btn-primary">
                    Update Status
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Cancel Appointment Modal -->
<div id="cancelModal" class="modal-overlay" onclick="closeCancelModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3>Cancel Appointment</h3>
            <button type="button" class="modal-close" onclick="closeCancelModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <form method="POST" id="cancelForm">
            <div class="modal-body">
                <p>Cancel appointment for <strong id="cancel_patient_name"></strong>?</p>
                <input type="hidden" name="appointment_id" id="cancel_appointment_id">
                
                <div class="form-group">
                    <label for="cancel_reason" class="form-label required">Cancellation Reason</label>
                    <textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="3" required placeholder="Please provide a reason for cancellation..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeCancelModal()">
                    Close
                </button>
                <button type="submit" name="cancel_appointment" class="btn btn-danger">
                    Cancel Appointment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Appointment Details Modal -->
<div id="detailsModal" class="modal-overlay" onclick="closeDetailsModal()">
    <div class="modal-content modal-large" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3>Appointment Details</h3>
            <button type="button" class="modal-close" onclick="closeDetailsModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <div class="modal-body">
            <div class="details-grid" id="detailsContent">
                <!-- Content populated by JavaScript -->
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDetailsModal()">
                Close
            </button>
        </div>
    </div>
</div>

<script>
// Status Modal
function openStatusModal(appointmentId) {
    document.getElementById('status_appointment_id').value = appointmentId;
    document.getElementById('statusModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('active');
    document.body.style.overflow = '';
    document.getElementById('statusForm').reset();
}

// Cancel Modal
function openCancelModal(appointmentId, patientName) {
    document.getElementById('cancel_appointment_id').value = appointmentId;
    document.getElementById('cancel_patient_name').textContent = patientName;
    document.getElementById('cancelModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('active');
    document.body.style.overflow = '';
    document.getElementById('cancelForm').reset();
}

// Details Modal
function openDetailsModal(appointment) {
    const detailsContent = document.getElementById('detailsContent');
    const aptDate = new Date(appointment.appointment_datetime);
    const dateStr = aptDate.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    const timeStr = aptDate.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    
    detailsContent.innerHTML = `
        <div class="detail-item">
            <div class="detail-label">Patient</div>
            <div class="detail-value">
                ${appointment.patient_name}<br>
                <small>${appointment.patient_email}</small><br>
                <small>${appointment.patient_phone}</small>
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Provider</div>
            <div class="detail-value">
                ${appointment.provider_name}<br>
                <small>${appointment.specialization}</small>
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Date & Time</div>
            <div class="detail-value">${dateStr}<br>${timeStr}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Duration</div>
            <div class="detail-value">${appointment.duration_minutes} minutes</div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Type</div>
            <div class="detail-value">
                <span class="badge ${appointment.consultation_type === 'MEDICAL' ? 'badge-info' : 'badge-warning'}">
                    ${appointment.consultation_type === 'MEDICAL' ? 'Medical' : 'Mental Health'}
                </span>
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Status</div>
            <div class="detail-value" id="statusBadgeContainer"></div>
        </div>
        ${appointment.notes ? `
            <div class="detail-item detail-full">
                <div class="detail-label">Notes</div>
                <div class="detail-value">${appointment.notes.replace(/\n/g, '<br>')}</div>
            </div>
        ` : ''}
    `;
    
    document.getElementById('detailsModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.remove('active');
    document.body.style.overflow = '';
}
</script>

<?php require_once '../includes/footer.php'; ?>
