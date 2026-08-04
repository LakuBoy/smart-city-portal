<?php
// Authentication check
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get request ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: view_requests.php");
    exit();
}

$request_id = (int)$_GET['id'];

// Check if request exists and belongs to user and is pending
$check_sql = "SELECT request_id FROM service_requests 
              WHERE request_id = ? AND user_id = ? AND status = 'pending'";
$stmt = $db->preparedQuery($check_sql, [$request_id, $user_id]);

if ($stmt->get_result()->num_rows === 1) {
    // Delete the request
    $delete_sql = "DELETE FROM service_requests WHERE request_id = ? AND user_id = ?";
    $delete_stmt = $db->preparedQuery($delete_sql, [$request_id, $user_id]);
    
    if ($delete_stmt) {
        $_SESSION['success_message'] = 'Request deleted successfully.';
    } else {
        $_SESSION['error_message'] = 'Failed to delete request. Please try again.';
    }
} else {
    $_SESSION['error_message'] = 'Request not found or cannot be deleted.';
}

// Redirect back to requests list
header("Location: view_requests.php");
exit();
?> 
