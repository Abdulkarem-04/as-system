<?php
require_once '../config/db.php';

echo "<h2>Seeding Healthcare Providers & Schedules</h2>";

// Array of providers to create
$providers = [
    // DOCTORS (role_id = 3)
    [
        'email' => 'dr.ahmad@aiu.edu.my',
        'role_id' => 3,
        'full_name' => 'Dr. Ahmad bin Hassan',
        'specialization' => 'General Medicine',
        'license_number' => 'MMC12345',
        'consultation_type' => 'MEDICAL',
        'schedule' => [
            ['day' => 1, 'start' => '09:00:00', 'end' => '17:00:00'], // Monday
            ['day' => 2, 'start' => '09:00:00', 'end' => '17:00:00'], // Tuesday
            ['day' => 3, 'start' => '09:00:00', 'end' => '17:00:00'], // Wednesday
            ['day' => 4, 'start' => '09:00:00', 'end' => '17:00:00'], // Thursday
            ['day' => 5, 'start' => '09:00:00', 'end' => '16:00:00'], // Friday
        ]
    ],
    [
        'email' => 'dr.sarah@aiu.edu.my',
        'role_id' => 3,
        'full_name' => 'Dr. Sarah Lee',
        'specialization' => 'Pediatrics',
        'license_number' => 'MMC23456',
        'consultation_type' => 'MEDICAL',
        'schedule' => [
            ['day' => 1, 'start' => '10:00:00', 'end' => '18:00:00'],
            ['day' => 2, 'start' => '10:00:00', 'end' => '18:00:00'],
            ['day' => 3, 'start' => '10:00:00', 'end' => '18:00:00'],
            ['day' => 4, 'start' => '10:00:00', 'end' => '18:00:00'],
        ]
    ],
    [
        'email' => 'dr.chen@aiu.edu.my',
        'role_id' => 3,
        'full_name' => 'Dr. Chen Wei',
        'specialization' => 'Internal Medicine',
        'license_number' => 'MMC34567',
        'consultation_type' => 'MEDICAL',
        'schedule' => [
            ['day' => 2, 'start' => '09:00:00', 'end' => '17:00:00'],
            ['day' => 3, 'start' => '09:00:00', 'end' => '17:00:00'],
            ['day' => 4, 'start' => '09:00:00', 'end' => '17:00:00'],
            ['day' => 5, 'start' => '09:00:00', 'end' => '17:00:00'],
        ]
    ],
    
    // MENTAL HEALTH PROVIDERS (role_id = 4)
    [
        'email' => 'counselor.fatima@aiu.edu.my',
        'role_id' => 4,
        'full_name' => 'Fatima binti Abdul Rahman',
        'specialization' => 'Clinical Psychology',
        'license_number' => 'CERT45678',
        'consultation_type' => 'MENTAL_HEALTH',
        'schedule' => [
            ['day' => 1, 'start' => '10:00:00', 'end' => '16:00:00'],
            ['day' => 2, 'start' => '10:00:00', 'end' => '16:00:00'],
            ['day' => 3, 'start' => '10:00:00', 'end' => '16:00:00'],
            ['day' => 5, 'start' => '10:00:00', 'end' => '15:00:00'],
        ]
    ],
    [
        'email' => 'psychiatrist.tan@aiu.edu.my',
        'role_id' => 4,
        'full_name' => 'Dr. Tan Mei Ling',
        'specialization' => 'Psychiatry',
        'license_number' => 'CERT56789',
        'consultation_type' => 'MENTAL_HEALTH',
        'schedule' => [
            ['day' => 1, 'start' => '14:00:00', 'end' => '19:00:00'],
            ['day' => 3, 'start' => '14:00:00', 'end' => '19:00:00'],
            ['day' => 4, 'start' => '14:00:00', 'end' => '19:00:00'],
        ]
    ],
];

$conn->begin_transaction();

try {
    foreach ($providers as $p) {
        // Check if provider already exists
        $check_sql = "SELECT user_id FROM users WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $p['email']);
        $check_stmt->execute();
        $existing = $check_stmt->get_result()->fetch_assoc();
        
        if ($existing) {
            $user_id = $existing['user_id'];
            echo "✓ User already exists: {$p['email']}<br>";
        } else {
            // User should already exist from seed data, but skip if not
            echo "⚠ Skipping {$p['email']} - user not found<br>";
            continue;
        }
        
        // Check if provider profile exists
        $check_provider = "SELECT provider_id FROM healthcare_providers WHERE user_id = ?";
        $stmt_check_prov = $conn->prepare($check_provider);
        $stmt_check_prov->bind_param("i", $user_id);
        $stmt_check_prov->execute();
        $existing_provider = $stmt_check_prov->get_result()->fetch_assoc();
        
        if ($existing_provider) {
            $provider_id = $existing_provider['provider_id'];
            echo "✓ Provider profile already exists for {$p['full_name']}<br>";
        } else {
            // Create provider profile
            $sql_provider = "INSERT INTO healthcare_providers 
                           (user_id, full_name, specialization, license_number, consultation_type, is_active, created_at) 
                           VALUES (?, ?, ?, ?, ?, 1, NOW())";
            $stmt_provider = $conn->prepare($sql_provider);
            $stmt_provider->bind_param("issss", 
                $user_id, 
                $p['full_name'], 
                $p['specialization'], 
                $p['license_number'], 
                $p['consultation_type']
            );
            $stmt_provider->execute();
            $provider_id = $conn->insert_id;
            
            echo "✅ Created provider: {$p['full_name']} (ID: $provider_id)<br>";
        }
        
        // Create schedules
        foreach ($p['schedule'] as $sched) {
            // Check if schedule exists
            $check_sched = "SELECT schedule_id FROM provider_schedules 
                           WHERE provider_id = ? AND day_of_week = ?";
            $stmt_check_sched = $conn->prepare($check_sched);
            $stmt_check_sched->bind_param("ii", $provider_id, $sched['day']);
            $stmt_check_sched->execute();
            
            if ($stmt_check_sched->get_result()->num_rows > 0) {
                continue; // Schedule already exists
            }
            
            $sql_schedule = "INSERT INTO provider_schedules 
                           (provider_id, day_of_week, start_time, end_time, is_active, created_at) 
                           VALUES (?, ?, ?, ?, 1, NOW())";
            $stmt_schedule = $conn->prepare($sql_schedule);
            $stmt_schedule->bind_param("iiss", 
                $provider_id, 
                $sched['day'], 
                $sched['start'], 
                $sched['end']
            );
            $stmt_schedule->execute();
        }
        
        echo "&nbsp;&nbsp;→ Added " . count($p['schedule']) . " schedule slots<br>";
    }
    
    $conn->commit();
    echo "<br><h3 style='color: green;'>✅ All providers and schedules created successfully!</h3>";
    
    // Summary
    $count_providers = $conn->query("SELECT COUNT(*) as total FROM healthcare_providers")->fetch_assoc()['total'];
    $count_schedules = $conn->query("SELECT COUNT(*) as total FROM provider_schedules")->fetch_assoc()['total'];
    
    echo "<p><strong>Total Providers:</strong> $count_providers</p>";
    echo "<p><strong>Total Schedule Slots:</strong> $count_schedules</p>";
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
