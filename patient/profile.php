<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_STUDENT, ROLE_STAFF]);

$user_id = get_current_user_id();

// Get patient profile (FIXED: no username, correct column names)
$sql_profile = "SELECT pp.*, u.email
                FROM patient_profiles pp 
                JOIN users u ON pp.user_id = u.user_id 
                WHERE pp.user_id = ?";
$stmt_profile = $conn->prepare($sql_profile);

if (!$stmt_profile) {
    die('Database error: ' . $conn->error);
}

$stmt_profile->bind_param("i", $user_id);
$stmt_profile->execute();
$profile = $stmt_profile->get_result()->fetch_assoc();

if (!$profile) {
    die('Error: Patient profile not found. Please ensure your profile is created.');
}

$patient_id = $profile['patient_id'];
$errors = [];
$success = false;

// Handle profile update (FIXED: use correct column names)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    // Validate inputs
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    $emergency_contact = clean_input($_POST['emergency_contact']);
    $allergies = clean_input($_POST['allergies']);
    $medical_history_summary = clean_input($_POST['medical_history_summary']);
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required.';
    }
    
    if (empty($errors)) {
        $sql_update = "UPDATE patient_profiles 
                       SET phone = ?,
                           address = ?,
                           emergency_contact = ?,
                           allergies = ?,
                           medical_history_summary = ?,
                           updated_at = NOW()
                       WHERE patient_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssssi", 
            $phone, 
            $address, 
            $emergency_contact,
            $allergies,
            $medical_history_summary,
            $patient_id
        );
        
        if ($stmt_update->execute()) {
            log_audit($user_id, 'PROFILE_UPDATED', 'patient_profiles', $patient_id, 
                     "Patient updated profile information");
            
            set_flash_message('Profile updated successfully!', 'success');
            header('Location: profile.php');
            exit;
        } else {
            $errors[] = 'Failed to update profile. Please try again.';
        }
    }
}

// NOW load header
$page_title = 'My Profile';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('user'); ?>
        My Profile
    </h1>
    <p class="dashboard-subtitle">
        Manage your personal information and medical details
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-xl">
        <?php echo render_icon('alert-circle'); ?>
        <div>
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-sm">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div style="max-width: 900px;">
    
    <!-- Account Information (Read-only) -->
    <div class="card mb-xl">
        <h2 class="card-title mb-lg">
            <?php echo render_icon('shield'); ?>
            Account Information
        </h2>
        
        <div class="info-list">
            <div class="info-item">
                <span class="info-label">Patient ID</span>
                <span class="info-value"><code><?php echo htmlspecialchars($profile['patient_id']); ?></code></span>
            </div>
            <div class="info-item">
                <span class="info-label">Full Name</span>
                <span class="info-value"><?php echo htmlspecialchars($profile['full_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Email Address</span>
                <span class="info-value"><?php echo htmlspecialchars($profile['email']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Date of Birth</span>
                <span class="info-value">
                    <?php echo date('F j, Y', strtotime($profile['date_of_birth'])); ?>
                    <span class="text-tertiary">(Age: <?php echo date_diff(date_create($profile['date_of_birth']), date_create('today'))->y; ?>)</span>
                </span>
            </div>
        </div>
        
        <div class="section-divider"></div>
        
        <p class="text-tertiary" style="font-size: var(--font-size-sm); margin: 0;">
            <?php echo render_icon('info'); ?>
            To update your name or email, please contact the clinic administrator.
        </p>
    </div>

    <!-- Contact & Medical Information (Editable) -->
    <div class="card mb-xl">
        <h2 class="card-title mb-lg">
            <?php echo render_icon('phone'); ?>
            Contact & Medical Information
        </h2>
        
        <form method="POST">
            <div class="form-group">
                <label for="phone" class="form-label required">Phone Number</label>
                <input type="tel" 
                       id="phone" 
                       name="phone" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>"
                       required>
                <small class="form-text">Your primary contact number (e.g., +60123456789)</small>
            </div>

            <div class="form-group">
                <label for="address" class="form-label">Address</label>
                <textarea id="address" 
                          name="address" 
                          class="form-control" 
                          rows="3"
                          placeholder="Your residential address"><?php echo htmlspecialchars($profile['address'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="emergency_contact" class="form-label">Emergency Contact</label>
                <input type="text" 
                       id="emergency_contact" 
                       name="emergency_contact" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($profile['emergency_contact'] ?? ''); ?>"
                       placeholder="Name and phone number (e.g., John Doe - +60123456789)">
                <small class="form-text">Person to contact in case of emergency</small>
            </div>

            <div class="section-divider"></div>

            <h3 style="font-size: var(--font-size-lg); font-weight: var(--font-weight-bold); margin-bottom: var(--space-lg);">
                <?php echo render_icon('activity'); ?>
                Medical Information
            </h3>

            <div class="form-group">
                <label for="allergies" class="form-label">Allergies</label>
                <textarea id="allergies" 
                          name="allergies" 
                          class="form-control" 
                          rows="3"
                          placeholder="List any known allergies (food, medication, environmental)"><?php echo htmlspecialchars($profile['allergies'] ?? ''); ?></textarea>
                <small class="form-text">Separate multiple allergies with commas</small>
            </div>

            <div class="form-group">
                <label for="medical_history_summary" class="form-label">Medical History Summary</label>
                <textarea id="medical_history_summary" 
                          name="medical_history_summary" 
                          class="form-control" 
                          rows="5"
                          placeholder="Brief summary of your medical history, current medications, chronic conditions, etc."><?php echo htmlspecialchars($profile['medical_history_summary'] ?? ''); ?></textarea>
                <small class="form-text">Include any important medical information providers should know</small>
            </div>

            <div class="section-divider"></div>

            <div class="d-flex gap-sm">
                <button type="submit" name="update_profile" class="btn btn-primary">
                    <?php echo render_icon('save'); ?>
                    Save Changes
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <?php echo render_icon('x'); ?>
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <!-- Account Stats -->
    <div class="card">
        <h2 class="card-title mb-lg">
            <?php echo render_icon('bar-chart'); ?>
            Account Activity
        </h2>
        
        <div class="info-list">
            <div class="info-item">
                <span class="info-label">Profile Created</span>
                <span class="info-value"><?php echo date('F j, Y', strtotime($profile['created_at'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Last Updated</span>
                <span class="info-value">
                    <?php 
                    if ($profile['updated_at'] && $profile['updated_at'] != $profile['created_at']) {
                        echo date('F j, Y', strtotime($profile['updated_at']));
                    } else {
                        echo 'Never';
                    }
                    ?>
                </span>
            </div>
        </div>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
