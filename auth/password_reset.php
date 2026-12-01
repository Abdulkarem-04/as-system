<?php
session_start();
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
require_once '../includes/icons.php';
require_once '../includes/audit_log.php';

$step = 'request'; // 'request', 'verify', 'reset'
$message = '';
$error = '';

// Step 1: Request password reset (send email)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = clean_input($_POST['email']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        // Check if email exists
        $sql = "SELECT user_id, email FROM users WHERE email = ? AND is_active = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Generate reset token (6-digit code for simplicity)
            $reset_token = sprintf("%06d", mt_rand(1, 999999));
            $reset_token_hash = password_hash($reset_token, PASSWORD_DEFAULT);
            $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Store token in database
            $sql_token = "UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE user_id = ?";
            $stmt_token = $conn->prepare($sql_token);
            $stmt_token->bind_param("ssi", $reset_token_hash, $expires_at, $user['user_id']);
            $stmt_token->execute();
            
            // Log password reset request
            log_audit($user['user_id'], 'PASSWORD_RESET_REQUESTED', 'users', $user['user_id'], 'Reset token generated');
            
            // In production, send email with reset token
            // For now, display token (REMOVE IN PRODUCTION)
            $message = "Password reset code: <strong>{$reset_token}</strong> (Valid for 15 minutes)";
            
            // TODO: Implement email sending
            // mail($email, "Password Reset - AIU Healthcare", "Your reset code is: $reset_token");
            
        } else {
            // For security, don't reveal if email exists
            $message = "If the email exists, a password reset code has been sent.";
        }
    }
}

// Step 2: Verify reset token
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_token'])) {
    $email = clean_input($_POST['email']);
    $token = clean_input($_POST['token']);
    
    $sql = "SELECT user_id, reset_token, reset_token_expires_at 
            FROM users 
            WHERE email = ? AND is_active = 1 AND reset_token IS NOT NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Check if token is expired
        if (strtotime($user['reset_token_expires_at']) < time()) {
            $error = 'Reset code has expired. Please request a new one.';
        } 
        // Verify token
        elseif (password_verify($token, $user['reset_token'])) {
            $step = 'reset';
            $_SESSION['reset_user_id'] = $user['user_id'];
            $_SESSION['reset_email'] = $email;
        } else {
            $error = 'Invalid reset code';
        }
    } else {
        $error = 'Invalid email or reset code';
    }
}

// Step 3: Reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!isset($_SESSION['reset_user_id'])) {
        $error = 'Invalid session. Please start over.';
    } else {
        // Update password
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE users 
                SET password_hash = ?, reset_token = NULL, reset_token_expires_at = NULL 
                WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $password_hash, $_SESSION['reset_user_id']);
        $stmt->execute();
        
        // Log password change
        log_audit($_SESSION['reset_user_id'], 'PASSWORD_RESET_COMPLETED', 'users', $_SESSION['reset_user_id'], 'Password changed via reset');
        
        // Clear session
        unset($_SESSION['reset_user_id']);
        unset($_SESSION['reset_email']);
        
        // Redirect to login with success message
        $_SESSION['flash_message'] = 'Password reset successful! You can now log in.';
        $_SESSION['flash_type'] = 'success';
        header('Location: login.php');
        exit();
    }
}

// Determine which step to show
if (isset($_POST['verify_token']) && !$error) {
    $step = 'reset';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <!-- Logo & Header -->
            <div class="auth-logo">
                <?php echo render_icon('lock', 'text-primary', 48); ?>
                <h1>Reset Password</h1>
                <p class="text-muted">
                    <?php 
                    if ($step === 'request') echo 'Enter your email to receive a reset code';
                    elseif ($step === 'verify') echo 'Enter the code sent to your email';
                    elseif ($step === 'reset') echo 'Create your new password';
                    ?>
                </p>
            </div>

            <!-- Success Message -->
            <?php if ($message): ?>
                <div class="alert alert-info" role="alert">
                    <?php echo render_icon('info', 'icon-sm'); ?>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo render_icon('alert-triangle', 'icon-sm'); ?>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 'request'): ?>
                <!-- Step 1: Request Reset -->
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <?php echo render_icon('mail', 'icon-sm'); ?> Email Address
                        </label>
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="you@aiu.edu.my"
                            required
                            autofocus
                        >
                    </div>

                    <button type="submit" name="request_reset" class="btn btn-primary w-100 mb-3">
                        <?php echo render_icon('mail', 'icon-sm'); ?> Send Reset Code
                    </button>

                    <div class="text-center">
                        <a href="login.php" class="text-decoration-none">
                            <?php echo render_icon('chevron-left', 'icon-sm'); ?> Back to Login
                        </a>
                    </div>
                </form>

            <?php elseif ($step === 'verify' || $message): ?>
                <!-- Step 2: Verify Token -->
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <?php echo render_icon('mail', 'icon-sm'); ?> Email Address
                        </label>
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="you@aiu.edu.my"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="token" class="form-label">
                            <?php echo render_icon('key', 'icon-sm'); ?> Reset Code (6 digits)
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="token" 
                            name="token" 
                            placeholder="123456"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            required
                            autofocus
                        >
                    </div>

                    <button type="submit" name="verify_token" class="btn btn-primary w-100 mb-3">
                        <?php echo render_icon('check', 'icon-sm'); ?> Verify Code
                    </button>

                    <div class="text-center">
                        <a href="password_reset.php" class="text-decoration-none">
                            <?php echo render_icon('chevron-left', 'icon-sm'); ?> Request New Code
                        </a>
                    </div>
                </form>

            <?php elseif ($step === 'reset'): ?>
                <!-- Step 3: Reset Password -->
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="new_password" class="form-label">
                            <?php echo render_icon('lock', 'icon-sm'); ?> New Password
                        </label>
                        <input 
                            type="password" 
                            class="form-control" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="Min. 8 characters"
                            minlength="8"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">
                            <?php echo render_icon('lock', 'icon-sm'); ?> Confirm New Password
                        </label>
                        <input 
                            type="password" 
                            class="form-control" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Re-enter password"
                            minlength="8"
                            required
                        >
                    </div>

                    <button type="submit" name="reset_password" class="btn btn-primary w-100 mb-3">
                        <?php echo render_icon('check', 'icon-sm'); ?> Reset Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
