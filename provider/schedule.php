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

// Handle form submissions (BEFORE header)

// Add/Update Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_schedule'])) {
    $schedule_id = isset($_POST['schedule_id']) ? (int)$_POST['schedule_id'] : null;
    $day_of_week = (int)$_POST['day_of_week'];
    $start_time = clean_input($_POST['start_time']);
    $end_time = clean_input($_POST['end_time']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if ($start_time >= $end_time) {
        set_flash_message('Start time must be before end time.', 'danger');
    } else {
        // Check for overlapping schedules
        $sql_overlap = "SELECT schedule_id FROM provider_schedules 
                       WHERE provider_id = ? 
                         AND day_of_week = ? 
                         AND schedule_id != ?
                         AND (
                            (start_time <= ? AND end_time > ?) OR
                            (start_time < ? AND end_time >= ?) OR
                            (start_time >= ? AND end_time <= ?)
                         )";
        $check_id = $schedule_id ?? 0;
        $stmt_overlap = $conn->prepare($sql_overlap);
        $stmt_overlap->bind_param("iiissssss", 
            $provider_id, $day_of_week, $check_id,
            $start_time, $start_time,
            $end_time, $end_time,
            $start_time, $end_time
        );
        $stmt_overlap->execute();
        
        if ($stmt_overlap->get_result()->num_rows > 0) {
            set_flash_message('Schedule overlaps with existing schedule for this day.', 'danger');
        } else {
            if ($schedule_id) {
                // Update existing
                $sql_update = "UPDATE provider_schedules 
                              SET start_time = ?, end_time = ?, is_active = ?
                              WHERE schedule_id = ? AND provider_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("ssiii", $start_time, $end_time, $is_active, $schedule_id, $provider_id);
                
                if ($stmt_update->execute()) {
                    log_audit($user_id, 'SCHEDULE_UPDATED', 'provider_schedules', $schedule_id, 
                             "Updated schedule for day $day_of_week");
                    set_flash_message('Schedule updated successfully.', 'success');
                } else {
                    set_flash_message('Failed to update schedule.', 'danger');
                }
            } else {
                // Insert new
                $sql_insert = "INSERT INTO provider_schedules 
                              (provider_id, day_of_week, start_time, end_time, is_active, created_at)
                              VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt_insert = $conn->prepare($sql_insert);
                $stmt_insert->bind_param("iissi", $provider_id, $day_of_week, $start_time, $end_time, $is_active);
                
                if ($stmt_insert->execute()) {
                    $schedule_id = $conn->insert_id;
                    log_audit($user_id, 'SCHEDULE_CREATED', 'provider_schedules', $schedule_id, 
                             "Created schedule for day $day_of_week");
                    set_flash_message('Schedule added successfully.', 'success');
                } else {
                    set_flash_message('Failed to add schedule.', 'danger');
                }
            }
        }
    }
    header('Location: schedule.php');
    exit;
}

// Delete Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_schedule'])) {
    $schedule_id = (int)$_POST['schedule_id'];
    
    // Check if appointments exist for this schedule
    $sql_check = "SELECT COUNT(*) as count 
                  FROM appointments a
                  JOIN provider_schedules ps ON a.provider_id = ps.provider_id 
                    AND DAYOFWEEK(a.appointment_datetime) = ps.day_of_week + 1
                  WHERE ps.schedule_id = ? 
                    AND a.appointment_datetime >= NOW()
                    AND a.status NOT IN ('CANCELLED', 'NO_SHOW')";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $schedule_id);
    $stmt_check->execute();
    $check_result = $stmt_check->get_result()->fetch_assoc();
    
    if ($check_result['count'] > 0) {
        set_flash_message('Cannot delete schedule with existing appointments. Please cancel appointments first or set schedule to inactive.', 'warning');
    } else {
        $sql_delete = "DELETE FROM provider_schedules 
                      WHERE schedule_id = ? AND provider_id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("ii", $schedule_id, $provider_id);
        
        if ($stmt_delete->execute()) {
            log_audit($user_id, 'SCHEDULE_DELETED', 'provider_schedules', $schedule_id, 'Deleted schedule');
            set_flash_message('Schedule deleted successfully.', 'success');
        } else {
            set_flash_message('Failed to delete schedule.', 'danger');
        }
    }
    header('Location: schedule.php');
    exit;
}

// Get all schedules grouped by day
$sql_schedules = "SELECT * FROM provider_schedules 
                  WHERE provider_id = ?
                  ORDER BY day_of_week ASC, start_time ASC";
$stmt_schedules = $conn->prepare($sql_schedules);
$stmt_schedules->bind_param("i", $provider_id);
$stmt_schedules->execute();
$schedules_result = $stmt_schedules->get_result();

// Group schedules by day
$schedules_by_day = [];
while ($schedule = $schedules_result->fetch_assoc()) {
    $schedules_by_day[$schedule['day_of_week']][] = $schedule;
}

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

// NOW load header
$page_title = 'My Schedule';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('clock'); ?>
        My Schedule
    </h1>
    <p class="dashboard-subtitle">
        Manage your weekly availability for appointments
    </p>
</div>

<div class="schedule-layout">
    <!-- Main Schedule View -->
    <div class="schedule-main">
        <div class="card">
            <div class="card-header-flex">
                <h2 class="card-title">
                    Weekly Schedule
                </h2>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAddScheduleModal()">
                    <?php echo render_icon('plus'); ?>
                    Add Schedule
                </button>
            </div>

            <div class="schedule-days">
                <?php foreach ($days as $day_num => $day_name): ?>
                    <div class="schedule-day-card">
                        <div class="schedule-day-header">
                            <h3>
                                <?php echo render_icon('calendar'); ?>
                                <?php echo $day_name; ?>
                            </h3>
                        </div>
                        
                        <div class="schedule-day-slots">
                            <?php if (isset($schedules_by_day[$day_num]) && count($schedules_by_day[$day_num]) > 0): ?>
                                <?php foreach ($schedules_by_day[$day_num] as $schedule): ?>
                                    <div class="schedule-slot">
                                        <div class="schedule-slot-content">
                                            <span class="badge <?php echo $schedule['is_active'] ? 'badge-success' : 'badge-secondary'; ?>">
                                                <?php echo $schedule['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                            <div class="schedule-slot-time">
                                                <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                                <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                            </div>
                                        </div>
                                        <div class="schedule-slot-actions">
                                            <button type="button" 
                                                    class="btn btn-ghost btn-sm"
                                                    onclick='editSchedule(<?php echo json_encode($schedule); ?>)'>
                                                <?php echo render_icon('edit'); ?>
                                            </button>
                                            <button type="button" 
                                                    class="btn btn-ghost btn-sm"
                                                    onclick="openDeleteModal(<?php echo $schedule['schedule_id']; ?>, '<?php echo $day_name; ?>', '<?php echo date('g:i A', strtotime($schedule['start_time'])); ?>', '<?php echo date('g:i A', strtotime($schedule['end_time'])); ?>')">
                                                <?php echo render_icon('trash'); ?>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-secondary text-center py-md">No schedule set</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="schedule-sidebar">
        <!-- Instructions Card -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('info'); ?>
                Schedule Guidelines
            </h3>
            <ul class="guidelines-list">
                <li>Set your available hours for each day</li>
                <li>You can have multiple time blocks per day</li>
                <li>Appointments are booked in 30-minute slots</li>
                <li>Inactive schedules won't show to patients</li>
                <li>Cannot delete schedules with existing appointments</li>
            </ul>
        </div>
    </div>
</div>

<!-- Add/Edit Schedule Modal -->
<div id="scheduleModal" class="modal-overlay" onclick="closeScheduleModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 id="scheduleModalTitle">Add Schedule</h3>
            <button type="button" class="modal-close" onclick="closeScheduleModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <form method="POST" id="scheduleForm">
            <div class="modal-body">
                <input type="hidden" name="schedule_id" id="schedule_id">
                
                <div class="form-group">
                    <label for="day_of_week" class="form-label required">Day of Week</label>
                    <select name="day_of_week" id="day_of_week" class="form-control" required>
                        <option value="">Select Day</option>
                        <?php foreach ($days as $num => $name): ?>
                            <option value="<?php echo $num; ?>"><?php echo $name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="start_time" class="form-label required">Start Time</label>
                        <input type="time" name="start_time" id="start_time" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="end_time" class="form-label required">End Time</label>
                        <input type="time" name="end_time" id="end_time" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" id="is_active" checked>
                        <span>Active (available for booking)</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeScheduleModal()">
                    Cancel
                </button>
                <button type="submit" name="save_schedule" class="btn btn-primary">
                    Save Schedule
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal-overlay" onclick="closeDeleteModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3>Delete Schedule</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <form method="POST" id="deleteForm">
            <div class="modal-body">
                <p>Are you sure you want to delete this schedule?</p>
                <div class="info-box">
                    <p id="deleteScheduleInfo"></p>
                </div>
                <input type="hidden" name="schedule_id" id="delete_schedule_id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeDeleteModal()">
                    Cancel
                </button>
                <button type="submit" name="delete_schedule" class="btn btn-danger">
                    Delete Schedule
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Add Schedule Modal
function openAddScheduleModal() {
    document.getElementById('scheduleForm').reset();
    document.getElementById('scheduleModalTitle').textContent = 'Add Schedule';
    document.getElementById('schedule_id').value = '';
    document.getElementById('is_active').checked = true;
    document.getElementById('scheduleModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeScheduleModal() {
    document.getElementById('scheduleModal').classList.remove('active');
    document.body.style.overflow = '';
}

// Edit Schedule
function editSchedule(schedule) {
    document.getElementById('scheduleModalTitle').textContent = 'Edit Schedule';
    document.getElementById('schedule_id').value = schedule.schedule_id;
    document.getElementById('day_of_week').value = schedule.day_of_week;
    document.getElementById('start_time').value = schedule.start_time;
    document.getElementById('end_time').value = schedule.end_time;
    document.getElementById('is_active').checked = schedule.is_active == 1;
    
    document.getElementById('scheduleModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Delete Modal
function openDeleteModal(scheduleId, day, startTime, endTime) {
    document.getElementById('delete_schedule_id').value = scheduleId;
    document.getElementById('deleteScheduleInfo').innerHTML = '<strong>' + day + ': ' + startTime + ' - ' + endTime + '</strong>';
    document.getElementById('deleteModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
    document.body.style.overflow = '';
}
</script>

<?php require_once '../includes/footer.php'; ?>
