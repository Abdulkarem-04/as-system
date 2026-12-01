<?php
/**
 * Audit Logging Functions
 */

function log_audit(
    $user_id,
    $event_type,
    $table_name = null,
    $record_id = null,
    $details = null,
    $old_value = null,
    $new_value = null
) {
    global $conn;

    // Ensure DB connection exists
    if (!isset($conn)) {
        require_once __DIR__ . '/../config/db.php';
    }

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    $sql = "INSERT INTO audit_logs (
                user_id,
                event_type,
                table_name,
                record_id,
                details,
                old_value,
                new_value,
                ip_address
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log("Audit log preparation failed: " . $conn->error);
        return false;
    }

    /**
     * Types:
     *  user_id      -> i (int)
     *  event_type   -> s (string)
     *  table_name   -> s (string or null)
     *  record_id    -> i (int or null)
     *  details      -> s (string or null)
     *  old_value    -> s (string or null)
     *  new_value    -> s (string or null)
     *  ip_address   -> s (string or null)
     */
    $stmt->bind_param(
        "ississss",
        $user_id,
        $event_type,
        $table_name,
        $record_id,
        $details,
        $old_value,
        $new_value,
        $ip_address
    );

    $result = $stmt->execute();

    if (!$result) {
        error_log("Audit log execution failed: " . $stmt->error);
    }

    return $result;
}
?>
