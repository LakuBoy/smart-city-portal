<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['request_id']) || !isset($_POST['comment_text'])) {
    header("Location: view_requests.php");
    exit();
}

$request_id = (int)$_POST['request_id'];
$comment_text = trim($_POST['comment_text']);
$user_id = $_SESSION['user_id'];

// Validate
if (empty($comment_text)) {
    $_SESSION['error_message'] = 'Comment cannot be empty';
    header("Location: view_request.php?id=" . $request_id);
    exit();
}

// Check if request exists and user can comment
$check_sql = "SELECT request_id FROM service_requests WHERE request_id = ?";
$check_stmt = $db->preparedQuery($check_sql, [$request_id]);

if ($check_stmt->get_result()->num_rows === 0) {
    $_SESSION['error_message'] = 'Request not found';
    header("Location: view_requests.php");
    exit();
}

// Insert comment
$sql = "INSERT INTO request_comments (request_id, user_id, comment_text, is_public) 
        VALUES (?, ?, ?, 1)";
        
$stmt = $db->preparedQuery($sql, [$request_id, $user_id, $comment_text]);

if ($stmt) {
    $_SESSION['success_message'] = 'Comment added successfully';
} else {
    $_SESSION['error_message'] = 'Failed to add comment';
}

// Redirect back to the request
header("Location: view_request.php?id=" . $request_id);
exit();
?> 
