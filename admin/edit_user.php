<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get user ID from URL
$edit_user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$edit_user_id) {
    set_flash_message('Invalid user ID.', 'danger');
    header('Location: users.php');
    exit;
}

// Get user data
$sql_user = "SELECT u.*, r.role_name 
             FROM users u
             JOIN roles r ON u.role_id = r.role_id
             WHERE u.user_id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $edit_user_id);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();

if (!$user_data) {
    set_flash_message('User not found.', 'danger');
    header('Location: users.php');
    exit;
}

// Get profile data based on role
$profile_data = null;
if (in_array($user_data['role_id'], [ROLE_STUDENT, ROLE_STAFF])) {
    $sql_profile = "SELECT * FROM patient_profiles WHERE user_id = ?";
    $stmt_profile = $conn->prepare($sql_profile);
    $stmt_profile->bind_param("i", $edit_user_id);
    $stmt_profile->execute();
    $profile_data = $stmt_profile->get_result()->fetch_assoc();
} elseif (in_array($user_data['role_id'], [ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER])) {
    $sql_profile = "SELECT * FROM healthcare_providers WHERE user_id = ?";
    $stmt_profile = $conn->prepare($sql_profile);
    $stmt_profile->bind_param("i", $edit_user_id);
    $stmt_profile->execute();
    $profile_data = $stmt_profile->get_result()->fetch_assoc();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $email = clean_input($_POST['email']);
    $new_role_id = (int)$_POST['role_id'];
    $new_password = !empty($_POST['new_password']) ? $_POST['new_password'] : null;
    
    $errors = [];
    
    // Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Check if email exists for other users
    $sql_check = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("si", $email, $edit_user_id);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        $errors[] = 'Email already exists';
    }
    
    // Prevent self-role change
    if ($edit_user_id === $user_id && $new_role_id !== $user_data['role_id']) {
        $errors[] = 'You cannot change your own role';
    }
    
    if (empty($errors)) {
        $conn->begin_transaction();
        
        try {
            // Update user account
            if ($new_password) {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $sql_update = "UPDATE users SET email = ?, password_hash = ?, role_id = ? WHERE user_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("ssii", $email, $password_hash, $new_role_id, $edit_user_id);
            } else {
                $sql_update = "UPDATE users SET email = ?, role_id = ? WHERE user_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("sii", $email, $new_role_id, $edit_user_id);
            }
            $stmt_update->execute();
            
            // Update profile based on role
            if (in_array($new_role_id, [ROLE_STUDENT, ROLE_STAFF])) {
                $full_name = clean_input($_POST['full_name']);
                $date_of_birth = !empty($_POST['date_of_birth']) ? clean_input($_POST['date_of_birth']) : null;
                $phone = clean_input($_POST['phone']);
                $address = clean_input($_POST['address']);
                
                // Check if profile exists
                $sql_check_profile = "SELECT patient_id FROM patient_profiles WHERE user_id = ?";
                $stmt_check_profile = $conn->prepare($sql_check_profile);
                $stmt_check_profile->bind_param("i", $edit_user_id);
                $stmt_check_profile->execute();
                $profile_exists = $stmt_check_profile->get_result()->num_rows > 0;
                
                if ($profile_exists) {
                    $sql_profile_update = "UPDATE patient_profiles 
                                          SET full_name = ?, date_of_birth = ?, phone = ?, address = ?
                                          WHERE user_id = ?";
                    $stmt_profile_update = $conn->prepare($sql_profile_update);
                    $stmt_profile_update->bind_param("ssssi", $full_name, $date_of_birth, $phone, $address, $edit_user_id);
                    $stmt_profile_update->execute();
                } else {
                    $sql_profile_insert = "INSERT INTO patient_profiles 
                                          (user_id, full_name, date_of_birth, phone, address, created_at)
                                          VALUES (?, ?, ?, ?, ?, NOW())";
                    $stmt_profile_insert = $conn->prepare($sql_profile_insert);
                    $stmt_profile_insert->bind_param("issss", $edit_user_id, $full_name, $date_of_birth, $phone, $address);
                    $stmt_profile_insert->execute();
                }
                
            } elseif (in_array($new_role_id, [ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER])) {
                $full_name = clean_input($_POST['full_name']);
                $specialization = clean_input($_POST['specialization']);
                $license_number = clean_input($_POST['license_number']);
                $consultation_type = $new_role_id === ROLE_DOCTOR ? 'MEDICAL' : 'MENTAL_HEALTH';
                
                // Check if profile exists
                $sql_check_profile = "SELECT provider_id FROM healthcare_providers WHERE user_id = ?";
                $stmt_check_profile = $conn->prepare($sql_check_profile);
                $stmt_check_profile->bind_param("i", $edit_user_id);
                $stmt_check_profile->execute();
                $profile_exists = $stmt_check_profile->get_result()->num_rows > 0;
                
                if ($profile_exists) {
                    $sql_profile_update = "UPDATE healthcare_providers 
                                          SET full_name = ?, specialization = ?, license_number = ?, consultation_type = ?
                                          WHERE user_id = ?";
                    $stmt_profile_update = $conn->prepare($sql_profile_update);
                    $stmt_profile_update->bind_param("ssssi", $full_name, $specialization, $license_number, $consultation_type, $edit_user_id);
                    $stmt_profile_update->execute();
                } else {
                    $sql_profile_insert = "INSERT INTO healthcare_providers 
                                          (user_id, full_name, specialization, license_number, consultation_type, is_active, created_at)
                                          VALUES (?, ?, ?, ?, ?, 1, NOW())";
                    $stmt_profile_insert = $conn->prepare($sql_profile_insert);
                    $stmt_profile_insert->bind_param("issss", $edit_user_id, $full_name, $specialization, $license_number, $consultation_type);
                    $stmt_profile_insert->execute();
                }
            }
            
            $conn->commit();
            
            log_audit($user_id, 'USER_UPDATED', 'users', $edit_user_id, "Updated user information");
            
            set_flash_message('User updated successfully!', 'success');
            header('Location: edit_user.php?id=' . $edit_user_id);
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            set_flash_message('Failed to update user: ' . $e->getMessage(), 'danger');
        }
    } else {
        set_flash_message(implode('<br>', $errors), 'danger');
    }
}

// Get all roles
$sql_roles = "SELECT * FROM roles ORDER BY role_name";
$stmt_roles = $conn->prepare($sql_roles);
$stmt_roles->execute();
$roles = $stmt_roles->get_result();

// NOW load header
$page_title = 'Edit User';
require_once '../includes/header.php';
?>

<!-- Back Button -->
<div class="mb-md">
    <a href="users.php" class="btn btn-ghost btn-sm">
        <?php echo render_icon('arrow-left'); ?>
        Back to Users
    </a>
</div>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('edit'); ?>
        Edit User
    </h1>
    <p class="dashboard-subtitle">
        Update user information and settings
    </p>
</div>

<div class="create-user-layout">
    
    <!-- Main Form -->
    <div class="create-user-main">
        <div class="card">
            <form method="POST" id="editUserForm">
                
                <!-- Current Status -->
                <div class="form-section">
                    <div class="user-status-grid">
                        <div class="status-item">
                            <div class="status-label">User ID</div>
                            <div class="status-value">#<?php echo $user_data['user_id']; ?></div>
                        </div>
                        <div class="status-item">
                            <div class="status-label">Status</div>
                            <div class="status-value">
                                <?php if ($user_data['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="status-item">
                            <div class="status-label">Current Role</div>
                            <div class="status-value"><?php echo htmlspecialchars($user_data['role_name']); ?></div>
                        </div>
                        <div class="status-item">
                            <div class="status-label">Created</div>
                            <div class="status-value"><?php echo date('M j, Y', strtotime($user_data['created_at'])); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Account Information -->
                <div class="form-section">
                    <h3 class="form-section-title">
                        <?php echo render_icon('lock'); ?>
                        Account Information
                    </h3>
                    
                    <div class="form-group">
                        <label for="email" class="form-label required">Email Address</label>
                        <input type="email" 
                               name="email" 
                               id="email" 
                               class="form-control" 
                               required
                               value="<?php echo htmlspecialchars($user_data['email']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="role_id" class="form-label required">Role</label>
                        <select name="role_id" 
                                id="role_id" 
                                class="form-control" 
                                required 
                                onchange="toggleRoleFields()"
                                <?php echo $edit_user_id === $user_id ? 'disabled' : ''; ?>>
                            <?php while ($role = $roles->fetch_assoc()): ?>
                                <option value="<?php echo $role['role_id']; ?>"
                                        <?php echo $role['role_id'] === $user_data['role_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['role_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <?php if ($edit_user_id === $user_id): ?>
                            <small class="form-text text-warning">
                                <?php echo render_icon('alert-triangle'); ?>
                                You cannot change your own role
                            </small>
                            <input type="hidden" name="role_id" value="<?php echo $user_data['role_id']; ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password (Optional)</label>
                        <input type="password" 
                               name="new_password" 
                               id="new_password" 
                               class="form-control"
                               minlength="8"
                               placeholder="Leave blank to keep current password">
                        <small class="form-text">Only enter if you want to change the password</small>
                    </div>
                </div>

                <!-- Patient Profile Fields -->
                <div id="patientFields" class="form-section" style="display: <?php echo in_array($user_data['role_id'], [ROLE_STUDENT, ROLE_STAFF]) ? 'block' : 'none'; ?>;">
                    <h3 class="form-section-title">
                        <?php echo render_icon('user'); ?>
                        Patient Information
                    </h3>
                    
                    <div class="form-group">
                        <label for="patient_full_name" class="form-label required">Full Name</label>
                        <input type="text" 
                               name="full_name" 
                               id="patient_full_name" 
                               class="form-control"
                               value="<?php echo $profile_data ? htmlspecialchars($profile_data['full_name']) : ''; ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_of_birth" class="form-label">Date of Birth</label>
                            <input type="date" 
                                   name="date_of_birth" 
                                   id="date_of_birth" 
                                   class="form-control"
                                   value="<?php echo $profile_data && $profile_data['date_of_birth'] ? $profile_data['date_of_birth'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone" class="form-label required">Phone Number</label>
                            <input type="tel" 
                                   name="phone" 
                                   id="phone" 
                                   class="form-control"
                                   value="<?php echo $profile_data ? htmlspecialchars($profile_data['phone']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <textarea name="address" 
                                  id="address" 
                                  class="form-control" 
                                  rows="2"><?php echo $profile_data ? htmlspecialchars($profile_data['address']) : ''; ?></textarea>
                    </div>
                </div>

                <!-- Provider Profile Fields -->
                <div id="providerFields" class="form-section" style="display: <?php echo in_array($user_data['role_id'], [ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER]) ? 'block' : 'none'; ?>;">
                    <h3 class="form-section-title">
                        <?php echo render_icon('user-check'); ?>
                        Provider Information
                    </h3>
                    
                    <div class="form-group">
                        <label for="provider_full_name" class="form-label required">Full Name</label>
                        <input type="text" 
                               name="full_name" 
                               id="provider_full_name" 
                               class="form-control"
                               value="<?php echo $profile_data ? htmlspecialchars($profile_data['full_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="specialization" class="form-label required">Specialization</label>
                        <input type="text" 
                               name="specialization" 
                               id="specialization" 
                               class="form-control"
                               value="<?php echo $profile_data ? htmlspecialchars($profile_data['specialization']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="license_number" class="form-label required">License Number</label>
                        <input type="text" 
                               name="license_number" 
                               id="license_number" 
                               class="form-control"
                               value="<?php echo $profile_data ? htmlspecialchars($profile_data['license_number']) : ''; ?>">
                    </div>
                </div>

                <!-- Admin Note -->
                <div id="adminNote" class="form-section" style="display: <?php echo in_array($user_data['role_id'], [ROLE_CLINIC_STAFF, ROLE_CLINIC_ADMIN]) ? 'block' : 'none'; ?>;">
                    <div class="alert alert-info">
                        <?php echo render_icon('info'); ?>
                        <div>
                            <strong>Note:</strong>
                            This role does not require additional profile information.
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="form-section">
                    <div class="form-actions">
                        <button type="submit" name="update_user" class="btn btn-primary btn-lg btn-block">
                            <?php echo render_icon('save'); ?>
                            Update User
                        </button>
                        <a href="users.php" class="btn btn-outline-secondary btn-block">
                            Cancel
                        </a>
                    </div>
                </div>
                
            </form>
        </div>
    </div>

    <!-- Help Sidebar -->
    <div class="create-user-sidebar">
        
        <!-- User Actions -->
        <div class="card mb-xl">
            <h3 class="card-title">
                <?php echo render_icon('zap'); ?>
                User Actions
            </h3>
            
            <div class="user-actions">
                <?php if ($edit_user_id !== $user_id): ?>
                    <?php if ($user_data['is_active']): ?>
                        <form method="POST" action="users.php">
                            <input type="hidden" name="user_id" value="<?php echo $edit_user_id; ?>">
                            <input type="hidden" name="new_status" value="0">
                            <button type="submit" name="toggle_status" class="btn btn-danger btn-block" onclick="return confirm('Deactivate this user?')">
                                <?php echo render_icon('x-circle'); ?>
                                Deactivate User
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="users.php">
                            <input type="hidden" name="user_id" value="<?php echo $edit_user_id; ?>">
                            <input type="hidden" name="new_status" value="1">
                            <button type="submit" name="toggle_status" class="btn btn-success btn-block" onclick="return confirm('Activate this user?')">
                                <?php echo render_icon('check-circle'); ?>
                                Activate User
                            </button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin: 0;">
                        <?php echo render_icon('alert-triangle'); ?>
                        <div>
                            <small>You cannot deactivate your own account.</small>
                        </div>
                    </div>
                <?php endif; ?>
                
                <a href="users.php" class="btn btn-outline-secondary btn-block">
                    <?php echo render_icon('list'); ?>
                    Back to User List
                </a>
            </div>
        </div>

        <!-- Important Notes -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('alert-circle'); ?>
                Important Notes
            </h3>
            
            <ul class="requirements-list">
                <li>Changing role may require additional profile information</li>
                <li>Password changes take effect immediately</li>
                <li>Email must be unique across all users</li>
                <li>You cannot change your own role</li>
                <li>Deactivated users cannot log in</li>
            </ul>
        </div>
        
    </div>
    
</div>

<script>
const currentRoleId = <?php echo $user_data['role_id']; ?>;

function toggleRoleFields() {
    const roleId = parseInt(document.getElementById('role_id').value);
    const patientFields = document.getElementById('patientFields');
    const providerFields = document.getElementById('providerFields');
    const adminNote = document.getElementById('adminNote');
    
    // Hide all
    patientFields.style.display = 'none';
    providerFields.style.display = 'none';
    adminNote.style.display = 'none';
    
    // Reset required
    document.getElementById('patient_full_name').removeAttribute('required');
    document.getElementById('phone').removeAttribute('required');
    document.getElementById('provider_full_name').removeAttribute('required');
    document.getElementById('specialization').removeAttribute('required');
    document.getElementById('license_number').removeAttribute('required');
    
    // Show appropriate fields
    if (roleId === 1 || roleId === 2) { // STUDENT or STAFF
        patientFields.style.display = 'block';
        document.getElementById('patient_full_name').setAttribute('required', 'required');
        document.getElementById('phone').setAttribute('required', 'required');
    } else if (roleId === 3 || roleId === 4) { // DOCTOR or MENTAL_HEALTH_PROVIDER
        providerFields.style.display = 'block';
        document.getElementById('provider_full_name').setAttribute('required', 'required');
        document.getElementById('specialization').setAttribute('required', 'required');
        document.getElementById('license_number').setAttribute('required', 'required');
    } else if (roleId === 5 || roleId === 6) { // CLINIC_STAFF or CLINIC_ADMIN
        adminNote.style.display = 'block';
    }
}

// Form validation
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    return confirm('Update this user?');
});
</script>

<?php require_once '../includes/footer.php'; ?>
