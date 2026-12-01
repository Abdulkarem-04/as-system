<?php
// 1. FIRST: Load functions (remember this!)
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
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

// Get filter values
$consultation_type = isset($_GET['type']) ? $_GET['type'] : 'MEDICAL';
$selected_provider = isset($_GET['provider_id']) ? (int)$_GET['provider_id'] : null;
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d', strtotime('+1 day'));

// Ensure selected date is not in the past
if (strtotime($selected_date) < strtotime(date('Y-m-d'))) {
    $selected_date = date('Y-m-d', strtotime('+1 day'));
}

// Get providers by consultation type
$sql_providers = "SELECT * FROM healthcare_providers 
                  WHERE consultation_type = ? AND is_active = 1
                  ORDER BY full_name";
$stmt_providers = $conn->prepare($sql_providers);
$stmt_providers->bind_param("s", $consultation_type);
$stmt_providers->execute();
$providers = $stmt_providers->get_result();

// Function to generate time slots
function generate_time_slots($start_time, $end_time, $interval_minutes = 30) {
    $slots = [];
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    
    while ($start < $end) {
        $slots[] = $start->format('H:i:s');
        $start->modify("+$interval_minutes minutes");
    }
    
    return $slots;
}

// Get available slots if provider is selected
$available_slots = [];
if ($selected_provider) {
    $day_of_week = date('N', strtotime($selected_date)); // 1=Monday, 7=Sunday
    
    // Get provider schedule for selected day
    $sql_schedule = "SELECT * FROM provider_schedules 
                     WHERE provider_id = ? AND day_of_week = ? AND is_active = 1";
    $stmt_schedule = $conn->prepare($sql_schedule);
    $stmt_schedule->bind_param("ii", $selected_provider, $day_of_week);
    $stmt_schedule->execute();
    $schedule = $stmt_schedule->get_result()->fetch_assoc();
    
    if ($schedule) {
        // Generate all possible slots
        $all_slots = generate_time_slots($schedule['start_time'], $schedule['end_time'], 30);
        
        // Get booked slots for this provider on this date
        $sql_booked = "SELECT TIME(appointment_datetime) as booked_time 
                       FROM appointments 
                       WHERE provider_id = ? 
                         AND DATE(appointment_datetime) = ?
                         AND status NOT IN ('CANCELLED', 'NO_SHOW')";
        $stmt_booked = $conn->prepare($sql_booked);
        $stmt_booked->bind_param("is", $selected_provider, $selected_date);
        $stmt_booked->execute();
        $booked_result = $stmt_booked->get_result();
        
        $booked_slots = [];
        while ($row = $booked_result->fetch_assoc()) {
            $booked_slots[] = $row['booked_time'];
        }
        
        // Filter out booked slots and past times if today
        $now = new DateTime();
        $selected_datetime = new DateTime($selected_date);
        
        foreach ($all_slots as $slot) {
            $slot_datetime = new DateTime("$selected_date $slot");
            
            // Skip if slot is in the past
            if ($slot_datetime <= $now) {
                continue;
            }
            
            // Skip if slot is booked
            if (in_array($slot, $booked_slots)) {
                continue;
            }
            
            $available_slots[] = $slot;
        }
    }
}

// NOW load header
$page_title = 'Book Appointment';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="dashboard-header">
    <h1 class="dashboard-title">
        <?php echo render_icon('calendar'); ?>
        Book Appointment
    </h1>
    <p class="dashboard-subtitle">
        Select a provider and choose an available time slot
    </p>
</div>

<!-- Step 1: Consultation Type -->
<div class="card mb-xl">
    <div class="booking-step-header">
        <span class="booking-step-number">1</span>
        <h2 class="booking-step-title">Select Consultation Type</h2>
    </div>
    
    <div class="consultation-type-selector">
        <a href="?type=MEDICAL" 
           class="consultation-type-card <?php echo $consultation_type === 'MEDICAL' ? 'active' : ''; ?>">
            <div class="consultation-type-icon">
                <?php echo render_icon('activity'); ?>
            </div>
            <div class="consultation-type-content">
                <h3>Medical</h3>
                <p>General health consultations, checkups, and treatments</p>
            </div>
            <div class="consultation-type-check">
                <?php if ($consultation_type === 'MEDICAL'): ?>
                    <?php echo render_icon('check-circle'); ?>
                <?php endif; ?>
            </div>
        </a>
        
        <a href="?type=MENTAL_HEALTH" 
           class="consultation-type-card <?php echo $consultation_type === 'MENTAL_HEALTH' ? 'active' : ''; ?>">
            <div class="consultation-type-icon">
                <?php echo render_icon('heart'); ?>
            </div>
            <div class="consultation-type-content">
                <h3>Mental Health</h3>
                <p>Counseling, therapy, and mental wellness support</p>
            </div>
            <div class="consultation-type-check">
                <?php if ($consultation_type === 'MENTAL_HEALTH'): ?>
                    <?php echo render_icon('check-circle'); ?>
                <?php endif; ?>
            </div>
        </a>
    </div>
</div>

<!-- Step 2: Provider Selection -->
<div class="card mb-xl">
    <div class="booking-step-header">
        <span class="booking-step-number">2</span>
        <h2 class="booking-step-title">Choose a Provider</h2>
    </div>
    
    <?php if ($providers->num_rows > 0): ?>
        <div class="providers-grid">
            <?php while ($provider = $providers->fetch_assoc()): ?>
                <div class="provider-card <?php echo ($selected_provider == $provider['provider_id']) ? 'selected' : ''; ?>">
                    <div class="provider-card-header">
                        <h3 class="provider-name">
                            <?php echo htmlspecialchars($provider['full_name']); ?>
                        </h3>
                        <?php if ($selected_provider == $provider['provider_id']): ?>
                            <span class="badge badge-success">Selected</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="provider-specialization">
                        <?php echo render_icon('briefcase'); ?>
                        <span><?php echo htmlspecialchars($provider['specialization']); ?></span>
                    </div>
                    
                    <div class="provider-license">
                        <?php echo render_icon('award'); ?>
                        <span>License: <?php echo htmlspecialchars($provider['license_number']); ?></span>
                    </div>
                    
                    <a href="?type=<?php echo $consultation_type; ?>&provider_id=<?php echo $provider['provider_id']; ?>&date=<?php echo $selected_date; ?>" 
                       class="btn <?php echo ($selected_provider == $provider['provider_id']) ? 'btn-primary' : 'btn-outline-primary'; ?> btn-block btn-sm">
                        <?php echo ($selected_provider == $provider['provider_id']) ? render_icon('check') : render_icon('user'); ?>
                        <?php echo ($selected_provider == $provider['provider_id']) ? 'Selected' : 'Select Provider'; ?>
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <?php echo render_icon('alert-triangle'); ?>
            <span>No <?php echo $consultation_type === 'MEDICAL' ? 'doctors' : 'counselors'; ?> available at the moment.</span>
        </div>
    <?php endif; ?>
</div>

<?php if ($selected_provider): ?>
    <!-- Step 3: Date Selection -->
    <div class="card mb-xl">
        <div class="booking-step-header">
            <span class="booking-step-number">3</span>
            <h2 class="booking-step-title">Select Date</h2>
        </div>
        
        <form method="GET" class="date-selector">
            <input type="hidden" name="type" value="<?php echo $consultation_type; ?>">
            <input type="hidden" name="provider_id" value="<?php echo $selected_provider; ?>">
            
            <div class="form-group">
                <label for="date" class="form-label">Choose a date</label>
                <input type="date" 
                       id="date"
                       name="date" 
                       class="form-control" 
                       value="<?php echo $selected_date; ?>"
                       min="<?php echo date('Y-m-d'); ?>"
                       max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>"
                       onchange="this.form.submit()">
            </div>
            
            <div class="selected-date-display">
                <?php echo render_icon('calendar'); ?>
                <span>Selected: <strong><?php echo date('l, F j, Y', strtotime($selected_date)); ?></strong></span>
            </div>
        </form>
    </div>

    <!-- Step 4: Time Slot Selection -->
    <div class="card">
        <div class="booking-step-header">
            <span class="booking-step-number">4</span>
            <h2 class="booking-step-title">Choose Time Slot</h2>
        </div>
        
        <?php if (count($available_slots) > 0): ?>
            <div class="time-slot-grid">
                <?php foreach ($available_slots as $slot): ?>
                    <a href="book_appointment.php?provider_id=<?php echo $selected_provider; ?>&date=<?php echo $selected_date; ?>&time=<?php echo $slot; ?>&type=<?php echo $consultation_type; ?>" 
                       class="time-slot">
                        <?php echo render_icon('clock'); ?>
                        <span><?php echo date('g:i A', strtotime($slot)); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <?php echo render_icon('calendar-x'); ?>
                </div>
                <h3 class="empty-state-title">No Available Slots</h3>
                <p class="empty-state-text">
                    No available time slots for this date. Please try another date or select a different provider.
                </p>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
