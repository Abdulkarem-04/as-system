<?php
/**
 * AJAX endpoint to get remaining session time
 */
session_start();
require_once 'session.php';

header('Content-Type: application/json');

$seconds = get_session_time_remaining();
$formatted = format_session_time_remaining();

echo json_encode([
    'seconds' => $seconds,
    'time_remaining' => $formatted,
    'is_expiring_soon' => is_session_expiring_soon()
]);
?>
