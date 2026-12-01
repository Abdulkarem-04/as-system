<?php
session_start();
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_once '../includes/audit_log.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$errors = [];
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $email = clean_input($_POST['email']);
    $first_name = clean_input($_POST['first_name']);
    $last_name = clean_input($_POST['last_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role_id = (int)$_POST['role_id'];
    $phone = clean_input($_POST['phone'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? null;
    
    // Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email address is required';
    }
    
    if (empty($first_name) || empty($last_name)) {
        $errors[] = 'First name and last name are required';
    }
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Only STUDENT and STAFF can self-register
    if (!in_array($role_id, [ROLE_STUDENT, ROLE_STAFF])) {
        $errors[] = 'Invalid role selection';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $sql_check = "SELECT user_id FROM users WHERE email = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $errors[] = 'Email address already registered';
        }
    }
    
    // Register user if no errors
    if (empty($errors)) {
        $conn->begin_transaction();
        
        try {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $sql_user = "INSERT INTO users (email, password_hash, role_id, is_active, created_at) 
                         VALUES (?, ?, ?, 1, NOW())";
            $stmt_user = $conn->prepare($sql_user);
            $stmt_user->bind_param("ssi", $email, $password_hash, $role_id);
            $stmt_user->execute();
            
            $user_id = $conn->insert_id;
            
            // Build full_name and map to DB columns
            $full_name = $first_name . ' ' . $last_name;

            // Create patient profile (for STUDENT and STAFF)
            $sql_profile = "INSERT INTO patient_profiles 
                           (user_id, full_name, date_of_birth, phone, created_at) 
                           VALUES (?, ?, ?, ?, NOW())";
            $stmt_profile = $conn->prepare($sql_profile);

            if (!$stmt_profile) {
                // TEMPORARY: if something is still wrong, this will show the MySQL error
                die('Prepare failed (patient_profiles): ' . $conn->error);
            }

            $stmt_profile->bind_param("isss", $user_id, $full_name, $date_of_birth, $phone);
            $stmt_profile->execute();
            
            // Log registration
            log_audit($user_id, 'USER_REGISTERED', 'users', $user_id, "Role: " . get_role_name($role_id));
            
            $conn->commit();
            
            $success = 'Registration successful! You can now log in.';
            
            // Clear form data
            $_POST = [];
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AIU Healthcare</title>
    
    <!-- AS System v2.0 CSS -->
    <link rel="stylesheet" href="../assets/css/styles.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23F59E0B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><polyline points='22 12 18 12 15 21 9 3 6 12 2 12'/></svg>">
    
    <style>
        /* Registration page specific styles */
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-xl) var(--space-lg);
            background: linear-gradient(135deg, var(--surface-secondary) 0%, var(--surface) 100%);
        }
        
        .auth-card {
            width: 100%;
            max-width: 560px;
            background-color: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: var(--space-2xl) var(--space-xl);
        }
        
        .auth-logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--space-sm);
            margin-bottom: var(--space-xl);
            text-align: center;
        }
        
        .auth-logo svg {
            color: var(--primary);
        }
        
        .auth-title {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            margin: 0;
        }
        
        .auth-subtitle {
            font-size: var(--font-size-base);
            color: var(--text-secondary);
            margin: 0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-md);
        }
        
        .auth-footer {
            margin-top: var(--space-lg);
            text-align: center;
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
        }
        
        .auth-footer a {
            color: var(--primary);
            font-weight: var(--font-weight-medium);
            text-decoration: none;
            transition: var(--transition-fast);
        }
        
        .auth-footer a:hover {
            color: var(--primary-hover);
        }
        
        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .auth-card {
                padding: var(--space-xl) var(--space-md);
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            
            <!-- Logo & Title -->
            <div class="auth-logo">
                <?php echo render_icon('activity', '', 40); ?>
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Join AIU Healthcare System</p>
            </div>
            
            <!-- Success Alert -->
            <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom: var(--space-lg);">
                    <div class="icon"><?php echo render_icon('check-circle', '', 20); ?></div>
                    <div class="alert-content">
                        <div class="alert-title">Success!</div>
                        <div class="alert-message">
                            <?php echo htmlspecialchars($success); ?>
                            <a href="login.php" style="font-weight: var(--font-weight-semibold); margin-left: var(--space-sm);">
                                Go to Login →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Alerts -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" style="margin-bottom: var(--space-lg);">
                    <div class="icon"><?php echo render_icon('alert-circle', '', 20); ?></div>
                    <div class="alert-content">
                        <div class="alert-title">Please fix the following errors:</div>
                        <ul style="margin: var(--space-sm) 0 0 var(--space-lg); padding: 0; list-style: disc;">
                            <?php foreach ($errors as $error): ?>
                                <li style="margin-bottom: var(--space-xs);"><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form method="POST" action="" id="registerForm" novalidate>
                
                <!-- Role Selection -->
                <div class="form-group">
                    <label class="form-label" for="role_id">
                        <?php echo render_icon('briefcase', '', 18); ?>
                        I am a
                        <span class="required">*</span>
                    </label>
                    <select 
                        class="form-control" 
                        id="role_id" 
                        name="role_id" 
                        required
                    >
                        <option value="">Select your role</option>
                        <option value="<?php echo ROLE_STUDENT; ?>" <?php echo (isset($_POST['role_id']) && $_POST['role_id'] == ROLE_STUDENT) ? 'selected' : ''; ?>>
                            Student
                        </option>
                        <option value="<?php echo ROLE_STAFF; ?>" <?php echo (isset($_POST['role_id']) && $_POST['role_id'] == ROLE_STAFF) ? 'selected' : ''; ?>>
                            Staff Member
                        </option>
                    </select>
                    <small class="form-text">
                        Healthcare providers should contact admin for account creation
                    </small>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label class="form-label" for="email">
                        <?php echo render_icon('mail', '', 18); ?>
                        Email Address
                        <span class="required">*</span>
                    </label>
                    <input 
                        type="email" 
                        class="form-control" 
                        id="email" 
                        name="email" 
                        placeholder="student@aiu.edu.my"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required
                        autocomplete="email"
                    >
                </div>

                <!-- First Name & Last Name (Grid) -->
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="first_name">
                            <?php echo render_icon('user', '', 18); ?>
                            First Name
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="first_name" 
                            name="first_name" 
                            placeholder="Ahmad"
                            value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>"
                            required
                            autocomplete="given-name"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="last_name">
                            <?php echo render_icon('user', '', 18); ?>
                            Last Name
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="last_name" 
                            name="last_name" 
                            placeholder="Abdullah"
                            value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>"
                            required
                            autocomplete="family-name"
                        >
                    </div>
                </div>

                <!-- Phone & Date of Birth (Grid) -->
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="phone">
                            <?php echo render_icon('phone', '', 18); ?>
                            Phone Number
                        </label>
                        <input 
                            type="tel" 
                            class="form-control" 
                            id="phone" 
                            name="phone" 
                            placeholder="012-345-6789"
                            value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                            autocomplete="tel"
                        >
                        <small class="form-text">Optional</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="date_of_birth">
                            <?php echo render_icon('calendar', '', 18); ?>
                            Date of Birth
                        </label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="date_of_birth" 
                            name="date_of_birth" 
                            value="<?php echo isset($_POST['date_of_birth']) ? htmlspecialchars($_POST['date_of_birth']) : ''; ?>"
                            max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>"
                            autocomplete="bday"
                        >
                        <small class="form-text">Optional</small>
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="password">
                        <?php echo render_icon('lock', '', 18); ?>
                        Password
                        <span class="required">*</span>
                    </label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password" 
                        placeholder="At least 8 characters"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                    <small class="form-text">
                        Minimum 8 characters, mix of letters and numbers recommended
                    </small>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label class="form-label" for="confirm_password">
                        <?php echo render_icon('lock', '', 18); ?>
                        Confirm Password
                        <span class="required">*</span>
                    </label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="confirm_password" 
                        name="confirm_password" 
                        placeholder="Re-enter your password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>

                <!-- Terms & Conditions -->
                <div class="form-check" style="margin-bottom: var(--space-lg);">
                    <input 
                        class="form-check-input" 
                        type="checkbox" 
                        id="terms" 
                        required
                    >
                    <label class="form-check-label" for="terms">
                        I agree to the 
                        <a href="#" style="color: var(--primary); text-decoration: none;">Terms of Service</a> 
                        and 
                        <a href="#" style="color: var(--primary); text-decoration: none;">Privacy Policy</a>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo render_icon('user-plus', '', 18); ?>
                    Create Account
                </button>
                
            </form>

            <!-- Login Link -->
            <div class="auth-footer">
                Already have an account? 
                <a href="login.php">Sign in here</a>
            </div>

        </div>
    </div>

    <!-- Password Match Validation -->
    <script>
        // Real-time password match validation
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        function validatePasswordMatch() {
            if (confirmPassword.value === '') {
                confirmPassword.setCustomValidity('');
                return;
            }
            
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
        
        password.addEventListener('input', validatePasswordMatch);
        confirmPassword.addEventListener('input', validatePasswordMatch);
        
        // Form submission validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const pwd = password.value;
            const confirmPwd = confirmPassword.value;
            
            if (pwd !== confirmPwd) {
                e.preventDefault();
                confirmPassword.focus();
                confirmPassword.setCustomValidity('Passwords do not match');
                confirmPassword.reportValidity();
                return false;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.classList.add('is-loading');
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>
