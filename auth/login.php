<?php
session_start();
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
require_once '../includes/audit_log.php';
require_once '../includes/rbac.php'; // NEW: Use for redirect
require_once '../includes/icons.php'; // NEW: Use SVG icons

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        // Fetch user from database
        $sql = "SELECT u.user_id, u.email, u.password_hash, u.role_id, u.is_active, 
                       u.failed_login_attempts, u.locked_until, r.role_name
                FROM users u
                JOIN roles r ON u.role_id = r.role_id
                WHERE u.email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Check if account is locked
            if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $error = 'Account is temporarily locked. Please try again later.';
                log_audit($user['user_id'], 'AUTH_LOGIN_FAILED', 'users', $user['user_id'], 'Account locked');
            }
            // Check if account is active
            elseif (!$user['is_active']) {
                $error = 'Your account has been deactivated. Please contact admin.';
                log_audit($user['user_id'], 'AUTH_LOGIN_FAILED', 'users', $user['user_id'], 'Account inactive');
            }
            // Verify password
            elseif (password_verify($password, $user['password_hash'])) {
                // Login successful - Reset failed attempts
                $sql_reset = "UPDATE users 
                             SET failed_login_attempts = 0, locked_until = NULL, last_login_at = NOW() 
                             WHERE user_id = ?";
                $stmt_reset = $conn->prepare($sql_reset);
                $stmt_reset->bind_param("i", $user['user_id']);
                $stmt_reset->execute();

                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_name'] = $user['role_name'];
                $_SESSION['last_activity'] = time();

                // Log successful login
                log_audit($user['user_id'], 'AUTH_LOGIN_SUCCESS', 'users', $user['user_id'], 'User logged in');

                // NEW: Use centralized redirect function
                redirect_to_dashboard();
                exit();
            } else {
                // Password incorrect - Increment failed attempts
                $failed_attempts = $user['failed_login_attempts'] + 1;
                $locked_until = null;

                // Lock account after 5 failed attempts (15 minutes)
                if ($failed_attempts >= 5) {
                    $locked_until = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    $error = 'Too many failed attempts. Account locked for 15 minutes.';
                } else {
                    $error = 'Invalid email or password';
                }

                $sql_update = "UPDATE users 
                              SET failed_login_attempts = ?, locked_until = ? 
                              WHERE user_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("isi", $failed_attempts, $locked_until, $user['user_id']);
                $stmt_update->execute();

                log_audit($user['user_id'], 'AUTH_LOGIN_FAILED', 'users', $user['user_id'], 'Invalid password');
            }
        } else {
            $error = 'Invalid email or password';
            log_audit(null, 'AUTH_LOGIN_FAILED', null, null, 'Email not found: ' . $email);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AIU Healthcare</title>
    
    <!-- AS System v2.0 CSS -->
    <link rel="stylesheet" href="../assets/css/styles.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23F59E0B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><polyline points='22 12 18 12 15 21 9 3 6 12 2 12'/></svg>">
    
    <style>
        /* Login page specific styles */
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-xl);
            background: linear-gradient(135deg, var(--surface-secondary) 0%, var(--surface) 100%);
        }
        
        .auth-card {
            width: 100%;
            max-width: 440px;
            background-color: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: var(--space-3xl) var(--space-xl);
        }
        
        .auth-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-sm);
            margin-bottom: var(--space-xl);
            color: var(--text-primary);
        }
        
        .auth-logo svg {
            color: var(--primary);
        }
        
        .auth-title {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            text-align: center;
            margin: 0 0 var(--space-xs) 0;
        }
        
        .auth-subtitle {
            font-size: var(--font-size-base);
            color: var(--text-secondary);
            text-align: center;
            margin: 0 0 var(--space-xl) 0;
        }
        
        .demo-section {
            margin-top: var(--space-xl);
            padding-top: var(--space-xl);
            border-top: 1px solid var(--border);
        }
        
        .demo-title {
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-semibold);
            color: var(--text-secondary);
            margin: 0 0 var(--space-md) 0;
            display: flex;
            align-items: center;
            gap: var(--space-xs);
        }
        
        .demo-accounts {
            display: grid;
            gap: var(--space-sm);
            font-size: var(--font-size-xs);
            color: var(--text-tertiary);
        }
        
        .demo-account {
            display: flex;
            align-items: center;
            gap: var(--space-xs);
            padding: var(--space-xs);
            border-radius: var(--radius-sm);
            transition: var(--transition-fast);
        }
        
        .demo-account:hover {
            background-color: var(--hover-bg);
        }
        
        .demo-account strong {
            color: var(--text-secondary);
            min-width: 100px;
        }
        
        .auth-footer {
            margin-top: var(--space-xl);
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
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            
            <!-- Logo & Title -->
            <div class="auth-logo">
                <?php echo render_icon('activity', '', 40); ?>
                <span style="font-size: var(--font-size-2xl); font-weight: var(--font-weight-bold);">AIU Healthcare</span>
            </div>
            
            <h1 class="auth-title">Welcome back</h1>
            <p class="auth-subtitle">Sign in to access your healthcare portal</p>
            
            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom: var(--space-lg);">
                    <div class="icon"><?php echo render_icon('alert-circle', '', 20); ?></div>
                    <div class="alert-content">
                        <div class="alert-message"><?php echo htmlspecialchars($error); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" novalidate>
                
                <!-- Email Input -->
                <div class="form-group">
                    <label class="form-label" for="email">
                        <?php echo render_icon('mail', '', 18); ?>
                        Email Address
                        <span class="required">*</span>
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="student@aiu.edu.my"
                        required
                        autofocus
                        autocomplete="email"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                    >
                </div>

                <!-- Password Input -->
                <div class="form-group">
                    <label class="form-label" for="password">
                        <?php echo render_icon('lock', '', 18); ?>
                        Password
                        <span class="required">*</span>
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                    <small class="form-text">
                        <a href="password_reset.php" style="color: var(--primary); text-decoration: none;">
                            Forgot your password?
                        </a>
                    </small>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo render_icon('log-in', '', 18); ?>
                    Sign In
                </button>
                
            </form>

            <!-- Register Link -->
            <div class="auth-footer">
                Don't have an account? 
                <a href="register.php">Create one now</a>
            </div>

            <!-- Demo Accounts Section -->
            <div class="demo-section">
                <div class="demo-title">
                    <?php echo render_icon('info', '', 16); ?>
                    Demo Accounts (Password: Password123!)
                </div>
                <div class="demo-accounts">
                    <div class="demo-account">
                        <strong>Student:</strong>
                        <code style="font-family: var(--font-family-mono); font-size: 11px;">student001@aiu.edu.my</code>
                    </div>
                    <div class="demo-account">
                        <strong>Staff:</strong>
                        <code style="font-family: var(--font-family-mono); font-size: 11px;">staff.member1@aiu.edu.my</code>
                    </div>
                    <div class="demo-account">
                        <strong>Doctor:</strong>
                        <code style="font-family: var(--font-family-mono); font-size: 11px;">dr.ahmad@aiu.edu.my</code>
                    </div>
                    <div class="demo-account">
                        <strong>Counselor:</strong>
                        <code style="font-family: var(--font-family-mono); font-size: 11px;">counselor.fatima@aiu.edu.my</code>
                    </div>
                    <div class="demo-account">
                        <strong>Clinic Staff:</strong>
                        <code style="font-family: var(--font-family-mono); font-size: 11px;">staff1@aiu.edu.my</code>
                    </div>
                    <div class="demo-account">
                        <strong>Admin:</strong>
                        <code style="font-family: var(--font-family-mono); font-size: 11px;">admin@aiu.edu.my</code>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Quick copy to clipboard (Optional enhancement) -->
    <script>
        // Add click to copy demo emails
        document.querySelectorAll('.demo-account code').forEach(function(code) {
            code.style.cursor = 'pointer';
            code.title = 'Click to copy';
            code.addEventListener('click', function() {
                navigator.clipboard.writeText(this.textContent);
                const original = this.style.backgroundColor;
                this.style.backgroundColor = 'var(--success-light)';
                setTimeout(() => {
                    this.style.backgroundColor = original;
                }, 300);
            });
        });
    </script>
</body>
</html>
