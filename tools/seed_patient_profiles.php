<?php
require_once '../config/db.php';

// Get all users with role STUDENT or STAFF who don't have profiles
$sql = "SELECT u.user_id, u.email, r.role_name 
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        LEFT JOIN patient_profiles pp ON u.user_id = pp.user_id
        WHERE r.role_name IN ('STUDENT', 'STAFF')
          AND pp.patient_id IS NULL";

$result = $conn->query($sql);
$created = 0;

while ($user = $result->fetch_assoc()) {
    // Generate dummy data
    $full_name = "User " . $user['user_id'];
    $dob = '2000-01-01';
    $phone = '0123456' . str_pad($user['user_id'], 4, '0', STR_PAD_LEFT);
    
    $sql_insert = "INSERT INTO patient_profiles 
                   (user_id, full_name, date_of_birth, phone, created_at) 
                   VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql_insert);
    $stmt->bind_param("isss", $user['user_id'], $full_name, $dob, $phone);
    
    if ($stmt->execute()) {
        $created++;
        echo "✓ Created profile for: " . htmlspecialchars($user['email']) . "<br>";
    }
}

echo "<br><strong>Total profiles created: $created</strong>";
?>
