<?php
// notification_action.php - Handle notification click actions
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: notifications.php");
    exit();
}

$notification_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Get notification details
$sql = "SELECT n.*, r.request_id, r.title as request_title
        FROM notifications n
        LEFT JOIN service_requests r ON n.related_request_id = r.request_id
        WHERE n.notification_id = ? AND n.user_id = ?";
$stmt = $db->preparedQuery($sql, [$notification_id, $user_id]);
$notification = $stmt->get_result()->fetch_assoc();

if (!$notification) {
    header("Location: notifications.php");
    exit();
}

// Mark notification as read
$update_sql = "UPDATE notifications SET is_read = 1, read_at = NOW() 
               WHERE notification_id = ? AND user_id = ?";
$db->preparedQuery($update_sql, [$notification_id, $user_id]);

// Redirect based on notification type
switch ($notification['notification_type']) {
    case 'status_update':
    case 'new_comment':
        if ($notification['request_id']) {
            header("Location: request_details.php?id=" . $notification['request_id']);
            exit();
        }
        break;
    
    case 'system':
        // Redirect to system announcements page
        header("Location: announcements.php");
        exit();
    
    default:
        header("Location: notifications.php");
        exit();
}

// Fallback
header("Location: notifications.php");
exit();
?>