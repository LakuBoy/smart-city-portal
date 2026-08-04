<?php
// admin/notification_functions.php - Admin-specific notification functions

/**
 * Notify all admins about a new service request
 */
function notifyAdminsNewRequest($db, $request_id, $title, $user_name) {
    // Get all admin users
    $sql = "SELECT user_id FROM users WHERE user_role = 'admin' AND status = 'active'";
    $result = $db->query($sql);
    
    while ($admin = $result->fetch_assoc()) {
        $notification_sql = "INSERT INTO notifications 
                            (user_id, notification_type, title, message, related_request_id, priority) 
                            VALUES (?, 'new_request', ?, ?, ?, 'medium')";
        
        $message = "New service request submitted by {$user_name}: {$title}";
        
        $db->preparedQuery($notification_sql, [
            $admin['user_id'],
            'New Service Request',
            $message,
            $request_id
        ]);
    }
}

/**
 * Notify admins about urgent/high priority request
 */
function notifyAdminsUrgentRequest($db, $request_id, $title, $user_name) {
    $sql = "SELECT user_id FROM users WHERE user_role = 'admin' AND status = 'active'";
    $result = $db->query($sql);
    
    while ($admin = $result->fetch_assoc()) {
        $notification_sql = "INSERT INTO notifications 
                            (user_id, notification_type, title, message, related_request_id, priority) 
                            VALUES (?, 'urgent_request', ?, ?, ?, 'high')";
        
        $message = "URGENT: High priority request submitted by {$user_name}: {$title}";
        
        $db->preparedQuery($notification_sql, [
            $admin['user_id'],
            'URGENT - High Priority Request',
            $message,
            $request_id
        ]);
    }
}

/**
 * Create system-wide notification for all admins
 */
function createSystemNotification($db, $title, $message, $priority = 'medium') {
    $sql = "SELECT user_id FROM users WHERE user_role = 'admin' AND status = 'active'";
    $result = $db->query($sql);
    
    while ($admin = $result->fetch_assoc()) {
        $notification_sql = "INSERT INTO notifications 
                            (user_id, notification_type, title, message, priority) 
                            VALUES (?, 'system_alert', ?, ?, ?)";
        
        $db->preparedQuery($notification_sql, [
            $admin['user_id'],
            $title,
            $message,
            $priority
        ]);
    }
}

/**
 * Notify about user registration
 */
function notifyUserRegistration($db, $user_id, $user_name) {
    $sql = "SELECT user_id FROM users WHERE user_role = 'admin' AND status = 'active'";
    $result = $db->query($sql);
    
    while ($admin = $result->fetch_assoc()) {
        $notification_sql = "INSERT INTO notifications 
                            (user_id, notification_type, title, message, sender_id) 
                            VALUES (?, 'user_activity', ?, ?, ?)";
        
        $db->preparedQuery($notification_sql, [
            $admin['user_id'],
            'New User Registration',
            "New user registered: {$user_name}",
            $user_id
        ]);
    }
}

/**
 * Check for pending requests that need attention
 */
function checkPendingRequests($db) {
    // Find requests pending for more than 24 hours
    $sql = "SELECT r.request_id, r.title, r.submission_date, u.full_name 
            FROM service_requests r 
            JOIN users u ON r.user_id = u.user_id 
            WHERE r.status = 'pending' 
            AND r.submission_date < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    
    $result = $db->query($sql);
    
    while ($request = $result->fetch_assoc()) {
        $hours_pending = round((time() - strtotime($request['submission_date'])) / 3600);
        
        $notification_sql = "INSERT INTO notifications 
                            (user_id, notification_type, title, message, related_request_id, priority) 
                            SELECT user_id, 'system_alert', ?, ?, ?, 'high'
                            FROM users 
                            WHERE user_role = 'admin' 
                            AND status = 'active'
                            AND user_id NOT IN (
                                SELECT user_id FROM notifications 
                                WHERE related_request_id = ? 
                                AND notification_type = 'system_alert'
                                AND created_at > DATE_SUB(NOW(), INTERVAL 6 HOUR)
                            )";
        
        $title = "Request Pending for {$hours_pending} hours";
        $message = "Request '{$request['title']}' by {$request['full_name']} has been pending for {$hours_pending} hours";
        
        $db->preparedQuery($notification_sql, [
            $title,
            $message,
            $request['request_id'],
            $request['request_id']
        ]);
    }
}

/**
 * Get admin dashboard notification summary
 */
function getAdminNotificationSummary($db, $admin_id) {
    $sql = "SELECT 
            SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
            SUM(CASE WHEN notification_type = 'new_request' AND is_read = 0 THEN 1 ELSE 0 END) as new_requests,
            SUM(CASE WHEN notification_type = 'urgent_request' AND is_read = 0 THEN 1 ELSE 0 END) as urgent,
            SUM(CASE WHEN priority = 'high' AND is_read = 0 THEN 1 ELSE 0 END) as high_priority
            FROM notifications 
            WHERE (user_id = ? OR user_id IS NULL) 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
    
    $stmt = $db->preparedQuery($sql, [$admin_id]);
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get recent admin notifications for dropdown
 */
function getRecentAdminNotifications($db, $admin_id, $limit = 5) {
    $sql = "SELECT n.*, r.title as request_title,
                   CASE 
                       WHEN n.notification_type = 'new_request' THEN 'fas fa-plus-circle text-success'
                       WHEN n.notification_type = 'urgent_request' THEN 'fas fa-exclamation-triangle text-danger'
                       WHEN n.notification_type = 'system_alert' THEN 'fas fa-server text-warning'
                       ELSE 'fas fa-bell text-primary'
                   END as icon_class
            FROM notifications n
            LEFT JOIN service_requests r ON n.related_request_id = r.request_id
            WHERE (n.user_id = ? OR n.user_id IS NULL)
            ORDER BY n.created_at DESC 
            LIMIT ?";
    
    $stmt = $db->preparedQuery($sql, [$admin_id, $limit]);
    return $stmt->get_result();
}
?>