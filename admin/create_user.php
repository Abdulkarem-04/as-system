<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role_id = (int)$_POST['role_id'];
    
    // Validation
    $errors = [];
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    if ($role_id < 1 || $role_id > 6) {
        $errors[] = 'Invalid role selected';
    }
    
    // Check if email already exists
    $sql_check = "SELECT user_id FROM users WHERE email = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        $errors[] = 'Email already exists';
    }
    
    if (empty($errors)) {
        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Insert user
            $sql_user = "INSERT INTO users (email, password_hash, role_id, is_active, created_at)
                        VALUES (?, ?, ?, 1, NOW())";
            $stmt_user = $conn->prepare($sql_user);
            $stmt_user->bind_param("ssi", $email, $password_hash, $role_id);
            $stmt_user->execute();
            
            $new_user_id = $conn->insert_id;
            
            // Create profile based on role
            if (in_array($role_id, [ROLE_STUDENT, ROLE_STAFF])) {
                // Patient profile
                $full_name = clean_input($_POST['full_name']);
                $date_of_birth = !empty($_POST['date_of_birth']) ? clean_input($_POST['date_of_birth']) : null;
                $phone = clean_input($_POST['phone']);
                $address = clean_input($_POST['address']);
                
                $sql_patient = "INSERT INTO patient_profiles 
                               (user_id, full_name, date_of_birth, phone, address, created_at)
                               VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt_patient = $conn->prepare($sql_patient);
                $stmt_patient->bind_param("issss", $new_user_id, $full_name, $date_of_birth, $phone, $address);
                $stmt_patient->execute();
                
            } elseif (in_array($role_id, [ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER])) {
                // Healthcare provider profile
                $full_name = clean_input($_POST['full_name']);
                $specialization = clean_input($_POST['specialization']);
                $license_number = clean_input($_POST['license_number']);
                $consultation_type = $role_id === ROLE_DOCTOR ? 'MEDICAL' : 'MENTAL_HEALTH';
                
                $sql_provider = "INSERT INTO healthcare_providers 
                                (user_id, full_name, specialization, license_number, consultation_type, is_active, created_at)
                                VALUES (?, ?, ?, ?, ?, 1, NOW())";
                $stmt_provider = $conn->prepare($sql_provider);
                $stmt_provider->bind_param("issss", $new_user_id, $full_name, $specialization, $license_number, $consultation_type);
                $stmt_provider->execute();
            }
            
            // Commit transaction
            $conn->commit();
            
            log_audit($user_id, 'USER_CREATED', 'users', $new_user_id, "Created user with role_id $role_id");
            
            set_flash_message('User created successfully!', 'success');
            header('Location: users.php');
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Failed to create user: ' . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        set_flash_message(implode('<br>', $errors), 'danger');
    }
}

// Get all roles
$sql_roles = "SELECT * FROM roles ORDER BY role_name";
$stmt_roles = $conn->prepare($sql_roles);
$stmt_roles->execute();
$roles = $stmt_roles->get_result();

// NOW load header
$page_title = 'Create New User';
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
        <?php echo render_icon('user-plus'); ?>
        Create New User
    </h1>
    <p class="dashboard-subtitle">
        Add a new user to the system
    </p>
</div>

<div class="create-user-layout">
    
    <!-- Main Form -->
    <div class="create-user-main">
        <div class="card">
            <form method="POST" id="createUserForm">
                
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
                               placeholder="user@aiu.edu.my">
                        <small class="form-text">This will be used for login</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password" class="form-label required">Password</label>
                            <input type="password" 
                                   name="password" 
                                   id="password" 
                                   class="form-control" 
                                   required
                                   minlength="8"
                                   placeholder="Minimum 8 characters">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password" class="form-label required">Confirm Password</label>
                            <input type="password" 
                                   name="confirm_password" 
                                   id="confirm_password" 
                                   class="form-control" 
                                   required
                                   minlength="8"
                                   placeholder="Re-enter password">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="role_id" class="form-label required">Role</label>
                        <select name="role_id" id="role_id" class="form-control" required onchange="toggleRoleFields()">
                            <option value="">-- Select Role --</option>
                            <?php while ($role = $roles->fetch_assoc()): ?>
                                <option value="<?php echo $role['role_id']; ?>">
                                    <?php echo htmlspecialchars($role['role_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="form-text">User role determines system permissions</small>
                    </div>
                </div>

                <!-- Patient Profile Fields -->
                <div id="patientFields" class="form-section" style="display: none;">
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
                               placeholder="Enter full name">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_of_birth" class="form-label">Date of Birth</label>
                            <input type="date" 
                                   name="date_of_birth" 
                                   id="date_of_birth" 
                                   class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="phone" class="form-label required">Phone Number</label>
                            <input type="tel" 
                                   name="phone" 
                                   id="phone" 
                                   class="form-control"
                                   placeholder="+60123456789">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <textarea name="address" 
                                  id="address" 
                                  class="form-control" 
                                  rows="2"
                                  placeholder="Enter residential address"></textarea>
                    </div>
                </div>

                <!-- Provider Profile Fields -->
                <div id="providerFields" class="form-section" style="display: none;">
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
                               placeholder="Dr. John Doe">
                    </div>

                    <div class="form-group">
                        <label for="specialization" class="form-label required">Specialization</label>
                        <input type="text" 
                               name="specialization" 
                               id="specialization" 
                               class="form-control"
                               placeholder="e.g., General Medicine, Clinical Psychology">
                    </div>

                    <div class="form-group">
                        <label for="license_number" class="form-label required">License Number</label>
                        <input type="text" 
                               name="license_number" 
                               id="license_number" 
                               class="form-control"
                               placeholder="Professional license number">
                    </div>
                </div>

                <!-- Admin/Staff Note -->
                <div id="adminNote" class="form-section" style="display: none;">
                    <div class="alert alert-info">
                        <?php echo render_icon('info'); ?>
                        <div>
                            <strong>Note:</strong>
                            Clinic Staff and Clinic Admin accounts only require basic account information.
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="form-section">
                    <div class="form-actions">
                        <button type="submit" name="create_user" class="btn btn-success btn-lg btn-block">
                            <?php echo render_icon('check-circle'); ?>
                            Create User
                        </button>
                        <a href="users.php" class="btn btn-outline-secondary btn-block">
                            Cancel
                        </a>
                    </div>

                    <div class="alert alert-warning" style="margin-top: var(--space-lg); margin-bottom: 0;">
                        <?php echo render_icon('alert-triangle'); ?>
                        <div>
                            <strong>Important:</strong> Please verify all information before creating the user account.
                            The user will be able to login immediately with the provided credentials.
                        </div>
                    </div>
                </div>
                
            </form>
        </div>
    </div>

    <!-- Help Sidebar -->
    <div class="create-user-sidebar">
        
        <!-- Role Descriptions -->
        <div class="card mb-xl">
            <h3 class="card-title">
                <?php echo render_icon('help-circle'); ?>
                Role Descriptions
            </h3>
            
            <div class="role-descriptions">
                <div class="role-desc-item">
                    <strong>STUDENT</strong>
                    <p>Student patients who can book appointments</p>
                </div>
                <div class="role-desc-item">
                    <strong>STAFF</strong>
                    <p>University staff members who can book appointments</p>
                </div>
                <div class="role-desc-item">
                    <strong>DOCTOR</strong>
                    <p>Medical doctors who provide medical consultations</p>
                </div>
                <div class="role-desc-item">
                    <strong>MENTAL_HEALTH_PROVIDER</strong>
                    <p>Mental health professionals (psychologists, psychiatrists)</p>
                </div>
                <div class="role-desc-item">
                    <strong>CLINIC_STAFF</strong>
                    <p>Front desk staff who manage check-ins and walk-ins</p>
                </div>
                <div class="role-desc-item">
                    <strong>CLINIC_ADMIN</strong>
                    <p>System administrators with full access</p>
                </div>
            </div>
        </div>

        <!-- Password Requirements -->
        <div class="card">
            <h3 class="card-title">
                <?php echo render_icon('shield'); ?>
                Password Requirements
            </h3>
            
            <ul class="requirements-list">
                <li>Minimum 8 characters</li>
                <li>Recommend using uppercase, lowercase, numbers, and symbols</li>
                <li>User can change password after first login</li>
            </ul>
        </div>
        
    </div>
    
</div>

<script>
function toggleRoleFields() {
    const roleId = parseInt(document.getElementById('role_id').value);
    const patientFields = document.getElementById('patientFields');
    const providerFields = document.getElementById('providerFields');
    const adminNote = document.getElementById('adminNote');
    
    // Hide all first
    patientFields.style.display = 'none';
    providerFields.style.display = 'none';
    adminNote.style.display = 'none';
    
    // Clear all fields
    document.getElementById('patient_full_name').value = '';
    document.getElementById('provider_full_name').value = '';
    document.getElementById('date_of_birth').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('address').value = '';
    document.getElementById('specialization').value = '';
    document.getElementById('license_number').value = '';
    
    // Reset required attributes
    document.getElementById('patient_full_name').removeAttribute('required');
    document.getElementById('phone').removeAttribute('required');
    document.getElementById('provider_full_name').removeAttribute('required');
    document.getElementById('specialization').removeAttribute('required');
    document.getElementById('license_number').removeAttribute('required');
    
    // Show appropriate fields based on role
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
document.getElementById('createUserForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
    
    if (password.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long!');
        return false;
    }
    
    const roleId = document.getElementById('role_id').value;
    if (!roleId) {
        e.preventDefault();
        alert('Please select a role!');
        return false;
    }
    
    return confirm('Create this user account?');
});
</script>

<?php require_once '../includes/footer.php'; ?>
