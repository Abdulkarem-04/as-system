<?php
require_once '../config/db.php';

// Hard reset student001 password to Password123!
$email = 'counselor.fatima@aiu.edu.my';
$new_password = 'Password123!';

$hash = password_hash($new_password, PASSWORD_DEFAULT);

$sql = "UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE email = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param("ss", $hash, $email);
$stmt->execute();

echo "Updated rows: " . $stmt->affected_rows;
echo "<br>New hash: " . htmlspecialchars($hash);


// Link: http://localhost/as-system/tools/reset_any_user.php