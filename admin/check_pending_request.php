<?php
// admin/check_pending_requests.php - Cron job to check for pending requests
require_once '../includes/db_connection.php';
require_once 'notification_functions.php';

// This should be run via cron job every hour
// Example cron: 0 * * * * php /path/to/check_pending_requests.php

// Check for pending requests that need attention
checkPendingRequests($db);

// Check for system alerts
checkSystemAlerts($db);

echo "Pending requests check completed at " . date('Y-m-d H:i:s') . "\n";

// Function to check system alerts
function checkSystemAlerts($db) {
    // Example: Check database connection count
    $sql = "SHOW STATUS LIKE 'Threads_connected'";
    $result = $db->query($sql);
    $status = $result->fetch_assoc();
    
    if ($status['Value'] > 50) {
        createSystemNotification(
            $db,
            'High Database Connections',
            "Database connections are high: {$status['Value']} connections",
            'high'
        );
    }
    
    // Check for errors in logs (simplified example)
    $error_log = '/var/log/apache2/error.log';
    if (file_exists($error_log)) {
        $last_hour = time() - 3600;
        $log_time = filemtime($error_log);
        
        if ($log_time > $last_hour) {
            // Log file has been modified in the last hour
            createSystemNotification(
                $db,
                'Error Log Activity',
                'Error log has been modified in the last hour. Check for issues.',
                'medium'
            );
        }
    }
}
?>