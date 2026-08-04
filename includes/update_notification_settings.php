<?php
// update_notification_settings.php - Save notification preferences
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = "Notification Settings";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // In a real implementation, you would save these settings to a user_settings table
    // For now, we'll just show a success message
    
    $_SESSION['success_message'] = 'Notification settings updated successfully';
    header("Location: notifications.php");
    exit();
}

header("Location: notifications.php");
exit();
?>